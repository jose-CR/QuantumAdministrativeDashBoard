<?php

namespace App\Support\Credits;

use App\Models\Customer;
use App\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dos informes distintos, no uno con una resta:
 *
 *  - **Vencimientos**: lo que vence en el rango (cuotas de créditos vigentes).
 *  - **Cobranza**: lo cobrado en caja en el rango, de clientes que tienen crédito.
 *
 * Van separados por la etiqueta del cliente porque miden cosas distintas: lo que
 * vence se cuenta por la fecha de la cuota y lo cobrado por la fecha del ingreso.
 * Restarlos daba diferencias negativas que no significaban nada.
 *
 * Un cliente con dos etiquetas suma en las dos filas; el total lo cuenta una vez. Cada
 * fila lleva además el detalle de qué clientes la componen.
 */
final class CreditsMonthSummary
{


    /**
     * Cobrado en el rango: todos los créditos sellados, con lo que se cobró de cada uno.
     *
     * Aparecen los créditos con huella que tuvieron cobros en el rango (los que no
     * cobraron nada no generan fila) y, además, los créditos de clientes con la
     * etiqueta «Empresa», que pagan por transferencia y a veces la caja del mes no
     * tiene el ingreso: en ese caso se toma lo aplicado al crédito. Los ingresos
     * marcados con la etiqueta «Prima» entran como filas propias, agrupadas juntas.
     *
     * El monto sale de los ingresos del cliente en el rango: de los días con pago del
     * crédito se toma lo que entró por caja (110 en caja y 90 aplicados -> 110), y de
     * las cuotas o cancelaciones que entraron por caja aunque el pago no se haya
     * registrado en el crédito. Un ingreso sin pago y sin cara de cuota no cuenta. Un ingreso del cliente que no coincide con un pago del crédito
     * —un arrendamiento, una venta— no entra, porque no es cobro de la cuota.
     *
     * @return array<int, array{credit_id: int, huella: string, customer: string, vendedor: string, periodicity: string, payments: int, installments: int, amount: float, tags: array<int, string>}>
     */
    public function collectedByCredit(?string $from = null, ?string $to = null): array
    {
        [$desde, $hasta] = $this->range($from, $to);

        // Clientes con la etiqueta «Empresa»: sus créditos entran al informe aunque el
        // pago se haya aplicado sin que la caja del mes tenga el ingreso (pagan por
        // transferencia y la caja se carga a veces en otro mes).
        $empresas = DB::table('taggables as g')
            ->join('tags as t', 't.id', '=', 'g.tag_id')
            ->where('g.taggable_type', 'like', '%Customer')
            ->whereRaw("t.name::text like '%Empresa%'")
            ->pluck('g.taggable_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        // Filas del informe: créditos sellados + créditos de clientes empresa.
        $creditos = DB::table('credits as c')
            ->join('customers as cu', 'cu.id', '=', 'c.customer_id')
            ->whereNotIn('c.status', ['cancelled', 'refinanced'])
            ->where(function ($consulta) use ($empresas): void {
                $consulta->whereNotNull('c.huella');

                if ($empresas !== []) {
                    $consulta->orWhereIn('c.customer_id', $empresas);
                }
            })
            ->get(['c.id', 'c.customer_id', 'c.huella', 'cu.full_name as customer', 'c.salesperson', 'c.periodicity']);

        if ($creditos->isEmpty()) {
            return [];
        }

        // Pagos del rango, por crédito y día.
        $pagos = DB::table('payment_histories as p')
            ->whereIn('p.credit_id', $creditos->pluck('id')->all())
            ->whereBetween('p.payment_date', [$desde, $hasta])
            ->selectRaw('p.credit_id, p.payment_date, sum(p.amount) as monto')
            ->groupBy('p.credit_id', 'p.payment_date')
            ->get()
            ->groupBy('credit_id');

        // Caja del cliente en el rango: es el monto que de verdad entró, y cuánto de
        // eso está descrito como cuota o cancelación.
        $caja = DB::table('inflows')
            ->whereNotNull('customer_id')
            ->where('amount_paid', '>', 0)
            ->whereBetween('date', [$desde, $hasta])
            ->selectRaw(
                "customer_id, date, sum(amount_paid) as total,
                 coalesce(sum(amount_paid) filter (
                     where lower(coalesce(description, '')) like '%cuota%'
                        or lower(coalesce(description, '')) like 'cancelaci%'
                 ), 0) as cuota"
            )
            ->groupBy('customer_id', 'date')
            ->orderBy('date')
            ->get()
            ->groupBy('customer_id');

        // Cuotas pagadas del crédito en el rango.
        $cuotasPagadas = DB::table('installments')
            ->whereIn('credit_id', $creditos->pluck('id')->all())
            ->where('status', 'paid')
            ->whereBetween(DB::raw('paid_at::date'), [$desde, $hasta])
            ->groupBy('credit_id')
            ->selectRaw('credit_id, count(*) as cuotas')
            ->pluck('cuotas', 'credit_id')
            ->all();

        $etiquetasCliente = $this->tagsByCustomer();
        $nombresEtiqueta = $this->tags()->mapWithKeys(
            fn (Tag $tag): array => [(int) $tag->id => $this->tagLabel($tag->name)]
        )->all();

        $filas = $creditos
            ->map(function ($credito) use ($pagos, $caja, $cuotasPagadas, $etiquetasCliente, $nombresEtiqueta, $empresas): array {
                $dias = ($pagos[$credito->id] ?? collect())->sortBy('payment_date')->values();
                $entradas = $caja[$credito->customer_id] ?? collect();

                // Cada pago se empareja con el ingreso más cercano del cliente (hasta 7
                // días: la caja puede cargarse unos días después del pago). Si el pago
                // cubre varias cuotas, la entrada se toma una sola vez.
                $tomadas = [];
                $monto = 0.0;

                foreach ($dias as $dia) {
                    $mejor = null;
                    $mejorDistancia = 8;

                    foreach ($entradas as $indice => $entrada) {
                        if (isset($tomadas[$indice])) {
                            continue;
                        }

                        $distancia = abs(
                            strtotime((string) $entrada->date) - strtotime((string) $dia->payment_date)
                        ) / 86400;

                        if ($distancia < $mejorDistancia) {
                            $mejor = $indice;
                            $mejorDistancia = $distancia;
                        }
                    }

                    // Sin ingreso cerca no se suma nada: si en caja no entró plata ese
                    // mes, el cobro no es de este rango (el pago pudo cargarse antes o la
                    // caja registrarse después). La excepción son las empresas: se toma lo
                    // aplicado al crédito.
                    if ($mejor === null) {
                        if (in_array((int) $credito->customer_id, $empresas, true)) {
                            $monto += (float) $dia->monto;
                        }

                        continue;
                    }

                    $tomadas[$mejor] = true;
                    $monto += (float) $entradas[$mejor]->total;
                }

                // Cuotas y cancelaciones que entraron por caja pero que nadie registró
                // como pago en el crédito: cuentan igual, es plata que entró.
                foreach ($entradas as $indice => $entrada) {
                    if (isset($tomadas[$indice]) || (float) $entrada->cuota <= 0) {
                        continue;
                    }

                    $tomadas[$indice] = true;
                    $monto += (float) $entrada->cuota;
                }

                $monto = (float) $monto;

                $propias = collect($etiquetasCliente[(int) $credito->customer_id] ?? [])
                    ->map(fn (int $id): ?string => $nombresEtiqueta[$id] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'credit_id' => (int) $credito->id,
                    'huella' => (string) $credito->huella,
                    'customer' => (string) $credito->customer,
                    'vendedor' => filled($credito->salesperson) ? (string) $credito->salesperson : __('ui.widgets.no_seller'),
                    'periodicity' => match ($credito->periodicity) {
                        'weekly' => __('resources.credits.periodicities.weekly'),
                        'yearly' => __('resources.credits.periodicities.yearly'),
                        default => __('resources.credits.periodicities.monthly'),
                    },
                    'payments' => $dias->count(),
                    'installments' => (int) ($cuotasPagadas[(int) $credito->id] ?? 0),
                    'amount' => round((float) $monto, 2),
                    'tags' => $propias !== [] ? $propias : [__('ui.widgets.no_tag')],
                ];
            })
            // Sin cobros en el rango no hay fila: el informe es de lo que entró.
            ->filter(fn (array $fila): bool => $fila['amount'] > 0)
            ->values();

        // Ingresos marcados con una etiqueta «Prima»: se agrupan todos juntos, tengan o
        // no crédito (la prima de 400 de José Luis Ortega, por ejemplo).
        $primas = DB::table('inflows as f')
            ->join('taggables as g', function ($union): void {
                $union->on('g.taggable_id', '=', 'f.id')
                    ->where('g.taggable_type', 'like', '%Inflow');
            })
            ->join('tags as t', 't.id', '=', 'g.tag_id')
            ->leftJoin('customers as cu', 'cu.id', '=', 'f.customer_id')
            ->whereBetween('f.date', [$desde, $hasta])
            ->where('f.amount_paid', '>', 0)
            ->whereRaw("t.name::text like '%Prima%'")
            ->get(['f.id', 'f.date', 'f.customer_id', 'f.amount_paid', 'f.salesperson', 'cu.full_name as customer'])
            ->map(function ($prima) use ($creditos): array {
                // Si el cliente tiene crédito, se enseña su huella; si no, queda vacía.
                $credito = $creditos->firstWhere('customer_id', $prima->customer_id);

                return [
                    'credit_id' => (int) ($credito->id ?? 0),
                    'huella' => (string) ($credito->huella ?? ''),
                    'customer' => (string) ($prima->customer ?? __('ui.widgets.no_customer')),
                    'vendedor' => filled($prima->salesperson) ? (string) $prima->salesperson : __('ui.widgets.no_seller'),
                    'periodicity' => '',
                    'payments' => 1,
                    'installments' => 0,
                    'amount' => round((float) $prima->amount_paid, 2),
                    'tags' => [__('ui.widgets.prima')],
                    // No son cuotas: la columna dice «Prima».
                    'cantidad' => __('ui.widgets.prima'),
                ];
            });

        return $filas
            ->concat($primas)
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Cuotas que vencen en el rango, una fila por CRÉDITO SELLADO.
     *
     * Solo entran los créditos con huella: la huella es el identificador del crédito
     * en este informe (los créditos viejos sin sellar se sellan con el botón
     * «Crear huella»).
     *
     * Cada fila trae las etiquetas del cliente: la pantalla agrupa por etiqueta, y un
     * cliente con dos etiquetas aparece en las dos (el total las cuenta una sola vez
     * porque suma créditos distintos).
     *
     * @return array<int, array{credit_id: int, huella: string, customer: string, vendedor: string, periodicity: string, installments: int, amount: float, tags: array<int, string>}>
     */
    public function dueByCredit(?string $from = null, ?string $to = null): array
    {
        [$desde, $hasta] = $this->range($from, $to);

        $filas = DB::table('installments as i')
            ->join('credits as c', 'c.id', '=', 'i.credit_id')
            ->join('customers as cu', 'cu.id', '=', 'c.customer_id')
            ->whereNotNull('c.huella')
            ->whereNotIn('c.status', ['cancelled', 'refinanced'])
            // Solo cuotas por pagar: pendientes y atrasadas. Las pagadas, canceladas
            // y refinanciadas ya no vencen.
            ->whereIn('i.status', ['pending', 'late'])
            ->whereBetween('i.due_date', [$desde, $hasta])
            ->groupBy('c.id', 'c.huella', 'cu.full_name', 'c.salesperson', 'c.periodicity')
            ->selectRaw('c.id as credit_id, c.customer_id, c.huella, cu.full_name as customer, c.salesperson, c.periodicity, count(*) as installments, sum(i.amount) as amount')
            ->orderByDesc('amount')
            ->get();

        // Etiquetas del cliente: id => nombre legible.
        $etiquetasCliente = $this->tagsByCustomer();
        $nombresEtiqueta = $this->tags()->mapWithKeys(
            fn (Tag $tag): array => [(int) $tag->id => $this->tagLabel($tag->name)]
        )->all();

        return $filas->map(function ($fila) use ($etiquetasCliente, $nombresEtiqueta): array {
            $propias = collect($etiquetasCliente[(int) $fila->customer_id] ?? [])
                ->map(fn (int $id): ?string => $nombresEtiqueta[$id] ?? null)
                ->filter()
                ->values()
                ->all();

            return [
                'credit_id' => (int) $fila->credit_id,
                'huella' => (string) $fila->huella,
                'customer' => (string) $fila->customer,
                'vendedor' => filled($fila->salesperson) ? (string) $fila->salesperson : __('ui.widgets.no_seller'),
                'periodicity' => match ($fila->periodicity) {
                    'weekly' => __('resources.credits.periodicities.weekly'),
                    'yearly' => __('resources.credits.periodicities.yearly'),
                    default => __('resources.credits.periodicities.monthly'),
                },
                'installments' => (int) $fila->installments,
                'amount' => round((float) $fila->amount, 2),
                // Sin etiqueta no se pierde: va a su propio grupo.
                'tags' => $propias !== [] ? $propias : [__('ui.widgets.no_tag')],
            ];
        })->all();
    }

    /**
     * Lo que vence en el rango, por etiqueta.
     *
     * @return array<int, array{tag: string, amount: float, is_total: bool, customers: array<int, array{name: string, amount: float}>}>
     */
    public function due(?string $from = null, ?string $to = null): array
    {
        [$desde, $hasta] = $this->range($from, $to);

        $montos = DB::table('installments as i')
            ->join('credits as c', 'c.id', '=', 'i.credit_id')
            ->whereNotIn('c.status', ['cancelled', 'refinanced'])
            ->whereBetween('i.due_date', [$desde, $hasta])
            ->groupBy('c.customer_id')
            ->select('c.customer_id', DB::raw('sum(i.amount) as total'))
            ->pluck('total', 'c.customer_id')
            ->map(fn ($total): float => (float) $total)
            ->all();

        return $this->rows($montos);
    }

    /**
     * Lo cobrado en caja en el rango, por etiqueta, solo de clientes con crédito.
     *
     * El vendedor sale de la entrada de caja (`inflows.salesperson`), que es donde el
     * taller lo anota hoy: el crédito todavía no guarda quién lo vendió.
     *
     * @return array<int, array{tag: string, amount: float, is_total: bool, customers: array<int, array{name: string, amount: float}>}>
     */
    /**
     * Cobranza del rango: pagos de cuotas agrupados por etiqueta del cliente.
     *
     * @return array<int, array{tag: string, amount: float, is_total: bool, customers: array<int, array{name: string, amount: float}>}>
     */
    public function collected(?string $from = null, ?string $to = null, ?string $salesperson = null): array
    {
        [$desde, $hasta] = $this->range($from, $to);

        /*
         * La cobranza es el dinero que ENTRÓ POR CAJA, pero solo el que es cobro
         * del crédito.
         *
         * Un ingreso cuenta cuando:
         *  - está marcado como cobro de crédito (`charge_type` = credito/abono), o
         *  - el crédito del cliente registró un pago ese mismo día (el ingreso de
         *    caja es cómo se cobró esa cuota).
         *
         * Así el monto es el de caja y no el aplicado al crédito: si en caja
         * entraron 110 y al crédito se aplicaron 90, el informe muestra 110.
         * Y una venta o un arrendamiento del mismo cliente no se cuela: no tiene
         * tipo de cobro de crédito ni pago del crédito ese día.
         */
        $montos = DB::table('inflows as f')
            ->whereBetween('f.date', [$desde, $hasta])
            ->whereNotNull('f.customer_id')
            ->where('f.amount_paid', '>', 0)
            ->where(function ($query): void {
                $query
                    ->whereIn('f.charge_type', ['credito', 'abono'])
                    ->orWhereExists(function ($sub): void {
                        $sub
                            ->select(DB::raw(1))
                            ->from('payment_histories as p')
                            ->join('credits as c', 'c.id', '=', 'p.credit_id')
                            ->whereColumn('c.customer_id', 'f.customer_id')
                            ->whereColumn('p.payment_date', 'f.date');
                    });
            })
            // El vendedor sale del crédito, que es donde vive quién vendió.
            ->when(filled($salesperson), fn ($query) => $query->whereExists(function ($sub) use ($salesperson): void {
                $sub
                    ->select(DB::raw(1))
                    ->from('credits as c')
                    ->whereColumn('c.customer_id', 'f.customer_id')
                    ->where('c.salesperson', $salesperson);
            }))
            ->groupBy('f.customer_id')
            ->select('f.customer_id', DB::raw('sum(f.amount_paid) as total'))
            ->pluck('total', 'f.customer_id')
            ->map(fn ($total): float => (float) $total)
            ->all();

        return $this->rows($montos);
    }

    /**
     * Arma las filas: una por etiqueta, una para los clientes sin etiqueta y el total.
     *
     * @param  array<int, float>  $montos  cliente => monto
     * @return array<int, array{tag: string, amount: float, is_total: bool, customers: array<int, array{name: string, amount: float}>}>
     */
    private function rows(array $montos): array
    {
        $etiquetas = $this->tagsByCustomer();
        $nombres = $this->customerNames(array_keys($montos));
        $filas = [];

        foreach ($this->tags() as $tag) {
            $incluye = fn (int $cliente): bool => in_array($tag->id, $etiquetas[$cliente] ?? [], true);

            $filas[] = $this->row(
                $this->tagLabel($tag->name),
                $this->amountFor($montos, $incluye),
                $this->customersFor($montos, $nombres, $incluye),
            );
        }

        // Clientes sin ninguna etiqueta: no se pierden en el informe.
        $sinEtiqueta = fn (int $cliente): bool => ($etiquetas[$cliente] ?? []) === [];

        $filas[] = $this->row(
            __('ui.widgets.no_tag'),
            $this->amountFor($montos, $sinEtiqueta),
            $this->customersFor($montos, $nombres, $sinEtiqueta),
        );

        // Total: cada cliente una sola vez, aunque tenga varias etiquetas.
        $filas[] = $this->row(
            __('ui.widgets.credits_total'),
            array_sum($montos),
            $this->customersFor($montos, $nombres, fn (int $cliente): bool => true),
            true,
        );

        return $filas;
    }

    /**
     * @param  array<int, float>  $montos
     */
    private function amountFor(array $montos, callable $incluir): float
    {
        $total = 0.0;

        foreach ($montos as $cliente => $monto) {
            if ($incluir((int) $cliente)) {
                $total += $monto;
            }
        }

        return round($total, 2);
    }

    /**
     * @param  array<int, float>  $montos
     * @param  array<int, string>  $nombres
     * @return array<int, array{name: string, amount: float}>
     */
    private function customersFor(array $montos, array $nombres, callable $incluir): array
    {
        $clientes = [];

        foreach ($montos as $cliente => $monto) {
            if (! $incluir((int) $cliente) || $monto <= 0) {
                continue;
            }

            $clientes[] = [
                'name' => $nombres[$cliente] ?? '#' . $cliente,
                'amount' => round((float) $monto, 2),
            ];
        }

        usort($clientes, fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        return $clientes;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, string>
     */
    private function customerNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Customer::query()
            ->whereIn('id', $ids)
            ->pluck('full_name', 'id')
            ->all();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function range(?string $from, ?string $to): array
    {
        $inicio = $from ? Carbon::parse($from) : now()->startOfMonth();
        $fin = $to ? Carbon::parse($to) : now()->endOfMonth();

        return [$inicio->startOfDay()->toDateString(), $fin->endOfDay()->toDateString()];
    }

    /**
     * @return array<int, array<int, int>> cliente => ids de sus etiquetas
     */
    private function tagsByCustomer(): array
    {
        return DB::table('taggables')
            ->where('taggable_type', (new Customer)->getMorphClass())
            ->get()
            ->groupBy('taggable_id')
            ->map(fn ($filas): array => $filas->pluck('tag_id')->map(fn ($id): int => (int) $id)->all())
            ->all();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Tag>
     */
    private function tags()
    {
        return Tag::query()->where('type', 'customer')->orderBy('id')->get();
    }

    /**
     * @param  array<int, array{name: string, amount: float}>  $clientes
     * @return array{tag: string, amount: float, is_total: bool, customers: array<int, array{name: string, amount: float}>}
     */
    private function row(string $etiqueta, float $monto, array $clientes, bool $total = false): array
    {
        return [
            'tag' => $etiqueta,
            'amount' => round($monto, 2),
            'is_total' => $total,
            'customers' => $clientes,
        ];
    }

    /**
     * Las etiquetas viejas quedaron guardadas como JSON (`{"es":"mayorista"}`).
     */
    private function tagLabel(?string $name): string
    {
        $name = (string) $name;

        if (str_starts_with($name, '{')) {
            $traducido = json_decode($name, true);

            if (is_array($traducido)) {
                return (string) (reset($traducido) ?: $name);
            }
        }

        return $name;
    }
}
