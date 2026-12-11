<?php
/**
 * Ficha individual del vehículo (Tech Spec 10.8, viñeta "Ficha"; diseño aprobado, task-026).
 *
 * Orden: volver al catálogo; galería y, a su lado (desktop) o debajo (tablet y móvil), el
 * resumen (título, año, kilometraje, precio y WhatsApp) y las especificaciones; después la
 * descripción y el equipamiento.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div id="primary" class="content-area">
	<main id="main" class="site-main">
		<?php
		while ( have_posts() ) :
			the_post();

			$dlr_id     = get_the_ID();
			$dlr_marcas = wp_get_post_terms( $dlr_id, 'marca', array( 'fields' => 'names' ) );
			$dlr_marca  = ( ! is_wp_error( $dlr_marcas ) && $dlr_marcas ) ? $dlr_marcas[0] : '';
			$dlr_titulo = trim(
				preg_replace(
					'/\s+/u',
					' ',
					$dlr_marca . ' ' . get_post_meta( $dlr_id, 'dlr_modelo', true ) . ' ' . get_post_meta( $dlr_id, 'dlr_version', true )
				)
			);

			// Chips bajo el título (ícono => texto); los vacíos no se imprimen.
			$dlr_chips  = array_filter(
				array(
					'calendario'  => (string) get_post_meta( $dlr_id, 'dlr_anio', true ),
					'velocimetro' => dlr_formato_km( get_post_meta( $dlr_id, 'dlr_kilometraje', true ) ),
				),
				'strlen'
			);
			$dlr_precio = dlr_formato_precio( get_post_meta( $dlr_id, 'dlr_precio', true ), false );
			?>
			<article class="dlr-vehiculo dlr-contenedor">
				<?php // Por defecto a "/"; galeria.js lo cambia a la URL del catálogo con filtros si se llegó desde ahí. ?>
				<a class="dlr-vehiculo__volver" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-dlr-volver>
					<?php echo dlr_icono_svg( 'flecha-izquierda' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
					<?php esc_html_e( 'Volver al catálogo', 'dlr' ); ?>
				</a>

				<div class="dlr-vehiculo__principal">
					<?php get_template_part( 'template-parts/vehiculo/galeria' ); ?>

					<div class="dlr-vehiculo__lateral">
						<header class="dlr-vehiculo__resumen dlr-vehiculo__tarjeta">
							<h1 class="dlr-vehiculo__titulo"><?php echo esc_html( '' !== $dlr_titulo ? $dlr_titulo : get_the_title() ); ?></h1>

							<?php if ( $dlr_chips ) : ?>
								<ul class="dlr-vehiculo__chips">
									<?php foreach ( $dlr_chips as $dlr_icono => $dlr_chip ) : ?>
										<li class="dlr-chip"><?php echo dlr_icono_svg( $dlr_icono ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?><?php echo esc_html( $dlr_chip ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<?php if ( '' !== $dlr_precio ) : ?>
								<div class="dlr-vehiculo__precio">
									<p class="dlr-vehiculo__precio-etiqueta"><?php echo dlr_icono_svg( 'etiqueta' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?><?php esc_html_e( 'Precio', 'dlr' ); ?></p>
									<p class="dlr-vehiculo__precio-valor"><?php echo esc_html( $dlr_precio ); ?> <span class="dlr-vehiculo__moneda">MXN</span></p>
								</div>
							<?php endif; ?>

							<?php get_template_part( 'template-parts/vehiculo/cta-whatsapp' ); ?>
						</header>

						<?php get_template_part( 'template-parts/vehiculo/especificaciones', null, array( 'seccion' => 'especificaciones' ) ); ?>
					</div>
				</div>

				<?php if ( '' !== trim( get_the_content() ) ) : ?>
					<section class="dlr-vehiculo__seccion dlr-vehiculo__tarjeta" aria-labelledby="dlr-descripcion-titulo">
						<h2 id="dlr-descripcion-titulo" class="dlr-vehiculo__subtitulo"><?php esc_html_e( 'Descripción', 'dlr' ); ?></h2>
						<div class="dlr-vehiculo__descripcion entry-content">
							<?php
							// wp_kses_post también a la salida (Tech Spec 7.4): nada de scripts aunque se hayan guardado.
							echo wp_kses_post( apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook del core.
							?>
						</div>
					</section>
				<?php endif; ?>

				<?php get_template_part( 'template-parts/vehiculo/especificaciones', null, array( 'seccion' => 'equipamiento' ) ); ?>
			</article>
			<?php
		endwhile;
		?>
	</main>
</div>
<?php
get_footer();
