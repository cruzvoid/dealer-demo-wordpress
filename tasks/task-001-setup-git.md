# Task 001: Inicializar repositorio Git y convenciones de versionado

## Estado
done

## Descripción
Convertir el directorio del proyecto en un repositorio Git con la estructura de
ramas, el `.gitignore` y la convención de commits definidos en el Tech Spec.
Mover el PRD y el Tech Spec a `tasks/` para que queden versionados junto a las
tasks. No se escribe código de la aplicación en esta task.

## Dependencias
- ninguna

## Contexto relevante
- Tech Spec, sección 8 "Estrategia de Versionado con Git" (repositorio, ramas, commits, tags)
- Tech Spec, sección 8.1 (qué se versiona y qué no, contenido de `.gitignore`)
- Tech Spec, sección 3.2 (el PRD y el Tech Spec viven en `tasks/`)
- Tech Spec, sección 4.10 paso 1 (la primera task inicializa Git)

## Instrucciones

1. Desde la raíz del proyecto, inicializar el
   repositorio con `main` como rama por defecto:
   ```
   git init -b main
   ```

2. Crear `.gitignore` en la raíz con exactamente este contenido (Tech Spec 8.1):
   ```
   .env
   vendor/
   dist/
   .DS_Store
   Thumbs.db
   *.log
   *.sql
   *.zip
   ```

3. Mover los tres documentos de la raíz a `tasks/` (el directorio `tasks/` ya existe
   con los archivos de tasks):
   ```
   git mv --force prd-sitio-web-dealership-autos-lujo.md tasks/   # o mv, antes del primer commit
   mv tech-spec-sitio-web-dealership-autos-lujo.md tasks/
   mv prompt-tasks.md tasks/
   ```
   Verificar que después de mover, la raíz solo contenga el directorio `tasks/` y
   `.gitignore`.

4. Crear `README.md` en la raíz con estas secciones vacías o mínimas (se llenan en
   tasks posteriores):
   - Título del proyecto
   - "Arranque del ambiente local" (se completa en task-002)
   - "Versiones instaladas" — tabla con columnas `Componente | Versión | Fecha de instalación`
     (se llena al instalar WordPress, Kadence, Meta Box, LiteSpeed Cache y WPS Hide Login)
   - "Despliegue" (se completa en task-019)

5. Hacer el primer commit siguiendo Conventional Commits (tipo en inglés,
   descripción en español, imperativo, sin punto final — Tech Spec 8.3):
   ```
   git add .
   git commit -m "chore: inicializar repositorio con PRD, tech spec y gitignore"
   ```

6. Crear la rama de trabajo `develop` a partir de `main` y quedarse en ella:
   ```
   git checkout -b develop
   ```
   **Todo el trabajo de las tasks siguientes se hace en `develop`.** `main` solo
   recibe merges cuando se despliega (Tech Spec 8.2).

7. ~~Crear el repositorio privado en GitHub y agregarlo como remoto.~~
   **Omitido por decisión del desarrollador (28-sep-2026):** el repositorio es
   solo local y privado. No se crea remoto ni se hace `git push`.

8. Crear `DEVNOTES.md` vacío en la raíz (solo el encabezado `# Notas de desarrollo`).
   Aquí se documentan los errores encontrados durante el proyecto con el formato
   definido en `tasks/prompt-tasks.md`, sección "Manejo de Errores durante una Task".

## Criterio de aceptación
- `git status` responde sin error y la rama actual es `develop`.
- `git log` muestra al menos un commit con formato Conventional Commits.
- Los tres documentos (`prd-*.md`, `tech-spec-*.md`, `prompt-tasks.md`) están en `tasks/`.
- `README.md` y `DEVNOTES.md` existen en la raíz.
