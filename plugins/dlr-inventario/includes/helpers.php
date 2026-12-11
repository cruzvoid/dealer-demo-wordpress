<?php
/**
 * Funciones puras del plugin: formato, etiquetas, WhatsApp, logging y alt de imágenes.
 *
 * No dependen de Meta Box: leen con get_post_meta() o reciben valores por parámetro
 * (Tech Spec 3.3). Ante datos vacíos devuelven string vacío, nunca "—" ni "$0".
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dlr_formato_precio' ) ) {
	/**
	 * Formatea un precio en pesos: 1250000 → "$1,250,000 MXN" (Tech Spec 10.3).
	 *
	 * @param int|string $n          Precio sin separadores.
	 * @param bool       $con_moneda false devuelve solo "$1,250,000", para imprimir la moneda
	 *                               en su propio elemento (tarjeta y ficha, task-025).
	 * @return string Vacío si el valor está vacío o no es numérico.
	 */
	function dlr_formato_precio( $n, bool $con_moneda = true ): string {
		if ( '' === $n || ! is_numeric( $n ) ) {
			return '';
		}

		return '$' . number_format( (float) $n, 0, '.', ',' ) . ( $con_moneda ? ' MXN' : '' );
	}
}

if ( ! function_exists( 'dlr_formato_km' ) ) {
	/**
	 * Formatea un kilometraje: 35000 → "35,000 km"; 0 → "0 km" (Tech Spec 10.3).
	 *
	 * @param int|string $n Kilómetros sin separadores.
	 * @return string Vacío si el valor está vacío o no es numérico.
	 */
	function dlr_formato_km( $n ): string {
		if ( '' === $n || ! is_numeric( $n ) ) {
			return '';
		}

		return number_format( (float) $n, 0, '.', ',' ) . ' km';
	}
}

if ( ! function_exists( 'dlr_opciones_campo' ) ) {
	/**
	 * Opciones de los campos de selección: valor guardado (sin acentos) → etiqueta visible.
	 *
	 * Fuente única para el formulario de Meta Box y para dlr_etiqueta().
	 *
	 * @param string $campo Meta key: dlr_transmision o dlr_combustible.
	 * @return array<string, string> Vacío si el campo no tiene opciones.
	 */
	function dlr_opciones_campo( string $campo ): array {
		$opciones = array(
			'dlr_transmision' => array(
				'automatica' => __( 'Automática', 'dlr' ),
				'manual'     => __( 'Manual', 'dlr' ),
			),
			'dlr_combustible' => array(
				'gasolina'  => __( 'Gasolina', 'dlr' ),
				'diesel'    => __( 'Diésel', 'dlr' ),
				'hibrido'   => __( 'Híbrido', 'dlr' ),
				'electrico' => __( 'Eléctrico', 'dlr' ),
			),
		);

		return $opciones[ $campo ] ?? array();
	}
}

if ( ! function_exists( 'dlr_etiqueta' ) ) {
	/**
	 * Etiqueta visible de un valor guardado: ( 'dlr_transmision', 'automatica' ) → "Automática".
	 *
	 * @param string $campo Meta key.
	 * @param string $valor Valor guardado.
	 * @return string Vacío si el campo o el valor no existen.
	 */
	function dlr_etiqueta( string $campo, $valor ): string {
		$opciones = dlr_opciones_campo( $campo );

		return is_string( $valor ) && isset( $opciones[ $valor ] ) ? $opciones[ $valor ] : '';
	}
}

if ( ! function_exists( 'dlr_log' ) ) {
	/**
	 * Registra errores inesperados en debug.log, solo si WP_DEBUG y WP_DEBUG_LOG están activos
	 * (Tech Spec 10.5). No se usa para tráfico normal.
	 *
	 * @param string $mensaje  Mensaje.
	 * @param array  $contexto Datos adicionales.
	 */
	function dlr_log( string $mensaje, array $contexto = array() ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[dlr] ' . $mensaje . ( $contexto ? ' ' . wp_json_encode( $contexto ) : '' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Logger del proyecto, solo con WP_DEBUG_LOG.
		}
	}
}

if ( ! function_exists( 'dlr_ajuste' ) ) {
	/**
	 * Un valor de "Ajustes de la agencia" (Tech Spec 5.4). Único acceso a la opción
	 * dlr_ajustes en todo el proyecto (Tech Spec 3.3).
	 *
	 * @param string $clave       Clave dentro de dlr_ajustes (ej. 'whatsapp').
	 * @param mixed  $por_defecto Valor si la clave no existe o está vacía.
	 * @return mixed
	 */
	function dlr_ajuste( string $clave, $por_defecto = '' ) {
		static $ajustes = null;

		// Se lee una sola vez por petición.
		if ( null === $ajustes ) {
			$ajustes = get_option( 'dlr_ajustes', array() );
			$ajustes = is_array( $ajustes ) ? $ajustes : array();
		}

		return isset( $ajustes[ $clave ] ) && '' !== $ajustes[ $clave ] ? $ajustes[ $clave ] : $por_defecto;
	}
}

if ( ! function_exists( 'dlr_whatsapp_url' ) ) {
	/**
	 * Enlace de WhatsApp con mensaje precargado (Tech Spec 6.3).
	 *
	 * @param string $mensaje Mensaje precargado.
	 * @return string Vacío si no hay número configurado: el botón no debe renderizarse.
	 */
	function dlr_whatsapp_url( string $mensaje ): string {
		$numero = (string) dlr_ajuste( 'whatsapp' );
		if ( '' === $numero ) {
			return '';
		}

		return 'https://wa.me/' . $numero . '?text=' . rawurlencode( $mensaje );
	}
}

if ( ! function_exists( 'dlr_nombre_vehiculo' ) ) {
	/**
	 * "{Marca} {Modelo} {Año}" del vehículo, sin versión. Base del mensaje de WhatsApp y del alt.
	 *
	 * @param int $post_id ID del vehículo.
	 * @return string Con los datos que existan; espacios colapsados.
	 */
	function dlr_nombre_vehiculo( int $post_id ): string {
		$marcas = wp_get_post_terms( $post_id, 'marca', array( 'fields' => 'names' ) );
		$marca  = ( ! is_wp_error( $marcas ) && $marcas ) ? $marcas[0] : '';

		$partes = array( $marca, get_post_meta( $post_id, 'dlr_modelo', true ), get_post_meta( $post_id, 'dlr_anio', true ) );

		return trim( preg_replace( '/\s+/u', ' ', implode( ' ', $partes ) ) );
	}
}

if ( ! function_exists( 'dlr_mensaje_whatsapp_vehiculo' ) ) {
	/**
	 * Mensaje precargado de la ficha (Tech Spec 6.3; sin versión, PRD 17):
	 * "Hola, me interesa el {Marca} {Modelo} {Año} que vi en su sitio." + salto de línea + URL.
	 *
	 * @param int $post_id ID del vehículo.
	 * @return string
	 */
	function dlr_mensaje_whatsapp_vehiculo( int $post_id ): string {
		/* translators: %s: marca, modelo y año del vehículo. */
		$texto = sprintf( __( 'Hola, me interesa el %s que vi en su sitio.', 'dlr' ), dlr_nombre_vehiculo( $post_id ) );

		return $texto . "\n" . get_permalink( $post_id );
	}
}

if ( ! function_exists( 'dlr_alt_imagen' ) ) {
	/**
	 * Texto alternativo de una foto: el del adjunto o, si está vacío,
	 * "{Marca} {Modelo} {Año} – foto {n}" (Tech Spec 10.8).
	 *
	 * @param int $post_id       ID del vehículo.
	 * @param int $attachment_id ID del adjunto.
	 * @param int $n             Número de foto (desde 1).
	 * @return string
	 */
	function dlr_alt_imagen( int $post_id, int $attachment_id, int $n ): string {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $alt ) {
			return $alt;
		}

		/* translators: 1: marca, modelo y año del vehículo; 2: número de foto. */
		return sprintf( __( '%1$s – foto %2$d', 'dlr' ), dlr_nombre_vehiculo( $post_id ), $n );
	}
}

if ( ! function_exists( 'dlr_icono_svg' ) ) {
	/**
	 * Icono SVG inline decorativo (Tech Spec 11.3: sin librerías de iconos). Toma el color
	 * del texto. Trazos de línea propios, de Feather Icons (MIT) o del diseño aprobado
	 * (task-025: datos del vehículo, flechas, chevrones y palomita).
	 *
	 * @param string $nombre Redes (whatsapp, instagram, facebook, tiktok, youtube), datos
	 *                       (auto, calendario, velocimetro, etiqueta, gota, transmision,
	 *                       combustible) o interfaz (flecha-derecha, flecha-izquierda,
	 *                       chevron-abajo, chevron-izquierda, chevron-derecha, palomita).
	 * @return string SVG constante (seguro para imprimir) o vacío si el nombre no existe.
	 */
	function dlr_icono_svg( string $nombre ): string {
		$trazos = array(
			'whatsapp'          => '<path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z"/><path fill="currentColor" stroke="none" d="M9.1 7.6c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3 0 .5.3.6.8 1.2 1.3 1.6.6.5 1.2.9 1.8 1.1.2.1.4 0 .5-.1l.6-.7c.1-.2.3-.2.5-.1l1.6.8c.2.1.3.2.3.4 0 .5-.2 1.1-.6 1.4-.5.4-1.1.6-1.8.5-1.4-.3-2.7-1-3.8-2-1-1-1.8-2.2-2.2-3.5-.2-.7 0-1.5.5-2 .2-.3.5-.5.7-.5Z"/>',
			'instagram'         => '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/>',
			'facebook'          => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
			'tiktok'            => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.7 2.3 4.6 5 5"/>',
			'youtube'           => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><path d="m9.75 15.02 5.75-3.27-5.75-3.27v6.54z"/>',
			// Diseño aprobado (task-025).
			'auto'              => '<path d="M5 17H3v-5l2-5h11l3 5h2v5h-2M5 17a2 2 0 1 0 4 0 2 2 0 1 0-4 0M15 17a2 2 0 1 0 4 0 2 2 0 1 0-4 0M9 17h6M3 12h18"/>',
			'calendario'        => '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
			'velocimetro'       => '<path d="M4.9 17a8 8 0 1 1 14.2 0M12 13l4-4M12 13h.01"/>',
			'etiqueta'          => '<path d="M3 12V4h8l10 10-8 8L3 12zM7.5 7.5h.01"/>',
			'gota'              => '<path d="M12 3c3.5 4.5 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 2.5-6.5 6-11z"/>',
			'transmision'       => '<path d="M6 4v16M12 4v16M18 4v8M6 12h12"/>',
			'combustible'       => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M3 21h12M4 10h10M14 8l3 3v6a1.5 1.5 0 0 0 3 0V8l-3-3"/>',
			'flecha-derecha'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'flecha-izquierda'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'chevron-abajo'     => '<path d="M6 9l6 6 6-6"/>',
			'chevron-izquierda' => '<path d="M15 6l-6 6 6 6"/>',
			'chevron-derecha'   => '<path d="M9 6l6 6-6 6"/>',
			'palomita'          => '<path d="M5 12.4l5 4.6 9-10"/>',
		);

		if ( ! isset( $trazos[ $nombre ] ) ) {
			return '';
		}

		return '<svg class="dlr-icono dlr-icono--' . $nombre . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $trazos[ $nombre ] . '</svg>';
	}
}
