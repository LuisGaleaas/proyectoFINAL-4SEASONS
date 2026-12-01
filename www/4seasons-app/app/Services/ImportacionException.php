<?php

namespace App\Services;

use RuntimeException;

/**
 * Error de importación con la lista completa de problemas encontrados
 * (uno por fila), para mostrarlos todos al usuario de una sola vez.
 */
class ImportacionException extends RuntimeException
{
    /**
     * @param  list<string>  $errores
     */
    public function __construct(private readonly array $errores)
    {
        $total = count($errores);
        $mensaje = $errores[0] ?? 'No se pudo importar el archivo.';

        if ($total > 1) {
            $mensaje .= ' (y ' . ($total - 1) . ' ' . ($total - 1 === 1 ? 'error más' : 'errores más') . ')';
        }

        parent::__construct($mensaje);
    }

    /**
     * @return list<string>
     */
    public function errores(): array
    {
        return $this->errores;
    }
}
