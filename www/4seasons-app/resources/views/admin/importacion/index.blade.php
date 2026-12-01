@extends('layouts.app')

@section('title', '4Seasons | Importación Contable CSV / Excel')

@section('content')
    <div class="mx-auto max-w-5xl px-4 pt-6 pb-20 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4 border-b border-linea pb-6">
            <div>
                <p class="text-sm font-medium text-aqua-600">Contabilidad General · Carga Masiva</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-[-0.02em] text-azul">
                    Importación de Cuentas y Partidas (CSV / Excel)
                </h1>
                <p class="mt-1 text-sm text-tinta-suave">
                    Carga masivamente el catálogo de cuentas o asientos contables desde archivos <strong>.csv</strong> o <strong>.xlsx</strong> con validación automática de partida doble.
                </p>
            </div>
            <a href="{{ route('admin.estados-financieros.index') }}"
               class="inline-flex min-h-10 items-center rounded-marca-sm border border-azul/30 bg-blanco px-4 text-sm font-medium text-azul hover:border-azul">
                Ver Estados Financieros →
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="mb-6 rounded-marca-sm border border-aqua bg-aqua-100/80 px-4 py-3 text-sm font-medium text-azul-900">
                ✔ {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-marca-sm border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <p class="font-semibold">No se pudo completar la importación:</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-8 md:grid-cols-2">
            {{-- Importar Catálogo de Cuentas --}}
            <section class="flex flex-col justify-between rounded-marca border border-linea bg-blanco p-6 shadow-xs">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="rounded bg-azul px-2.5 py-0.5 text-xs font-semibold text-blanco">Paso 1</span>
                        <a href="{{ route('admin.importacion.plantilla', 'cuentas') }}"
                           class="text-xs font-medium text-aqua-600 underline hover:text-azul">
                            ⬇ Descargar plantilla CSV
                        </a>
                    </div>
                    <h2 class="mt-3 text-lg font-semibold text-azul">Importar Catálogo de Cuentas</h2>
                    <p class="mt-1 text-xs leading-relaxed text-tinta-suave">
                        Columnas: <code class="rounded bg-neutro px-1 text-azul">Código, Nombre de cuenta, Tipo de cuenta, Naturaleza de cuenta, Saldo Inicial</code>
                        (también se aceptan <code class="rounded bg-neutro px-1 text-azul">codigo, cuenta, saldo, tipocuenta, tiposaldo</code>).
                    </p>
                    <a href="{{ route('admin.cuentas.formato', 'xlsx') }}"
                       class="mt-2 inline-block text-xs font-medium text-aqua-600 underline hover:text-azul">
                        ⬇ Descargar formato Excel (.xlsx)
                    </a>
                </div>

                <form method="POST" action="{{ route('admin.importacion.cuentas') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="archivo_cuentas"
                               class="flex h-11 w-full cursor-pointer items-center justify-between gap-2 rounded-marca-sm border border-dashed border-azul/40 bg-neutro/40 px-3.5 text-xs text-azul hover:border-aqua">
                            <span id="lbl_cuentas" class="truncate font-medium">📎 Seleccionar archivo (.csv o .xlsx)...</span>
                            <span class="shrink-0 rounded bg-blanco px-2.5 py-1 text-[11px] font-semibold text-azul shadow-2xs">Examinar</span>
                        </label>
                        <input type="file" id="archivo_cuentas" name="archivo_cuentas" accept=".csv,.txt,.xlsx" required class="hidden"
                               onchange="document.getElementById('lbl_cuentas').textContent = this.files[0] ? '📄 ' + this.files[0].name : '📎 Seleccionar archivo (.csv o .xlsx)...'" />
                    </div>

                    <button type="submit"
                            class="w-full cursor-pointer rounded-marca-sm bg-azul px-4 py-2.5 text-sm font-medium text-blanco hover:bg-azul-700">
                        Importar Catálogo de Cuentas
                    </button>
                </form>
            </section>

            {{-- Importar Partidas Contables --}}
            <section class="flex flex-col justify-between rounded-marca border border-linea bg-blanco p-6 shadow-xs">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="rounded bg-aqua px-2.5 py-0.5 text-xs font-semibold text-azul-900">Paso 2</span>
                        <a href="{{ route('admin.importacion.plantilla', 'partidas') }}"
                           class="text-xs font-medium text-aqua-600 underline hover:text-azul">
                            Descargar plantilla CSV
                        </a>
                    </div>
                    <h2 class="mt-3 text-lg font-semibold text-azul">Importar Partidas Contables</h2>
                    <p class="mt-1 text-xs leading-relaxed text-tinta-suave">
                        Columnas: <code class="rounded bg-neutro px-1 text-azul">asiento, fecha, concepto, tipodocumento, numerodocumento, codigo_cuenta, cargo, abono</code>.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.importacion.partidas') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="archivo_partidas"
                               class="flex h-11 w-full cursor-pointer items-center justify-between gap-2 rounded-marca-sm border border-dashed border-azul/40 bg-neutro/40 px-3.5 text-xs text-azul hover:border-aqua">
                            <span id="lbl_partidas" class="truncate font-medium">📎 Seleccionar archivo (.csv o .xlsx)...</span>
                            <span class="shrink-0 rounded bg-blanco px-2.5 py-1 text-[11px] font-semibold text-azul shadow-2xs">Examinar</span>
                        </label>
                        <input type="file" id="archivo_partidas" name="archivo_partidas" accept=".csv,.txt,.xlsx" required class="hidden"
                               onchange="document.getElementById('lbl_partidas').textContent = this.files[0] ? '📄 ' + this.files[0].name : '📎 Seleccionar archivo (.csv o .xlsx)...'" />
                    </div>

                    <button type="submit"
                            class="w-full cursor-pointer rounded-marca-sm bg-aqua px-4 py-2.5 text-sm font-semibold text-azul-900 hover:bg-aqua-600">
                        Importar Partidas Contables
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection