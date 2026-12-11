# Bitácora del proyecto

Contexto para retomar el trabajo. El detalle de cada task está en su archivo
(`tasks/task-NNN-*.md`, sección "Cambios aplicados durante la ejecución") y los errores
resueltos en `DEVNOTES.md`.

## Estado al cierre

El proyecto se desarrolló para una agencia y **no llegó a producción**: el cliente dejó de
responder antes del despliegue. Se publicó como proyecto de portafolio y base reutilizable,
con el nombre genérico **Dealer Demo**.

**24 de 26 tasks `done`**: 001–018 y 021–026 (las 021 a 026 se agregaron después del plan
original). Índice y dependencias en `tasks/README.md`.

| Sin ejecutar | Qué hace | Depende de |
|---|---|---|
| **019** Despliegue a Hostinger | SFTP de `dist/`, configuración manual del Customizer (ver `docs/configuracion-kadence.md`) | — |
| **020** Verificación manual final | Funcionalidad, rendimiento, accesibilidad, seguridad | 019 |

Si se retoma con un cliente: cambiar el nombre del sitio, la paleta y el logo
(`docs/configuracion-kadence.md`), capturar los Ajustes de la agencia y seguir con
**019 → 020**. El tag `v0.1.0` va en `main` con el primer despliegue (Tech Spec 8.4).

## Qué funciona

- **Panel:** menú Vehículos con captura en una sola pantalla (Meta Box), título y slug
  automáticos, validación al publicar (regresa a borrador y avisa qué falta), rol
  `gestor_inventario` (solo Vehículos y Medios), página **Ajustes → Ajustes
  de la agencia** (WhatsApp, contacto, mapa, redes; solo administrador).
- **Portada:** presentación (página "Inicio", vacía), filtro autoenviable por marca,
  año y kilometraje (task-022; **apagado**, ver abajo), cuadrícula 1/2/3
  columnas, estado vacío y paginación numerada de 12 por página (task-021; reemplazó al
  "Ver más" acumulativo y a su endpoint REST).
- **Ficha `/autos/{marca}-{modelo}-{anio}/`:** "← Volver al catálogo" (conserva filtros),
  galería con scroll-snap, flechas, miniaturas, contador, teclado y táctil; datos,
  resumen con precio y botón de WhatsApp junto a la galería (desktop) o debajo, especificaciones
  con íconos, descripción y equipamiento (task-026; sin barra fija en móvil).
- **SEO:** título con `|`, meta descripción y Open Graph en ficha y portada, `noindex,
  follow` en la portada filtrada, sitemap sin usuarios, 404 con mensaje especial en
  `/autos/*`. La portada no tiene descripción hasta capturar el extracto de "Inicio" o la
  descripción del sitio. Su `og:image` es el logo del sitio.
- **Seguridad:** `/wp-json/wp/v2/users` con 401 sin sesión; archivos de autor con 404;
  oEmbed y feeds sin nombre de usuario; XML-RPC sin métodos; sin versión de WordPress.
- **Todo el sitio:** botón flotante de WhatsApp, pie con `[dlr_contacto]`, `[dlr_redes]`,
  `[dlr_mapa]` (con "Abrir en Maps") y `[dlr_aviso_privacidad]`. Encabezado oscuro de
  Kadence con el logo y el menú "Principal" ("Inicio" / "Aviso de Privacidad") como
  píldoras, en línea también en tablet y móvil (task-024).
- **Aviso de Privacidad:** la página asignada en Ajustes → Privacidad, con un borrador
  provisional y sus `[CORCHETES]` visibles. Solo el administrador la edita
  (Páginas → Aviso de Privacidad) y las revisiones guardan el historial. **No** usar el
  botón "Crear" de Ajustes → Privacidad: genera la plantilla genérica de WordPress
  (RGPD europeo) y la asigna como página de privacidad.

## Decisiones que difieren del Tech Spec o de las tasks

- **Repositorio en GitHub** al cierre del proyecto: durante el desarrollo fue solo local,
  sin remoto (Tech Spec 8.1).
- **Filtro de kilometraje apagado:** el código se queda (task-022) y el campo "Filtro de
  kilometraje" (Ajustes → Ajustes de la agencia → Catálogo) va vacío. Para activarlo, el
  administrador captura los cortes (ej. `20000, 40000, 60000, 80000, 100000`); vaciarlo lo
  vuelve a ocultar.
- **Sin botón de WhatsApp en el encabezado**: basta el flotante (Tech Spec 10.8 actualizado).
- Los `href` de WhatsApp se imprimen con `esc_attr()`, no `esc_url()`: `esc_url()` borra el
  `%0A` del mensaje de la ficha (DEVNOTES).
- Botones de WhatsApp con texto en color acento (azul `#076BE3`); el flotante en verde
  `#128C7E`, no el `#25D366` del diseño: el ícono blanco sobre `#25D366` no cumple 3:1.
- **Logo solo sobre fondo oscuro:** el diseño usa un PNG con letras blancas. Sobre fondo
  claro hace falta una versión oscura.
- **Diseño aprobado** (tasks 024 a 026): exportación de Claude Design en `tasks/diseno/`,
  fuera de git (incluye el logo, que no es de este repositorio).
- `dlr_ajuste( $clave, $por_defecto )`: el parámetro no se llama `$default` (PHPCS).
- La portada tiene un `<h1>` oculto con el nombre del sitio (Kadence lo imprime como `<p>`).
- Sin canonical propio en la portada filtrada: WordPress ya lo emite a `/` (Tech Spec 6.1).

## Datos del ambiente local

- Usuario: `dev`/`dev` (administrador). Para probar el rol `gestor_inventario`, crear uno
  con `make wp ARGS="user create prueba prueba@example.com --role=gestor_inventario --user_pass=prueba"`.
- `make setup` siembra 7 marcas y 14 vehículos ficticios con fotos grises de marcador
  (generadas con GD), así que la portada tiene 2 páginas.
- Los Ajustes de la agencia quedan vacíos: sin WhatsApp no se muestran sus botones.

## Notas para quien retome

- **Flujo de cada task** (`tasks/prompt-tasks.md`): preguntar el estado antes de empezar,
  seguir la task al pie de la letra, registrar errores en `DEVNOTES.md`, y al cerrar: lint
  en cero, commit (Conventional Commits en español), marcar `done` en la task y en
  `tasks/README.md`, proponer la siguiente.
- Sin navegador para el agente, las pruebas se hacen con `curl` y WP-CLI; lo visual y el
  JavaScript se revisan en el navegador.
- Para probar el panel sin navegador: iniciar sesión con `curl` (cookie jar) y enviar
  los formularios reales con su nonce; así se probaron Ajustes y el guardado de vehículos.
