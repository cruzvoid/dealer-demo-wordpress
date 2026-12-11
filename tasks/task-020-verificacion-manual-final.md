# Task 020: Verificación manual final de funcionalidad y seguridad

## Estado
pending

## Descripción
Recorrer el checklist completo de verificación manual del sitio antes de la entrega
final: funcionalidad, rendimiento, accesibilidad y seguridad.

**Por qué existe esta task:** el Tech Spec sección 9 omite el plan de pruebas
automatizadas por decisión del desarrollador (no hay PHPUnit ni Playwright), pero la
sección 13-9 registra explícitamente que **se recomienda reconsiderar al menos una
verificación manual de seguridad antes de la entrega final**. Esta task cubre ese
riesgo registrado sin introducir herramientas de prueba.

No se escribe código nuevo. Si algo falla, se corrige en la task correspondiente y se
documenta el error en `DEVNOTES.md` con el formato de `tasks/prompt-tasks.md`.

## Dependencias
- task-019 (el sitio debe estar desplegado en producción)
- todas las tasks anteriores completadas

## Contexto relevante
- Tech Spec, sección 9 "Plan de Pruebas" (por qué no hay pruebas automatizadas)
- Tech Spec, sección 13-9 (riesgo registrado que esta task mitiga)
- Tech Spec, sección 4.7 paso 7 (verificación mínima del despliegue)
- Tech Spec, sección 7.3 (tabla de rutas y accesos esperados)
- Tech Spec, sección 12.1 (metas de rendimiento)
- PRD, sección 7 "Métricas de éxito"

## Instrucciones

Ejecutar cada bloque **en producción** y marcar el resultado. Anotar cualquier fallo en
`DEVNOTES.md`.

### A. Catálogo (PRD 7 a 11)
1. La portada muestra la cuadrícula con todos los vehículos publicados.
2. Un vehículo en **Pendiente** o **Borrador** no aparece en el sitio, pero sigue en el
   panel (PRD 25).
3. Un vehículo en **Papelera** no aparece y es recuperable.
4. El filtro por marca funciona; el filtro por año funciona; combinados también. El de
   kilometraje **no aparece** (campo "Filtro de kilometraje" vacío, 07-oct-2026) y
   `/?km=40000` muestra el catálogo completo.
5. "Limpiar filtros" aparece solo con filtros activos y regresa al catálogo completo.
6. Una combinación sin resultados muestra "No encontramos vehículos con esos filtros."
   con el enlace "Ver todo el inventario".
7. Con más de 12 vehículos aparece la paginación numerada; cada página muestra 12 y
   los enlaces conservan los filtros (Tech Spec 6.1).
8. Al volver desde una ficha con el botón "atrás", se regresa a la misma página.
9. Con JavaScript desactivado: el filtro funciona con el botón "Filtrar" y la
   paginación funciona igual (son enlaces normales).

### B. Ficha del vehículo (PRD 12 a 18)
10. Cada vehículo tiene su propia URL `/autos/{marca}-{modelo}-{anio}/`.
11. La ficha muestra galería, marca, modelo, versión, año, precio en MXN, kilometraje y
    los demás campos capturados.
12. Un campo opcional vacío **no** genera una fila vacía ni un guion (Tech Spec 10.3).
13. La galería navega con flechas, miniaturas, teclado y deslizamiento táctil, y el
    contador coincide con la imagen visible.
14. "← Volver al catálogo" y el botón "atrás" del navegador regresan al catálogo.
15. El botón "Contactar por WhatsApp" abre `wa.me` con el mensaje precargado
    correcto, incluyendo la URL de la ficha. **Probarlo en un celular real.**
16. El botón flotante de WhatsApp está en todo el sitio con el mensaje genérico, y se
    oculta en la ficha en móvil (donde hay barra fija).

### C. Pie, contacto y legal (PRD 19 a 22)
17. El pie muestra dirección, teléfono y horario.
18. Solo aparecen las redes sociales que tienen URL configurada.
19. El mapa de Google Maps carga y muestra la ubicación correcta.
20. El enlace al **Aviso de Privacidad** es visible en el pie y en el menú del
    encabezado (escritorio y móvil), y la página tiene el texto aprobado, sin
    `[CORCHETES]`.

### D. Administración (PRD 23 a 27)
21. Un usuario con rol `gestor_inventario` puede agregar, editar, ocultar y eliminar
    vehículos.
22. El gestor **no** puede: editar el Aviso de Privacidad, entrar a Ajustes de la
    agencia, ver Entradas/Páginas/Herramientas, instalar plugins o temas, ni administrar
    usuarios.
23. Al iniciar sesión, el gestor llega directo al listado de vehículos.
24. Publicar un vehículo sin foto principal lo deja en borrador con el aviso que nombra
    los campos faltantes.
25. **Medir el tiempo de publicar un vehículo nuevo desde cero: debe ser menor a 10
    minutos** (PRD métrica de éxito).

### E. SEO y rendimiento (PRD 30 y 31; Tech Spec 12.1)
26. `/wp-sitemap.xml` incluye los vehículos publicados y **no** incluye usuarios.
27. Cada ficha tiene su título, meta descripción y Open Graph propios.
28. Compartir una URL de ficha por WhatsApp muestra la vista previa con foto y título.
29. La portada con filtros emite `noindex, follow` y canonical a `/`.
30. `/autos/inexistente/` responde **404** con "Este vehículo ya no está disponible."
31. `/autos/` redirige con **301** a `/`.
32. **PageSpeed Insights en móvil sobre la portada:** LCP < 2.5 s y peso inicial
    < 1.5 MB (Tech Spec 12.1). Anotar los números obtenidos.
33. La portada carga en **menos de 3 segundos** en conexión móvil (PRD métrica de éxito).
34. Las imágenes se sirven en **WebP** (conversión de LiteSpeed/QUIC.cloud).

### F. Seguridad (Tech Spec 7.3, 7.4 y 13-9)
35. `/wp-login.php` sin sesión responde **404**.
36. `/wp-admin` sin sesión responde **404**.
37. La ruta de login personalizada funciona y **no está cacheada** (probar entrando
    desde una ventana privada varias veces).
38. `/wp-json/wp/v2/users` sin sesión responde **401**:
    ```
    curl -s -o /dev/null -w '%{http_code}\n' https://<dominio>/wp-json/wp/v2/users
    ```
39. El resto de la API REST (`/wp-json/`) sigue respondiendo 200. `/?author=1` responde
    404, oEmbed de una ficha no trae `author_name` y el feed no muestra el usuario.
40. `xmlrpc.php` está deshabilitado: un `POST` con `pingback.ping` responde
    "requested method pingback.ping does not exist".
41. **Parámetros maliciosos en el filtro del catálogo** se ignoran sin error y sin
    reflejarse en el HTML:
    ```
    curl -s -o /dev/null -w '%{http_code}\n' "https://<dominio>/?marca=%27%20OR%201=1--&anio=abc&pagina=-5"
    curl -s "https://<dominio>/?marca=<script>alert(1)</script>" | grep -c '<script>alert'
    ```
    El segundo debe devolver `0`.
42. **Páginas fuera de rango o inválidas** no producen error: `/?pagina=999` muestra el
    estado vacío y `/?pagina=abc` la página 1, ambas con código 200.
43. Un visitante **no autenticado no puede ver** un vehículo en borrador (404).
44. HTTPS está forzado: `http://<dominio>` redirige a `https://`.
45. El editor de archivos del panel está deshabilitado (`DISALLOW_FILE_EDIT`):
    Apariencia → Editor de archivos de tema no existe.
46. El código fuente **no** anuncia la versión de WordPress (`<meta name="generator"`).
47. El escáner de malware de hPanel no reporta hallazgos.
48. Los respaldos automáticos de Hostinger están activos.

### G. Responsivo y accesibilidad (PRD 3; Tech Spec 10.8)
49. Probar la portada y una ficha en **375 px, 768 px y 1280 px**: 1, 2 y 3 columnas,
    sin desbordamiento horizontal.
50. Navegar el sitio completo **solo con el teclado**: el foco es visible en todo
    elemento interactivo y el orden es lógico.
51. Todas las imágenes tienen `alt` (las que no lo traían usan el generado
    `"{Marca} {Modelo} {Año} – foto {n}"`).
52. El contraste de texto cumple **AA** con la paleta final del cliente.

### Cierre
53. Registrar en `DEVNOTES.md` los fallos encontrados y su solución.
54. Anotar en el `README.md` los números reales de rendimiento obtenidos en el punto 32.
55. Confirmar que la tabla "Versiones instaladas" del `README.md` está completa y al día.
56. Commit final y tag de entrega (Tech Spec 8.4):
    ```
    git commit -m "docs: registrar resultados de la verificación manual final"
    git checkout main && git merge --no-ff develop
    git tag -a v1.0.0 -m "Entrega final"
    ```

## Criterio de aceptación
- Los 52 puntos de verificación revisados, con los fallos corregidos o documentados.
- Ninguna ruta protegida accesible sin sesión.
- Ningún parámetro malicioso produce error 500 ni se refleja en el HTML.
- Las metas de rendimiento del Tech Spec 12.1 medidas y registradas.
- Tag `v1.0.0` creado.
