<?php
/**
 * Settings: defaults, sanitizing and storage.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All settings live in one option array, rwpiz_settings.
 */
class Rwpiz_Settings {

	/**
	 * Smallest and largest zoom level.
	 */
	const LEVEL_MIN = 1.5;
	const LEVEL_MAX = 4.0;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'images'      => true,
			'galleries'   => true,
			'woocommerce' => true,
			'which'       => 'all',
			'style'       => 'inside',
			'level'       => 2.5,
			'touch'       => true,
		);
	}

	/**
	 * Allowed values for choice settings.
	 *
	 * @return array<string,string[]>
	 */
	public static function choices() {
		return array(
			'which' => array( 'all', 'marked' ),
			'style' => array( 'inside', 'lens' ),
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( RWPIZ_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), array_intersect_key( $stored, self::defaults() ) );
	}

	/**
	 * One setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * Unticked checkboxes are missing from the form, so every boolean is read as "present = on".
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$choices  = self::choices();
		$clean    = array();

		foreach ( $defaults as $key => $default ) {
			if ( isset( $choices[ $key ] ) ) {
				$value         = isset( $input[ $key ] ) ? sanitize_key( $input[ $key ] ) : $default;
				$clean[ $key ] = in_array( $value, $choices[ $key ], true ) ? $value : $default;
			} elseif ( is_bool( $default ) ) {
				$clean[ $key ] = ! empty( $input[ $key ] );
			} else {
				$clean[ $key ] = self::level( isset( $input[ $key ] ) ? $input[ $key ] : $default );
			}
		}
		return $clean;
	}

	/**
	 * A zoom level between LEVEL_MIN and LEVEL_MAX, in steps of 0.5.
	 *
	 * @param mixed $value Raw value.
	 * @return float
	 */
	public static function level( $value ) {
		$value = is_numeric( $value ) ? (float) $value : 2.5;
		$value = round( $value * 2 ) / 2;
		return (float) max( self::LEVEL_MIN, min( self::LEVEL_MAX, $value ) );
	}
}
