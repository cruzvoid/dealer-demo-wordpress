# Task 023: Aviso de Privacidad provisional y menú del encabezado

## Estado
done

## Descripción
Dejar lista la página "Aviso de Privacidad" para recibir el texto definitivo del cliente
y fijar la navegación del encabezado con un menú propio.

Se usa lo que ya existe: la página nativa (ID 5 en local) marcada como página de
privacidad en Ajustes → Privacidad. WordPress exige `manage_privacy_options` para
editarla o borrarla, así que **solo el administrador** puede cambiarla (verificado el
05-oct-2026: el gestor de inventario y el rol Editor no pueden). Las revisiones de
WordPress guardan el historial de cambios del texto legal.

Incidente que motivó la parte del menú (05-oct-2026): al pulsar "Crear" en Ajustes →
Privacidad se generó una página "Política de privacidad" con la plantilla genérica de
WordPress, quedó como página de privacidad del sitio y apareció sola en el encabezado,
porque el encabezado no tiene menú asignado y Kadence lista todas las páginas
publicadas (en orden alfabético).

## Dependencias
- Ninguna pendiente.

## Contexto relevante
- Tech Spec 7.4 ("Datos personales"), 10.8 (encabezado y pie), 13-7 (texto del aviso)
- PRD 4.6 (aviso de privacidad)
- Borrador del texto propuesto el 05-oct-2026 (en la conversación; pendiente de
  revisión del cliente y su abogado)

## Instrucciones

1. **Texto provisional** en la página "Aviso de Privacidad" (local): el borrador con
   sus `[CORCHETES]` visibles, para que nadie lo confunda con el texto final. Debe
   mencionar Google Maps y WhatsApp como servicios de terceros (Tech Spec 7.4). En
   producción se captura el texto ya aprobado por el abogado.

2. **Principio: usar lo nativo de WordPress.** La página de privacidad es la que esté
   asignada en Ajustes → Privacidad (`wp_page_for_privacy_policy`). Encabezado y pie
   apuntan a **esa** página; ninguna URL escrita a mano (`/aviso-de-privacidad/`). Si se
   cambia la página asignada o su slug, los enlaces se actualizan solos. El botón
   "Crear" de Ajustes → Privacidad solo genera la plantilla genérica de WordPress
   (orientada al RGPD europeo, menciona comentarios y cookies que el sitio no tiene);
   no se usa: el texto lo da la agencia conforme a la LFPDPPP.

3. **Menú "Principal"** con "Inicio" y el aviso, en ese orden, asignado a las
   ubicaciones `primary` y `mobile` de Kadence. El elemento del aviso es de tipo página
   (`post_type`/`page`) con `object_id` = `wp_page_for_privacy_policy`, no un enlace
   personalizado. Agregarlo a `scripts/kadence-encabezado-pie.php` (idempotente) y como
   paso manual en la task-019.

4. **Pie: shortcode `[dlr_aviso_privacidad]`** (decisión del desarrollador, 06-oct-2026).
   Kadence ejecuta `do_shortcode()` sobre el HTML del pie
   (`kadence/inc/template-functions/footer-functions.php`), así que no se toca el tema
   padre.
   - Registrarlo en `DLR_Shortcodes` (`class-shortcodes.php`), junto a los demás.
   - Devuelve `' · ' . get_the_privacy_policy_link()`: el enlace lo arma WordPress con la
     URL y el título de la página asignada en Ajustes → Privacidad. El separador va
     dentro del shortcode para que no quede un `·` huérfano.
   - Si no hay página asignada o no está publicada (`get_the_privacy_policy_link()`
     vacío), devuelve cadena vacía.
   - HTML del pie: `{copyright} {year} {site-title}[dlr_aviso_privacidad]`. Actualizarlo
     en `scripts/kadence-encabezado-pie.php` y, como ese script no pisa un pie ya
     guardado, cambiarlo en local con `wp theme mod set footer_html_content`.
   - Documentar en Tech Spec 10.8 (pie), en docs/configuracion-kadence.md y como paso
     manual en la task-019.
   - Descartado: menú de pie de Kadence (el enlace quedaría separado del copyright).

5. **Título:** se conserva "Aviso de Privacidad" (término de la LFPDPPP), salvo que el
   desarrollador indique otro; cambiarlo es solo editar el título de la página.

6. **Una sola página de privacidad:** borrar el borrador "Privacy Policy" (ID 3) que
   WordPress crea al instalarse, y eliminar de la papelera la página "Política de
   privacidad" (ID 166) si el desarrollador lo confirma.

7. **Documentar** en el README y para la capacitación: el aviso se edita en Páginas →
   Aviso de Privacidad (solo administrador); **no** usar el botón "Crear" de Ajustes →
   Privacidad; las revisiones permiten restaurar una versión anterior.

8. Verificar:
   - El encabezado muestra solo "Inicio" y "Aviso de Privacidad", en ese orden, en
     escritorio y móvil; publicar una página de prueba no la agrega.
   - Cambiar el slug del aviso actualiza los enlaces del encabezado y del pie sin tocar
     nada más (y restaurarlo).
   - El gestor de inventario recibe "no tienes permiso" al abrir la edición del aviso;
     el administrador la edita y aparecen las revisiones.
   - El enlace del pie lleva al aviso.

9. `docker compose run --rm composer lint` — cero errores.

10. Commit:
   ```
   git commit -m "feat: agregar aviso de privacidad provisional y menú principal"
   ```

## Cambios aplicados durante la ejecución (06-oct-2026)
- **Texto provisional:** el borrador de `tasks/Aviso de Privacidad.md` (archivo del
  desarrollador; se queda fuera de git por decisión suya) cargado en la página 5 como bloques de Gutenberg. Único
  cambio: la sección 12 ya no menciona la URL `/aviso-de-privacidad/` (decía "en esta
  misma página (/aviso-de-privacidad/)"), por el principio de no fijar URLs.
- **Shortcode:** `get_the_privacy_policy_link( ' · ' )` ya devuelve vacío sin página
  asignada o sin publicar, y el enlace sale con `class="privacy-policy-link"` y
  `rel="privacy-policy"`.
- **Menú:** `scripts/kadence-encabezado-pie.php` crea "Principal" (Inicio = `page_on_front`,
  aviso = `wp_page_for_privacy_policy`) solo si `primary` y `mobile` no tienen menú; si
  ya existe un menú con ese nombre, lo reutiliza. Corrido dos veces: la segunda no hace
  nada. En local el HTML del pie ya estaba guardado, así que se cambió con
  `wp theme mod set footer_html_content`.
- **Borrado:** página 3 ("Privacy Policy", borrador) eliminada, y la 166 ("Política de
  privacidad") eliminada de la papelera con la confirmación del desarrollador. Solo
  quedan "Inicio" y "Aviso de Privacidad".
- **Verificado por HTTP y WP-CLI:** encabezado de escritorio y móvil con solo "Inicio" y
  "Aviso de Privacidad"; una página de prueba publicada no aparece; con el slug cambiado
  a `aviso-prueba-slug`, menú y pie apuntan a la nueva URL (restaurado después); sin
  página asignada o con el aviso en borrador, el pie queda en "© 2026 Dealer Demo" sin
  `·`; `user_can`: `dev` edita y borra el aviso, `prueba` (gestor) no; se generó la
  revisión del texto provisional.
- **Pendiente del desarrollador:** revisión visual del menú y del aviso en el navegador
  (375/768/1280 px).

## Criterio de aceptación
- Solo el administrador puede editar el aviso, con historial de revisiones.
- El encabezado no cambia al publicar páginas nuevas.
- Encabezado y pie apuntan a la página asignada en Ajustes → Privacidad, sin URLs fijas.
- Queda una sola página de privacidad.
