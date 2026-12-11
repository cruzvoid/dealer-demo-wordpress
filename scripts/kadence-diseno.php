<?php
/**
 * Paleta, tipografía y encabezado móvil de Kadence según el diseño aprobado (task-024).
 *
 * Se ejecuta desde setup-local.sh con `wp eval-file`. Solo actúa si Kadence no tiene paleta
 * guardada o si conserva la paleta neutra provisional (acento #000000): nunca pisa una
 * paleta capturada en Apariencia → Personalizar. En producción se configura a mano con los
 * mismos valores (docs/configuracion-kadence.md).
 *
 * El resto del diseño (colores y medidas del encabezado y el pie, botones) está en el CSS
 * del child theme y lee estas ranuras, así que no se configura en el Customizer.
 *
 * @package DLR
 */

$guardada = json_decode( (string) get_option( 'kadence_global_palette' ), true );
$acento   = $guardada['palette'][0]['color'] ?? '';

if ( '' !== $acento && '#000000' !== strtolower( $acento ) ) {
	echo "Kadence ya tiene la paleta del cliente u otra capturada; no se modifica.\n";
	return;
}

// Ranuras 1-9: diseño aprobado. 10-15 (complemento, éxito, info, alerta, aviso, rating): las de Kadence.
$colores = array(
	'palette1'  => '#076BE3', // Acento.
	'palette2'  => '#141414', // Acento hover.
	'palette3'  => '#141414', // Texto principal y títulos.
	'palette4'  => '#1D1D20', // Fondo del encabezado y el pie.
	'palette5'  => '#5C5B57', // Texto secundario.
	'palette6'  => '#6F6E6A', // Texto terciario.
	'palette7'  => '#EBE9E4', // Bordes.
	'palette8'  => '#F5F4F1', // Fondo del sitio.
	'palette9'  => '#FFFFFF', // Superficie (tarjetas).
	'palette10' => '#FfFfFf',
	'palette11' => '#13612e',
	'palette12' => '#1159af',
	'palette13' => '#b82105',
	'palette14' => '#f7630c',
	'palette15' => '#f5a524',
);

$paleta = array();
foreach ( $colores as $slug => $color ) {
	$paleta[] = array(
		'color' => $color,
		'slug'  => $slug,
		'name'  => 'Palette Color ' . substr( $slug, 7 ),
	);
}

update_option(
	'kadence_global_palette',
	wp_json_encode(
		array(
			'palette'        => $paleta,
			'second-palette' => $paleta,
			'third-palette'  => $paleta,
			'active'         => 'palette',
		)
	)
);

// Instrument Sans en el cuerpo (palette3: el texto del diseño es #141414); los encabezados
// heredan la familia. Los pesos 500 y 600 los agrega functions.php del child theme.
set_theme_mod(
	'base_font',
	array(
		'size'       => array( 'desktop' => 16 ),
		'lineHeight' => array( 'desktop' => 1.6 ),
		'family'     => 'Instrument Sans',
		'google'     => true,
		'weight'     => '400',
		'variant'    => 'regular',
		'color'      => 'palette3',
	)
);
set_theme_mod( 'load_fonts_local', true );

// Títulos h1-h6 en 600 (el diseño no usa 700).
foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $nivel ) {
	$fuente            = (array) get_theme_mod( $nivel . '_font', array() );
	$fuente['weight']  = '600';
	$fuente['variant'] = '600';
	set_theme_mod( $nivel . '_font', $fuente );
}

// Solo el logo, sin el nombre del sitio a un lado (el alt del logo ya dice "Dealer Demo").
set_theme_mod(
	'logo_layout',
	array(
		'include' => array(
			'mobile'  => '',
			'tablet'  => '',
			'desktop' => 'logo',
		),
		'layout'  => array(
			'mobile'  => '',
			'tablet'  => '',
			'desktop' => 'standard',
		),
	)
);

// Encabezado móvil (Kadence lo usa hasta 1024 px) sin hamburguesa: logo y menú en línea.
set_theme_mod(
	'header_mobile_items',
	array(
		'popup'  => array( 'popup_content' => array() ),
		'top'    => array(
			'top_left'   => array(),
			'top_center' => array(),
			'top_right'  => array(),
		),
		'main'   => array(
			'main_left'   => array( 'mobile-logo' ),
			'main_center' => array(),
			'main_right'  => array( 'mobile-navigation' ),
		),
		'bottom' => array(
			'bottom_left'   => array(),
			'bottom_center' => array(),
			'bottom_right'  => array(),
		),
	)
);

echo "Paleta del diseño, Instrument Sans y encabezado móvil configurados en Kadence.\n";
