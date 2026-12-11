# Task 006: Título y slug automáticos del vehículo

## Estado
done

## Descripción
Generar automáticamente el `post_title` y el `post_name` (slug) de cada vehículo a
partir de sus campos, para que el administrador no tenga que escribirlos y para que
cada vehículo tenga una URL amigable y estable del tipo
`/autos/bmw-x5-2022/`.

El slug **se fija al publicar por primera vez** y no vuelve a cambiar, aunque
después se edite el modelo o el año. Esto evita romper enlaces ya indexados por
Google.

## Dependencias
- task-005 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 5.1 (columnas `post_title` y `post_name`, y la regla de que el
  slug se fija al publicar)
- Tech Spec, sección 5.3, última viñeta (comportamiento de `class-titulo-slug.php`,
  prioridad 20, meta `_dlr_slug_fijo`, cómo evitar la recursión)
- Tech Spec, sección 10.1 (identificadores sin acentos)
- PRD, requerimiento 12 (enlace único y amigable con marca, modelo y año)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-titulo-slug.php` con la clase
   `DLR_Titulo_Slug`, enganchada a `save_post_vehiculo` con **prioridad 20**
   (después de que Meta Box haya guardado los campos, antes de la validación de
   task-007 que va en prioridad 30).

2. Salir temprano sin hacer nada si:
   - es un autoguardado (`wp_is_post_autosave`) o una revisión (`wp_is_post_revision`)
   - el post type no es `vehiculo`
   - el usuario no tiene permiso de editar ese post

3. **Generar el `post_title`** en cada guardado con este formato
   (Tech Spec 5.1):
   ```
   {Marca} {Modelo} {Versión} {Año}
   ```
   - La marca se obtiene del término de la taxonomía `marca` asignado al post
     (`wp_get_post_terms`), usando el `name` del término con su capitalización
     oficial ("Mercedes-Benz").
   - El modelo, la versión y el año se leen con `get_post_meta()`.
   - **La versión se omite si está vacía.** Ejemplo con versión:
     `BMW X5 xDrive40i 2022`. Sin versión: `BMW X5 2022`.
   - Colapsar espacios dobles y recortar extremos.
   - Si faltan marca, modelo o año, no construir un título a medias: dejar el
     título existente sin cambios (la validación de task-007 impedirá publicarlo).

4. **Generar el `post_name` (slug)** solo si el post **no** tiene la meta
   `_dlr_slug_fijo`:
   ```php
   sanitize_title( "{marca} {modelo} {anio}" )   // → bmw-x5-2022
   ```
   - No incluir la versión en el slug (Tech Spec 5.1).
   - WordPress agrega `-2`, `-3` automáticamente si el slug se repite; no
     implementar lógica propia de unicidad.
   - Si el post **sí** tiene `_dlr_slug_fijo`, no tocar el slug nunca más.

5. **Fijar el slug al publicar por primera vez:** cuando el `post_status` pase a
   `publish` y el post no tenga aún `_dlr_slug_fijo`, guardar
   `update_post_meta( $post_id, '_dlr_slug_fijo', 1 )`. La meta empieza con `_` para
   que sea privada y no se muestre en el panel (Tech Spec 10.1).

6. **Evitar la recursión infinita** (Tech Spec 5.3): `wp_update_post()` vuelve a
   disparar `save_post`. Envolver la llamada con:
   ```php
   remove_action( 'save_post_vehiculo', array( $this, 'metodo' ), 20 );
   wp_update_post( array( 'ID' => $post_id, 'post_title' => $titulo, 'post_name' => $slug ) );
   add_action( 'save_post_vehiculo', array( $this, 'metodo' ), 20 );
   ```
   No usar `$wpdb->update` directo: se perderían los hooks de limpieza de caché.

7. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

8. Verificar manualmente:
   - Crear un vehículo nuevo con marca BMW, modelo `X5`, versión `xDrive40i`, año
     `2022`. Guardar como borrador → el título en el listado debe ser
     `BMW X5 xDrive40i 2022`.
   - Publicarlo → la URL debe ser `http://localhost:8080/autos/bmw-x5-2022/` y debe
     cargar (aunque todavía sin plantilla propia; se verá con el diseño de Kadence).
   - Cambiar el modelo a `X6` y actualizar → el **título** cambia a
     `BMW X6 xDrive40i 2022`, pero la **URL sigue siendo** `/autos/bmw-x5-2022/`.
   - Confirmar la meta fija:
     ```
     docker compose run --rm wpcli post meta get <ID> _dlr_slug_fijo
     ```
     Debe devolver `1`.
   - Crear un segundo vehículo con los mismos marca/modelo/año y confirmar que su
     slug queda como `bmw-x5-2022-2`.
   - Confirmar que no hay bucle infinito: el guardado responde normal y
     `wp-content/debug.log` no crece con errores de memoria o tiempo excedido.

9. Correr `docker compose run --rm composer lint` — cero errores.

10. Commit:
    ```
    git commit -m "feat: generar título y slug automáticos del vehículo"
    ```

## Nota: vehículos creados antes de esta task (agregada 29-sep-2026)
Los vehículos sembrados en task-005 (o capturados a mano antes de esta task) quedan sin
título y con slug = ID o `borrador-automatico`. **No borrarlos**: basta con volver a
guardarlos para que corra la lógica nueva (en el panel, abrir y "Actualizar"). Por WP-CLI
hay que pasar un campo y un usuario, porque el hook exige permiso de edición y
`wp post update` sin campos falla con "Need some fields to update":
```
docker compose run --rm wpcli post update <ID> --post_status=publish --user=dev
```
Aplicado el 29-sep-2026 a los 3 vehículos sembrados (49, 54, 59).

## Criterio de aceptación
- El título se arma solo, con la versión omitida cuando está vacía.
- La URL de un vehículo publicado es `/autos/{marca}-{modelo}-{anio}/` y ya no cambia.
- `_dlr_slug_fijo` vale `1` después de la primera publicación.
- Sin recursión ni errores en `debug.log`.
- PHPCS sin errores.
