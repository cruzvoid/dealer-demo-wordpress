<?php
/**
 * Tarjeta de UN vehículo (Tech Spec 3.3 y 10.8, "Tarjeta"). Única plantilla de tarjeta del sitio.
 *
 * Usa el post actual del loop. No hace consultas propias. Toda la tarjeta es clicable
 * mediante el <a> del título y su ::after (sin <a> anidados).
 *
 * @package DLR_Kadence_Child
 *
 * @var array $args { @type int $indice Posición en la cuadrícula (desde 0). Las 3 primeras cargan con prioridad. }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_id     = get_the_ID();
$dlr_marcas = wp_get_post_terms( $dlr_id, 'marca', array( 'fields' => 'names' ) );
$dlr_marca  = ( ! is_wp_error( $dlr_marcas ) && $dlr_marcas ) ? $dlr_marcas[0] : '';
$dlr_nombre = trim( $dlr_marca . ' ' . get_post_meta( $dlr_id, 'dlr_modelo', true ) );
$dlr_precio = dlr_formato_precio( get_post_meta( $dlr_id, 'dlr_precio', true ), false );
// Chips de año y kilometraje (ícono => texto); los vacíos no se imprimen.
$dlr_detalles = array_filter(
	array(
		'calendario'  => (string) get_post_meta( $dlr_id, 'dlr_anio', true ),
		'velocimetro' => dlr_formato_km( get_post_meta( $dlr_id, 'dlr_kilometraje', true ) ),
	),
	'strlen'
);
$dlr_foto     = (int) get_post_thumbnail_id( $dlr_id );
$dlr_primeras = ( $args['indice'] ?? 99 ) < 3;
?>
<article class="dlr-tarjeta">
	<div class="dlr-tarjeta__imagen">
		<?php
		if ( $dlr_foto ) {
			echo wp_get_attachment_image(
				$dlr_foto,
				'dlr-tarjeta',
				false,
				array_filter(
					array(
						'alt'           => dlr_alt_imagen( $dlr_id, $dlr_foto, 1 ),
						// Ancho real de la tarjeta: 3 columnas ≥ 1024 px, 2 columnas ≥ 640 px, 1 columna.
						'sizes'         => '(min-width: 1280px) 400px, (min-width: 1024px) 31vw, (min-width: 640px) 47vw, 92vw',
						'loading'       => $dlr_primeras ? 'eager' : 'lazy',
						'fetchpriority' => $dlr_primeras ? 'high' : '',
					)
				)
			);
		}
		?>
	</div>

	<div class="dlr-tarjeta__cuerpo">
		<h3 class="dlr-tarjeta__titulo">
			<a class="dlr-tarjeta__enlace" href="<?php the_permalink(); ?>"><?php echo esc_html( $dlr_nombre ); ?></a>
		</h3>

		<?php if ( $dlr_detalles ) : ?>
			<ul class="dlr-tarjeta__chips">
				<?php foreach ( $dlr_detalles as $dlr_icono => $dlr_detalle ) : ?>
					<li class="dlr-chip"><?php echo dlr_icono_svg( $dlr_icono ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?><?php echo esc_html( $dlr_detalle ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="dlr-tarjeta__pie">
			<?php if ( '' !== $dlr_precio ) : ?>
				<p class="dlr-tarjeta__precio"><?php echo esc_html( $dlr_precio ); ?> <span class="dlr-tarjeta__moneda">MXN</span></p>
			<?php endif; ?>
			<span class="dlr-tarjeta__flecha" aria-hidden="true"><?php echo dlr_icono_svg( 'flecha-derecha' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?></span>
		</div>
	</div>
</article>
