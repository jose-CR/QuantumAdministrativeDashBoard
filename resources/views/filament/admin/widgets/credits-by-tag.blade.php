{{--
    Widget de créditos agrupados por ETIQUETA del cliente (grupos plegables).

    Lo usan los dos informes del tablero:
      - cuotas que vencen en el rango (por crédito, con su huella);
      - cobrado en el rango (por crédito, con su huella).
    Cada fila llega ya formateada: huella, cliente, vendedor, «cantidad» y monto.
--}}
<div class="q-venc">

    <style>
        .q-venc { display: flex; flex-direction: column; gap: .85rem; }
        .q-venc-cabeza { display: flex; align-items: baseline; justify-content: space-between; gap: .75rem; }
        .q-venc-titulo { font-size: 1rem; font-weight: 700; }
        .q-venc-rango { font-size: .75rem; opacity: .6; }
        .q-venc-grupo {
            border: 1px solid rgba(128, 128, 128, .22);
            border-radius: .85rem;
            overflow: hidden;
        }
        .q-venc-grupo > summary {
            list-style: none; cursor: pointer; display: flex; align-items: center;
            gap: .6rem; padding: .7rem .9rem;
        }
        .q-venc-grupo > summary::-webkit-details-marker { display: none; }
        .q-venc-grupo > summary:hover { background: rgba(128, 128, 128, .07); }
        .q-venc-grupo[open] > summary {
            background: rgba(128, 128, 128, .05);
            border-bottom: 1px solid rgba(128, 128, 128, .18);
        }
        .q-venc-chev { width: 1rem; height: 1rem; flex: none; opacity: .45; transition: transform .15s ease; }
        .q-venc-grupo[open] .q-venc-chev { transform: rotate(90deg); }
        .q-venc-etiqueta {
            flex: 1; min-width: 0; font-size: .85rem; font-weight: 700;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .q-venc-chip {
            font-size: .7rem; opacity: .6; white-space: nowrap;
            border: 1px solid rgba(128, 128, 128, .25); border-radius: 999px; padding: .1rem .5rem;
        }
        .q-venc-monto { font-size: .85rem; font-weight: 700; white-space: nowrap; }
        .q-venc-monto--vencido { color: #b91c1c; }
        .q-venc-monto--cobrado { color: #15803d; }
        .q-venc-fila {
            display: flex; align-items: center; gap: .7rem;
            padding: .5rem .9rem; border-top: 1px solid rgba(128, 128, 128, .1);
        }
        .q-venc-fila:hover { background: rgba(128, 128, 128, .05); }
        .q-venc-huella {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .7rem; opacity: .55; flex: none;
            border: 1px dashed rgba(128, 128, 128, .35); border-radius: .4rem; padding: .1rem .4rem;
        }
        .q-venc-cliente { flex: 1; min-width: 0; font-size: .82rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .q-venc-vendedor { font-size: .72rem; opacity: .55; white-space: nowrap; }
        .q-venc-cuotas { font-size: .72rem; opacity: .6; white-space: nowrap; }
        .q-venc-fila-monto { font-size: .8rem; font-weight: 600; white-space: nowrap; }
        .q-venc-total {
            display: flex; justify-content: space-between; align-items: center;
            border-top: 2px solid rgba(128, 128, 128, .3); padding-top: .6rem;
            font-size: .9rem; font-weight: 700;
        }
        .q-venc-vacio {
            border: 1px dashed rgba(128, 128, 128, .35); border-radius: .85rem;
            padding: 2rem 1.5rem; text-align: center; font-size: .85rem; opacity: .7;
        }
        @media (max-width: 640px) {
            .q-venc-vendedor { display: none; }
            .q-venc-fila { align-items: flex-start; }
        }
    </style>

    <div class="q-venc-cabeza">
        <span class="q-venc-titulo">{{ $titulo }}</span>
        <span class="q-venc-rango">{{ __('ui.widgets.range_help', $rango) }}</span>
    </div>

    @forelse ($grupos as $grupo)
        <details class="q-venc-grupo" @if ($loop->count === 1) open @endif>
            <summary>
                <x-filament::icon icon="heroicon-m-chevron-right" class="q-venc-chev" />

                <span class="q-venc-etiqueta">{{ $grupo['etiqueta'] }}</span>

                <span class="q-venc-chip">{{ trans_choice('ui.widgets.credit_count', $grupo['creditos']) }}</span>

                <span class="q-venc-monto q-venc-monto--{{ $tono }}">{{ number_format($grupo['total'], 2) }}</span>
            </summary>

            @foreach ($grupo['filas'] as $fila)
                <div class="q-venc-fila">
                    <span class="q-venc-huella" title="{{ $fila['huella'] ?: $fila['customer'] }}">{{ $fila['huella'] ? substr($fila['huella'], 0, 8) : '—' }}</span>

                    <span class="q-venc-cliente" title="{{ $fila['customer'] }}">{{ $fila['customer'] }}</span>

                    <span class="q-venc-vendedor">{{ $fila['vendedor'] }}</span>

                    <span class="q-venc-cuotas">{{ $fila['cantidad'] }}</span>

                    <span class="q-venc-fila-monto">{{ number_format($fila['amount'], 2) }}</span>
                </div>
            @endforeach
        </details>
    @empty
        <div class="q-venc-vacio">{{ $vacio }}</div>
    @endforelse

    @if (count($grupos) > 0)
        <div class="q-venc-total">
            <span>{{ __('ui.widgets.total') }}</span>
            <span>{{ number_format($total, 2) }}</span>
        </div>
    @endif

</div>
