<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder encargado de rellenar la tabla 'productos' con el catálogo inicial
 * distribuido por categorías (Alimentación, Ropa, Peluquería, Ferretería y Otros),
 * generando automáticamente las imágenes de demostración en el disco público.
 */
class ProductoSeeder extends Seeder
{
    /**
     * Ejecuta el rellenado de datos insertando o actualizando los productos base del catálogo
     * y asegurando que sus archivos de imagen existan físicamente en almacenamiento público.
     *
     * @return void
     */
    public function run(): void
    {
        $productos = [
            // Alimentación
            ['categoria_id' => 1, 'denominacion' => 'Viena de pan', 'archivo' => 'viena.png'],
            ['categoria_id' => 1, 'denominacion' => 'Ketchup', 'archivo' => 'ketchup.png'],
            ['categoria_id' => 1, 'denominacion' => 'Leche entera', 'archivo' => 'leche.png'],
            ['categoria_id' => 1, 'denominacion' => 'Pan integral', 'archivo' => 'pan_integral.png'],
            ['categoria_id' => 1, 'denominacion' => 'Aceite de oliva', 'archivo' => 'aceite.png'],
            ['categoria_id' => 1, 'denominacion' => 'Arroz', 'archivo' => 'arroz.png'],

            // Ropa y Complementos
            ['categoria_id' => 2, 'denominacion' => 'Pantalón corto señora', 'archivo' => 'pantaloncorto.png'],
            ['categoria_id' => 2, 'denominacion' => 'Blusa señora', 'archivo' => 'blusa.png'],
            ['categoria_id' => 2, 'denominacion' => 'Camiseta hombre', 'archivo' => 'camiseta.png'],
            ['categoria_id' => 2, 'denominacion' => 'Chaqueta invierno', 'archivo' => 'chaqueta.png'],
            ['categoria_id' => 2, 'denominacion' => 'Sudadera', 'archivo' => 'sudadera.png'],

            // Peluquería y Estética
            ['categoria_id' => 3, 'denominacion' => 'Champú anti-caspa', 'archivo' => 'caspa.png'],
            ['categoria_id' => 3, 'denominacion' => 'Gel fijador', 'archivo' => 'gel.png'],
            ['categoria_id' => 3, 'denominacion' => 'Secador pelo', 'archivo' => 'secador.png'],
            ['categoria_id' => 3, 'denominacion' => 'Cepillo pelo', 'archivo' => 'cepillo.png'],

            // Ferretería
            ['categoria_id' => 4, 'denominacion' => 'Martillo', 'archivo' => 'martillo.png'],
            ['categoria_id' => 4, 'denominacion' => 'Destornillador', 'archivo' => 'destornillador.png'],
            ['categoria_id' => 4, 'denominacion' => 'Taladro', 'archivo' => 'taladro.png'],
            ['categoria_id' => 4, 'denominacion' => 'Llave inglesa', 'archivo' => 'llave.png'],
            ['categoria_id' => 4, 'denominacion' => 'Sierra manual', 'archivo' => 'sierra.png'],

            // Otros
            ['categoria_id' => 5, 'denominacion' => 'Agua mineral', 'archivo' => 'agua.png'],
            ['categoria_id' => 5, 'denominacion' => 'Refresco cola', 'archivo' => 'cola.png'],
            ['categoria_id' => 5, 'denominacion' => 'Tiritas', 'archivo' => 'tiritas.png'],
            ['categoria_id' => 5, 'denominacion' => 'Pilas AA', 'archivo' => 'pilas.png'],
            ['categoria_id' => 5, 'denominacion' => 'Bombilla LED', 'archivo' => 'bombilla.png'],
        ];

        // Asegura que existan los directorios de destino
        Storage::disk('public')->makeDirectory('productos');
        if (!is_dir(public_path('storage/productos'))) {
            @mkdir(public_path('storage/productos'), 0775, true);
        }

        foreach ($productos as $producto) {
            $rutaRelativa = 'productos/' . $producto['archivo'];

            // Genera una imagen PNG de demostración si no existe aún en disco
            $this->asegurarImagenProducto(
                $rutaRelativa,
                $producto['denominacion'],
                $producto['categoria_id']
            );

            DB::table('productos')->updateOrInsert(
                [
                    'denominacion' => $producto['denominacion'],
                ],
                [
                    'categoria_id' => $producto['categoria_id'],
                    'imagen'       => $rutaRelativa,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]
            );
        }
    }

    /**
     * Genera un archivo PNG de muestra válido para el producto si no existe todavía.
     *
     * @param string $rutaRelativa Ruta relativa dentro del disco público (ej. 'productos/viena.png').
     * @param string $nombre Nombre del producto a rotular en la imagen.
     * @param int $categoriaId Identificador de categoría para asignar un color distintivo.
     * @return void
     */
    private function asegurarImagenProducto(string $rutaRelativa, string $nombre, int $categoriaId): void
    {
        $rutaStorage = storage_path('app/public/' . $rutaRelativa);
        $rutaPublic = public_path('storage/' . $rutaRelativa);

        if (file_exists($rutaStorage) && file_exists($rutaPublic)) {
            return;
        }
        $colores = array(
            1 => array(234, 88, 12),   // Alimentación (naranja cálido)
            2 => array(79, 70, 229),   // Ropa (índigo)
            3 => array(219, 39, 119),  // Peluquería (rosa)
            4 => array(37, 99, 235),   // Ferretería (azul)
            5 => array(5, 150, 105),   // Otros (verde esmeralda)
        );

        $rgb = $colores[$categoriaId] ?? array(75, 85, 99);
        $r = $rgb[0];
        $g = $rgb[1];
        $b = $rgb[2];



        $ancho = 320;
        $alto = 320;
        $img = imagecreatetruecolor($ancho, $alto);

        $fondo = imagecolorallocate($img, $r, $g, $b);
        $borde = imagecolorallocate($img, 255, 255, 255);
        $textoColor = imagecolorallocate($img, 255, 255, 255);

        imagefill($img, 0, 0, $fondo);
        imagerectangle($img, 12, 12, $ancho - 13, $alto - 13, $borde);

        // Marca superior ClickBarrio
        $cabecera = 'CLICKBARRIO';
        imagestring($img, 4, (int) (($ancho - strlen($cabecera) * imagefontwidth(4)) / 2), 95, $cabecera, $textoColor);

        // Nombre del producto centrado (sin acentos para la fuente GD integrada)
        $limpio = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre) ?: $nombre;
        $lineas = explode("\n", wordwrap(strtoupper($limpio), 20, "\n"));
        $y = 145;

        foreach ($lineas as $linea) {
            $x = (int) (($ancho - strlen($linea) * imagefontwidth(5)) / 2);
            imagestring($img, 5, max(20, $x), $y, $linea, $textoColor);
            $y += 24;
        }

        imagepng($img, $rutaStorage);
        imagedestroy($img);

        if (!file_exists($rutaPublic)) {
            @copy($rutaStorage, $rutaPublic);
        }
    }
}
