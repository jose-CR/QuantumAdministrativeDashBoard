<?php

namespace App\Filament\Admin\Clusters\General\Pages;

use App\Filament\Admin\Clusters\General\GeneralCluster;
use App\Filament\Concerns\ChecksPanelPermission;
use App\Support\Catalogs\CompaniesCatalog;
use App\Support\Catalogs\DuplicateCompanyException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Empresas del taller: nombre y activa/inactiva.
 *
 * No usa base de datos: lee y escribe `storage/app/private/catalogs/companies.json`, que
 * se puede copiar entre equipos y no ensucia el repo al editarlo. Cada guardado deja una
 * versión inmutable y anota quién lo hizo; si la empresa ya existe, avisa y no escribe.
 */
class Companies extends Page
{
    use ChecksPanelPermission;

    protected static ?string $cluster = GeneralCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public ?array $data = [];

    // Versión del archivo al abrir la pantalla: si en disco hay otra, alguien guardó.
    // Se compara la versión y no la fecha del archivo porque dos guardados en el mismo
    // segundo comparten mtime y el segundo pisaría al primero sin darse cuenta.
    #[Locked]
    public ?int $fileVersion = null;

    #[Locked]
    public ?string $lastEdit = null;

    public static function getNavigationLabel(): string
    {
        return __('ui.general.companies');
    }

    public function getTitle(): string
    {
        return __('ui.general.companies');
    }

    public function mount(): void
    {
        $this->cargar();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.general.companies'))
                    ->description(__('ui.general.companies_help'))
                    ->schema([
                        Repeater::make('companies')
                            ->hiddenLabel()
                            ->addActionLabel(__('ui.general.add_company'))
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('ui.general.fields.name'))
                                    ->required()
                                    ->maxLength(150)
                                    // Valida mientras se escribe: el error sale en el campo,
                                    // sin esperar a guardar.
                                    ->live(onBlur: true)
                                    // Dos filas con el mismo nombre se rechazan al instante;
                                    // antes una de las dos se descartaba en silencio.
                                    ->distinct()
                                    ->validationMessages([
                                        'distinct' => __('ui.general.company_exists_short'),
                                    ]),
                                Toggle::make('active')
                                    ->label(__('ui.general.fields.active'))
                                    ->default(true),
                            ])
                            ->columns(2),
                    ]),
                Text::make(fn (): string => (string) $this->lastEdit)
                    ->size('sm')
                    ->color('gray')
                    ->visible(fn (): bool => filled($this->lastEdit)),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(__('ui.general.save'))
                ->icon('heroicon-o-check-circle')
                ->visible(fn (): bool => auth()->user()?->can('Update:Companies') ?? false)
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('Update:Companies'), 403);

        // Validar acá y no dentro del try: así el error de un nombre vacío o repetido
        // sale en el campo y no como un aviso genérico.
        $estado = $this->form->getState();
        $empresas = $estado['companies'] ?? [];

        $catalogo = app(CompaniesCatalog::class);
        // Otro guardó con esta pantalla abierta. Si lo que se quiere guardar ya existe
        // allá, se dice exactamente eso; si no, se avisa del cambio y se recarga.
        if ($this->fileVersion !== null && $catalogo->meta()['version'] !== $this->fileVersion) {
            $choques = $catalogo->collisionsWithStored($empresas);

            if ($choques !== []) {
                Notification::make()
                    ->danger()
                    ->title(__('ui.general.company_exists', ['name' => implode(', ', $choques)]))
                    ->send();
            } else {
                Notification::make()
                    ->warning()
                    ->title(__('ui.general.changed_outside'))
                    ->body(__('ui.general.changed_outside_help'))
                    ->send();
            }

            $this->cargar();

            return;
        }

        try {
            $cantidad = $catalogo->save($empresas, auth()->user()?->name);
        } catch (DuplicateCompanyException $error) {
            // Misma empresa dos veces: no se escribe nada y el aviso dice cuál.
            Notification::make()
                ->danger()
                ->title(__('ui.general.company_exists', ['name' => implode(', ', $error->names())]))
                ->send();

            return;
        } catch (Throwable $error) {
            $this->avisarError($error->getMessage());

            return;
        }

        $this->cargar();

        Notification::make()
            ->success()
            ->title(trans_choice('ui.general.saved', $cantidad, ['count' => $cantidad]))
            ->send();
    }

    /**
     * Relee el archivo: estado del formulario, marca de modificación y última edición.
     */
    private function cargar(): void
    {
        $catalogo = app(CompaniesCatalog::class);

        try {
            $this->data = ['companies' => $catalogo->all()];
            $meta = $catalogo->meta();
            $this->lastEdit = $this->describirUltimaEdicion($meta);
            $this->fileVersion = $meta['version'];
        } catch (Throwable $error) {
            $this->data = ['companies' => []];
            $this->lastEdit = null;
            $this->fileVersion = null;
            $this->avisarError($error->getMessage());
        }
    }

    /**
     * @param  array{version: int, updated_at: string|null, edited_by: string|null}  $meta
     */
    private function describirUltimaEdicion(array $meta): ?string
    {
        if (blank($meta['updated_at'])) {
            return null;
        }

        return __('ui.general.last_edit', [
            'version' => $meta['version'],
            'name' => $meta['edited_by'] ?? __('ui.general.unknown_user'),
            'when' => Carbon::parse($meta['updated_at'])->format('d/m/Y H:i'),
        ]);
    }

    private function avisarError(string $mensaje): void
    {
        Notification::make()
            ->danger()
            ->title(__('ui.general.save_failed'))
            ->body($mensaje)
            ->send();
    }
}
