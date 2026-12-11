<?php

namespace App\Filament\Admin\Resources\Credits\Loans\Schemas;

use App\Models\Article;
use App\Models\ArticleUnit;
use App\Models\Customer;
use App\Models\Transportation;
use App\Services\LoanCalculatorService;
use App\Support\ElSalvadorCatalogo;
use App\Support\Salespeople;
use App\Utils\Filament\FilamentSearch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class LoansForm
{
    /**
     * Suma del repetidor de bienes: precio unitario por cantidad.
     *
     * La fila que se está eligiendo puede venir en $type/$id porque el estado del
     * formulario todavía no la tiene: si coincide, se usa el precio/cantidad nuevos.
     *
     * @param  iterable<int|string, array<string, mixed>>  $items
     */
    protected static function itemsTotal(
        iterable $items,
        ?string $type = null,
        int|string|null $id = null,
        ?float $price = null,
        ?int $quantity = null,
    ): float {
        $total = 0.0;

        foreach ($items as $item) {
            $esLaFila = $type !== null
                && ($item['item_type'] ?? null) === $type
                && (string) ($item['item_id'] ?? '') === (string) $id;

            $precio = $esLaFila && $price !== null ? $price : (float) ($item['price'] ?? 0);
            $cantidad = $esLaFila && $quantity !== null ? $quantity : (int) ($item['quantity'] ?? 1);

            $total += $precio * max(1, $cantidad);
        }

        return round($total, 2);
    }

    /**
     * Con interés fijo la tasa manda: la cuota es el resultado del cálculo.
     *
     * Se escribe en el formulario mientras se carga, para que el usuario vea lo
     * que va a pagar. Al guardar, el servicio vuelve a calcular: esto es solo la
     * vista previa y no reemplaza el cálculo del servidor.
     */
    protected static function applyFixedRate(callable $set, Get $get): void
    {
        if ($get('interest_type') !== 'fixed') {
            return;
        }

        try {
            $cotizacion = app(LoanCalculatorService::class)->calculate([
                'initial_amount' => (float) $get('initial_amount'),
                'down_payment' => (float) ($get('down_payment') ?? 0),
                'installments' => (int) ($get('installments') ?? 0),
                // En modo fijo la cuota se calcula: este valor no se usa.
                'installment_amount' => 1,
                'interest_type' => 'fixed',
                'interest_rate' => (float) ($get('interest_rate') ?? 0),
            ]);
        } catch (\Throwable) {
            // Datos incompletos: se deja como está y el guardado vuelve a calcular.
            return;
        }

        $set('installment_amount', $cotizacion['installment_amount']);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('loan')
                    ->tabs([
                        Tabs\Tab::make(__('ui.credits.label'))
                            ->schema([
                                FilamentSearch::searchable(
                                    Select::make('customer_id')
                                        ->label(__('ui.credits.customer'))
                                        ->relationship('client', 'full_name')
                                        ->required()
                                        ->columnSpanFull(),
                                    Customer::query(),
                                    ['full_name', 'document_number', 'phone'],
                                    ['full_name', 'document_number'],
                                ),

                                Repeater::make('items')
                                    ->relationship('items')
                                    ->label('Bienes / Servicios')
                                    ->schema([
                                        Select::make('item_type')
                                            ->label('Tipo')
                                            ->options([
                                                ArticleUnit::class => __('resources.credits.credits.vehicle'),
                                                Article::class => __('ui.credits.article_by_quantity'),
                                                Transportation::class => 'Transporte',
                                            ])
                                            ->required()
                                            ->live()
                                            ->columnSpan(1)
                                            ->afterStateUpdated(function (callable $set, Get $get) {

                                                $oldAmount = (float) ($get('price') ?? 0)
                                                    * max(1, (int) ($get('quantity') ?? 1));

                                                $items = $get('../../items') ?? [];

                                                $set(
                                                    '../../initial_amount',
                                                    round(self::itemsTotal($items) - $oldAmount, 2)
                                                );

                                                $set('item_id', null);
                                                $set('price', null);
                                                $set('quantity', 1);

                                            }),

                                        Select::make('item_id')
                                            ->label(
                                                fn (Get $get) => match ($get('item_type')) {
                                                    Transportation::class => 'Transporte',
                                                    Article::class => __('ui.credits.article'),
                                                    default => __('resources.credits.credits.vehicle'),
                                                }
                                            )
                                            ->required()
                                            ->searchable()
                                            ->live()
                                            ->columnSpan(2)

                                            /*
                                             * BÚSQUEDA (VEHÍCULOS Y TRANSPORTES EN UNA SOLA FUNCIÓN)
                                             *
                                             * IMPORTANTE: getSearchResultsUsing() NO es aditivo.
                                             * Solo puede haber UNA llamada a este método por Select;
                                             * si se llama dos veces, la segunda sobrescribe a la
                                             * primera por completo. Por eso ambos casos (vehículos
                                             * y transportes) van dentro del mismo closure.
                                             */
                                            ->getSearchResultsUsing(function (string $search, Get $get) {

                                                $search = mb_strtolower(trim($search));

                                                if ($search === '') {
                                                    return [];
                                                }

                                                /*
                                                 * VEHÍCULOS
                                                 */
                                                if ($get('item_type') === ArticleUnit::class) {
                                                    return ArticleUnit::query()
                                                        ->with('article')
                                                        ->where('status', 'available')
                                                        ->where(function ($query) use ($search) {
                                                            $query->where('vin', 'ilike', "%{$search}%")
                                                                ->orWhere('color', 'ilike', "%{$search}%")
                                                                ->orWhere('plate', 'ilike', "%{$search}%")
                                                                ->orWhereHas('article', function ($query) use ($search) {
                                                                    // `name` cubre los artículos serializados que no
                                                                    // son vehículos (batería con serie, por ejemplo).
                                                                    $query->where('name', 'ilike', "%{$search}%")
                                                                        ->orWhere('sku', 'ilike', "%{$search}%")
                                                                        ->orWhere('brand', 'ilike', "%{$search}%")
                                                                        ->orWhere('model', 'ilike', "%{$search}%");
                                                                });
                                                        })
                                                        ->get()
                                                        ->mapWithKeys(fn (ArticleUnit $unit) => [
                                                            $unit->id => $unit->display_name,
                                                        ])
                                                        ->toArray();
                                                }

                                                /*
                                                 * TRANSPORTES
                                                 */
                                                if ($get('item_type') === Transportation::class) {
                                                    return Transportation::query()
                                                        ->get()
                                                        ->filter(
                                                            function (
                                                                Transportation $transportation
                                                            ) use ($search) {
                                                                $department =
                                                                    ElSalvadorCatalogo::departmentName(
                                                                        $transportation->department
                                                                    );

                                                                $municipality =
                                                                    ElSalvadorCatalogo::municipalityName(
                                                                        $transportation->department,
                                                                        $transportation->municipality
                                                                    );

                                                                $district =
                                                                    ElSalvadorCatalogo::districtName(
                                                                        $transportation->municipality,
                                                                        $transportation->district
                                                                    );

                                                                $location =
                                                                    sprintf(
                                                                        '%s / %s / %s',
                                                                        $department,
                                                                        $municipality,
                                                                        $district
                                                                    );

                                                                return str_contains(
                                                                    mb_strtolower(
                                                                        $location
                                                                    ),
                                                                    $search
                                                                );
                                                            }
                                                        )
                                                        ->take(50)
                                                        ->mapWithKeys(
                                                            function (
                                                                Transportation $transportation
                                                            ) {
                                                                $department =
                                                                    ElSalvadorCatalogo::departmentName(
                                                                        $transportation->department
                                                                    );

                                                                $municipality =
                                                                    ElSalvadorCatalogo::municipalityName(
                                                                        $transportation->department,
                                                                        $transportation->municipality
                                                                    );

                                                                $district =
                                                                    ElSalvadorCatalogo::districtName(
                                                                        $transportation->municipality,
                                                                        $transportation->district
                                                                    );

                                                                return [
                                                                    $transportation->id =>
                                                                        sprintf(
                                                                            '%s / %s / %s',
                                                                            $department,
                                                                            $municipality,
                                                                            $district
                                                                        ),
                                                                ];
                                                            }
                                                        )
                                                        ->toArray();
                                                }

                                                /*
                                                 * ARTÍCULOS POR CANTIDAD
                                                 * (cascos, baterías sueltas: no tienen serie)
                                                 */
                                                if ($get('item_type') === Article::class) {
                                                    return FilamentSearch::options(
                                                        Article::query()
                                                            ->where('tracking', Article::TRACKING_NONE)
                                                            ->where('stock', '>', 0)
                                                            ->orderBy('name'),
                                                        $search,
                                                        ['name', 'sku', 'brand', 'model'],
                                                        fn (Article $article): string => "{$article->full_name} (stock: {$article->stock})",
                                                    );
                                                }

                                                return [];
                                            })

                                            /*
                                             * MOSTRAR EL ITEM SELECCIONADO
                                             */
                                            ->getOptionLabelUsing(
                                                function (
                                                    $value,
                                                    Get $get
                                                ) {
                                                    if (!$value) {
                                                        return null;
                                                    }

                                                    /*
                                                     * VEHÍCULO
                                                     */
                                                    if (
                                                        $get('item_type') ===
                                                        ArticleUnit::class
                                                    ) {
                                                        return ArticleUnit::query()
                                                            ->find($value)
                                                            ?->display_name;
                                                    }

                                                    /*
                                                     * ARTÍCULO POR CANTIDAD
                                                     */
                                                    if (
                                                        $get('item_type') ===
                                                        Article::class
                                                    ) {
                                                        return Article::query()
                                                            ->find($value)
                                                            ?->full_name;
                                                    }

                                                    /*
                                                     * TRANSPORTE
                                                     */
                                                    if (
                                                        $get('item_type') !==
                                                        Transportation::class
                                                    ) {
                                                        return null;
                                                    }

                                                    $transportation =
                                                        Transportation::find(
                                                            $value
                                                        );

                                                    if (!$transportation) {
                                                        return null;
                                                    }

                                                    $department =
                                                        ElSalvadorCatalogo::departmentName(
                                                            $transportation->department
                                                        );

                                                    $municipality =
                                                        ElSalvadorCatalogo::municipalityName(
                                                            $transportation->department,
                                                            $transportation->municipality
                                                        );

                                                    $district =
                                                        ElSalvadorCatalogo::districtName(
                                                            $transportation->municipality,
                                                            $transportation->district
                                                        );

                                                    return sprintf(
                                                        '%s / %s / %s',
                                                        $department,
                                                        $municipality,
                                                        $district
                                                    );
                                                }
                                            )

                                            /*
                                             * OBTENER PRECIO Y ACTUALIZAR
                                             * EL MONTO INICIAL.
                                             */
                                            ->afterStateUpdated(function (
                                                $state,
                                                callable $set,
                                                Get $get
                                            ) {

                                                if (!$state) {
                                                    $set('price', null);
                                                    return;
                                                }

                                                $price = match ($get('item_type')) {

                                                    ArticleUnit::class =>
                                                        (float) (ArticleUnit::find($state)?->cash_price ?? 0),

                                                    Article::class =>
                                                        (float) (Article::find($state)?->cash_price ?? 0),

                                                    Transportation::class =>
                                                        (float) (Transportation::find($state)?->price ?? 0),

                                                    default => 0,
                                                };

                                                $set('price', $price);

                                                // El monto del crédito es precio unitario por cantidad.
                                                $set(
                                                    '../../initial_amount',
                                                    self::itemsTotal(
                                                        $get('../../items') ?? [],
                                                        $get('item_type'),
                                                        $state,
                                                        $price,
                                                    )
                                                );

                                            }),

                                        /*
                                         * CANTIDAD
                                         *
                                         * Solo para artículos que se llevan por cantidad. El máximo
                                         * es lo que hay en existencia: no se puede vender lo que no está.
                                         */
                                        TextInput::make('quantity')
                                            ->label(__('ui.credits.quantity'))
                                            ->numeric()
                                            ->integer()
                                            ->default(1)
                                            ->minValue(1)
                                            ->maxValue(fn (Get $get) => max(
                                                1,
                                                (int) (Article::query()->find($get('item_id'))?->stock ?? 1)
                                            ))
                                            ->visible(fn (Get $get) => $get('item_type') === Article::class)
                                            ->required(fn (Get $get) => $get('item_type') === Article::class)
                                            ->live()
                                            ->afterStateUpdated(function ($state, callable $set, Get $get) {
                                                $set(
                                                    '../../initial_amount',
                                                    self::itemsTotal(
                                                        $get('../../items') ?? [],
                                                        $get('item_type'),
                                                        $get('item_id'),
                                                        (float) ($get('price') ?? 0),
                                                        (int) ($state ?? 1),
                                                    )
                                                );
                                            })
                                            ->columnSpanFull(),

                                        /*
                                         * PRECIO
                                         */
                                        TextInput::make('price')
                                            ->label(__('ui.credits.price'))
                                            ->numeric()
                                            ->prefix('$')
                                            ->required()
                                            ->readOnly()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(3)
                                    ->required()
                                    /*
                                     * Sin `minItems(1)` ni `live()` en el repetidor.
                                     *
                                     * Con `relationship('items')` y el crédito recién creado
                                     * (sin bienes), `minItems(1)` obligaba a pintar un ítem
                                     * cuyo esquema todavía no existe, y Filament reventaba al
                                     * pedirle el estado: «Call to a member function
                                     * getStateSnapshot() on null». El campo es `required()`,
                                     * así que igual no se puede guardar sin un bien; los
                                     * selects de adentro siguen en vivo y recalculan el monto.
                                     */
                                    ->defaultItems(0)
                                    ->columnSpanFull(),
                                /*
                                 * MONTO INICIAL
                                 */
                                TextInput::make('initial_amount')
                                    ->label(__('resources.credits.credits.initial_amount'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->readOnly()
                                    ->required()
                                    ->columnSpanFull(),

                                TextInput::make('down_payment')
                                    ->label(__('ui.credits.down_payment_entry'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->default(0)
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (callable $set, Get $get) => self::applyFixedRate($set, $get)),

                                TextInput::make('installments')
                                    ->label(__('ui.credits.installments_count'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue((int) config('quantum.installments.max', 100))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (callable $set, Get $get) => self::applyFixedRate($set, $get)),

                                /*
                                 * INTERÉS
                                 *
                                 * 'auto' = se cobra la cuota que se escribe y la tasa
                                 * se calcula. 'fixed' = la tasa se pactó, y la cuota
                                 * y el total salen de ella.
                                 */
                                Select::make('interest_type')
                                    ->label(__('resources.credits.credits.interest_type'))
                                    ->options([
                                        'auto' => __('ui.credits.interest_auto'),
                                        'fixed' => __('ui.credits.interest_fixed'),
                                    ])
                                    ->default('auto')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (callable $set, Get $get) => self::applyFixedRate($set, $get)),

                                TextInput::make('interest_rate')
                                    ->label(__('ui.credits.rate_per_installment'))
                                    ->numeric()
                                    ->suffix('%')
                                    ->step('0.01')
                                    ->minValue(0)
                                    ->maxValue((float) config('quantum.interest.max_rate', 20))
                                    ->visible(fn (Get $get) => $get('interest_type') === 'fixed')
                                    ->required(fn (Get $get) => $get('interest_type') === 'fixed')
                                    ->live()
                                    ->afterStateUpdated(fn (callable $set, Get $get) => self::applyFixedRate($set, $get)),

                                TextInput::make('installment_amount')
                                    ->label(__('resources.credits.credits.installment_amount'))
                                    ->numeric()
                                    ->prefix('$')
                                    // Con interés fijo la cuota es el resultado, no la entrada.
                                    ->readOnly(fn (Get $get) => $get('interest_type') === 'fixed')
                                    ->required(),

                                Select::make('periodicity')
                                    ->label(__('resources.credits.fields.periodicity'))
                                    // Los mismos valores que acepta el CHECK de la
                                    // tabla: 'biweekly' no existe en la base y
                                    // guardarlo terminaba en 500.
                                    ->options([
                                        'weekly' => __('resources.credits.periodicities.weekly'),
                                        'monthly' => __('resources.credits.periodicities.monthly'),
                                        'yearly' => __('resources.credits.periodicities.yearly'),
                                    ])
                                    ->required(),

                                // Quién vendió. La lista son los empleados vendedores
                                // (código VEN-); si el vendedor no está, se crea desde
                                // el mismo select y queda como empleado.
                                Select::make('salesperson')
                                    ->label(__('resources.credits.credits.salesperson'))
                                    ->searchable()
                                    ->getSearchResultsUsing(fn (string $search, ?string $state): array => array_replace(
                                        filled($state) ? [$state => $state] : [],
                                        Salespeople::search($search),
                                    ))
                                    ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                                    ->native(false)
                                    ->helperText(__('ui.credits.salesperson_help'))
                                    ->createOptionForm([
                                        TextInput::make('name')
                                            ->label(__('ui.inflow.new_salesperson'))
                                            ->required()
                                            ->minLength(2)
                                            ->maxLength(255),
                                    ])
                                    ->createOptionModalHeading(__('ui.inflow.new_salesperson'))
                                    ->createOptionUsing(fn (array $data): string => Salespeople::create($data['name'])),

                                DatePicker::make('start_date')
                                    ->label(__('resources.credits.credits.start_date'))
                                    ->required(),

                                TextInput::make('payment_day')
                                    ->label(__('resources.credits.credits.payment_day'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(31)
                                    ->required(),

                                Select::make('status')
                                    ->label(__('resources.credits.credits.status'))
                                    ->options([
                                        'active' => 'Activo',
                                        'completed' => 'Completado',
                                        'cancelled' => 'Cancelado',
                                        // El crédito devuelto se muestra con su estado: al
                                        // editar otro campo no tiene que volver a «Activo».
                                        'returned' => __('resources.statuses.credit.returned'),
                                    ])
                                    ->default('active')
                                    ->disabled()
                                    ->dehydrated()
                                    ->required(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}