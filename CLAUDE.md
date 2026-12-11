# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Sitio WordPress de catálogo para una agencia de autos semi nuevos de lujo (México, solo español, MXN). Sin venta ni pagos: el contacto es por WhatsApp. Se desarrolló para un cliente, no llegó a producción y hoy es un proyecto de portafolio con el nombre genérico **Dealer Demo**: no agregar datos reales de ningún cliente (nombre, logo, contacto).

El proyecto está definido por tres documentos en `tasks/`, que son la fuente de verdad:

- `prd-sitio-web-dealership-autos-lujo.md` — requerimientos y alcance (incluye la lista de "No objetivos").
- `tech-spec-sitio-web-dealership-autos-lujo.md` — decisiones técnicas obligatorias. Si el PRD y el Tech Spec difieren, manda el Tech Spec (ej.: un vehículo retirado pasa a **Borrador**, no a "Pendiente").
- `prompt-tasks.md` — flujo de trabajo con tasks.

El trabajo se ejecuta como tasks numeradas en `tasks/task-NNN-*.md`; `tasks/README.md` es el índice con estados y dependencias.

**Para retomar:** leer `docs/bitacora.md` (estado al cierre, pendientes, decisiones que difieren del spec, datos del ambiente local y cómo probar sin navegador). La configuración de Kadence (paleta, encabezado, pie) está en `docs/configuracion-kadence.md`.

## Flujo de trabajo con tasks (de `prompt-tasks.md`)

- **Antes de ejecutar cualquier task, preguntar al usuario el estado actual del proyecto** (qué tasks están completadas, en progreso o pendientes y si hubo cambios desde la última sesión).
- Seguir las instrucciones de la task al pie de la letra; no tomar decisiones técnicas que el Tech Spec ya fijó. Las marcadas "(Sugerencia por defecto)" en el spec también son obligatorias hasta que se cambien.
- Si ocurre un error: pausar, analizarlo con el usuario, resolverlo y registrarlo en `DEVNOTES.md` (raíz) con el formato de `prompt-tasks.md`.
- Cierre de una task: revisar, probar manualmente, `lint` sin errores, commit, marcar `done` **en el archivo de la task y en `tasks/README.md`**, y proponer la siguiente task según dependencias.
- No hay pruebas automatizadas (Tech Spec §9, decisión del desarrollador): no agregar PHPUnit, Playwright, etc. La verificación es manual.

## Comandos (`make`, desde la raíz)

Regla: **no instalar dependencias del proyecto en el host** (PHP, Composer, MySQL, WP-CLI). Todo corre en contenedores; `wpcli` y `composer` están en el perfil `tools`. El `Makefile` envuelve los comandos de `docker compose` (`make help` los lista).

```sh
cp .env.example .env               # primera vez
make up                            # levantar (http://localhost:8080, panel dev/dev)
make setup                         # setup idempotente; siembra 14 vehículos demo
make wp ARGS="plugin list"         # cualquier comando WP-CLI (equivale a: docker compose run --rm wpcli wp ...)
make install                       # instalar PHPCS + WPCS
make lint                          # PHPCS — debe quedar en cero errores antes de cada commit
make lint-fix                      # phpcbf
make logs                          # debug.log de WordPress en vivo
make db-export                     # dump a backups/ (fuera de git; no incluye uploads)
make db-import FILE=backups/x.sql  # reemplaza la BD local
make dist                          # genera dist/ para subir por SFTP
make reset                         # reset total (borra BD y WP local; pide confirmación)
```

En Linux, `.env` define `UID`/`GID` del host para que el contenedor `composer` no deje archivos de root. `scripts/setup-local.sh` es POSIX `sh` (la imagen de WP-CLI es Alpine), no bash. El plugin y el child theme se montan como volúmenes: los cambios se ven sin reiniciar. Kadence y Meta Box los instala WP-CLI en el volumen `wp_data`; LiteSpeed Cache y WPS Hide Login solo existen en producción.

## Arquitectura

Separación estricta datos/presentación:

- **Plugin `plugins/dlr-inventario/`** (datos y lógica): CPT `vehiculo` (slug `/autos/`), taxonomía `marca` (no pública), campos Meta Box, rol `gestor_inventario`, ajustes, shortcodes, SEO y seguridad. Una clase por archivo en `includes/class-*.php`; funciones puras en `helpers.php`.
- **Child theme `themes/dlr-kadence-child/`** (presentación): plantillas, CSS y JS. No registra datos; toda consulta al inventario pasa por funciones del plugin. **Nunca modificar Kadence** (tema padre); header/footer/paleta se configuran en su Builder y Customizer.

Piezas que atraviesan varios archivos:

- **Consulta única del catálogo:** `DLR_Catalogo_Query` es la única fuente de argumentos de `WP_Query` y de `anios_disponibles()`. La usan `front-page.php` y la validación del filtro.
- **Una sola plantilla de tarjeta:** `template-parts/catalogo/tarjeta.php`.
- **Paginación numerada** (task-021): `/?marca=&anio=&km=&pagina=n` muestra solo los 12 vehículos de la página `n`; `template-parts/catalogo/paginacion.php` pinta `‹ Anterior 1 2 … Siguiente ›` con `paginate_links()`, conservando filtros y con `#inventario`. Sin endpoints REST propios (el de "Ver más" se eliminó). Con filtros o `pagina > 1`: `noindex, follow`; el canonical a `/` lo emite WordPress.
- **Visibilidad = `post_status === 'publish'`.** Solo estados nativos; nada de metas de "vendido".
- **Lectura de campos con `get_post_meta()`, nunca `rwmb_meta()`**: Meta Box solo captura en el panel; el frontend debe funcionar con Meta Box desactivado. `dlr_galeria` se lee con `get_post_meta( $id, 'dlr_galeria', false )` (N filas).
- **Hooks de `save_post_vehiculo`:** título/slug automáticos en prioridad 20 (el slug se fija al primer publish vía `_dlr_slug_fijo`); validación en prioridad 30 (regresa a `draft` si faltan obligatorios). Envolver `wp_update_post` con `remove_action`/`add_action` para evitar recursión.
- **Capacidades propias:** el CPT usa `capability_type => ['vehiculo','vehiculos']` con `map_meta_cap`; sin el rol/capacidades (task-004) ni el administrador ve el menú "Vehículos".
- **Ajustes de la agencia** en una sola opción `dlr_ajustes`, leída siempre con `dlr_ajuste( 'clave' )`, nunca con `get_option` directo. Si `whatsapp` está vacío, los botones de WhatsApp no se renderizan; si `km_cortes` está vacío, el filtro de kilometraje no se muestra (se lee con `DLR_Catalogo_Query::km_cortes()`).
- `flush_rewrite_rules()` solo en el hook de activación del plugin.

## Convenciones

- Prefijo `dlr` en todo: funciones `dlr_snake_case`, clases `DLR_Pascal_Snake`, meta keys `dlr_*` (privadas `_dlr_*`), text domain `dlr`, handles `dlr-*`, CSS BEM `.dlr-bloque__elemento--mod`, variables CSS `--dlr-*`.
- Identificadores en **español sin acentos ni ñ** (`anio`, no `año`); comentarios en español. Toda cadena visible va con `__()`/`esc_html__()` y text domain `dlr`.
- PHP: WordPress Coding Standards (tabs). En `phpcs.xml.dist` los prefijos son `dlr_`/`DLR_`: WPCS descarta en silencio prefijos de menos de 4 caracteres, así que no cambiarlos a `dlr` ni excluir `ShortPrefixPassed`. JS/CSS/JSON/YAML: 2 espacios.
- Frontend sin build step: CSS y JS vanilla ES2020, sin jQuery ni librerías de terceros, JS en IIFE sin globales. Assets encolados solo donde se usan, con `defer`.
- Seguridad: escapar toda salida (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), sanitizar toda entrada, SQL solo con `WP_Query` o `$wpdb->prepare`.
- Campos opcionales vacíos: no renderizar su fila (nunca "—"). El frontend nunca debe mostrar errores PHP.
- Imágenes siempre con `wp_get_attachment_image()` y los tamaños `dlr-tarjeta`, `dlr-ficha`, `dlr-miniatura`.
- **No instalar plugins adicionales** sin actualizar el Tech Spec. Prohibidos: WooCommerce, page builders, sliders/galerías, plugins de WhatsApp y de formularios.
- La ruta real de login (WPS Hide Login) **nunca** se escribe en el repositorio; se usa el marcador `/{ruta-login}/`.

## Git

- Trabajar en `develop`; `main` solo recibe `git merge --no-ff develop` al desplegar. Sin Pull Requests. Tags en `main` tras cada despliegue (`v0.1.0` avance, `v1.0.0` entrega).
- Conventional Commits: tipo en inglés, descripción en español, imperativo, sin punto final (ej. `feat(catalogo): agregar botón Ver más con endpoint REST`). Tipos: `feat`, `fix`, `style`, `refactor`, `chore`, `docs`, `perf`.
- Repositorio **público en GitHub**: hacer `git push` o crear ramas/tags remotos solo con OK explícito del usuario. Nunca subir `.env`, dumps de `backups/`, `tasks/diseno/` (logo y diseño de terceros) ni datos reales de clientes. Commit al terminar cada task; nunca `git add .`.

## Producción

No se llegó a desplegar. Lo previsto: Hostinger, despliegue manual por SFTP (FileZilla, puerto 65002) de `dist/dlr-inventario/` y `dist/dlr-kadence-child/`. La base de datos local nunca se sube; el contenido se captura directamente en producción. Procedimiento completo en Tech Spec §4.7 y task-019.
