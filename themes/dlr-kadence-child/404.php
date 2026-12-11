<?php
/**
 * Página 404 (Tech Spec 10.8, viñeta "404 en /autos/*").
 *
 * En /autos/* (vehículo vendido, retirado o inexistente) muestra el mensaje especial con
 * botón al catálogo y WhatsApp genérico; en cualquier otra URL, un 404 genérico.
 * WordPress ya responde con código HTTP 404 al cargar esta plantilla.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// La regla de reescritura de /autos/{slug}/ fija post_type aunque el vehículo no exista.
$dlr_es_vehiculo = 'vehiculo' === get_query_var( 'post_type' );

get_header();
?>
<div id="primary" class="content-area">
	<main id="main" class="site-main">
		<section class="dlr-404 dlr-contenedor">
			<div class="dlr-404__tarjeta">
				<?php if ( $dlr_es_vehiculo ) : ?>
					<h1 class="dlr-404__titulo"><?php esc_html_e( 'Este vehículo ya no está disponible.', 'dlr' ); ?></h1>
					<p class="dlr-404__texto"><?php esc_html_e( 'Revisa el resto de nuestro inventario o escríbenos: con gusto te ayudamos a encontrar uno similar.', 'dlr' ); ?></p>
				<?php else : ?>
					<h1 class="dlr-404__titulo"><?php esc_html_e( 'Página no encontrada', 'dlr' ); ?></h1>
					<p class="dlr-404__texto"><?php esc_html_e( 'La página que buscas no existe o cambió de dirección.', 'dlr' ); ?></p>
				<?php endif; ?>

				<div class="dlr-404__acciones">
					<?php if ( $dlr_es_vehiculo ) : ?>
						<a class="dlr-boton dlr-boton--secundario" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ver el catálogo', 'dlr' ); ?></a>
						<?php
						// Vacío si no hay número de WhatsApp configurado (Tech Spec 6.3) o sin el plugin.
						if ( shortcode_exists( 'dlr_whatsapp_boton' ) ) {
							echo do_shortcode( '[dlr_whatsapp_boton variante="header"]' );
						}
						?>
					<?php else : ?>
						<a class="dlr-boton" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir al inicio', 'dlr' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</section>
	</main>
</div>
<?php
get_footer();
