# Dealer Demo — catálogo WordPress para agencias de autos

Sitio de catálogo para una agencia de autos semi nuevos de lujo (México, español, precios
en MXN). Sin carrito ni pagos: cada vehículo lleva a una conversación de **WhatsApp** con
el mensaje ya escrito.

Proyecto desarrollado para un cliente que no llegó a producción; se publica como
portafolio y base reutilizable. Estado y decisiones en [`docs/bitacora.md`](docs/bitacora.md).

## Funciones

- **Catálogo:** filtro por marca, año y kilometraje, cuadrícula responsiva y paginación
  numerada que conserva los filtros.
- **Ficha del vehículo** (`/autos/{marca}-{modelo}-{anio}/`): galería con scroll-snap,
  miniaturas, teclado y táctil; especificaciones, equipamiento y botón de WhatsApp.
- **Panel para el personal:** captura en una sola pantalla, título y slug automáticos,
  validación al publicar (regresa a borrador y avisa qué falta) y un rol
  `gestor_inventario` que solo ve Vehículos y Medios.
- **Ajustes de la agencia:** WhatsApp, contacto, redes y mapa en una sola página; los
  elementos sin dato no se muestran.
- **SEO nativo:** títulos, meta descripción, Open Graph, `noindex` en vistas filtradas y
  sitemap, sin plugins de SEO.
- **Seguridad:** sin enumeración de usuarios (REST, autor, oEmbed, feeds), XML-RPC sin
  métodos y salida siempre escapada.

## Stack y arquitectura

- **WordPress 6.8 + PHP 8.2**, tema padre **Kadence** y **Meta Box** (solo para capturar
  en el panel; el frontend funciona sin él).
- **Plugin `plugins/dlr-inventario/`** (datos y lógica): CPT `vehiculo`, taxonomía
  `marca`, campos, rol, ajustes, shortcodes, SEO y seguridad.
- **Child theme `themes/dlr-kadence-child/`** (presentación): plantillas, CSS y JS vanilla
  sin build step ni librerías.
- **Docker** para todo el entorno: en el host solo hacen falta Docker y Git.
- **PHPCS** con WordPress Coding Standards.

## Qué demuestra este proyecto

- **Separación estricta datos/presentación:** el plugin registra y consulta los datos; el
  child theme solo pinta. El tema nunca hace consultas propias y Kadence (tema padre) no
  se modifica: encabezado, pie y paleta se configuran en su Customizer.
- **Una sola fuente de verdad por pieza:** `DLR_Catalogo_Query` arma todos los argumentos
  de `WP_Query` (portada, filtro y años disponibles); una sola plantilla de tarjeta; los
  ajustes de la agencia en una sola opción leída con `dlr_ajuste()`.
- **Sin dependencia del plugin de captura:** los campos se leen con `get_post_meta()`, así
  que el sitio sigue funcionando con Meta Box desactivado.
- **Capacidades propias:** el CPT usa `capability_type` y `map_meta_cap`, y el rol
  `gestor_inventario` puede capturar inventario sin tocar el resto del sitio.
- **Reglas de negocio en hooks:** título y slug se generan al guardar (el slug se fija al
  primer publish para no romper enlaces) y la validación regresa a borrador lo que esté
  incompleto.
- **Seguridad por defecto:** toda salida escapada, toda entrada sanitizada, filtros
  validados contra listas permitidas y superficie reducida (REST de usuarios, archivos de
  autor, XML-RPC).
- **Frontend ligero:** CSS y JS vanilla sin build step ni jQuery, encolados solo donde se
  usan; galería con scroll-snap, teclado y táctil; paginación que conserva filtros.
- **Entorno reproducible:** todo corre en Docker; `make setup` deja el sitio configurado y
  con datos demo desde cero, y `make lint` aplica WordPress Coding Standards.
- **Proceso documentado:** PRD, Tech Spec, 26 tasks con sus cambios durante la ejecución
  y un registro de errores resueltos (`DEVNOTES.md`).

## Arranque rápido

Requisitos: Docker (Engine 24+ con Compose v2), Git y `make`.

```sh
cp .env.example .env   # en Linux, ajustar UID/GID con id -u / id -g
make up                # levanta WordPress y MariaDB
make setup             # instala WordPress, Kadence y Meta Box, y siembra 14 vehículos demo
```

- Sitio: http://localhost:8080
- Panel: http://localhost:8080/wp-admin (`dev` / `dev`, definidos en `.env`)

`make setup` es idempotente y la primera vez tarda un par de minutos (genera las fotos de
marcador).

## Comandos

`make help` lista todos. Los principales:

| Comando | Qué hace |
|---|---|
| `make up` / `make down` | Levanta / detiene el entorno (los datos se conservan) |
| `make setup` | Instala y configura WordPress (idempotente) |
| `make wp ARGS="plugin list"` | Cualquier comando de WP-CLI |
| `make install` | Instala PHPCS + WPCS |
| `make lint` / `make lint-fix` | Revisa / corrige el estilo de PHP |
| `make logs` | `debug.log` de WordPress en vivo |
| `make db-export` / `make db-import FILE=...` | Respalda / restaura la BD en `backups/` |
| `make dist` | Genera `dist/` con el plugin y el child theme listos para subir |
| `make reset` | Borra contenedores, BD y WordPress local (pide confirmación) |

## Estructura

```
├── plugins/dlr-inventario/      # plugin: datos y lógica
├── themes/dlr-kadence-child/    # child theme: presentación
├── scripts/                     # setup local, configuración de Kadence y empaquetado
├── docs/                        # bitácora y configuración de Kadence
├── tasks/                       # PRD, Tech Spec y las 26 tasks del desarrollo
├── backups/                     # dumps locales (fuera de git)
├── docker-compose.yml
├── Makefile
└── LICENSE
```

## Documentación

- [`tasks/prd-sitio-web-dealership-autos-lujo.md`](tasks/prd-sitio-web-dealership-autos-lujo.md): requerimientos y alcance.
- [`tasks/tech-spec-sitio-web-dealership-autos-lujo.md`](tasks/tech-spec-sitio-web-dealership-autos-lujo.md): decisiones técnicas.
- [`tasks/README.md`](tasks/README.md): índice de tasks con estado y dependencias.
- [`docs/bitacora.md`](docs/bitacora.md): estado al cierre y decisiones que difieren del spec.
- [`docs/configuracion-kadence.md`](docs/configuracion-kadence.md): paleta, tipografía, encabezado y pie.
- [`DEVNOTES.md`](DEVNOTES.md): errores encontrados y cómo se resolvieron.

## Despliegue

Pensado para hosting compartido: `make dist` y subir `dist/dlr-inventario/` y
`dist/dlr-kadence-child/` por SFTP. Procedimiento en el Tech Spec §4.7 y la task-019.

## Licencia

[GPL-2.0-or-later](LICENSE), la misma licencia de WordPress.
