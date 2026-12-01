<?php
/**
 * Plugin Name:       Abency Connector
 * Description:       Connects this site to Abency so AI-proposed edits to already-published content wait for human approval here, inside WordPress, before going live.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Abency
 * Author URI:        https://abency.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       abency-connector
 *
 * @package Abency\Connector
 */

if (! defined('ABSPATH')) {
    exit; // No accés directe.
}

define('ABENCY_CONNECTOR_VERSION', '1.0.0');
define('ABENCY_CONNECTOR_FILE', __FILE__);
define('ABENCY_CONNECTOR_DIR', plugin_dir_path(__FILE__));
define('ABENCY_CONNECTOR_REST_NS', 'abency/v1');

require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-settings.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-proposals.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-pairing.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-seo.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-content.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-rest.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-preview.php';
require_once ABENCY_CONNECTOR_DIR . 'includes/class-abency-admin.php';

/**
 * Crea la taula de propostes pendents en activar el plugin.
 */
function abency_connector_activate() {
    Abency_Proposals::install_table();
    add_option('abency_connector_version', ABENCY_CONNECTOR_VERSION);
}
register_activation_hook(__FILE__, 'abency_connector_activate');

/**
 * Arrenca el plugin.
 */
function abency_connector_boot() {
    (new Abency_Rest())->register();
    (new Abency_Preview())->register();

    if (is_admin()) {
        (new Abency_Admin())->register();
    }
}
add_action('plugins_loaded', 'abency_connector_boot');
