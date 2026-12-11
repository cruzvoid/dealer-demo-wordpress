<?php
/**
 * Campos personalizados del vehículo con Meta Box (Tech Spec 5.3).
 *
 * Meta Box solo se usa para capturar en el panel. El frontend lee siempre con
 * get_post_meta(), nunca con rwmb_meta() (Tech Spec 3.3).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra la caja "Datos del vehículo" y avisa si Meta Box está desactivado.
 */
class DLR_Campos_Vehiculo {

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_filter( 'rwmb_meta_boxes', array( $this, 'registrar' ) );
		add_action( 'admin_notices', array( $this, 'aviso_meta_box_desactivado' ) );
		add_action( 'add_meta_boxes_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'quitar_cajas_ajenas' ) );
	}

	/**
	 * Deja la captura en una sola caja (Tech Spec 5.1).
	 *
	 * Quita "Campos personalizados" (Kadence activa custom-fields en todos los post
	 * types, y esa caja permitiría editar dlr_precio y demás sin las reglas del
	 * formulario) y "Post Settings" de Kadence (diseño por página; la ficha tiene
	 * plantilla propia).
	 */
	public function quitar_cajas_ajenas() {
		remove_meta_box( 'postcustom', DLR_CPT_Vehiculo::POST_TYPE, 'normal' );
		remove_meta_box( '_kad_classic_meta_control', DLR_CPT_Vehiculo::POST_TYPE, 'side' );
	}

	/**
	 * Agrega la caja "Datos del vehículo" con los campos en el orden del Tech Spec 5.3.
	 *
	 * @param array $meta_boxes Meta boxes registradas.
	 * @return array
	 */
	public function registrar( $meta_boxes ) {
		$meta_boxes[] = array(
			'id'         => 'dlr_datos_vehiculo',
			'title'      => __( 'Datos del vehículo', 'dlr' ),
			'post_types' => array( DLR_CPT_Vehiculo::POST_TYPE ),
			'context'    => 'normal',
			'priority'   => 'high',
			'fields'     => array(
				array(
					'name'        => __( 'Marca', 'dlr' ),
					'id'          => 'dlr_marca',   // No se guarda como meta: asigna el término de la taxonomía.
					'type'        => 'taxonomy',
					'taxonomy'    => DLR_Taxonomia_Marca::TAXONOMIA,
					'field_type'  => 'select_advanced',
					'multiple'    => false,
					'placeholder' => __( 'Elige una marca', 'dlr' ),
					'required'    => true,
				),
				array(
					'name'      => __( 'Modelo', 'dlr' ),
					'id'        => 'dlr_modelo',
					'type'      => 'text',
					'maxlength' => 60,
					'required'  => true,
					'desc'      => __( 'Ejemplo: X5', 'dlr' ),
				),
				array(
					'name'      => __( 'Versión', 'dlr' ),
					'id'        => 'dlr_version',
					'type'      => 'text',
					'maxlength' => 60,
					'desc'      => __( 'Ejemplo: xDrive40i M Sport', 'dlr' ),
				),
				array(
					'name'     => __( 'Año', 'dlr' ),
					'id'       => 'dlr_anio',
					'type'     => 'number',
					'min'      => 1990,
					'max'      => (int) gmdate( 'Y' ) + 1,
					'step'     => 1,
					'required' => true,
				),
				array(
					'name'     => __( 'Precio (MXN)', 'dlr' ),
					'id'       => 'dlr_precio',
					'type'     => 'number',
					'min'      => 0,
					'step'     => 1,
					'required' => true,
					'desc'     => __( 'Solo números, sin signo de pesos ni comas. Ejemplo: 1250000', 'dlr' ),
				),
				array(
					'name'     => __( 'Kilometraje', 'dlr' ),
					'id'       => 'dlr_kilometraje',
					'type'     => 'number',
					'min'      => 0,
					'step'     => 1,
					'required' => true,
					'desc'     => __( 'Solo números. Ejemplo: 35000', 'dlr' ),
				),
				array(
					'name'      => __( 'Color', 'dlr' ),
					'id'        => 'dlr_color',
					'type'      => 'text',
					'maxlength' => 40,
				),
				array(
					'name'        => __( 'Transmisión', 'dlr' ),
					'id'          => 'dlr_transmision',
					'type'        => 'select',
					'placeholder' => __( 'Sin especificar', 'dlr' ),
					'options'     => dlr_opciones_campo( 'dlr_transmision' ),
				),
				array(
					'name'        => __( 'Combustible', 'dlr' ),
					'id'          => 'dlr_combustible',
					'type'        => 'select',
					'placeholder' => __( 'Sin especificar', 'dlr' ),
					'options'     => dlr_opciones_campo( 'dlr_combustible' ),
				),
				array(
					'name'       => __( 'Equipamiento destacado', 'dlr' ),
					'id'         => 'dlr_equipamiento',
					'type'       => 'text',
					'clone'      => true,
					'max_clone'  => 15,
					'sort_clone' => true,
					'add_button' => __( '+ Agregar característica', 'dlr' ),
					'desc'       => __( 'Una característica por fila. Ejemplo: Techo panorámico', 'dlr' ),
				),
				array(
					'name'             => __( 'Galería', 'dlr' ),
					'id'               => 'dlr_galeria',
					'type'             => 'image_advanced',
					'max_file_uploads' => 20,
					'desc'             => __( "Fotos adicionales. La foto principal se sube en la caja 'Foto principal'.", 'dlr' ),
				),
			),
		);

		return $meta_boxes;
	}

	/**
	 * Aviso a administradores si Meta Box está desactivado (Tech Spec 10.4).
	 */
	public function aviso_meta_box_desactivado() {
		if ( defined( 'RWMB_VER' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'El plugin Meta Box está desactivado: no se pueden capturar datos nuevos de vehículos. Actívalo en Plugins. El sitio público sigue funcionando.', 'dlr' )
		);
	}
}
