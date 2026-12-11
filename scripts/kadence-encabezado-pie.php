<?php
/**
 * Menú del encabezado y pie de Kadence (Tech Spec 10.8, task-016 y task-023).
 *
 * Se ejecuta desde setup-local.sh con `wp eval-file`. Cada parte solo actúa si no está
 * configurada: nunca pisa lo que se configure en Apariencia → Menús o → Personalizar.
 * En producción se configura a mano con los mismos valores (docs/configuracion-kadence.md).
 *
 * - Encabezado: el de Kadence (logo y navegación) con el menú "Principal": Inicio y la
 *   página asignada en Ajustes → Privacidad, como elementos de tipo página (si cambia su
 *   slug, el enlace se actualiza). Sin menú asignado, Kadence lista todas las páginas
 *   publicadas. Sin botón de WhatsApp: ya está el flotante (decisión del desarrollador,
 *   30-sep-2026).
 * - Pie: tres widgets con [dlr_contacto], [dlr_redes] y [dlr_mapa] y, abajo, el copyright
 *   con [dlr_aviso_privacidad].
 *
 * @package DLR
 */

// Menú "Principal" en las ubicaciones primary y mobile, si ninguna tiene menú.
$ubicaciones = get_nav_menu_locations();

if ( empty( $ubicaciones['primary'] ) && empty( $ubicaciones['mobile'] ) ) {
	$menu = wp_get_nav_menu_object( 'Principal' );

	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( 'Principal' );
		$paginas = array_filter(
			array(
				(int) get_option( 'page_on_front' ),
				(int) get_option( 'wp_page_for_privacy_policy' ),
			)
		);

		foreach ( $paginas as $pagina ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $pagina,
					'menu-item-status'    => 'publish',
				)
			);
		}
	} else {
		$menu_id = $menu->term_id;
	}

	$ubicaciones['primary'] = $menu_id;
	$ubicaciones['mobile']  = $menu_id;
	set_theme_mod( 'nav_menu_locations', $ubicaciones );
	echo "Menú Principal asignado al encabezado.\n";
} else {
	echo "El encabezado ya tiene menú; no se modifica.\n";
}

if ( get_theme_mod( 'footer_html_content' ) ) {
	echo "El pie de Kadence ya está configurado; no se modifica.\n";
	return;
}

// Pie: widgets 1-3 en la fila media (3 columnas, valor por defecto de Kadence) y HTML abajo.
set_theme_mod(
	'footer_items',
	array(
		'top'    => array_fill_keys( array( 'top_1', 'top_2', 'top_3', 'top_4', 'top_5' ), array() ),
		'middle' => array(
			'middle_1' => array( 'footer-widget1' ),
			'middle_2' => array( 'footer-widget2' ),
			'middle_3' => array( 'footer-widget3' ),
			'middle_4' => array(),
			'middle_5' => array(),
		),
		'bottom' => array(
			'bottom_1' => array( 'footer-html' ),
			'bottom_2' => array(),
			'bottom_3' => array(),
			'bottom_4' => array(),
			'bottom_5' => array(),
		),
	)
);
set_theme_mod(
	'footer_html_content',
	'{copyright} {year} {site-title}[dlr_aviso_privacidad]'
);

// Widgets de bloque con un bloque Shortcode cada uno. El título va en el shortcode para
// que no quede un encabezado huérfano si el dato está vacío.
$bloques = get_option( 'widget_block', array() );
$bloques = is_array( $bloques ) ? $bloques : array();
$areas   = get_option( 'sidebars_widgets', array() );
$widgets = array(
	'footer1' => '[dlr_contacto titulo="Contacto"]',
	'footer2' => '[dlr_redes titulo="Síguenos"]',
	'footer3' => '[dlr_mapa titulo="Ubicación"]',
);

foreach ( $widgets as $area => $shortcode ) {
	$numero             = max( array_merge( array( 1 ), array_filter( array_keys( $bloques ), 'is_int' ) ) ) + 1;
	$bloques[ $numero ] = array( 'content' => "<!-- wp:shortcode -->\n" . $shortcode . "\n<!-- /wp:shortcode -->" );
	$areas[ $area ]     = array( 'block-' . $numero );
}

$bloques['_multiwidget'] = 1;
update_option( 'widget_block', $bloques );
update_option( 'sidebars_widgets', $areas );

echo "Pie de Kadence configurado.\n";
