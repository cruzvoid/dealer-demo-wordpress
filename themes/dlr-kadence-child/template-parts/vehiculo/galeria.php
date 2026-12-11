<?php
/**
 * Galería de la ficha (Tech Spec 10.8 y 10.9).
 *
 * Primero la foto principal y después dlr_galeria en su orden, sin repetidas. Las fotos
 * van en una tira con scroll horizontal y scroll-snap: sin JavaScript se recorren con el
 * scroll nativo (y con el dedo en móvil). galeria.js agrega flechas, miniaturas, contador
 * y teclado; esos controles llevan `hidden` hasta que el script los activa.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_id = get_the_ID();

// dlr_galeria son N filas, una por adjunto (Tech Spec 5.3): nunca rwmb_meta().
$dlr_fotos = array_merge(
	array( (int) get_post_thumbnail_id( $dlr_id ) ),
	array_map( 'absint', get_post_meta( $dlr_id, 'dlr_galeria', false ) )
);
$dlr_fotos = array_values(
	array_unique(
		array_filter(
			$dlr_fotos,
			static function ( $foto ) {
				return $foto && wp_attachment_is_image( $foto );
			}
		)
	)
);
$dlr_total = count( $dlr_fotos );

if ( ! $dlr_total ) {
	return;
}

// Desktop: columna de 1.7fr junto al resumen (~720px con el contenedor de 1280px);
// tablet y móvil: el ancho de la pantalla menos los márgenes.
$dlr_sizes = '(min-width: 1280px) 720px, (min-width: 1024px) 58vw, 92vw';

// Una sola foto: imagen sin flechas, miniaturas ni contador.
if ( 1 === $dlr_total ) :
	?>
	<div class="dlr-galeria">
		<div class="dlr-galeria__principal">
			<?php
			echo wp_get_attachment_image(
				$dlr_fotos[0],
				'dlr-ficha',
				false,
				array(
					'alt'           => dlr_alt_imagen( $dlr_id, $dlr_fotos[0], 1 ),
					'sizes'         => $dlr_sizes,
					'loading'       => 'eager',
					'fetchpriority' => 'high',
				)
			);
			?>
		</div>
	</div>
	<?php
	return;
endif;
?>
<section class="dlr-galeria" data-dlr-galeria aria-roledescription="<?php esc_attr_e( 'carrusel', 'dlr' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: marca, modelo y año. */ __( 'Fotos del %s', 'dlr' ), dlr_nombre_vehiculo( $dlr_id ) ) ); ?>">
	<div class="dlr-galeria__principal">
		<ul class="dlr-galeria__pista" tabindex="0" aria-label="<?php esc_attr_e( 'Fotos (usa las flechas del teclado para cambiar)', 'dlr' ); ?>">
			<?php foreach ( $dlr_fotos as $dlr_i => $dlr_foto ) : ?>
				<li class="dlr-galeria__diapositiva" aria-roledescription="<?php esc_attr_e( 'foto', 'dlr' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: número de foto, 2: total. */ __( '%1$d de %2$d', 'dlr' ), $dlr_i + 1, $dlr_total ) ); ?>">
					<?php
					echo wp_get_attachment_image(
						$dlr_foto,
						'dlr-ficha',
						false,
						array(
							'alt'           => dlr_alt_imagen( $dlr_id, $dlr_foto, $dlr_i + 1 ),
							'sizes'         => $dlr_sizes,
							'loading'       => 0 === $dlr_i ? 'eager' : 'lazy',
							'fetchpriority' => 0 === $dlr_i ? 'high' : 'auto',
						)
					);
					?>
				</li>
			<?php endforeach; ?>
		</ul>

		<button type="button" class="dlr-galeria__flecha dlr-galeria__flecha--anterior" data-dlr-anterior aria-label="<?php esc_attr_e( 'Foto anterior', 'dlr' ); ?>" hidden>
			<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
		<button type="button" class="dlr-galeria__flecha dlr-galeria__flecha--siguiente" data-dlr-siguiente aria-label="<?php esc_attr_e( 'Foto siguiente', 'dlr' ); ?>" hidden>
			<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>

		<p class="dlr-galeria__contador" data-dlr-contador aria-live="polite" hidden>
			<span data-dlr-actual>1</span> / <?php echo esc_html( (string) $dlr_total ); ?>
		</p>
	</div>

	<ul class="dlr-galeria__miniaturas" data-dlr-miniaturas hidden>
		<?php foreach ( $dlr_fotos as $dlr_i => $dlr_foto ) : ?>
			<li>
				<button type="button" class="dlr-galeria__miniatura<?php echo 0 === $dlr_i ? ' dlr-galeria__miniatura--activa' : ''; ?>" data-dlr-indice="<?php echo esc_attr( (string) $dlr_i ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: número de foto, 2: total. */ __( 'Ver foto %1$d de %2$d', 'dlr' ), $dlr_i + 1, $dlr_total ) ); ?>"<?php echo 0 === $dlr_i ? ' aria-current="true"' : ''; ?>>
					<?php echo wp_get_attachment_image( $dlr_foto, 'dlr-miniatura', false, array( 'alt' => '' ) ); ?>
				</button>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
