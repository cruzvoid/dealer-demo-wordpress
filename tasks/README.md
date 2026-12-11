# Índice de tasks

Estado de todas las tasks del proyecto. **Actualizar la columna "Estado" aquí y en el
archivo de la task al cerrarla**, según el procedimiento de `prompt-tasks.md`
("Cierre de una Task").

Estados posibles: `pending` · `in-progress` · `done`

Las tasks 021 a 026 se agregaron después del plan original. La 019 y la 020 no se
ejecutaron: el proyecto se cerró antes del despliegue (`docs/bitacora.md`).

| # | Task | Estado | Dependencias |
|---|---|---|---|
| 001 | [Inicializar Git y convenciones](task-001-setup-git.md) | done | — |
| 002 | [Docker y estructura del proyecto](task-002-setup-docker-scaffolding.md) | done | 001 |
| 003 | [CPT `vehiculo` y taxonomía `marca`](task-003-cpt-vehiculo-taxonomia-marca.md) | done | 002 |
| 004 | [Rol `gestor_inventario` y capacidades](task-004-rol-gestor-capacidades.md) | done | 003 |
| 005 | [Campos personalizados (Meta Box)](task-005-campos-meta-box.md) | done | 004 |
| 006 | [Título y slug automáticos](task-006-titulo-slug-automaticos.md) | done | 005 |
| 007 | [Validación al publicar](task-007-validacion-publicacion.md) | done | 006 |
| 008 | [Helpers de formato y WhatsApp](task-008-helpers-formato.md) | done | 005 |
| 009 | [Ajustes de la agencia](task-009-ajustes-agencia.md) | done | 008 |
| 010 | [Consulta única del catálogo](task-010-catalogo-query.md) | done | 008 |
| 011 | [Base del child theme](task-011-child-theme-base.md) | done | 002, 010 |
| 012 | [Portada: filtro, cuadrícula, tarjetas](task-012-portada-catalogo.md) | done | 010, 011 |
| 013 | [Endpoint REST y "Ver más"](task-013-endpoint-rest-ver-mas.md) | done | 011, 012 |
| 014 | [Ficha del vehículo](task-014-ficha-vehiculo.md) | done | 006, 009, 011 |
| 015 | [Galería de fotografías](task-015-galeria-fotografias.md) | done | 014 |
| 016 | [Shortcodes, header, footer, flotante](task-016-shortcodes-header-footer.md) | done | 009, 011 |
| 017 | [SEO nativo y 404](task-017-seo-404.md) | done | 012, 014 |
| 018 | [Endurecimiento de seguridad](task-018-endurecimiento-seguridad.md) | done | — |
| 019 | [Despliegue a Hostinger](task-019-despliegue-hostinger.md) | pending | 017, 018, 026 |
| 020 | [Verificación manual final](task-020-verificacion-manual-final.md) | pending | 019 |
| 021 | [Paginación numerada](task-021-paginacion-numerada.md) | done | 012, 013 |
| 022 | [Filtro por kilometraje](task-022-filtro-kilometraje.md) | done | 009, 010, 012, 021 |
| 023 | [Aviso de Privacidad y menú](task-023-aviso-privacidad-menu.md) | done | — |
| 024 | [Diseño: base global](task-024-diseno-base-global.md) | done | 016, 017, 023 |
| 025 | [Diseño: portada](task-025-diseno-portada.md) | done | 024 |
| 026 | [Diseño: ficha del vehículo](task-026-diseno-ficha.md) | done | 024, 025 |

## Dos desviaciones respecto a `prompt-tasks.md`, y por qué

1. **El rol va en la task-004, no al final.** El CPT `vehiculo` usa
   `capability_type` propio con `map_meta_cap => true` (Tech Spec 5.1). Hasta que
   existan las capacidades, **ni el administrador ve el menú "Vehículos"**: las tasks
   005 a 007 serían imposibles de probar. Por eso el rol sube justo después del CPT.

2. **El endpoint REST va en la task-013, después de la portada.** El endpoint devuelve
   HTML reutilizando `template-parts/catalogo/tarjeta.php` (Tech Spec 3.3 y 6.2), así
   que la plantilla tiene que existir antes. *(El endpoint se eliminó en la task-021 al
   cambiar a paginación numerada.)*

## Sobre las tasks de pruebas

`prompt-tasks.md` pide tasks separadas de pruebas de funcionalidad y de seguridad,
pero el Tech Spec sección 9 omite el plan de pruebas automatizadas por decisión del
desarrollador. La sección 13-9 del Tech Spec registra ese riesgo y recomienda
**al menos una verificación manual de seguridad antes de la entrega final**.

Solución adoptada: una sola **task-020** de verificación manual que cubre
funcionalidad, rendimiento, accesibilidad y seguridad, sin introducir PHPUnit,
Playwright ni otras herramientas.
