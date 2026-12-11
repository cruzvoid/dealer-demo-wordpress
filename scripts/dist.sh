#!/bin/sh
# Genera dist/ con el plugin y el child theme listos para subir por SFTP (Tech Spec 4.7).
# POSIX sh, solo tar y cp. Corre en el contenedor composer desde la raíz del repo.
#
# Uso: docker compose run --rm --entrypoint sh composer scripts/dist.sh

set -eu
set -f # Sin expansión de comodines: los patrones de .distignore se pasan tal cual a tar.

cd "$(dirname "$0")/.."

rm -rf dist
mkdir -p dist

empaquetar() {
	origen_padre=$1
	nombre=$2
	excluir=$(mktemp)

	# Cada patrón de .distignore se aplica en cualquier nivel del árbol.
	# El propio .distignore tampoco se sube.
	for patron in $(cat "$origen_padre/$nombre/.distignore") .distignore; do
		printf '%s\n*/%s\n' "$patron" "$patron" >> "$excluir"
	done

	tar -C "$origen_padre" -X "$excluir" -cf - "$nombre" | tar -C dist -xf -
	rm -f "$excluir"
	echo "==> dist/$nombre"
}

empaquetar plugins dlr-inventario
empaquetar themes dlr-kadence-child
