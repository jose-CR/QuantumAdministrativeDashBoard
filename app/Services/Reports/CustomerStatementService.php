<?php

namespace App\Services\Reports;

use App\Models\Credit;
use App\Models\Tag;
use App\Models\Customer;
use App\Models\Gestion;
use App\Support\ElSalvadorCatalogo;
use App\Support\PythonBinary;
use App\Support\TagTypes;
use App\Support\TempWorkspace;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * El Excel de cada cliente: una hoja por persona con sus datos, sus créditos, sus
 * cuotas y sus pagos.
 *
 * Los datos se arman acá (PHP) y el archivo lo escribe python/customer_statement.py,
 * que es el mismo camino de la plantilla de boletas: así el formato vive en un solo
 * lugar y no se reescribe la librería de Excel en el panel.
 */
final class CustomerStatementService
{
    /**
     * Créditos de todo el taller que tienen cuotas vencidas (lo del widget).
     */
    public function overdueCredits(): Collection
    {
        $empresa = $this->companyTagId();

        return Credit::query()
            ->overdue()
            ->with(['customer.tags'])
            // Los créditos de empresas no van en el informe de personas: se reconocen
            // por la etiqueta del cliente (config quantum.statement.company_tag).
            ->when($empresa, fn ($query) => $query->whereDoesntHave(
                'customer.tags',
                fn ($tags) => $tags->where('tags.id', $empresa),
            ))
            ->orderByDesc('pending_balance')
            ->get();
    }

    /**
     * Id de la etiqueta que marca a las empresas. Null si no existe (no se filtra).
     */
    private function companyTagId(): ?int
    {
        $nombre = trim((string) config('quantum.statement.company_tag', 'Empresa'));

        if ($nombre === '') {
            return null;
        }

        // El nombre se guarda como JSON traducible o como texto, según el origen de la
        // etiqueta: se comparan las dos formas en PHP, que es lo único que las une sin
        // pelearse con los tipos de Postgres.
        $buscado = mb_strtolower($nombre);

        return Tag::query()
            ->where('type', TagTypes::CUSTOMER)
            ->get(['id', 'name'])
            ->first(function (Tag $tag) use ($buscado): bool {
                $nombreTag = (string) $tag->name;

                // Si el nombre quedó como {"es":"Empresa"}, se lee el español.
                if (str_starts_with(trim($nombreTag), '{')) {
                    $partes = json_decode($nombreTag, true) ?: [];
                    $nombreTag = (string) ($partes['es'] ?? reset($partes) ?? $nombreTag);
                }

                return trim(mb_strtolower($nombreTag)) === $buscado;
            })?->id;
    }

    /**
     * Genera el archivo y devuelve su ruta.
     *
     * @param  Collection<int, Credit>  $credits
     */
    public function build(Collection $credits): string
    {
        if ($credits->isEmpty()) {
            throw new RuntimeException(__('ui.statement.nothing'));
        }

        $carpeta = TempWorkspace::directory();

        $marca = uniqid('estado-', true);
        $json = $carpeta . '/data-' . $marca . '.json';
        $xlsx = $carpeta . '/estados-de-cuenta-' . $marca . '.xlsx';

        file_put_contents($json, json_encode($this->payload($credits), JSON_UNESCAPED_UNICODE));

        $proceso = new Process([
            PythonBinary::path(),
            base_path('python/customer_statement.py'),
            $json,
            $xlsx,
        ]);

        $proceso->setTimeout(120);
        $proceso->run();

        @unlink($json);

        if (! $proceso->isSuccessful() || ! is_file($xlsx)) {
            throw new RuntimeException(
                __('ui.statement.failed') . ' ' . trim($proceso->getErrorOutput() . ' ' . $proceso->getOutput())
            );
        }

        return $xlsx;
    }

    /**
     * Lo que consume el script de python (y lo que prueban los tests).
     *
     * @param  Collection<int, Credit>  $credits
     * @return array<string, mixed>
     */
    public function payload(Collection $credits): array
    {
        $cuentas = [];

        foreach ($credits->groupBy('customer_id') as $creditosCliente) {
            $cliente = $creditosCliente->first()->customer;

            if (! $cliente) {
                continue;
            }

            $cuentas[] = [
                'cliente' => $this->customerData($cliente),
                'vendedor' => $this->salespersonOf($creditosCliente),
                'resumen' => $this->summary($creditosCliente),
                'gestiones' => $this->gestiones($cliente),
                'creditos' => $creditosCliente->map(fn (Credit $credito): array => [
                    'credito' => $this->creditData($credito),
                    'articulos' => $this->items($credito),
                    'resumen' => $this->summary(collect([$credito])),
                    'cuotas' => $this->installments($credito),
                    'pagos' => $this->payments($credito),
                ])->values()->all(),
            ];
        }

        usort($cuentas, fn (array $a, array $b): int => $b['resumen']['saldo_vencido'] <=> $a['resumen']['saldo_vencido']);

        return [
            'generado' => now()->format('d/m/Y H:i'),
            'clientes' => $cuentas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customerData(Customer $cliente): array
    {
        return [
            'id' => $cliente->id,
            'nombre' => $cliente->full_name,
            'documento' => trim(($cliente->document_type ?? '') . ' ' . ($cliente->document_number ?? '')) ?: '—',
            'telefono' => $cliente->phone_primary ?? '—',
            'telefono_alt' => $cliente->phone_secondary,
            'correo' => $cliente->email ?? '—',
            'direccion' => $cliente->address ?? '—',
            'departamento' => ElSalvadorCatalogo::resolveDepartment($cliente->department),
            'municipio' => ElSalvadorCatalogo::resolveMunicipality($cliente->department, $cliente->municipality),
            'etiquetas' => $cliente->tags?->pluck('name')->all() ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function creditData(Credit $credito): array
    {
        return [
            'id' => $credito->id,
            'estado' => $credito->status,
            'monto_inicial' => (float) $credito->initial_amount,
            'prima' => (float) $credito->down_payment,
            'financiado' => (float) $credito->financed_amount,
            'cuotas' => (int) $credito->installments,
            'cuota_monto' => (float) $credito->installment_amount,
            'tasa' => (float) $credito->interest_rate,
            'interes' => (float) $credito->total_interest,
            'total' => (float) $credito->total_amount,
            'saldo' => (float) $credito->pending_balance,
            'inicio' => $credito->start_date?->format('d/m/Y'),
            'dia_pago' => $credito->payment_day,
            'periodicidad' => $credito->periodicity,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(Credit $credito): array
    {
        return $credito->items()->get()->map(fn ($item): array => [
            'descripcion' => $item->displayName ?? ('Ítem #' . $item->item_id),
            'cantidad' => (int) $item->quantity,
            'precio' => (float) $item->price,
        ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function installments(Credit $credito): array
    {
        $hoy = now()->startOfDay();

        // `installments` también es la columna con el número de cuotas: relación con ().
        return $credito->installments()->get()
            ->sortBy('number')
            ->map(fn ($cuota): array => [
                'numero' => $cuota->number,
                'vence' => $cuota->due_date?->format('d/m/Y'),
                'monto' => (float) $cuota->amount,
                'pagado' => round((float) $cuota->amount - (float) $cuota->remaining_balance, 2),
                'saldo' => (float) $cuota->remaining_balance,
                'estado' => $cuota->status,
                'dias_atraso' => $cuota->due_date && in_array($cuota->status, ['pending', 'late'], true)
                    ? max(0, (int) $cuota->due_date->copy()->startOfDay()->diffInDays($hoy, false))
                    : 0,
            ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function payments(Credit $credito): array
    {
        return $credito->paymentHistories()->with(['bank', 'user'])->get()
            ->sortBy('payment_date')
            ->map(fn ($pago): array => [
                'fecha' => $pago->payment_date?->format('d/m/Y'),
                'monto' => (float) $pago->amount,
                'metodo' => $pago->payment_method,
                'banco' => $pago->bank?->name,
                'comprobante' => $pago->receipt_number,
                'usuario' => $pago->user?->name,
                'nota' => $pago->notes,
            ])->values()->all();
    }

    /**
     * Totales de una lista de créditos: lo que se debe y lo que está vencido.
     *
     * @param  Collection<int, Credit>  $creditos
     * @return array<string, float|int>
     */
    private function summary(Collection $creditos): array
    {
        $vencido = 0.0;
        $vencidas = 0;
        $pagado = 0.0;
        $cuotas = 0;
        $pagadas = 0;

        foreach ($creditos as $credito) {
            $cuotasCredito = $credito->installments()->get();
            $cuotas += $cuotasCredito->count();

            foreach ($cuotasCredito as $cuota) {
                $pagado += (float) $cuota->amount - (float) $cuota->remaining_balance;

                if ($cuota->status === 'paid') {
                    $pagadas++;
                    continue;
                }

                if ($cuota->due_date && $cuota->due_date->isPast()) {
                    $vencidas++;
                    $vencido += (float) $cuota->remaining_balance;
                }
            }
        }

        return [
            'creditos' => $creditos->count(),
            'total' => round((float) $creditos->sum('total_amount'), 2),
            'pagado' => round($pagado, 2),
            'saldo' => round((float) $creditos->sum('pending_balance'), 2),
            'cuotas' => $cuotas,
            'cuotas_pagadas' => $pagadas,
            'vencidas' => $vencidas,
            'saldo_vencido' => round($vencido, 2),
        ];
    }

    /**
     * El vendedor del cliente, tomado de SUS CRÉDITOS (`credits.salesperson`).
     *
     * Nada de caja ni de la plantilla: si el crédito no dice quién lo vendió, queda
     * sin vendedor y el informe lo agrupa como «Desconocido».
     *
     * Si el cliente tiene varios créditos con vendedores distintos, manda el del
     * crédito con cuotas vencidas y, entre esos, el de mayor saldo pendiente; si
     * ninguno está vencido, el del crédito más reciente. Así el informe agrupa al
     * cliente con quien tiene la deuda que se está cobrando.
     *
     * @param  Collection<int, Credit>  $creditos
     */
    private function salespersonOf(Collection $creditos): ?string
    {
        $conVendedor = $creditos->filter(fn (Credit $credito): bool => filled($credito->salesperson));

        if ($conVendedor->isEmpty()) {
            return null;
        }

        if ($conVendedor->count() === 1) {
            return $conVendedor->first()->salesperson;
        }

        $elegido = $conVendedor
            ->sortByDesc(fn (Credit $credito): array => [
                (int) ($this->summary(collect([$credito]))['vencidas'] > 0),
                (float) $credito->pending_balance,
                (int) $credito->getKey(),
            ])
            ->first();

        return $elegido->salesperson;
    }

    /**
     * Gestiones de cobranza del cliente, de la más reciente a la más vieja.
     *
     * Son las que el vendedor necesita antes de llamar: qué se habló la última vez
     * y con quién. Se toman del cliente (no del crédito) porque la historia es suya
     * y sirve igual si mañana se le abre otro crédito. El límite sale de
     * config('quantum.statement.gestiones').
     *
     * @return array<int, array{fecha: ?string, persona: string, telefono: string, comentario: string}>
     */
    private function gestiones(Customer $cliente): array
    {
        $limite = max(0, (int) config('quantum.statement.gestiones', 5));

        if ($limite === 0) {
            return [];
        }

        return $cliente->gestiones()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn (Gestion $gestion): array => [
                'fecha' => $gestion->created_at?->format('d/m/Y H:i'),
                'persona' => (string) $gestion->persona,
                'telefono' => (string) $gestion->numero_telefono,
                'comentario' => (string) $gestion->comentario,
            ])
            ->values()
            ->all();
    }

}
