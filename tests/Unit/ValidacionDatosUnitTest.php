<?php

namespace Tests\Unit;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\Precio;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Models\Stock;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pruebas unitarias centradas directamente en las clases, modelos, accessors
 * y relaciones propias de la aplicación ClickBarrio.
 */
class ValidacionDatosUnitTest extends TestCase
{
    /**
     * PU-01: Verifica que el modelo ReservaItem calcula correctamente el accessor importe (cantidad * precio).
     *
     * @return void
     */
    public function test_modelo_reserva_item_calcula_importe_correctamente(): void
    {
        $item = new ReservaItem([
            'reserva_id'  => 1,
            'tienda_id'   => 2,
            'producto_id' => 3,
            'cantidad'    => 3,
            'precio'      => 4.25,
        ]);

        $this->assertEquals(12.75, $item->importe);
        $this->assertEquals(12.75, $item->importe_real);
    }

    /**
     * PU-02: Verifica que el modelo Reserva calcula el total consolidado sumando sus ReservaItem.
     *
     * @return void
     */
    public function test_modelo_reserva_calcula_total_de_varias_lineas(): void
    {
        $reserva = new Reserva(['user_id' => 1]);
        $reserva->setRelation('items', new Collection([
            new ReservaItem(['cantidad' => 2, 'precio' => 10.50]), // 21.00
            new ReservaItem(['cantidad' => 1, 'precio' => 4.99]),  // 4.99
            new ReservaItem(['cantidad' => 4, 'precio' => 1.25]),  // 5.00
        ]));

        $this->assertEquals(30.99, $reserva->total);
    }

    /**
     * PU-03: Verifica que un modelo Reserva sin líneas devuelve 0.0 en su accessor total.
     *
     * @return void
     */
    public function test_modelo_reserva_sin_items_devuelve_total_cero(): void
    {
        $reserva = new Reserva(['user_id' => 1]);
        $reserva->setRelation('items', new Collection());

        $this->assertSame(0.0, $reserva->total);
    }

    /**
     * PU-04: Verifica que CarritoItem calcula el subtotal al vuelo mediante getImporteAttribute().
     *
     * @return void
     */
    public function test_modelo_carrito_item_calcula_importe_al_vuelo(): void
    {
        $carritoItem = new CarritoItem([
            'carrito_id'  => 1,
            'tienda_id'   => 1,
            'producto_id' => 5,
            'cantidad'    => 4,
            'precio'      => 2.35,
        ]);

        $this->assertEquals(9.40, $carritoItem->importe);
    }

    /**
     * PU-05: Verifica las relaciones Eloquent del modelo Carrito (usuario e items).
     *
     * @return void
     */
    public function test_modelo_carrito_define_relaciones_usuario_e_items(): void
    {
        $carrito = new Carrito(['user_id' => 7]);

        $this->assertInstanceOf(BelongsTo::class, $carrito->usuario());
        $this->assertInstanceOf(HasMany::class, $carrito->items());
        $this->assertEquals(7, $carrito->user_id);
    }

    /**
     * PU-06: Verifica la asignación masiva y atributos del modelo Producto.
     *
     * @return void
     */
    public function test_modelo_producto_asignacion_masiva_y_relaciones(): void
    {
        $producto = new Producto([
            'categoria_id' => 1,
            'denominacion' => 'Aceite de oliva virgen extra',
            'imagen'       => 'productos/aceite.png',
        ]);

        $this->assertEquals(1, $producto->categoria_id);
        $this->assertEquals('Aceite de oliva virgen extra', $producto->denominacion);
        $this->assertEquals('productos/aceite.png', $producto->imagen);
        $this->assertInstanceOf(BelongsTo::class, $producto->categoria());
    }

    /**
     * PU-07: Verifica la asignación masiva y relaciones del modelo Tienda.
     *
     * @return void
     */
    public function test_modelo_tienda_asignacion_masiva_y_atributos(): void
    {
        $tienda = new Tienda([
            'categoria_id' => 2,
            'user_id'      => 4,
            'nombre'       => 'Modas Carmen',
            'email'        => 'modas@barrio.es',
            'telefono'     => '954112233',
            'direccion'    => 'Calle Real 14',
        ]);

        $this->assertEquals('Modas Carmen', $tienda->nombre);
        $this->assertEquals('modas@barrio.es', $tienda->email);
        $this->assertEquals(4, $tienda->user_id);
    }

    /**
     * PU-08: Verifica la asignación masiva del modelo Categoria.
     *
     * @return void
     */
    public function test_modelo_categoria_asignacion_masiva(): void
    {
        $categoria = new Categoria([
            'denominacion' => 'Alimentación y Bebidas',
        ]);

        $this->assertEquals('Alimentación y Bebidas', $categoria->denominacion);
    }

    /**
     * PU-09: Verifica los modelos Stock y Precio en su asociación producto-tienda.
     *
     * @return void
     */
    public function test_modelos_stock_y_precio_asignacion_y_valores(): void
    {
        $stock = new Stock([
            'producto_id' => 10,
            'tienda_id'   => 3,
            'stock'       => 25,
        ]);

        $precio = new Precio([
            'producto_id' => 10,
            'tienda_id'   => 3,
            'precio'      => 6.50,
        ]);

        $this->assertEquals(25, $stock->stock);
        $this->assertEquals(6.50, $precio->precio);
        $this->assertEquals($stock->producto_id, $precio->producto_id);
        $this->assertEquals($stock->tienda_id, $precio->tienda_id);
    }

    /**
     * PU-10: Verifica la instancia del modelo User y el cifrado seguro de su contraseña.
     *
     * @return void
     */
    public function test_modelo_user_atributos_y_password_cifrada(): void
    {
        $user = new User([
            'name'     => 'María López',
            'email'    => 'maria@clickbarrio.es',
            'password' => Hash::make('ClickBarrio2026*'),
        ]);

        $this->assertEquals('María López', $user->name);
        $this->assertEquals('maria@clickbarrio.es', $user->email);
        $this->assertTrue(Hash::check('ClickBarrio2026*', $user->password));
        $this->assertFalse(Hash::check('ClaveErronea', $user->password));
    }
}
