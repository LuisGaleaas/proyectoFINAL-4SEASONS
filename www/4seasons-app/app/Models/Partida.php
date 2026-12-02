<?php

namespace App\Models;

use App\Enums\TipoDocumento;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class Partida extends Model
{
    public const DISCO_DOCUMENTOS = 'local';

    public const CARPETA_DOCUMENTOS = 'documentos-partidas';

    protected $table = 'partidas';

    protected $fillable = [
        'partida_id',
        'fecha',
        'asiento',
        'concepto',
        'tipodocumento',
        'numerodocumento',
        'usuario_id'
    ];

    //Casting de los registros de la partidas
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'asiento' => 'integer',
            'tipodocumento' => TipoDocumento::class,
            'documento_tamano' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePartida::class, 'partida_id');
    }

    //Metodo par retornar el total de cargo de la transacción
    protected function totalCargo(): Attribute
    {
        return Attribute::make(
            get: fn (): float => round((float) $this->detalles->sum('cargo'), 2)
        );
    }

    //Metodo par retornar el total de abono de la transacción
    protected function totalAbono(): Attribute
    {
        return Attribute::make(
            get: fn (): float => round((float) $this->detalles->sum('abono'), 2)
        );
    }

    //Metodo para validar que la partida doble cuadre
    protected function estaCuadrada(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => abs($this->total_cargo - $this->total_abono) == 0.00
        );
    }

    //Carpeta donde se guardan las copias de un número de documento.
    public static function evidenciaDocumentoRuta(string $numeroDocumento): string
    {
        return self::CARPETA_DOCUMENTOS . '/' . self::numeroDocumentoSeguro($numeroDocumento);
    }

    //Metodo para buscar el documento mediante su numero de documento
    public static function evidenciaDocumentoBuscar(string $numeroDocumento): array
    {
        return Storage::disk(self::DISCO_DOCUMENTOS)->files(self::evidenciaDocumentoRuta($numeroDocumento));
    }

    //Metodo para guardar la copia del documento asociado a la partida.
    public function evidenciaDocumentoSave(UploadedFile $archivo, ?string $numeroDocumento = null): void
    {
        if (! $this->exists) {
            throw new RuntimeException('La partida debe existir antes de adjuntar su documento.');
        }

        $numero = $numeroDocumento ?? $this->numerodocumento;
        $extension = strtolower($archivo->guessExtension() ?: $archivo->getClientOriginalExtension() ?: 'bin');
        $disco = Storage::disk(self::DISCO_DOCUMENTOS);

        $ruta = $disco->putFileAs(
            self::evidenciaDocumentoRuta($numero),
            $archivo,
            $this->nombreArchivoDocumento($numero, $extension)
        );

        if ($ruta === false) {
            throw new RuntimeException('No se pudo guardar la copia del documento.');
        }

        $anterior = $this->documento_archivo;

        try {
            $this->forceFill([
                'documento_archivo' => $ruta,
                'documento_nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 255),
                'documento_mime' => $archivo->getMimeType(),
                'documento_tamano' => $archivo->getSize(),
            ])->save();
        } catch (Throwable $e) {
            $disco->delete($ruta);
            throw $e;
        }

        if ($anterior && $anterior !== $ruta) {
            $disco->delete($anterior);
            self::limpiarCarpetaVacia($anterior);
        }
    }

   
    //Metodo para mover la copia a la carpeta del numero de documento correspondiente
    public function evidenciaDocumentoReubicar(): void
    {
        if (! $this->documento_archivo) {
            return;
        }

        $extension = pathinfo($this->documento_archivo, PATHINFO_EXTENSION) ?: 'bin';
        $destino = self::evidenciaDocumentoRuta($this->numerodocumento) . '/'
            . $this->nombreArchivoDocumento($this->numerodocumento, $extension);

        if ($destino === $this->documento_archivo) {
            return;
        }

        $disco = Storage::disk(self::DISCO_DOCUMENTOS);

        $origen = $this->documento_archivo;

        if ($disco->exists($origen) && $disco->move($origen, $destino)) {
            $this->forceFill(['documento_archivo' => $destino])->save();
            self::limpiarCarpetaVacia($origen);
        }
    }

    //Metodo para borrar la copia del documento del disco
    public function evidenciaDocumentoEliminar(bool $limpiarColumnas = true): void
    {
        if ($this->documento_archivo) {
            Storage::disk(self::DISCO_DOCUMENTOS)->delete($this->documento_archivo);
            self::limpiarCarpetaVacia($this->documento_archivo);
        }

        if ($limpiarColumnas && $this->exists) {
            $this->forceFill([
                'documento_archivo' => null,
                'documento_nombre_original' => null,
                'documento_mime' => null,
                'documento_tamano' => null,
            ])->save();
        }
    }

    protected function tieneDocumento(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => filled($this->documento_archivo)
        );
    }

    protected function documentoEsPdf(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->documento_mime === 'application/pdf'
        );
    }

    protected function documentoEsImagen(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => str_starts_with((string) $this->documento_mime, 'image/')
        );
    }

    protected function documentoTamanoLegible(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if ($this->documento_tamano === null) {
                    return null;
                }

                $bytes = (int) $this->documento_tamano;

                return match (true) {
                    $bytes >= 1048576 => number_format($bytes / 1048576, 1) . ' MB',
                    $bytes >= 1024 => number_format($bytes / 1024, 0) . ' KB',
                    default => $bytes . ' B',
                };
            }
        );
    }

    //Metodo para eliminar el número de documento 
    private static function limpiarCarpetaVacia(string $rutaArchivo): void
    {
        $carpeta = dirname($rutaArchivo);
        $disco = Storage::disk(self::DISCO_DOCUMENTOS);

        if (str_starts_with($carpeta, self::CARPETA_DOCUMENTOS . '/')
            && $disco->files($carpeta) === []
            && $disco->directories($carpeta) === []) {
            $disco->deleteDirectory($carpeta);
        }
    }

    //Metodo para asignar el nombre del archivo
    private function nombreArchivoDocumento(string $numeroDocumento, string $extension): string
    {
        return self::numeroDocumentoSeguro($numeroDocumento) . '_partida-' . $this->getKey() . '.' . $extension;
    }

    //Metodo para convertir el número del documneto en un nombre válido para almacenarlo
    private static function numeroDocumentoSeguro(string $numeroDocumento): string
    {
        $limpio = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $numeroDocumento), '-_');

        return $limpio !== '' ? mb_substr($limpio, 0, 100) : 'sin-numero';
    }
}
