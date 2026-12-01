<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador encargado de gestionar la consulta y cálculo del TOP 10 de ingresos de la plataforma.
 */
class IngresoController extends Controller
{
    /**
     * Muestra el resumen de ingresos totales y el ranking TOP 10 (por tienda, por producto y por cliente)
     * filtrado según el rol del usuario autenticado:
     * - Administrador: visualiza todos los ingresos globales del sistema.
     * - Gestor: visualiza únicamente los ingresos generados por sus propias tiendas.
     *
     * @return View
     */
    public function index(): View
    {
        $user = auth()->user();

        // Administrador puede consultar todos los ingresos globales (TOP 10)
        if ($user->hasRole('administrador')) {

            $totalIngresos = DB::table('reserva_items')
                ->sum(DB::raw('cantidad * precio'));

            $ingresosPorTienda = DB::table('reserva_items')
                ->join('tiendas', 'reserva_items.tienda_id', '=', 'tiendas.id')
                ->select(
                    'tiendas.id',
                    'tiendas.nombre',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total')
                )
                ->groupBy('tiendas.id', 'tiendas.nombre')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $ingresosPorProducto = DB::table('reserva_items')
                ->join('productos', 'reserva_items.producto_id', '=', 'productos.id')
                ->select(
                    'productos.id',
                    'productos.denominacion',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total')
                )
                ->groupBy('productos.id', 'productos.denominacion')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $clientes = DB::table('reserva_items')
                ->join('reservas', 'reserva_items.reserva_id', '=', 'reservas.id')
                ->join('users', 'reservas.user_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'users.name',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total_gastado')
                )
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total_gastado')
                ->limit(10)
                ->get();

            return view('ingresos.index', compact(
                'totalIngresos',
                'ingresosPorTienda',
                'ingresosPorProducto',
                'clientes'
            ));
        }

        // Gestor solo consulta los ingresos de su tienda o tiendas (TOP 10)
        if ($user->hasRole('gestor')) {

            $tiendas = DB::table('tiendas')
                ->where('user_id', $user->id)
                ->pluck('id')
                ->toArray();

            $totalIngresos = DB::table('reserva_items')
                ->whereIn('tienda_id', $tiendas)
                ->sum(DB::raw('cantidad * precio'));

            $ingresosPorTienda = DB::table('reserva_items')
                ->join('tiendas', 'reserva_items.tienda_id', '=', 'tiendas.id')
                ->whereIn('reserva_items.tienda_id', $tiendas)
                ->select(
                    'tiendas.id',
                    'tiendas.nombre',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total')
                )
                ->groupBy('tiendas.id', 'tiendas.nombre')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $ingresosPorProducto = DB::table('reserva_items')
                ->join('productos', 'reserva_items.producto_id', '=', 'productos.id')
                ->whereIn('reserva_items.tienda_id', $tiendas)
                ->select(
                    'productos.id',
                    'productos.denominacion',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total')
                )
                ->groupBy('productos.id', 'productos.denominacion')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $clientes = DB::table('reserva_items')
                ->join('reservas', 'reserva_items.reserva_id', '=', 'reservas.id')
                ->join('users', 'reservas.user_id', '=', 'users.id')
                ->whereIn('reserva_items.tienda_id', $tiendas)
                ->select(
                    'users.id',
                    'users.name',
                    DB::raw('SUM(reserva_items.cantidad * reserva_items.precio) as total_gastado')
                )
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total_gastado')
                ->limit(10)
                ->get();

            return view('ingresos.index', compact(
                'totalIngresos',
                'ingresosPorTienda',
                'ingresosPorProducto',
                'clientes'
            ));
        }

        abort(403);
    }
}
