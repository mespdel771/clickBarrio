<?php

namespace Tests\Feature;

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\Precio;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\Stock;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Prueba de integración end-to-end del flujo central de ClickBarrio:
 * carrito multitienda -> validación de stock -> confirmación de reserva ->
 * descuento de inventario -> aislamiento por gestor -> descarga de PDF.
 */
class FlujoReservaIntegracionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PI-10: Verifica el ciclo completo desde añadir artículos de varias tiendas al carrito
     * hasta confirmar la reserva, descontar stock, aislar líneas por gestor y descargar el PDF.
     *
     * @return void
     */
    public function test_flujo_completo_carrito_reserva_descuento_stock_y_pdf(): void
    {
        Mail::fake();

        // 1. Preparamos cliente, dos gestores, categorías, dos tiendas y dos productos
        $cliente = User::factory()->create();
        $cliente->syncRoles(['usuario']);

        $gestorA = User::factory()->create();
        $gestorA->syncRoles(['gestor']);

        $gestorB = User::factory()->create();
        $gestorB->syncRoles(['gestor']);

        $categoria = Categoria::create(['denominacion' => 'Alimentación']);

        $tiendaA = Tienda::create([
            'categoria_id' => $categoria->id,
            'user_id'      => $gestorA->id,
            'nombre'       => 'Panadería El Horno',
            'email'        => 'horno@clickbarrio.es',
            'direccion'    => 'Calle Pan 1',
        ]);

        $tiendaB = Tienda::create([
            'categoria_id' => $categoria->id,
            'user_id'      => $gestorB->id,
            'nombre'       => 'Ultramarinos La Plaza',
            'email'        => 'plaza@clickbarrio.es',
            'direccion'    => 'Plaza Mayor 4',
        ]);

        $productoA = Producto::create([
            'categoria_id' => $categoria->id,
            'denominacion' => 'Pan integral artesanal',
            'imagen'       => 'productos/pan_integral.png',
        ]);

        $productoB = Producto::create([
            'categoria_id' => $categoria->id,
            'denominacion' => 'Aceite de oliva virgen',
            'imagen'       => 'productos/aceite.png',
        ]);

        Precio::create([
            'producto_id' => $productoA->id,
            'tienda_id'   => $tiendaA->id,
            'precio'      => 2.50,
        ]);

        Stock::create([
            'producto_id' => $productoA->id,
            'tienda_id'   => $tiendaA->id,
            'stock'       => 10,
        ]);

        Precio::create([
            'producto_id' => $productoB->id,
            'tienda_id'   => $tiendaB->id,
            'precio'      => 8.00,
        ]);

        Stock::create([
            'producto_id' => $productoB->id,
            'tienda_id'   => $tiendaB->id,
            'stock'       => 8,
        ]);

        // 2. El cliente intenta añadir más unidades de las disponibles (debe rechazarse con 422)
        $this->actingAs($cliente)
            ->postJson(route('carrito.add'), [
                'producto_id' => $productoA->id,
                'tienda_id'   => $tiendaA->id,
                'cantidad'    => 15,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 3. El cliente añade 3 unidades de Tienda A y 2 unidades de Tienda B
        $this->actingAs($cliente)
            ->postJson(route('carrito.add'), [
                'producto_id' => $productoA->id,
                'tienda_id'   => $tiendaA->id,
                'cantidad'    => 3,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->actingAs($cliente)
            ->postJson(route('carrito.add'), [
                'producto_id' => $productoB->id,
                'tienda_id'   => $tiendaB->id,
                'cantidad'    => 2,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // 4. El cliente confirma la reserva
        $respuestaCompra = $this->actingAs($cliente)
            ->post(route('carrito.finalizar'));

        $reserva = Reserva::where('user_id', $cliente->id)->first();
        $this->assertNotNull($reserva, 'La reserva debe haberse creado en la base de datos.');

        $respuestaCompra->assertRedirect(route('reservas.show', $reserva->id));

        // 5. Verificamos el detalle de la reserva, el total calculado y el vaciado del carrito
        $reserva->load('items');
        $this->assertCount(2, $reserva->items);
        $this->assertEquals(23.50, $reserva->total); // (3 * 2.50) + (2 * 8.00) = 7.50 + 16.00 = 23.50

        $carrito = Carrito::where('user_id', $cliente->id)->first();
        $this->assertCount(0, $carrito->items);

        // 6. Verificamos el descuento exacto de stock en ambas tiendas
        $this->assertDatabaseHas('stocks', [
            'producto_id' => $productoA->id,
            'tienda_id'   => $tiendaA->id,
            'stock'       => 7, // 10 - 3
        ]);

        $this->assertDatabaseHas('stocks', [
            'producto_id' => $productoB->id,
            'tienda_id'   => $tiendaB->id,
            'stock'       => 6, // 8 - 2
        ]);

        // 7. Verificamos que Gestor A solo ve los productos de su tienda y no los de Tienda B
        $this->actingAs($gestorA)
            ->get(route('reservas.show', $reserva->id))
            ->assertStatus(200)
            ->assertSee('Pan integral artesanal')
            ->assertDontSee('Aceite de oliva virgen');

        // 8. Verificamos que el cliente puede descargar el PDF de su reserva
        $respuestaPdf = $this->actingAs($cliente)
            ->get(route('reservas.pdf', $reserva->id));

        $respuestaPdf->assertStatus(200);
        $this->assertStringContainsString(
            'application/pdf',
            (string) $respuestaPdf->headers->get('Content-Type')
        );
    }
}
