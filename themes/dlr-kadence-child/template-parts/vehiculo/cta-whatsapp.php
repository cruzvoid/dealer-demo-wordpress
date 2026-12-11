<?php
/**
 * Botón "Contactar por WhatsApp" de la ficha (Tech Spec 6.3 y 10.8).
 *
 * El marcado sale de [dlr_whatsapp_boton variante="ficha"] (mensaje con marca, modelo,
 * año y URL). Va en el resumen, bajo el precio, a todo el ancho (task-026). Sin número
 * configurado el shortcode devuelve vacío y no se imprime nada: nunca un enlace roto.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_boton = shortcode_exists( 'dlr_whatsapp_boton' ) ? do_shortcode( '[dlr_whatsapp_boton variante="ficha"]' ) : '';

if ( '' === $dlr_boton ) {
	return;
}
?>
<div class="dlr-vehiculo__cta">
	<?php echo $dlr_boton; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- El shortcode escapa su salida. ?>
</div>
