<?php
/**
 * Shortcodes del encabezado y del pie (Tech Spec 3.2, 6.3, 7.4 y 10.8).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [dlr_contacto], [dlr_redes], [dlr_mapa], [dlr_whatsapp_boton] y [dlr_aviso_privacidad].
 * Todos devuelven el HTML (nunca echo), leen los datos con dlr_ajuste() (o de WordPress,
 * el aviso) y devuelven vacío si no hay datos: nada de huecos ni enlaces rotos.
 */
class DLR_Shortcodes {

	/**
	 * Variantes válidas de [dlr_whatsapp_boton].
	 */
	const VARIANTES = array( 'header', 'flotante', 'ficha' );

	/**
	 * Redes sociales en el orden en que se muestran.
	 */
	const REDES = array(
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
		'tiktok'    => 'TikTok',
		'youtube'   => 'YouTube',
	);

	/**
	 * Registra los shortcodes.
	 */
	public function __construct() {
		add_shortcode( 'dlr_contacto', array( $this, 'contacto' ) );
		add_shortcode( 'dlr_redes', array( $this, 'redes' ) );
		add_shortcode( 'dlr_mapa', array( $this, 'mapa' ) );
		add_shortcode( 'dlr_whatsapp_boton', array( $this, 'whatsapp_boton' ) );
		add_shortcode( 'dlr_aviso_privacidad', array( $this, 'aviso_privacidad' ) );
	}

	/**
	 * Título opcional del bloque (atributo titulo=""): solo se imprime si el bloque tiene
	 * contenido, para que un widget sin datos no deje un encabezado huérfano.
	 *
	 * @param string $titulo Texto del título.
	 * @param string $bloque Bloque BEM (ej. dlr-contacto).
	 * @return string
	 */
	private function titulo( string $titulo, string $bloque ): string {
		$titulo = trim( $titulo );

		return '' === $titulo ? '' : '<h2 class="' . esc_attr( $bloque ) . '__titulo">' . esc_html( $titulo ) . '</h2>';
	}

	/**
	 * [dlr_contacto titulo=""]: dirección, teléfono y horario (PRD 19).
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public function contacto( $atts ): string {
		$atts = shortcode_atts( array( 'titulo' => '' ), $atts, 'dlr_contacto' );

		$direccion = (string) dlr_ajuste( 'direccion' );
		$telefono  = (string) dlr_ajuste( 'telefono' );
		$horario   = (string) dlr_ajuste( 'horario' );

		$filas = '';
		if ( '' !== $direccion ) {
			$filas .= '<p class="dlr-contacto__direccion">' . nl2br( esc_html( $direccion ), false ) . '</p>';
		}
		if ( '' !== $telefono ) {
			// tel: solo con dígitos (conserva el + internacional si lo hay).
			$digitos = ( str_starts_with( ltrim( $telefono ), '+' ) ? '+' : '' ) . preg_replace( '/\D+/', '', $telefono );
			$filas  .= '<p class="dlr-contacto__telefono"><a href="' . esc_url( 'tel:' . $digitos, array( 'tel' ) ) . '">' . esc_html( $telefono ) . '</a></p>';
		}
		if ( '' !== $horario ) {
			$filas .= '<p class="dlr-contacto__horario">' . nl2br( esc_html( $horario ), false ) . '</p>';
		}

		if ( '' === $filas ) {
			return '';
		}

		return '<div class="dlr-contacto">' . $this->titulo( $atts['titulo'], 'dlr-contacto' ) . '<address class="dlr-contacto__datos">' . $filas . '</address></div>';
	}

	/**
	 * [dlr_redes titulo=""]: solo las redes con URL (Tech Spec 5.4; PRD 20).
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public function redes( $atts ): string {
		$atts = shortcode_atts( array( 'titulo' => '' ), $atts, 'dlr_redes' );

		$enlaces = '';
		foreach ( self::REDES as $clave => $nombre ) {
			$url = (string) dlr_ajuste( $clave );
			if ( '' === $url ) {
				continue;
			}
			$enlaces .= sprintf(
				'<li><a class="dlr-redes__enlace dlr-redes__enlace--%1$s" href="%2$s" target="_blank" rel="noopener" aria-label="%3$s">%4$s</a></li>',
				esc_attr( $clave ),
				esc_url( $url ),
				esc_attr( $nombre ),
				dlr_icono_svg( $clave )
			);
		}

		if ( '' === $enlaces ) {
			return '';
		}

		return '<div class="dlr-redes">' . $this->titulo( $atts['titulo'], 'dlr-redes' ) . '<ul class="dlr-redes__lista">' . $enlaces . '</ul></div>';
	}

	/**
	 * [dlr_mapa titulo=""]: iframe de Google Maps, solo con el prefijo de embed (Tech Spec 7.4).
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public function mapa( $atts ): string {
		$atts = shortcode_atts( array( 'titulo' => '' ), $atts, 'dlr_mapa' );
		$url  = (string) dlr_ajuste( 'mapa_embed_url' );

		// Se valida otra vez al imprimir: nunca una URL arbitraria en un iframe.
		if ( ! str_starts_with( $url, DLR_Ajustes::PREFIJO_MAPA ) ) {
			return '';
		}

		// "Abrir en Maps": búsqueda de Google Maps con la dirección de Ajustes (sin URL nueva que capturar).
		$direccion = trim( preg_replace( '/\s+/u', ' ', (string) dlr_ajuste( 'direccion' ) ) );
		$abrir     = '' === $direccion ? '' : sprintf(
			'<a class="dlr-mapa__abrir" href="%1$s" target="_blank" rel="noopener">%2$s <span aria-hidden="true">↗</span></a>',
			esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $direccion ) ),
			esc_html__( 'Abrir en Maps', 'dlr' )
		);

		return sprintf(
			'<div class="dlr-mapa">%1$s<div class="dlr-mapa__marco"><iframe src="%2$s" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="%3$s" allowfullscreen></iframe>%4$s</div></div>',
			$this->titulo( $atts['titulo'], 'dlr-mapa' ),
			esc_url( $url ),
			esc_attr__( 'Ubicación de la agencia', 'dlr' ),
			$abrir
		);
	}

	/**
	 * [dlr_whatsapp_boton variante="header|flotante|ficha"] (Tech Spec 6.3 y 10.8).
	 *
	 * Encabezado y flotante llevan el mensaje genérico; la variante ficha, dentro de un
	 * vehículo, el mensaje con marca, modelo, año y URL.
	 *
	 * @param array|string $atts Atributos.
	 * @return string Vacío si no hay número configurado.
	 */
	public function whatsapp_boton( $atts ): string {
		$atts     = shortcode_atts( array( 'variante' => 'header' ), $atts, 'dlr_whatsapp_boton' );
		$variante = in_array( $atts['variante'], self::VARIANTES, true ) ? $atts['variante'] : 'header';

		$mensaje = ( 'ficha' === $variante && is_singular( DLR_CPT_Vehiculo::POST_TYPE ) )
			? dlr_mensaje_whatsapp_vehiculo( get_the_ID() )
			: (string) dlr_ajuste( 'mensaje_generico' );
		$url     = dlr_whatsapp_url( $mensaje );

		if ( '' === $url ) {
			return '';
		}

		$texto = __( 'Contactar por WhatsApp', 'dlr' );

		// El flotante es solo icono: el texto va en aria-label. El encabezado acorta el texto en móvil.
		if ( 'flotante' === $variante ) {
			$contenido = dlr_icono_svg( 'whatsapp' );
			$etiqueta  = ' aria-label="' . esc_attr( $texto ) . '"';
		} elseif ( 'header' === $variante ) {
			$contenido = dlr_icono_svg( 'whatsapp' ) . '<span><span class="dlr-whatsapp__texto-largo">' . esc_html__( 'Contactar por', 'dlr' ) . ' </span>WhatsApp</span>';
			$etiqueta  = '';
		} else {
			$contenido = dlr_icono_svg( 'whatsapp' ) . '<span>' . esc_html( $texto ) . '</span>';
			$etiqueta  = '';
		}

		// esc_attr y no esc_url: esc_url borra el %0A del mensaje de la ficha (DEVNOTES,
		// task-014). dlr_whatsapp_url() arma la URL completa con esquema fijo y rawurlencode().
		return sprintf(
			'<a class="dlr-whatsapp dlr-whatsapp--%1$s" href="%2$s" target="_blank" rel="noopener"%3$s>%4$s</a>',
			esc_attr( $variante ),
			esc_attr( $url ),
			$etiqueta,
			$contenido
		);
	}

	/**
	 * [dlr_aviso_privacidad]: " · Aviso de Privacidad" para la línea del copyright del pie
	 * (task-023). Kadence ejecuta do_shortcode() sobre el HTML del pie.
	 *
	 * El enlace lo arma WordPress con la página asignada en Ajustes → Privacidad (URL y
	 * título ya escapados). Sin página asignada o sin publicar devuelve vacío, incluido el
	 * separador, para no dejar un "·" huérfano.
	 *
	 * @return string
	 */
	public function aviso_privacidad(): string {
		return get_the_privacy_policy_link( ' · ' );
	}
}
