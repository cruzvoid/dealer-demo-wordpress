# Task 009: Página "Ajustes de la agencia"

## Estado
done

## Descripción
Crear la página de administración **Ajustes → Ajustes de la agencia**, donde se
capturan los datos de contacto del negocio: número de WhatsApp, mensaje genérico,
teléfono, dirección, horario, enlace del mapa y redes sociales. Todo se guarda en
**una sola opción serializada** `dlr_ajustes` y se lee siempre a través del helper
`dlr_ajuste()`.

Estos datos **no** son constantes de `wp-config.php` (Tech Spec 4.9): el cliente
debe poder cambiarlos sin tocar código.

> **Nota de planeación para el avance del 02 de octubre:** el cliente todavía no ha
> entregado sus redes sociales ni el enlace del mapa (Tech Spec 13-4). Para el avance
> basta implementar `whatsapp`, `mensaje_generico`, `telefono`, `direccion` y
> `horario`. Los campos de redes y mapa pueden agregarse después sin cambiar la
> estructura, porque todo vive en la misma opción.

## Dependencias
- task-008 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 5.4 "Opciones del sitio" (tabla de claves, tipos y validación exacta)
- Tech Spec, sección 3.3 (regla: nunca leer `dlr_ajustes` con `get_option` fuera de `dlr_ajuste()`)
- Tech Spec, sección 7.4 (nonces por Settings API, sanitización con `sanitize_callback`)
- Tech Spec, sección 6.3 (el número de WhatsApp alimenta `dlr_whatsapp_url()`)
- PRD, requerimientos 16 a 21 (WhatsApp, contacto, redes, mapa)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-ajustes.php` con la clase
   `DLR_Ajustes`, usando la **Settings API** de WordPress (que ya incluye los nonces
   y la verificación de capacidad — Tech Spec 7.4).

2. Registrar la página con `add_options_page()`:
   - Título y menú: "Ajustes de la agencia"
   - Slug: `dlr-ajustes`
   - Capacidad requerida: `manage_options` (el `gestor_inventario` **no** debe poder
     entrar — Tech Spec 7.2)

3. Registrar **una sola** opción con `register_setting( 'dlr_ajustes', 'dlr_ajustes', ... )`,
   con un `sanitize_callback` propio que valide cada clave según la tabla del
   Tech Spec 5.4:

   | Clave | Validación |
   |---|---|
   | `whatsapp` | Quitar todo lo que no sea dígito; debe quedar en **exactamente 12 dígitos** (`52` + 10). Si no cumple, rechazar el valor, conservar el anterior y agregar un error con `add_settings_error()` |
   | `mensaje_generico` | `sanitize_text_field`, máx. 200 caracteres |
   | `telefono` | `sanitize_text_field`, máx. 30 |
   | `direccion` | `sanitize_textarea_field`, máx. 300 |
   | `horario` | `sanitize_textarea_field`, máx. 300 |
   | `mapa_embed_url` | `esc_url_raw`; **debe iniciar con** `https://www.google.com/maps/embed?`, si no, rechazar con error |
   | `instagram`, `facebook`, `tiktok`, `youtube` | `esc_url_raw`; vacío = red inactiva |

   Recortar con `mb_substr()` para no partir caracteres multibyte.

4. Crear las secciones y campos con `add_settings_section()` y `add_settings_field()`:
   - Sección "Contacto": WhatsApp, mensaje genérico, teléfono
   - Sección "Ubicación y horario": dirección, horario, URL del mapa
   - Sección "Redes sociales": Instagram, Facebook, TikTok, YouTube

   Textos de ayuda obligatorios:
   - WhatsApp: "12 dígitos, empezando con 52. Ejemplo: 524441234567 (sin espacios ni signos)."
   - URL del mapa: "En Google Maps: Compartir → Insertar un mapa → copiar solo el valor de src."

5. Renderizar el formulario con `settings_fields()`, `do_settings_sections()` y
   `submit_button()`. Escapar toda salida con `esc_attr()` / `esc_textarea()`
   (Tech Spec 7.4).

6. Agregar el helper `dlr_ajuste( string $clave, $default = '' )` en
   `helpers.php` (task-008):
   - Lee `get_option( 'dlr_ajustes', array() )` **una sola vez**
   - Devuelve la clave solicitada o el default (string vacío)
   - Es el **único** lugar del proyecto donde se llama `get_option('dlr_ajustes')`
     (Tech Spec 3.3)

7. En `uninstall.php`, agregar la eliminación de la opción `dlr_ajustes` con
   `delete_option()` (Tech Spec 3.2). Sigue sin eliminar vehículos.

8. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

9. Verificar manualmente:
   - La página aparece en Ajustes → Ajustes de la agencia para el administrador.
   - Un usuario con rol `gestor_inventario` **no** ve el menú y recibe error de
     permisos si entra a la URL directa `/wp-admin/options-general.php?page=dlr-ajustes`.
   - Guardar `524441234567` → se acepta.
   - Guardar `4441234567` (10 dígitos) o `52 444 123 4567` con espacios → el primero
     se rechaza con mensaje de error; el segundo se normaliza a 12 dígitos y se acepta.
   - Guardar una URL de mapa que no empiece con `https://www.google.com/maps/embed?`
     → se rechaza con mensaje.
   - Confirmar que solo existe una fila en `wp_options`:
     ```
     docker compose run --rm wpcli option get dlr_ajustes --format=json
     ```
   - Confirmar que `dlr_whatsapp_url()` (task-008) ya genera un enlace válido:
     ```
     docker compose run --rm wpcli eval 'echo dlr_whatsapp_url("Hola");'
     ```

10. Correr `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat: agregar página de ajustes de la agencia"
    ```

## Criterio de aceptación
- Todos los datos del negocio se editan desde el panel, en una sola opción `dlr_ajustes`.
- El número de WhatsApp solo se acepta con 12 dígitos y la URL del mapa solo desde
  el dominio de embed de Google.
- `dlr_ajuste()` es el único acceso a la opción.
- El `gestor_inventario` no puede acceder.
- PHPCS sin errores.

## Cambios aplicados durante la ejecución (30-sep-2026)
- **Se implementaron todos los campos** (también mapa y redes), no solo la versión mínima:
  el costo era el mismo y quedan listos para cuando el cliente entregue los datos.
- **Parámetro `$por_defecto` en lugar de `$default`:** `dlr_ajuste( string $clave, $por_defecto = '' )`.
  PHPCS marca `default` como palabra reservada (`NoReservedKeywordParameterNames`); la
  llamada es idéntica. Un valor vacío (`''`) también devuelve el default.
- **Lectura única por petición** con una variable `static` dentro de `dlr_ajuste()`. El
  `sanitize_callback` usa `dlr_ajuste()` para conservar el valor anterior de WhatsApp y
  mapa, así que tampoco llama `get_option` directo.
- **WhatsApp vacío se acepta** (apaga los botones, Tech Spec 3.3); si trae algo, debe quedar
  en `52` + 10 dígitos. La URL del mapa vacía también se acepta.
- Claves desconocidas enviadas al formulario se descartan; las redes solo aceptan
  `http`/`https` y el mapa solo `https`.
- **Autoload:** WordPress 6.6+ guarda la opción con autoload `auto`, que para una opción
  pequeña equivale a `yes` (se carga en la consulta inicial). No se forzó.
- Los avisos ("Ajustes guardados" y errores) los muestra WordPress solo en las páginas del
  menú Ajustes; no se llama `settings_errors()` para no duplicarlos.
