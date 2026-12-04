<?php

namespace App\Filament\Admin\Clusters\General\Pages;

use App\Filament\Admin\Clusters\General\GeneralCluster;
use App\Filament\Concerns\ChecksPanelPermission;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Empresas: la pantalla está creada y vacía a propósito.
 *
 * El taller la pidió para colgar ahí lo que definan después; por ahora solo explica que
 * todavía no hay nada, en vez de aparecer en blanco.
 */
class Companies extends Page
{
    use ChecksPanelPermission;

    protected static ?string $cluster = GeneralCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.general.companies');
    }

    public function getTitle(): string
    {
        return __('ui.general.companies');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('ui.general.companies'))
                ->description(__('ui.general.companies_help'))
                ->schema([
                    Text::make(__('ui.general.companies_empty'))
                        ->color('gray'),
                ]),
        ]);
    }
}
