<?php
/**
 * Filtro del catálogo por marca, año y kilometraje (Tech Spec 10.8, "Filtro").
 *
 * Funciona sin JavaScript (botón "Filtrar"). Con JavaScript, catalogo.js envía el
 * formulario al cambiar un <select> y oculta el botón. No incluye "pagina": al cambiar
 * un filtro la paginación se reinicia.
 *
 * @package DLR_Kadence_Child
 *
 * @var array $args { @type array $filtros Resultado de DLR_Catalogo_Query::sanear_filtros(). }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dlr_filtros = $args['filtros'];
$dlr_activos = '' !== $dlr_filtros['marca'] || $dlr_filtros['anio'] || $dlr_filtros['km'];
$dlr_km      = DLR_Catalogo_Query::km_cortes(); // Vacío = el administrador apagó el filtro.
?>
<form class="dlr-filtro" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search" aria-label="<?php esc_attr_e( 'Filtrar vehículos', 'dlr' ); ?>">
	<div class="dlr-filtro__campo">
		<label class="dlr-solo-lectores" for="dlr-filtro-marca"><?php esc_html_e( 'Marca', 'dlr' ); ?></label>
		<?php echo dlr_icono_svg( 'auto' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
		<select class="dlr-filtro__select" id="dlr-filtro-marca" name="marca">
			<option value=""><?php esc_html_e( 'Todas las marcas', 'dlr' ); ?></option>
			<?php foreach ( DLR_Catalogo_Query::marcas_disponibles() as $dlr_marca ) : ?>
				<option value="<?php echo esc_attr( $dlr_marca->slug ); ?>" <?php selected( $dlr_filtros['marca'], $dlr_marca->slug ); ?>><?php echo esc_html( $dlr_marca->name ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php echo dlr_icono_svg( 'chevron-abajo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
	</div>

	<div class="dlr-filtro__campo">
		<label class="dlr-solo-lectores" for="dlr-filtro-anio"><?php esc_html_e( 'Año', 'dlr' ); ?></label>
		<?php echo dlr_icono_svg( 'calendario' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
		<select class="dlr-filtro__select" id="dlr-filtro-anio" name="anio">
			<option value=""><?php esc_html_e( 'Todos los años', 'dlr' ); ?></option>
			<?php foreach ( DLR_Catalogo_Query::anios_disponibles() as $dlr_anio ) : ?>
				<option value="<?php echo esc_attr( $dlr_anio ); ?>" <?php selected( $dlr_filtros['anio'], $dlr_anio ); ?>><?php echo esc_html( $dlr_anio ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php echo dlr_icono_svg( 'chevron-abajo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
	</div>

	<?php if ( $dlr_km ) : ?>
		<div class="dlr-filtro__campo">
			<label class="dlr-solo-lectores" for="dlr-filtro-km"><?php esc_html_e( 'Kilometraje máximo', 'dlr' ); ?></label>
			<?php echo dlr_icono_svg( 'velocimetro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
			<select class="dlr-filtro__select" id="dlr-filtro-km" name="km">
				<option value=""><?php esc_html_e( 'Cualquier kilometraje', 'dlr' ); ?></option>
				<?php
				foreach ( $dlr_km as $dlr_corte ) :
					/* translators: %s: kilometraje formateado, por ejemplo "40,000 km". */
					$dlr_texto = sprintf( __( 'Hasta %s', 'dlr' ), dlr_formato_km( $dlr_corte ) );
					?>
					<option value="<?php echo esc_attr( $dlr_corte ); ?>" <?php selected( $dlr_filtros['km'], $dlr_corte ); ?>><?php echo esc_html( $dlr_texto ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php echo dlr_icono_svg( 'chevron-abajo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constante. ?>
		</div>
	<?php endif; ?>

	<button type="submit" class="dlr-filtro__enviar dlr-boton"><?php esc_html_e( 'Filtrar', 'dlr' ); ?></button>

	<?php if ( $dlr_activos ) : ?>
		<a class="dlr-filtro__limpiar" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Limpiar filtros', 'dlr' ); ?></a>
	<?php endif; ?>
</form>
