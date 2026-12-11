<?php
/**
 * Consulta única del catálogo (Tech Spec 3.3, 5.5 y 6.1).
 *
 * Única fuente de los argumentos de WP_Query del catálogo y de los años disponibles.
 * La usa la portada. Nunca imprime HTML.
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filtros, orden y paginación del catálogo.
 */
class DLR_Catalogo_Query {

	/**
	 * Vehículos por bloque (Tech Spec 6.1).
	 */
	const POR_PAGINA = 12;

	/**
	 * Años con al menos un vehículo publicado, de mayor a menor (Tech Spec 5.5).
	 *
	 * Sin transient: la caché de página de LiteSpeed cubre producción.
	 *
	 * @return int[]
	 */
	public static function anios_disponibles(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Consulta del Tech Spec 5.5; sin caché por decisión del spec.
		$anios = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
				JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = %s
				ORDER BY pm.meta_value+0 DESC",
				'dlr_anio',
				DLR_CPT_Vehiculo::POST_TYPE,
				'publish'
			)
		);

		return array_values( array_unique( array_filter( array_map( 'absint', $anios ) ) ) );
	}

	/**
	 * Marcas con al menos un vehículo publicado (Tech Spec 10.8).
	 *
	 * El conteo de términos de WordPress solo cuenta posts publicados.
	 *
	 * @return WP_Term[]
	 */
	public static function marcas_disponibles(): array {
		$marcas = get_terms(
			array(
				'taxonomy'   => DLR_Taxonomia_Marca::TAXONOMIA,
				'hide_empty' => true,
			)
		);

		return is_wp_error( $marcas ) ? array() : $marcas;
	}

	/**
	 * Cortes del filtro de kilometraje definidos en Ajustes de la agencia (task-022).
	 *
	 * Defensivo: solo enteros positivos, aunque la opción se haya alterado fuera del panel.
	 *
	 * @return int[] Vacío si el filtro está apagado.
	 */
	public static function km_cortes(): array {
		$cortes = dlr_ajuste( 'km_cortes', array() );

		return is_array( $cortes ) ? array_values( array_filter( array_map( 'intval', $cortes ) ) ) : array();
	}

	/**
	 * Normaliza los parámetros del catálogo (Tech Spec 6.1). Los inválidos se ignoran.
	 *
	 * @param array $entrada Parámetros crudos (por ejemplo $_GET).
	 * @return array{marca: string, anio: int, km: int, pagina: int}
	 */
	public static function sanear_filtros( array $entrada ): array {
		// Solo valores simples: ?marca[]=x llegaría como array y sanitize_title() fallaría.
		$valor = static function ( $clave ) use ( $entrada ) {
			return isset( $entrada[ $clave ] ) && is_scalar( $entrada[ $clave ] ) ? (string) $entrada[ $clave ] : '';
		};

		$marca = sanitize_title( $valor( 'marca' ) );
		if ( '' !== $marca && ! term_exists( $marca, DLR_Taxonomia_Marca::TAXONOMIA ) ) {
			$marca = '';
		}

		// intval y no absint: absint( -5 ) es 5, y un negativo debe ignorarse, no volverse positivo.
		$anio = (int) $valor( 'anio' );
		if ( $anio && ! in_array( $anio, self::anios_disponibles(), true ) ) {
			$anio = 0;
		}

		// Solo un corte configurado: cualquier otro kilometraje se ignora.
		$km = (int) $valor( 'km' );
		if ( $km && ! in_array( $km, self::km_cortes(), true ) ) {
			$km = 0;
		}

		$pagina = (int) $valor( 'pagina' );
		if ( $pagina < 1 ) {
			$pagina = 1;
		}

		return array(
			'marca'  => $marca,
			'anio'   => $anio,
			'km'     => $km,
			'pagina' => $pagina,
		);
	}

	/**
	 * Argumentos de WP_Query del catálogo: los 12 vehículos de la página pedida (Tech Spec 6.1).
	 *
	 * @param array $filtros Resultado de sanear_filtros().
	 * @return array
	 */
	public static function args( array $filtros ): array {
		$args = array(
			'post_type'           => DLR_CPT_Vehiculo::POST_TYPE,
			'post_status'         => 'publish', // Solo vehículos disponibles (PRD 10).
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,     // Se necesita el total para la paginación.
			'posts_per_page'      => self::POR_PAGINA,
			'paged'               => max( 1, (int) ( $filtros['pagina'] ?? 1 ) ),
		);

		// Sin tax_query ni meta_query vacías: degradan el rendimiento.
		if ( ! empty( $filtros['marca'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filtro por marca del Tech Spec 6.1.
				array(
					'taxonomy' => DLR_Taxonomia_Marca::TAXONOMIA,
					'field'    => 'slug',
					'terms'    => $filtros['marca'],
				),
			);
		}

		$condiciones = array();
		if ( ! empty( $filtros['anio'] ) ) {
			$condiciones[] = array(
				'key'     => 'dlr_anio',
				'value'   => (int) $filtros['anio'],
				'compare' => '=',
				'type'    => 'NUMERIC',
			);
		}
		if ( ! empty( $filtros['km'] ) ) {
			$condiciones[] = array(
				'key'     => 'dlr_kilometraje',
				'value'   => (int) $filtros['km'],
				'compare' => '<=',
				'type'    => 'NUMERIC',
			);
		}
		if ( $condiciones ) {
			$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $condiciones ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filtros por año y kilometraje del Tech Spec 6.1.
		}

		return $args;
	}
}
