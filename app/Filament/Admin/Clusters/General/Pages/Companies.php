<?php

namespace App\Filament\Admin\Clusters\General\Pages;

use App\Filament\Admin\Clusters\General\GeneralCluster;
use App\Filament\Concerns\ChecksPanelPermission;
use App\Support\Catalogs\CompaniesCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Empresas del taller: nombre y activa/inactiva.
 *
 * No usa base de datos: lee y escribe `storage/app/private/catalogs/companies.json`, que
 * se puede copiar entre equipos y no ensucia el repo al editarlo. Si el archivo cambió
 * desde que se abrió la pantalla, se avisa en vez de pisar lo que hizo otro.
 */
class Companies extends Page
{
    use ChecksPanelPermission;

    protected static ?string $cluster = GeneralCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public ?array $data = [];

    #[Locked]
    public ?int $stamp = null;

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
        $catalogo = app(CompaniesCatalog::class);

        try {
            $this->data = ['companies' => $catalogo->all()];
        } catch (Throwable $error) {
            $this->data = ['companies' => []];
            $this->avisarError($error->getMessage());
        }

        $this->stamp = $catalogo->lastModified();
    }

    /**
     * El formulario de la pantalla. Se registra como schema «form» y `content()` lo
     * incrusta; así `$this->form->getState()` valida antes de escribir el archivo.
     */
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
                                    ->maxLength(150),
                                Toggle::make('active')
                                    ->label(__('ui.general.fields.active'))
                                    ->default(true),
                            ])
                            ->columns(2),
                    ]),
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

        $catalogo = app(CompaniesCatalog::class);

        // Otro guardó con esta pantalla abierta: se avisa y se recarga, sin pisar nada.
        if ($this->stamp !== null && $catalogo->lastModified() !== $this->stamp) {
            Notification::make()
                ->warning()
                ->title(__('ui.general.changed_outside'))
                ->body(__('ui.general.changed_outside_help'))
                ->send();

            $this->data = ['companies' => $catalogo->all()];
            $this->stamp = $catalogo->lastModified();

            return;
        }

        try {
            $estado = $this->form->getState();
            $cantidad = $catalogo->save($estado['companies'] ?? []);
        } catch (Throwable $error) {
            $this->avisarError($error->getMessage());

            return;
        }

        $this->stamp = $catalogo->lastModified();
        $this->data = ['companies' => $catalogo->all()];

        Notification::make()
            ->success()
            ->title(__('ui.general.saved', ['count' => $cantidad]))
            ->send();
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
