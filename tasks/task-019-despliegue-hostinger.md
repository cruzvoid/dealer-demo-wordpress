# Task 019: Despliegue a producción en Hostinger

## Estado
pending

## Descripción
Instalar y configurar el sitio en Hostinger: WordPress, plugins de producción, el
child theme y el plugin propios por SFTP, las constantes de `wp-config.php`, la ruta
de login personalizada, la caché de LiteSpeed y los usuarios de la agencia.

**El contenido real (vehículos, fotos, textos) se captura directamente en producción.**
La base de datos local nunca se sube (Tech Spec 4.7), así que no hay migración de BD.

> **Nota de planeación:** el avance del 02 de octubre puede mostrarse con capturas de
> pantalla del ambiente local si el hosting aún no está contratado. Esta task es
> obligatoria antes de la **entrega final** (~16 de octubre de 2026).

## Dependencias
- task-017 (todas las funcionalidades del sitio completas)
- task-018 (endurecimiento del plugin)

## Contexto relevante
- Tech Spec, sección 4.7 "Producción (Hostinger)" — instalación inicial y despliegue de cambios, paso por paso
- Tech Spec, sección 4.8 "Qué se sube y qué no"
- Tech Spec, sección 4.9 (tabla de constantes de `wp-config.php` en producción)
- Tech Spec, sección 7.1 (ruta de login con WPS Hide Login; **la ruta real no se escribe en el repositorio**)
- Tech Spec, sección 7.2 (usuarios de la agencia con rol `gestor_inventario`)
- Tech Spec, sección 12.2 (configuración exacta de LiteSpeed Cache)
- Tech Spec, sección 8.2 y 8.4 (merge a `main` y tags)
- PRD, requerimientos 28 y 29 (hosting y dominio a nombre del cliente)

## Instrucciones

### Instalación inicial (una sola vez)

1. En hPanel: contratar hosting y dominio **a nombre del cliente** (PRD 28). Activar el
   SSL gratuito y **forzar HTTPS**.
2. Instalar WordPress con el instalador de hPanel, en idioma **Español de México**.
   **No usar el nombre de usuario `admin`** (Tech Spec 7.1).
3. Configurar **PHP 8.2** en hPanel → Avanzado → Configuración de PHP.
4. Desde el panel de WordPress, instalar desde wordpress.org: **Kadence**, **Meta Box**,
   **LiteSpeed Cache** y **WPS Hide Login**. Registrar la versión exacta de cada uno en
   la tabla "Versiones instaladas" del `README.md` (Tech Spec 2.1).
5. **Configurar WPS Hide Login** (Tech Spec 7.1):
   - Elegir una ruta en español, corta y no obvia. **Evitar** `/login/`, `/admin/`,
     `/acceso/`.
   - **La ruta real NO se escribe en el repositorio, ni en este archivo, ni en el
     README.** Se guarda en el gestor de contraseñas junto con las credenciales de
     Hostinger.
   - Confirmar que `/wp-login.php` y `/wp-admin` sin sesión responden **404**.
6. **Generar el paquete y subirlo:**
   ```
   docker compose run --rm --entrypoint sh composer scripts/dist.sh
   ```
   Con FileZilla (Tech Spec 4.7 paso 4): protocolo **SFTP**, host y usuario de
   hPanel → Avanzado → Acceso SSH, puerto **65002**. Si el plan no tiene SSH, usar FTP
   por el puerto 21 con las credenciales de hPanel → Archivos → Cuentas FTP.
   Subir:
   - `dist/dlr-inventario/` → `wp-content/plugins/`
   - `dist/dlr-kadence-child/` → `wp-content/themes/`
   Ruta habitual: `domains/<dominio>/public_html`. Activar el tema y el plugin.
   **No subir** nunca el core de WordPress, plugins de terceros, la BD local, los
   uploads locales, `.env`, `docker-compose.yml`, `vendor/`, `scripts/` ni `tasks/`
   (Tech Spec 4.8).
7. **Repetir manualmente desde el panel** la configuración que en local hace
   `setup-local.sh` (Tech Spec 4.7 paso 6). **Sin crear vehículos de prueba:**
   - Enlaces permanentes: `/%postname%/`
   - Crear la página "Inicio" y fijarla como portada
   - Crear la página "Aviso de Privacidad" (slug `aviso-de-privacidad`) con el texto
     aprobado por el abogado y fijarla en Ajustes → Privacidad. **No** usar el botón
     "Crear" de esa pantalla; borrar el borrador "Privacy Policy" que crea WordPress
   - Menú "Principal" (Inicio, Aviso de Privacidad) en Primary y Mobile, y el pie con
     `[dlr_aviso_privacidad]` (docs/configuracion-kadence.md; task-023)
   - Zona horaria `America/Mexico_City`, formato de fecha `d/m/Y`
   - Vaciar la descripción del sitio
8. **Configurar Kadence** (logo, paleta, tipografía, encabezado y pie) según task-011,
   task-016 y task-024, con los valores del diseño aprobado: `docs/configuracion-kadence.md`. El logo es
   `tasks/diseno/logo-144.png` (fuera de git; copia reducida del PNG del
   cliente).
9. **Capturar los ajustes de la agencia** en Ajustes → Ajustes de la agencia: número de
   WhatsApp (12 dígitos), mensaje genérico, teléfono, dirección, horario, URL del mapa,
   redes activas. El **filtro de kilometraje** (sección "Catálogo") se deja **vacío**: el
   cliente no lo necesita por ahora (07-oct-2026); se activa capturando los cortes
   (task-022).
10. **Crear los usuarios de la agencia** con rol `gestor_inventario` (Tech Spec 7.2), con
    contraseñas fuertes. Comunicar la ruta de login **en persona o por el gestor de
    contraseñas**, nunca en el sitio público (Tech Spec 7.1).
11. **Agregar a `wp-config.php`** las constantes de producción de la tabla del
    Tech Spec 4.9:
    ```php
    define( 'WP_ENVIRONMENT_TYPE', 'production' );
    define( 'WP_DEBUG', false );
    define( 'WP_DEBUG_LOG', false );
    define( 'WP_DEBUG_DISPLAY', false );
    define( 'SCRIPT_DEBUG', false );
    define( 'DISALLOW_FILE_EDIT', true );
    define( 'WP_POST_REVISIONS', 10 );
    define( 'EMPTY_TRASH_DAYS', 30 );
    define( 'FORCE_SSL_ADMIN', true );
    ```
12. **Configurar LiteSpeed Cache** (Tech Spec 12.2), exactamente:
    - Caché de página activada, TTL público **604800** s
    - Purga automática al publicar o actualizar: **Todas las páginas**, **Portada** y
      **Página de inicio** (para que el catálogo refleje de inmediato altas, bajas y
      cambios de precio)
    - Optimización de imágenes de QUIC.cloud: conversión a **WebP** con reemplazo automático
    - CSS/JS: **minificar sí, combinar no**
    - Probar "Retrasar JS" y **desactivarlo si rompe** `catalogo.js` o `galeria.js`
    - **Lazy load de imágenes de LiteSpeed: desactivado** (WordPress ya lo hace nativo);
      dejar activo solo el lazy load de **iframes** para el mapa
    - **Excluir de la caché la ruta de login** (LiteSpeed → Excluir → No cachear URIs) y
      confirmar que el formulario de acceso nunca se sirve desde caché
13. Verificar los permisos de archivos: **644** para archivos y **755** para carpetas
    (Tech Spec 7.4).
14. Completar la sección "Despliegue" del `README.md` con el procedimiento real
    (sin la ruta de login ni credenciales).

### Despliegue de cambios de código (procedimiento recurrente)

15. Documentar y seguir estos pasos cada vez (Tech Spec 4.7):
    1. Mezclar a `main`: `git checkout main && git merge --no-ff develop`
    2. `docker compose run --rm --entrypoint sh composer scripts/dist.sh`
    3. **Respaldo manual en hPanel** (Archivos → Respaldos) antes de subir
    4. Subir por SFTP sobrescribiendo. Si se **eliminó** un archivo en el repo,
       borrarlo a mano del servidor (el SFTP no lo hace solo)
    5. LiteSpeed Cache → **Purgar todo**
    6. Verificar portada, una ficha, el filtro, la paginación y el enlace de WhatsApp en
       móvil y escritorio
    7. Crear el tag correspondiente (Tech Spec 8.4):
       - `v0.1.0` → avance del 02 de octubre de 2026
       - `v1.0.0` → entrega final
       - `v1.0.x` → correcciones posteriores
       ```
       git tag -a v1.0.0 -m "Entrega final"
       ```
16. Revisar el **escáner de malware** de hPanel (Seguridad → Escáner de malware)
    después del despliegue (Tech Spec 7.4).
17. Confirmar que los **respaldos automáticos** de Hostinger están activos y anotar su
    frecuencia según el plan contratado.

## Criterio de aceptación
- El sitio está en línea en el dominio del cliente, con HTTPS forzado.
- `/wp-login.php` y `/wp-admin` sin sesión responden 404; la ruta personalizada funciona
  y está excluida de la caché.
- El child theme y el plugin están activos, con los datos reales de la agencia capturados.
- Las constantes de producción están en `wp-config.php`.
- LiteSpeed configurado según el Tech Spec 12.2, con "Retrasar JS" verificado.
- Los usuarios de la agencia pueden entrar y administrar solo vehículos y marcas.
- El tag de Git correspondiente está creado y subido.
- La ruta de login **no** aparece en ningún archivo del repositorio.
