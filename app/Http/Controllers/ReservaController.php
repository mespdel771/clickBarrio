<?php

namespace App\Http\Controllers;

use App\Mail\ReservaUsuarioMail;
use App\Models\Carrito;
use App\Models\Precio;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Models\Stock;
use App\Models\Tienda;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador encargado de gestionar la consulta, detalle y creación de reservas,
 * así como el envío de notificaciones por correo electrónico tras finalizar una compra
 * y la descarga del comprobante en PDF.
 */
class ReservaController extends Controller
{
    /**
     * Muestra el listado de reservas filtrado según el rol del usuario autentificado:
     * - Administrador: visualiza todas las reservas del sistema.
     * - Gestor: visualiza las reservas que incluyen productos de sus tiendas,
     *   mostrando exclusivamente las líneas pertenecientes a sus establecimientos.
     * - Usuario: visualiza únicamente sus propias reservas.
     *
     * @return View
     */
    public function index(): View
    {
        $user = auth()->user();

        if ($user->hasRole('administrador')) {
            $reservas = Reserva::with([
                'user',
                'items.producto',
                'items.tienda',
            ])->orderByDesc('created_at')->get();
        } elseif ($user->hasRole('gestor')) {
            $tiendas = Tienda::where('user_id', $user->id)->pluck('id');

            $reservas = Reserva::whereHas('items', function ($q) use ($tiendas) {
                $q->whereIn('tienda_id', $tiendas);
            })
            ->with([
                'user',
                'items' => function ($q) use ($tiendas) {
                    $q->whereIn('tienda_id', $tiendas)->with(['producto', 'tienda']);
                },
            ])
            ->orderByDesc('created_at')
            ->get();
        } else {
            $reservas = Reserva::where('user_id', $user->id)
                ->with(['items.producto', 'items.tienda'])
                ->orderByDesc('created_at')
                ->get();
        }

        return view('reservas.index', compact('reservas'));
    }

    /**
     * Muestra el detalle de una reserva verificando los permisos de acceso según el rol:
     * - Administrador: acceso total a cualquier reserva.
     * - Gestor: acceso únicamente si la reserva contiene artículos de sus tiendas,
     *   cargando exclusivamente las líneas de sus propios establecimientos.
     * - Usuario: acceso únicamente si es el propietario de la reserva.
     *
     * @param Reserva $reserva Instancia de la reserva cuyo detalle se desea consultar.
     * @return View
     */
    public function show(Reserva $reserva): View
    {
        $user = auth()->user();

        if ($user->hasRole('gestor')) {
            $misTiendasIds = Tienda::where('user_id', $user->id)->pluck('id')->toArray();
            $tieneItemsDeMisTiendas = $reserva->items()->whereIn('tienda_id', $misTiendasIds)->exists();

            if (!$tieneItemsDeMisTiendas) {
                abort(403, 'No tienes permisos para ver esta reserva.');
            }

            $reserva->load([
                'items' => function ($q) use ($misTiendasIds) {
                    $q->whereIn('tienda_id', $misTiendasIds)->with(['producto', 'tienda']);
                },
            ]);
        } elseif (!$user->hasRole('administrador') && $reserva->user_id !== $user->id) {
            abort(403, 'No tienes permisos para ver esta reserva.');
        } else {
            $reserva->load([
                'items.producto',
                'items.tienda',
            ]);
        }

        return view('reservas.show', compact('reserva'));
    }

    /**
     * Genera y descarga el comprobante en PDF de una reserva validando los permisos
     * del usuario autentificado.
     *
     * @param Reserva $reserva Instancia de la reserva a exportar en PDF.
     * @return Response
     */
    public function descargarPdf(Reserva $reserva): Response
    {
        $user = auth()->user();

        if ($user->hasRole('gestor')) {
            $misTiendasIds = Tienda::where('user_id', $user->id)->pluck('id')->toArray();
            $tieneItems = $reserva->items()->whereIn('tienda_id', $misTiendasIds)->exists();

            if (!$tieneItems) {
                abort(403, 'No tienes permisos para descargar esta reserva.');
            }

            $reserva->load([
                'user',
                'items' => function ($q) use ($misTiendasIds) {
                    $q->whereIn('tienda_id', $misTiendasIds)->with(['producto', 'tienda']);
                },
            ]);
        } elseif (!$user->hasRole('administrador') && $reserva->user_id !== $user->id) {
            abort(403, 'No tienes permisos para descargar esta reserva.');
        } else {
            $reserva->load(['user', 'items.producto', 'items.tienda']);
        }

        $pdf = Pdf::loadView('pdf.reserva_usuario', [
            'reserva' => $reserva,
        ]);

        return $pdf->download('reserva_' . $reserva->id . '.pdf');
    }

    /**
     * Convierte el carrito actual del usuario en una reserva bajo transacción,
     * validando disponibilidad de stock y precios vigentes, descontando inventario
     * y enviando correos de confirmación tanto al usuario como a las tiendas implicadas.
     *
     * @return RedirectResponse
     *
     * @throws \Exception Si ningún producto del carrito tiene stock o precio válido disponible.
     */
    public function finalizarCompra(): RedirectResponse
    {
        $carrito = Carrito::where('user_id', Auth::id())
            ->with(['items.producto', 'items.tienda'])
            ->first();

        if (!$carrito || $carrito->items->isEmpty()) {
            return redirect()
                ->route('carrito.index')
                ->with('error', 'Carrito vacío.');
        }

        try {
            $resultado = DB::transaction(function () use ($carrito) {
                $itemsValidos = [];
                $itemsEliminados = [];
                $total = 0;

                foreach ($carrito->items as $item) {
                    $stock = Stock::where('producto_id', $item->producto_id)
                        ->where('tienda_id', $item->tienda_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock || $stock->stock < $item->cantidad) {
                        $itemsEliminados[] = $item;
                        continue;
                    }

                    $precio = Precio::where('producto_id', $item->producto_id)
                        ->where('tienda_id', $item->tienda_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$precio) {
                        $itemsEliminados[] = $item;
                        continue;
                    }

                    $precioFinal = $precio->precio;
                    $importe = $precioFinal * $item->cantidad;

                    $itemsValidos[] = [
                        'item'    => $item,
                        'precio'  => $precioFinal,
                        'importe' => $importe,
                    ];

                    $total += $importe;
                }

                if (empty($itemsValidos)) {
                    throw new \Exception('No hay productos disponibles.');
                }

                $reserva = Reserva::create([
                    'user_id' => Auth::id(),
                    'total'   => $total,
                ]);

                foreach ($itemsValidos as $data) {
                    $item = $data['item'];

                    ReservaItem::create([
                        'reserva_id'  => $reserva->id,
                        'tienda_id'   => $item->tienda_id,
                        'producto_id' => $item->producto_id,
                        'cantidad'    => $item->cantidad,
                        'precio'      => $data['precio'],
                        'importe'     => $data['importe'],
                    ]);

                    Stock::where('producto_id', $item->producto_id)
                        ->where('tienda_id', $item->tienda_id)
                        ->decrement('stock', $item->cantidad);
                }

                $carrito->items()->delete();

                return [
                    'reserva'    => $reserva,
                    'eliminados' => $itemsEliminados,
                ];
            });

            $reserva = $resultado['reserva'];
            $reserva->load(['user', 'items.producto', 'items.tienda']);

                       // Envío de correos protegido para no interrumpir la compra ni superar los 3 segundos
            try {
                Mail::to($reserva->user->email)
                    ->send(new ReservaUsuarioMail($reserva));

                $porTienda = $reserva->items->groupBy('tienda_id');

                foreach ($porTienda as $items) {
                    $tienda = $items->first()->tienda;

                    if ($tienda && $tienda->email) {
                        Mail::to($tienda->email)
                            ->send(new \App\Mail\ReservaTiendaMail($items, $tienda, $reserva));
                    }
                }
            } catch (\Throwable $mailError) {
                \Illuminate\Support\Facades\Log::error('Error enviando correos de reserva #' . $reserva->id . ': ' . $mailError->getMessage());
            }

            $msg = 'Reserva realizada correctamente.';

            if (!empty($resultado['eliminados'])) {
                $msg .= ' Algunos productos sin stock fueron eliminados.';
            }

            return redirect()
                ->route('reservas.show', $reserva->id)
                ->with('success', $msg);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error al procesar reserva: ' . $e->getMessage());

            return redirect()
                ->route('carrito.index')
                ->with('error', 'No se pudo procesar la reserva. Comprueba el stock disponible e inténtalo de nuevo.');
        }

    }
}

