<?php
/**
 * Plugin Name:       DLR Inventario
 * Description:       Inventario de vehículos de la agencia: CPT, taxonomía, campos, rol, ajustes, shortcodes, SEO y seguridad.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            cruzvoid
 * Author URI:        https://github.com/cruzvoid
 * Text Domain:       dlr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DLR_VERSION', '0.1.0' );
define( 'DLR_PATH', plugin_dir_path( __FILE__ ) );
define( 'DLR_URL', plugin_dir_url( __FILE__ ) );

// Archivos de includes/. helpers.php va primero: las clases lo consumen.
require_once DLR_PATH . 'includes/helpers.php';
require_once DLR_PATH . 'includes/class-taxonomia-marca.php';
require_once DLR_PATH . 'includes/class-cpt-vehiculo.php';
require_once DLR_PATH . 'includes/class-rol-gestor.php';
require_once DLR_PATH . 'includes/class-campos-vehiculo.php';
require_once DLR_PATH . 'includes/class-titulo-slug.php';
require_once DLR_PATH . 'includes/class-validacion.php';
require_once DLR_PATH . 'includes/class-catalogo-query.php';
require_once DLR_PATH . 'includes/class-ajustes.php';
require_once DLR_PATH . 'includes/class-shortcodes.php';
require_once DLR_PATH . 'includes/class-seo.php';
require_once DLR_PATH . 'includes/class-seguridad.php';

new DLR_Taxonomia_Marca();
new DLR_CPT_Vehiculo();
new DLR_Rol_Gestor();
new DLR_Campos_Vehiculo();
new DLR_Titulo_Slug();
new DLR_Validacion();
new DLR_Ajustes();
new DLR_Shortcodes();
new DLR_SEO();
new DLR_Seguridad();

/**
 * Activación del plugin.
 *
 * Único lugar donde se llama flush_rewrite_rules() (Tech Spec 5.1). Al activar,
 * init ya se ejecutó sin este plugin, así que se registran aquí antes del flush.
 */
function dlr_activar() {
	DLR_Taxonomia_Marca::registrar();
	DLR_CPT_Vehiculo::registrar();
	DLR_Rol_Gestor::instalar();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'dlr_activar' );

/**
 * Desactivación del plugin.
 */
function dlr_desactivar() {
}
register_deactivation_hook( __FILE__, 'dlr_desactivar' );
