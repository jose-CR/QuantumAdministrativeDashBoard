<?php

namespace App\Filament\Admin\Resources\Administration\Outflows\Schemas;

use App\Models\Article;
use App\Models\Attachment;
use App\Models\Outflow;
use App\Support\Catalogs\AreasCatalog;
use App\Support\Catalogs\CompaniesCatalog;
use App\Support\DocumentTypes;
use Throwable;
use App\Utils\Filament\FilamentSearch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OutflowForm
{
    /**
     * Empresas para el select: las del catálogo JSON (las inactivas marcadas) más las que
     * quedaron como texto libre en egresos viejos. Sin la unión, editar un egreso
     * anterior falla la validación del select porque su empresa no está en la lista.
     *
     * @return array<string, string>
     */
    public static function companyOptions(): array
    {
        try {
            $catalogo = app(CompaniesCatalog::class)->all();
        } catch (Throwable) {
            $catalogo = [];
        }

        $opciones = [];
        $enCatalogo = [];

        foreach ($catalogo as $empresa) {
            $nombre = $empresa['name'];
            $enCatalogo[mb_strtolower($nombre)] = true;

            $etiqueta = $empresa['active']
                ? $nombre
                : $nombre . ' · ' . __('ui.general.inactive');

            $opciones[$etiqueta] = $nombre;
        }

        $usadas = Outflow::query()
            ->select('company')
            ->distinct()
            ->orderBy('company')
            ->pluck('company');

        foreach ($usadas as $nombre) {
            if (filled($nombre) && ! isset($enCatalogo[mb_strtolower((string) $nombre)])) {
                $opciones[(string) $nombre] = (string) $nombre;
            }
        }

        ksort($opciones);

        return $opciones;
    }

    /**
     * Áreas para el select: las del catálogo JSON más las que quedaron como texto
     * libre en egresos viejos. Sin la unión, editar un egreso anterior falla la
     * validación del select porque su área no está en la lista.
     *
     * @return array<string, string>
     */
    public static function areaOptions(): array
    {
        try {
            $catalogo = app(AreasCatalog::class)->all();
        } catch (Throwable) {
            $catalogo = [];
        }

        $opciones = [];
        $enCatalogo = [];

        foreach ($catalogo as $area) {
            $area = (string) $area;

            if ($area === '') {
                continue;
            }

            $enCatalogo[mb_strtolower($area)] = true;
            $opciones[$area] = $area;
        }

        $usadas = Outflow::query()
            ->select('area')
            ->distinct()
            ->orderBy('area')
            ->pluck('area');

        foreach ($usadas as $area) {
            if (filled($area) && ! isset($enCatalogo[mb_strtolower((string) $area)])) {
                $opciones[(string) $area] = (string) $area;
            }
        }

        ksort($opciones);

        return $opciones;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('invoice_date')
                    ->label(__('resources.flow.outflow.date'))
                    ->required(),
                
                // Las empresas salen del catálogo JSON (General → Empresas). Se suman
                // las que ya están guardadas como texto en egresos viejos: si el select
                // no las ofrece, editar un egreso anterior falla la validación.
                Select::make('company')
                    ->label(__('resources.flow.outflow.company'))
                    ->options(fn (): array => static::companyOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                TextInput::make('invoice_code')
                    ->label(__('resources.flow.outflow.cod_invoice'))
                    ->required(),

                // Tipo de documento de la compra/gasto.
                Select::make('document_type')
                    ->label(__('ui.document_types.label'))
                    ->options(DocumentTypes::options(DocumentTypes::outflow()))
                    ->native(false)
                    ->placeholder(__('ui.document_types.unspecified')),

                RichEditor::make('description')
                    ->label(__('resources.flow.outflow.description')),

                TextInput::make('quantity')
                    ->label(__('resources.flow.outflow.quantity'))
                    ->numeric()
                    ->required(),

                TextInput::make('amount')
                    ->label(__('resources.flow.outflow.amount'))
                    ->numeric()
                    ->required(),

                Select::make('area')
                    ->label(__('resources.flow.outflow.area'))
                    ->options(fn (): array => static::areaOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Section::make('Article')
                    ->description(__('ui.outflow.items_help'))
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                FilamentSearch::searchable(
                                    Select::make('article_id')
                                        ->label(__('ui.outflow.item'))
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set): void {
                                            if ($articulo = Article::find($state)) {
                                                $set('price', (float) $articulo->cash_price);
                                            }
                                        }),
                                    Article::query()->where('tracking', Article::TRACKING_NONE)->orderBy('name'),
                                    ['name', 'sku', 'brand', 'model'],
                                    fn (Article $articulo): string => "{$articulo->full_name} (stock: {$articulo->stock})",
                                ),

                                TextInput::make('quantity')
                                    ->label(__('ui.outflow.quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),

                                TextInput::make('price')
                                    ->label(__('ui.outflow.unit_price'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('ui.outflow.add_item'))
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),

                FileUpload::make('attachment_uploads')
                    ->label(__('resources.flow.attachment'))
                    ->multiple()
                    ->disk('attachments')
                    ->storeFileNamesIn('file_names')
                    ->preserveFilenames()
                    ->downloadable()
                    ->openable()
                    ->previewable()
                    ->maxFiles(10)
                    ->afterStateHydrated(
                        function (
                            FileUpload $component,
                            ?Outflow $record
                        ) {
                            if (! $record) {
                                return;
                            }

                            $component->state(
                                $record->attachments
                                    ->pluck('path')
                                    ->toArray()
                            );
                        }
                    ),


            ]);
    }
}
