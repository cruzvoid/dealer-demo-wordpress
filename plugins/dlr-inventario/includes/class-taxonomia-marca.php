<?php
/**
 * Taxonomía marca (Tech Spec 5.2).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra la taxonomía marca del post type vehiculo.
 */
class DLR_Taxonomia_Marca {

	/**
	 * Slug de la taxonomía.
	 */
	const TAXONOMIA = 'marca';

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'registrar' ) );
	}

	/**
	 * Registra la taxonomía. Estático para poder llamarlo desde el hook de activación.
	 */
	public static function registrar() {
		register_taxonomy(
			self::TAXONOMIA,
			'vehiculo',
			array(
				'labels'            => array(
					'name'          => __( 'Marcas', 'dlr' ),
					'singular_name' => __( 'Marca', 'dlr' ),
					'menu_name'     => __( 'Marcas', 'dlr' ),
					'all_items'     => __( 'Todas las marcas', 'dlr' ),
					'edit_item'     => __( 'Editar marca', 'dlr' ),
					'view_item'     => __( 'Ver marca', 'dlr' ),
					'update_item'   => __( 'Actualizar marca', 'dlr' ),
					'add_new_item'  => __( 'Agregar marca', 'dlr' ),
					'new_item_name' => __( 'Nombre de la marca', 'dlr' ),
					'search_items'  => __( 'Buscar marcas', 'dlr' ),
					'not_found'     => __( 'No se encontraron marcas.', 'dlr' ),
					'back_to_items' => __( '← Volver a las marcas', 'dlr' ),
				),
				'hierarchical'      => false,
				'public'            => false,   // Sin páginas de archivo por marca.
				'show_ui'           => true,
				'show_admin_column' => true,
				'meta_box_cb'       => false,   // Se captura con el campo de Meta Box.
				'rewrite'           => false,
				'show_in_rest'      => false,
				'capabilities'      => array(
					'manage_terms' => 'manage_marcas',
					'edit_terms'   => 'manage_marcas',
					'delete_terms' => 'manage_marcas',
					'assign_terms' => 'edit_vehiculos',
				),
			)
		);
	}
}
