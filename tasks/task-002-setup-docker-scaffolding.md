# Task 002: Ambiente local con Docker y estructura del proyecto

## Estado
done

## Descripción
Crear toda la estructura de carpetas y archivos de configuración del proyecto, y
levantar el ambiente local completo en Docker Compose: WordPress + MariaDB + WP-CLI
+ Composer. Al terminar, `http://localhost:8080` debe mostrar un WordPress en
español de México con el child theme `dlr-kadence-child` y el plugin
`dlr-inventario` activos.

**Regla obligatoria: no se instala ninguna dependencia del proyecto en el host.**
PHP, WordPress, MariaDB, WP-CLI, Composer y PHPCS corren solo en contenedores. En
el host únicamente Docker y Git.

## Dependencias
- task-001 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 3.2 "Estructura del repositorio" (árbol completo de archivos)
- Tech Spec, sección 4 completa "Ambiente de Desarrollo y Despliegue"
- Tech Spec, sección 4.4 (`docker-compose.yml` literal — copiarlo tal cual)
- Tech Spec, sección 4.3 (`.env.example` literal)
- Tech Spec, sección 4.5 (los 10 pasos de `scripts/setup-local.sh`)
- Tech Spec, sección 4.10 (qué debe hacer esta task, pasos 2 a 5)
- Tech Spec, sección 10.2 (`.editorconfig`, `phpcs.xml.dist`)
- Tech Spec, sección 11.2 (`composer.json` literal)

## Instrucciones

1. **Crear el árbol de directorios** exactamente como lo define el Tech Spec 3.2:
   ```
   scripts/
   plugins/dlr-inventario/includes/
   themes/dlr-kadence-child/template-parts/catalogo/
   themes/dlr-kadence-child/template-parts/vehiculo/
   themes/dlr-kadence-child/template-parts/global/
   themes/dlr-kadence-child/assets/css/
   themes/dlr-kadence-child/assets/js/
   ```
   Los archivos PHP de `includes/` y `template-parts/` **no** se crean en esta task;
   los crean las tasks 003 a 017.

2. **Crear `docker-compose.yml`** en la raíz copiando literalmente el bloque YAML del
   Tech Spec 4.4. No cambiar imágenes, puertos, volúmenes ni variables.

   **Ajuste para Fedora/SELinux:** si al levantar el ambiente los contenedores no
   pueden leer o escribir en los directorios montados (errores de permiso denegado
   en `wp-content/plugins/dlr-inventario` o `wp-content/themes/dlr-kadence-child`),
   agregar el sufijo `:z` a los bind mounts del plugin, del child theme y de
   `./scripts`. Ejemplo:
   ```yaml
   - ./plugins/dlr-inventario:/var/www/html/wp-content/plugins/dlr-inventario:z
   ```
   Documentar el ajuste en `DEVNOTES.md` con el formato de errores.

3. **Crear `.env.example`** en la raíz copiando literalmente el bloque del Tech Spec 4.3,
   y luego copiarlo a `.env`:
   ```
   cp .env.example .env
   ```
   `.env` está en `.gitignore` y no se versiona; `.env.example` sí.

4. **Crear `composer.json`** en la raíz copiando literalmente el JSON del Tech Spec 11.2
   (PHPCS ^3.10, WPCS ^3.1, phpcodesniffer-composer-installer ^1.0, scripts `lint` y
   `lint:fix`, `allow-plugins`).

5. **Crear `phpcs.xml.dist`** en la raíz con el ruleset `WordPress`, apuntando a
   `plugins/dlr-inventario` y `themes/dlr-kadence-child`, con:
   - `minimum_supported_wp_version` = `6.8`
   - `testVersion` = `8.2-`
   - prefijos permitidos: `dlr`, `DLR`
   - text domain permitido: `dlr`
   Excluir de la revisión: `vendor/`, `dist/`, `node_modules/`.

6. **Crear `.editorconfig`** en la raíz (Tech Spec 10.2): UTF-8, LF, línea final
   obligatoria, tabs en `*.php`, 2 espacios en `*.js`, `*.css`, `*.json`, `*.yml`.

7. **Crear `plugins/dlr-inventario/dlr-inventario.php`** solo con la cabecera del
   plugin y el bootstrap mínimo:
   - Cabecera: `Plugin Name: DLR Inventario`, `Description`, `Version: 0.1.0`,
     `Requires PHP: 8.2`, `Text Domain: dlr`.
   - Guarda de acceso directo: `if ( ! defined( 'ABSPATH' ) ) { exit; }`
   - Constantes `DLR_VERSION`, `DLR_PATH` (con `plugin_dir_path`) y `DLR_URL`
     (con `plugin_dir_url`) — Tech Spec 10.1.
   - Un hook de activación y uno de desactivación vacíos (las tasks siguientes les
     agregan contenido). El de activación es el único lugar donde se llama
     `flush_rewrite_rules()` (Tech Spec 5.1).
   - Un bloque de `require_once` comentado donde se irán agregando los archivos de
     `includes/` conforme las tasks los creen.

8. **Crear `plugins/dlr-inventario/uninstall.php`** con la guarda
   `if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }` y un comentario que indique
   que elimina el rol y la opción `dlr_ajustes`, **nunca** los vehículos. La lógica
   se implementa en task-004 y task-009.

9. **Crear `plugins/dlr-inventario/.distignore`** con: `.git`, `*.md`, `composer.*`,
   `phpcs.xml.dist`, `.DS_Store` (Tech Spec 4.7 paso 2).

10. **Crear `themes/dlr-kadence-child/style.css`** solo con la cabecera del child theme:
    ```
    Theme Name: DLR Kadence Child
    Template: kadence
    Version: 0.1.0
    Text Domain: dlr
    ```
    Sin reglas CSS (los estilos viven en `assets/css/`, task-011).

11. **Crear `themes/dlr-kadence-child/functions.php`** mínimo: guarda `ABSPATH` y el
    encolado del `style.css` del padre y del hijo. Los `image sizes` y el encolado
    condicional de assets se agregan en task-011.

12. **Crear `themes/dlr-kadence-child/.distignore`** igual que el del plugin.

13. **Crear `scripts/setup-local.sh`** como script POSIX `sh` (la imagen de WP-CLI es
    Alpine; **no usar bash**), idempotente, con los 10 pasos del Tech Spec 4.5 en ese
    orden. Detalles obligatorios:
    - Paso 1: esperar en bucle a que exista `/var/www/html/wp-config.php` antes de
      continuar (la imagen `wordpress` lo crea en su primer arranque).
    - Pasos 2 a 9: tal como los enumera el Tech Spec 4.5. Cada paso debe verificar
      antes de actuar (`wp core is-installed ||`, `wp plugin is-installed ||`, etc.)
      para que el script se pueda correr varias veces sin romper nada.
    - **Paso 10 (importante):** la siembra de marcas de ejemplo y 3 vehículos de
      prueba debe **saltarse sin error** si el post type `vehiculo` todavía no está
      registrado. En esta task el CPT no existe (llega en task-003), así que el paso
      debe imprimir un aviso del tipo *"Post type 'vehiculo' no registrado aún; se
      omite la siembra. Vuelve a correr este script después de la task-005."* y
      terminar con código 0. Verificar con:
      ```sh
      wp post-type list --field=name | grep -qx vehiculo || { echo "..."; exit 0; }
      ```
    - El script debe imprimir un mensaje por cada paso completado.

14. **Crear `scripts/dist.sh`** como script POSIX `sh` que genere el paquete de
    despliegue (Tech Spec 4.7 paso 2): vacía `dist/`, copia `plugins/dlr-inventario`
    y `themes/dlr-kadence-child` a `dist/` excluyendo lo listado en cada `.distignore`.
    Solo `tar` y `cp`, sin dependencias externas. Corre en el contenedor `composer`.

15. **Levantar y verificar el ambiente**, en este orden:
    ```
    docker compose up -d
    docker compose run --rm wpcli sh /scripts/setup-local.sh
    docker compose run --rm composer install
    docker compose run --rm composer lint
    ```
    Comprobar:
    - `http://localhost:8080` carga el sitio en español de México.
    - `http://localhost:8080/wp-admin` permite entrar con `dev` / `dev`.
    - En Apariencia → Temas, `DLR Kadence Child` está **activo** y Kadence aparece
      como tema padre instalado.
    - En Plugins, `DLR Inventario` y `Meta Box` están **activos**.
    - En Ajustes → Enlaces permanentes, la estructura es `/%postname%/`.
    - Existen las páginas "Inicio" (fijada como portada) y "Aviso de Privacidad"
      (fijada en Ajustes → Privacidad).
    - `docker compose run --rm composer lint` termina sin errores.
    - Ninguna dependencia del proyecto quedó instalada en el host.

16. **Completar la sección "Arranque del ambiente local" del `README.md`** con la
    tabla de comandos del día a día del Tech Spec 4.6 y las URLs y credenciales
    locales. Registrar en la tabla "Versiones instaladas" las versiones exactas de
    WordPress, Kadence y Meta Box que quedaron instaladas (obtenerlas con
    `docker compose run --rm wpcli core version` y
    `docker compose run --rm wpcli plugin list`).

17. Commit:
    ```
    git add .
    git commit -m "chore: configurar Docker Compose, scripts de setup y estructura del proyecto"
    ```

## Criterio de aceptación
- El sitio local levanta con un solo `docker compose up -d` más una corrida de
  `setup-local.sh`.
- Child theme y plugin activos, sin errores PHP en
  `docker compose exec wordpress tail wp-content/debug.log`.
- `setup-local.sh` se puede correr dos veces seguidas sin fallar.
- `composer lint` sin errores.
- README con comandos y versiones registradas.
