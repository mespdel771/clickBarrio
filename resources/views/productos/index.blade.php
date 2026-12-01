{{-- Vista principal del catálogo y gestión de productos adaptada según el rol (Gestor, Administrador o Usuario) --}}
@extends('layouts.formulario')

@section('contenido')

    {{-- Barra de navegación superior: regreso al panel y botón de alta de producto (solo administrador) --}}
    <div class="acciones-tabla">
        <a href="{{ route('dashboard') }}" class="boton-volver">
            ← Volver al panel
        </a>

        @if(auth()->user()->hasRole('administrador'))
            <a href="{{ route('productos.create') }}" class="boton-guardar">
                + Nuevo producto
            </a>
        @endif
    </div>

    <h2>
        Productos
    </h2>

    {{-- Filtro por categoría antes de paginar --}}
    @if(isset($categorias) && $categorias->count())
        <form method="GET" action="{{ route('productos.index') }}" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <label for="filtro-categoria" style="font-weight: 600;">
                Filtrar por categoría:
            </label>

            <select id="filtro-categoria" name="categoria" onchange="this.form.submit()" style="padding: 0.5rem 0.75rem; border-radius: 8px; border: 1px solid #d1d5db;">
                <option value="">Todas las categorías</option>
                @foreach($categorias as $cat)
                    <option value="{{ $cat->id }}" {{ request('categoria') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->denominacion }}
                    </option>
                @endforeach
            </select>

            @if(request('categoria'))
                <a href="{{ route('productos.index') }}" class="boton-volver">
                    Limpiar filtro
                </a>
            @endif
        </form>
    @endif

    {{-- Sección para el gestor (o usuarios con tiendas asignadas) --}}
    @if(auth()->user()->hasRole('gestor') || (isset($tiendas) && $tiendas->count()))

        {{-- Listado de tiendas gestionadas por el usuario actual --}}
        @if(isset($tiendas) && $tiendas->count())
            <div class="tiendas-gestor" style="margin-bottom: 1rem;">
                <strong>
                    Tiendas:
                </strong>

                @foreach($tiendas as $tienda)
                    <span>
                        {{ $tienda->nombre }}
                    </span>

                    @if(!$loop->last)
                        ,
                    @endif
                @endforeach
            </div>
        @endif

        {{-- Tabla de productos actualmente activos en las tiendas del gestor --}}
        <div class="tabla-contenedor">
            <table class="tabla-crud">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Imagen</th>
                        <th>Stock</th>
                        <th>Precio</th>
                        <th>Gestión</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($productos as $producto)
                        <tr>
                            <td>
                                {{ $producto->denominacion }}
                            </td>

                            <td>
                                {{ $producto->categoria->denominacion ?? 'Sin categoría' }}
                            </td>

                            <td>
                                @if($producto->imagen && file_exists(public_path('storage/' . $producto->imagen)))
                                    <img src="{{ asset('storage/' . $producto->imagen) }}"
                                         alt="{{ $producto->denominacion }}"
                                         style="
                                            width:80px;
                                            height:80px;
                                            object-fit:cover;
                                            border-radius:12px;
                                         ">
                                @else
                                    Sin imagen
                                @endif
                            </td>

                            {{-- Desglose de inventario disponible por cada tienda del gestor --}}
                            <td>
                                @forelse($producto->stocks as $stock)
                                    <div>
                                        <strong>{{ $stock->tienda?->nombre }}:</strong>
                                        {{ $stock->stock }} unidades
                                    </div>
                                @empty
                                    Sin stock (0)
                                @endforelse
                            </td>

                            {{-- Desglose de precio establecido por cada tienda del gestor --}}
                            <td>
                                @forelse($producto->precios as $precio)
                                    <div>
                                        <strong>{{ $precio->tienda?->nombre }}:</strong>
                                        {{ number_format($precio->precio, 2) }} €
                                    </div>
                                @empty
                                    Sin precio (0.00 €)
                                @endforelse
                            </td>

                            <td class="acciones-tabla">
                                <a href="{{ route('productos.edit', $producto) }}" class="boton-editar">
                                    Editar
                                </a>

                                {{-- Botón para retirar el producto de las tiendas del gestor --}}
                                <form method="POST"
                                      action="{{ route('productos.removeFromCatalog', $producto) }}"
                                      class="form-eliminar">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            class="boton-eliminar"
                                            onclick="abrirModalEliminar(this)">
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                No tienes productos en tus tiendas
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginación de los productos del gestor --}}
        @if($productos instanceof \Illuminate\Pagination\LengthAwarePaginator && $productos->hasPages())
            <div class="paginacion">
                {{ $productos->links('vendor.pagination.custom') }}
            </div>
        @endif

        <hr>

        {{-- Catálogo general de productos aún no añadidos a todas las tiendas del gestor --}}
        <h2 class="titulo-categoria">
            Productos disponibles para añadir
        </h2>

        <div class="tabla-contenedor">
            <table class="tabla-crud">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Imagen</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($productosDisponibles as $producto)
                        <tr>
                            <td>
                                {{ $producto->denominacion }}
                            </td>

                            <td>
                                @if($producto->imagen && \Illuminate\Support\Facades\Storage::disk('public')->exists($producto->imagen))
                                    <img src="{{ asset('storage/' . $producto->imagen) }}"
                                         alt="{{ $producto->denominacion }}"
                                         style="width:80px; height:80px; object-fit:cover; border-radius:8px;">
                                @else
                                    <span>
                                        Sin imagen
                                    </span>
                                @endif
                            </td>

                            <td>
                                <a href="{{ route('productos.edit', $producto) }}" class="boton-guardar">
                                    Añadir a mi catálogo
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                No hay productos disponibles
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    {{-- Sección para el rol administrador --}}
    @elseif(auth()->user()->hasRole('administrador'))

        {{-- Cuadrícula completa de productos con opciones de edición y borrado --}}
        <div class="catalogo-productos">
            @forelse($productos as $producto)
                <article class="producto-catalogo">
                    @if($producto->imagen && \Illuminate\Support\Facades\Storage::disk('public')->exists($producto->imagen))
                        <img src="{{ asset('storage/'.$producto->imagen) }}"
                             alt="{{ $producto->denominacion }}"
                             style="
                                width:120px;
                                height:120px;
object-fit:cover;
border-radius:12px;
">
@else

Sin imagen

@endif