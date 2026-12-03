# Lechonería San Pernil PRS

Aplicación PHP y MySQL para que los clientes consulten el menú, creen y sigan pedidos, y para que administración gestione productos, pedidos, pagos y reseñas.

## Requisitos

- XAMPP (Apache, PHP 8 o superior y MySQL/MariaDB).
- Extensiones de PHP `pdo_mysql` y `mbstring` habilitadas.
- Navegador web.

## Instalación local con XAMPP

1. Copia la carpeta del proyecto dentro de `C:\xampp\htdocs\` (por ejemplo, `C:\xampp\htdocs\Proyecto final PHP`).
2. Abre XAMPP Control Panel e inicia **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin/` y crea una base de datos llamada `lechoneria_db` con cotejamiento `utf8mb4_unicode_ci`.
4. Selecciona la base recién creada, abre **Importar**, elige `database/schema.sql` y ejecuta la importación.
5. Si tu usuario de MySQL no es `root` sin contraseña, configura antes de iniciar PHP estas variables de entorno: `DB_HOST`, `DB_USER`, `DB_PASSWORD` y `DB_NAME`. La aplicación usa `localhost`, `root`, contraseña vacía y `lechoneria_db` como valores locales predeterminados.
6. Abre `http://localhost/Proyecto%20final%20PHP/`.

El esquema crea las tablas que necesita el proyecto y puede importarse de nuevo sin eliminar pedidos ni productos. La importación asigna el rol de administrador a `admin@sanpernil.com` si esa cuenta ya existe; no crea una cuenta ni establece una contraseña predeterminada.

## Preparar el primer administrador y el menú

1. En la página de registro, crea la cuenta que usarás como administrador.
2. En phpMyAdmin, abre la pestaña **SQL** de `lechoneria_db` y ejecuta lo siguiente, reemplazando el correo por el que registraste:

   ```sql
   UPDATE usuarios
   SET rol = 'admin'
   WHERE email = 'correo_que_registraste@ejemplo.com';
   ```

3. Inicia sesión con esa cuenta y entra al panel de administración.
4. Agrega los productos con sus precios reales y disponibilidad. Puedes seleccionar imágenes de `assets/menu/`; la aplicación acepta JPG, PNG o WEBP de hasta 3 MB.
5. Registra otra cuenta como cliente para probar la compra sin usar la cuenta administrativa.

## Recorrido de prueba para la presentación

1. Inicia sesión como cliente y abre **Explorar el menú**.
2. Selecciona productos y cantidades, completa teléfono, entrega y método de pago, y confirma el pedido.
3. Desde **Mis pedidos**, verifica el detalle y prueba la cancelación mientras el pedido siga pendiente.
4. Inicia sesión como administrador; cambia el pedido a confirmado, en preparación y entregado, y actualiza el pago.
5. Vuelve a la cuenta cliente, deja una reseña del pedido entregado y apruébala desde administración para que aparezca en la página de inicio.

## Solución rápida de problemas

- **No se pudo conectar con la base de datos:** confirma que MySQL esté iniciado, que `lechoneria_db` exista y que las credenciales coincidan con `configuraciones/conexion.php` o las variables `DB_*`.
- **El menú no muestra productos:** inicia sesión como administrador y agrega al menos un producto disponible.
- **No aparece el panel de administración:** verifica en phpMyAdmin que la cuenta tenga `rol = 'admin'`; cierra sesión y vuelve a entrar.
- **No cargan imágenes:** usa JPG, PNG o WEBP de hasta 3 MB y verifica que Apache pueda escribir en `uploads/productos/`.
- **No se puede registrar un pedido:** confirma que la cuenta sea de cliente, que haya productos disponibles y que el formulario se complete con teléfono y dirección si se elige domicilio.
