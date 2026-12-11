# Task 007: Validación de campos obligatorios al publicar

## Estado
done

## Descripción
Impedir que un vehículo se publique con campos obligatorios vacíos. Si falta algún
dato indispensable, el vehículo se regresa a **borrador** y se muestra un aviso en
el panel indicando exactamente qué falta.

Esto es validación **del lado del servidor**: la validación de Meta Box vive en el
navegador y se puede saltar (Tech Spec 10.6).

> **Nota de planeación:** esta task es invisible para el cliente en el avance del
> 02 de octubre. Si el tiempo aprieta, puede ejecutarse después del avance sin
> bloquear ninguna otra task.

## Dependencias
- task-006 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 5.3, viñeta "Validación al publicar" (comportamiento exacto,
  prioridad 30, mensaje de aviso)
- Tech Spec, sección 10.6 "Validación de entradas"
- Tech Spec, sección 10.4 "Manejo de errores"
- Tech Spec, sección 5.3 (tabla de campos: cuáles son obligatorios)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-validacion.php` con la clase
   `DLR_Validacion`, enganchada a `save_post_vehiculo` con **prioridad 30**
   (después de Meta Box y después de la generación de título y slug de task-006).

2. Salir temprano si es autoguardado, revisión, otro post type, o si el usuario no
   tiene permiso de editar el post.

3. Actuar **solo cuando el estado que se intenta guardar es `publish`**. Un borrador
   incompleto es válido y no debe generar ningún aviso.

4. Verificar la presencia de los seis campos obligatorios (Tech Spec 5.3):
   - Marca (al menos un término de la taxonomía `marca` asignado)
   - Modelo (`dlr_modelo`)
   - Año (`dlr_anio`)
   - Precio (`dlr_precio`)
   - Kilometraje (`dlr_kilometraje`)
   - Foto principal (imagen destacada, `has_post_thumbnail()` / `_thumbnail_id`)

   Tratar como vacío el string vacío y `null`. **`0` es un valor válido** para
   kilometraje y precio, así que no usar `empty()` a secas en los numéricos.

5. Si falta al menos uno:
   - Regresar el post a `draft` con `wp_update_post()`, envolviendo la llamada con
     `remove_action`/`add_action` de este mismo método para evitar recursión (igual
     que en task-006).
   - Guardar la lista de campos faltantes en una meta transitoria o en un transient
     asociado al post y al usuario, para poder mostrarla en el siguiente pintado del
     panel (el guardado termina en una redirección, así que el aviso no se puede
     imprimir en el mismo ciclo).

6. Mostrar el aviso con `admin_notices` en la pantalla de edición del vehículo, con
   el texto exacto del Tech Spec 5.3, con las etiquetas visibles de los campos
   faltantes separadas por coma:
   ```
   El vehículo se guardó como borrador. Faltan: Modelo, Foto principal.
   ```
   - Clase del aviso: `notice notice-error`.
   - Usar las etiquetas en español de los campos (las mismas de la caja de Meta Box),
     no los nombres de las meta keys.
   - Borrar el transient después de mostrarlo, para que el aviso no se repita.
   - Escapar la salida con `esc_html()`.

7. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

8. Verificar manualmente cada caso:
   - Vehículo con todos los campos → se publica normalmente, sin avisos.
   - Vehículo sin foto principal → queda en borrador y el aviso dice "Faltan: Foto principal."
   - Vehículo sin modelo y sin precio → queda en borrador y el aviso lista ambos.
   - Vehículo con kilometraje `0` → **se publica** (cero es válido, es un auto casi nuevo).
   - Un vehículo ya publicado y completo que se actualiza → sigue publicado.
   - Guardar como borrador un vehículo vacío → no aparece ningún aviso.

9. Correr `docker compose run --rm composer lint` — cero errores.

10. Commit:
    ```
    git commit -m "feat: validar campos obligatorios del vehículo al publicar"
    ```

## Cambios aplicados durante la ejecución (30-sep-2026)
- **Se libera `_dlr_slug_fijo` al regresar a borrador** si el vehículo no estaba publicado
  antes de este guardado. La prioridad 20 (task-006) fija el slug en cuanto el estado es
  `publish`, antes de que esta validación lo rechace; sin esto, un intento fallido dejaba
  el slug congelado con datos que aún se pueden corregir (el caso del Nissan GTR). El
  estado previo se toma de `transition_post_status`, que WordPress dispara antes de
  `save_post`. Un vehículo que ya estaba publicado conserva su slug.
- **Se quita el aviso "Entrada publicada"** de WordPress (`message` en
  `redirect_post_location`) cuando el vehículo se regresa a borrador, para que no
  contradiga el aviso de error.
- Etiqueta del precio en el aviso: **"Precio (MXN)"**, la misma de la caja de Meta Box.
- Transient por post y usuario (`dlr_faltantes_{post}_{usuario}`), 5 minutos.
- Verificado por HTTP (formularios reales con nonce, como `dev` y como `prueba`): los seis
  casos del paso 8, más un vehículo publicado al que se le quita la foto (pasa a borrador
  y conserva su slug) y el aviso que no se repite al recargar. Vehículos de prueba borrados.

## Criterio de aceptación
- No es posible publicar un vehículo sin marca, modelo, año, precio, kilometraje y
  foto principal.
- El aviso nombra los campos faltantes con sus etiquetas en español y no se repite.
- Kilometraje o precio en `0` no se consideran faltantes.
- PHPCS sin errores.
