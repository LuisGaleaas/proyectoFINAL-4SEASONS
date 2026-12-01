@php
    $textoVacio = $partida->tiene_documento ? 'Haz clic aquí para reemplazarlo por otro PDF o imagen' : 'Haz clic aquí para elegir PDF o imagen';
@endphp

<div class="border-t border-linea pt-6 sm:col-span-2">
    <span class="etiqueta">
        Documento de respaldo
        <span class="font-normal text-tinta-suave">(opcional)</span>
    </span>

    @if ($partida->tiene_documento)
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-marca border border-linea bg-neutro/50 px-4 py-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-marca-sm bg-blanco text-aqua-600">
                    <x-icono nombre="archivo" class="size-5" />
                </span>
                <div class="min-w-0">
                    <a href="{{ route('public.partidas.documento', $partida) }}" target="_blank" rel="noopener"
                       class="inline-flex max-w-full items-center gap-1.5 font-medium text-azul underline decoration-aqua decoration-1 underline-offset-4 hover:decoration-2">
                        <span class="truncate">{{ $partida->documento_nombre_original ?? 'Documento actual' }}</span>
                        <x-icono nombre="externo" class="size-3.5 shrink-0" />
                    </a>
                    <p class="mt-0.5 text-sm text-tinta-suave">
                        Documento guardado
                        @if ($partida->documento_tamano_legible)
                            · <span class="tabular-nums">{{ $partida->documento_tamano_legible }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <label for="eliminar_documento" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-peligro">
                <input type="checkbox" id="eliminar_documento" name="eliminar_documento" value="1"
                       @checked(old('eliminar_documento'))
                       class="size-4 accent-peligro" />
                Quitar documento
            </label>
        </div>
    @endif

    <input type="file"
           id="documento"
           name="documento"
           accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
           aria-describedby="documento-ayuda @error('documento') documento-error @enderror"
           @error('documento') aria-invalid="true" @enderror
           class="peer sr-only"
           onchange="document.getElementById('documento-nombre').textContent = this.files[0] ? this.files[0].name : '{{ $textoVacio }}'" />
    <label for="documento"
           class="flex min-h-20 w-full cursor-pointer items-center gap-4 rounded-marca border border-dashed {{ $errors->has('documento') ? 'border-peligro' : 'border-azul/35' }} bg-neutro/50 px-5 py-4 text-azul transition-[border-color,background-color] duration-150 hover:border-aqua-600 hover:bg-aqua-100/40 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-3 peer-focus-visible:outline-azul">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-marca-sm bg-blanco text-aqua-600">
            <x-icono nombre="subir" class="size-5" />
        </span>
        <span id="documento-nombre" class="min-w-0 flex-1 truncate text-[15px] font-medium">
            {{ $textoVacio }}
        </span>
        <span class="hidden shrink-0 text-sm font-medium text-tinta-suave underline decoration-aqua decoration-2 underline-offset-4 sm:inline">
            Examinar
        </span>
    </label>
    <p id="documento-ayuda" class="ayuda">
        PDF, JPG, PNG o WEBP de hasta 10 MB.
    </p>
    @error('documento') <p id="documento-error" class="error-campo">{{ $message }}</p> @enderror
</div>
