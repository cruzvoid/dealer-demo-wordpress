<?php
/**
 * Página "Ajustes de la agencia" (Tech Spec 5.4 y 7.4).
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra la página Ajustes → Ajustes de la agencia con la Settings API. Todos los
 * datos del negocio viven en una sola opción serializada, dlr_ajustes, que se lee
 * siempre con dlr_ajuste().
 */
class DLR_Ajustes {

	/**
	 * Nombre de la opción y del grupo de la Settings API.
	 */
	const OPCION = 'dlr_ajustes';

	/**
	 * Slug de la página de ajustes.
	 */
	const PAGINA = 'dlr-ajustes';

	/**
	 * Único prefijo aceptado para la URL del mapa (Tech Spec 7.4).
	 */
	const PREFIJO_MAPA = 'https://www.google.com/maps/embed?';

	/**
	 * Máximo de cortes del filtro de kilometraje y su valor más alto (task-022).
	 */
	const MAX_KM_CORTES = 8;
	const MAX_KM        = 999999;

	/**
	 * Un kilometraje escrito con comas de miles ("20,000") o sin ellas ("20000").
	 */
	const PATRON_KM = '/\d{1,3}(?:,\d{3})+(?!\d)|\d+/';

	/**
	 * Engancha los hooks de la clase.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'agregar_pagina' ) );
		add_action( 'admin_init', array( $this, 'registrar' ) );
	}

	/**
	 * Campos de la página, agrupados por sección.
	 *
	 * @return array<string, array{titulo: string, campos: array<string, array>}>
	 */
	private function secciones(): array {
		return array(
			'dlr_contacto'  => array(
				'titulo' => __( 'Contacto', 'dlr' ),
				'campos' => array(
					'whatsapp'         => array(
						'etiqueta'    => __( 'WhatsApp', 'dlr' ),
						'tipo'        => 'tel',
						'descripcion' => __( '12 dígitos, empezando con 52. Ejemplo: 524441234567 (sin espacios ni signos).', 'dlr' ),
					),
					'mensaje_generico' => array(
						'etiqueta'    => __( 'Mensaje genérico', 'dlr' ),
						'tipo'        => 'text',
						'max'         => 200,
						'descripcion' => __( 'Mensaje precargado del botón flotante de WhatsApp.', 'dlr' ),
					),
					'telefono'         => array(
						'etiqueta' => __( 'Teléfono', 'dlr' ),
						'tipo'     => 'text',
						'max'      => 30,
					),
				),
			),
			'dlr_ubicacion' => array(
				'titulo' => __( 'Ubicación y horario', 'dlr' ),
				'campos' => array(
					'direccion'      => array(
						'etiqueta' => __( 'Dirección', 'dlr' ),
						'tipo'     => 'textarea',
						'max'      => 300,
					),
					'horario'        => array(
						'etiqueta' => __( 'Horario', 'dlr' ),
						'tipo'     => 'textarea',
						'max'      => 300,
					),
					'mapa_embed_url' => array(
						'etiqueta'    => __( 'URL del mapa', 'dlr' ),
						'tipo'        => 'url',
						'descripcion' => __( 'En Google Maps: Compartir → Insertar un mapa → copiar solo el valor de src.', 'dlr' ),
					),
				),
			),
			'dlr_redes'     => array(
				'titulo' => __( 'Redes sociales', 'dlr' ),
				'campos' => array(
					'instagram' => array(
						'etiqueta' => __( 'Instagram', 'dlr' ),
						'tipo'     => 'url',
					),
					'facebook'  => array(
						'etiqueta' => __( 'Facebook', 'dlr' ),
						'tipo'     => 'url',
					),
					'tiktok'    => array(
						'etiqueta' => __( 'TikTok', 'dlr' ),
						'tipo'     => 'url',
					),
					'youtube'   => array(
						'etiqueta'    => __( 'YouTube', 'dlr' ),
						'tipo'        => 'url',
						'descripcion' => __( 'Dirección completa del perfil. Vacío = la red no se muestra.', 'dlr' ),
					),
				),
			),
			'dlr_catalogo'  => array(
				'titulo' => __( 'Catálogo', 'dlr' ),
				'campos' => array(
					'km_cortes' => array(
						'etiqueta'    => __( 'Filtro de kilometraje', 'dlr' ),
						'tipo'        => 'text',
						'max'         => 200,
						'descripcion' => __( 'Kilometrajes máximos del filtro, separados por comas. Ejemplo: 20000, 40000, 60000, 80000, 100000. Hasta 8. Vacío = el filtro no se muestra.', 'dlr' ),
					),
				),
			),
		);
	}

	/**
	 * Agrega Ajustes → Ajustes de la agencia. Solo administradores (Tech Spec 7.2).
	 */
	public function agregar_pagina() {
		add_options_page(
			__( 'Ajustes de la agencia', 'dlr' ),
			__( 'Ajustes de la agencia', 'dlr' ),
			'manage_options',
			self::PAGINA,
			array( $this, 'renderizar_pagina' )
		);
	}

	/**
	 * Registra la opción, las secciones y los campos.
	 */
	public function registrar() {
		register_setting(
			self::OPCION,
			self::OPCION,
			array(
				'type'              => 'array',
				'default'           => array(),
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanear' ),
			)
		);

		foreach ( $this->secciones() as $id_seccion => $seccion ) {
			add_settings_section( $id_seccion, $seccion['titulo'], '__return_false', self::PAGINA );

			foreach ( $seccion['campos'] as $clave => $campo ) {
				add_settings_field(
					'dlr_ajuste_' . $clave,
					$campo['etiqueta'],
					array( $this, 'renderizar_campo' ),
					self::PAGINA,
					$id_seccion,
					array_merge(
						$campo,
						array(
							'clave'     => $clave,
							'label_for' => 'dlr-ajuste-' . $clave,
						)
					)
				);
			}
		}
	}

	/**
	 * Valida cada clave según la tabla del Tech Spec 5.4. Las claves desconocidas se
	 * descartan. Un WhatsApp o un mapa inválidos conservan el valor anterior.
	 *
	 * @param mixed $entrada Valores enviados por el formulario.
	 * @return array Valores saneados.
	 */
	public function sanear( $entrada ): array {
		$entrada = is_array( $entrada ) ? $entrada : array();
		$texto   = static function ( string $clave ) use ( $entrada ): string {
			return isset( $entrada[ $clave ] ) && is_scalar( $entrada[ $clave ] ) ? (string) $entrada[ $clave ] : '';
		};
		$salida  = array();

		// WhatsApp: solo dígitos, exactamente 12 y empezando con 52. Vacío = sin botones.
		$whatsapp = preg_replace( '/\D+/', '', $texto( 'whatsapp' ) );
		if ( '' === $whatsapp || preg_match( '/^52\d{10}$/', $whatsapp ) ) {
			$salida['whatsapp'] = $whatsapp;
		} else {
			$salida['whatsapp'] = (string) dlr_ajuste( 'whatsapp' );
			add_settings_error(
				self::OPCION,
				'dlr_whatsapp_invalido',
				__( 'El número de WhatsApp debe tener 12 dígitos y empezar con 52 (ejemplo: 524441234567). Se conservó el valor anterior.', 'dlr' )
			);
		}

		$salida['mensaje_generico'] = mb_substr( sanitize_text_field( $texto( 'mensaje_generico' ) ), 0, 200 );
		$salida['telefono']         = mb_substr( sanitize_text_field( $texto( 'telefono' ) ), 0, 30 );
		$salida['direccion']        = mb_substr( sanitize_textarea_field( $texto( 'direccion' ) ), 0, 300 );
		$salida['horario']          = mb_substr( sanitize_textarea_field( $texto( 'horario' ) ), 0, 300 );

		// Mapa: solo el embed de Google Maps (el iframe se imprime tal cual en el sitio).
		$mapa = esc_url_raw( trim( $texto( 'mapa_embed_url' ) ), array( 'https' ) );
		if ( '' === $mapa || str_starts_with( $mapa, self::PREFIJO_MAPA ) ) {
			$salida['mapa_embed_url'] = $mapa;
		} else {
			$salida['mapa_embed_url'] = (string) dlr_ajuste( 'mapa_embed_url' );
			add_settings_error(
				self::OPCION,
				'dlr_mapa_invalido',
				__( 'La URL del mapa debe empezar con https://www.google.com/maps/embed? (en Google Maps: Compartir → Insertar un mapa → copiar solo el valor de src). Se conservó el valor anterior.', 'dlr' )
			);
		}

		// Redes: vacío = red inactiva.
		foreach ( array( 'instagram', 'facebook', 'tiktok', 'youtube' ) as $red ) {
			$salida[ $red ] = esc_url_raw( trim( $texto( $red ) ), array( 'http', 'https' ) );
		}

		$salida['km_cortes'] = $this->sanear_km_cortes( $texto( 'km_cortes' ) );

		return $salida;
	}

	/**
	 * Cortes del filtro de kilometraje: lista de enteros positivos, sin duplicados,
	 * ordenada y de hasta MAX_KM_CORTES. Vacío = filtro apagado. Con texto que no sea
	 * un kilometraje válido se conserva el valor anterior.
	 *
	 * @param string $entrada Texto del campo, por ejemplo "20,000, 40000".
	 * @return int[]
	 */
	private function sanear_km_cortes( string $entrada ): array {
		preg_match_all( self::PATRON_KM, $entrada, $coincidencias );
		$resto   = preg_replace( self::PATRON_KM, '', $entrada );
		$numeros = array_map(
			static function ( $numero ) {
				return (int) str_replace( ',', '', $numero );
			},
			$coincidencias[0]
		);

		$fuera_de_rango = array_filter(
			$numeros,
			static function ( $km ) {
				return $km < 1 || $km > self::MAX_KM;
			}
		);

		// Solo deben quedar separadores: cualquier otro carácter ("veinte mil", "-5", "2.5") invalida el campo.
		if ( '' !== trim( $resto, " ,;\t\n\r" ) || $fuera_de_rango ) {
			add_settings_error(
				self::OPCION,
				'dlr_km_cortes_invalido',
				__( 'El filtro de kilometraje solo acepta números enteros entre 1 y 999,999, separados por comas (ejemplo: 20000, 40000, 60000). Se conservó el valor anterior.', 'dlr' )
			);
			return DLR_Catalogo_Query::km_cortes();
		}

		$numeros = array_values( array_unique( $numeros ) );
		sort( $numeros );

		if ( count( $numeros ) > self::MAX_KM_CORTES ) {
			$numeros = array_slice( $numeros, 0, self::MAX_KM_CORTES );
			add_settings_error(
				self::OPCION,
				'dlr_km_cortes_demasiados',
				/* translators: %d: máximo de cortes del filtro de kilometraje. */
				sprintf( __( 'El filtro de kilometraje admite hasta %d valores. Se guardaron los más bajos.', 'dlr' ), self::MAX_KM_CORTES ),
				'warning'
			);
		}

		return $numeros;
	}

	/**
	 * Imprime un campo de la página.
	 *
	 * @param array $args Definición del campo (ver secciones()) más clave y label_for.
	 */
	public function renderizar_campo( array $args ) {
		$clave       = $args['clave'];
		$nombre      = self::OPCION . '[' . $clave . ']';
		$valor       = dlr_ajuste( $clave );
		$valor       = is_array( $valor ) ? implode( ', ', $valor ) : (string) $valor; // km_cortes se guarda como lista.
		$ayuda       = 'dlr-ajuste-' . $clave . '-ayuda';
		$tiene_ayuda = ! empty( $args['descripcion'] );

		if ( 'textarea' === $args['tipo'] ) {
			printf(
				'<textarea id="%1$s" name="%2$s" rows="3" class="large-text" maxlength="%3$d"%4$s>%5$s</textarea>',
				esc_attr( $args['label_for'] ),
				esc_attr( $nombre ),
				(int) $args['max'],
				$tiene_ayuda ? ' aria-describedby="' . esc_attr( $ayuda ) . '"' : '',
				esc_textarea( $valor )
			);
		} else {
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text"%5$s%6$s>',
				esc_attr( $args['tipo'] ),
				esc_attr( $args['label_for'] ),
				esc_attr( $nombre ),
				esc_attr( $valor ),
				isset( $args['max'] ) ? ' maxlength="' . (int) $args['max'] . '"' : '',
				$tiene_ayuda ? ' aria-describedby="' . esc_attr( $ayuda ) . '"' : ''
			);
		}

		if ( $tiene_ayuda ) {
			printf( '<p class="description" id="%1$s">%2$s</p>', esc_attr( $ayuda ), esc_html( $args['descripcion'] ) );
		}
	}

	/**
	 * Imprime la página. Los mensajes de error y de "Ajustes guardados" los muestra
	 * WordPress automáticamente en las páginas del menú Ajustes.
	 */
	public function renderizar_pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::OPCION );
				do_settings_sections( self::PAGINA );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
