<?php
/**
 * WooCommerce: one zoom on product images, ours.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce support.
 */
class Rwpiz_Woocommerce {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_single_product_zoom_enabled', array( __CLASS__, 'core_zoom' ) );
	}

	/**
	 * Whether WooCommerce is running.
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Turn WooCommerce's own product image zoom off while ours zooms product images, so only one runs.
	 *
	 * @param bool $enabled WooCommerce's setting.
	 * @return bool
	 */
	public static function core_zoom( $enabled ) {
		return Rwpiz_Settings::get( 'woocommerce' ) ? false : $enabled;
	}
}
