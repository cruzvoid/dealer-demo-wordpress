<?php
/**
 * SEO nativo, sin plugin (Tech Spec 12.3 y 6.1).
 *
 * Todo el SEO del sitio vive aquí: separador del título, meta descripción, Open Graph,
 * robots de la portada filtrada y ajustes del sitemap nativo. El canonical lo emite
 * WordPress (fichas y portada estática, incluso con parámetros): no se duplica.
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Etiquetas SEO de la portada y de la ficha del vehículo.
 */
class DLR_SEO {

	/**
	 * Longitud máxima de la meta descripción.
	 */
	const MAX_DESCRIPCION = 160;

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_filter( 'document_title_separator', array( $this, 'separador' ) );
		add_filter( 'wp_robots', array( $this, 'robots' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'sitemap_sin_usuarios' ), 10, 2 );
		add_action( 'wp_head', array( $this, 'imprimir_etiquetas' ), 5 );
		// Sin esto la página "Inicio" no tiene caja de extracto y la portada no podría tener descripción propia.
		add_action( 'init', array( $this, 'extracto_en_paginas' ) );
	}

	/**
	 * Separador del título: "BMW X5 xDrive40i 2022 | Dealer Demo".
	 *
	 * @return string
	 */
	public function separador() {
		return '|';
	}

	/**
	 * `noindex, follow` en la portada con marca, año, kilometraje o página > 1 (Tech Spec 6.1).
	 *
	 * @param array $robots Directivas de wp_robots.
	 * @return array
	 */
	public function robots( $robots ) {
		if ( ! is_front_page() ) {
			return $robots;
		}

		// Se revisa la entrada cruda y no la saneada: ?marca=inexistente muestra el catálogo
		// completo en otra URL y tampoco debe indexarse. Lectura pública por GET: sin nonce.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$filtrada = ! empty( $_GET['marca'] ) || ! empty( $_GET['anio'] ) || ! empty( $_GET['km'] )
			|| ( isset( $_GET['pagina'] ) && is_scalar( $_GET['pagina'] ) && (int) $_GET['pagina'] > 1 );
		// phpcs:enable

		if ( $filtrada ) {
			unset( $robots['index'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}

	/**
	 * Excluye el sitemap de usuarios (no exponer nombres de usuario).
	 *
	 * @param WP_Sitemaps_Provider|false $proveedor Proveedor.
	 * @param string                     $nombre    Nombre del proveedor.
	 * @return WP_Sitemaps_Provider|false
	 */
	public function sitemap_sin_usuarios( $proveedor, $nombre ) {
		return 'users' === $nombre ? false : $proveedor;
	}

	/**
	 * Habilita el extracto en las páginas (descripción de la portada).
	 */
	public function extracto_en_paginas() {
		add_post_type_support( 'page', 'excerpt' );
	}

	/**
	 * Meta descripción y Open Graph de la portada y la ficha.
	 */
	public function imprimir_etiquetas() {
		if ( is_singular( DLR_CPT_Vehiculo::POST_TYPE ) ) {
			$datos = $this->datos_ficha( get_queried_object_id() );
		} elseif ( is_front_page() ) {
			$datos = $this->datos_portada();
		} else {
			return;
		}

		$descripcion = $this->recortar( $datos['descripcion'] );

		if ( '' !== $descripcion ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $descripcion ) );
		}

		$og = array(
			'og:locale'      => 'es_MX',
			'og:type'        => $datos['tipo'],
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $datos['titulo'],
			'og:description' => $descripcion,
			'og:url'         => $datos['url'],
		);

		if ( $datos['imagen'] ) {
			$imagen = wp_get_attachment_image_src( $datos['imagen'], $datos['tamano'] );
			if ( $imagen ) {
				$og['og:image']        = $imagen[0];
				$og['og:image:width']  = (string) $imagen[1];
				$og['og:image:height'] = (string) $imagen[2];
			}
		}

		foreach ( $og as $propiedad => $valor ) {
			if ( '' === $valor ) {
				continue;
			}
			$valor = in_array( $propiedad, array( 'og:url', 'og:image' ), true ) ? esc_url( $valor ) : esc_attr( $valor );
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $propiedad ), $valor ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba según el tipo.
		}
	}

	/**
	 * Datos SEO de la ficha. El post_title ya es "{Marca} {Modelo} {Versión} {Año}" (task-006).
	 *
	 * @param int $post_id ID del vehículo.
	 * @return array{titulo: string, descripcion: string, url: string, tipo: string, imagen: int, tamano: string}
	 */
	private function datos_ficha( $post_id ) {
		$titulo = get_the_title( $post_id );
		$km     = dlr_formato_km( get_post_meta( $post_id, 'dlr_kilometraje', true ) );
		$precio = dlr_formato_precio( get_post_meta( $post_id, 'dlr_precio', true ) );

		/* translators: 1: marca, modelo, versión y año; 2: kilometraje formateado; 3: precio formateado. */
		$descripcion = sprintf( __( '%1$s seminuevo, %2$s. Precio: %3$s. Contáctanos por WhatsApp.', 'dlr' ), $titulo, $km, $precio );

		return array(
			'titulo'      => $titulo,
			'descripcion' => $descripcion,
			'url'         => get_permalink( $post_id ),
			'tipo'        => 'article',
			'imagen'      => (int) get_post_thumbnail_id( $post_id ),
			'tamano'      => 'dlr-ficha',
		);
	}

	/**
	 * Datos SEO de la portada: extracto de "Inicio" o la descripción del sitio; imagen = logo.
	 *
	 * @return array{titulo: string, descripcion: string, url: string, tipo: string, imagen: int, tamano: string}
	 */
	private function datos_portada() {
		$inicio      = (int) get_option( 'page_on_front' );
		$descripcion = $inicio ? trim( (string) get_post_field( 'post_excerpt', $inicio, 'raw' ) ) : '';
		if ( '' === $descripcion ) {
			$descripcion = get_bloginfo( 'description' );
		}

		return array(
			'titulo'      => get_bloginfo( 'name' ),
			'descripcion' => $descripcion,
			'url'         => home_url( '/' ),
			'tipo'        => 'website',
			'imagen'      => (int) get_theme_mod( 'custom_logo' ),
			'tamano'      => 'full',
		);
	}

	/**
	 * Texto plano de una línea, recortado a ~160 caracteres sin partir palabras.
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	private function recortar( $texto ) {
		$texto = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $texto ) ) );
		if ( mb_strlen( $texto ) <= self::MAX_DESCRIPCION ) {
			return $texto;
		}

		$corte   = mb_substr( $texto, 0, self::MAX_DESCRIPCION - 1 );
		$espacio = mb_strrpos( $corte, ' ' );
		if ( false !== $espacio ) {
			$corte = mb_substr( $corte, 0, $espacio );
		}

		return rtrim( $corte, ' ,.;:' ) . '…';
	}
}
