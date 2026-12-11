<?php
/**
 * Custom Post Type vehiculo (Tech Spec 5.1).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el post type vehiculo, desactiva el editor de bloques para él
 * y redirige /autos/ a la portada.
 */
class DLR_CPT_Vehiculo {

	/**
	 * Slug del post type.
	 */
	const POST_TYPE = 'vehiculo';

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'registrar' ) );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'desactivar_editor_bloques' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'redirigir_archivo' ) );
	}

	/**
	 * Registra el post type. Estático para poder llamarlo desde el hook de activación.
	 */
	public static function registrar() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'                   => __( 'Vehículos', 'dlr' ),
					'singular_name'          => __( 'Vehículo', 'dlr' ),
					'menu_name'              => __( 'Vehículos', 'dlr' ),
					'name_admin_bar'         => __( 'Vehículo', 'dlr' ),
					'add_new'                => __( 'Agregar vehículo', 'dlr' ),
					'add_new_item'           => __( 'Agregar vehículo', 'dlr' ),
					'new_item'               => __( 'Nuevo vehículo', 'dlr' ),
					'edit_item'              => __( 'Editar vehículo', 'dlr' ),
					'view_item'              => __( 'Ver vehículo', 'dlr' ),
					'view_items'             => __( 'Ver vehículos', 'dlr' ),
					'all_items'              => __( 'Todos los vehículos', 'dlr' ),
					'search_items'           => __( 'Buscar vehículos', 'dlr' ),
					'not_found'              => __( 'No se encontraron vehículos.', 'dlr' ),
					'not_found_in_trash'     => __( 'No hay vehículos en la papelera.', 'dlr' ),
					'featured_image'         => __( 'Foto principal', 'dlr' ),
					'set_featured_image'     => __( 'Elegir foto principal', 'dlr' ),
					'remove_featured_image'  => __( 'Quitar foto principal', 'dlr' ),
					'use_featured_image'     => __( 'Usar como foto principal', 'dlr' ),
					'item_published'         => __( 'Vehículo publicado.', 'dlr' ),
					'item_updated'           => __( 'Vehículo actualizado.', 'dlr' ),
					'item_reverted_to_draft' => __( 'Vehículo regresado a borrador.', 'dlr' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'has_archive'        => false,          // El catálogo vive en la portada.
				'rewrite'            => array(
					'slug'       => 'autos',
					'with_front' => false,
				),
				'supports'           => array( 'editor', 'thumbnail', 'revisions' ), // Sin 'title': es automático.
				'menu_icon'          => 'dashicons-car',
				'menu_position'      => 5,
				'show_in_rest'       => false,          // Editor clásico; sin exposición en /wp/v2.
				'capability_type'    => array( 'vehiculo', 'vehiculos' ),
				'map_meta_cap'       => true,
			)
		);
	}

	/**
	 * Usa el editor clásico para vehículos: la captura es una sola pantalla con Meta Box.
	 *
	 * @param bool   $usar      Si se usa el editor de bloques.
	 * @param string $post_type Post type en edición.
	 * @return bool
	 */
	public function desactivar_editor_bloques( $usar, $post_type ) {
		return self::POST_TYPE === $post_type ? false : $usar;
	}

	/**
	 * Redirige /autos/ (sin slug) a la portada con 301.
	 */
	public function redirigir_archivo() {
		global $wp;

		if ( is_post_type_archive( self::POST_TYPE ) || 'autos' === $wp->request ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
}
