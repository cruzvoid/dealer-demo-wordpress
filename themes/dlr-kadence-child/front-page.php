<?php
/**
 * Portada: presentación de la agencia, filtro, cuadrícula de vehículos y paginación
 * (Tech Spec 10.8 y 6.1).
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div id="primary" class="content-area">
	<main id="main" class="site-main dlr-portada">
		<?php // Kadence muestra el nombre del sitio como <p>: la portada necesita un <h1> (accesibilidad y SEO). ?>
		<h1 class="dlr-solo-lectores"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>

		<?php
		// 1. Presentación: contenido de la página "Inicio", editable por el administrador.
		while ( have_posts() ) {
			the_post();
			if ( '' !== trim( get_the_content() ) ) {
				echo '<section class="dlr-presentacion dlr-contenedor entry-content">';
				the_content();
				echo '</section>';
			}
		}

		// Sin el plugin no hay catálogo, pero la portada no se rompe.
		if ( class_exists( 'DLR_Catalogo_Query' ) ) :
			// Filtro público de solo lectura por GET: no requiere nonce.
			$dlr_filtros = DLR_Catalogo_Query::sanear_filtros( wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$dlr_query   = new WP_Query( DLR_Catalogo_Query::args( $dlr_filtros ) );
			?>
			<section id="inventario" class="dlr-catalogo dlr-contenedor" aria-labelledby="dlr-catalogo-titulo">
				<h2 id="dlr-catalogo-titulo" class="dlr-catalogo__titulo"><?php esc_html_e( 'Inventario', 'dlr' ); ?></h2>

				<?php
				// 2. Filtro.
				get_template_part( 'template-parts/catalogo/filtro', null, array( 'filtros' => $dlr_filtros ) );

				// 3. Cuadrícula.
				get_template_part( 'template-parts/catalogo/cuadricula', null, array( 'query' => $dlr_query ) );

				// 4. Paginación numerada, con los filtros activos.
				get_template_part(
					'template-parts/catalogo/paginacion',
					null,
					array(
						'filtros' => $dlr_filtros,
						'paginas' => (int) $dlr_query->max_num_pages,
					)
				);

				wp_reset_postdata();
				?>
			</section>
		<?php endif; ?>

	</main>
</div>
<?php
get_footer();
