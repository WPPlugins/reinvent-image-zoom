<?php
/**
 * WordPress Abilities API: lets AI agents (the Reinvent WP Assistant through AI Agent, or MCP clients) read and
 * change the Image Zoom settings from any wp-admin page.
 *
 * The same two tools also exist as page tools on the Image Zoom page (public/rwpiz-admin.js), for sites without
 * AI Agent; on that page the assistant uses those, because they show the change on the page. Both read the same
 * allowlist (includes/assistant-settings.json, passed to the page by page_data()): nothing outside it (the site
 * report choice) is ever changed by the assistant.
 *
 * Left out: analytics and an error log (the plugin keeps neither).
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abilities under the "reinvent-image-zoom" category.
 */
class Rwpiz_Abilities {

	/**
	 * Ability category slug (also the ability namespace).
	 */
	const CATEGORY = 'reinvent-image-zoom';

	/**
	 * Hooks. Does nothing on WordPress versions without the Abilities API (before 6.9).
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The allowlist: settings the assistant may read and change, with what they mean and the allowed values.
	 *
	 * @return array[]
	 */
	public static function settings() {
		static $settings = null;
		if ( null === $settings ) {
			$file     = __DIR__ . '/assistant-settings.json';
			$data     = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file inside the plugin.
			$settings = is_array( $data ) && isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		}
		return $settings;
	}

	/**
	 * The allowlisted settings' saved values.
	 *
	 * @param array $settings Rwpiz_Settings::all().
	 * @return array
	 */
	public static function values( $settings ) {
		$out = array();
		foreach ( self::settings() as $setting ) {
			$out[ $setting['key'] ] = $settings[ $setting['key'] ];
		}
		return $out;
	}

	/**
	 * What the Image Zoom page's script needs for its page tools: the allowlist, the values, the saved settings, and
	 * whether the site report is allowed (it shares the page's form, so a save must send it as it is).
	 *
	 * @return array
	 */
	public static function page_data() {
		$saved = Rwpiz_Settings::all();
		return array(
			'settings' => self::settings(),
			'values'   => self::values( $saved ),
			'saved'    => $saved,
			'report'   => Rwpiz_Site_Report::allowed(),
		);
	}

	/**
	 * Checks one requested change against the allowlist.
	 *
	 * @param mixed $key   Setting key.
	 * @param mixed $value New value.
	 * @return array|WP_Error { setting, value } or the reason it was refused.
	 */
	public static function check_change( $key, $value ) {
		$setting = null;
		foreach ( self::settings() as $item ) {
			if ( $item['key'] === $key ) {
				$setting = $item;
				break;
			}
		}
		if ( ! $setting ) {
			return new WP_Error( 'rwpiz_not_allowed', sprintf( '"%s" isn\'t a setting the assistant can change.', is_scalar( $key ) ? (string) $key : 'that' ) );
		}
		switch ( $setting['type'] ) {
			case 'boolean':
				if ( ! is_bool( $value ) ) {
					return new WP_Error( 'rwpiz_invalid', $setting['key'] . ' needs true or false.' );
				}
				break;
			case 'number':
				$step  = isset( $setting['step'] ) ? (float) $setting['step'] : 1.0;
				$steps = is_int( $value ) || is_float( $value ) ? ( $value - $setting['min'] ) / $step : -1;
				if ( $steps < 0 || $value > $setting['max'] || abs( $steps - round( $steps ) ) > 1e-9 ) {
					return new WP_Error( 'rwpiz_invalid', sprintf( '%s needs a number from %s to %s in steps of %s.', $setting['key'], $setting['min'], $setting['max'], $step ) );
				}
				// Whole-number settings stay integers; settings in half steps (the zoom level) are floats.
				$whole = floor( $step ) === $step && floor( (float) $setting['min'] ) === (float) $setting['min'];
				$value = $whole ? (int) round( $value ) : (float) $value;
				break;
			case 'choice':
				if ( ! is_string( $value ) || ! in_array( $value, $setting['options'], true ) ) {
					return new WP_Error( 'rwpiz_invalid', $setting['key'] . ' must be one of: ' . implode( ', ', $setting['options'] ) . '.' );
				}
				break;
			default:
				return new WP_Error( 'rwpiz_not_allowed', 'Unknown setting type.' );
		}
		return array(
			'setting' => $setting,
			'value'   => $value,
		);
	}

	/**
	 * Only administrators, like the plugin's own page.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Register the category.
	 *
	 * @return void
	 */
	public static function register_category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Image Zoom', 'reinvent-image-zoom' ),
				'description' => __( 'Read and change the Image Zoom settings.', 'reinvent-image-zoom' ),
			)
		);
	}

	/**
	 * Register the abilities.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_ability(
			self::CATEGORY . '/get-settings',
			array(
				'label'               => __( 'Get Image Zoom settings', 'reinvent-image-zoom' ),
				'description'         => 'Image Zoom settings on this site that you can change: each with its key, label, what it does (about), where it is on the Image Zoom page (Reinvent WP › Image Zoom), current value and allowed values. Call this before set-settings; once you know the keys, pass `keys` to get only those (smaller). Read-only.',
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'keys' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => 'Only these settings (keys from an earlier get-settings). Leave out for all.',
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'execute_callback'    => array( __CLASS__, 'get_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);

		wp_register_ability(
			self::CATEGORY . '/set-settings',
			array(
				'label'               => __( 'Set Image Zoom settings', 'reinvent-image-zoom' ),
				'description'         => 'Change Image Zoom settings and save them. Send every change in `changes`: a key from get-settings and its new value (true/false, a number in range and step, or one of the options). Changes apply to the whole site at once. The admin approves first.',
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'changes' => array(
							'type'     => 'array',
							'minItems' => 1,
							'maxItems' => 20,
							'items'    => array(
								'type'       => 'object',
								'properties' => array(
									'key'   => array(
										'type'        => 'string',
										'description' => 'A key from get-settings.',
									),
									'value' => array(
										'type'        => array( 'boolean', 'number', 'string' ),
										'description' => 'The new value.',
									),
								),
								'required'   => array( 'key', 'value' ),
							),
						),
					),
					'required'             => array( 'changes' ),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'set_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);
	}

	/**
	 * Ability: the allowlisted settings with their values, meaning and allowed values; only `keys` when given.
	 *
	 * @param array $input { keys?: string[] }.
	 * @return array
	 */
	public static function get_settings( $input = array() ) {
		$values = self::values( Rwpiz_Settings::all() );
		$keys   = is_array( $input ) && isset( $input['keys'] ) && is_array( $input['keys'] ) ? array_filter( $input['keys'], 'is_string' ) : array();
		$out    = array();
		foreach ( self::settings() as $setting ) {
			if ( $keys && ! in_array( $setting['key'], $keys, true ) ) {
				continue;
			}
			$item = array(
				'key'   => $setting['key'],
				'label' => $setting['label'],
				'about' => $setting['about'],
			);
			if ( ! empty( $setting['where'] ) ) {
				$item['where'] = $setting['where'];
			}
			$item['type']  = $setting['type'];
			$item['value'] = $values[ $setting['key'] ];
			foreach ( array( 'options', 'option_info', 'min', 'max', 'step' ) as $field ) {
				if ( isset( $setting[ $field ] ) ) {
					$item[ $field ] = $setting[ $field ];
				}
			}
			$out[] = $item;
		}
		return array( 'settings' => $out );
	}

	/**
	 * Ability: checks and saves the given settings (only those keys), through the plugin's own sanitizing.
	 *
	 * @param array $input { changes: [{ key, value }] }.
	 * @return array|WP_Error
	 */
	public static function set_settings( $input ) {
		$changes = is_array( $input ) && isset( $input['changes'] ) && is_array( $input['changes'] ) ? $input['changes'] : array();
		if ( empty( $changes ) ) {
			return new WP_Error( 'rwpiz_invalid', 'No changes were given.' );
		}
		$checked = array();
		foreach ( $changes as $change ) {
			$change = is_array( $change ) ? $change : array();
			$result = self::check_change( isset( $change['key'] ) ? $change['key'] : null, isset( $change['value'] ) ? $change['value'] : null );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$checked[ $result['setting']['key'] ] = $result['value'];
		}

		$before = Rwpiz_Settings::all();
		update_option( RWPIZ_OPTION, Rwpiz_Settings::sanitize( array_merge( $before, $checked ) ) );

		$from    = self::values( $before );
		$to      = self::values( Rwpiz_Settings::all() );
		$changed = array();
		foreach ( array_keys( $checked ) as $key ) {
			$changed[] = array(
				'key'  => $key,
				'from' => $from[ $key ],
				'to'   => $to[ $key ],
			);
		}
		return array(
			'saved'   => true,
			'changed' => $changed,
		);
	}
}
