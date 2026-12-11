<?php
/**
 * Desinstalación del plugin.
 *
 * Elimina el rol gestor_inventario (task-004) y la opción dlr_ajustes (task-009).
 * NUNCA elimina los vehículos: el inventario se conserva aunque se borre el plugin.
 *
 * @package DLR_Inventario
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// WordPress no carga dlr-inventario.php al desinstalar: se incluye la clase aquí.
require_once __DIR__ . '/includes/class-rol-gestor.php';

DLR_Rol_Gestor::desinstalar();
delete_option( 'dlr_ajustes' );
