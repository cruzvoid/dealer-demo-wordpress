<?php
/**
 * Botón flotante de WhatsApp en todo el sitio (Tech Spec 10.8). Se engancha a wp_footer.
 *
 * Esquina inferior derecha, 56 × 56 px (whatsapp.css). En la ficha en móvil se oculta
 * porque ahí el contacto es la barra fija inferior. Sin número no se imprime nada.
 *
 * @package DLR_Kadence_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( shortcode_exists( 'dlr_whatsapp_boton' ) ) {
	echo do_shortcode( '[dlr_whatsapp_boton variante="flotante"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- El shortcode escapa su salida.
}
