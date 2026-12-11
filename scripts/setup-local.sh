#!/bin/sh
# Instalación y configuración inicial del ambiente local (Tech Spec 4.5).
# Corre dentro del contenedor wpcli (Alpine, POSIX sh). Es idempotente.
#
# Uso: docker compose run --rm wpcli sh /scripts/setup-local.sh

set -eu

# El usuario 33 (www-data) no tiene HOME escribible: caché de WP-CLI en /tmp.
export WP_CLI_CACHE_DIR=/tmp/wp-cli-cache
# Indica a WP-CLI que Apache tiene mod_rewrite, para que `rewrite structure --hard` escriba .htaccess.
export WP_CLI_CONFIG_PATH=/scripts/wp-cli.yml

paso() {
	echo "==> $*"
}

# 1. Esperar a que la imagen wordpress cree wp-config.php.
intentos=0
until [ -f /var/www/html/wp-config.php ]; do
	intentos=$((intentos + 1))
	if [ "$intentos" -gt 60 ]; then
		echo "ERROR: no apareció /var/www/html/wp-config.php tras 120 s. ¿Está corriendo 'docker compose up -d'?" >&2
		exit 1
	fi
	sleep 2
done
paso "1. wp-config.php disponible"

# 2. Instalar WordPress.
if ! wp core is-installed 2>/dev/null; then
	wp core install \
		--url="$WP_URL" \
		--title="Dealer Demo" \
		--admin_user="$WP_ADMIN_USER" \
		--admin_password="$WP_ADMIN_PASSWORD" \
		--admin_email="$WP_ADMIN_EMAIL" \
		--skip-email
fi
paso "2. WordPress instalado"

# 3. Idioma español de México.
if ! wp language core is-installed es_MX; then
	wp language core install es_MX
fi
if [ "$(wp option get WPLANG 2>/dev/null)" != 'es_MX' ]; then
	wp site switch-language es_MX >/dev/null
fi
paso "3. Idioma es_MX activo"

# 4. Tema padre Kadence y child theme.
if ! wp theme is-installed kadence; then
	wp theme install kadence
fi
if ! wp theme is-active dlr-kadence-child; then
	wp theme activate dlr-kadence-child
fi
paso "4. Kadence instalado y dlr-kadence-child activo"

# 5. Plugins: Meta Box y dlr-inventario.
if ! wp plugin is-installed meta-box; then
	wp plugin install meta-box
fi
if ! wp plugin is-active meta-box; then
	wp plugin activate meta-box
fi
if ! wp plugin is-active dlr-inventario; then
	wp plugin activate dlr-inventario
fi
paso "5. Meta Box y dlr-inventario activos"

# 6. Enlaces permanentes.
wp rewrite structure '/%postname%/' --hard >/dev/null
paso "6. Enlaces permanentes /%postname%/"

# 7. Página "Inicio" como portada.
inicio_id=$(wp post list --post_type=page --name=inicio --post_status=any --field=ID --posts_per_page=1)
if [ -z "$inicio_id" ]; then
	inicio_id=$(wp post create --post_type=page --post_title='Inicio' --post_name=inicio --post_status=publish --porcelain)
fi
wp option update show_on_front page >/dev/null
wp option update page_on_front "$inicio_id" >/dev/null
paso "7. Página Inicio (ID $inicio_id) fijada como portada"

# 8. Página "Aviso de Privacidad".
aviso_id=$(wp post list --post_type=page --name=aviso-de-privacidad --post_status=any --field=ID --posts_per_page=1)
if [ -z "$aviso_id" ]; then
	aviso_id=$(wp post create --post_type=page --post_title='Aviso de Privacidad' --post_name=aviso-de-privacidad --post_status=publish \
		--post_content='Texto pendiente: lo proporciona la agencia o su asesor legal.' --porcelain)
fi
wp option update wp_page_for_privacy_policy "$aviso_id" >/dev/null
paso "8. Página Aviso de Privacidad (ID $aviso_id) fijada en Ajustes → Privacidad"

# 9. Nombre del sitio, zona horaria, formato de fecha y descripción.
wp option update blogname 'Dealer Demo' >/dev/null
wp option update timezone_string 'America/Mexico_City' >/dev/null
wp option update date_format 'd/m/Y' >/dev/null
wp option update blogdescription '' >/dev/null
paso "9. Nombre del sitio, zona horaria, formato de fecha y descripción configurados"

# 9b. Paleta, Instrument Sans y encabezado móvil del diseño aprobado en Kadence (task-024),
# solo si no hay paleta guardada o sigue la neutra provisional.
wp eval-file /scripts/kadence-diseno.php
paso "9b. Paleta, tipografía y encabezado móvil de Kadence revisados"

# 9c. Menú del encabezado y pie (contacto, redes, mapa, aviso) en Kadence, solo si no están configurados.
wp eval-file /scripts/kadence-encabezado-pie.php
paso "9c. Menú del encabezado y pie de Kadence revisados"

# 10. Marcas y vehículos de prueba (solo si el CPT existe y no hay vehículos).
if ! wp post-type list --field=name | grep -qx vehiculo; then
	paso "10. Post type 'vehiculo' no registrado aún; se omite la siembra. Vuelve a correr este script después de la task-005."
	exit 0
fi

for marca in 'BMW' 'Mercedes-Benz' 'Audi' 'Porsche' 'Land Rover' 'Volvo' 'Tesla'; do
	if [ -z "$(wp term list marca --name="$marca" --field=term_id --hide_empty=0)" ]; then
		wp term create marca "$marca" >/dev/null
	fi
done

total=$(wp post list --post_type=vehiculo --post_status=any --format=count)
if [ "$total" -gt 0 ]; then
	paso "10. Ya hay $total vehículo(s); se omite la siembra"
	exit 0
fi

# Genera una imagen JPG de marcador con GD y la importa a la biblioteca.
# Uso: imagen_marcador sufijo_archivo texto post_id
# Imprime el ID del adjunto (adjunto al vehículo post_id), o nada si GD no está disponible.
imagen_marcador() {
	archivo="/tmp/dlr-marcador-$1.jpg"
	# eval-file lee el PHP de STDIN y, a diferencia de eval, acepta argumentos ($args).
	wp eval-file - "$archivo" "$2" <<'PHP' || return 0
<?php
if ( ! function_exists( 'imagecreatetruecolor' ) ) { exit( 1 ); }
$img = imagecreatetruecolor( 1600, 1067 );
imagefill( $img, 0, 0, imagecolorallocate( $img, 200, 200, 200 ) );
imagestring( $img, 5, 700, 525, $args[1], imagecolorallocate( $img, 60, 60, 60 ) );
imagejpeg( $img, $args[0], 80 );
PHP
	wp media import "$archivo" --title="$2" --post_id="$3" --porcelain
	rm -f "$archivo"
}

# Uso: sembrar_vehiculo marca_slug modelo version anio precio km color transmision combustible equipamiento_json [descripcion]
# version, color, transmision, combustible y la descripción son opcionales: vacíos no se muestran en la ficha.
sembrar_vehiculo() {
	id=$(wp post create --post_type=vehiculo --post_status=draft --post_content="${11:-}" --porcelain)
	wp post term set "$id" marca "$1" --by=slug >/dev/null
	wp post meta update "$id" dlr_modelo "$2" >/dev/null
	wp post meta update "$id" dlr_version "$3" >/dev/null
	wp post meta update "$id" dlr_anio "$4" >/dev/null
	wp post meta update "$id" dlr_precio "$5" >/dev/null
	wp post meta update "$id" dlr_kilometraje "$6" >/dev/null
	wp post meta update "$id" dlr_color "$7" >/dev/null
	wp post meta update "$id" dlr_transmision "$8" >/dev/null
	wp post meta update "$id" dlr_combustible "$9" >/dev/null
	wp post meta update "$id" dlr_equipamiento "${10}" --format=json >/dev/null

	foto=$(imagen_marcador "$id-1" "$1 $2 $4" "$id")
	if [ -n "$foto" ]; then
		wp post meta update "$id" _thumbnail_id "$foto" >/dev/null
		for n in 2 3; do
			extra=$(imagen_marcador "$id-$n" "$1 $2 $4 - foto $n" "$id")
			if [ -n "$extra" ]; then
				wp post meta add "$id" dlr_galeria "$extra" >/dev/null
			fi
		done
	else
		echo "   Aviso: PHP GD no disponible; el vehículo $id queda sin fotos."
	fi

	# Se publica al final para que corran los hooks de título/slug y validación con los datos completos.
	# Como administrador: los hooks exigen permiso de edición y WP-CLI corre sin usuario.
	wp post update "$id" --post_status=publish --user="$WP_ADMIN_USER" >/dev/null
	echo "   Vehículo $id creado"
}

# Datos ficticios para la demo: 14 vehículos para que la paginación (12 por página) tenga 2 páginas.
sembrar_vehiculo bmw 'X5' 'xDrive40i M Sport' 2022 1250000 35000 'Blanco' automatica gasolina \
	'["Techo panorámico","Asientos con calefacción","Head-up display"]' \
	'Un solo dueño, servicios de agencia al día y garantía de fábrica vigente.'
sembrar_vehiculo mercedes-benz 'GLE' '450 4MATIC' 2021 1180000 42000 'Negro' automatica hibrido \
	'["Sistema de sonido Burmester","Suspensión neumática"]'
sembrar_vehiculo porsche 'Macan' 'S' 2023 1650000 18000 'Gris' automatica gasolina \
	'["Paquete Sport Chrono","Rines de 21 pulgadas"]' \
	'Pocos kilómetros y en condiciones de agencia. Incluye juego de llantas de invierno.'
sembrar_vehiculo audi 'Q7' '55 TFSI quattro' 2020 890000 61000 'Azul' automatica gasolina \
	'["Tercera fila de asientos","Virtual Cockpit","Control de crucero adaptativo"]'
sembrar_vehiculo audi 'A4' '40 TFSI S line' 2019 520000 74000 'Plata' automatica gasolina \
	'["Faros LED Matrix","Apple CarPlay y Android Auto"]'
sembrar_vehiculo bmw 'Serie 3' '330i Sport Line' 2021 640000 39000 'Rojo' automatica gasolina \
	'["Cámara de reversa","Cargador inalámbrico"]'
sembrar_vehiculo bmw 'M2' 'Competition' 2019 980000 28000 'Azul' manual gasolina \
	'["Escape deportivo M","Frenos M Compound"]' \
	'Transmisión manual de 6 velocidades. Nunca ha estado en pista.'
sembrar_vehiculo mercedes-benz 'Clase C' 'C 200 AMG Line' 2022 720000 25000 'Blanco' automatica gasolina \
	'["Pantalla MBUX","Ambient lighting de 64 colores"]'
sembrar_vehiculo mercedes-benz 'Clase G' 'G 500' 2018 2350000 82000 'Negro' automatica gasolina \
	'["Bloqueo de diferenciales","Asientos con masaje"]'
sembrar_vehiculo porsche '911' 'Carrera S' 2020 2480000 21000 'Amarillo' automatica gasolina \
	'["Escape deportivo","Ejes traseros direccionales"]'
sembrar_vehiculo land-rover 'Range Rover Sport' 'HSE Dynamic' 2021 1390000 47000 'Gris' automatica diesel \
	'["Suspensión neumática","Techo panorámico","Terrain Response 2"]'
sembrar_vehiculo land-rover 'Defender' '110 SE' 2023 1720000 15000 '' automatica gasolina \
	'["Tracción integral permanente","Paquete de aventura"]'
sembrar_vehiculo volvo 'XC90' 'B6 Inscription' 2022 1090000 33000 'Blanco' automatica hibrido \
	'["Sistema de sonido Bowers & Wilkins","Pilot Assist"]'
sembrar_vehiculo tesla 'Model 3' '' 2022 690000 30000 'Negro' automatica electrico \
	'["Autopilot","Techo de cristal"]'

paso "10. Marcas y 14 vehículos de prueba creados"
