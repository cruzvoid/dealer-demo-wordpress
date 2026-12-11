<?php
/**
 * Funciones del child theme DLR Kadence Child.
 *
 * Solo presentación: tamaños de imagen y encolado de assets. Los datos viven en el
 * plugin dlr-inventario.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tamaños de imagen del sitio (Tech Spec 10.9).
 */
function dlr_registrar_tamanos_imagen() {
	add_image_size( 'dlr-tarjeta', 800, 533, true );     // Tarjeta del catálogo, 3:2.
	add_image_size( 'dlr-ficha', 1600, 1067, false );    // Imagen grande de la galería.
	add_image_size( 'dlr-miniatura', 240, 160, true );   // Miniaturas de la galería.
}
add_action( 'after_setup_theme', 'dlr_registrar_tamanos_imagen' );

/**
 * Versión de un asset del tema: filemtime con SCRIPT_DEBUG (evita la caché en
 * desarrollo) o DLR_VERSION. Si el plugin está desactivado, la versión del tema.
 *
 * @param string $ruta Ruta relativa al tema, por ejemplo "assets/css/base.css".
 * @return string
 */
function dlr_version_asset( $ruta ) {
	$archivo = get_stylesheet_directory() . '/' . $ruta;

	if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && file_exists( $archivo ) ) {
		return (string) filemtime( $archivo );
	}

	return defined( 'DLR_VERSION' ) ? DLR_VERSION : (string) wp_get_theme()->get( 'Version' );
}

/**
 * Encola una hoja de estilos del tema con handle, versión y dependencia de dlr-base.
 *
 * @param string $handle Handle con prefijo dlr-.
 * @param string $ruta   Ruta relativa al tema.
 * @param array  $deps   Dependencias.
 */
function dlr_encolar_css( $handle, $ruta, $deps = array( 'dlr-base' ) ) {
	wp_enqueue_style( $handle, get_stylesheet_directory_uri() . '/' . $ruta, $deps, dlr_version_asset( $ruta ) );
}

/**
 * Encola un script del tema con defer y en el footer (Tech Spec 10.7).
 *
 * @param string $handle Handle con prefijo dlr-.
 * @param string $ruta   Ruta relativa al tema.
 */
function dlr_encolar_js( $handle, $ruta ) {
	wp_enqueue_script(
		$handle,
		get_stylesheet_directory_uri() . '/' . $ruta,
		array(),
		dlr_version_asset( $ruta ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}

/**
 * Encola las hojas de estilo del tema padre y del hijo.
 */
function dlr_encolar_estilos_tema() {
	$padre = wp_get_theme( 'kadence' );

	wp_enqueue_style( 'dlr-kadence-padre', get_template_directory_uri() . '/style.css', array(), $padre->get( 'Version' ) );
	wp_enqueue_style( 'dlr-kadence-child', get_stylesheet_uri(), array( 'dlr-kadence-padre' ), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'dlr_encolar_estilos_tema' );

/**
 * Encolado condicional de los assets propios (Tech Spec 10.7): cada archivo solo donde se usa.
 */
function dlr_encolar_assets() {
	// Todo el sitio.
	dlr_encolar_css( 'dlr-base', 'assets/css/base.css', array( 'dlr-kadence-child' ) );
	dlr_encolar_css( 'dlr-whatsapp', 'assets/css/whatsapp.css' );

	// Portada: catálogo.
	if ( is_front_page() ) {
		dlr_encolar_css( 'dlr-catalogo', 'assets/css/catalogo.css' );
		dlr_encolar_js( 'dlr-catalogo', 'assets/js/catalogo.js' );
	}

	// Ficha del vehículo.
	if ( is_singular( 'vehiculo' ) ) {
		dlr_encolar_css( 'dlr-vehiculo', 'assets/css/vehiculo.css' );
		dlr_encolar_js( 'dlr-galeria', 'assets/js/galeria.js' );
	}

	// Página 404.
	if ( is_404() ) {
		dlr_encolar_css( 'dlr-404', 'assets/css/pagina-404.css' );
	}
}
// Prioridad 20: después de los estilos de Kadence (prioridad 10, pero registrados después
// que los del hijo), para que en igualdad de especificidad gane el CSS propio.
add_action( 'wp_enqueue_scripts', 'dlr_encolar_assets', 20 );

/**
 * Pesos de Instrument Sans que usa el diseño (task-024): 400, 500 y 600.
 *
 * Kadence solo descarga los pesos de su configuración tipográfica (cuerpo y títulos); el
 * 500 ("MXN", etiquetas) no está en ninguna. Con "Load Google Fonts Locally" se sirven
 * desde el propio sitio.
 *
 * @param array|null $fuentes Fuentes de Google que Kadence va a cargar, por familia.
 * @return array|null
 */
function dlr_pesos_fuente( $fuentes ) {
	if ( isset( $fuentes['Instrument Sans'] ) ) {
		$fuentes['Instrument Sans']['fontvariants'] = array( 'regular', '500', '600' );
	}

	return $fuentes;
}
add_filter( 'kadence_theme_google_fonts_array', 'dlr_pesos_fuente' );

/**
 * Botón flotante de WhatsApp en todo el sitio (Tech Spec 10.8).
 */
function dlr_imprimir_whatsapp_flotante() {
	get_template_part( 'template-parts/global/whatsapp-flotante' );
}
add_action( 'wp_footer', 'dlr_imprimir_whatsapp_flotante' );
