<?php

namespace App\Filament\Admin\Clusters\General;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/**
 * Clúster general: las pantallas que no son de un módulo concreto.
 *
 * Hoy cuelgan dos: las notificaciones que se avisaron al panel (la campana se vacía o
 * se borra, el historial queda) y empresas, que está por definir.
 */
class GeneralCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return __('ui.general.cluster');
    }

    public static function getClusterBreadcrumb(): string
    {
        return __('ui.general.cluster');
    }
}
