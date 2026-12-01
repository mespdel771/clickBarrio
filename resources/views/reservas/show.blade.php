{{-- Vista de detalle individual de una reserva realizada por el usuario --}}
@extends('layouts.formulario')

@section('contenido')

    {{-- Botones superiores de navegación y descarga de comprobante PDF --}}
    <div class="acciones-tabla" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <a href="{{ route('reservas.index') }}" class="boton-volver">
            ← Volver a mis reservas
        </a>

        <a href="{{ route('reservas.pdf', $reserva->id) }}" class="boton-guardar">
            Descargar PDF
        </a>
    </div>

    {{-- Mensaje de éxito en sesión (ej. al confirmar una nueva reserva) --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <h2>
        Detalle de la reserva
    </h2>

    {{-- Contenedor principal con la cabecera y el desglose de líneas de la reserva --}}
    <div class="carrito-contenedor">

        <h3>
            Reserva nº {{ $reserva->id }}
        </h3>

        <p>
            Fecha: {{ $reserva->created_at->format('d/m/Y H:i') }}
        </p>

        @php
            // Inicializa el acumulador del importe total visible de la reserva
            $total = 0;
        @endphp

        {{-- Recorre cada artículo incluido en la reserva --}}
        @foreach($reserva->items as $item)

            @php
                // Calcula el subtotal de la línea y lo suma al total general
                $importe = $item->precio * $item->cantidad;
                $total += $importe;
            @endphp

            <article class="carrito-item">
                {{-- Datos del producto, tienda asociada, cantidad y precio unitario --}}
                <div class="carrito-producto">
                    <div class="carrito-producto-info">
                        <h3>
                            {{ $item->producto?->denominacion ?? 'Producto eliminado' }}
                        </h3>

                        <p>
                            <strong>Tienda:</strong>
                            {{ $item->tienda?->nombre ?? 'Tienda eliminada' }}
                        </p>

                        <p>
                            Cantidad: {{ $item->cantidad }}
                        </p>

                        <p>
                            Precio: {{ number_format($item->precio, 2) }} €
                        </p>
                    </div>
                </div>

                {{-- Importe subtotal de la línea --}}
                <div class="carrito-importe">
                    <strong>
                        {{ number_format($importe, 2) }} €
                    </strong>
                </div>
            </article>

        @endforeach

        {{-- Importe total consolidado de toda la reserva --}}
        <div class="carrito-total">
            <span>
                {{ auth()->user()->hasRole('gestor') ? 'Total de tus tiendas' : 'Total' }}
            </span>

            <strong>
                {{ number_format($total, 2) }} €
            </strong>
        </div>

    </div>

@endsection
