<?php
/**
 * Especificaciones y equipamiento de la ficha (Tech Spec 5.3 y 10.3).
 *
 * Los campos opcionales vacíos no generan fila: nunca "—". Se lee con get_post_meta(),
 * nunca con rwmb_meta(): la ficha debe funcionar con Meta Box desactivado.
 *
 * Imprime una sola sección (task-026): las especificaciones van junto a la galería y el
 * equipamiento al final de la ficha.
 *
 * @package DLR_Kadence_Child
 *
 * @var array $args { @type string $seccion "especificaciones" (por defecto) o "equipamiento". }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_id      = get_the_ID();
$dlr_seccion = $args['seccion'] ?? 'especificaciones';

// Ícono => [etiqueta, valor].
$dlr_filas = array_filter(
	array(
		'calendario'  => array( __( 'Año', 'dlr' ), (string) get_post_meta( $dlr_id, 'dlr_anio', true ) ),
		'velocimetro' => array( __( 'Kilometraje', 'dlr' ), dlr_formato_km( get_post_meta( $dlr_id, 'dlr_kilometraje', true ) ) ),
		'etiqueta'    => array( __( 'Precio', 'dlr' ), dlr_formato_precio( get_post_meta( $dlr_id, 'dlr_precio', true ) ) ),
		'gota'        => array( __( 'Color', 'dlr' ), trim( (string) get_post_meta( $dlr_id, 'dlr_color', true ) ) ),
		'transmision' => array( __( 'Transmisión', 'dlr' ), dlr_etiqueta( 'dlr_transmision', get_post_meta( $dlr_id, 'dlr_transmision', true ) ) ),
		'combustible' => array( __( 'Combustible', 'dlr' ), dlr_etiqueta( 'dlr_combustible', get_post_meta( $dlr_id, 'dlr_combustible', true ) ) ),
	),
	static function ( $fila ) {
		return '' !== $fila[1];
	}
);

// dlr_equipamiento es una sola fila con el arreglo serializado (campo clonable).
$dlr_equipamiento = get_post_meta( $dlr_id, 'dlr_equipamiento', true );
$dlr_equipamiento = is_array( $dlr_equipamiento ) ? $dlr_equipamiento : array();
$dlr_equipamiento = array_filter(
	array_map(
		static function ( $elemento ) {
			return is_scalar( $elemento ) ? trim( (string) $elemento ) : '';
		},
		$dlr_equipamiento
	),
	'strlen'
);

if ( 'especificaciones' === $dlr_seccion && $dlr_filas ) :
	?>
	<section class="dlr-vehiculo__especificaciones dlr-vehiculo__tarjeta" aria-labelledby="dlr-especificaciones-titulo">
		<h2 id="dlr-especificaciones-titulo" class="dlr-vehiculo__subtitulo dlr-vehiculo__subtitulo--chico"><?php esc_html_e( 'Especificaciones', 'dlr' ); ?></h2>
		<dl class="dlr-especificaciones">
			<?php foreach ( $dlr_filas as $dlr_icono => $dlr_fila ) : ?>
				<div class="dlr-especificaciones__fila">
					<dt><span class="dlr-especificaciones__icono"><?php echo dlr_icono_svg( $dlr_icono ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?></span><?php echo esc_html( $dlr_fila[0] ); ?></dt>
					<dd><?php echo esc_html( $dlr_fila[1] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php
endif;

if ( 'equipamiento' === $dlr_seccion && $dlr_equipamiento ) :
	?>
	<section class="dlr-vehiculo__seccion dlr-vehiculo__tarjeta" aria-labelledby="dlr-equipamiento-titulo">
		<h2 id="dlr-equipamiento-titulo" class="dlr-vehiculo__subtitulo"><?php esc_html_e( 'Equipamiento', 'dlr' ); ?></h2>
		<ul class="dlr-equipamiento">
			<?php foreach ( $dlr_equipamiento as $dlr_elemento ) : ?>
				<li class="dlr-equipamiento__elemento"><span class="dlr-equipamiento__marca"><?php echo dlr_icono_svg( 'palomita' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?></span><?php echo esc_html( $dlr_elemento ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
endif;
