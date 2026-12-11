# Task 004: Rol `gestor_inventario` y capacidades del CPT

## Estado
done

## Descripción
Crear el rol `gestor_inventario` con sus capacidades y agregar esas mismas
capacidades al rol `administrator`. Sin esta task el CPT `vehiculo` es inutilizable:
usa `capability_type` propio, así que **ni el administrador puede ver el menú
"Vehículos"** hasta que existan las capacidades. Por eso va inmediatamente después
del CPT y antes de cualquier task que requiera capturar datos en el panel.

## Dependencias
- task-003 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 7.2 "Roles y permisos" (lista literal de capacidades)
- Tech Spec, sección 5.1 (`capability_type` y `map_meta_cap` del CPT)
- Tech Spec, sección 5.2 (capacidades de la taxonomía: `manage_marcas`, `assign_terms`)
- PRD, historia de usuario "Administrador de la agencia" y requerimiento 23

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-rol-gestor.php` con la clase
   `DLR_Rol_Gestor`.

2. Implementar un método que cree el rol y asigne capacidades, pensado para correr en
   el **hook de activación del plugin** (no en cada carga). Capacidades del rol
   `gestor_inventario`, exactamente las del Tech Spec 7.2:
   ```
   read, upload_files,
   edit_vehiculos, edit_others_vehiculos, edit_published_vehiculos, edit_private_vehiculos,
   publish_vehiculos, read_private_vehiculos,
   delete_vehiculos, delete_others_vehiculos, delete_published_vehiculos, delete_private_vehiculos,
   manage_marcas
   ```
   Nombre visible del rol: "Gestor de inventario".

3. En el mismo método, agregar **todas** esas capacidades al rol `administrator`
   (Tech Spec 7.2, primera viñeta). Sin esto el desarrollador no puede administrar
   vehículos.

4. Registrar el método en el hook de activación de `dlr-inventario.php`, junto al
   `flush_rewrite_rules()` de task-003.

5. **Compatibilidad hacia adelante:** agregar un mecanismo de versión de capacidades
   (por ejemplo la opción `dlr_caps_version`) que vuelva a aplicar las capacidades si
   la versión guardada es menor a la actual, ejecutado en `admin_init`. Así, cuando
   una task futura agregue una capacidad, no hay que desactivar y reactivar el plugin
   a mano.

6. Ocultar para el rol `gestor_inventario` los menús que no le corresponden
   (Tech Spec 7.2): Escritorio y sus widgets, Entradas, Páginas, Comentarios y
   Herramientas. Usar `admin_menu` con `remove_menu_page()`, aplicando la limpieza
   **solo** si el usuario actual tiene el rol `gestor_inventario` (nunca al
   administrador).

7. Redirigir al `gestor_inventario` a `edit.php?post_type=vehiculo` al iniciar sesión
   (Tech Spec 7.2). Usar el filtro `login_redirect`.

8. Confirmar por código lo que el gestor **no** puede hacer: editar el Aviso de
   Privacidad, los ajustes de la agencia, plugins, temas ni usuarios. No se le dan
   `manage_options`, `edit_pages`, `edit_theme_options`, `list_users` ni
   `activate_plugins`.

9. En `uninstall.php`, implementar la eliminación del rol `gestor_inventario` con
   `remove_role()` y la limpieza de las capacidades agregadas al `administrator`.
   **No eliminar vehículos ni adjuntos** (Tech Spec 3.2).

10. Verificar:
    ```
    docker compose run --rm wpcli plugin deactivate dlr-inventario
    docker compose run --rm wpcli plugin activate dlr-inventario
    docker compose run --rm wpcli role list
    docker compose run --rm wpcli cap list gestor_inventario
    ```
    - `gestor_inventario` aparece en `role list` con las 13 capacidades.
    - En `http://localhost:8080/wp-admin` **ya aparece el menú "Vehículos"** con el
      icono de carro, en la posición 5.
    - Entrando a Vehículos → Agregar vehículo, la pantalla carga con el **editor
      clásico** (no Gutenberg) y sin campo de título.
    - Crear un usuario de prueba con rol `gestor_inventario`
      (`wp user create prueba prueba@example.com --role=gestor_inventario`), entrar
      con él y confirmar que solo ve Vehículos, Marcas y Medios.

11. Correr `docker compose run --rm composer lint` — cero errores.

12. Commit:
    ```
    git commit -m "feat: crear rol gestor_inventario y capacidades del CPT vehiculo"
    ```

## Cambio aplicado durante la ejecución (29-sep-2026)
Con las 13 capacidades del spec, el gestor podía subir fotos pero no editarlas
(texto alternativo) ni borrarlas, porque WordPress exige `edit_posts` para eso.
Por decisión del desarrollador se agregó el filtro `map_meta_cap`
`DLR_Rol_Gestor::permitir_fotos_de_vehiculos()`: permite editar y borrar los
adjuntos que el gestor subió o que pertenecen a un vehículo, sin dar `edit_posts`.
Documentado en Tech Spec 7.2 y `DEVNOTES.md`.

## Criterio de aceptación
- El menú "Vehículos" es visible y usable para el administrador.
- El rol `gestor_inventario` existe, solo ve Vehículos/Marcas/Medios y es redirigido
  al listado de vehículos al entrar.
- PHPCS sin errores.
