# Task 003: Registrar el CPT `vehiculo` y la taxonomía `marca`

## Estado
done

## Descripción
Crear el Custom Post Type `vehiculo` y la taxonomía `marca` que lo clasifica, con
los argumentos exactos del Tech Spec. Es la base de datos del proyecto: todo el
inventario vive aquí. No se crean tablas propias.

**Nota importante:** al terminar esta task el menú "Vehículos" **todavía no será
visible** en el panel, porque el CPT usa capacidades propias (`capability_type`)
que aún no existen en ningún rol. Eso es esperado y lo resuelve task-004. No
intentes "arreglarlo" cambiando el CPT.

## Dependencias
- task-002 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 5.1 "Custom Post Type `vehiculo`" (tabla de columnas y bloque
  `register_post_type` literal)
- Tech Spec, sección 5.2 "Taxonomía `marca`" (bloque `register_taxonomy` literal)
- Tech Spec, sección 3.2 y 10.1 (nombres de archivos y clases)
- PRD, requerimientos 12 y 23 (cada vehículo es un post con su propia página y enlace)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-cpt-vehiculo.php` con la clase
   `DLR_CPT_Vehiculo`:
   - Registrar el post type `vehiculo` en el hook `init` con **exactamente** los
     argumentos del bloque del Tech Spec 5.1. Puntos que no se pueden cambiar:
     - `'has_archive' => false` (el catálogo vive en la portada, no en un archivo)
     - `'rewrite' => array( 'slug' => 'autos', 'with_front' => false )`
     - `'supports' => array( 'editor', 'thumbnail', 'revisions' )` — **sin `'title'`**,
       porque el título se genera automáticamente (task-006)
     - `'show_in_rest' => false` (editor clásico, sin exposición en `/wp/v2`)
     - `'capability_type' => array( 'vehiculo', 'vehiculos' )` y `'map_meta_cap' => true`
     - `'menu_icon' => 'dashicons-car'`, `'menu_position' => 5`
   - Todas las etiquetas (`labels`) en español: "Vehículos", "Vehículo",
     "Agregar vehículo", "Editar vehículo", etc., envueltas en `__()` con text
     domain `dlr` (Tech Spec 10.1).

2. En la misma clase, desactivar el editor de bloques para este post type:
   ```php
   add_filter( 'use_block_editor_for_post_type', /* → false solo si $post_type === 'vehiculo' */ );
   ```
   La captura ocurre en una sola pantalla con el editor clásico y los campos de
   Meta Box (task-005).

3. En la misma clase, redirigir `/autos/` sin slug a `/` con código **301**
   (Tech Spec 5.1, última viñeta). Usar el hook `template_redirect` comprobando que
   se trata del archivo del CPT o de la URL `/autos/` exacta.

4. Crear `plugins/dlr-inventario/includes/class-taxonomia-marca.php` con la clase
   `DLR_Taxonomia_Marca`:
   - Registrar la taxonomía `marca` para el post type `vehiculo` en `init`, con
     **exactamente** los argumentos del Tech Spec 5.2. Puntos que no se pueden cambiar:
     - `'hierarchical' => false`
     - `'public' => false` (no hay páginas de archivo por marca, y por eso la
       taxonomía no aparece en el sitemap)
     - `'show_ui' => true`, `'show_admin_column' => true`
     - `'meta_box_cb' => false` (la marca se captura con el campo de Meta Box, task-005)
     - `'rewrite' => false`, `'show_in_rest' => false`
     - El array `capabilities` con `manage_marcas` / `edit_vehiculos` tal como está
       en el Tech Spec
   - Etiquetas en español ("Marcas", "Marca") con `__()` y text domain `dlr`.
   - Registrar la taxonomía **antes** o en el mismo hook `init` que el CPT.

5. En `dlr-inventario.php`, agregar los `require_once` de ambos archivos y la
   instanciación de las dos clases.

6. En el **hook de activación** del plugin (y solo ahí), llamar `flush_rewrite_rules()`
   después de que el CPT y la taxonomía queden registrados (Tech Spec 5.1). Nunca
   llamarlo en `init` ni en cada carga.

7. Verificar sin depender del panel (el menú aún no es visible, ver la nota de arriba):
   ```
   docker compose run --rm wpcli post-type list
   docker compose run --rm wpcli taxonomy list
   ```
   `vehiculo` y `marca` deben aparecer en las listas.

8. Desactivar y reactivar el plugin para disparar el `flush_rewrite_rules()`:
   ```
   docker compose run --rm wpcli plugin deactivate dlr-inventario
   docker compose run --rm wpcli plugin activate dlr-inventario
   ```

9. Correr `docker compose run --rm composer lint` — cero errores de PHPCS.

10. Commit:
    ```
    git commit -m "feat: registrar CPT vehiculo y taxonomía marca"
    ```

## Criterio de aceptación
- `wp post-type list` incluye `vehiculo`; `wp taxonomy list` incluye `marca`.
- Sin errores en `wp-content/debug.log`.
- PHPCS sin errores.
- El menú "Vehículos" aún no aparece en el panel — correcto en esta etapa.
