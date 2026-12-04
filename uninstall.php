<?php
/**
 * Remove the plugin's settings when it is deleted. If the site report was allowed, one last
 * report says the plugin was removed first.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! class_exists( 'Rwpiz_Site_Report' ) ) {
	require_once __DIR__ . '/reinvent-image-zoom.php';
}
Rwpiz_Site_Report::uninstall();

delete_option( 'rwpiz_settings' );
