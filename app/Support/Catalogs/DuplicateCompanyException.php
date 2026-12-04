<?php

namespace App\Support\Catalogs;

use RuntimeException;

/**
 * Se lanzó un guardado con dos empresas del mismo nombre.
 *
 * La pantalla la convierte en un aviso («empresa ya existe») y corta con `Halt`, así no
 * se escribe nada: antes se descartaba una de las dos en silencio.
 */
class DuplicateCompanyException extends RuntimeException
{
    /**
     * @param  array<int, string>  $nombres
     */
    public function __construct(private readonly array $nombres)
    {
        parent::__construct(__('ui.general.company_exists', ['name' => implode(', ', $nombres)]));
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return $this->nombres;
    }
}
