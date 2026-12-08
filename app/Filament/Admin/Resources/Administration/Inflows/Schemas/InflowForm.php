<?php

namespace App\Filament\Admin\Resources\Administration\Inflows\Schemas;

use App\Models\Article;
use App\Models\Attachment;
use App\Models\Credit;
use App\Models\Customer;
use App\Models\Inflow;
use App\Models\Installment;
use App\Models\Tag;
use App\Support\ChargeTypes;
use App\Support\CreditStatus;
use App\Support\DocumentTypes;
use App\Support\Salespeople;
use App\Support\TagTypes;
use App\Utils\Filament\FilamentSearch;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class InflowForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos generales')
                    ->description(__('ui.inflow.section_main'))
                    ->schema([
                        TextInput::make('invoice_number')
                            ->label(__('resources.flow.inflow.cod_invoice'))
                            ->required(),

                        // Tipo de documento fiscal: lista cerrada, no etiqueta.
                        Select::make('document_type')
                            ->label(__('ui.document_types.label'))
                            ->options(DocumentTypes::options(DocumentTypes::inflow()))
                            ->native(false)
                            ->placeholder(__('ui.document_types.unspecified')),

                        FilamentSearch::searchable(
                            Select::make('customer_id')
                                ->label(__('resources.flow.inflow.client'))
                                ->relationship('customer', 'full_name')
                                ->required(),
                            Customer::query(),
                            ['full_name', 'document_number'],
                            ['full_name', 'document_number'],
                        ),

                        DatePicker::make('date')
                            ->label(__('resources.flow.inflow.date'))
                            ->required(),

                        // Lista de vendedores ya usados, con opción de crear uno nuevo
                        // desde el mismo select.
                        Select::make('salesperson')
                            ->label(__('resources.flow.inflow.salesperson'))
                            ->searchable()
                            // El valor ya guardado se ofrece siempre: las entradas viejas
                            // tienen nombres escritos a mano que no son empleados.
                            ->getSearchResultsUsing(fn (string $search, ?string $state): array => array_replace(
                                filled($state) ? [$state => $state] : [],
                                Salespeople::search($search),
                            ))
                            ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                            ->native(false)
                            // Opcional: no todo ingreso tiene vendedor (un abono, un ajuste).
                            ->helperText(__('ui.inflow.salesperson_help'))
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label(__('ui.inflow.new_salesperson'))
                                    ->required()
                                    ->minLength(2)
                                    ->maxLength(255),
                            ])
                            ->createOptionModalHeading(__('ui.inflow.new_salesperson'))
                            // Un vendedor nuevo es un empleado con código VEN-: si no,
                            // no aparecería en la lista la próxima vez.
                            ->createOptionUsing(fn (array $data): string => Salespeople::create($data['name']))
                            ->createOptionModalHeading(__('ui.inflow.new_salesperson')),

                        // Qué clase de cobro es. Es un hecho del momento, no un
                        // estado: el estado del crédito se lee del crédito.
                        Select::make('charge_type')
                            ->label(__('ui.inflow.charge_type'))
                            ->options(ChargeTypes::options())
                            ->default(ChargeTypes::CONTADO)
                            ->native(false)
                            ->live()
                            ->helperText(__('ui.inflow.charge_type_help')),

                        // Solo para cobros de crédito/abono: a qué crédito corresponde.
                        // No crea pagos: el pago vive en las cuotas del crédito.
                        Select::make('credit_id')
                            ->label(__('ui.inflow.credit'))
                            ->relationship(
                                name: 'credit',
                                titleAttribute: 'id',
                                modifyQueryUsing: fn ($query, Get $get) => $query
                                    ->when(filled($get('customer_id')), fn ($q) => $q->where('customer_id', $get('customer_id')))
                                    ->orderByDesc('id'),
                            )
                            ->getOptionLabelFromRecordUsing(fn ($record): string => '#' . $record->id
                                . ' · ' . CreditStatus::label($record->status)
                                . ' · $' . number_format((float) $record->pending_balance, 2))
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => ChargeTypes::needsCredit($get('charge_type')))
                            ->helperText(__('ui.inflow.credit_help')),

                        Textarea::make('description')
                            ->label(__('resources.flow.inflow.description'))
                            ->columnSpanFull(),

                        // Etiquetas del ingreso: se guardan con tipo «inflow», aparte
                        // de las del cliente y de las de egresos.
                        TagsInput::make('tags')
                            ->label(__('ui.tags.plural'))
                            ->placeholder(__('ui.tags.placeholder'))
                            ->helperText(__('ui.tags.manage_help'))
                            ->suggestions(fn (): array => Tag::getWithType(TagTypes::INFLOW)->pluck('name')->all())
                            ->splitKeys(['Tab', ','])
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('ui.inflow.section_payment'))
                    ->description(__('ui.inflow.section_payment_help'))
                    ->schema([
                        TextInput::make('amount')
                            ->label(__('resources.flow.inflow.amount'))
                            ->numeric()
                            ->prefix('$')
                            ->required(),

                        /*
                         * Lo cobrado manda: el estado (pendiente, parcial o pagado)
                         * se calcula solo al guardar.
                         */
                        TextInput::make('amount_paid')
                            ->label(__('resources.flow.inflow.amount_paid'))
                            ->numeric()
                            ->prefix('$')
                            // Sin default: vacío quiere decir que no se cobró nada.
                            // Un 0 guardado también se muestra vacío.
                            ->formatStateUsing(fn ($state) => (float) $state > 0 ? $state : null)
                            ->helperText(__('ui.inflow.amount_paid_help')),

                        Select::make('payment_method')
                            ->label(__('resources.flow.inflow.payment_method'))
                            ->options([
                                'cash' => __('resources.credits.clients.pay_installment.payment_methods.cash'),
                                'card' => __('resources.credits.clients.pay_installment.payment_methods.card'),
                                'transfer' => __('resources.credits.clients.pay_installment.payment_methods.transfer'),
                                'cheque' => __('resources.credits.clients.pay_installment.payment_methods.cheque'),
                                'quedan' => __('resources.credits.clients.pay_installment.payment_methods.quedan'),
                            ])
                            ->required()
                            ->live(),

                        TextInput::make('transfer_number')
                            ->label(__('resources.flow.inflow.transfer_number'))
                            ->visible(fn (Get $get): bool => $get('payment_method') !== 'cash'),

                        Select::make('bank_id')
                            ->label(__('resources.clients.fields.bank'))
                            ->relationship('bank', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('payment_method') !== 'cash'),

                        DatePicker::make('transfer_date')
                            ->label(__('resources.flow.inflow.transfer_date'))
                            ->visible(fn (Get $get): bool => $get('payment_method') !== 'cash'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('ui.inflow.items'))
                    ->description(__('ui.inflow.items_help'))
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                FilamentSearch::searchable(
                                    Select::make('article_id')
                                        ->label(__('ui.inflow.item'))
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
                                    ->label(__('ui.inflow.quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),

                                TextInput::make('price')
                                    ->label(__('ui.inflow.unit_price'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('ui.inflow.add_item'))
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),

                Section::make(__('ui.inflow.section_docs'))
                    ->description(__('ui.inflow.section_docs_help'))
                    ->schema([
                        Textarea::make('notes')
                            ->label(__('resources.flow.inflow.notes'))
                            ->columnSpanFull(),

                        // Reusar lo que el cliente ya tiene cargado (factura de una
                        // cuota, foto del crédito, suelto) sin volver a subirlo.
                        Select::make('attachment_picks')
                            ->label(__('ui.inflow.pick_attachment'))
                            ->multiple()
                            ->searchable()
                            ->options(fn (Get $get): array => static::customerAttachmentOptions($get('customer_id')))
                            ->helperText(__('ui.inflow.pick_attachment_help'))
                            ->visible(fn (Get $get): bool => filled($get('customer_id')))
                            ->columnSpanFull(),

                        FileUpload::make('attachment_uploads')
                            ->label(__('resources.flow.attachment'))
                            ->multiple()
                            ->disk('attachments')
                            ->storeFileNamesIn('file_names')
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->maxFiles(10)
                            ->columnSpanFull()
                            ->afterStateHydrated(
                                function (
                                    FileUpload $component,
                                    ?Inflow $record
                                ): void {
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
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Adjuntos que ya cuelgan del cliente (suelto, de un crédito o de una cuota),
     * para poder reusarlos en la entrada sin volver a subir el archivo.
     *
     * @return array<int, string>
     */
    protected static function customerAttachmentOptions(mixed $customerId): array
    {
        if (blank($customerId)) {
            return [];
        }

        $credits = Credit::query()->where('customer_id', $customerId)->select('id');
        $installments = Installment::query()->whereIn('credit_id', $credits)->select('id');

        return Attachment::query()
            ->where(fn ($query) => $query
                ->where(fn ($sub) => $sub->where('attachable_type', Customer::class)->where('attachable_id', $customerId))
                ->orWhere(fn ($sub) => $sub->where('attachable_type', Credit::class)->whereIn('attachable_id', $credits))
                ->orWhere(fn ($sub) => $sub->where('attachable_type', Installment::class)->whereIn('attachable_id', $installments)))
            ->with('attachable')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (Attachment $attachment): array => [
                $attachment->id => ($attachment->original_name ?? basename($attachment->path))
                    . ' · ' . static::attachmentContext($attachment),
            ])
            ->all();
    }

    protected static function attachmentContext(Attachment $attachment): string
    {
        return match ($attachment->attachable_type) {
            Credit::class => __('ui.attachments.context_credit', ['id' => $attachment->attachable_id]),
            Installment::class => __('ui.attachments.context_installment', [
                'number' => $attachment->attachable?->number ?? '?',
                'credit' => $attachment->attachable?->credit_id ?? '?',
            ]),
            default => __('ui.attachments.context_loose'),
        };
    }
}