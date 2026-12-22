{{--
    Estado de cuenta dentro de la ficha del cliente.

    Regla if/else: crédito con saldo -> créditos; sin crédito pero con facturas con
    saldo -> facturas pendientes; las dos -> dos bloques separados; nada pendiente ->
    aviso «sin saldo» + historial pagado. Arriba siempre el resumen (facturado,
    abonado, saldo, vencido, por vencer).
--}}
<div class="q-stmt">

    <style>
        .q-stmt { display: flex; flex-direction: column; gap: 1rem; }
        .q-stmt-resumen {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(7rem, 1fr)); gap: .6rem;
        }
        .q-stmt-cifra {
            border: 1px solid rgba(128, 128, 128, .22); border-radius: .8rem; padding: .65rem .8rem;
            display: flex; flex-direction: column; gap: .15rem;
        }
        .q-stmt-cifra-nombre { font-size: .7rem; opacity: .55; letter-spacing: .02em; }
        .q-stmt-cifra-valor { font-size: 1rem; font-weight: 700; }
        .q-stmt-cifra.danger .q-stmt-cifra-valor { color: #dc2626; }
        .q-stmt-cifra.warn .q-stmt-cifra-valor { color: #d97706; }
        .q-stmt-cifra.ok .q-stmt-cifra-valor { color: #16a34a; }
        .q-stmt-bloque { border: 1px solid rgba(128, 128, 128, .22); border-radius: .85rem; overflow: hidden; }
        .q-stmt-bloque-titulo {
            display: flex; align-items: center; gap: .5rem; padding: .65rem .9rem;
            font-size: .8rem; font-weight: 600; letter-spacing: .02em;
            background: rgba(128, 128, 128, .05); border-bottom: 1px solid rgba(128, 128, 128, .16);
        }
        .q-stmt-tabla { width: 100%; border-collapse: collapse; font-size: .78rem; }
        .q-stmt-tabla th {
            text-align: left; font-weight: 600; opacity: .55; padding: .45rem .6rem;
            border-bottom: 1px solid rgba(128, 128, 128, .14); white-space: nowrap;
        }
        .q-stmt-tabla td { padding: .45rem .6rem; border-bottom: 1px solid rgba(128, 128, 128, .08); }
        .q-stmt-tabla tr:last-child td { border-bottom: 0; }
        .q-stmt-tabla .num { text-align: right; font-variant-numeric: tabular-nums; }
        .q-stmt-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .72rem; opacity: .75; }
        .q-stmt-credito { border-bottom: 1px solid rgba(128, 128, 128, .12); }
        .q-stmt-credito:last-child { border-bottom: 0; }
        .q-stmt-credito > summary {
            list-style: none; cursor: pointer; display: flex; align-items: center; gap: .7rem;
            padding: .7rem .9rem;
        }
        .q-stmt-credito > summary::-webkit-details-marker { display: none; }
        .q-stmt-credito > summary:hover { background: rgba(128, 128, 128, .06); }
        .q-stmt-credito-datos { flex: 1; display: flex; flex-wrap: wrap; gap: .4rem 1.4rem; min-width: 0; }
        .q-stmt-credito-dato { display: flex; flex-direction: column; }
        .q-stmt-credito-dato-nombre { font-size: .66rem; opacity: .5; }
        .q-stmt-credito-dato-valor { font-size: .82rem; font-weight: 600; }
        .q-stmt-chev { width: 1rem; height: 1rem; flex: none; opacity: .45; transition: transform .15s ease; }
        .q-stmt-credito[open] .q-stmt-chev { transform: rotate(90deg); }
        .q-stmt-pill {
            display: inline-block; border-radius: 999px; padding: .05rem .5rem; font-size: .7rem;
            font-weight: 600; border: 1px solid rgba(128, 128, 128, .25);
        }
        .q-stmt-vacio {
            display: flex; flex-direction: column; align-items: center; gap: .5rem;
            border: 1px dashed rgba(128, 128, 128, .35); border-radius: .85rem;
            padding: 1.5rem; text-align: center; font-size: .85rem; opacity: .75;
        }
        .q-stmt-vacio-titulo { font-weight: 600; }
        .q-stmt-scroll { max-height: 18rem; overflow-y: auto; }
    </style>

    {{-- Resumen: facturado, abonado, saldo, vencido, por vencer --}}
    <div class="q-stmt-resumen">
        <div class="q-stmt-cifra">
            <span class="q-stmt-cifra-nombre">{{ __('ui.statement_panel.facturado') }}</span>
            <span class="q-stmt-cifra-valor">${{ number_format($this->datos['resumen']['facturado'], 2) }}</span>
        </div>
        <div class="q-stmt-cifra">
            <span class="q-stmt-cifra-nombre">{{ __('ui.statement_panel.abonado') }}</span>
            <span class="q-stmt-cifra-valor">${{ number_format($this->datos['resumen']['abonado'], 2) }}</span>
        </div>
        <div class="q-stmt-cifra @if ($this->datos['resumen']['saldo'] > 0) danger @else ok @endif">
            <span class="q-stmt-cifra-nombre">{{ __('ui.statement_panel.saldo') }}</span>
            <span class="q-stmt-cifra-valor">${{ number_format($this->datos['resumen']['saldo'], 2) }}</span>
        </div>
        <div class="q-stmt-cifra @if ($this->datos['resumen']['vencido'] > 0) danger @else ok @endif">
            <span class="q-stmt-cifra-nombre">{{ __('ui.statement_panel.vencido') }}</span>
            <span class="q-stmt-cifra-valor">${{ number_format($this->datos['resumen']['vencido'], 2) }}</span>
        </div>
        <div class="q-stmt-cifra @if ($this->datos['resumen']['por_vencer'] > 0) warn @else ok @endif">
            <span class="q-stmt-cifra-nombre">{{ __('ui.statement_panel.por_vencer') }}</span>
            <span class="q-stmt-cifra-valor">${{ number_format($this->datos['resumen']['por_vencer'], 2) }}</span>
        </div>
    </div>

    {{-- Créditos con saldo --}}
    @if ($this->datos['tiene_creditos'])
        <div class="q-stmt-bloque">
            <div class="q-stmt-bloque-titulo">
                <x-filament::icon icon="heroicon-m-credit-card" style="width:1rem;height:1rem;opacity:.6" />
                {{ __('ui.statement_panel.creditos') }}
            </div>

            @foreach ($this->datos['creditos'] as $credito)
                <details class="q-stmt-credito" open>
                    <summary>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="q-stmt-chev" />

                        <div class="q-stmt-credito-datos">
                            <div class="q-stmt-credito-dato">
                                <span class="q-stmt-credito-dato-nombre">{{ __('ui.fingerprint.label') }}</span>
                                <span class="q-stmt-credito-dato-valor q-stmt-mono">{{ $credito['huella'] ?? '—' }}</span>
                            </div>
                            <div class="q-stmt-credito-dato">
                                <span class="q-stmt-credito-dato-nombre">{{ __('ui.statement_panel.cuota') }}</span>
                                <span class="q-stmt-credito-dato-valor">${{ number_format($credito['cuota_monto'], 2) }}</span>
                            </div>
                            <div class="q-stmt-credito-dato">
                                <span class="q-stmt-credito-dato-nombre">{{ __('ui.statement_panel.saldo') }}</span>
                                <span class="q-stmt-credito-dato-valor">${{ number_format($credito['saldo_credito'], 2) }}</span>
                            </div>
                            <div class="q-stmt-credito-dato">
                                <span class="q-stmt-credito-dato-nombre">{{ __('ui.statement_panel.vencidas') }}</span>
                                <span class="q-stmt-credito-dato-valor">{{ $credito['vencidas'] }}</span>
                            </div>
                        </div>
                    </summary>

                    @if (count($credito['cuotas']) > 0)
                        <div class="q-stmt-scroll">
                            <table class="q-stmt-tabla">
                                <thead>
                                    <tr>
                                        <th>{{ __('ui.statement_panel.cuota_num') }}</th>
                                        <th>{{ __('ui.statement_panel.vence') }}</th>
                                        <th class="num">{{ __('ui.statement_panel.monto') }}</th>
                                        <th class="num">{{ __('ui.statement_panel.pagado') }}</th>
                                        <th class="num">{{ __('ui.statement_panel.saldo') }}</th>
                                        <th>{{ __('ui.statement_panel.estado') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($credito['cuotas'] as $cuota)
                                        <tr>
                                            <td>#{{ $cuota['numero'] }}</td>
                                            <td>{{ $cuota['vence'] }}</td>
                                            <td class="num">${{ number_format($cuota['monto'], 2) }}</td>
                                            <td class="num">${{ number_format($cuota['pagado'], 2) }}</td>
                                            <td class="num">${{ number_format($cuota['saldo'], 2) }}</td>
                                            <td>
                                                <span class="q-stmt-pill"
                                                    style="color: {{ match ($cuota['estado']) { 'paid' => '#16a34a', 'late' => '#dc2626', default => '#6b7280' } }};"
                                                >
                                                    {{ __('ui.installment_status.' . $cuota['estado']) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </details>
            @endforeach
        </div>
    @endif

    {{-- Facturas pendientes (sin crédito que las cubra) --}}
    @if ($this->datos['tiene_facturas'])
        <div class="q-stmt-bloque">
            <div class="q-stmt-bloque-titulo">
                <x-filament::icon icon="heroicon-m-document-text" style="width:1rem;height:1rem;opacity:.6" />
                {{ __('ui.statement_panel.facturas_pendientes') }}
            </div>

            <table class="q-stmt-tabla">
                <thead>
                    <tr>
                        <th>{{ __('ui.statement_panel.factura') }}</th>
                        <th>{{ __('ui.statement_panel.fecha') }}</th>
                        <th class="num">{{ __('ui.statement_panel.monto') }}</th>
                        <th class="num">{{ __('ui.statement_panel.abono') }}</th>
                        <th class="num">{{ __('ui.statement_panel.saldo') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->datos['facturas_pendientes'] as $factura)
                        <tr>
                            <td>{{ $factura['numero'] }}</td>
                            <td>{{ $factura['fecha'] }}</td>
                            <td class="num">${{ number_format($factura['cargo'], 2) }}</td>
                            <td class="num">${{ number_format($factura['abono'], 2) }}</td>
                            <td class="num">${{ number_format($factura['saldo'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Nada pendiente: aviso + historial pagado --}}
    @if ($this->datos['sin_saldo'])
        <div class="q-stmt-vacio">
            <x-filament::icon icon="heroicon-m-check-circle" style="width:1.75rem;height:1.75rem;opacity:.5" />
            <span class="q-stmt-vacio-titulo">{{ __('ui.statement_panel.sin_saldo') }}</span>
            <span style="font-size:.75rem">{{ __('ui.statement_panel.sin_saldo_help') }}</span>
        </div>

        @if (count($this->datos['facturas_pagadas']) > 0)
            <div class="q-stmt-bloque">
                <div class="q-stmt-bloque-titulo">
                    <x-filament::icon icon="heroicon-m-clock" style="width:1rem;height:1rem;opacity:.6" />
                    {{ __('ui.statement_panel.historial_pagado') }}
                </div>

                <table class="q-stmt-tabla">
                    <thead>
                        <tr>
                            <th>{{ __('ui.statement_panel.fecha') }}</th>
                            <th>{{ __('ui.statement_panel.factura') }}</th>
                            <th class="num">{{ __('ui.statement_panel.monto') }}</th>
                            <th class="num">{{ __('ui.statement_panel.abono') }}</th>
                            <th>{{ __('ui.statement_panel.metodo') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->datos['facturas_pagadas'] as $factura)
                            <tr>
                                <td>{{ $factura['fecha'] }}</td>
                                <td>{{ $factura['numero'] }}</td>
                                <td class="num">${{ number_format($factura['cargo'], 2) }}</td>
                                <td class="num">${{ number_format($factura['abono'], 2) }}</td>
                                <td>{{ $factura['metodo'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

</div>
