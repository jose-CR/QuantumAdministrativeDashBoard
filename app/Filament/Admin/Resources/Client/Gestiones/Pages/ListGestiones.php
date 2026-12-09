<?php

namespace App\Filament\Admin\Resources\Client\Gestiones\Pages;

use App\Filament\Admin\Resources\Client\Customers\CustomerResource;
use App\Filament\Admin\Resources\Client\Gestiones\GestionResource;
use App\Models\Customer;
use App\Support\Permissions\ActionPermissions;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListGestiones extends ListRecords
{
    protected static string $resource = GestionResource::class;

    /**
     * Entra quien tenga el permiso del botón «Historial» o el de ver gestiones.
     *
     * Sin esto, dar solo `Use:GestionHistory` dibujaba el botón y la página
     * contestaba 403: el usuario no entendía por qué.
     */
    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters)
            || (auth()->user()?->can(ActionPermissions::GESTION_HISTORY) ?? false);
    }

    /**
     * Cuando se llega desde la ficha, el título dice de quién es la historia.
     */
    public function getTitle(): string
    {
        $cliente = $this->cliente();

        return $cliente
            ? __('ui.gestion.history_of', ['name' => $cliente->full_name])
            : __('ui.gestion.history');
    }

    public function getSubheading(): ?string
    {
        $cliente = $this->cliente();

        return $cliente
            ? __('ui.gestion.history_help', ['phone' => $cliente->phone_primary ?: '—'])
            : __('ui.gestion.history_all_help');
    }

    protected function getHeaderActions(): array
    {
        $cliente = $this->cliente();

        return [
            // Volver a la ficha del cliente: es de donde se entra.
            Action::make('volver')
                ->label(__('ui.gestion.back_to_customer'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->visible(fn (): bool => $cliente !== null)
                ->url(fn (): string => CustomerResource::getUrl('view', ['record' => $cliente?->getKey()])),
        ];
    }

    private function cliente(): ?Customer
    {
        $id = (int) request()->integer('customer');

        return $id > 0 ? Customer::query()->find($id) : null;
    }
}
