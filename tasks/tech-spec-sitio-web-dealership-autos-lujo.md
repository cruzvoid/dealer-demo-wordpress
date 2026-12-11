# Tech Spec: Sitio Web de Catálogo para Agencia de Autos Semi Nuevos de Lujo

> **PRD de referencia:** `prd-sitio-web-dealership-autos-lujo.md`
> **Fecha:** 28 de septiembre de 2026
> **Avance inicial:** viernes 02 de octubre de 2026 · **Entrega final:** ~16 de octubre de 2026

**Leyenda:** las decisiones marcadas con **(Sugerencia por defecto)** no fueron definidas explícitamente por el desarrollador. Se adoptó la opción más común para el stack. Pueden cambiarse, pero hasta entonces son obligatorias para el implementador.

---

## 1. Resumen Técnico

Sitio WordPress autoadministrable que funciona como catálogo de inventario de autos semi nuevos de lujo. No hay venta, carrito ni pagos. El sitio tiene:

- **Una página principal** (`/`) con la presentación de la agencia, un filtro por marca y año, y una cuadrícula de tarjetas de vehículos con paginación numerada.
- **Una página por vehículo** (`/autos/{marca}-{modelo}-{anio}/`) con galería, especificaciones y botón de WhatsApp con mensaje precargado.
- **Una página de Aviso de Privacidad** (`/aviso-de-privacidad/`), requerida legalmente.

Los vehículos son un **Custom Post Type `vehiculo`**, con campos definidos en código usando **Meta Box (versión gratuita)**. La presentación se construye sobre **Kadence** mediante un **child theme**. La lógica de datos vive en un **plugin propio**. El desarrollo local corre en **Docker Compose**: las dependencias del proyecto viven en contenedores y el código se edita en el host mediante volúmenes montados y el despliegue a producción (Hostinger) se hace por **SFTP**.

**Visibilidad:** un vehículo aparece en el catálogo si y solo si su estado es **Publicado**. Para retirarlo del catálogo, el personal lo pasa a **Borrador** (se conserva en el panel) o lo envía a la **Papelera** (recuperable durante 30 días). Se usan solo los estados nativos de WordPress.

---

## 2. Stack Tecnológico

### 2.1 Producción

| Componente | Versión | Notas |
|---|---|---|
| Hosting | Hostinger (plan Premium o Business) | A nombre del cliente. Servidor LiteSpeed. |
| WordPress | 6.8.x o la última estable al iniciar | Registrar la versión exacta en `README.md`. **(Sugerencia por defecto)** |
| PHP | 8.2 | Configurar en hPanel → Avanzado → Configuración de PHP. **(Sugerencia por defecto)** |
| Base de datos | La que provee Hostinger (MySQL 8.0 / MariaDB 10.x) | Charset `utf8mb4`, collation `utf8mb4_unicode_ci`. |
| Tema padre | Kadence (gratuito, wordpress.org), última estable | Kadence Pro **no** se usa. |
| Tema hijo | `dlr-kadence-child` (propio) | Plantillas, estilos y JS del frontend. |
| Plugin propio | `dlr-inventario` (propio) | CPT, taxonomía, campos, rol, ajustes, shortcodes, SEO. |
| Campos personalizados | Meta Box (gratuito, wordpress.org), última estable | **No** se usan extensiones de pago de Meta Box. |
| SEO | Nativo de WordPress + código propio | Sitemap nativo (`/wp-sitemap.xml`); título, meta descripción y Open Graph desde `class-seo.php`. Sin plugin SEO. |
| Caché y optimización | LiteSpeed Cache (gratuito) | Caché de página, WebP y minificación. |
| Seguridad: ruta de login | WPS Hide Login (gratuito) | Cambia `/wp-login.php` por una ruta personalizada. |

**Regla de versiones de plugins de terceros:** al instalarlos por primera vez, registrar la versión exacta de cada uno en la tabla "Versiones instaladas" de `README.md`. Actualizar solo después de probar en local.

### 2.2 Desarrollo

**Regla: las dependencias del proyecto no se instalan en el host.** PHP, WordPress, base de datos, WP-CLI, Composer y PHPCS corren en contenedores definidos en `docker-compose.yml`. En el host solo hay herramientas generales del desarrollador (Docker, Git, FileZilla, editor). El código fuente vive en el host y se comparte en tiempo real con los contenedores mediante volúmenes.

| Herramienta | Dónde corre | Imagen / versión | Uso |
|---|---|---|---|
| Docker Desktop (o Docker Engine + Compose v2) | Host (única instalación) | Docker 24+, Compose v2 | Motor de contenedores. |
| WordPress + Apache + PHP | Contenedor `wordpress` | `wordpress:6.8-php8.2-apache` | Sitio local. |
| Base de datos | Contenedor `db` | `mariadb:11.4` (LTS) | BD local. |
| WP-CLI | Contenedor `wpcli` | `wordpress:cli-php8.2` | Instalación y configuración automatizada. |
| Composer 2 + PHPCS + WPCS | Contenedor `composer` | `composer:2` | Linting PHP y empaquetado (`dist`). |
| PHP_CodeSniffer | Dentro de `composer` (vía `composer.json`) | `^3.10` | Linting PHP. |
| WordPress Coding Standards | Dentro de `composer` | `wp-coding-standards/wpcs ^3.1` | Reglas de estilo PHP. |
| Git | Host | 2.40+ | Control de versiones. |
| FileZilla | Host | Última estable | Subida manual a Hostinger (SFTP). |

Si al iniciar existe una versión estable más nueva de WordPress, actualizar la etiqueta de la imagen `wordpress` (por ejemplo, `6.9-php8.2-apache`) y la tabla del README.

### 2.3 Frontend

- **Sin build step.** CSS y JavaScript planos, sin bundler, sin TypeScript y sin frameworks.
- **JavaScript:** vanilla ES2020, sin jQuery en el frontend.
- **CSS:** propiedades personalizadas (`--dlr-*`) y convención BEM con prefijo `dlr-`.
- **Tipografía:** fuentes configuradas en Kadence (Customizer → General → Typography) con la opción **"Load Google Fonts Locally"** activa. *Instrument Sans* (400, 500 y 600) para cuerpo y encabezados, del diseño aprobado por el cliente (task-024, 07-oct-2026; antes la sugerencia era Inter). Kadence solo descarga los pesos de su configuración; el child theme agrega el 500 con el filtro `kadence_theme_google_fonts_array`.

---

## 3. Arquitectura del Proyecto

### 3.1 Patrón

WordPress clásico con **separación datos/presentación**:

- **Plugin `dlr-inventario` (capa de datos y lógica):** registra el CPT, la taxonomía, los campos, el rol, la página de ajustes, los shortcodes y el SEO. Si se cambia de tema, el inventario no se pierde.
- **Child theme `dlr-kadence-child` (capa de presentación):** plantillas PHP, CSS y JS. No registra datos. Toda consulta al inventario pasa por funciones del plugin.
- **Kadence (tema padre):** encabezado, pie, paleta global y tipografía mediante su Header/Footer Builder y el Customizer. **Nunca** se modifican archivos del tema padre.

Monolito WordPress. No hay microservicios ni APIs externas, salvo los enlaces salientes a `wa.me` y el iframe de Google Maps.

### 3.2 Estructura del repositorio

```
dealership-web/
├── .editorconfig
├── .gitignore
├── .env.example                  # Plantilla de variables locales (se copia a .env, no versionado)
├── docker-compose.yml            # Ambiente local completo y herramientas
├── composer.json                 # PHPCS + WPCS (solo dev)
├── phpcs.xml.dist                # Reglas de linting
├── README.md                     # Presentación y arranque (estado en docs/bitacora.md)
├── tasks/                        # PRD, Tech Spec y lista de tasks
│   ├── prd-sitio-web-dealership-autos-lujo.md
│   └── tech-spec-sitio-web-dealership-autos-lujo.md
├── scripts/
│   ├── setup-local.sh            # Instalación y configuración inicial (corre en el contenedor wpcli)
│   └── dist.sh                   # Genera dist/ listo para subir (corre en el contenedor composer)
├── plugins/
│   └── dlr-inventario/
│       ├── dlr-inventario.php    # Cabecera del plugin, bootstrap, hooks de activación
│       ├── uninstall.php         # Elimina rol y opciones (NO elimina vehículos)
│       ├── .distignore
│       └── includes/
│           ├── helpers.php               # dlr_formato_precio(), dlr_whatsapp_url(), dlr_log()...
│           ├── class-cpt-vehiculo.php    # register_post_type('vehiculo')
│           ├── class-taxonomia-marca.php # register_taxonomy('marca')
│           ├── class-campos-vehiculo.php # Meta Box: rwmb_meta_boxes
│           ├── class-titulo-slug.php     # Título y slug automáticos
│           ├── class-validacion.php      # Impide publicar con campos obligatorios vacíos
│           ├── class-rol-gestor.php      # Rol gestor_inventario y capacidades
│           ├── class-ajustes.php         # Página "Ajustes de la agencia" (Settings API)
│           ├── class-catalogo-query.php  # Construcción única de WP_Query del catálogo
│           ├── class-shortcodes.php      # [dlr_contacto], [dlr_redes], [dlr_mapa], [dlr_whatsapp_boton], [dlr_aviso_privacidad]
│           ├── class-seo.php             # Meta descripción, Open Graph, robots y ajustes del sitemap nativo
│           └── class-seguridad.php       # Endurecimiento: usuarios REST, XML-RPC
└── themes/
    └── dlr-kadence-child/
        ├── style.css             # Cabecera del child theme (Template: kadence)
        ├── functions.php         # Encolado condicional de assets, image sizes, soporte
        ├── front-page.php        # Presentación + filtro + cuadrícula + paginación
        ├── single-vehiculo.php   # Ficha del vehículo
        ├── 404.php               # 404 con mensaje especial para /autos/*
        ├── template-parts/
        │   ├── catalogo/
        │   │   ├── filtro.php
        │   │   ├── cuadricula.php
        │   │   ├── tarjeta.php
        │   │   └── vacio.php     # "No hay vehículos con esos filtros"
        │   ├── vehiculo/
        │   │   ├── galeria.php
        │   │   ├── especificaciones.php
        │   │   └── cta-whatsapp.php
        │   └── global/
        │       └── whatsapp-flotante.php
        └── assets/
            ├── css/
            │   ├── base.css      # Variables, utilidades
            │   ├── catalogo.css
            │   ├── vehiculo.css
            │   └── whatsapp.css
            └── js/
                ├── catalogo.js   # Filtro autoenviable
                └── galeria.js    # Galería de la ficha
```

### 3.3 Responsabilidad por archivo clave

| Archivo | Responsabilidad | No debe |
|---|---|---|
| `class-catalogo-query.php` | Única fuente de los argumentos de `WP_Query` del catálogo. La usa `front-page.php`. | Imprimir HTML. |
| `template-parts/catalogo/tarjeta.php` | Renderizar **una** tarjeta. Única plantilla de tarjeta del sitio. | Hacer consultas propias. |
| `class-ajustes.php` | Guardar número de WhatsApp, contacto, redes y mapa en una sola opción `dlr_ajustes`. | Leerse con `get_option` fuera de `dlr_ajuste()`. |
| `helpers.php` | Funciones puras de formato y URLs. | Depender de Meta Box. |

**Regla:** la lectura de campos usa `get_post_meta()` nativo, **no** `rwmb_meta()`. Así el frontend sigue funcionando aunque Meta Box esté desactivado. Meta Box solo se usa para *capturar* datos en el panel.

---

## 4. Ambiente de Desarrollo y Despliegue

> Esta sección es para el implementador (humano o agente de IA). No es un requisito del cliente: define cómo se levanta y se despliega el proyecto para que nadie tenga que suponerlo.

### 4.1 Requisitos previos (una sola vez)

1. Docker instalado y corriendo (`docker info` y `docker compose version` responden sin error).
2. Git y FileZilla en el host.
3. No instalar en el host dependencias del proyecto (PHP, Composer, MySQL, paquetes).

### 4.2 Servicios del ambiente local

| Servicio | Imagen | Siempre activo | Puerto host | Función |
|---|---|---|---|---|
| `db` | `mariadb:11.4` | Sí | — (solo red interna) | Base de datos. Volumen `db_data`. |
| `wordpress` | `wordpress:6.8-php8.2-apache` | Sí | `${WP_PORT}` → 80 (por defecto 8080) | Sitio y panel. Volumen `wp_data` (core, uploads, plugins de terceros). |
| `wpcli` | `wordpress:cli-php8.2` | No (perfil `tools`) | — | WP-CLI. Comparte `wp_data` con `wordpress`. |
| `composer` | `composer:2` | No (perfil `tools`) | — | Composer, PHPCS y script de empaquetado. |

**Volúmenes y montajes:**

| Origen (repo) | Destino (contenedor) | Servicios |
|---|---|---|
| Volumen `wp_data` | `/var/www/html` | `wordpress`, `wpcli` |
| Volumen `db_data` | `/var/lib/mysql` | `db` |
| `./plugins/dlr-inventario` | `/var/www/html/wp-content/plugins/dlr-inventario` | `wordpress`, `wpcli` |
| `./themes/dlr-kadence-child` | `/var/www/html/wp-content/themes/dlr-kadence-child` | `wordpress`, `wpcli` |
| `./scripts` | `/scripts` (solo lectura) | `wpcli` |
| `.` (raíz del repo) | `/app` | `composer` |

Los cambios en el plugin y el child theme se reflejan de inmediato, sin reiniciar contenedores.

### 4.3 `.env.example` (se copia a `.env`; `.env` no se versiona)

```dotenv
COMPOSE_PROJECT_NAME=dealership
WP_PORT=8080
WP_URL=http://localhost:8080

DB_NAME=wordpress
DB_USER=wordpress
DB_PASSWORD=wordpress
DB_ROOT_PASSWORD=root

WP_ADMIN_USER=dev
WP_ADMIN_PASSWORD=dev
WP_ADMIN_EMAIL=dev@example.com
```

Estas variables son **solo del ambiente local**. No son constantes de WordPress (ver 4.9).

### 4.4 `docker-compose.yml`

```yaml
services:
  db:
    image: mariadb:11.4
    restart: unless-stopped
    environment:
      MARIADB_DATABASE: ${DB_NAME}
      MARIADB_USER: ${DB_USER}
      MARIADB_PASSWORD: ${DB_PASSWORD}
      MARIADB_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
    volumes:
      - db_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 5s
      timeout: 5s
      retries: 20

  wordpress:
    image: wordpress:6.8-php8.2-apache
    restart: unless-stopped
    depends_on:
      db:
        condition: service_healthy
    ports:
      - "${WP_PORT}:80"
    environment: &wp_env
      WORDPRESS_DB_HOST: db
      WORDPRESS_DB_NAME: ${DB_NAME}
      WORDPRESS_DB_USER: ${DB_USER}
      WORDPRESS_DB_PASSWORD: ${DB_PASSWORD}
      WORDPRESS_DEBUG: "1"
      WORDPRESS_CONFIG_EXTRA: |
        define( 'WP_ENVIRONMENT_TYPE', 'local' );
        define( 'WP_DEBUG_LOG', true );
        define( 'WP_DEBUG_DISPLAY', false );
        define( 'SCRIPT_DEBUG', true );
    volumes: &wp_volumes
      - wp_data:/var/www/html
      - ./plugins/dlr-inventario:/var/www/html/wp-content/plugins/dlr-inventario
      - ./themes/dlr-kadence-child:/var/www/html/wp-content/themes/dlr-kadence-child

  wpcli:
    image: wordpress:cli-php8.2
    profiles: ["tools"]
    user: "33:33"            # Mismo UID que www-data en la imagen de Apache
    depends_on:
      db:
        condition: service_healthy
      wordpress:
        condition: service_started
    env_file: .env
    environment: *wp_env
    volumes:
      - wp_data:/var/www/html
      - ./plugins/dlr-inventario:/var/www/html/wp-content/plugins/dlr-inventario
      - ./themes/dlr-kadence-child:/var/www/html/wp-content/themes/dlr-kadence-child
      - ./scripts:/scripts:ro

  composer:
    image: composer:2
    profiles: ["tools"]
    working_dir: /app
    volumes:
      - .:/app

volumes:
  db_data:
  wp_data:
```

- **Kadence y Meta Box no se montan desde el repo.** Los instala WP-CLI dentro del volumen `wp_data` (4.5).
- **LiteSpeed Cache y WPS Hide Login no se instalan en local.** LiteSpeed requiere servidor LiteSpeed; WPS Hide Login solo añade fricción en desarrollo. Solo existen en producción.
- En Linux, si los archivos creados por los contenedores quedan con dueño distinto al usuario del host, ajustar `user:` en `composer` a `"${UID}:${GID}"`.

### 4.5 `scripts/setup-local.sh` (idempotente, corre dentro de `wpcli`)

Script `sh` (no bash; la imagen de WP-CLI es Alpine) que ejecuta en orden:

1. Esperar a que exista `wp-config.php` (la imagen `wordpress` lo crea al primer arranque).
2. `wp core is-installed || wp core install --url="$WP_URL" --title="Dealer Demo" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email`
3. `wp language core install es_MX --activate`
4. `wp theme install kadence` (si no existe) y `wp theme activate dlr-kadence-child`
5. `wp plugin install meta-box --activate` y `wp plugin activate dlr-inventario`
6. `wp rewrite structure '/%postname%/' --hard`
7. Crear la página "Inicio" si no existe y fijarla como portada (`show_on_front=page`, `page_on_front=<ID>`).
8. Crear la página "Aviso de Privacidad" (slug `aviso-de-privacidad`) si no existe y fijarla en `wp_page_for_privacy_policy`.
9. `blogname='Dealer Demo'`, `timezone_string=America/Mexico_City`, `date_format=d/m/Y`, `blogdescription=''`.
10. Crear marcas de ejemplo (BMW, Mercedes-Benz, Audi, Porsche) y 3 vehículos de prueba con imágenes de marcador, **solo si no hay vehículos**.

### 4.6 Comandos del día a día

Todos se ejecutan desde la raíz del repo en el host.

| Acción | Comando |
|---|---|
| Primera vez: variables | `cp .env.example .env` |
| Levantar ambiente | `docker compose up -d` |
| Configuración inicial (primera vez o tras reset) | `docker compose run --rm wpcli sh /scripts/setup-local.sh` |
| Cualquier comando WP-CLI | `docker compose run --rm wpcli <comando>` (ej. `... wpcli plugin list`) |
| Instalar herramientas de linting | `docker compose run --rm composer install` |
| Lint PHP | `docker compose run --rm composer lint` |
| Corregir formato automáticamente | `docker compose run --rm composer lint:fix` |
| Ver logs de Apache/PHP | `docker compose logs -f wordpress` |
| Ver `debug.log` de WordPress | `docker compose exec wordpress tail -f wp-content/debug.log` |
| Generar paquete de despliegue | `docker compose run --rm --entrypoint sh composer scripts/dist.sh` |
| Detener | `docker compose down` |
| Reset total (borra BD y WordPress local) | `docker compose down -v` |

| Recurso local | URL | Credenciales |
|---|---|---|
| Sitio | http://localhost:8080 | — |
| Panel | http://localhost:8080/wp-admin | `WP_ADMIN_USER` / `WP_ADMIN_PASSWORD` de `.env` (por defecto `dev` / `dev`) |

### 4.7 Producción (Hostinger)

#### Instalación inicial (una sola vez)

1. En hPanel, contratar hosting y dominio a nombre del cliente. Activar SSL gratuito y forzar HTTPS.
2. Instalar WordPress con el instalador automático de hPanel, en idioma **Español de México**.
3. Configurar PHP 8.2.
4. Desde el panel de WordPress, instalar Kadence, Meta Box, LiteSpeed Cache y WPS Hide Login desde wordpress.org. Registrar sus versiones. Configurar la ruta de login según la sección 7.1.
5. Generar `dist/` y subir por SFTP `dlr-kadence-child` a `wp-content/themes/` y `dlr-inventario` a `wp-content/plugins/` (ver 4.8). Activarlos.
6. Repetir en producción los pasos de configuración de 4.5 (enlaces permanentes, portada, aviso de privacidad, zona horaria), esta vez **manualmente desde el panel**. No se crean vehículos de prueba.
7. Configurar Kadence (logo, paleta, header, footer) según la sección 6 y la configuración de LiteSpeed (sección 12).
8. Crear los usuarios de la agencia con rol `gestor_inventario`.
9. Agregar a `wp-config.php` las constantes de 4.9.

**El contenido (vehículos, fotos, textos) se captura directamente en producción.** La base de datos local nunca se sube a producción. Por eso no se necesita migración de base de datos.

#### Despliegue de cambios de código

1. Asegurar que `main` contenga el código a publicar (ver sección 8).
2. Ejecutar `docker compose run --rm --entrypoint sh composer scripts/dist.sh`. El script (POSIX `sh`, solo `tar` y `cp`, sin dependencias extra) vacía `dist/` y copia el plugin y el child theme excluyendo lo listado en cada `.distignore` (`.git`, `*.md`, `composer.*`, `phpcs.xml.dist`, `.DS_Store`).
3. Hacer un respaldo en hPanel (Archivos → Respaldos) antes de subir.
4. Conectar con FileZilla (Gestor de sitios): protocolo **SFTP**, host y usuario de hPanel → Avanzado → Acceso SSH, puerto **65002**. Requiere plan Premium o Business. Si el plan no tiene SSH, usar FTP (puerto 21) con las credenciales de hPanel → Archivos → Cuentas FTP.
5. Arrastrar `dist/dlr-inventario/` a `wp-content/plugins/` y `dist/dlr-kadence-child/` a `wp-content/themes/` (ruta habitual: `domains/<dominio>/public_html`), eligiendo sobrescribir. Si se eliminó un archivo en el repo, borrarlo manualmente del servidor.
6. En el panel: LiteSpeed Cache → "Purgar todo".
7. Verificar la portada, una ficha, el filtro, la paginación y el enlace de WhatsApp en móvil y escritorio.
8. Crear el tag Git correspondiente (sección 8).

### 4.8 Qué se sube y qué no

| Se sube por SFTP | No se sube nunca |
|---|---|
| `plugins/dlr-inventario/` (desde `dist/`) | Core de WordPress, plugins de terceros, Kadence |
| `themes/dlr-kadence-child/` (desde `dist/`) | Base de datos local, `wp-content/uploads` local |
| | `.env`, `docker-compose.yml`, `vendor/`, `scripts/`, `tasks/` |

### 4.9 Variables de entorno / constantes de `wp-config.php`

WordPress no lee el archivo `.env` de Compose. En local, las constantes se inyectan con `WORDPRESS_CONFIG_EXTRA` en `docker-compose.yml`. En producción se escriben a mano en `wp-config.php`.

| Constante | Local (`docker-compose.yml`) | Producción (`wp-config.php`) |
|---|---|---|
| `WP_ENVIRONMENT_TYPE` | `local` | `production` |
| `WP_DEBUG` | `true` | `false` |
| `WP_DEBUG_LOG` | `true` | `false` |
| `WP_DEBUG_DISPLAY` | `false` | `false` |
| `SCRIPT_DEBUG` | `true` | `false` |
| `DISALLOW_FILE_EDIT` | — | `true` (desactiva el editor de archivos del panel) |
| `WP_POST_REVISIONS` | — | `10` |
| `EMPTY_TRASH_DAYS` | — | `30` (vehículos en papelera recuperables 30 días) |
| `FORCE_SSL_ADMIN` | — | `true` |

Los datos de negocio (WhatsApp, teléfono, dirección, redes, mapa) **no** son constantes. Se capturan en **Ajustes → Ajustes de la agencia** (sección 5.4).

### 4.10 Primera task del proyecto

La primera task debe, en este orden: (1) inicializar Git según la sección 8, (2) crear la estructura de carpetas de 3.2 con archivos mínimos (cabeceras del plugin y del child theme), (3) crear `docker-compose.yml`, `.env.example`, `composer.json`, `phpcs.xml.dist`, `.editorconfig`, `.gitignore`, `scripts/setup-local.sh` y `scripts/dist.sh`, (4) verificar que `docker compose up -d` y `docker compose run --rm wpcli sh /scripts/setup-local.sh` levantan el sitio con el child theme y el plugin activos, sin instalar dependencias del proyecto en el host, y (5) hacer commit (repositorio solo local, sin remoto).

---

## 5. Esquema de Base de Datos

No se crean tablas propias. Todo se almacena en las tablas nativas de WordPress (prefijo `wp_` en local; el prefijo que asigne Hostinger en producción).

### 5.1 Custom Post Type `vehiculo` (tabla `wp_posts`)

| Columna | Valor / uso |
|---|---|
| `post_type` | `vehiculo` |
| `post_title` | Generado automáticamente: `{Marca} {Modelo} {Versión} {Año}` (la versión se omite si está vacía). Ej: `BMW X5 xDrive40i 2022`. |
| `post_name` | Slug generado: `sanitize_title("{marca} {modelo} {anio}")` → `bmw-x5-2022`. WordPress agrega `-2`, `-3` si se repite. **Se fija al publicar por primera vez** y no vuelve a cambiar. |
| `post_status` | `publish` = visible en el catálogo. Cualquier otro estado (`draft`, `pending`, `private`, `trash`) = no visible. Solo estados nativos. |
| `post_content` | Descripción libre opcional del vehículo (editor clásico). |
| `post_date` | Criterio de orden del catálogo (más recientes primero). |
| Imagen destacada (`_thumbnail_id` en `wp_postmeta`) | **Foto principal** (obligatoria). Se usa en la tarjeta y como primera imagen de la galería. |

Registro (en `class-cpt-vehiculo.php`):

```php
register_post_type( 'vehiculo', array(
    'labels'              => array( /* en español: Vehículos, Vehículo, Agregar vehículo... */ ),
    'public'              => true,
    'publicly_queryable'  => true,
    'has_archive'         => false,          // El catálogo vive en la portada
    'rewrite'             => array( 'slug' => 'autos', 'with_front' => false ),
    'supports'            => array( 'editor', 'thumbnail', 'revisions' ), // Sin 'title': es automático
    'menu_icon'           => 'dashicons-car',
    'menu_position'       => 5,
    'show_in_rest'        => false,          // Editor clásico; sin exposición en /wp/v2
    'capability_type'     => array( 'vehiculo', 'vehiculos' ),
    'map_meta_cap'        => true,
) );
```

- Se desactiva el editor de bloques para `vehiculo` (`use_block_editor_for_post_type` → `false`). La captura ocurre en una sola pantalla con los campos de Meta Box.
- Después de registrar o cambiar el CPT, ejecutar `flush_rewrite_rules()` **solo** en el hook de activación del plugin.
- Una petición a `/autos/` (sin slug) redirige con 301 a `/`.

### 5.2 Taxonomía `marca` (tablas `wp_terms`, `wp_term_taxonomy`, `wp_term_relationships`)

```php
register_taxonomy( 'marca', 'vehiculo', array(
    'labels'             => array( /* Marcas, Marca... */ ),
    'hierarchical'       => false,
    'public'             => false,   // Sin páginas de archivo por marca
    'show_ui'            => true,
    'show_admin_column'  => true,
    'meta_box_cb'        => false,   // Se captura con el campo de Meta Box
    'rewrite'            => false,
    'show_in_rest'       => false,
    'capabilities'       => array(
        'manage_terms' => 'manage_marcas',
        'edit_terms'   => 'manage_marcas',
        'delete_terms' => 'manage_marcas',
        'assign_terms' => 'edit_vehiculos',
    ),
) );
```

- Nombre del término con capitalización oficial (`Mercedes-Benz`) y slug automático (`mercedes-benz`).
- Un vehículo tiene **exactamente una** marca.

### 5.3 Campos personalizados (tabla `wp_postmeta`)

Todas las claves llevan el prefijo `dlr_`. Se registran en código con el filtro `rwmb_meta_boxes`, en una sola caja "Datos del vehículo" (contexto `normal`, prioridad `high`).

| Campo (label) | `meta_key` / ID | Tipo Meta Box | Almacenamiento | Obligatorio | Restricciones / default |
|---|---|---|---|---|---|
| Marca | *(taxonomía `marca`)* | `taxonomy`, `field_type: select_advanced` | `wp_term_relationships` | Sí | Una sola marca. |
| Modelo | `dlr_modelo` | `text` | 1 fila, string | Sí | Máx. 60 caracteres. Ej: `X5`. |
| Versión | `dlr_version` | `text` | 1 fila, string | No | Máx. 60 caracteres. Ej: `xDrive40i M Sport`. |
| Año | `dlr_anio` | `number` | 1 fila, entero como string | Sí | `min` 1990, `max` año actual + 1, `step` 1. |
| Precio (MXN) | `dlr_precio` | `number` | 1 fila, entero como string | Sí | `min` 0, `step` 1. Pesos sin centavos ni separadores. Ej: `1250000`. |
| Kilometraje | `dlr_kilometraje` | `number` | 1 fila, entero como string | Sí | `min` 0, `step` 1. Ej: `35000`. |
| Color | `dlr_color` | `text` | 1 fila, string | No | Máx. 40 caracteres. |
| Transmisión | `dlr_transmision` | `select` | 1 fila, string | No | Opciones: `automatica` → Automática, `manual` → Manual. |
| Combustible | `dlr_combustible` | `select` | 1 fila, string | No | `gasolina`, `diesel`, `hibrido`, `electrico` (labels con acentos). |
| Equipamiento destacado | `dlr_equipamiento` | `text`, `clone: true`, `max_clone: 15`, `sort_clone: true` | 1 fila, array serializado | No | Una característica por línea. Ej: `Techo panorámico`. |
| Galería | `dlr_galeria` | `image_advanced`, `max_file_uploads: 20` | **N filas** (un ID de adjunto por fila) | No | Leer con `get_post_meta( $id, 'dlr_galeria', false )`. |
| Foto principal | `_thumbnail_id` | Imagen destacada nativa | 1 fila | Sí | — |

- **La lista final de campos se confirma con el cliente** (PRD 4.7-24). Agregar un campo implica actualizar esta tabla, `class-campos-vehiculo.php` y `especificaciones.php`.
- **Validación al publicar** (`class-validacion.php`): en `save_post_vehiculo` (prioridad 30), si el estado es `publish` y falta marca, modelo, año, precio, kilometraje o foto principal, se regresa el post a `draft` y se muestra un aviso en el panel: *"El vehículo se guardó como borrador. Faltan: Modelo, Foto principal."* Si el vehículo no estaba publicado antes de ese guardado, se borra también `_dlr_slug_fijo`: la publicación no ocurrió y el slug debe poder regenerarse con los datos corregidos.
- **Título y slug automáticos** (`class-titulo-slug.php`): en `save_post_vehiculo` (prioridad 20, después de que Meta Box guarde), se regenera `post_title`. Si el post no tiene la meta `_dlr_slug_fijo`, se regenera también `post_name`. Al publicarse por primera vez se guarda `_dlr_slug_fijo = 1`. Usar `remove_action`/`add_action` alrededor de `wp_update_post` para evitar recursión.

### 5.4 Opciones del sitio (tabla `wp_options`)

Una sola opción serializada, `dlr_ajustes` (autoload `yes`), editable en **Ajustes → Ajustes de la agencia** (capacidad `manage_options`).

| Clave | Tipo | Validación | Ejemplo |
|---|---|---|---|
| `whatsapp` | string | Solo dígitos; exactamente 12 (`52` + 10 dígitos) | `524441234567` |
| `mensaje_generico` | string | Máx. 200 caracteres | `Hola, me gustaría información sobre su inventario.` |
| `telefono` | string | Texto libre, máx. 30 | `444 123 4567` |
| `direccion` | string (textarea) | Máx. 300 | — |
| `horario` | string (textarea) | Máx. 300 | `Lun–Vie 9:00–19:00 · Sáb 10:00–15:00` |
| `mapa_embed_url` | string | Debe iniciar con `https://www.google.com/maps/embed?` | — |
| `instagram`, `facebook`, `tiktok`, `youtube` | string | `esc_url_raw`; vacío = red inactiva (no se muestra) | — |
| `km_cortes` | int[] | Cortes del filtro de kilometraje (task-022). En el panel, números separados por comas (se aceptan comas de miles). Se guardan enteros de 1 a 999,999, sin duplicados, ordenados, máximo 8. Texto inválido conserva el valor anterior con aviso; más de 8 guarda los más bajos con aviso. Vacío = filtro oculto. Se lee con `DLR_Catalogo_Query::km_cortes()`. | `[20000, 40000, 60000, 80000, 100000]` |

Acceso siempre con el helper `dlr_ajuste( 'whatsapp' )`, que aplica valores por defecto vacíos.

### 5.5 Consulta de años disponibles

Los años del filtro se obtienen con una consulta directa en cada carga (sin transient; la caché de página de LiteSpeed cubre producción):

`SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'dlr_anio' AND p.post_type = 'vehiculo' AND p.post_status = 'publish' ORDER BY pm.meta_value+0 DESC`

Función única: `DLR_Catalogo_Query::anios_disponibles()`, usada por el filtro y por la validación de `anio`.

### 5.6 Índices

Los índices nativos de `wp_postmeta` (`meta_key`) y `wp_posts` (`type_status_date`) bastan para el volumen esperado (cientos de vehículos). No se crean índices, vistas ni procedimientos almacenados.

### 5.7 Diagrama de relaciones

```
wp_posts (post_type = 'vehiculo')
 ├─< wp_postmeta        dlr_modelo, dlr_anio, dlr_precio, dlr_kilometraje, ...
 │                      dlr_galeria (N filas → wp_posts.ID de adjuntos)
 │                      _thumbnail_id (→ wp_posts.ID de adjunto)
 └─< wp_term_relationships >─ wp_term_taxonomy (taxonomy = 'marca') ── wp_terms

wp_options: dlr_ajustes (1 fila)
```

---

## 6. Contratos de API

El sitio se renderiza del lado del servidor. **No hay endpoints propios** (el de "Ver más" se eliminó en la task-021, ver 6.2). El filtro y la paginación funcionan con parámetros GET en la portada y no requieren API.

### 6.1 Parámetros GET de la portada

URL: `/?marca={slug}&anio={YYYY}&km={n}&pagina={n}`

| Parámetro | Tipo | Validación | Si es inválido |
|---|---|---|---|
| `marca` | string | `sanitize_title`; debe existir como término de `marca` | Se ignora |
| `anio` | int | Debe estar en `DLR_Catalogo_Query::anios_disponibles()` | Se ignora |
| `km` | int | Debe estar en `DLR_Catalogo_Query::km_cortes()`; filtra `dlr_kilometraje <= km` | Se ignora |
| `pagina` | int | Entero ≥ 1 | Se usa 1 |

- **Paginación numerada** (task-021, 01-oct-2026): `?pagina=3` muestra solo los vehículos 25 a 36. Al volver desde una ficha con "atrás" se regresa a la misma página de 12. Antes era acumulativa (`?pagina=3` pintaba los primeros 36), pero al volver el usuario aterrizaba arriba de todas las tarjetas acumuladas y se perdía.
- Debajo de la cuadrícula: `‹ Anterior 1 2 3 … 8 Siguiente ›` (`paginate_links()`, `template-parts/catalogo/paginacion.php`), dentro de `<nav aria-label="Paginación del inventario">`. Enlaces reales que conservan `marca` y `anio`; la página 1 apunta a `/` (sin `?pagina=1`) y todos terminan en `#inventario` para abrir en la cuadrícula. Llevan la clase `scroll-ignore`: sin ella, el JS de Kadence trata `/?pagina=n#inventario` como ancla de la página actual y no navega. Solo se muestra si hay más de una página.
- Si `pagina` es mayor que la última (enlace viejo), se muestra el estado vacío con su enlace a `/`.
- **Tamaño de bloque:** 12 vehículos. **(Sugerencia por defecto)**
- **Orden:** `post_date DESC`. **(Sugerencia por defecto)**
- Cuando hay `marca`, `anio`, `km` o `pagina` > 1, la portada emite `noindex, follow` (filtro nativo `wp_robots`) y un `<link rel="canonical" href="/">`, que emite WordPress de forma nativa (la portada es una página estática; no se agrega uno propio para no duplicarlo). Los vehículos se indexan por su propia URL y por el sitemap.

### 6.2 Endpoint del catálogo (eliminado)

`GET /wp-json/dlr/v1/catalogo` existió para el botón "Ver más" (task-013) y se eliminó en la task-021 al cambiar a paginación numerada: un endpoint público sin consumidor solo agrega superficie de ataque. Su código queda en el historial de git (commit `96d0643`). La numeración de esta sección se conserva para no romper referencias.

### 6.3 Enlaces de WhatsApp (contrato de URL)

Helper `dlr_whatsapp_url( string $mensaje ): string`:

```php
return 'https://wa.me/' . dlr_ajuste( 'whatsapp' ) . '?text=' . rawurlencode( $mensaje );
```

| Contexto | Mensaje |
|---|---|
| Ficha del vehículo | `Hola, me interesa el {Marca} {Modelo} {Año} que vi en su sitio.` + salto de línea + URL de la ficha |
| Botón flotante / encabezado | Valor de `mensaje_generico` |

- Todos los enlaces llevan `target="_blank" rel="noopener"`.
- Si `whatsapp` está vacío, los botones **no se renderizan** (en lugar de generar un enlace roto).

### 6.4 Endpoints que se desactivan

- `/wp-json/wp/v2/users` para usuarios no autenticados (evita la enumeración de usuarios), con 401. También cubre `?rest_route=/wp/v2/users`.
- Las otras vías que revelan el nombre de usuario (agregado en task-018, decisión del desarrollador del 01-oct-2026): archivos de autor (`/?author=N`, `/author/{usuario}/`) → 404; `author_name`/`author_url` fuera de la respuesta oEmbed; en los feeds, el autor es el nombre del sitio.
- XML-RPC (`xmlrpc_enabled` → `false` y `xmlrpc_methods` → vacío: el primero solo apaga los métodos con usuario y contraseña, y `pingback.ping` seguiría activo).

---

## 7. Autenticación y Seguridad

### 7.1 Autenticación

- Sitio público: los visitantes no inician sesión.
- Panel: login nativo de WordPress, servido **solo** en una ruta personalizada con WPS Hide Login.
  - En este documento la ruta se escribe como marcador: `/{ruta-login}/`. **La ruta real no se escribe en el repositorio** (el spec vive en Git). Se guarda en el gestor de contraseñas junto con las credenciales de Hostinger.
  - Elegir una ruta en español, corta y no obvia (evitar `/login/`, `/admin/`, `/acceso/`).
  - Con WPS Hide Login activo, `/wp-login.php` y `/wp-admin` sin sesión responden 404.
- Sin 2FA por ahora (decisión del desarrollador). Contraseñas fuertes obligatorias para todos los usuarios.
- No se usa el nombre de usuario `admin` en producción.
- La nueva URL de acceso se comunica al personal de la agencia en la guía de uso y en persona, nunca en el sitio público.

### 7.2 Roles y permisos

| Rol | Quién | Puede |
|---|---|---|
| Administrador | Desarrollador (y, a la entrega, una cuenta del cliente como dueño) | Todo. |
| `gestor_inventario` ("Gestor de inventario") | Personal de la agencia | Solo vehículos y marcas. |

Capacidades de `gestor_inventario` (se crean en la activación del plugin y se eliminan en `uninstall.php`):

```
read, upload_files,
edit_vehiculos, edit_others_vehiculos, edit_published_vehiculos, edit_private_vehiculos,
publish_vehiculos, read_private_vehiculos,
delete_vehiculos, delete_others_vehiculos, delete_published_vehiculos, delete_private_vehiculos,
manage_marcas
```

- Al rol `administrator` se le agregan las mismas capacidades.
- Para `gestor_inventario` se ocultan los menús Escritorio (los widgets), Entradas, Páginas, Comentarios y Herramientas. Al iniciar sesión se le redirige a `edit.php?post_type=vehiculo`.
- El gestor **no** puede editar el Aviso de Privacidad, los ajustes de la agencia, plugins, temas ni usuarios.
- **Fotos (decisión del desarrollador, 29-sep-2026):** WordPress exige `edit_posts` para editar o borrar adjuntos, y dárselo al gestor abriría Entradas, Comentarios y Herramientas. En su lugar, un filtro `map_meta_cap` en `class-rol-gestor.php` permite a quien tiene `edit_vehiculos` editar y borrar (`edit_post`/`delete_post`) los adjuntos **que subió** o los **adjuntos a un vehículo**. El logo y las imágenes de páginas siguen siendo solo del administrador.

### 7.3 Rutas

| Ruta | Acceso |
|---|---|
| `/`, `/autos/*`, `/aviso-de-privacidad/`, `/wp-sitemap.xml` | Público |
| `/{ruta-login}/` | Formulario de acceso (ruta personalizada, WPS Hide Login) |
| `/wp-admin/*` | Usuarios autenticados según su rol; sin sesión → 404 |
| `/wp-login.php` | 404 (bloqueado por WPS Hide Login) |
| `/wp-json/wp/v2/users` | Solo autenticados |
| `/author/*`, `/?author=N` | 404 (no hay páginas de autor) |

### 7.4 Consideraciones de seguridad

- **Escapar toda salida:** `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post` (para `post_content`). Sin excepciones.
- **Sanitizar toda entrada:** GET con `sanitize_title` / `absint`; ajustes con `sanitize_callback` en `register_setting`.
- **Consultas:** solo `WP_Query` o `$wpdb->prepare`. Nunca concatenar entradas en SQL.
- **Nonces:** la página de ajustes usa la Settings API, que los incluye. Si se agregan acciones de admin personalizadas, deben verificar nonce y capacidad.
- **Iframe del mapa:** solo se renderiza si la URL empieza con `https://www.google.com/maps/embed?` y se imprime con `esc_url`. Atributos: `loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Ubicación de la agencia"`.
- **Datos personales:** el sitio no recolecta datos (no hay formularios). El Aviso de Privacidad debe mencionar el iframe de Google Maps y el enlace a WhatsApp como servicios de terceros. El texto lo provee el cliente.
- `DISALLOW_FILE_EDIT` en producción; HTTPS forzado; archivos con permisos 644 y carpetas con 755.
- **Respaldos:** los respaldos automáticos de Hostinger (diarios o semanales según el plan) y un respaldo manual antes de cada despliegue.
- **Escaneo de malware:** se usa el escáner incluido en hPanel (Seguridad → Escáner de malware), revisado después de cada despliegue. No se instala un firewall en WordPress para no consumir los recursos limitados del hosting compartido.

---

## 8. Estrategia de Versionado con Git

Se implementa en la **primera task**, antes de escribir código de la aplicación.

### 8.1 Repositorio

- Durante el desarrollo, repositorio **solo local**, sin remoto. Al cerrar el proyecto se publicó en GitHub como portafolio, sin datos del cliente.
- Se versiona: `plugins/dlr-inventario`, `themes/dlr-kadence-child`, archivos de configuración de desarrollo, `scripts/` y `tasks/`.
- **No** se versiona: el core de WordPress, plugins y temas de terceros, uploads, bases de datos, `.env`, `vendor/`, `dist/` ni credenciales. Sí se versiona `.env.example`.

`.gitignore`:

```
.env
vendor/
dist/
.DS_Store
Thumbs.db
*.log
*.sql
*.zip
```

### 8.2 Ramas y flujo

| Rama | Propósito |
|---|---|
| `main` | Código en producción. Solo recibe merges desde `develop`. |
| `develop` | Integración diaria. Aquí se trabaja. |
| `feature/*`, `fix/*` (opcionales) | Para cambios grandes o experimentales; se mezclan a `develop`. |

- **Merge directo, sin Pull Requests** (proyecto de un solo desarrollador).
- Nombres de rama en minúsculas con guiones: `feature/filtro-marca-anio`, `fix/galeria-movil`.
- Merge a `main` **solo** para desplegar: `git checkout main && git merge --no-ff develop`.

### 8.3 Commits

[Conventional Commits](https://www.conventionalcommits.org/): tipo en inglés y descripción en **español**, en modo imperativo y sin punto final.

```
feat: registrar CPT vehiculo y taxonomía marca
feat(catalogo): agregar botón Ver más con endpoint REST
fix(galeria): corregir navegación con teclado en móvil
style: aplicar WPCS en class-ajustes.php
chore: configurar Docker Compose y scripts de setup
docs: actualizar versiones instaladas en README
```

Tipos permitidos: `feat`, `fix`, `style`, `refactor`, `chore`, `docs`, `perf`.

### 8.4 Cuándo hacer commit y tag

- **Commit al terminar cada task** de la lista de implementación, como mínimo. Se permiten commits intermedios.
- Antes del commit: `docker compose run --rm composer lint` sin errores.
- **Tags** en `main` después de cada despliegue:
  - `v0.1.0`: primer despliegue.
  - `v1.0.0`: entrega final.
  - `v1.0.x`: correcciones posteriores.

---

## 9. Plan de Pruebas

**Omitido por decisión del desarrollador** para esta fase. No se configuran PHPUnit, Playwright ni otras herramientas de prueba automatizada, y no se incluyen tasks de pruebas.

Queda como riesgo registrado en la sección 13. La verificación manual mínima del paso 7 del despliegue de cambios (4.7) se mantiene, porque forma parte del procedimiento de despliegue y no del plan de pruebas.

---

## 10. Convenciones de Desarrollo

### 10.1 Nombrado

| Artefacto | Convención | Ejemplo |
|---|---|---|
| Prefijo global | `dlr` | — |
| Funciones PHP | `dlr_` + snake_case en español | `dlr_formato_precio()` |
| Clases PHP | `DLR_` + Pascal_Snake (estilo WP) | `DLR_Catalogo_Query` |
| Archivos de clase | `class-` + kebab-case | `class-catalogo-query.php` |
| Hooks propios | `dlr_` + snake_case | `do_action( 'dlr_antes_de_tarjeta', $post_id )` |
| Meta keys | `dlr_` + snake_case (privadas con `_dlr_`) | `dlr_kilometraje`, `_dlr_slug_fijo` |
| Opciones | `dlr_` | `dlr_ajustes` |
| Text domain | `dlr` | `__( 'Ver más', 'dlr' )` |
| Handles de assets | `dlr-` + kebab-case | `dlr-catalogo` |
| Clases CSS | BEM con prefijo `dlr-` | `.dlr-tarjeta`, `.dlr-tarjeta__precio`, `.dlr-tarjeta--destacada` |
| Variables CSS | `--dlr-` | `--dlr-color-texto` |
| JS | camelCase; archivos kebab-case; sin variables globales (IIFE o módulo) | `cargarMas()` |
| Constantes del plugin | `DLR_` mayúsculas | `DLR_VERSION`, `DLR_PATH`, `DLR_URL` |

- Idioma del código: identificadores en **español sin acentos ni ñ** (`anio`, no `año`). Comentarios en español.
- Todas las cadenas visibles se envuelven en funciones de traducción con text domain `dlr`, aunque el sitio sea solo en español.

### 10.2 Formato y linting

- **PHP:** WordPress Coding Standards (`WordPress` ruleset) vía PHPCS. `phpcs.xml.dist` apunta a `plugins/dlr-inventario` y `themes/dlr-kadence-child`, con `minimum_supported_wp_version` 6.8, `testVersion` 8.2- y prefijos permitidos `dlr`, `DLR`.
- Scripts de Composer: `"lint": "phpcs"` y `"lint:fix": "phpcbf"`, ejecutados siempre en el contenedor `composer` (4.6).
- **`.editorconfig`:** tabs en PHP (WPCS), 2 espacios en JS, CSS, JSON y YAML, UTF-8, LF, línea final.
- **Cero errores de PHPCS** antes de cada commit.

### 10.3 Formatos de presentación

| Dato | Helper | Salida |
|---|---|---|
| Precio | `dlr_formato_precio( 1250000 )` | `$1,250,000 MXN` |
| Precio sin moneda | `dlr_formato_precio( 1250000, false )` | `$1,250,000` (la tarjeta y la ficha imprimen "MXN" aparte, más chico) |
| Kilometraje | `dlr_formato_km( 35000 )` | `35,000 km` |
| Transmisión y combustible | `dlr_etiqueta( 'dlr_transmision', 'automatica' )` | `Automática` |

Implementación: `number_format( $n, 0, '.', ',' )`. Si un campo opcional está vacío, **su fila no se renderiza** (nunca mostrar "—" ni campos vacíos).

### 10.4 Manejo de errores

- El frontend **nunca** debe mostrar errores PHP ni romperse por un dato faltante. Cada plantilla valida la presencia de datos antes de imprimirlos.
- Si Meta Box está desactivado: aviso en el panel (`admin_notices`) para administradores. El frontend sigue funcionando porque lee con `get_post_meta`.
- Funciones que pueden fallar devuelven `WP_Error` (dentro del plugin) o valores vacíos seguros (en helpers de presentación).
- REST: errores como `WP_Error` con código `dlr_*` y `status`.

### 10.5 Logging

```php
function dlr_log( string $mensaje, array $contexto = array() ): void {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        error_log( '[dlr] ' . $mensaje . ( $contexto ? ' ' . wp_json_encode( $contexto ) : '' ) );
    }
}
```

- Solo se registran errores inesperados (fallos de consulta, datos corruptos). No se registra tráfico normal.
- En producción, `WP_DEBUG_LOG` es `false`, así que no se escribe log.
- Log local: `docker compose exec wordpress tail -f wp-content/debug.log`.

### 10.6 Validación de entradas

- Panel: la validación la da Meta Box (`required`, `min`, `max`) **más** la validación del servidor al publicar (5.3), porque la del navegador se puede saltar.
- Frontend: parámetros GET y REST validados según 6.1 y 6.2. Valores inválidos se ignoran; no se muestran errores al visitante.

### 10.7 Assets

- Se encolan **solo donde se usan**: `catalogo.css/js` en `is_front_page()`, `vehiculo.css` y `galeria.js` en `is_singular( 'vehiculo' )`. `base.css` y `whatsapp.css` en todo el sitio.
- Versión de assets = `DLR_VERSION` (o `filemtime` si `SCRIPT_DEBUG` está activo).
- JS con `defer` (`wp_enqueue_script( ..., array( 'strategy' => 'defer', 'in_footer' => true ) )`).

### 10.8 Diseño y maquetación (reglas para el implementador)

- **Paleta del diseño aprobado** (task-024, 07-oct-2026) en la paleta global de Kadence (Customizer → Colors), para cambiar la marca sin tocar código. El CSS propio usa variables `--dlr-*` que apuntan a las ranuras de Kadence (`var(--global-palette1)` a `9`); los colores que no son de marca (títulos del pie, verde de WhatsApp, Facebook) son variables fijas en `base.css`.
  - Acento `#076BE3`, acento hover `#141414`, texto `#141414`, encabezado y pie `#1D1D20`, texto secundario `#5C5B57`, texto terciario `#6F6E6A`, bordes `#EBE9E4`, fondo del sitio `#F5F4F1`, superficie (tarjetas) `#FFFFFF`. Correspondencia de ranuras en `README.md`.
  - Breakpoints: tablet desde 640 px y desktop desde 1024 px (mobile first). Márgenes de página 16 / 32 / 56 px. Contenedor máximo de 1280 px.
- **Encabezado** (Kadence Header Builder): fondo `#1D1D20` (palette4), logo PNG transparente con letras blancas (solo sobre fondo oscuro; 48 / 42 / 34 px de alto) a la izquierda y la navegación de Kadence a la derecha con el menú "Principal" (ubicaciones `primary` y `mobile`): "Inicio" y la página asignada en Ajustes → Privacidad, como elementos de tipo página (si cambia su slug, el enlace se actualiza). Sin menú asignado, Kadence listaría todas las páginas publicadas (task-023). **Sin botón de WhatsApp en el encabezado**: el botón flotante ya cubre el contacto (decisión del desarrollador, 30-sep-2026). El shortcode `[dlr_whatsapp_boton variante="header"]` sigue disponible. Enlaces del menú como píldoras; la página actual con píldora clara (texto blanco en negritas en móvil). **En tablet y móvil (encabezado móvil de Kadence, hasta 1024 px) no hay hamburguesa:** el menú va en línea junto al logo (dos enlaces).
- **Botón flotante de WhatsApp** en todo el sitio (`wp_footer`): esquina inferior derecha, circular de 56 px (60 px en desktop), verde `#128C7E` con ícono blanco (el `#25D366` del diseño da 1.98:1 y no cumple 3:1; decisión del desarrollador, 07-oct-2026), `aria-label="Contactar por WhatsApp"`, respetando `env(safe-area-inset-bottom)`.
- **Pie** (Kadence Footer Builder): widgets HTML con `[dlr_contacto]` (dirección, teléfono, horario), `[dlr_redes]` (solo redes con URL), `[dlr_mapa]` y, en la línea del copyright, `{copyright} {year} {site-title}[dlr_aviso_privacidad]`. El shortcode devuelve " · " más el enlace de `get_the_privacy_policy_link()` (página asignada en Ajustes → Privacidad), o nada si no hay página asignada y publicada: sin URLs fijas (task-023). Kadence ejecuta `do_shortcode()` sobre el HTML del pie. Fondo `#1D1D20`; columnas 1 (móvil), 2 con el mapa a todo el ancho (tablet) y `1fr 0.6fr 1.3fr` (desktop). Las redes son cuadros con el color de cada una (modificador `dlr-redes__enlace--{red}`) y el mapa lleva el botón "Abrir en Maps ↗" a una búsqueda de Google Maps con la dirección de Ajustes.
- **Portada** (`front-page.php`): contenido de la página "Inicio" (presentación de la agencia, editable con Gutenberg por el administrador), después el filtro, la cuadrícula y la paginación numerada (6.1).
- **Cuadrícula:** 1 columna < 640 px, 2 columnas de 640 a 1023 px, 3 columnas ≥ 1024 px. Contenedor máximo de 1280 px.
- **Tarjeta** (diseño aprobado, task-025): tarjeta blanca con borde y radio de 16 px; imagen 3:2 (`dlr-tarjeta`), marca y modelo, año y kilometraje como chips con ícono (`.dlr-chip`), y una fila final con el precio + "MXN" en tamaño menor y un círculo de acento con flecha (decorativo). Se eleva al pasar el cursor (solo puntero fino y sin "reducir movimiento"). Todo el `<article>` es clicable mediante un `<a>` en el título con pseudo-elemento que cubre la tarjeta (sin `<a>` anidados).
- **Filtro:** caja blanca; cada `<select>` con ícono a la izquierda y chevron a la derecha (apilados en móvil, 2 columnas en tablet, en línea en desktop); hasta tres `<select>` ("Todas las marcas", "Todos los años" y, si hay cortes en Ajustes, "Cualquier kilometraje" con opciones "Hasta 40,000 km") dentro de un `<form method="get">`. Botón "Filtrar", visible solo sin JavaScript; con JavaScript, el formulario se envía al cambiar un `<select>`. Enlace "Limpiar filtros" a `/`, visible solo si hay filtros activos. Solo se listan marcas y años con vehículos publicados.
- **Estado vacío:** "No encontramos vehículos con esos filtros." + enlace "Ver todo el inventario".
- **Ficha:** enlace "← Volver al catálogo" arriba (a `/`, o a la URL del catálogo con filtros si `document.referrer` es del mismo sitio). Después (diseño aprobado, task-026) la galería y, a su lado en desktop (columnas 1.7fr / 1fr) o debajo en tablet (2 columnas) y móvil (apilado), una tarjeta de resumen —título (marca, modelo, versión), año y kilometraje como chips, precio con "MXN" aparte y el botón "Contactar por WhatsApp" a todo el ancho— y la tarjeta de especificaciones (filas con ícono). Al final, a todo el ancho, la descripción y el equipamiento (cuadrícula de 1 / 2 / 3 columnas con palomitas). **Sin barra fija de WhatsApp en móvil:** el botón va en el resumen y el flotante genérico también se ve en la ficha (decisión del desarrollador, 07-oct-2026).
- **Galería** (`galeria.js`, sin librerías): imagen principal grande, flechas anterior/siguiente, tira de miniaturas con `scroll-snap`, soporte de teclado (← →) y deslizamiento táctil. La primera imagen es la foto principal y después `dlr_galeria` en su orden. Contador "3 / 12". Proporción de la foto principal 4:3 (desktop y móvil) y 16:10 (tablet); miniaturas de 120 / 104 / 76 px, con opacidad 0.45 salvo la activa.
- **404 en `/autos/*`:** "Este vehículo ya no está disponible." + botón al catálogo + botón de WhatsApp genérico. Código HTTP 404.
- **Accesibilidad:** contraste AA, foco visible, `alt` en toda imagen. Si el `alt` del adjunto está vacío, se genera `"{Marca} {Modelo} {Año} – foto {n}"`.

### 10.9 Tamaños de imagen

Registrados en `functions.php` del child theme:

| Nombre | Tamaño | Recorte | Uso |
|---|---|---|---|
| `dlr-tarjeta` | 800 × 533 | Sí (3:2) | Tarjeta del catálogo |
| `dlr-ficha` | 1600 × 1067 | No | Imagen grande de la galería |
| `dlr-miniatura` | 240 × 160 | Sí | Miniaturas de la galería |

Siempre usar `wp_get_attachment_image()` para obtener `srcset`, `sizes` y `loading="lazy"`. La imagen principal de la ficha lleva `loading="eager" fetchpriority="high"`, igual que las 3 primeras tarjetas de la portada.

---

## 11. Dependencias y Librerías

### 11.1 Producción (instalar desde el panel, wordpress.org)

| Paquete | Tipo | Configuración clave |
|---|---|---|
| Kadence | Tema padre | Solo como padre de `dlr-kadence-child`. |
| Meta Box | Plugin | Sin configuración; los campos están en código. |
| LiteSpeed Cache | Plugin | Ver 12.2. **Solo producción.** |
| WPS Hide Login | Plugin | Ruta de login `/{ruta-login}/`. Ver 7.1. **Solo producción.** |

**No instalar** otros plugins sin actualizar este documento. Prohibido explícitamente: WooCommerce, page builders (Elementor, etc.), plugins de sliders o galerías, plugins de WhatsApp y plugins de formularios.

### 11.2 Desarrollo

`composer.json`:

```json
{
  "name": "dealership/web",
  "require-dev": {
    "squizlabs/php_codesniffer": "^3.10",
    "wp-coding-standards/wpcs": "^3.1",
    "dealerdirect/phpcodesniffer-composer-installer": "^1.0"
  },
  "scripts": {
    "lint": "phpcs",
    "lint:fix": "phpcbf"
  },
  "config": {
    "allow-plugins": { "dealerdirect/phpcodesniffer-composer-installer": true }
  }
}
```

Se instalan y ejecutan **solo dentro del contenedor `composer`** (`docker compose run --rm composer install`). La carpeta `vendor/` queda en el repo local, pero está en `.gitignore`.

Imágenes Docker del ambiente: ver 2.2 y 4.4. No hay `package.json` ni dependencias de Node.

### 11.3 Frontend

Ninguna dependencia de JavaScript ni CSS de terceros.

---

## 12. Consideraciones No Funcionales

### 12.1 Rendimiento (metas)

| Métrica | Meta |
|---|---|
| Carga de la portada en móvil (4G) | < 3 s (métrica del PRD) |
| LCP (PageSpeed Insights, móvil) | < 2.5 s |
| Peso inicial de la portada | < 1.5 MB |
| Consultas SQL por página (sin caché) | < 40 |
| Tiempo para publicar un vehículo | < 10 minutos (métrica del PRD) |

### 12.2 Caché y optimización (LiteSpeed Cache, producción)

- Caché de página: activado. TTL público 604800 s.
- Purga automática al publicar o actualizar: **Todas las páginas**, **Portada** y **Página de inicio**, para que la portada refleje de inmediato altas, bajas y cambios de precio.
- Optimización de imágenes (QUIC.cloud): conversión a WebP y reemplazo automático.
- CSS/JS: minificar sí; **combinar no**. Probar "Retrasar JS" y desactivarlo si rompe `catalogo.js` o `galeria.js`.
- **Excluir de la caché** la ruta `/{ruta-login}/` (LiteSpeed Cache → Excluir → No cachear URIs) y verificar que el formulario de acceso nunca se sirva desde caché.
- Lazy load de imágenes de LiteSpeed: **desactivado** (WordPress ya lo hace de forma nativa y se evita duplicar), excepto el lazy load de iframes (mapa).
- WordPress reduce automáticamente las imágenes mayores a 2560 px (`big_image_size_threshold` por defecto); se conserva ese valor.
- Indicación al personal: subir fotos horizontales JPG de 2000–2560 px de ancho.

### 12.3 SEO (nativo, sin plugin)

Todo vive en `class-seo.php`:

- **Título:** el nativo de WordPress (`add_theme_support( 'title-tag' )`, ya activo en Kadence). En fichas queda `{Marca} {Modelo} {Versión} {Año} – {Nombre del sitio}`. Separador cambiado a `|` con el filtro `document_title_separator`.
- **Meta descripción** (`wp_head`):
  - Ficha: `"{Marca} {Modelo} {Versión} {Año} seminuevo, {km} km. Precio: {precio}. Contáctanos por WhatsApp."`
  - Portada: el extracto de la página "Inicio" o, si está vacío, la descripción del sitio. `class-seo.php` activa el extracto en las páginas (`add_post_type_support`), que WordPress no trae por defecto.
- **Open Graph** (`wp_head`), para la vista previa al compartir por WhatsApp o redes: `og:title`, `og:description`, `og:url`, `og:type` (`website` en portada, `article` en ficha), `og:locale` (`es_MX`), `og:site_name`, `og:image` (foto principal en ficha, tamaño `dlr-ficha`; en portada, el logo o una imagen definida en ajustes).
- **Canonical:** WordPress lo emite de forma nativa en las fichas y en la portada (también con parámetros, apuntando a `/`). No se emite uno propio (6.1).
- **Robots:** filtro `wp_robots` para `noindex, follow` en portada con filtros o `pagina` > 1.
- **Sitemap nativo** (`/wp-sitemap.xml`):
  - Incluye `vehiculo` (solo publicados) y páginas.
  - Excluye el proveedor de usuarios (`wp_sitemaps_add_provider` → `false` para `users`).
  - La taxonomía `marca` no aparece porque no es pública.
  - Al pasar un vehículo a borrador o papelera sale del sitemap automáticamente.
- Search Console **no** se integra (fuera de alcance según el PRD).

### 12.4 Paginación y escalabilidad

- Páginas de 12 con paginación numerada (6.1). Cada página consulta y pinta siempre 12 vehículos, sin importar el tamaño del inventario: no hace falta límite de páginas.
- El volumen esperado (decenas a pocos cientos de vehículos) no requiere caché de objetos ni CDN adicional. Si el plan de Hostinger ofrece Object Cache (Redis/Memcached) sin costo, puede activarse en LiteSpeed sin cambios de código.

---

## 13. Preguntas Técnicas Abiertas

1. **Número máximo de vehículos** (PRD 8-1). Afecta el límite de 50 bloques y la meta de rendimiento.
2. **"Función de tienda"** (PRD 8-2). Descartada: se usa un CPT sin WooCommerce.
3. **Lista final de campos del vehículo.** La tabla 5.3 es una propuesta; confirmarla con el cliente antes de capturar inventario.
4. **Número de WhatsApp** (formato `52` + 10 dígitos), teléfono, dirección, horario, redes activas y enlace de Google Maps.
5. **Logo, paleta y tipografía del cliente.** Mientras tanto, paleta neutra.
6. **Texto de presentación de la agencia** para la portada.
7. **Texto del Aviso de Privacidad**: lo provee el cliente o su asesor legal. Debe mencionar Google Maps y WhatsApp como servicios de terceros.
8. **Plan de Hostinger** (Premium o Business). Afecta la frecuencia de respaldos automáticos y la disponibilidad de Object Cache.
9. **Pruebas omitidas.** La regla del proyecto recomienda pruebas de seguridad explícitas (acceso por rol, rechazo de parámetros maliciosos en el filtro y la paginación). Se sugiere reconsiderar al menos una verificación manual de seguridad antes de la entrega final.
10. **Quién administra la cuenta de Hostinger** después de la entrega y quién aplica actualizaciones de WordPress y plugins (mantenimiento no cotizado).
11. **Comunicar la ruta de login** al personal de la agencia e incluirla en la guía de uso.
12. **Decisiones por defecto a confirmar:** WordPress 6.8+ y PHP 8.2 (etiquetas de imagen Docker), MariaDB 11.4 en local, puerto 8080, orden por fecha de publicación y bloques de 12. (La tipografía ya no es decisión por defecto: Instrument Sans del diseño aprobado.)
