# Entorno local de Dealer Demo (catálogo WordPress de autos semi nuevos).
# Uso: make <comando>   (make help para ver la lista)

-include .env

COMPOSE := docker compose
WPCLI   := $(COMPOSE) run --rm wpcli
DB_EXEC := $(COMPOSE) exec -T db mariadb -uroot -p"$(DB_ROOT_PASSWORD)"
DB_FILE ?= $(FILE)

.DEFAULT_GOAL := help
.PHONY: help check-env up down restart ps logs shell setup wp install lint lint-fix dist \
        db-shell db-export db-import reset

help: ## Muestra esta ayuda
	@grep -hE '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  \033[36mmake %-12s\033[0m %s\n", $$1, $$2}'

check-env:
	@test -f .env || { echo "Falta .env → cp .env.example .env"; exit 1; }

# --- Contenedores ---------------------------------------------------------

up: check-env ## Levanta el entorno
	$(COMPOSE) up -d
	@echo "Listo → $(or $(WP_URL),http://localhost:8080)  (si es la primera vez: make setup)"

down: ## Detiene el entorno (los datos se conservan)
	$(COMPOSE) down

restart: ## Reinicia WordPress
	$(COMPOSE) restart wordpress

ps: ## Estado de los servicios
	$(COMPOSE) ps

logs: ## Log de WordPress (debug.log) en vivo
	$(COMPOSE) exec wordpress tail -f wp-content/debug.log

shell: ## Terminal dentro del contenedor de WordPress
	$(COMPOSE) exec wordpress bash

# --- WordPress ------------------------------------------------------------

setup: check-env ## Instala y configura WordPress (idempotente)
	$(WPCLI) sh /scripts/setup-local.sh

wp: ## WP-CLI (make wp ARGS="plugin list")
	$(WPCLI) wp $(ARGS)

# --- Calidad y empaquetado ------------------------------------------------

install: check-env ## Instala PHPCS + WPCS (composer install)
	$(COMPOSE) run --rm composer install

lint: ## PHPCS: debe quedar en cero errores antes de cada commit
	$(COMPOSE) run --rm composer lint

lint-fix: ## Corrige automáticamente lo que pueda (phpcbf)
	$(COMPOSE) run --rm composer lint:fix

dist: ## Genera dist/ con el plugin y el child theme listos para subir
	$(COMPOSE) run --rm --entrypoint sh composer scripts/dist.sh

# --- Base de datos --------------------------------------------------------

db-shell: check-env ## Consola de MariaDB
	@$(COMPOSE) exec db mariadb -uroot -p"$(DB_ROOT_PASSWORD)" $(DB_NAME)

db-export: check-env ## Exporta la BD local a backups/ (no incluye las imágenes subidas)
	@f=backups/local-$$(date +%Y%m%d-%H%M).sql; \
	$(COMPOSE) exec -T db mariadb-dump -uroot -p"$(DB_ROOT_PASSWORD)" --single-transaction $(DB_NAME) > $$f \
	&& echo "Exportado → $$f"

db-import: check-env ## Reemplaza la BD local con un dump (make db-import FILE=backups/...sql)
	@test -n "$(DB_FILE)" || { echo "Indica el dump: make db-import FILE=backups/archivo.sql"; exit 1; }
	@test -f "$(DB_FILE)" || { echo "No existe $(DB_FILE)"; exit 1; }
	@echo "⚠ Se reemplaza la base '$(DB_NAME)' con $(DB_FILE)"
	@$(DB_EXEC) -e "DROP DATABASE IF EXISTS \`$(DB_NAME)\`; CREATE DATABASE \`$(DB_NAME)\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
	@$(DB_EXEC) $(DB_NAME) < "$(DB_FILE)"
	@echo "Importado"

reset: ## Borra contenedores, BASE DE DATOS y WordPress local (pide confirmación)
	@read -p "Esto borra contenedores, base de datos y WordPress local. Escribe 'si' para continuar: " ok; \
	[ "$$ok" = "si" ] || { echo "Cancelado"; exit 1; }
	$(COMPOSE) down -v --remove-orphans
