# Notas de desarrollo

## Error: vendor/ y composer.lock quedan con dueño root en el host
- **Fecha:** 2026-09-28
- **Task:** task-002-setup-docker-scaffolding
- **Descripción del error:** tras `docker compose run --rm composer install`, `vendor/` y `composer.lock` quedaron con dueño `root:root` en el host (Fedora, Docker rootful).
- **Causa raíz:** el contenedor `composer` corre como root por defecto y escribe en el bind mount `.:/app`.
- **Solución aplicada:** lo previsto en el Tech Spec 4.4: `user: "${UID}:${GID}"` en el servicio `composer`. Como `UID`/`GID` no son variables exportadas en bash, se agregaron a `.env.example`/`.env` (1000/1000). Los archivos ya creados se devolvieron con `docker compose run --rm --entrypoint chown composer -R 1000:1000 vendor composer.lock` (antes de agregar `user:`).
- **Notas adicionales:** `dist/` también se genera ya con el dueño del host.

## Error: PHPCS rechaza el prefijo "dlr" por corto y desactiva la validación de prefijos
- **Fecha:** 2026-09-28
- **Task:** task-002-setup-docker-scaffolding
- **Descripción del error:** `composer lint` → `The "dlr" prefix is too short. Short prefixes are not unique enough...` (`WordPress.NamingConventions.PrefixAllGlobals.ShortPrefixPassed`).
- **Causa raíz:** WPCS 3 exige prefijos de 4+ caracteres (`MIN_PREFIX_LENGTH = 4`) y **descarta** los cortos con `continue`: si solo se excluye ese error, la regla deja de validar los globales sin avisar (se comprobó con una función `sin_prefijo()` que no se detectaba).
- **Solución aplicada:** en `phpcs.xml.dist` los prefijos se declaran como `dlr_` y `DLR_` (4 caracteres), que coinciden con la convención del Tech Spec 10.1 (`dlr_formato_precio`, `DLR_Catalogo_Query`, `DLR_VERSION`). Se verificó que `sin_prefijo()` ahora da `NonPrefixedFunctionFound`.
- **Notas adicionales:** en WPCS 3 la propiedad `minimum_supported_wp_version` se llama `minimum_wp_version`; se usó la nueva.

## Nota: avisos de WP-CLI en setup-local.sh
- **Fecha:** 2026-09-28
- **Task:** task-002-setup-docker-scaffolding
- **Descripción del error:** `Warning: Failed to create directory '/.wp-cli/cache/'` y `Warning: Regenerating a .htaccess file requires special configuration.`
- **Causa raíz:** el usuario 33 (www-data) del contenedor `wpcli` no tiene HOME escribible; y WP-CLI no puede detectar `mod_rewrite` desde la CLI.
- **Solución aplicada:** el script exporta `WP_CLI_CACHE_DIR=/tmp/wp-cli-cache` y `WP_CLI_CONFIG_PATH=/scripts/wp-cli.yml` (con `apache_modules: [mod_rewrite]`). Los enlaces permanentes ya funcionaban: la imagen `wordpress` trae un `.htaccess` válido.
- **Notas adicionales:** SELinux (Enforcing) **no** bloqueó los bind mounts; no fue necesario el sufijo `:z`. El único aviso en `debug.log` (`Undefined array key "HTTP_HOST"` en `wp-includes/functions.php`) lo genera el core durante `wp core install` desde la CLI; no es del código del proyecto.

## Error: PHPCS exige el prefijo del plugin en los nombres de archivo de clase
- **Fecha:** 2026-09-29
- **Task:** task-003-cpt-vehiculo-taxonomia-marca
- **Descripción del error:** `Class file names should be based on the class name with "class-" prepended. Expected class-dlr-cpt-vehiculo.php, but found class-cpt-vehiculo.php.` (`WordPress.Files.FileName.InvalidClassFileName`)
- **Causa raíz:** WPCS deriva el nombre de archivo del nombre completo de la clase (`DLR_CPT_Vehiculo` → `class-dlr-cpt-vehiculo.php`), pero el Tech Spec 3.2/10.1 fija `class-` + kebab-case **sin** prefijo (`class-catalogo-query.php` para `DLR_Catalogo_Query`).
- **Solución aplicada:** se excluyó solo `WordPress.Files.FileName.InvalidClassFileName` en `phpcs.xml.dist`. Manda el Tech Spec. Las demás reglas de nombres de archivo (minúsculas, guiones) siguen activas.
- **Notas adicionales:** en el hook de activación, `init` ya corrió sin el plugin; por eso `dlr_activar()` llama `DLR_Taxonomia_Marca::registrar()` y `DLR_CPT_Vehiculo::registrar()` antes de `flush_rewrite_rules()`. Sin eso, las reglas de `/autos/` no se guardan al activar.

## Error: el gestor puede subir fotos pero no editarlas ni borrarlas
- **Fecha:** 2026-09-29
- **Task:** task-004-rol-gestor-capacidades
- **Descripción del error:** con las 13 capacidades del Tech Spec 7.2, `user_can( gestor, 'edit_post', <adjunto propio> )` y `'delete_post'` devolvían `false`: el gestor no podía corregir el texto alternativo ni borrar una foto equivocada.
- **Causa raíz:** los adjuntos usan las capacidades de las entradas (`edit_posts`, `delete_posts`), que el rol no tiene. Darle `edit_posts` abriría Entradas, Comentarios y Herramientas (accesibles por URL aunque se oculten los menús).
- **Solución aplicada:** filtro `map_meta_cap` en `DLR_Rol_Gestor::permitir_fotos_de_vehiculos()`: para `edit_post`/`delete_post` sobre un adjunto, si el usuario tiene `edit_vehiculos` y el adjunto lo subió él o pertenece a un vehículo, se exige solo `upload_files`. Verificado por HTTP: el gestor edita y borra su foto (200 / 302 `deleted=1`) y recibe "no tienes permisos" en el logo del admin. Tech Spec 7.2 actualizado.
- **Notas adicionales:** el Escritorio y Perfil requieren solo `read`. Escritorio se oculta y `/wp-admin/` redirige al listado de vehículos (`load-index.php`); Perfil se deja visible para que el personal cambie su contraseña. Las capacidades propias se declararon en `phpcs.xml.dist` (`custom_capabilities`) para que `WordPress.WP.Capabilities` no las marque como desconocidas. Un `wp_die()` de "no tienes permisos" de WordPress responde HTTP 500 por defecto: es comportamiento del core, no un error PHP.

## Error: la siembra de setup-local.sh corrió antes de tiempo y sin fotos
- **Fecha:** 2026-09-29
- **Task:** (entre task-004 y task-005, al renombrar el sitio a "Dealer Demo")
- **Descripción del error:** al volver a correr `setup-local.sh`, el paso 10 creó 3 vehículos publicados sin título ni fotos (`/autos/18/`) y mostró `Error: Too many positional arguments: /tmp/dlr-marcador-18-1.jpg bmw X5 2022`.
- **Causa raíz:** (1) el paso 10 solo comprueba que exista el post type `vehiculo`, y existe desde task-003, no desde task-005. (2) `wp eval` no acepta argumentos posicionales; el PHP que genera la imagen nunca corrió.
- **Solución aplicada:** se borraron los 3 vehículos (las marcas se conservaron). `imagen_marcador()` ahora usa `wp eval-file -` con el PHP por STDIN, que sí recibe `$args`; probado aislado (JPEG 1600×1067 importado y borrado).
- **Notas adicionales:** no correr `setup-local.sh` antes de terminar task-005. Los vehículos sembrados en task-005 quedarán sin título hasta task-006; la task-006 tiene una nota para volver a sembrarlos.

## Error: la pantalla del vehículo mostraba cajas de Kadence y "Campos personalizados"
- **Fecha:** 2026-09-29
- **Task:** task-005-campos-meta-box
- **Descripción del error:** además de "Datos del vehículo", la pantalla de captura mostraba "Post Settings" (en inglés) y "Campos personalizados", donde `dlr_precio`, `dlr_anio`, etc. se podían editar en crudo.
- **Causa raíz:** Kadence agrega su caja `_kad_classic_meta_control` a todos los post types públicos y activa `custom-fields` en ellos (`post_type_supports( 'vehiculo', 'custom-fields' )` = true), lo que hace aparecer `postcustom`.
- **Solución aplicada:** `DLR_Campos_Vehiculo::quitar_cajas_ajenas()` en `add_meta_boxes_vehiculo` hace `remove_meta_box()` de ambas, solo en vehículos. Quedan Publicar, Foto principal y Datos del vehículo (Tech Spec 5.1: una sola pantalla).
- **Notas adicionales:**
  - El `desc` de Galería dice "caja 'Foto principal'" en lugar de "'Imagen destacada'" (texto de la task), porque en task-003 la caja se etiquetó "Foto principal".
  - `setup-local.sh` ahora importa las fotos de prueba con `--post_id` del vehículo; sin eso quedaban sueltas y el gestor no podía editarlas (regla de task-004).
  - Las pruebas de guardado se hicieron enviando el formulario real por HTTP (con nonces). Los avisos `Undefined array key "aa"/"mm"/...` en `wp-admin/includes/post.php` que aparecieron fueron del script de prueba (no enviaba los campos visibles de fecha de publicación); se borraron del log.

## Nota: el hook de título/slug exige usuario, y WP-CLI corre sin usuario
- **Fecha:** 2026-09-29
- **Task:** task-006-titulo-slug-automaticos
- **Descripción del error:** los vehículos publicados desde WP-CLI (siembra de `setup-local.sh`) no recibían título ni slug. `wp post update <ID>` sin campos responde `Error: Need some fields to update.`
- **Causa raíz:** la task pide salir si el usuario no puede editar el post (`current_user_can( 'edit_post' )`), y WP-CLI corre sin usuario por defecto.
- **Solución aplicada:** se conserva el chequeo de permisos. `setup-local.sh` publica con `--user="$WP_ADMIN_USER"`. Para regenerar vehículos existentes: `wp post update <ID> --post_status=publish --user=dev`.
- **Notas adicionales:** se confirmó en el código de Meta Box 5.15.1 que guarda en `save_post_vehiculo` con prioridad 10 y marca `saved = true`, así que la prioridad 20 lee los valores nuevos y el `wp_update_post()` anidado no vuelve a guardar los campos. La nota original de la task-006 indicaba borrar todos los vehículos y volver a sembrar; se cambió por volver a guardarlos, para no borrar vehículos capturados a mano.

## Error: el mensaje de WhatsApp de la ficha perdía el salto de línea
- **Fecha:** 2026-09-30
- **Task:** task-014-ficha-vehiculo
- **Descripción del error:** el botón de la ficha abría WhatsApp con `...que vi en su sitio.http://...`, con la URL pegada al texto en lugar de en su propia línea (Tech Spec 6.3).
- **Causa raíz:** `dlr_whatsapp_url()` genera bien el `%0A`, pero `esc_url()` elimina a propósito `%0a`/`%0d` de cualquier URL (protección contra inyección de cabeceras).
- **Solución aplicada:** `cta-whatsapp.php` imprime el `href` con `esc_attr()`, con un comentario que lo justifica. Es seguro porque la URL la arma completa `dlr_whatsapp_url()`: esquema fijo `https://wa.me/`, número validado de 12 dígitos y texto con `rawurlencode()`.
- **Notas adicionales:** los botones genéricos de task-016 usan `mensaje_generico`, que no lleva saltos de línea (`sanitize_text_field`), así que ahí `esc_url()` funciona igual. Si algún día un mensaje lleva `\n`, usar `esc_attr()` como en la ficha.

## Error: el endpoint del catálogo devolvía `total: 0` en un bloque vacío
- **Fecha:** 2026-10-01
- **Task:** task-013-endpoint-rest-ver-mas
- **Descripción del error:** `GET /wp-json/dlr/v1/catalogo?pagina=4` (con 27 vehículos) respondía `{"html":"","total":0,...}`; con filtros pasaba lo mismo en cualquier bloque más allá del último.
- **Causa raíz:** `WP_Query::set_found_posts()` no ejecuta el conteo cuando la página pedida no trae resultados, así que `found_posts` queda en 0 aunque haya vehículos.
- **Solución aplicada:** si el bloque viene vacío, `DLR_REST_Catalogo::contar()` repite la consulta de `DLR_Catalogo_Query::args()` en la página 1 con `posts_per_page => 1` y `fields => 'ids'` para obtener el total real. `hay_mas` no cambia (sigue en `false`).
- **Notas adicionales:** solo ocurre en peticiones fuera de rango; `catalogo.js` no las hace porque oculta el botón cuando `hay_mas` es `false`.

## Error: un método distinto de GET en el endpoint responde 404, no 405
- **Fecha:** 2026-10-01
- **Task:** task-013-endpoint-rest-ver-mas
- **Descripción del error:** `curl -X POST .../wp-json/dlr/v1/catalogo?pagina=2` → `404 rest_no_route` ("No se ha encontrado ninguna ruta que coincida con la URL y el método de la solicitud."). La task y el Tech Spec 6.2 esperaban 405.
- **Causa raíz:** WordPress 6.8 no distingue "ruta existe con otro método": si ningún handler coincide con ruta + método, responde `rest_no_route` con 404.
- **Solución aplicada:** ninguna en código (el spec dice que este caso lo maneja WordPress). Se corrigió la tabla de códigos del Tech Spec 6.2.
- **Notas adicionales:** en el mismo endpoint, `anio=` vacío da 400: el saneamiento por defecto (`rest_parse_request_arg`) vuelve a validar el tipo `integer`. `catalogo.js` nunca envía parámetros vacíos.

## Error: la paginación no cambiaba de página; solo desplazaba hasta la cuadrícula
- **Fecha:** 2026-10-01
- **Task:** task-021-paginacion-numerada
- **Descripción del error:** en el navegador, al pulsar "2", "3" o "Siguiente" la portada no cargaba la página pedida: solo hacía un desplazamiento suave hasta el inventario, la página actual seguía marcada como 1 y "Siguiente" no avanzaba. Con `curl` todo funcionaba (`/?pagina=2` devolvía la página 2).
- **Causa raíz:** `initAnchorScrollTo()` de Kadence (`assets/js/navigation.min.js`) intercepta todo `a[href*="#"]:not(.scroll-ignore)` cuya `pathname` coincide con la actual, **sin comparar la consulta**. Los enlaces `/?pagina=n#inventario` tienen la misma ruta (`/`), así que Kadence hacía `preventDefault()` y desplazaba hasta `#inventario` en la página actual.
- **Solución aplicada:** `paginacion.php` agrega la clase `scroll-ignore` (el mecanismo de exclusión de Kadence; su propio "saltar al contenido" la usa) a los `<a>` que genera `paginate_links()`. Se conserva `#inventario`: al cargar la página nueva, Kadence desplaza hasta la cuadrícula compensando el encabezado.
- **Notas adicionales:** cualquier enlace futuro a la portada con `?parametros#ancla` necesita `scroll-ignore`. `curl` no ejecuta JavaScript: los cambios de navegación hay que probarlos en el navegador.
