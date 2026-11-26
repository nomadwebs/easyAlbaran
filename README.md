# Easy Albarán (PHP + HTML + Tailwind)

Aplicación sencilla para gestionar albaranes de una empresa frutícola.

## Funcionalidades

- Login (usuario y contraseña en `config.php`). La sesión se mantiene al recargar.
- Numeración `0001-26` por año, con primer número configurable por año en `config.php` (`albaran.first_numbers`).
- Crear, editar, copiar y anular albaranes (los anulados se pueden reactivar; nunca se borran).
- Vista previa del albarán antes de guardarlo.
- Maestro de clientes: al escribir el nombre en el albarán se rellenan sus datos.
- Maestro de productos con tarifa €/kg y descripción (nota interna): al elegir el producto se rellena la tarifa.
- Impresión desde el navegador, descarga en PDF y envío por email con el PDF adjunto.

## Estructura

- `public/index.html` + `public/app.js`: interfaz.
- `public/api/`: un archivo PHP por acción (albaranes, clientes, productos, PDF, email, sesión).
- `public/lib/`: utilidades comunes, plantilla del albarán, envío SMTP.
- `vendor/dompdf/`: librería para generar el PDF (incluida, no necesita Composer).
- `config.php`: configuración (BD local/producción, empresa, login, SMTP). No se sube a git; plantilla en `config_example.php`.
- `sql/schema.sql`: esquema completo para una instalación nueva.
- `sql/migrations/`: cambios para bases de datos ya existentes.

## Puesta en marcha

1. Base de datos nueva: `mysql -u root -p < sql/schema.sql`.
   Base de datos existente: ejecutar los scripts de `sql/migrations/` (en orden) desde phpMyAdmin.
2. Copiar `config_example.php` a `config.php` y revisarlo.
3. Abrir `http://localhost/easyAlbaran/public/` (XAMPP) o lanzar `php -S localhost:8000 -t public`.

## Email

Rellenar `smtp.password` en `config.php` con la contraseña de la cuenta de correo. Con `smtp.reply_to` las respuestas de los clientes llegan a otra dirección.
Al enviar se abre una ventana con el destinatario (el email del cliente por defecto) y un texto adicional opcional. Con la contraseña vacía,
el botón de email aparece desactivado. Los datos del servidor se ven en cPanel > Cuentas de correo > Conectar dispositivos.
