@props(['paginador', 'nombre' => 'registros'])

@php
    $total = $paginador->total();
    $actual = $paginador->currentPage();
    $ultima = $paginador->lastPage();

    // Primera, última y las páginas vecinas a la actual; el resto se resume con "…"
    $paginas = collect([1, $ultima])
        ->merge(range(max(1, $actual - 1), min($ultima, $actual + 1)))
        ->unique()->sort()->values();

    $claseEnlace = 'inline-flex h-10 min-w-10 items-center justify-center rounded-marca-sm border px-3 text-[15px] font-medium tabular-nums transition-[background-color,border-color] duration-150';
@endphp

@if ($total > 0)
    <div class="mt-8 flex flex-wrap items-center justify-between gap-x-6 gap-y-4 print:hidden">
        <p class="text-[15px] text-tinta-suave tabular-nums">
            Mostrando {{ $paginador->firstItem() }}–{{ $paginador->lastItem() }} de {{ $total }} {{ $nombre }}
        </p>

        @if ($paginador->hasPages())
            <nav aria-label="Paginación de {{ $nombre }}">
                <ul class="flex flex-wrap items-center gap-2">
                    <li>
                        @if ($paginador->onFirstPage())
                            <span aria-disabled="true" class="{{ $claseEnlace }} cursor-not-allowed border-linea bg-blanco text-tinta-suave opacity-50">Anterior</span>
                        @else
                            <a href="{{ $paginador->previousPageUrl() }}" rel="prev"
                               class="{{ $claseEnlace }} border-linea bg-blanco text-azul hover:border-azul">Anterior</a>
                        @endif
                    </li>

                    @foreach ($paginas as $pagina)
                        @if (! $loop->first && $pagina - $paginas[$loop->index - 1] > 1)
                            <li aria-hidden="true" class="px-1 text-tinta-suave">…</li>
                        @endif

                        <li>
                            @if ($pagina === $actual)
                                <span aria-current="page" class="{{ $claseEnlace }} border-azul bg-azul text-blanco">{{ $pagina }}</span>
                            @else
                                <a href="{{ $paginador->url($pagina) }}" aria-label="Ir a la página {{ $pagina }}"
                                   class="{{ $claseEnlace }} border-linea bg-blanco text-azul hover:border-azul">{{ $pagina }}</a>
                            @endif
                        </li>
                    @endforeach

                    <li>
                        @if ($paginador->hasMorePages())
                            <a href="{{ $paginador->nextPageUrl() }}" rel="next"
                               class="{{ $claseEnlace }} border-linea bg-blanco text-azul hover:border-azul">Siguiente</a>
                        @else
                            <span aria-disabled="true" class="{{ $claseEnlace }} cursor-not-allowed border-linea bg-blanco text-tinta-suave opacity-50">Siguiente</span>
                        @endif
                    </li>
                </ul>
            </nav>
        @endif
    </div>
@endif
