# Task 018: Endurecimiento de seguridad

## Estado
done

## Descripción
Implementar en el plugin las medidas de endurecimiento que no dependen del hosting:
bloquear la enumeración de usuarios por la API REST y desactivar XML-RPC. Las medidas
que dependen del servidor (WPS Hide Login, constantes de `wp-config.php`, HTTPS,
permisos de archivos) se aplican en task-019, porque solo existen en producción.

## Dependencias
- Ninguna pendiente. (Dependía de task-013 por el endpoint `dlr/v1/catalogo`, que la task-021 eliminó.)

## Contexto relevante
- Tech Spec, sección 6.4 "Endpoints que se desactivan"
- Tech Spec, sección 7.4 "Consideraciones de seguridad"
- Tech Spec, sección 7.3 (tabla de rutas y su acceso esperado)
- Tech Spec, sección 3.2 (`class-seguridad.php`)
- Tech Spec, sección 10.4 y 10.5 (errores y logging)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-seguridad.php` con la clase
   `DLR_Seguridad`.

2. **Bloquear `/wp-json/wp/v2/users` para usuarios no autenticados** (Tech Spec 6.4):
   - Usar el filtro `rest_authentication_errors` o
     `rest_endpoints`/`rest_pre_dispatch` para devolver un error de autorización
     cuando la petición apunte a la ruta de usuarios y `is_user_logged_in()` sea falso.
   - **No bloquear toda la API REST:** WordPress y Kadence la usan (editor de bloques
     de la página "Inicio", panel). Verificar que `/wp-json/` sigue respondiendo.
   - Devolver `WP_Error` con `status` 401.

3. **Desactivar XML-RPC** (Tech Spec 6.4):
   ```php
   add_filter( 'xmlrpc_enabled', '__return_false' );
   ```
   - Quitar además el encabezado `X-Pingback` con el filtro `wp_headers`.

4. **Quitar el generador de versión de WordPress** de `wp_head` y de los feeds
   (`remove_action( 'wp_head', 'wp_generator' )` y el filtro `the_generator`), para no
   anunciar la versión exacta instalada.

5. **Revisar y dejar registrado el escapado de salida.** Recorrer las plantillas y
   shortcodes creados en tasks 012 a 017 y confirmar que **toda** salida pasa por
   `esc_html()`, `esc_attr()`, `esc_url()` o `wp_kses_post()` (Tech Spec 7.4, "Sin
   excepciones"). PHPCS con WPCS detecta la mayoría de los casos; corregir todo lo que
   marque.

6. **Revisar que no haya SQL concatenado.** La única consulta directa del proyecto es
   `anios_disponibles()` (task-010) y debe usar `$wpdb->prepare()`. Todo lo demás es
   `WP_Query` (Tech Spec 7.4).

7. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

8. Verificar:
   - Sin sesión, la API de usuarios responde 401:
     ```
     curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/wp-json/wp/v2/users
     ```
   - El resto de la API REST sigue respondiendo 200:
     ```
     curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/wp-json/
     ```
   - XML-RPC responde deshabilitado:
     ```
     curl -s http://localhost:8080/xmlrpc.php
     ```
   - El código fuente de la portada ya no contiene `<meta name="generator"`.
   - Probar parámetros maliciosos en el filtro del catálogo y confirmar que se ignoran
     sin error ni fuga de información:
     ```
     curl -s -o /dev/null -w '%{http_code}\n' "http://localhost:8080/?marca=%27%20OR%201=1--&anio=abc&pagina=-5"
     curl -s "http://localhost:8080/?marca=<script>alert(1)</script>" | grep -c '<script>alert'
     ```
     El segundo comando debe devolver `0`.
   - Con sesión de administrador, el panel sigue funcionando con normalidad.
   - `wp-content/debug.log` sin errores nuevos.

9. Correr `docker compose run --rm composer lint` — cero errores.

10. Commit:
    ```
    git commit -m "feat: endurecer seguridad desactivando XML-RPC y enumeración de usuarios"
    ```

## Cambios aplicados durante la ejecución (01-oct-2026)
- **Usuarios REST:** `rest_pre_dispatch` sobre la ruta ya resuelta, así que también
  cubre `?rest_route=/wp/v2/users`, `/users/1`, la barra final y mayúsculas. Error
  `dlr_rest_no_autorizado` con 401. Con sesión y nonce, `users/me` y
  `users?who=authors` (editor de bloques) siguen funcionando.
- **XML-RPC:** `xmlrpc_enabled` solo apaga los métodos que piden usuario y contraseña;
  `pingback.ping` y `system.*` seguían respondiendo. Se agregó `xmlrpc_methods` →
  vacío: `pingback.ping` y `wp.*` ahora dicen "no existe". Quedan los tres `system.*`
  que agrega el servidor XML-RPC, sin nada que ejecutar.
- **Otras vías de enumeración** (fuera del Tech Spec; el desarrollador decidió cerrarlas):
  `/?author=1` redirigía a `/author/dev/` (200), oEmbed devolvía `author_name: dev` y el
  feed `<dc:creator>dev</dc:creator>`. Ahora los archivos de autor dan 404 (hook en
  `template_redirect` prioridad 1, antes de `redirect_canonical()`), oEmbed no trae
  autor y en los feeds el autor es el nombre del sitio. Tech Spec 6.4 y 7.3 actualizados.
- **Parámetro malicioso:** `/?marca=' OR 1=1--&anio=abc&pagina=-5` responde **301** y no
  200: `redirect_canonical()` del core solo reescribe `=` como `%3D` en la consulta.
  Tras la redirección responde 200, con los parámetros ignorados y sin reflejarse.
- **Auditoría de salida (paso 5):** sin hallazgos. Las excepciones `phpcs:ignore` son
  salidas ya escapadas (shortcode de WhatsApp, Open Graph escapado por tipo) o reglas no
  relacionadas con salida. Los `printf` de varias líneas escapan cada argumento.
- **SQL (paso 6):** la única consulta directa es `anios_disponibles()`, con
  `$wpdb->prepare()`.
- Verificado: 401 en las variantes de la ruta de usuarios, `/wp-json/` y
  `/wp/v2/pages` 200, sin `X-Pingback`, `rel="pingback"` ni `generator`, XSS por
  `marca`/`anio`/`pagina` sin reflejo, y el panel (escritorio, Vehículos, edición,
  Ajustes, editor de bloques de "Inicio") sin errores.

## Criterio de aceptación
- `/wp-json/wp/v2/users` responde 401 sin sesión.
- El resto de la API REST (`/wp-json/`) sigue funcionando.
- XML-RPC desactivado y versión de WordPress no anunciada.
- Ningún parámetro malicioso en el filtro produce error ni se refleja en el HTML.
- PHPCS sin errores.
