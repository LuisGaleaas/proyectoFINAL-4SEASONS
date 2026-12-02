@php($fila = $fila ?? [])
@php($cuentaId = (string) ($fila['cuenta_id'] ?? ''))
@php($cuentaElegida = $cuentaId !== '' ? $cuentas->firstWhere('id', (int) $cuentaId) : null)
<tr>
    <td class="px-3 py-2.5 pl-5">
        {{-- Buscador de cuentas mediante input de texto para filtrado --}}
        <div class="relative" data-buscador-cuenta>
            <input type="hidden" name="detalles[{{ $idx }}][cuenta_id]" value="{{ $cuentaId }}" data-bc-valor />

            <input type="text" role="combobox" aria-label="Cuenta" aria-expanded="false" aria-autocomplete="list"
                   aria-controls="bc-{{ $idx }}-lista" autocomplete="off" spellcheck="false"
                   placeholder="Buscar cuenta por código o nombre"
                   value="{{ $cuentaElegida ? $cuentaElegida->codigo . ' · ' . $cuentaElegida->cuenta : '' }}"
                   @error("detalles.$idx.cuenta_id") aria-invalid="true" @enderror
                   data-bc-input class="campo campo-compacto" />

            <ul role="listbox" id="bc-{{ $idx }}-lista" hidden data-bc-lista
                class="fixed z-40 max-h-64 overflow-y-auto rounded-marca-sm border border-linea bg-blanco p-1.5 shadow-lg shadow-azul/10">
                @foreach ($cuentas as $c)
                    <li role="option" id="bc-{{ $idx }}-op-{{ $c->id }}" data-bc-opcion data-valor="{{ $c->id }}"
                        aria-selected="false"
                        class="cursor-pointer rounded-lg px-2.5 py-2 text-[15px] leading-snug text-azul aria-selected:bg-aqua-100">{{ $c->codigo }} · {{ $c->cuenta }}</li>
                @endforeach
                <li data-bc-vacio hidden class="px-2.5 py-3 text-[15px] text-tinta-suave">No se encontraron cuentas</li>
            </ul>
        </div>
    </td>
    <td class="px-3 py-2.5">
        <div class="campo-unidad">
            <span>$</span>
            <input type="number" name="detalles[{{ $idx }}][cargo]" step="0.01" min="0"
                   value="{{ $fila['cargo'] ?? '' }}"
                   aria-label="Cargo" data-monto="cargo"
                   @error("detalles.$idx.cargo") aria-invalid="true" @enderror
                   class="campo campo-compacto tabular-nums" />
        </div>
    </td>
    <td class="px-3 py-2.5">
        <div class="campo-unidad">
            <span>$</span>
            <input type="number" name="detalles[{{ $idx }}][abono]" step="0.01" min="0"
                   value="{{ $fila['abono'] ?? '' }}"
                   aria-label="Abono" data-monto="abono"
                   @error("detalles.$idx.abono") aria-invalid="true" @enderror
                   class="campo campo-compacto tabular-nums" />
        </div>
    </td>
    <td class="px-3 py-2.5 pr-5 text-right">
        <button type="button" class="btn-remove-row btn-icono" aria-label="Quitar movimiento">
            <x-icono nombre="cerrar" class="size-4" />
        </button>
    </td>
</tr>
