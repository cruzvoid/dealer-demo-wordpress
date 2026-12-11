# Regla: Generar Tasks de Implementación

## Objetivo

Guiar a un asistente de IA en la generación de una lista de tasks de implementación
a partir de un PRD y un Tech Spec existentes. Cada task debe ser pequeña, concreta
y ejecutable por cualquier agente de IA (Claude Code, GitHub Copilot, Cursor,
Windsurf, etc.) o desarrollador humano, en una sola sesión y sin necesidad de
tomar decisiones técnicas por su cuenta.

## Proceso

1. **Recibir PRD y Tech Spec:** El usuario proporciona ambos documentos.
2. **Analizar y planificar:** La IA analiza los documentos e identifica todas las
   unidades de trabajo necesarias para completar el proyecto.
3. **Generar las tasks:** Crear un archivo `.md` por cada task, ordenadas y numeradas.
4. **Guardar las tasks:** Cada archivo se guarda en `/tasks/` con el formato
   `task-[NNN]-[nombre-corto].md`.

---

## Reglas para Generar Tasks

### Tamaño y alcance
- Cada task debe tener **un solo objetivo claro**.
- Si para completar una task se necesitan crear más de 4 archivos nuevos
  o tomar decisiones técnicas, **dividirla en tasks más pequeñas**.
- Una task bien definida debe poder completarse en una sola sesión de trabajo.

### Orden lógico
Las tasks deben seguir un orden que respete las dependencias del proyecto.
El orden obligatorio es:

```
0. Setup de versionado (Git: rama inicial, convención de commits)
1. Setup e inicialización del proyecto
   → Debe reflejar exactamente cómo se levanta el ambiente según el Tech Spec
   → Si el proyecto usa contenedores, configurarlos aquí
   → Si se instala en el host, documentar los pasos exactos
   → No asumir el método de instalación: leerlo del Tech Spec sección "Ambiente"
2. Configuración de base de datos y migraciones
3. Modelos y entidades del dominio
4. Acceso a datos (repositorios o equivalente)
5. Lógica de negocio (servicios o casos de uso)
6. Endpoints o controladores de la API
7. Validaciones
8. Autenticación y seguridad
9. Frontend (si aplica, de menor a mayor complejidad)
10. Pruebas de funcionalidad (según plan de pruebas del Tech Spec)
11. Pruebas de seguridad (según plan de pruebas del Tech Spec)
```

### Dependencias
- Si una task depende de otra, documentarlo explícitamente.
- Nunca asumir que el implementador inferirá el orden correcto por sí solo.

---

## Estructura de Cada Task

Cada archivo `task-[NNN]-[nombre].md` debe contener:

```markdown
# Task [NNN]: [Título descriptivo]

## Estado
pending | in-progress | done

## Descripción
Explicación clara y concreta de qué se debe implementar en esta task.
Sin ambigüedades. Lo suficientemente detallada para que cualquier agente
de IA o desarrollador humano pueda ejecutarla sin interpretaciones.

## Dependencias
- task-001 (debe estar completada antes de ejecutar esta)
- (o "ninguna" si es independiente)

## Contexto relevante
Referencias específicas al PRD y Tech Spec que aplican a esta task.
Por ejemplo:
- Ver sección "Ambiente de Desarrollo" en tech-spec.md
- Ver sección "Esquema de BD" en tech-spec.md
- Ver requerimiento funcional #3 en prd.md

## Instrucciones
Pasos concretos que se deben seguir para completar esta task.
Ser explícito: qué crear, qué modificar, qué convenciones aplicar.
Estos pasos deben poder ser seguidos tanto por un agente de IA como
por un desarrollador humano que se incorpore al proyecto.
```

---

## Cómo Usar las Tasks

### Al iniciar una nueva sesión de trabajo

Antes de ejecutar cualquier task, el agente **siempre debe preguntar**:

```
¿Cuál es el estado actual del proyecto?
¿Qué tasks están completadas, en progreso o pendientes?
¿Hubo algún problema o cambio desde la última sesión?
```

Esto garantiza que el agente tenga contexto real del proyecto antes de actuar,
especialmente cuando hay múltiples desarrolladores o sesiones separadas.

Proporcionar siempre como contexto:
1. El archivo de memoria del proyecto (CLAUDE.md, .cursorrules, copilot-instructions.md, etc.)
2. El `prd-[feature].md` correspondiente
3. El `tech-spec-[feature].md` correspondiente
4. La task específica a ejecutar

Ejemplo de instrucción genérica:
```
Antes de comenzar, pregúntame el estado actual del proyecto.
Luego, usando el contexto del proyecto, el PRD y el Tech Spec,
ejecuta las instrucciones de la task-003-crear-entidades.md
```

---

## Manejo de Errores durante una Task

Cuando ocurra un error durante la ejecución de una task:

1. **Pausar** — No continuar con pasos siguientes hasta resolver el error.
2. **Analizar junto al agente** — Compartir el error completo con el agente
   y trabajar en conjunto para identificar la causa raíz.
3. **Resolver** — Aplicar la solución acordada.
4. **Documentar** — Registrar el error y su solución en el archivo `DEVNOTES.md`
   usando el siguiente formato:

```markdown
## Error: [descripción corta]
- **Fecha:** YYYY-MM-DD
- **Task:** task-[NNN]-[nombre]
- **Descripción del error:** (mensaje exacto o comportamiento)
- **Causa raíz:** (qué lo originó)
- **Solución aplicada:** (qué se hizo para resolverlo)
- **Notas adicionales:** (lecciones aprendidas, referencias, etc.)
```

El archivo `DEVNOTES.md` vive en la raíz del proyecto y acumula todos los errores
encontrados. Sirve como referencia para el equipo actual y como insumo valioso
para futuros proyectos con stacks similares.

---

## Cierre de una Task

Al terminar la implementación de una task, seguir estos pasos **en orden**:

1. **Revisar el código** — Verificar que lo implementado corresponde exactamente
   a las instrucciones de la task.
2. **Probar la funcionalidad** — Ejecutar y validar manualmente que funciona
   según lo esperado. No marcar como done sin haber probado.
3. **Resolver pendientes** — Si hay algo que no funciona, resolver antes de cerrar.
4. **Hacer commit** — Siguiendo la convención de Git definida en el Tech Spec.
5. **Marcar como done** — Pedirle al agente que actualice el estado de la task
   a `done` en su archivo `.md`.
6. **Proponer la siguiente** — El agente debe indicar cuál es la próxima task
   disponible según las dependencias.

Ejemplo de instrucción al agente para cerrar:
```
La funcionalidad fue probada y está correcta.
Haz commit con el mensaje correspondiente según las convenciones del proyecto,
marca la task-003 como done y dime cuál es la siguiente task a ejecutar.
```

---

## Salida Esperada

- **Formato:** Un archivo Markdown (.md) por task
- **Ubicación:** `/tasks/`
- **Nombre de archivos:** `task-[NNN]-[nombre-corto].md`
  - NNN: número de 3 dígitos (001, 002, 003...)
  - nombre-corto: 2 a 4 palabras en kebab-case que describan la task

## Ejemplo de tasks generadas para un proyecto típico

```
/tasks
  task-001-setup-git.md
  task-002-setup-proyecto.md
  task-003-configurar-base-datos.md
  task-004-crear-entidades.md
  task-005-crear-repositorios.md
  task-006-servicios-negocio.md
  task-007-endpoints-api.md
  task-008-validaciones.md
  task-009-autenticacion.md
  task-010-frontend-base.md
  task-011-frontend-vistas.md
  task-012-pruebas-funcionalidad.md
  task-013-pruebas-seguridad.md
```

---

## Instrucciones Finales

1. **Siempre** lee el PRD y el Tech Spec completos antes de generar las tasks.
2. **Leer la sección "Ambiente de Desarrollo"** del Tech Spec antes de generar
   la task de setup. La task-001 debe reflejar exactamente ese ambiente.
3. **No generes tasks demasiado grandes.** Si dudas, divídela.
4. **Sé explícito en las instrucciones.** Nadie debe inferir nada.
5. **Respeta el orden lógico** de dependencias entre tasks.
6. El estado inicial de toda task recién creada es **`pending`**.
7. Las tasks deben ser lo suficientemente atómicas para que **cualquier persona
   o agente de IA del equipo pueda tomarla y ejecutarla** con solo leer el PRD,
   el Tech Spec y el archivo de configuración del proyecto.
