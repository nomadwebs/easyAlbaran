# Easy Albarán (PHP + HTML + Tailwind)

Aplicación sencilla para gestionar albaranes de una empresa frutícola.

## Funcionalidades

- Login con credenciales hardcodeadas en `api/authenticate.php` (usando `config.php`).
- Formulario para crear albarán con cabecera y líneas de detalle.
- Guardado en MySQL (`albaran_headers` y `albaran_lines`).
- Listado de albaranes creados.
- Consulta de detalle por ID.
- Previsualización del albarán en HTML preparado para impresión/PDF.
- Envío de albarán por email mediante SMTP autenticado.

## Estructura

- `public/index.html`: interfaz principal (login + formulario + listado).
- `public/app.js`: lógica frontend.
- `api/authenticate.php`: login.
- `api/postAlbaran.php`: persistencia de albarán.
- `api/getAlbarans.php`: listado.
- `api/getAlbaranDetail.php`: detalle.
- `api/sendAlbarna.php`: envío por SMTP.
- `api/previewAlbaran.php`: vista para previsualización/imprimir en PDF.
- `config.php`: configuración centralizada de DB, empresa, auth y SMTP.
- `sql/schema.sql`: script de creación de base de datos y tablas.

## Puesta en marcha

1. Crear base de datos:

```bash
mysql -u root -p < sql/schema.sql
```

2. Revisar `config.php` (credenciales DB y SMTP).

3. Levantar servidor local:

```bash
php -S localhost:8000 -t public
```

4. Abrir `http://localhost:8000`.

## Nota sobre PDF

La previsualización se genera desde datos persistidos en MySQL (`api/previewAlbaran.php`).
Desde el navegador puedes usar "Imprimir > Guardar como PDF" sin regenerar el contenido en cada guardado.
