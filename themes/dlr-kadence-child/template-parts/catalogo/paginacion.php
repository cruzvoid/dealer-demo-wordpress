<?php
/**
 * Paginación numerada del catálogo (Tech Spec 6.1): "‹ Anterior 1 2 3 … 8 Siguiente ›".
 *
 * Enlaces reales (funciona sin JavaScript) que conservan los filtros. La página 1 apunta
 * a "/" sin ?pagina=1, y todos terminan en #inventario para abrir en la cuadrícula y no
 * en la presentación.
 *
 * @package DLR_Kadence_Child
 *
 * @var array $args {
 *     @type array $filtros Resultado de DLR_Catalogo_Query::sanear_filtros().
 *     @type int   $paginas Total de páginas (max_num_pages de la query).
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_filtros = $args['filtros'];
$dlr_paginas = (int) $args['paginas'];

if ( $dlr_paginas < 2 ) {
	return;
}

$dlr_enlaces = paginate_links(
	array(
		'base'         => home_url( '/' ) . '%_%',
		'format'       => '?pagina=%#%',
		'current'      => min( $dlr_filtros['pagina'], $dlr_paginas ),
		'total'        => $dlr_paginas,
		'add_args'     => array_filter(
			array(
				'marca' => $dlr_filtros['marca'],
				'anio'  => $dlr_filtros['anio'],
				'km'    => $dlr_filtros['km'],
			)
		),
		'add_fragment' => '#inventario',
		'mid_size'     => 1,
		'end_size'     => 1,
		'prev_text'    => '<span aria-hidden="true">‹</span> ' . esc_html__( 'Anterior', 'dlr' ),
		'next_text'    => esc_html__( 'Siguiente', 'dlr' ) . ' <span aria-hidden="true">›</span>',
		'type'         => 'array',
	)
);

if ( ! $dlr_enlaces ) {
	return;
}
?>
<nav class="dlr-paginacion" aria-label="<?php esc_attr_e( 'Paginación del inventario', 'dlr' ); ?>">
	<ul class="dlr-paginacion__lista">
		<?php
		foreach ( $dlr_enlaces as $dlr_enlace ) :
			// Marcado de paginate_links(): clases .page-numbers, .current, .prev, .next y .dots;
			// aria-current en la actual. .scroll-ignore: Kadence (navigation.js) intercepta los
			// enlaces con "#" cuya ruta coincide con la actual sin mirar la consulta, y en lugar
			// de ir a ?pagina=n solo desplazaría hasta #inventario (DEVNOTES, task-021).
			$dlr_enlace = str_replace( '<a class="', '<a class="scroll-ignore ', $dlr_enlace );
			?>
			<li class="dlr-paginacion__elemento"><?php echo wp_kses_post( $dlr_enlace ); ?></li>
		<?php endforeach; ?>
	</ul>
</nav>
