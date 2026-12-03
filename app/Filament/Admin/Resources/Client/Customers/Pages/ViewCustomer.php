<?php

namespace App\Filament\Admin\Resources\Client\Customers\Pages;

use App\Support\Permissions\ActionPermissions;

use App\Filament\Admin\Actions\AccountStatementAction;
use App\Filament\Admin\Actions\PayInstallmentAction;
use App\Filament\Admin\Actions\RefinanceCreditAction;
use App\Filament\Admin\Resources\Client\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            AccountStatementAction::make(),
            PayInstallmentAction::make(),
            RefinanceCreditAction::make(),
            Action::make('createCredit')
                // Sin Create:Credit el botón no se dibuja: el rol de ventas podía
                // abrir el alta de un crédito desde la ficha aunque no tuviera permiso.
                ->visible(fn (): bool => auth()->user()?->can(ActionPermissions::CREATE_CREDIT) ?? false)
                ->url(fn (Customer $record): string => route(
                    'filament.admin.resources.credits.loans.create',
                    [
                        'customer' => $record->id,
                    ],
                )),
        ];
    }
}
