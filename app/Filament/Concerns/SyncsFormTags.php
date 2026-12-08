<?php

namespace App\Filament\Concerns;

/**
 * Etiquetas de un registro desde el formulario.
 *
 * `tags` no es una columna del modelo: se saca del arreglo antes de crear o
 * guardar, y se sincroniza después, cuando el registro ya existe. Solo se tocan
 * las etiquetas del tipo indicado, así una entrada de caja no pisa las del
 * cliente ni las de egresos.
 */
trait SyncsFormTags
{
    /** @var array<int, string> */
    protected array $formTags = [];

    /**
     * Aparta las etiquetas del formulario y devuelve los datos sin ese campo.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function captureFormTags(array $data): array
    {
        $this->formTags = array_values(array_filter(
            array_map(fn ($etiqueta): string => trim((string) $etiqueta), (array) ($data['tags'] ?? [])),
            fn (string $etiqueta): bool => $etiqueta !== '',
        ));

        unset($data['tags']);

        return $data;
    }

    protected function syncFormTags(string $type): void
    {
        $this->record->syncTagsWithType($this->formTags, $type);
    }

    /**
     * Estado inicial del campo al editar.
     *
     * @return array<string, mixed>
     */
    protected function formTagsFor(string $type): array
    {
        return ['tags' => $this->record->tagsWithType($type)->pluck('name')->all()];
    }
}
