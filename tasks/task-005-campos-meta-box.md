# Task 005: Campos personalizados del vehículo con Meta Box

## Estado
done

## Descripción
Crear la caja "Datos del vehículo" con todos los campos personalizados del CPT
`vehiculo` usando el filtro `rwmb_meta_boxes` de Meta Box (versión gratuita). Al
terminar esta task debe ser posible capturar un vehículo completo desde el panel.

**Regla arquitectónica del proyecto:** Meta Box se usa **solo para capturar** datos
en el panel. La lectura en el frontend siempre es con `get_post_meta()` nativo,
nunca con `rwmb_meta()`, para que el sitio siga funcionando si Meta Box se desactiva
(Tech Spec 3.3).

## Dependencias
- task-004 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 5.3 "Campos personalizados" (tabla completa de campos, tipos,
  obligatoriedad y restricciones — es la especificación exacta a implementar)
- Tech Spec, sección 3.3 (regla `get_post_meta` vs `rwmb_meta`)
- Tech Spec, sección 10.1 (prefijo `dlr_` en meta keys, identificadores sin acentos)
- Tech Spec, sección 10.4 (aviso en el panel si Meta Box está desactivado)
- PRD, requerimientos 13 y 24 (datos de la ficha y campos personalizados)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-campos-vehiculo.php` con la clase
   `DLR_Campos_Vehiculo`, enganchada al filtro `rwmb_meta_boxes`.

2. Registrar **una sola** meta box para el post type `vehiculo`:
   - Título: "Datos del vehículo"
   - `context` = `normal`, `priority` = `high`

3. Crear los campos exactamente como los define la tabla del Tech Spec 5.3, en este
   orden y con estas restricciones:

   | Campo | ID | Tipo Meta Box | Obligatorio | Restricciones |
   |---|---|---|---|---|
   | Marca | *(taxonomía `marca`)* | `taxonomy`, `field_type: select_advanced` | Sí | una sola marca |
   | Modelo | `dlr_modelo` | `text` | Sí | máx. 60 caracteres |
   | Versión | `dlr_version` | `text` | No | máx. 60 caracteres |
   | Año | `dlr_anio` | `number` | Sí | `min` 1990, `max` año actual + 1, `step` 1 |
   | Precio (MXN) | `dlr_precio` | `number` | Sí | `min` 0, `step` 1, entero sin separadores |
   | Kilometraje | `dlr_kilometraje` | `number` | Sí | `min` 0, `step` 1 |
   | Color | `dlr_color` | `text` | No | máx. 40 caracteres |
   | Transmisión | `dlr_transmision` | `select` | No | `automatica` → Automática, `manual` → Manual |
   | Combustible | `dlr_combustible` | `select` | No | `gasolina`, `diesel`, `hibrido`, `electrico` |
   | Equipamiento destacado | `dlr_equipamiento` | `text` con `clone: true`, `max_clone: 15`, `sort_clone: true` | No | una característica por fila |
   | Galería | `dlr_galeria` | `image_advanced`, `max_file_uploads: 20` | No | guarda N filas de meta |

   Notas obligatorias:
   - El `max` del año se calcula en tiempo de ejecución (`gmdate('Y') + 1`), no se
     escribe un número fijo.
   - Los valores de los `select` van **sin acentos** (`automatica`), las etiquetas
     visibles **con** acentos ("Automática") — Tech Spec 10.1.
   - Todas las etiquetas visibles envueltas en `__()` con text domain `dlr`.
   - La **foto principal** es la imagen destacada nativa de WordPress
     (`_thumbnail_id`), no un campo de Meta Box. Es obligatoria, pero su validación
     se implementa en task-007.

4. Agregar textos de ayuda (`desc`) breves donde evite errores de captura, sobre todo:
   - Precio: "Solo números, sin signo de pesos ni comas. Ejemplo: 1250000"
   - Kilometraje: "Solo números. Ejemplo: 35000"
   - Galería: "Fotos adicionales. La foto principal se sube en 'Imagen destacada'."

5. Implementar el aviso de Meta Box desactivado (Tech Spec 10.4): si la función
   `rwmb_meta_boxes` / la clase de Meta Box no existe, mostrar un `admin_notices` de
   tipo `error` **solo a usuarios con `manage_options`**, indicando que Meta Box está
   desactivado y que no se pueden capturar datos nuevos. El frontend no debe romperse.

6. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

7. Correr el script de setup otra vez para que ahora sí siembre los datos de prueba
   (en task-002 se saltó porque el CPT no existía):
   ```
   docker compose run --rm wpcli sh /scripts/setup-local.sh
   ```
   Debe crear las marcas BMW, Mercedes-Benz, Audi y Porsche, y 3 vehículos de prueba.

8. Verificar manualmente en `http://localhost:8080/wp-admin`:
   - Vehículos → Agregar vehículo muestra la caja "Datos del vehículo" con todos los
     campos en el orden de la tabla.
   - El selector de Marca lista las 4 marcas sembradas y permite elegir solo una.
   - Los campos numéricos rechazan letras y respetan `min`/`max`.
   - El campo Equipamiento permite agregar, ordenar y quitar filas (hasta 15).
   - La galería permite subir varias imágenes y reordenarlas.
   - Guardar un vehículo de prueba y confirmar los valores con:
     ```
     docker compose run --rm wpcli post meta list <ID>
     ```
     Las meta keys deben ser `dlr_modelo`, `dlr_anio`, `dlr_precio`,
     `dlr_kilometraje`, etc., y `dlr_galeria` debe aparecer como **varias filas**.

9. Correr `docker compose run --rm composer lint` — cero errores.

10. Commit:
    ```
    git commit -m "feat: agregar campos personalizados del vehículo con Meta Box"
    ```

## Criterio de aceptación
- Se puede capturar y guardar un vehículo completo desde el panel.
- `wp post meta list <ID>` muestra las meta keys con prefijo `dlr_`.
- `dlr_galeria` se guarda como varias filas (una por adjunto).
- `setup-local.sh` sembró las marcas y los 3 vehículos de prueba.
- PHPCS sin errores.
