# ClickBarrio - Las Tiendas del Barrio

Aplicación web desarrollada con **Laravel 12** para gestionar comercios locales del barrio, consultar su catálogo por tiendas o categorías, realizar compras en un carrito multi-tienda, descontar stock bajo transacciones seguras y descargar comprobantes de reserva en formato PDF.

---

## 1. Versión desplegada en producción

La aplicación está desplegada y operativa para su revisión directa sin necesidad de instalación local:

- **URL de acceso:** [https://clickbarrio-production.up.railway.app/](https://clickbarrio-production.up.railway.app/)
- *(Puedes iniciar sesión directamente usando cualquiera de las cuentas indicadas en la sección [Usuarios de prueba](#7-usuarios-de-prueba)).*

---

## 2. Funcionalidades principales y ayuda en línea

- **Control de acceso por roles:**
  - **Administrador:** Gestiona usuarios, roles, categorías, tiendas, catálogo maestro de productos y supervisa todas las reservas e ingresos globales.
  - **Gestor:** Administra sus tiendas asignadas, incorpora productos a su catálogo, ajusta precios y stock, consulta ingresos y visualiza exclusivamente las líneas de reserva correspondientes a sus establecimientos.
  - **Cliente (Usuario):** Filtra el catálogo por categorías o tiendas, añade artículos de distintos comercios a un mismo carrito, confirma su reserva con descuento automático de stock y descarga el justificante en PDF desde *Mis compras / Reservas*.
- **Ayuda en línea integrada en la aplicación:** Accesible desde toda la plataforma en la ruta **`/ayuda`** (y desde el botón **Ayuda** de la portada, el panel de control y la cabecera), con guía paso a paso diferenciada para **Cliente**, **Gestor** y **Administrador**.
- **Documentación técnica del código (PHPDoc):** Generada con phpDocumentor en **`docs/api/index.html`**.

---

## 3. Requisitos previos (Windows y Linux)

- **PHP 8.2 o superior** (con extensiones `pdo_mysql`, `sqlite3`, `pdo_sqlite`, `mbstring`, `openssl`, `gd` y `fileinfo`).
- **Servidor web y motor MySQL / MariaDB:** XAMPP, Laragon o LAMP.
- **Composer** (gestor de dependencias PHP).
- **Node.js y NPM** *(opcional: los recursos compilados ya se incluyen en `public/build/`)*.

---

## 4. Creación y preparación de la Base de Datos (Windows y Linux)

Antes de arrancar la aplicación en local es necesario crear la base de datos **`click`** en MySQL/MariaDB. Puedes hacerlo mediante consola MySQL o desde **phpMyAdmin** (`http://localhost/phpmyadmin`):

### Paso A: Crear la base de datos y el usuario restringido

Ejecuta las siguientes sentencias SQL en la pestaña **SQL** de phpMyAdmin o desde el cliente `mysql -u root`:

```sql
CREATE DATABASE IF NOT EXISTS click
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'click_user'@'127.0.0.1' IDENTIFIED BY 'ClickBarrio2026*';
CREATE USER IF NOT EXISTS 'click_user'@'localhost' IDENTIFIED BY 'ClickBarrio2026*';

GRANT SELECT, INSERT, UPDATE, DELETE ON `click`.* TO 'click_user'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE ON `click`.* TO 'click_user'@'localhost';
FLUSH PRIVILEGES;
```

### Paso B: Poblar tablas y datos de demostración

Elige una de estas dos opciones:

- **Opción 1 — Mediante scripts SQL incluidos:**
  1. Selecciona la base de datos `click` en phpMyAdmin.
  2. Importa **`01_creacion.sql`** (estructura de tablas) y a continuación **`02_llenado.sql`** (datos iniciales).
- **Opción 2 — Mediante migraciones y seeders de Laravel (recomendado):**
  1. Configura temporalmente `DB_USERNAME=root` y `DB_PASSWORD=` en el archivo `.env`.
  2. Ejecuta:
     ```bash
     php artisan migrate:fresh --seed
     ```
     *(Este comando crea todas las tablas, carga los usuarios/tiendas de demostración y genera automáticamente las 25 imágenes de los productos en `storage/app/public/productos/` y `public/storage/productos/`).*
  3. Vuelve a dejar `DB_USERNAME=click_user` y `DB_PASSWORD=ClickBarrio2026*` en `.env` para que la aplicación opere con privilegios restringidos.

---

## 5. Instalación paso a paso por sistema operativo

### 5.1. Instalación en Windows (XAMPP o Laragon)

1. Instala **XAMPP** (con PHP >= 8.2) y **Composer** para Windows.
2. Abre el panel de control de XAMPP e inicia los servicios **Apache** y **MySQL**.
3. Copia o clona la carpeta del proyecto `click` dentro de `C:\xampp\htdocs\Proyecto\click`.
4. Crea la base de datos `click` siguiendo los pasos de la [Sección 4](#4-creación-y-preparación-de-la-base-de-datos-windows-y-linux).
5. Abre **PowerShell** o **CMD** dentro de la carpeta del proyecto (`cd C:\xampp\htdocs\Proyecto\click`) y ejecuta:
   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```
6. Abre en tu navegador: **`http://127.0.0.1:8000`** (o vía Apache en `http://localhost/Proyecto/click/public`).

### 5.2. Instalación en Linux (Ubuntu 22.04 + XAMPP / LAMP)

1. Instala **XAMPP para Linux** (`/opt/lampp`) y **Composer**.
2. Arranca los servicios de XAMPP desde la terminal:
   ```bash
   sudo /opt/lampp/lampp start
   ```
3. Sitúate en la carpeta del proyecto (`/opt/lampp/htdocs/Proyecto/click`). Puedes utilizar el script automatizado **`./desplegar.sh`** (o el lanzador **`Instalador.desktop`**) o ejecutar los comandos manualmente:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   chmod -R 775 storage bootstrap/cache
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```
4. Abre en tu navegador: **`http://127.0.0.1:8000`**.

---

## 6. Configuración de correo electrónico (Log / Mailtrap)

Por defecto, `.env.example` utiliza `MAIL_MAILER=log` para registrar los correos de confirmación y sus PDF adjuntos en `storage/logs/laravel.log` sin requerir conexión externa. Para probar el envío real mediante **Mailtrap**, edita estas variables en `.env` y ejecuta `php artisan config:clear`:

```ini
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=tu_usuario_mailtrap
MAIL_PASSWORD=tu_password_mailtrap
```

---

## 7. Usuarios de prueba

Tras ejecutar los seeders o importar los datos iniciales, dispones de las siguientes cuentas (todas con contraseña **`password`**):

| Perfil | Correo electrónico | Contraseña | Permisos principales |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin@gmail.com` | `password` | Gestión global de usuarios, categorías, tiendas, productos, reservas e ingresos. |
| **Gestor de Tienda** | `gestor1@gmail.com` .. `gestor20@gmail.com` | `password` | Gestión de sus tiendas, precios, stock, ingresos y sus líneas de reserva. |
| **Cliente (Usuario)** | `usuario@gmail.com` (`user1@gmail.com` .. `user5@gmail.com`) | `password` | Exploración del catálogo, carrito multi-tienda, reservas y descarga de PDF. |

---

## 8. Ejecución de pruebas automatizadas (PHPUnit)

La suite incluye **46 pruebas automatizadas** (10 pruebas unitarias sobre los modelos propios de la aplicación en `tests/Unit/` y 36 pruebas de integración en `tests/Feature/`, incluyendo el flujo completo carrito multi-tienda -> reserva -> descuento de stock -> aislamiento de gestor -> PDF).

Los tests utilizan **SQLite en memoria** (`phpunit.xml`), por lo que no alteran la base de datos MySQL de trabajo:

```bash
php artisan test
```

---

## 9. Documentación técnica (PHPDoc)

La documentación técnica de clases, controladores, modelos y seeders se encuentra generada en **`docs/api/index.html`**. Para regenerarla tras modificar código:

```bash
php phpDocumentor.phar run -d . -t docs/api --ignore "vendor/"
```
