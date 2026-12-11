<?php
/**
 * Validación de campos obligatorios al publicar (Tech Spec 5.3 y 10.6).
 *
 * La validación de Meta Box vive en el navegador y se puede saltar; esta es la
 * del lado del servidor.
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Regresa a borrador un vehículo que se intenta publicar con obligatorios vacíos
 * y avisa en el panel qué falta.
 */
class DLR_Validacion {

	/**
	 * Prefijo del transient con los campos faltantes (se completa con post y usuario).
	 */
	const TRANSIENT = 'dlr_faltantes_';

	/**
	 * Estado de cada vehículo antes del guardado en curso, por ID.
	 *
	 * @var array<int, string>
	 */
	private $estado_anterior = array();

	/**
	 * Indica si en esta petición se regresó algún vehículo a borrador.
	 *
	 * @var bool
	 */
	private $regresado = false;

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_action( 'transition_post_status', array( $this, 'recordar_estado' ), 10, 3 );
		// Prioridad 30: después de Meta Box (10) y del título y slug automáticos (20).
		add_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'validar' ), 30, 2 );
		add_filter( 'redirect_post_location', array( $this, 'quitar_mensaje_publicado' ) );
		add_action( 'admin_notices', array( $this, 'aviso' ) );
	}

	/**
	 * Guarda el estado previo del vehículo. WordPress dispara transition_post_status
	 * antes de save_post, así que validar() sabe si era la primera publicación.
	 *
	 * @param string  $nuevo    Estado nuevo.
	 * @param string  $anterior Estado anterior.
	 * @param WP_Post $post     Post.
	 */
	public function recordar_estado( $nuevo, $anterior, $post ) {
		if ( DLR_CPT_Vehiculo::POST_TYPE === $post->post_type ) {
			$this->estado_anterior[ $post->ID ] = $anterior;
		}
	}

	/**
	 * Regresa el vehículo a borrador si faltan obligatorios.
	 *
	 * @param int     $post_id ID del vehículo.
	 * @param WP_Post $post    Vehículo.
	 */
	public function validar( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( DLR_CPT_Vehiculo::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// Se relee: la prioridad 20 pudo actualizar el post. Un borrador incompleto es válido.
		if ( 'publish' !== get_post_status( $post_id ) ) {
			return;
		}

		$faltantes = $this->faltantes( $post_id );
		if ( ! $faltantes ) {
			return;
		}

		remove_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'validar' ), 30 );
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
		add_action( 'save_post_' . DLR_CPT_Vehiculo::POST_TYPE, array( $this, 'validar' ), 30, 2 );

		// La publicación no ocurrió: si el slug se fijó en este mismo guardado
		// (prioridad 20), se libera para que se genere con los datos corregidos.
		if ( 'publish' !== ( $this->estado_anterior[ $post_id ] ?? '' ) ) {
			delete_post_meta( $post_id, DLR_Titulo_Slug::META_SLUG_FIJO );
		}

		// El guardado termina en una redirección: el aviso se muestra en el siguiente pintado.
		set_transient( $this->clave( $post_id ), $faltantes, 5 * MINUTE_IN_SECONDS );
		$this->regresado = true;
	}

	/**
	 * Quita el mensaje "publicado" de WordPress cuando el vehículo se regresó a borrador.
	 *
	 * @param string $ubicacion URL de redirección tras guardar.
	 * @return string
	 */
	public function quitar_mensaje_publicado( $ubicacion ) {
		return $this->regresado ? remove_query_arg( 'message', $ubicacion ) : $ubicacion;
	}

	/**
	 * Muestra los campos faltantes en la pantalla de edición del vehículo.
	 */
	public function aviso() {
		$pantalla = get_current_screen();
		if ( ! $pantalla || 'post' !== $pantalla->base || DLR_CPT_Vehiculo::POST_TYPE !== $pantalla->post_type ) {
			return;
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return;
		}

		$faltantes = get_transient( $this->clave( $post_id ) );
		if ( ! is_array( $faltantes ) || ! $faltantes ) {
			return;
		}
		delete_transient( $this->clave( $post_id ) );

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: campos faltantes separados por coma. */
					__( 'El vehículo se guardó como borrador. Faltan: %s.', 'dlr' ),
					implode( ', ', $faltantes )
				)
			)
		);
	}

	/**
	 * Etiquetas de los campos obligatorios vacíos, en el orden de la caja de captura.
	 *
	 * @param int $post_id ID del vehículo.
	 * @return string[]
	 */
	private function faltantes( $post_id ) {
		$faltantes = array();

		$marcas = wp_get_post_terms( $post_id, DLR_Taxonomia_Marca::TAXONOMIA, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $marcas ) || ! $marcas ) {
			$faltantes[] = __( 'Marca', 'dlr' );
		}

		// Sin empty(): "0" es válido en precio y kilometraje.
		$campos = array(
			'dlr_modelo'      => __( 'Modelo', 'dlr' ),
			'dlr_anio'        => __( 'Año', 'dlr' ),
			'dlr_precio'      => __( 'Precio (MXN)', 'dlr' ),
			'dlr_kilometraje' => __( 'Kilometraje', 'dlr' ),
		);
		foreach ( $campos as $meta => $etiqueta ) {
			if ( '' === trim( (string) get_post_meta( $post_id, $meta, true ) ) ) {
				$faltantes[] = $etiqueta;
			}
		}

		if ( ! has_post_thumbnail( $post_id ) ) {
			$faltantes[] = __( 'Foto principal', 'dlr' );
		}

		return $faltantes;
	}

	/**
	 * Clave del transient, por vehículo y usuario.
	 *
	 * @param int $post_id ID del vehículo.
	 * @return string
	 */
	private function clave( $post_id ) {
		return self::TRANSIENT . $post_id . '_' . get_current_user_id();
	}
}
