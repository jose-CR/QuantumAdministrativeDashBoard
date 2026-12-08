{{--
    Adjuntos del cliente.

    Diseno: una linea de resumen, pestanas y bloques plegables. Cada archivo es una
    fila con vista previa (miniatura si es imagen), nombre, peso y fecha, y las
    acciones a la derecha. Los grupos cerrados ocupan una sola linea, asi un cliente
    con cien cuotas no alarga la pagina: se abre el grupo que interesa y su lista
    hace scroll dentro del bloque.
--}}
<div class="q-adj" x-data="{ ver: '', nombre: '' }" @keydown.escape.window="ver = ''">

    <style>
        .q-adj { display: flex; flex-direction: column; gap: 1rem; }
        .q-adj-resumen {
            display: flex; align-items: center; justify-content: space-between;
            gap: .75rem; font-size: .75rem; opacity: .6; margin-top: -.25rem;
        }
        .q-adj-grupo {
            border: 1px solid rgba(128, 128, 128, .22);
            border-radius: .85rem;
            overflow: hidden;
        }
        .q-adj-grupo > summary {
            list-style: none; cursor: pointer; display: flex; align-items: center;
            gap: .6rem; padding: .7rem .9rem;
        }
        .q-adj-grupo > summary::-webkit-details-marker { display: none; }
        .q-adj-grupo > summary:hover { background: rgba(128, 128, 128, .07); }
        .q-adj-grupo[open] > summary {
            background: rgba(128, 128, 128, .05);
            border-bottom: 1px solid rgba(128, 128, 128, .18);
        }
        .q-adj-chev { width: 1rem; height: 1rem; flex: none; opacity: .45; transition: transform .15s ease; }
        .q-adj-grupo[open] .q-adj-chev { transform: rotate(90deg); }
        .q-adj-grupo-titulo {
            flex: 1; min-width: 0; font-size: .8rem; font-weight: 600;
            letter-spacing: .02em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .q-adj-grupo-cuenta {
            font-size: .7rem; opacity: .55; white-space: nowrap;
            border: 1px solid rgba(128, 128, 128, .25); border-radius: 999px; padding: .1rem .5rem;
        }
        .q-adj-lista { max-height: 20rem; overflow-y: auto; }
        .q-adj-fila {
            display: flex; align-items: center; gap: .75rem;
            padding: .6rem .9rem; border-top: 1px solid rgba(128, 128, 128, .12);
        }
        .q-adj-fila:first-child { border-top: 0; }
        .q-adj-fila:hover { background: rgba(128, 128, 128, .06); }
        .q-adj-thumb {
            width: 2.5rem; height: 2.5rem; flex: none; border-radius: .6rem; overflow: hidden;
            display: grid; place-items: center; background: rgba(128, 128, 128, .12);
        }
        .q-adj-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .q-adj-thumb svg { width: 1.25rem; height: 1.25rem; opacity: .55; }
        .q-adj-datos { min-width: 0; flex: 1; }
        .q-adj-nombre {
            display: block; font-size: .85rem; font-weight: 600; color: inherit;
            text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .q-adj-nombre:hover { text-decoration: underline; }
        .q-adj-meta { font-size: .72rem; opacity: .6; margin-top: .1rem; }
        .q-adj-acciones { display: flex; align-items: center; gap: .4rem; flex: none; }
        .q-adj-vacio {
            display: flex; flex-direction: column; align-items: center; gap: .5rem;
            border: 1px dashed rgba(128, 128, 128, .35); border-radius: .85rem;
            padding: 2rem 1.5rem; text-align: center; font-size: .85rem; opacity: .7;
        }
        .q-adj-vacio svg { width: 1.75rem; height: 1.75rem; opacity: .5; }
        .q-adj [x-cloak] { display: none !important; }
        .q-adj-thumb-clic {
            border: 0; padding: 0; cursor: zoom-in;
            background: rgba(128, 128, 128, .12); font: inherit; color: inherit;
        }
        .q-adj-thumb-clic img { transition: transform .15s ease; }
        .q-adj-thumb-clic:hover img { transform: scale(1.07); }
        .q-adj-preview {
            position: fixed; inset: 0; z-index: 60; padding: 1.5rem;
            display: flex; align-items: center; justify-content: center;
            background: rgba(0, 0, 0, .78);
        }
        .q-adj-preview-caja {
            display: flex; flex-direction: column; max-width: min(92vw, 62rem);
            max-height: 88vh; background: #0b0b0b; color: #f5f5f5;
            border: 1px solid rgba(255, 255, 255, .14); border-radius: .9rem; overflow: hidden;
        }
        .q-adj-preview-cabeza {
            display: flex; align-items: center; gap: .75rem;
            padding: .6rem .5rem .6rem 1rem; border-bottom: 1px solid rgba(255, 255, 255, .1);
        }
        .q-adj-preview-nombre {
            flex: 1; min-width: 0; font-size: .85rem; font-weight: 600;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .q-adj-preview-cuerpo { overflow: auto; display: grid; place-items: center; padding: .75rem; }
        .q-adj-preview-cuerpo img { max-width: 100%; max-height: 70vh; border-radius: .4rem; display: block; }
        .q-adj-preview-pie {
            display: flex; justify-content: flex-end; gap: .5rem;
            padding: .6rem 1rem; border-top: 1px solid rgba(255, 255, 255, .1);
        }
        .q-adj-preview-pie a, .q-adj-preview-pie button {
            font-size: .78rem; padding: .35rem .7rem; border-radius: .5rem; cursor: pointer;
            border: 1px solid rgba(255, 255, 255, .2); background: transparent;
            color: #f5f5f5; text-decoration: none;
        }
        .q-adj-preview-pie a:hover, .q-adj-preview-pie button:hover { background: rgba(255, 255, 255, .1); }
        @media (max-width: 640px) {
            .q-adj-fila { align-items: flex-start; }
            .q-adj-grupo-titulo { white-space: normal; }
        }
    </style>

    {{-- Los tres grupos: creditos, cuotas y sueltos --}}
    <x-filament::tabs>
        <x-filament::tabs.item
            wire:click="setTab('credits')"
            :active="$tab === 'credits'"
            icon="heroicon-m-credit-card"
            :badge="$this->counts['credits']"
        >
            {{ __('ui.attachments.tab_credits') }}
        </x-filament::tabs.item>

        <x-filament::tabs.item
            wire:click="setTab('installments')"
            :active="$tab === 'installments'"
            icon="heroicon-m-calendar-days"
            :badge="$this->counts['installments']"
        >
            {{ __('ui.attachments.tab_installments') }}
        </x-filament::tabs.item>

        <x-filament::tabs.item
            wire:click="setTab('loose')"
            :active="$tab === 'loose'"
            icon="heroicon-m-document"
            :badge="$this->counts['loose']"
        >
            {{ __('ui.attachments.tab_loose') }}
        </x-filament::tabs.item>
    </x-filament::tabs>

    @if ($this->resumen['cantidad'] > 0)
        <div class="q-adj-resumen">
            <span>{{ $this->resumen['grupos'] }}</span>
            <span>
                {{ trans_choice('ui.attachments.files_count', $this->resumen['cantidad']) }}
                &middot; {{ $this->resumen['peso'] }}
            </span>
        </div>
    @endif

    @forelse ($this->grupos as $grupo)
        {{-- Con un solo grupo no tiene sentido hacerlo plegar: se abre solo. --}}
        <details class="q-adj-grupo"@if (count($this->grupos) === 1) open @endif>
            <summary>
                <x-filament::icon icon="heroicon-m-chevron-right" class="q-adj-chev" />

                <span class="q-adj-grupo-titulo">{{ $grupo['titulo'] }}</span>

                <span class="q-adj-grupo-cuenta">
                    {{ trans_choice('ui.attachments.files_count', $grupo['archivos']->count()) }}
                </span>
            </summary>

            <div class="q-adj-lista">
                @foreach ($grupo['archivos'] as $archivo)
                    <div class="q-adj-fila">
                        @if ($archivo->is_image)
                            <button
                                type="button"
                                class="q-adj-thumb q-adj-thumb-clic"
                                @click="ver = @js($archivo->url); nombre = @js($archivo->original_name ?? basename($archivo->path))"
                                :aria-label="@js(__('ui.attachments.preview'))"
                                title="{{ __('ui.attachments.preview') }}"
                            >
                                <img src="{{ $archivo->url }}" alt="{{ $archivo->original_name ?? basename($archivo->path) }}" loading="lazy">
                            </button>
                        @else
                            <div class="q-adj-thumb">
                                <x-filament::icon icon="heroicon-o-document-text" />
                            </div>
                        @endif

                        <div class="q-adj-datos">
                            @if ($archivo->is_image)
                                <a
                                    class="q-adj-nombre"
                                    href="{{ $archivo->url }}"
                                    @click.prevent="ver = @js($archivo->url); nombre = @js($archivo->original_name ?? basename($archivo->path))"
                                    title="{{ __('ui.attachments.preview') }}"
                                >
                                    {{ $archivo->original_name ?? basename($archivo->path) }}
                                </a>
                            @else
                                <a
                                    class="q-adj-nombre"
                                    href="{{ $archivo->url }}"
                                    target="_blank"
                                    rel="noopener"
                                    title="{{ $archivo->original_name ?? basename($archivo->path) }}"
                                >
                                    {{ $archivo->original_name ?? basename($archivo->path) }}
                                </a>
                            @endif

                            <div class="q-adj-meta">
                                {{ $archivo->formatted_size }} &middot; {{ $archivo->created_at?->format('d/m/Y') }}
                            </div>
                        </div>

                        <div class="q-adj-acciones">
                            <x-filament::icon-button
                                tag="a"
                                :href="$archivo->url"
                                target="_blank"
                                rel="noopener"
                                icon="heroicon-m-arrow-down-tray"
                                color="gray"
                                size="sm"
                                :tooltip="__('ui.attachments.open')"
                            />

                            <x-confirm-button
                                :action="'delete(' . $archivo->id . ')'"
                                :label="__('ui.attachments.delete')"
                                :heading="__('ui.confirm.delete_title')"
                                :description="__('ui.confirm.delete_description')"
                                :confirm-label="__('ui.confirm.accept')"
                            />
                        </div>
                    </div>
                @endforeach
            </div>
        </details>
    @empty
        <div class="q-adj-vacio">
            <x-filament::icon icon="heroicon-o-paper-clip" />

            <span>
                {{ match ($tab) {
                    'credits' => __('ui.attachments.empty_credits'),
                    'installments' => __('ui.attachments.empty_installments'),
                    default => __('ui.attachments.empty_loose'),
                } }}
            </span>

            <span style="font-size:.75rem">
                {{ __('ui.attachments.section_help') }}
            </span>
        </div>
    @endforelse

    {{-- Vista previa de la imagen sin salir de la ficha. --}}
    <div
        class="q-adj-preview"
        x-show="ver"
        x-cloak
        @click.self="ver = ''"
        role="dialog"
        aria-modal="true"
    >
        <div class="q-adj-preview-caja">
            <div class="q-adj-preview-cabeza">
                <span class="q-adj-preview-nombre" x-text="nombre"></span>

                <x-filament::icon-button
                    icon="heroicon-m-x-mark"
                    color="gray"
                    size="sm"
                    x-on:click="ver = ''"
                    :tooltip="__('ui.attachments.close')"
                />
            </div>

            <div class="q-adj-preview-cuerpo">
                <img :src="ver" :alt="nombre">
            </div>

            <div class="q-adj-preview-pie">
                <a :href="ver" target="_blank" rel="noopener">{{ __('ui.attachments.open_tab') }}</a>
                <button type="button" @click="ver = ''">{{ __('ui.attachments.close') }}</button>
            </div>
        </div>
    </div>

</div>
