# Aldana Delivery — Sistema de Pedidos Online

Aplicación web desarrollada en PHP, HTML, CSS / Bootstrap y SQL (MySQL) para la toma de pedidos desde la vista del cliente y su gestión desde el panel de administración.

## Estructura del proyecto

- `index.php`: punto de entrada en la raíz del sitio.
- `vista_cliente.php`: interfaz pública donde los clientes arman su pedido y completan sus datos de entrega.
- `obtener_pedidos_nuevos.php`: endpoint en PHP que consulta los pedidos recientes y responde en formato JSON.
- `admin/vista_admin.php`: panel de administración para gestionar pedidos, menú e informes.
- `clases/Conexion.php`: conexión a la base de datos.
- `clases/Conexion.example.php`: plantilla de ejemplo con los parámetros de conexión.
- `assets/img/`: imágenes del sitio, productos y logotipo.

## Configuración local (Laragon) y despliegue (InfinityFree)

1. Copiá `clases/Conexion.example.php` como `clases/Conexion.php`.
2. Completá los datos de conexión según el entorno:
   - Local (Laragon): host, nombre de base de datos y credenciales de tu MySQL local.
   - Producción (InfinityFree): host SQL, nombre de base de datos, usuario y contraseña del panel de InfinityFree.
3. Importá el script `.sql` de la base de datos en phpMyAdmin / MySQL (sin subir el archivo `.sql` sensible si contiene datos reales).

## Buenas prácticas con Git

- Mantené `clases/Conexion.php` (y cualquier archivo con credenciales o respaldos `.sql`) dentro de `.gitignore`.
- Trabajá los cambios nuevos en ramas separadas (por ejemplo, `fix/logo-cache` o `feat/pedidos`) y fusioná a la rama principal cuando estén probados.
