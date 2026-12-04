<?php
/**
 * Plugin Name:       Reinvent Image Zoom
 * Plugin URI:        https://wordpress.org/plugins/reinvent-image-zoom
 * Description:       Hover zoom for every image, gallery and WooCommerce product photo, with a lens style and touch zoom on phones. Uses the full-size file for sharp detail. Everything is free.
 * Version:           1.0.5
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Reinvent WP
 * Author URI:        https://reinventwp.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reinvent-image-zoom
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RWPIZ_VERSION', '1.0.5' );
define( 'RWPIZ_FILE', __FILE__ );
define( 'RWPIZ_DIR', plugin_dir_path( __FILE__ ) );
define( 'RWPIZ_URL', plugin_dir_url( __FILE__ ) );
define( 'RWPIZ_OPTION', 'rwpiz_settings' );
define( 'RWPIZ_MENU_SLUG', 'rwpiz-settings' );

require_once RWPIZ_DIR . 'includes/class-rwpiz-settings.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-markup.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-assets.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-woocommerce.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-hub.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-admin.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-site-report.php';
require_once RWPIZ_DIR . 'includes/class-rwpiz-abilities.php';

register_deactivation_hook( __FILE__, array( 'Rwpiz_Site_Report', 'deactivate' ) );

add_action( 'plugins_loaded', 'rwpiz_boot' );

/**
 * Wire up every component.
 *
 * @return void
 */
function rwpiz_boot() {
	Rwpiz_Markup::init();
	Rwpiz_Assets::init();
	Rwpiz_Woocommerce::init();
	Rwpiz_Hub::init();
	Rwpiz_Admin::init();
	Rwpiz_Site_Report::init();
	Rwpiz_Abilities::init();
}
