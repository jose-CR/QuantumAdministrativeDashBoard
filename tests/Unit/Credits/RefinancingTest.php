<?php

namespace Tests\Unit\Credits;

use App\Exceptions\BusinessRuleException;
use App\Models\Alert;
use App\Models\Article;
use App\Models\Category;
use App\Models\Credit;
use App\Models\Customer;
use App\Services\Credits\InstallmentSyncService;
use App\Services\Credits\RefinancingService;
use Exception;

/**
 * Refinanciar: el crédito viejo se cierra como 'refinanced', las cuotas que
 * quedaban se marcan igual, y el nuevo se abre por el saldo pendiente, con la
 * cuota que el cliente pactó y la numeración siguiendo en la primera impaga.
 */
class RefinancingTest extends CreditTestCase
{
    private function refinance(array $extra = []): array
    {
        $cliente = Customer::factory()->create();

        $articulo = Article::query()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Casco abatible',
            'tracking' => Article::TRACKING_NONE,
            'cash_price' => 100,
            'stock' => 10,
        ]);

        $credito = $this->makeCredit([
            ['amount' => 100],
            ['amount' => 100],
        ], $cliente);

        $credito->items()->create([
            'item_type' => Article::class,
            'item_id' => $articulo->id,
            'price' => 100,
            'quantity' => 2,
        ]);

        // Saldo 200 y el cliente dice que paga 50 por cuota: 4 cuotas.
        $nuevo = app(RefinancingService::class)->execute($cliente, $credito, array_merge([
            'installment_amount' => 50,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ], $extra));

        return [$credito, $nuevo, $articulo];
    }

    public function test_refinanciar_cierra_el_viejo_y_crea_el_nuevo(): void
    {
        [$viejo, $nuevo] = $this->refinance();

        $viejo->refresh();

        $this->assertSame('refinanced', $viejo->status);
        $this->assertSame('0.00', $viejo->pending_balance);
        $this->assertSame(
            ['refinanced', 'refinanced'],
            $viejo->installments()->orderBy('number')->pluck('status')->all()
        );

        $this->assertSame('active', $nuevo->status);
        $this->assertSame($viejo->id, $nuevo->refinanced_from_id);
        $this->assertSame(4, $nuevo->installments()->count());
        $this->assertSame(
            round((float) $nuevo->installments()->sum('remaining_balance'), 2),
            (float) $nuevo->pending_balance
        );
    }

    public function test_los_bienes_pasan_al_credito_nuevo_sin_mover_stock_otra_vez(): void
    {
        [$nuevo, $articulo] = array_slice($this->refinance(), 1);

        $this->assertSame(1, $nuevo->items()->count());

        $item = $nuevo->items()->firstOrFail();

        $this->assertSame(Article::class, $item->item_type);
        $this->assertSame($articulo->id, $item->item_id);
        $this->assertSame(2, $item->quantity);

        // Ya se habían descontado 2 al crear el crédito original: siguen siendo 8.
        $this->assertSame(8, $articulo->fresh()->stock);
    }

    public function test_refinanciar_conserva_la_tasa_pactada(): void
    {
        $cliente = Customer::factory()->create();

        $credito = $this->makeCredit([['amount' => 100], ['amount' => 100]], $cliente);
        $credito->update(['interest_type' => 'fixed', 'interest_rate' => 3]);

        // 200 al 3% por cuota, pacto 56: 56 − 6 = 50 → 200 / 50 = 4 cuotas de 56 = 224.
        $nuevo = app(RefinancingService::class)->execute($cliente, $credito, [
            'installment_amount' => 56,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        $this->assertSame('fixed', $nuevo->interest_type);
        $this->assertSame('3.00', $nuevo->interest_rate);
        $this->assertSame(4, $nuevo->installments()->count());
        $this->assertSame('224.00', $nuevo->total_amount);
        $this->assertSame('56.00', $nuevo->installment_amount);
    }

    public function test_el_credito_nuevo_es_por_el_saldo_pendiente_y_no_arrastra_la_prima(): void
    {
        $cliente = Customer::factory()->create();

        $credito = $this->makeCredit([['amount' => 250], ['amount' => 250]], $cliente);
        $credito->update([
            'initial_amount' => 1000,
            'down_payment' => 200,
            'financed_amount' => 800,
            'pending_balance' => 500,
        ]);

        $nuevo = app(RefinancingService::class)->execute($cliente, $credito, [
            'installment_amount' => 100,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        // Se refina lo que se debe, no el precio original con la prima otra vez.
        $this->assertSame('500.00', $nuevo->initial_amount);
        $this->assertSame('0.00', $nuevo->down_payment);
        $this->assertSame('500.00', $nuevo->financed_amount);
        $this->assertSame('500.00', $nuevo->total_amount);
        $this->assertSame(5, $nuevo->installments()->count());
    }

    public function test_el_nuevo_arranca_en_la_cuota_que_quedo_sin_pagar(): void
    {
        $cliente = Customer::factory()->create();

        // Crédito de 36 cuotas: las 6 primeras pagadas, debe desde la 7.
        $filas = [];

        for ($numero = 1; $numero <= 36; $numero++) {
            $filas[] = ['amount' => 100, 'status' => $numero <= 6 ? 'paid' : 'pending'];
        }

        $viejo = $this->makeCredit($filas, $cliente);
        $viejo->update(['pending_balance' => 30 * 100]);

        $nuevo = app(RefinancingService::class)->execute($cliente, $viejo, [
            'installment_amount' => 100,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        $numeros = $nuevo->installments()->orderBy('number')->pluck('number')->all();

        // 30 cuotas, numeradas de la 7 a la 36 (no de 1 a 30).
        $this->assertSame(30, count($numeros));
        $this->assertSame(7, min($numeros));
        $this->assertSame(36, max($numeros));
        $this->assertSame(7, $nuevo->firstInstallmentNumber());
        $this->assertSame(range(7, 36), $numeros);

        // La fecha de la cuota 7 es la PRIMERA del crédito nuevo, no la séptima.
        $primera = $nuevo->installments()->orderBy('number')->firstOrFail();
        $this->assertSame($nuevo->dueDateFor(7)->toDateString(), $primera->due_date->toDateString());
        $this->assertTrue($primera->due_date->isFuture());

        // Las pagadas del viejo siguen pagadas; las impagas quedaron refinanciadas.
        $this->assertSame(
            6,
            $viejo->installments()->whereIn('number', range(1, 6))->where('status', 'paid')->count()
        );
        $this->assertSame(
            30,
            $viejo->installments()->whereIn('number', range(7, 36))->where('status', 'refinanced')->count()
        );
    }

    public function test_la_division_exacta_no_agrega_una_cuota_de_mas(): void
    {
        $cliente = Customer::factory()->create();

        // 36 cuotas de 248.60; pagó 10 y se quedó en la 11: saldo 26 × 248.60.
        $filas = [];

        for ($numero = 1; $numero <= 36; $numero++) {
            $filas[] = ['amount' => 248.60, 'status' => $numero <= 10 ? 'paid' : 'pending'];
        }

        $viejo = $this->makeCredit($filas, $cliente);
        $viejo->update(['pending_balance' => round(26 * 248.60, 2)]);

        // El cliente sigue pagando lo mismo: 6463.60 / 248.60 = 26 exacto.
        // En coma flotante la división da 26.000000000000004 y un ceil() pelado
        // creaba una cuota número 37 de más.
        $nuevo = app(RefinancingService::class)->execute($cliente, $viejo, [
            'installment_amount' => 248.60,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        $this->assertSame(26, $nuevo->installments()->count());
        $this->assertSame(11, $nuevo->firstInstallmentNumber());
        $this->assertSame(36, $nuevo->lastInstallmentNumber());
        $this->assertSame('6463.60', $nuevo->total_amount);
    }

    public function test_pacto_que_no_cubre_los_intereses_avisa(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->makeCredit([['amount' => 100], ['amount' => 100]], $cliente);
        $credito->update(['interest_type' => 'fixed', 'interest_rate' => 3]);

        // 200 al 3%: el interés por cuota es 6, y con 6 no baja nunca el saldo.
        try {
            app(RefinancingService::class)->execute($cliente, $credito, [
                'installment_amount' => 6,
                'periodicity' => 'monthly',
                'start_date' => today()->addMonth()->toDateString(),
                'payment_day' => 5,
            ]);

            $this->fail('Debía avisar que el pacto no cubre los intereses.');
        } catch (BusinessRuleException $error) {
            $this->assertSame('installment_amount', $error->campo);
            $this->assertSame(
                __('ui.validation.refinance_pact_below_interest', ['interest' => '6.00']),
                $error->getMessage()
            );
        }
    }

    public function test_pacto_que_necesita_mas_cuotas_que_el_maximo_avisa(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->makeCredit([['amount' => 100], ['amount' => 100]], $cliente);

        try {
            app(RefinancingService::class)->execute($cliente, $credito, [
                'installment_amount' => 1,
                'periodicity' => 'monthly',
                'start_date' => today()->addMonth()->toDateString(),
                'payment_day' => 5,
            ]);

            $this->fail('Debía avisar que con esa cuota no alcanza el máximo de cuotas.');
        } catch (BusinessRuleException $error) {
            $this->assertSame('installment_amount', $error->campo);
            $this->assertSame(
                __('ui.validation.refinance_too_many_installments', [
                    'needed' => 200,
                    'max' => (int) config('quantum.installments.max', 100),
                ]),
                $error->getMessage()
            );
        }
    }

    public function test_sincronizar_un_refinanciado_conserva_la_numeracion(): void
    {
        $cliente = Customer::factory()->create();
        $filas = [];

        for ($numero = 1; $numero <= 36; $numero++) {
            $filas[] = ['amount' => 100, 'status' => $numero <= 6 ? 'paid' : 'pending'];
        }

        $viejo = $this->makeCredit($filas, $cliente);
        $viejo->update(['pending_balance' => 30 * 100]);

        $nuevo = app(RefinancingService::class)->execute($cliente, $viejo, [
            'installment_amount' => 100,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        // Subir la cuota (edición) no debe renumerar desde 1 ni crear cuotas huérfanas.
        $nuevo->update(['installment_amount' => 110]);
        app(InstallmentSyncService::class)->sync($nuevo->fresh());

        $numeros = $nuevo->installments()->orderBy('number')->pluck('number')->all();

        $this->assertCount(30, $numeros);
        $this->assertSame(range(7, 36), $numeros);
    }

    public function test_refinanciar_cancela_las_alertas_de_las_cuotas_que_quedan(): void
    {
        $cliente = Customer::factory()->create();
        $credito = $this->makeCredit([['amount' => 100]], $cliente);
        $cuota = $credito->installments()->firstOrFail();

        $alerta = Alert::query()->create([
            'customer_id' => $cliente->id,
            'credit_id' => $credito->id,
            'installment_id' => $cuota->id,
            'type' => Alert::TYPE_OVERDUE,
            'title' => 'Cuota vencida',
            'message' => 'Cuota vencida de prueba',
            'alert_at' => now(),
            'status' => Alert::STATUS_PENDING,
        ]);

        app(RefinancingService::class)->execute($cliente, $credito, [
            'installment_amount' => 50,
            'periodicity' => 'monthly',
            'start_date' => today()->addMonth()->toDateString(),
            'payment_day' => 5,
        ]);

        $this->assertSame('cancelled', $alerta->fresh()->status);
    }

    public function test_borrar_el_credito_refinanciado_no_devuelve_el_stock(): void
    {
        [$viejo, , $articulo] = $this->refinance();

        $this->assertSame(8, $articulo->fresh()->stock);

        $viejo->delete();

        // Los bienes viven en el crédito nuevo: borrar el viejo no devuelve nada.
        $this->assertSame(8, $articulo->fresh()->stock);
    }

    public function test_no_se_puede_refinanciar_un_credito_cerrado(): void
    {
        $credito = $this->makeCredit([['amount' => 100]]);
        $credito->update(['status' => 'completed']);

        $this->expectException(Exception::class);

        app(RefinancingService::class)->execute(
            Customer::factory()->create(),
            $credito,
            [
                'installment_amount' => 50,
                'periodicity' => 'monthly',
                'start_date' => today()->toDateString(),
                'payment_day' => 5,
            ],
        );
    }
}
