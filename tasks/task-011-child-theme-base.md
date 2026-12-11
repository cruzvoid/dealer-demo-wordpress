# Task 011: Base del child theme (assets, image sizes, encolado)

## Estado
done

## Descripción
Convertir el child theme mínimo de task-002 en la base de presentación del sitio:
registrar los tamaños de imagen, el encolado condicional de CSS y JS, y el archivo
`base.css` con las variables y utilidades del proyecto. No se maqueta ninguna vista
todavía; eso es task-012 en adelante.

## Dependencias
- task-002 (debe estar completada antes de ejecutar esta)
- task-010 (recomendada antes, para que la portada de task-012 pueda consumirla)

## Contexto relevante
- Tech Spec, sección 10.9 "Tamaños de imagen" (tabla exacta de los 3 tamaños)
- Tech Spec, sección 10.7 "Assets" (encolado condicional, versión, `defer`, inline script)
- Tech Spec, sección 10.8 "Diseño y maquetación" (paleta neutra, variables de Kadence, cuadrícula)
- Tech Spec, sección 10.1 (nombrado: handles `dlr-`, clases BEM `dlr-`, variables `--dlr-`)
- Tech Spec, sección 2.3 (sin build step, CSS y JS planos, vanilla ES2020, sin jQuery)
- PRD, consideraciones de diseño (minimalista, elegante, responsivo, accesible)

## Instrucciones

1. **Registrar los tamaños de imagen** en `themes/dlr-kadence-child/functions.php`
   con `add_image_size()`, exactamente los del Tech Spec 10.9:

   | Nombre | Ancho | Alto | Recorte |
   |---|---|---|---|
   | `dlr-tarjeta` | 800 | 533 | Sí (3:2) |
   | `dlr-ficha` | 1600 | 1067 | No |
   | `dlr-miniatura` | 240 | 160 | Sí |

2. **Regenerar las miniaturas de las imágenes ya sembradas.** Los vehículos de prueba
   se crearon antes de que existieran estos tamaños, así que sus archivos no existen:
   ```
   docker compose run --rm wpcli media regenerate --only-missing --yes
   ```
   Sin este paso las tarjetas cargarían la imagen a tamaño completo y el sitio se
   vería lento y mal recortado.

3. **Implementar el encolado condicional** en `functions.php` (Tech Spec 10.7):
   - `base.css` y `whatsapp.css` → en todo el sitio
   - `catalogo.css` y `catalogo.js` → solo si `is_front_page()`
   - `vehiculo.css` y `galeria.js` → solo si `is_singular( 'vehiculo' )`
   - Handles con prefijo `dlr-` (`dlr-base`, `dlr-catalogo`, `dlr-vehiculo`...)
   - Versión de los assets = `DLR_VERSION`, o `filemtime()` del archivo si
     `SCRIPT_DEBUG` está activo (para no pelear con la caché en desarrollo)
   - Todo el JS con `defer` y en el footer:
     ```php
     wp_enqueue_script( 'dlr-catalogo', $url, array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
     ```
   - El `style.css` del tema padre (Kadence) y del hijo se encolan como ya quedó en
     task-002; no duplicar el encolado.

4. **Pasar la URL del endpoint REST a `catalogo.js`** con `wp_add_inline_script()`
   (Tech Spec 10.7, última viñeta):
   ```php
   window.dlrCatalogo = { endpoint: '<?php echo esc_url_raw( rest_url( 'dlr/v1/catalogo' ) ); ?>' };
   ```
   El inline script va **antes** del script que lo consume (`'before'`).

5. **Crear `assets/css/base.css`** con:
   - Las variables `--dlr-*` apuntando a la paleta global de Kadence
     (Tech Spec 10.8): por ejemplo
     `--dlr-color-texto: var(--global-palette3, #111111)`,
     `--dlr-color-texto-secundario: var(--global-palette5, #6B6B6B)`,
     `--dlr-color-borde: var(--global-palette7, #E5E5E5)`,
     `--dlr-color-fondo: var(--global-palette9, #FFFFFF)`,
     `--dlr-color-acento: var(--global-palette1, #000000)`.
     **Siempre con valor de respaldo**, para que el sitio no se rompa si el cliente
     reconfigura la paleta.
   - Variables de espaciado y del contenedor: `--dlr-ancho-max: 1280px`
     (Tech Spec 10.8).
   - Utilidades mínimas: contenedor centrado, clase `.dlr-solo-lectores`
     (screen-reader only) y un estilo de foco visible para accesibilidad AA
     (Tech Spec 10.8, última viñeta).
   - **Nada de maquetación de vistas.** Solo cimientos.

6. **Crear los archivos vacíos** `assets/css/catalogo.css`, `assets/css/vehiculo.css`,
   `assets/css/whatsapp.css`, `assets/js/catalogo.js` y `assets/js/galeria.js`, cada
   uno con un comentario de encabezado indicando su responsabilidad. Se llenan en las
   tasks 012 a 016. Si se encolan archivos inexistentes WordPress emite un 404 por
   asset.

7. **Configurar la paleta neutra provisional en Kadence** (Tech Spec 10.8), desde
   Apariencia → Personalizar → Colors, para que el cliente pueda reemplazarla sin
   tocar código:
   - Fondo `#FFFFFF`, texto `#111111`, texto secundario `#6B6B6B`,
     bordes `#E5E5E5`, acento `#000000`
   - Tipografía: *Inter* para cuerpo y encabezados, con
     **"Load Google Fonts Locally" activado** (Tech Spec 2.3)
   - Documentar en `README.md` qué ranura de la paleta de Kadence corresponde a cada
     variable `--dlr-*`, para que el cambio de marca sea mecánico.

8. Verificar:
   - `http://localhost:8080` carga sin errores 404 de assets (revisar la pestaña Red
     del navegador y `docker compose logs wordpress`).
   - `base.css` y `whatsapp.css` se cargan en la portada y en una ficha;
     `catalogo.css` **solo** en la portada; `vehiculo.css` **solo** en la ficha.
   - En el HTML, los `<script>` llevan `defer` y `window.dlrCatalogo.endpoint` existe
     en la consola del navegador de la portada.
   - Los archivos de los nuevos tamaños existen:
     ```
     docker compose run --rm wpcli eval '$s = wp_get_attachment_image_src( <ID_adjunto>, "dlr-tarjeta" ); print_r($s);'
     ```
     Debe devolver 800 × 533.

9. Correr `docker compose run --rm composer lint` — cero errores.

10. Commit:
    ```
    git commit -m "feat: agregar base del child theme con assets e image sizes"
    ```

## Cambios aplicados durante la ejecución (29-sep-2026)
- La paleta y la tipografía se configuraron con `scripts/kadence-paleta-neutra.php`,
  que `setup-local.sh` ejecuta en el paso 9b **solo si Kadence no tiene paleta
  guardada** (no pisa cambios hechos en el Customizer). Guarda lo mismo que el
  Customizer: la opción `kadence_global_palette` y los theme mods `base_font` y
  `load_fonts_local`. En producción se captura a mano (docs/configuracion-kadence.md).
- Palette 4 (texto del cuerpo en Kadence) también es `#111111`, para que el texto
  general cumpla "texto `#111111`" del Tech Spec 10.8.
- `dlr_version_asset()` usa `DLR_VERSION` solo si está definida (constante del plugin);
  si el plugin está desactivado usa la versión del tema, en lugar de un error fatal.
- Los encabezados heredan Inter (`heading_font = inherit`); Kadence descarga los pesos
  400 y 700 localmente.

## Criterio de aceptación
- Los tres tamaños de imagen existen y las imágenes sembradas ya los tienen generados.
- Cada hoja de estilo y script se carga solo donde corresponde.
- `window.dlrCatalogo.endpoint` está disponible en la portada.
- La paleta neutra y la tipografía quedaron configuradas en Kadence, no en código.
- PHPCS sin errores.
