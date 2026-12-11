<?php
/**
 * Cuadrícula del catálogo. No hace consultas propias (Tech Spec 3.3): recibe la query.
 *
 * @package DLR_Kadence_Child
 *
 * @var array $args { @type WP_Query $query Query del catálogo. }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_query = $args['query'];

if ( ! $dlr_query->have_posts() ) {
	get_template_part( 'template-parts/catalogo/vacio' );
	return;
}
?>
<div class="dlr-cuadricula" id="dlr-cuadricula">
	<?php
	$dlr_indice = 0;
	while ( $dlr_query->have_posts() ) {
		$dlr_query->the_post();
		get_template_part( 'template-parts/catalogo/tarjeta', null, array( 'indice' => $dlr_indice ) );
		++$dlr_indice;
	}
	?>
</div>
