<?php
/**
 * Título y slug automáticos del vehículo (Tech Spec 5.1 y 5.3).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Genera el título "{Marca} {Modelo} {Versión} {Año}" en cada guardado y el slug
 * "{marca}-{modelo}-{anio}" hasta la primera publicación, cuando queda fijo.
 */
class DLR_Titulo_Slug {

	/**
	 * Meta privada que indica que el slug ya no debe cambiar.
	 */
	const META_SLUG_FIJO = '_dlr_slug_fijo';

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		// Prioridad 20: después de que Meta Box guarde los campos (10) y antes de la validación (30).
		add_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'actualizar' ), 20, 2 );
	}

	/**
	 * Regenera título y slug del vehículo.
	 *
	 * @param int     $post_id ID del vehículo.
	 * @param WP_Post $post    Vehículo.
	 */
	public function actualizar( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( DLR_CPT_Vehiculo::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$datos = $this->datos( $post_id );
		if ( '' === $datos['marca'] || '' === $datos['modelo'] || '' === $datos['anio'] ) {
			return; // Sin título a medias: la validación (task-007) impide publicarlo.
		}

		$cambios = array( 'ID' => $post_id );

		$titulo = $this->limpiar( implode( ' ', array( $datos['marca'], $datos['modelo'], $datos['version'], $datos['anio'] ) ) );
		if ( $titulo !== $post->post_title ) {
			$cambios['post_title'] = $titulo;
		}

		$slug_fijo = (bool) get_post_meta( $post_id, self::META_SLUG_FIJO, true );
		if ( ! $slug_fijo ) {
			// Sin versión. WordPress agrega -2, -3 si el slug se repite.
			$cambios['post_name'] = sanitize_title( $datos['marca'] . ' ' . $datos['modelo'] . ' ' . $datos['anio'] );
		}

		if ( count( $cambios ) > 1 ) {
			remove_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'actualizar' ), 20 );
			wp_update_post( $cambios );
			add_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'actualizar' ), 20, 2 );
		}

		if ( ! $slug_fijo && 'publish' === get_post_status( $post_id ) ) {
			update_post_meta( $post_id, self::META_SLUG_FIJO, 1 );
		}
	}

	/**
	 * Lee marca, modelo, versión y año del vehículo.
	 *
	 * @param int $post_id ID del vehículo.
	 * @return array{marca: string, modelo: string, version: string, anio: string}
	 */
	private function datos( $post_id ) {
		$marcas = wp_get_post_terms( $post_id, DLR_Taxonomia_Marca::TAXONOMIA, array( 'fields' => 'names' ) );

		return array(
			'marca'   => ( ! is_wp_error( $marcas ) && $marcas ) ? $this->limpiar( $marcas[0] ) : '',
			'modelo'  => $this->limpiar( (string) get_post_meta( $post_id, 'dlr_modelo', true ) ),
			'version' => $this->limpiar( (string) get_post_meta( $post_id, 'dlr_version', true ) ),
			'anio'    => $this->limpiar( (string) get_post_meta( $post_id, 'dlr_anio', true ) ),
		);
	}

	/**
	 * Colapsa espacios repetidos y recorta extremos.
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	private function limpiar( $texto ) {
		return trim( preg_replace( '/\s+/u', ' ', $texto ) );
	}
}
