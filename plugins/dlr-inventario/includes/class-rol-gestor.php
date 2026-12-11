<?php
/**
 * Rol gestor_inventario y capacidades del CPT vehiculo (Tech Spec 7.2).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crea el rol gestor_inventario, da las capacidades del CPT al administrador
 * y limita el panel del gestor a Vehículos, Marcas y Medios.
 */
class DLR_Rol_Gestor {

	/**
	 * Slug del rol.
	 */
	const ROL = 'gestor_inventario';

	/**
	 * Versión de las capacidades. Incrementarla al cambiar capacidades() para que
	 * se vuelvan a aplicar en admin_init sin reactivar el plugin.
	 */
	const CAPS_VERSION = 1;

	/**
	 * Opción donde se guarda la versión de capacidades aplicada.
	 */
	const OPCION_VERSION = 'dlr_caps_version';

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_action( 'admin_init', array( __CLASS__, 'actualizar_si_hace_falta' ) );
		add_action( 'admin_menu', array( $this, 'ocultar_menus' ), 999 );
		add_action( 'load-index.php', array( $this, 'redirigir_escritorio' ) );
		add_filter( 'login_redirect', array( $this, 'redirigir_al_entrar' ), 10, 3 );
		add_filter( 'map_meta_cap', array( $this, 'permitir_fotos_de_vehiculos' ), 10, 4 );
	}

	/**
	 * Capacidades del rol gestor_inventario. El administrador recibe las mismas.
	 *
	 * No incluye manage_options, edit_posts, edit_pages, edit_theme_options,
	 * list_users ni activate_plugins: el gestor no toca ajustes, páginas
	 * (Aviso de Privacidad), temas, usuarios ni plugins.
	 *
	 * @return string[]
	 */
	public static function capacidades() {
		return array(
			'read',
			'upload_files',
			'edit_vehiculos',
			'edit_others_vehiculos',
			'edit_published_vehiculos',
			'edit_private_vehiculos',
			'publish_vehiculos',
			'read_private_vehiculos',
			'delete_vehiculos',
			'delete_others_vehiculos',
			'delete_published_vehiculos',
			'delete_private_vehiculos',
			'manage_marcas',
		);
	}

	/**
	 * Crea el rol y asigna las capacidades. Se ejecuta en la activación del plugin
	 * y cuando cambia CAPS_VERSION.
	 */
	public static function instalar() {
		$rol = get_role( self::ROL );
		if ( ! $rol ) {
			$rol = add_role( self::ROL, __( 'Gestor de inventario', 'dlr' ) );
		}

		$administrador = get_role( 'administrator' );

		foreach ( self::capacidades() as $capacidad ) {
			$rol->add_cap( $capacidad );
			if ( $administrador ) {
				$administrador->add_cap( $capacidad );
			}
		}

		update_option( self::OPCION_VERSION, self::CAPS_VERSION );
	}

	/**
	 * Vuelve a aplicar las capacidades si la versión guardada es menor a la actual.
	 */
	public static function actualizar_si_hace_falta() {
		if ( (int) get_option( self::OPCION_VERSION, 0 ) < self::CAPS_VERSION ) {
			self::instalar();
		}
	}

	/**
	 * Elimina el rol y las capacidades agregadas al administrador. Se llama desde
	 * uninstall.php. No toca vehículos ni adjuntos.
	 */
	public static function desinstalar() {
		remove_role( self::ROL );

		$administrador = get_role( 'administrator' );
		if ( $administrador ) {
			foreach ( self::capacidades() as $capacidad ) {
				// read y upload_files son capacidades nativas del administrador.
				if ( ! in_array( $capacidad, array( 'read', 'upload_files' ), true ) ) {
					$administrador->remove_cap( $capacidad );
				}
			}
		}

		delete_option( self::OPCION_VERSION );
	}

	/**
	 * Indica si el usuario actual es gestor de inventario.
	 *
	 * @return bool
	 */
	private function es_gestor() {
		return in_array( self::ROL, (array) wp_get_current_user()->roles, true );
	}

	/**
	 * Oculta al gestor los menús que no le corresponden.
	 */
	public function ocultar_menus() {
		if ( ! $this->es_gestor() ) {
			return;
		}

		remove_menu_page( 'index.php' );                // Escritorio.
		remove_menu_page( 'edit.php' );                 // Entradas.
		remove_menu_page( 'edit.php?post_type=page' );  // Páginas.
		remove_menu_page( 'edit-comments.php' );        // Comentarios.
		remove_menu_page( 'tools.php' );                // Herramientas.
	}

	/**
	 * El Escritorio no se muestra al gestor: /wp-admin/ lo lleva al listado de vehículos.
	 */
	public function redirigir_escritorio() {
		if ( $this->es_gestor() ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=vehiculo' ) );
			exit;
		}
	}

	/**
	 * Permite editar y borrar fotos sin dar edit_posts (que abriría Entradas y Comentarios).
	 *
	 * WordPress exige edit_posts para editar o borrar adjuntos. Quien puede editar
	 * vehículos puede, en su lugar, editar y borrar los adjuntos que subió o los que
	 * pertenecen a un vehículo. El logo y las imágenes de páginas quedan fuera.
	 *
	 * @param string[] $caps    Capacidades primitivas requeridas.
	 * @param string   $cap     Capacidad meta solicitada.
	 * @param int      $user_id ID del usuario.
	 * @param array    $args    Argumentos; $args[0] es el ID del post.
	 * @return string[]
	 */
	public function permitir_fotos_de_vehiculos( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}

		$adjunto = get_post( $args[0] );
		if ( ! $adjunto || 'attachment' !== $adjunto->post_type || ! user_can( $user_id, 'edit_vehiculos' ) ) {
			return $caps;
		}

		$es_suyo        = (int) $adjunto->post_author === (int) $user_id;
		$es_de_vehiculo = $adjunto->post_parent && DLR_CPT_Vehiculo::POST_TYPE === get_post_type( $adjunto->post_parent );

		return ( $es_suyo || $es_de_vehiculo ) ? array( 'upload_files' ) : $caps;
	}

	/**
	 * Al iniciar sesión, el gestor entra directo al listado de vehículos.
	 *
	 * @param string           $redirect_to URL de destino.
	 * @param string           $solicitada  URL solicitada originalmente.
	 * @param WP_User|WP_Error $usuario     Usuario que inicia sesión.
	 * @return string
	 */
	public function redirigir_al_entrar( $redirect_to, $solicitada, $usuario ) {
		if ( $usuario instanceof WP_User && in_array( self::ROL, (array) $usuario->roles, true ) ) {
			return admin_url( 'edit.php?post_type=vehiculo' );
		}

		return $redirect_to;
	}
}
