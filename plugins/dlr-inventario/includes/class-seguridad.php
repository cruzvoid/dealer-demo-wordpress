<?php
/**
 * Endurecimiento que no depende del hosting (Tech Spec 6.4 y 7.4).
 *
 * Lo que depende del servidor (WPS Hide Login, wp-config.php, HTTPS, permisos de
 * archivos) se configura en producción (task-019).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bloquea la enumeración de usuarios (REST, archivos de autor, oEmbed y feeds), desactiva
 * XML-RPC y oculta la versión.
 */
class DLR_Seguridad {

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_filter( 'rest_pre_dispatch', array( $this, 'bloquear_usuarios_rest' ), 10, 3 );

		// Otras vías que revelan el nombre de usuario: /?author=1 → /author/{usuario}/,
		// author_name de oEmbed y <dc:creator> de los feeds. Prioridad 1: antes de que
		// redirect_canonical() (prioridad 10) redirija /?author=1 al slug del usuario.
		add_action( 'template_redirect', array( $this, 'sin_archivos_de_autor' ), 1 );
		add_filter( 'oembed_response_data', array( $this, 'oembed_sin_autor' ) );
		add_filter( 'the_author', array( $this, 'autor_en_feeds' ) );

		// xmlrpc_enabled solo apaga los métodos con usuario y contraseña: pingback.ping
		// (vector de DDoS y SSRF) seguiría activo. Sin métodos de WordPress solo quedan los
		// system.* del servidor XML-RPC, que no ejecutan nada (multicall no tiene qué llamar).
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_filter( 'wp_headers', array( $this, 'quitar_x_pingback' ) );

		// Sin versión de WordPress en wp_head ni en los feeds.
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
	}

	/**
	 * 401 en /wp/v2/users (y sus subrutas) sin sesión. El resto de la API sigue abierta:
	 * la usan el editor de bloques y el panel.
	 *
	 * Se revisa la ruta ya resuelta, así que también cubre ?rest_route=/wp/v2/users.
	 *
	 * @param mixed           $resultado Respuesta previa (null si nadie respondió).
	 * @param WP_REST_Server  $servidor  Servidor REST.
	 * @param WP_REST_Request $solicitud Solicitud.
	 * @return mixed
	 */
	public function bloquear_usuarios_rest( $resultado, $servidor, $solicitud ) {
		$ruta = untrailingslashit( strtolower( $solicitud->get_route() ) );

		if ( ( '/wp/v2/users' === $ruta || str_starts_with( $ruta, '/wp/v2/users/' ) ) && ! is_user_logged_in() ) {
			return new WP_Error(
				'dlr_rest_no_autorizado',
				__( 'No tienes permiso para consultar usuarios.', 'dlr' ),
				array( 'status' => 401 )
			);
		}

		return $resultado;
	}

	/**
	 * 404 en los archivos de autor: el sitio no tiene blog ni páginas de autor, y
	 * /author/{usuario}/ revela el nombre de usuario.
	 */
	public function sin_archivos_de_autor() {
		global $wp_query;

		if ( is_author() ) {
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Quita el autor de la respuesta oEmbed (vista previa al incrustar una URL del sitio).
	 *
	 * @param array $datos Datos de la respuesta oEmbed.
	 * @return array
	 */
	public function oembed_sin_autor( $datos ) {
		unset( $datos['author_name'], $datos['author_url'] );
		return $datos;
	}

	/**
	 * En los feeds, el autor es el nombre del sitio y no el del usuario.
	 *
	 * @param string|null $autor Nombre público del autor.
	 * @return string|null
	 */
	public function autor_en_feeds( $autor ) {
		return is_feed() ? get_bloginfo( 'name' ) : $autor;
	}

	/**
	 * Quita el encabezado X-Pingback, que anuncia el endpoint de XML-RPC.
	 *
	 * @param array $encabezados Encabezados HTTP de la respuesta.
	 * @return array
	 */
	public function quitar_x_pingback( $encabezados ) {
		unset( $encabezados['X-Pingback'] );
		return $encabezados;
	}
}
