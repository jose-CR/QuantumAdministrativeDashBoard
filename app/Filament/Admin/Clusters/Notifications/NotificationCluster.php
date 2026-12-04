<?php

namespace App\Filament\Admin\Clusters\Notifications;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/**
 * Clúster de notificaciones: acá vive el historial de lo que se avisó al panel.
 *
 * La campana se vacía (o el usuario la borra); este historial queda, así que sirve para
 * buscar un aviso que se pasó por alto.
 */
class NotificationCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return __('ui.notifications.cluster');
    }

    public static function getClusterBreadcrumb(): string
    {
        return __('ui.notifications.cluster');
    }
}
