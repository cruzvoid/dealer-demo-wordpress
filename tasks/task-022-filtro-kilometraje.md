# Task 022: Filtro por kilometraje con cortes administrables

## Estado
done

## Descripción
Agregar a la portada un tercer filtro, **kilometraje máximo** ("Hasta 40,000 km"), junto
a marca y año. Los cortes del filtro los define el **administrador** en Ajustes → Ajustes
de la agencia; si el campo queda vacío, el filtro no se muestra.

Cambio de alcance acordado con el desarrollador el 06-oct-2026: el PRD dejaba el
filtro por kilometraje en "No objetivos" para una entrega posterior.

## Dependencias
- task-009 (Ajustes de la agencia), task-010 (consulta del catálogo), task-012
  (portada) y task-021 (paginación). Todas completadas.

## Contexto relevante
- Tech Spec 5.4 (opción `dlr_ajustes`), 6.1 (parámetros GET), 10.8 (filtro), 12.3
  (`noindex, follow` con filtros)
- PRD 5 "No objetivos" (filtros avanzados)

## Instrucciones

1. **Ajuste `km_cortes`** en `DLR_Ajustes`, sección nueva "Catálogo":
   - Campo de texto "Filtro de kilometraje": kilometrajes máximos separados por comas.
     Ejemplo `20000, 40000, 60000, 80000, 100000`. Se toleran comas de miles
     (`20,000, 40,000`) y espacios.
   - Se guarda como **lista de enteros**: positivos, hasta 999,999, sin duplicados,
     ordenados de menor a mayor y máximo 8. Vacío = filtro apagado.
   - Si hay texto que no es número ("veinte mil"), se conserva el valor anterior y se
     muestra un aviso, igual que con WhatsApp. Si hay más de 8, se guardan los 8
     primeros y se avisa.
   - En el panel se muestra como texto separado por comas.

2. **`DLR_Catalogo_Query`:**
   - `km_cortes(): int[]`: lee `dlr_ajuste( 'km_cortes' )` y devuelve solo enteros
     positivos (defensivo ante datos corruptos).
   - `sanear_filtros()`: nuevo parámetro `km`; solo se acepta si está en
     `km_cortes()`, si no se ignora (0).
   - `args()`: con `km`, condición `dlr_kilometraje <= km` (`NUMERIC`). Con año y
     kilometraje juntos, `meta_query` con `relation => AND`.

3. **`filtro.php`:** tercer `<select name="km">` ("Cualquier kilometraje" y
   "Hasta {km formateado}" por corte), solo si hay cortes. "Limpiar filtros" también
   aparece con `km`. El autoenvío de `catalogo.js` ya funciona con cualquier select.

4. **`paginacion.php`:** conservar `km` en los enlaces.

5. **`class-seo.php`:** `noindex, follow` también con `km`.

6. **CSS:** los tres selects se acomodan en escritorio y móvil.

7. **Documentación:** PRD (quitar kilometraje de "No objetivos"), Tech Spec 5.4 (clave
   `km_cortes`), 6.1 (parámetro `km`), 10.8 (filtro con tres selects), task-019
   (capturar los cortes en producción) y task-020 (verificación).

8. **Local:** capturar `20000, 40000, 60000, 80000, 100000` como valores iniciales.

9. Verificar:
   - Guardar cortes válidos, con comas de miles, con texto inválido (aviso y valor
     anterior), con más de 8 (aviso) y vacío (el filtro desaparece).
   - `/?km=40000` muestra solo vehículos con kilometraje ≤ 40,000; combinado con
     marca y año; `/?km=12345` (no configurado) y `/?km=abc` se ignoran.
   - Paginación conserva `km`; `noindex, follow` con `km`; sin JavaScript funciona con
     el botón "Filtrar".
   - El gestor de inventario no puede abrir Ajustes de la agencia.

10. `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat(catalogo): agregar filtro por kilometraje con cortes administrables"
    ```

## Cambios aplicados durante la ejecución (06-oct-2026)
- **Interpretación de la entrada:** cada número se reconoce con
  `/\d{1,3}(?:,\d{3})+(?!\d)|\d+/`, así que `20,000, 40,000` y `20000,40000` funcionan.
  Lo que no sea número ni separador (coma, punto y coma, espacio) invalida el campo:
  "veinte mil", `-5000`, `2.5`. Un espacio como separador de miles (`100 000`) tampoco
  se acepta: se lee como `100` y `000`, y el `0` está fuera de rango. El aviso indica el
  formato correcto.
- **Valores fuera de rango** (0 o más de 999,999) conservan el valor anterior con aviso.
- **Más de 8:** se guardan los 8 más bajos, con aviso de tipo "warning".
- **CSS:** no hizo falta cambiarlo. Los selects ya usan `flex: 1 1 180px` con máximo
  de 260 px: en escritorio caben los tres en una fila y en móvil cada uno ocupa su fila.
- **`noindex`:** `?km=` con un valor no configurado también lleva `noindex, follow`
  (se revisa la entrada cruda, igual que `?marca=inexistente`).
- Verificado por HTTP con el formulario real de Ajustes y su nonce: los casos de
  guardado anteriores, los demás ajustes intactos y el gestor con 403 en Ajustes. En
  la portada: `?km=20000` → Nissan y Porsche; `?km=40000` → +BMW; `?km=100000` → los 5;
  combinado con `marca=bmw` y con `anio=2023`; `?km=12345`, `?km=abc` y `?km[]=` se
  ignoran; la opción elegida queda seleccionada; "Limpiar filtros" aparece; la
  paginación conserva `km`; campo vacío → sin `<select>` y `?km=` ignorado.
- **Pendiente del desarrollador:** revisión visual del filtro con tres selects en el
  navegador (375/768/1280 px).

## Criterio de aceptación
- El administrador define los cortes; vacío oculta el filtro.
- El filtro funciona solo y combinado, con y sin JavaScript, y la paginación lo conserva.
- Valores fuera de la lista configurada se ignoran sin error.
- PHPCS sin errores.
