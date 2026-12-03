@extends('layouts.app')

@section('title', '4Seasons | ' . ($usuario->exists ? 'Editar usuario' : 'Nuevo usuario'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 pt-6 pb-24 sm:px-6 lg:px-8">
        <a href="{{ route('admin.usuarios.index') }}" class="btn btn-fantasma btn-chico -ml-3">
            <x-icono nombre="flecha-izq" class="size-4" />
            Volver a usuarios
        </a>

        <h1 class="mt-4 text-3xl leading-tight font-semibold tracking-[-0.02em] text-azul sm:text-4xl">
            {{ $usuario->exists ? 'Editar usuario: ' . $usuario->name : 'Nuevo usuario' }}
        </h1>
        <p class="mt-2 text-[15px] text-tinta-suave">
            Define los datos de acceso y el rol correspondiente en el sistema.
        </p>

        @if ($errors->any())
            <div role="alert" class="aviso mt-6 bg-peligro-100 text-peligro">
                <x-icono nombre="alerta" class="mt-0.5 size-5" />
                <div>
                    <p class="font-semibold">Corrige los siguientes errores antes de guardar:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST"
              action="{{ $usuario->exists ? route('admin.usuarios.update', $usuario) : route('admin.usuarios.store') }}"
              class="mt-8 space-y-6 rounded-marca-lg border border-linea bg-blanco p-6 sm:p-8">
            @csrf
            @if ($usuario->exists)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="etiqueta">Nombre completo</label>
                <input type="text" id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="255"
                       class="campo" placeholder="Ej: Ana María López" />
            </div>

            <div>
                <label for="email" class="etiqueta">Correo electrónico</label>
                <input type="email" id="email" name="email" value="{{ old('email', $usuario->email) }}" required maxlength="255"
                       class="campo" placeholder="Ej: usuario@4seasons.com" />
            </div>

            <div>
                <label for="role" class="etiqueta">Rol asignado</label>
                <select id="role" name="role" required class="campo">
                    @foreach ($roles as $rolItem)
                        <option value="{{ $rolItem->value }}"
                            @selected(old('role', $usuario->role?->value ?? \App\Enums\UserRole::ECONOMISTA->value) === $rolItem->value)>
                            {{ $rolItem->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="etiqueta">
                        Contraseña
                        @if ($usuario->exists)
                            <span class="font-normal text-tinta-suave">(opcional)</span>
                        @endif
                    </label>
                    <input type="password" id="password" name="password"
                           @if (! $usuario->exists) required @endif
                           minlength="6" autocomplete="new-password" class="campo"
                           placeholder="{{ $usuario->exists ? 'Dejar vacío para mantener la actual' : 'Mínimo 6 caracteres' }}" />
                </div>

                <div>
                    <label for="password_confirmation" class="etiqueta">Confirmar contraseña</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           @if (! $usuario->exists) required @endif
                           minlength="6" autocomplete="new-password" class="campo"
                           placeholder="Repite la contraseña" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-linea pt-6">
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-fantasma">Cancelar</a>
                <button type="submit" class="btn btn-primario">
                    <x-icono nombre="check" class="size-5" />
                    {{ $usuario->exists ? 'Guardar cambios' : 'Crear usuario' }}
                </button>
            </div>
        </form>
    </div>
@endsection
