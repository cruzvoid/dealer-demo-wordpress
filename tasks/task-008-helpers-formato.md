# Task 008: Helpers de formato, logging y WhatsApp

## Estado
done

## Descripción
Crear `helpers.php`, el archivo de funciones puras del plugin: formato de precio y
kilometraje, etiquetas legibles de los campos de selección, construcción de enlaces
de WhatsApp y el logger del proyecto. Todo el frontend depende de estas funciones,
así que van antes de cualquier plantilla.

**Regla:** estas funciones son puras y **no dependen de Meta Box** (Tech Spec 3.3).
Leen con `get_post_meta()` nativo o reciben valores por parámetro.

## Dependencias
- task-005 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 10.3 "Formatos de presentación" (tabla de helpers y su salida exacta)
- Tech Spec, sección 10.5 "Logging" (implementación literal de `dlr_log()`)
- Tech Spec, sección 6.3 "Enlaces de WhatsApp" (implementación literal de `dlr_whatsapp_url()`)
- Tech Spec, sección 5.3 (valores de `dlr_transmision` y `dlr_combustible`)
- Tech Spec, sección 10.1 (nombrado: funciones `dlr_` + snake_case en español)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/helpers.php`. Son **funciones sueltas** con
   prefijo `dlr_`, no una clase (Tech Spec 3.2). Cada función debe ir envuelta en
   `if ( ! function_exists( ... ) )`.

2. `dlr_formato_precio( int|string $n ): string`
   - Salida: `$1,250,000 MXN` para la entrada `1250000` (Tech Spec 10.3).
   - Implementación: `number_format( $n, 0, '.', ',' )`.
   - Si el valor está vacío o no es numérico, devolver string vacío (nunca "—" ni "$0").

3. `dlr_formato_km( int|string $n ): string`
   - Salida: `35,000 km` para la entrada `35000`.
   - Mismo `number_format`. `0` es un valor válido y debe devolver `0 km`.
   - Si el valor está vacío o no es numérico, devolver string vacío.

4. `dlr_etiqueta( string $campo, string $valor ): string`
   - Traduce el valor guardado a su etiqueta visible:
     `dlr_etiqueta( 'dlr_transmision', 'automatica' )` → `Automática`.
   - Mapas internos, con las etiquetas envueltas en `__()` con text domain `dlr`:
     - `dlr_transmision`: `automatica` → Automática, `manual` → Manual
     - `dlr_combustible`: `gasolina` → Gasolina, `diesel` → Diésel,
       `hibrido` → Híbrido, `electrico` → Eléctrico
   - Si el campo o el valor no existen en el mapa, devolver string vacío.

5. `dlr_log( string $mensaje, array $contexto = array() ): void`
   - Copiar **literalmente** la implementación del Tech Spec 10.5: solo escribe si
     `WP_DEBUG` y `WP_DEBUG_LOG` están definidas y activas, con el prefijo `[dlr] `
     y el contexto serializado con `wp_json_encode()`.
   - Solo se usa para errores inesperados, nunca para tráfico normal.

6. `dlr_whatsapp_url( string $mensaje ): string`
   - Copiar **literalmente** la implementación del Tech Spec 6.3:
     ```php
     return 'https://wa.me/' . dlr_ajuste( 'whatsapp' ) . '?text=' . rawurlencode( $mensaje );
     ```
   - **Si `dlr_ajuste( 'whatsapp' )` está vacío, devolver string vacío.** Los botones
     que la consumen no deben renderizarse en ese caso (Tech Spec 6.3, última viñeta).
   - `dlr_ajuste()` se implementa en task-009. Para no bloquear esta task, proteger la
     llamada con `function_exists( 'dlr_ajuste' )` y devolver string vacío si aún no
     existe.

7. `dlr_mensaje_whatsapp_vehiculo( int $post_id ): string`
   - Arma el mensaje precargado de la ficha (Tech Spec 6.3, tabla):
     ```
     Hola, me interesa el {Marca} {Modelo} {Año} que vi en su sitio.
     {URL de la ficha}
     ```
   - La marca sale del término de la taxonomía; modelo y año de `get_post_meta()`;
     la URL de `get_permalink()`. Salto de línea real entre el texto y la URL.
   - **No incluye la versión** (PRD requerimiento 17).

8. `dlr_alt_imagen( int $post_id, int $attachment_id, int $n ): string`
   - Devuelve el `alt` del adjunto si tiene uno; si está vacío, genera
     `"{Marca} {Modelo} {Año} – foto {n}"` (Tech Spec 10.8, última viñeta).

9. En `dlr-inventario.php`, cargar `helpers.php` con `require_once` **antes** que
   cualquier archivo de clase, porque las clases lo consumen.

10. Verificar con WP-CLI evaluando las funciones contra un vehículo real sembrado:
    ```
    docker compose run --rm wpcli eval 'echo dlr_formato_precio(1250000);'   # $1,250,000 MXN
    docker compose run --rm wpcli eval 'echo dlr_formato_km(35000);'          # 35,000 km
    docker compose run --rm wpcli eval 'echo dlr_formato_km(0);'              # 0 km
    docker compose run --rm wpcli eval 'echo dlr_formato_precio("");'         # (vacío)
    docker compose run --rm wpcli eval 'echo dlr_etiqueta("dlr_combustible","hibrido");'  # Híbrido
    docker compose run --rm wpcli eval 'echo dlr_etiqueta("dlr_transmision","xxx");'      # (vacío)
    ```

11. Correr `docker compose run --rm composer lint` — cero errores.

12. Commit:
    ```
    git commit -m "feat: agregar helpers de formato, logging y enlaces de WhatsApp"
    ```

## Cambios aplicados durante la ejecución (29-sep-2026)
- `dlr_opciones_campo( $campo )`: fuente única de las opciones de Transmisión y
  Combustible. La usan `dlr_etiqueta()` y el formulario de Meta Box
  (`class-campos-vehiculo.php`), para que no se desincronicen.
- `dlr_nombre_vehiculo( $post_id )`: "{Marca} {Modelo} {Año}", compartido por
  `dlr_mensaje_whatsapp_vehiculo()` y `dlr_alt_imagen()`.
- Los parámetros numéricos no llevan tipo estricto (`$n`, `$valor`): con
  `int|string`, un `false` o `null` de `get_post_meta()` provocaría un error fatal
  en el frontend (Tech Spec 10.4). Devuelven `''` en esos casos.

## Criterio de aceptación
- Cada helper devuelve exactamente la salida de la tabla del Tech Spec 10.3.
- Los valores vacíos devuelven string vacío, nunca marcadores como "—" o "$0".
- `dlr_whatsapp_url()` devuelve vacío si no hay número configurado.
- PHPCS sin errores.
