<?php

namespace App\Filament\Admin\Clusters\General\Pages;

use App\Filament\Admin\Clusters\General\GeneralCluster;
use App\Filament\Concerns\ChecksPanelPermission;
use App\Support\Catalogs\AreasCatalog;
use App\Support\Catalogs\DuplicateCompanyException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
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
 * Áreas del taller para clasificar los egresos (Administración, Taller, …).
 *
 * Igual que Empresas: lee y escribe `storage/app/private/catalogs/areas.json`. Las
 * áreas que se quitan dejan de salir en egresos nuevos, pero los egresos viejos la
 * conservan y el select de edición la sigue ofreciendo.
 */
class Areas extends Page
{
    use ChecksPanelPermission;

    protected static ?string $cluster = GeneralCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public ?array $data = [];

    // Versión del archivo al abrir la pantalla: si en disco hay otra, alguien guardó.
    #[Locked]
    public ?int $fileVersion = null;

    #[Locked]
    public ?string $lastEdit = null;

    public static function getNavigationLabel(): string
    {
        return __('ui.general.areas');
    }

    public function getTitle(): string
    {
        return __('ui.general.areas');
    }

    public function mount(): void
    {
        $this->cargar();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.general.areas'))
                    ->description(__('ui.general.areas_help'))
                    ->schema([
                        Repeater::make('areas')
                            ->hiddenLabel()
                            ->addActionLabel(__('ui.general.add_area'))
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('ui.general.fields.name'))
                                    ->required()
                                    ->maxLength(100)
                                    ->live(onBlur: true)
                                    ->distinct()
                                    ->validationMessages([
                                        'distinct' => __('ui.general.area_exists_short'),
                                    ]),
                            ])
                            ->columns(1),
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
                ->visible(fn (): bool => auth()->user()?->can('Update:Areas') ?? false)
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('Update:Areas'), 403);

        $estado = $this->form->getState();
        $areas = $estado['areas'] ?? [];

        $catalogo = app(AreasCatalog::class);

        if ($this->fileVersion !== null && $catalogo->meta()['version'] !== $this->fileVersion) {
            $choques = $catalogo->collisionsWithStored($areas);

            if ($choques !== []) {
                Notification::make()
                    ->danger()
                    ->title(__('ui.general.area_exists', ['name' => implode(', ', $choques)]))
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
            $cantidad = $catalogo->save($areas, auth()->user()?->name);
        } catch (DuplicateCompanyException $error) {
            Notification::make()
                ->danger()
                ->title(__('ui.general.area_exists', ['name' => implode(', ', $error->names())]))
                ->send();

            return;
        } catch (Throwable $error) {
            $this->avisarError($error->getMessage());

            return;
        }

        $this->cargar();

        Notification::make()
            ->success()
            ->title(trans_choice('ui.general.areas_saved', $cantidad, ['count' => $cantidad]))
            ->send();
    }

    private function cargar(): void
    {
        $catalogo = app(AreasCatalog::class);

        try {
            $this->data = ['areas' => array_map(
                fn (string $area): array => ['name' => $area],
                $catalogo->all()
            )];
            $meta = $catalogo->meta();
            $this->lastEdit = $this->describirUltimaEdicion($meta);
            $this->fileVersion = $meta['version'];
        } catch (Throwable $error) {
            $this->data = ['areas' => []];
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
