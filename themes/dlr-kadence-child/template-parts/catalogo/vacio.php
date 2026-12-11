<?php
/**
 * Estado vacío del catálogo (Tech Spec 10.8, "Estado vacío").
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="dlr-vacio">
	<p class="dlr-vacio__texto"><?php esc_html_e( 'No encontramos vehículos con esos filtros.', 'dlr' ); ?></p>
	<a class="dlr-boton dlr-boton--secundario" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ver todo el inventario', 'dlr' ); ?></a>
</div>
