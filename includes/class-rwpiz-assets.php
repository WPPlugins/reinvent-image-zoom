<?php
/**
 * Front-end script and styles.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the zoom on the public site (and on the settings page, for the preview).
 */
class Rwpiz_Assets {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Register and enqueue the zoom script and its styles.
	 *
	 * @param bool $preview On the settings page: zoom the preview images whatever "where" says.
	 * @return void
	 */
	public static function enqueue( $preview = false ) {
		$config = self::config();
		if ( true === $preview ) {
			$config['images'] = true;
			$config['which']  = 'all';
		}
		if ( ! $config['images'] && ! $config['galleries'] && ! $config['woocommerce'] ) {
			return;
		}
		wp_enqueue_style( 'rwpiz-zoom', RWPIZ_URL . 'public/rwpiz-zoom.css', array(), RWPIZ_VERSION );
		wp_enqueue_script(
			'rwpiz-zoom',
			RWPIZ_URL . 'public/rwpiz-zoom.js',
			array(),
			RWPIZ_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'rwpiz-zoom', 'window.rwpizConfig = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * What the script needs.
	 *
	 * @return array
	 */
	public static function config() {
		$s = Rwpiz_Settings::all();
		return array(
			'images'      => (bool) $s['images'],
			'galleries'   => (bool) $s['galleries'],
			'woocommerce' => Rwpiz_Woocommerce::active() && (bool) $s['woocommerce'],
			'which'       => $s['which'],
			'style'       => $s['style'],
			'level'       => (float) $s['level'],
			'touch'       => (bool) $s['touch'],
		);
	}
}
