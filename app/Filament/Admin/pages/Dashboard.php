<?php

namespace App\Filament\Admin\pages;

use App\Filament\Concerns\ChecksPanelPermission;

use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use App\Filament\Admin\Widgets\ArticlesStatsWidget;
use App\Filament\Admin\Widgets\CashFlowIncomesWidget;
use App\Filament\Admin\Widgets\CashFlowOutflowsWidget;
use App\Filament\Admin\Widgets\OutflowsByAreaWidget;
use App\Filament\Admin\Widgets\SalespeopleSalesWidget;
use App\Filament\Admin\Widgets\CreditsCollectedWidget;
use App\Filament\Admin\Widgets\CreditsDueWidget;
use App\Filament\Admin\Widgets\CashInvoicesWidget;
use App\Filament\Admin\Widgets\CreditsStatsWidget;
use App\Filament\Admin\Widgets\CustomersStatsWidget;
use App\Filament\Admin\Widgets\OverdueCreditsWidget;
use Filament\Widgets\Widget;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use ChecksPanelPermission;

    use HasFiltersForm;

    /**
     * El tablero existía vacío: los widgets estaban escritos pero nadie los
     * registraba. Acá se arma el informe del día.
     *
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        return [
            CashFlowIncomesWidget::class,
            SalespeopleSalesWidget::class,
            CashFlowOutflowsWidget::class,
            OutflowsByAreaWidget::class,
            CreditsStatsWidget::class,
            CustomersStatsWidget::class,
            ArticlesStatsWidget::class,
            OverdueCreditsWidget::class,
            CreditsDueWidget::class,
            CreditsCollectedWidget::class,
            CashInvoicesWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        DatePicker::make('startDate')
                            ->label(__('ui.widgets.start_date')),

                        DatePicker::make('endDate')
                            ->label(__('ui.widgets.end_date')),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}