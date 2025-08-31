# Sistema de Inventario (PHP + MySQL + Bootstrap 5)

## Contenido del ZIP
- `config.php`, `index.php`, `login.php`, `registro.php`, `dashboard.php`, `inventario.php`, `usuarios.php`, `importar_csv.php`, `logout.php`
- `includes/helpers.php` (roles, permisos y auditoría)
- `assets/` (CSS, JS, imágenes y plantilla CSV)
- `uploads/` (carpeta para fotos)
- `sql/inventario.sql` (instalación completa desde cero)
- `sql/patch_marbete.sql` (parche para añadir campo marbete si ya tenías BD previa)

## Instalación desde cero
1. Crea una carpeta en tu servidor local (XAMPP: `htdocs/sistema_inventario`).
2. Copia todo el contenido del ZIP dentro de esa carpeta.
3. En HeidiSQL (o phpMyAdmin), ejecuta `sql/inventario.sql` para crear la base de datos.
4. Edita `config.php` si tu usuario/contraseña MySQL son diferentes.
5. Abre `http://localhost/sistema_inventario/`.

## Actualización de una instalación previa
1. Reemplaza tus archivos por los del ZIP.
2. Ejecuta `sql/patch_marbete.sql` para agregar el campo `marbete` (si no existía).

## Roles
- `1` usuario: ve solo sus equipos; reporta daño; solicita baja.
- `2` admin: acceso total; edita/elimina; gestiona usuarios; aprueba/rechaza bajas.
- `3` admin_inventario: ve su provincia; edita/elimina; aprueba/rechaza bajas de su provincia.
- `4` supervisor_inventario: ve todo; **no** puede entrar a módulo `Usuarios`; edita/elimina; aprueba/rechaza bajas.

## Importación CSV
- Ir a **Inventario** > botón **Importar CSV**.
- Plantilla en `assets/plantillas/plantilla_import.csv`.
- Columnas: `descripcion,marbete,serie,categoria,estado,provincia,foto`.

## Exportación
- DataTables Buttons: Excel, CSV, PDF, Imprimir.

## Soporte
Si ves algún error, verifica:
- Permisos de carpeta `uploads/` (debe permitir escritura).
- `upload_max_filesize` y `post_max_size` en `php.ini` (por ejemplo, 16M).
- Asigna el rol correcto a tu usuario para ver botones de editar/eliminar.
