# Task 014: Ficha individual del vehículo

## Estado
done

## Descripción
Maquetar `single-vehiculo.php`: la página propia de cada vehículo, con su enlace
único e indexable. Incluye el enlace "Volver al catálogo", la imagen principal, el
título, las especificaciones, el equipamiento, la descripción y el botón "Contactar
por WhatsApp" con el mensaje precargado.

La galería navegable se implementa en task-015; en esta task basta mostrar la
imagen principal en grande.

## Dependencias
- task-009 (los ajustes: el número de WhatsApp)
- task-011 (base del child theme)
- task-006 (título y slug automáticos)

## Contexto relevante
- Tech Spec, sección 10.8, viñeta "Ficha" (orden exacto de los elementos)
- Tech Spec, sección 6.3 "Enlaces de WhatsApp" (mensaje de la ficha, `target`/`rel`, qué hacer si no hay número)
- Tech Spec, sección 10.3 (formatos; los campos vacíos **no** se renderizan)
- Tech Spec, sección 10.9 (imagen principal con `loading="eager"` y `fetchpriority="high"`)
- Tech Spec, sección 7.4 (escapar toda salida; `wp_kses_post` para `post_content`)
- PRD, requerimientos 12 a 18

## Instrucciones

1. **Crear `themes/dlr-kadence-child/single-vehiculo.php`** con `get_header()` y
   `get_footer()` de Kadence, y este orden exacto (Tech Spec 10.8, viñeta "Ficha"):
   1. Enlace "← Volver al catálogo"
   2. Galería (en esta task: solo la imagen principal grande)
   3. Título: marca, modelo y versión
   4. Año, precio y kilometraje
   5. Tabla de especificaciones
   6. Lista de equipamiento
   7. Descripción (`post_content`)
   8. Botón "Contactar por WhatsApp"

2. **Enlace "← Volver al catálogo"** (Tech Spec 10.8 y PRD 15):
   - Apunta a `/` por defecto.
   - Si `document.referrer` es del mismo sitio, apunta a la URL del catálogo con los
     filtros que traía. Implementarlo con unas líneas de JavaScript en `galeria.js`
     (task-015) o inline; si se deja para después, anotarlo en `DEVNOTES.md`.
   - El botón "atrás" del navegador también debe regresar al catálogo: no requiere
     código, pero hay que verificarlo (PRD 15).

3. **Crear `template-parts/vehiculo/especificaciones.php`**:
   - Tabla o lista de definición con: Año, Kilometraje, Precio, Color, Transmisión,
     Combustible.
   - Formatear con `dlr_formato_precio()`, `dlr_formato_km()` y `dlr_etiqueta()` de
     task-008.
   - **Regla obligatoria (Tech Spec 10.3):** si un campo opcional está vacío, **su
     fila no se renderiza**. Nunca mostrar "—" ni una fila vacía.
   - El equipamiento (`dlr_galeria` no; `dlr_equipamiento`) se lee como array:
     `get_post_meta( $id, 'dlr_equipamiento', true )` devuelve el array serializado.
     Renderizarlo como `<ul>` solo si tiene elementos.
   - Leer **siempre con `get_post_meta()`**, nunca con `rwmb_meta()` (Tech Spec 3.3).

4. **Crear `template-parts/vehiculo/cta-whatsapp.php`** (Tech Spec 6.3 y PRD 16-17):
   - Botón "Contactar por WhatsApp" cuyo `href` sale de
     `dlr_whatsapp_url( dlr_mensaje_whatsapp_vehiculo( get_the_ID() ) )` (task-008).
   - El mensaje precargado es:
     ```
     Hola, me interesa el {Marca} {Modelo} {Año} que vi en su sitio.
     {URL de la ficha}
     ```
   - Atributos obligatorios: `target="_blank" rel="noopener"` (Tech Spec 6.3).
   - **Si `dlr_ajuste('whatsapp')` está vacío, el botón no se renderiza** — nunca
     generar un enlace roto (Tech Spec 6.3, última viñeta).
   - En **móvil** este botón es una **barra fija inferior**, y el botón flotante
     genérico se oculta en esa vista (Tech Spec 10.8, viñeta "Ficha"). La barra debe
     respetar `env(safe-area-inset-bottom)`.

5. **Crear `template-parts/vehiculo/galeria.php`** con la versión mínima de esta task:
   - La imagen destacada en tamaño `dlr-ficha`, con `wp_get_attachment_image()`
   - `loading="eager"` y `fetchpriority="high"` (Tech Spec 10.9)
   - `alt` con `dlr_alt_imagen()`
   - Dejar un comentario indicando que task-015 agrega flechas, miniaturas y contador.

6. **Imprimir la descripción** con `the_content()` o `wp_kses_post( $post->post_content )`
   (Tech Spec 7.4). Si está vacía, no renderizar la sección.

7. **Escribir `assets/css/vehiculo.css`** con la maquetación de la ficha: imagen grande
   protagonista, tipografía sobria, precio destacado, tabla de especificaciones legible,
   y la barra fija de WhatsApp en móvil. Clases BEM con prefijo `dlr-` y variables
   `--dlr-*`.

8. **Escribir `assets/css/whatsapp.css`** con los estilos compartidos de los botones de
   WhatsApp (el de la ficha, el del encabezado y el flotante de task-016), para no
   duplicar reglas.

9. Verificar manualmente en un vehículo publicado:
   - La URL es `/autos/{marca}-{modelo}-{anio}/` y la página carga con la plantilla propia.
   - El título muestra marca, modelo y versión; el precio y el kilometraje están formateados.
   - Un vehículo **sin** color ni transmisión no muestra esas filas (ni guiones).
   - Un vehículo con equipamiento muestra la lista; sin equipamiento, la sección no aparece.
   - El botón de WhatsApp abre `wa.me` con el mensaje correcto y la URL de la ficha.
     Probarlo en el celular si es posible.
   - Vaciar el número en Ajustes → Ajustes de la agencia y recargar: **el botón
     desaparece** y la página no se rompe. Volver a ponerlo.
   - "← Volver al catálogo" regresa a `/`; el botón "atrás" del navegador también.
   - En móvil (375 px) la barra de WhatsApp queda fija abajo y no tapa contenido.
   - Un vehículo en borrador devuelve 404 para visitantes no autenticados.

10. Correr `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat(vehiculo): agregar ficha individual con botón de WhatsApp"
    ```

## Criterio de aceptación
- Cada vehículo publicado tiene su propia página con URL amigable.
- Los campos vacíos no generan filas ni guiones.
- El botón de WhatsApp lleva el mensaje precargado con marca, modelo, año y la URL.
- Sin número configurado, el botón simplemente no aparece.
- PHPCS sin errores.

## Cambios aplicados durante la ejecución (30-sep-2026)
- **"← Volver al catálogo" ya implementado** en `galeria.js` (no se dejó pendiente): si el
  referrer tiene el mismo origen **y** la ruta de la portada, el enlace toma esa URL con
  sus filtros; si no (otro sitio, otra ficha, aviso de privacidad), se queda en `/`.
  task-015 solo agrega la galería en ese archivo.
- **Botón de WhatsApp con `esc_attr()` en vez de `esc_url()`:** `esc_url()` borra el `%0A`
  y el mensaje perdía el salto de línea antes de la URL. Detalle en `DEVNOTES.md`.
- **Descripción con `wp_kses_post( apply_filters( 'the_content', ... ) )`** en vez de
  `the_content()` a secas: filtra también al mostrar (probado con un `<script>` guardado
  por WP-CLI, que no pasa por kses). Lleva `phpcs:ignore` por ser hook del core.
- **Datos clave bajo el título** como `<dl>` en el orden del spec (año, precio,
  kilometraje); en móvil el precio sube a su propia línea. La tabla de especificaciones
  repite año, kilometraje y precio porque la task los incluye.
- **Icono SVG compartido** (globo con auricular, trazado propio). En task-016 pasó a
  `dlr_icono_svg()` del plugin y el botón de la ficha usa `[dlr_whatsapp_boton variante="ficha"]`.
- **Colores del botón:** acento de la paleta (negro) en lugar del verde de WhatsApp:
  blanco sobre `#25D366` no cumple contraste AA.
- **Barra fija en móvil** (< 768 px) con `env(safe-area-inset-bottom)`; el `<body>` recibe
  `padding-bottom` solo si la barra existe (`:has()`). En `whatsapp.css` ya queda la regla
  que oculta `.dlr-whatsapp--flotante` en la ficha móvil, para task-016.
- La ficha es de una sola columna (máx. 1040 px) para respetar el orden exacto del spec
  también en escritorio.
