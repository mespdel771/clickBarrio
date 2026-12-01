{{-- Sistema de ayuda en línea integrada por perfiles de usuario --}}
@extends('layouts.formulario')

@section('contenido')

    <div style="margin-bottom: 1.5rem;">
        <h2>
            Guía de Uso de ClickBarrio por Perfiles
        </h2>
        <p style="color: #4b5563;">
            Consulta el funcionamiento completo de la plataforma según tu perfil de acceso y las cuentas disponibles para pruebas.
        </p>
    </div>

    {{-- Botones de navegación rápida por sección --}}
    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 2rem; border-bottom: 2px solid #e5e7eb; padding-bottom: 1rem;">
        <a href="#acceso-cuentas" class="boton-volver" style="text-decoration: none;">
            🔑 Acceso y Cuentas
        </a>
        <a href="#perfil-cliente" class="boton-guardar" style="text-decoration: none;">
            🛒 Perfil Cliente
        </a>
        <a href="#perfil-gestor" class="boton-editar" style="text-decoration: none;">
            🏪 Perfil Gestor
        </a>
        <a href="#perfil-admin" class="boton-volver" style="text-decoration: none;">
            🛠️ Perfil Administrador
        </a>
    </div>

    {{-- SECCIÓN 1: ACCESO Y USUARIOS DE PRUEBA --}}
    <section id="acceso-cuentas" style="margin-bottom: 2rem; padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #ffffff;">
        <h3 style="margin-top: 0; color: #111827;">
            1. Acceso a la aplicación y cuentas de demostración
        </h3>
        <p style="color: #374151; line-height: 1.6;">
            Desde la portada pública cualquier visitante puede consultar la presentación de la plataforma. Para explorar el catálogo completo, realizar reservas o administrar comercios es necesario iniciar sesión o crear una cuenta nueva desde <strong>Registrarse</strong>.
        </p>

        <div class="tabla-contenedor" style="margin-top: 1rem;">
            <table class="tabla-crud">
                <thead>
                    <tr>
                        <th>Perfil</th>
                        <th>Correo electrónico</th>
                        <th>Contraseña</th>
                        <th>Funcionalidades principales</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Administrador</strong></td>
                        <td><code>admin@gmail.com</code></td>
                        <td><code>password</code></td>
                        <td>Control global de usuarios, asignación de gestores, categorías, tiendas, catálogo general y reservas.</td>
                    </tr>
                    <tr>
                        <td><strong>Gestor de Tienda</strong></td>
                        <td><code>gestor1@gmail.com</code></td>
                        <td><code>password</code></td>
                        <td>Gestión del catálogo, precios, stock, pedidos e ingresos de su tienda o tiendas asignadas.</td>
                    </tr>
                    <tr>
                        <td><strong>Cliente (Usuario)</strong></td>
                        <td><code>usuario@gmail.com</code></td>
                        <td><code>password</code></td>
                        <td>Navegación por tiendas y categorías, carrito multi-tienda, reservas y descarga de comprobantes PDF.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- SECCIÓN 2: CLIENTE --}}
    <section id="perfil-cliente" style="margin-bottom: 2rem; padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #f9fafb;">
        <h3 style="margin-top: 0; color: #1d4ed8;">
            2. Funcionamiento para el perfil: Cliente (Usuario)
        </h3>

        <ol style="line-height: 1.7; color: #374151; padding-left: 1.25rem;">
            <li>
                <strong>Explorar tiendas y categorías:</strong> Desde el panel principal puedes entrar en <em>Tiendas</em>, <em>Categorías</em> o <em>Productos</em> (con filtro por categoría). Solo se muestran los artículos que disponen de stock activo en ese momento.
            </li>
            <li>
                <strong>Añadir productos al carrito multi-tienda:</strong> Dentro de cada tienda puedes elegir la cantidad deseada (respetando el stock disponible) y pulsar <em>Añadir al carrito</em>. El carrito permite combinar artículos de varias tiendas distintas en un mismo pedido y modificar cantidades o eliminar líneas.
            </li>
            <li>
                <strong>Confirmar reserva y descargar comprobante en PDF:</strong> Al confirmar la compra, el sistema verifica en tiempo real el stock bajo transacción, descuenta las unidades y envía un correo de confirmación con el resumen en PDF adjunto. Además, en <strong>Mis Reservas</strong> puedes consultar todo tu historial y pulsar <strong>Descargar PDF</strong> en cualquier pedido.
            </li>
            <li>
                <strong>Gestión de perfil:</strong> Desde el botón <em>Perfil</em> en la barra superior puedes modificar tu nombre, correo electrónico, contraseña o dar de baja tu cuenta.
            </li>
        </ol>
    </section>

    {{-- SECCIÓN 3: GESTOR DE TIENDA --}}
    <section id="perfil-gestor" style="margin-bottom: 2rem; padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #f9fafb;">
        <h3 style="margin-top: 0; color: #047857;">
            3. Funcionamiento para el perfil: Gestor de Tienda
        </h3>

        <ol style="line-height: 1.7; color: #374151; padding-left: 1.25rem;">
            <li>
                <strong>Panel de control e ingresos de su tienda:</strong> Desde su panel principal y en la sección <em>Ingresos</em>, el gestor consulta el resumen de ventas de sus comercios, pedidos recibidos y total facturado.
            </li>
            <li>
                <strong>Incorporar productos y actualizar precios/stock:</strong> En <em>Productos</em> visualiza los artículos activos en sus tiendas junto con los productos generales de su misma categoría disponibles para añadir. Al editar un producto puede activar sus tiendas y definir precio y unidades en stock (si el stock pasa a 0, deja de mostrarse al público para esa tienda).
            </li>
            <li>
                <strong>Recepción de avisos y consulta de pedidos:</strong> Cada vez que un cliente reserva artículos de su comercio, el gestor recibe un correo con su hoja de pedido en PDF. En <em>Reservas</em> visualiza únicamente las líneas de pedido de sus propias tiendas y puede descargar su justificante PDF.
            </li>
        </ol>
    </section>

    {{-- SECCIÓN 4: ADMINISTRADOR --}}
    <section id="perfil-admin" style="margin-bottom: 2rem; padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #f9fafb;">
        <h3 style="margin-top: 0; color: #7c3aed;">
            4. Funcionamiento para el perfil: Administrador
        </h3>

        <ol style="line-height: 1.7; color: #374151; padding-left: 1.25rem;">
            <li>
                <strong>Gestión de Categorías y Tiendas:</strong> Permite crear, editar o eliminar categorías comerciales y dar de alta nuevos comercios con su correo de contacto, categoría, dirección e imagen.
            </li>
            <li>
                <strong>Catálogo general de Productos:</strong> El administrador crea nuevos productos base en el catálogo general (<em>Productos -> + Nuevo producto</em>) con su denominación, categoría e imagen para que los gestores puedan incorporarlos a sus tiendas.
            </li>
            <li>
                <strong>Gestión de Usuarios y asignación de Gestores:</strong> Permite administrar todas las cuentas y roles. Al asignar un nuevo gestor a una tienda que ya tenía responsable, el sistema degrada automáticamente al gestor anterior al rol <em>usuario</em>.
            </li>
            <li>
                <strong>Supervisión global:</strong> Acceso completo a todas las reservas del barrio e ingresos desglosados por establecimiento.
            </li>
        </ol>
    </section>

    {{-- DOCUMENTACIÓN TÉCNICA --}}
    <section style="padding: 1.25rem; border-left: 4px solid #2563eb; background: #eff6ff; border-radius: 8px;">
        <h4 style="margin-top: 0; color: #1e40af;">
            Documentación técnica del código
        </h4>
        <p style="margin-bottom: 0;">
            La documentación técnica de arquitectura, controladores, modelos y seeders generada con <strong>phpDocumentor</strong> está disponible en <code>/docs/api/index.html</code>.
        </p>
    </section>

@endsection
