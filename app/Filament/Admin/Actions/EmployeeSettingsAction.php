<?php

namespace App\Filament\Admin\Actions;

use App\Filament\Concerns\ChecksActionPermission;

use App\Support\Permissions\ActionPermissions;

use App\Models\EmployeeSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * Parámetros de empleados en un modal, igual que los de la planilla.
 *
 * El prefijo del código de vendedor era una constante en el código (`VEN-`): acá se
 * cambia desde el panel y los códigos nuevos salen con el prefijo vigente.
 */
class EmployeeSettingsAction extends Action
{
    use ChecksActionPermission;

    public static function getDefaultName(): ?string
    {
        return 'employeeSettings';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('ui.employees.settings'))
            ->icon('heroicon-o-cog-6-tooth')
            ->color('gray')
            ->modalHeading(__('ui.employees.settings'))
            ->modalDescription(__('ui.employees.settings_help'))
            ->modalSubmitActionLabel(__('ui.employees.settings_save'))
            ->modalWidth('lg')
            ->visible(fn (): bool => static::permitido(ActionPermissions::EMPLOYEE_SETTINGS))
            ->fillForm(fn (): array => [
                'salesperson_code_prefix' => EmployeeSetting::salespersonPrefix(),
            ])
            ->schema([
                TextInput::make('salesperson_code_prefix')
                    ->label(__('ui.employees.salesperson_prefix'))
                    ->helperText(__('ui.employees.salesperson_prefix_help'))
                    ->required()
                    ->maxLength(10)
                    ->rule('regex:/^[A-Za-z]{2,8}-?$/')
                    // Se guarda normalizado (mayúsculas y guion final) aunque lo escriban
                    // de otra forma.
                    ->dehydrateStateUsing(fn (?string $state): string => EmployeeSetting::normalizePrefix($state)),
            ])
            ->action(function (array $data): void {
                EmployeeSetting::current()->update([
                    'salesperson_code_prefix' => $data['salesperson_code_prefix'],
                    'updated_by' => auth()->id(),
                ]);

                Notification::make()
                    ->success()
                    ->title(__('ui.employees.settings_saved'))
                    ->body(__('ui.employees.settings_saved_help', [
                        'prefix' => EmployeeSetting::salespersonPrefix(),
                    ]))
                    ->send();
            });
    }
}
