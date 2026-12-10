<?php

namespace App\Filament\Filters;

use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Model;

final class AreaFilter
{
    /**
     * @param  class-string<Model>  $modelo
     * @param  string  $columna  la columna de área de esa tabla
     */
    public static function make(string $modelo, string $columna = 'area'): SelectFilter
    {
        return SelectFilter::make($columna)
            ->label(__('resources.flow.outflow.area'))
            ->options(fn (): array => self::options($modelo, $columna))
            ->placeholder(__('ui.tables.all_areas'))
            ->searchable()
            ->native(false);
    }

    /**
     * Áreas con datos, en orden alfabético.
     *
     * @param  class-string<Model>  $modelo
     * @return array<string, string> `Taller` => `Taller`
     */
    private static function options(string $modelo, string $columna): array
    {
        return $modelo::query()
            ->whereNotNull($columna)
            ->where($columna, '!=', '')
            ->distinct()
            ->orderBy($columna)
            ->pluck($columna, $columna)
            ->all();
    }
}