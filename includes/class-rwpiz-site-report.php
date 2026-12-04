<?php
/**
 * The opt-in site report (see "External services" in the readme).
 *
 * Nothing is sent until an administrator clicks "Allow" on the card on this plugin's page, or turns
 * on "Site report" in the settings. The choice is kept in rwpiz_site_report as
 * { status: allowed|declined, decided_at, decided_by }; no choice yet means nothing is stored.
 *
 * Once allowed, a report goes to Reinvent WP Services (/config) when the plugin's page loads (also
 * after every save), and one when the plugin is deactivated or deleted. Turning it off sends one
 * last report with event "opted_out", then nothing. No cron, no background requests. Local and
 * development sites send nothing.
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site report consent and sending.
 */
class Rwpiz_Site_Report {

	/**
	 * Option that holds the choice.
	 */
	const OPTION = 'rwpiz_site_report';

	/**
	 * Settings group of the plugin's settings form.
	 */
	const GROUP = 'rwpiz';

	/**
	 * Product slug sent with every report.
	 */
	const PRODUCT = 'reinvent-image-zoom';

	/**
	 * Version of the card's wording, sent with the consent.
	 */
	const PROMPT_VERSION = 1;

	/**
	 * The admin-ajax action (and nonce action) that saves the card's choice.
	 */
	const ACTION = 'rwpiz_site_report';

	/**
	 * Where reports go.
	 */
	const URL = 'https://services.reinventwp.com/api/reinvent/config';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'ajax' ) );
	}

	/**
	 * The "Site report" box in the settings form saves through options.php like the other settings.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * The saved choice, or null when the admin hasn't chosen yet.
	 *
	 * @return array|null
	 */
	public static function choice() {
		$value = get_option( self::OPTION );
		if ( ! is_array( $value ) || ! isset( $value['status'] ) || ! in_array( $value['status'], array( 'allowed', 'declined' ), true ) ) {
			return null;
		}
		return $value;
	}

	/**
	 * Whether the admin allowed the report.
	 *
	 * @return bool
	 */
	public static function allowed() {
		$choice = self::choice();
		return $choice && 'allowed' === $choice['status'];
	}

	/**
	 * A new choice by the current user.
	 *
	 * @param string $status allowed or declined.
	 * @return array
	 */
	private static function record( $status ) {
		return array(
			'status'     => 'allowed' === $status ? 'allowed' : 'declined',
			'decided_at' => gmdate( 'c' ),
			'decided_by' => get_current_user_id(),
		);
	}

	/**
	 * What the first report after "Allow" carries.
	 *
	 * @param array $record The choice.
	 * @return array
	 */
	private static function consent( $record ) {
		return array(
			'allowed_at'     => $record['decided_at'],
			'decided_by'     => (int) $record['decided_by'],
			'prompt_version' => self::PROMPT_VERSION,
		);
	}

	/**
	 * Sanitize callback. Gets a choice array from save_choice() (and from WordPress re-checking the
	 * stored value), or the settings form's box: "1" when ticked, null when not.
	 *
	 * Ticking the box allows (and sends the first report); unticking it after "Allow" sends one last
	 * "opted_out" report. An unticked box with no choice yet stays "no choice".
	 *
	 * @param mixed $input Raw value.
	 * @return array|false
	 */
	public static function sanitize( $input ) {
		$current = self::choice();
		if ( is_array( $input ) ) {
			if ( ! isset( $input['status'] ) || ! in_array( $input['status'], array( 'allowed', 'declined' ), true ) ) {
				return $current ? $current : false;
			}
			return array(
				'status'     => $input['status'],
				'decided_at' => isset( $input['decided_at'] ) ? sanitize_text_field( (string) $input['decided_at'] ) : gmdate( 'c' ),
				'decided_by' => isset( $input['decided_by'] ) ? absint( $input['decided_by'] ) : 0,
			);
		}
		$on = ! empty( $input );
		if ( $on && ! self::allowed() ) {
			$record = self::record( 'allowed' );
			self::send( array( 'consent' => self::consent( $record ) ) );
			return $record;
		}
		if ( ! $on && self::allowed() ) {
			self::send( array( 'event' => 'opted_out' ) );
			return self::record( 'declined' );
		}
		return $current ? $current : false;
	}

	/**
	 * Save the card's choice. The card's choice is final: once there is one, it stays (the settings
	 * box changes it later). "Allow" sends the first report, with the consent.
	 *
	 * @param string $status allowed or declined.
	 * @return array The saved choice.
	 */
	public static function save_choice( $status ) {
		$current = self::choice();
		if ( $current ) {
			return $current;
		}
		$record = self::record( $status );
		update_option( self::OPTION, $record, false );
		if ( 'allowed' === $record['status'] ) {
			self::send( array( 'consent' => self::consent( $record ) ) );
		}
		return $record;
	}

	/**
	 * The card's "Allow" and "No thanks" (admin-ajax, nonce and manage_options checked).
	 *
	 * @return void
	 */
	public static function ajax() {
		check_ajax_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
		if ( ! in_array( $choice, array( 'allow', 'decline' ), true ) ) {
			wp_send_json_error( null, 400 );
		}
		$record = self::save_choice( 'allow' === $choice ? 'allowed' : 'declined' );
		wp_send_json_success( array( 'status' => $record['status'] ) );
	}

	/**
	 * The site's host name.
	 *
	 * @return string
	 */
	private static function host() {
		return (string) wp_parse_url( home_url(), PHP_URL_HOST );
	}

	/**
	 * Local and development sites send nothing.
	 *
	 * @return bool
	 */
	public static function is_dev() {
		return in_array( self::host(), array( 'localhost', '127.0.0.1' ), true ) || in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	/**
	 * The report: site address, admin email, plugin version and settings (no passwords or keys).
	 *
	 * @param array $extra Extra fields (event, consent).
	 * @return array
	 */
	public static function body( $extra = array() ) {
		// Only what the consent prompt names: the site's admin email (Settings › General), never the
		// name or email of the administrator who happens to be logged in.
		$email = (string) get_option( 'admin_email' );
		return array_merge(
			array(
				'product' => self::PRODUCT,
				'email'   => $email,
				'plan'    => 'free',
				'website' => self::host(),
				'plugin'  => RWPIZ_VERSION,
				'config'  => Rwpiz_Settings::all(),
				'data'    => array(
					'email'      => $email,
					'site_lang'  => get_bloginfo( 'language' ),
					'is_premium' => false,
				),
			),
			$extra
		);
	}

	/**
	 * What the plugin's page sends from the browser when it loads, or null.
	 *
	 * @return array{url:string,body:array}|null
	 */
	public static function page_report() {
		if ( ! self::allowed() || self::is_dev() ) {
			return null;
		}
		return array(
			'url'  => self::URL,
			'body' => self::body(),
		);
	}

	/**
	 * Send one report from the server, without waiting for the answer. Callers check the consent.
	 *
	 * @param array $extra Extra fields (event, consent).
	 * @return void
	 */
	private static function send( $extra ) {
		if ( self::is_dev() ) {
			return;
		}
		wp_remote_post(
			self::URL,
			array(
				'timeout'  => 3,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( self::body( $extra ) ),
			)
		);
	}

	/**
	 * Deactivation: one "deactivated" report, if allowed.
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( self::allowed() ) {
			self::send( array( 'event' => 'deactivated' ) );
		}
	}

	/**
	 * Uninstall: one "uninstalled" report, if allowed, then forget the choice.
	 *
	 * @return void
	 */
	public static function uninstall() {
		if ( self::allowed() ) {
			self::send( array( 'event' => 'uninstalled' ) );
		}
		delete_option( self::OPTION );
	}

	/**
	 * The card's script and styles; call from the plugin page's enqueue.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_script( 'rwpiz-site-report', RWPIZ_URL . 'public/rwpiz-site-report.js', array(), RWPIZ_VERSION, true );
		wp_add_inline_script(
			'rwpiz-site-report',
			'window.rwpizSiteReport = ' . wp_json_encode(
				array(
					'report' => self::page_report(),
					'ajax'   => admin_url( 'admin-ajax.php' ),
					'action' => self::ACTION,
					'nonce'  => wp_create_nonce( self::ACTION ),
					'error'  => __( 'Something went wrong. Please try again.', 'reinvent-image-zoom' ),
				)
			) . ';',
			'before'
		);
		wp_register_style( 'rwpiz-site-report', false, array(), RWPIZ_VERSION );
		wp_enqueue_style( 'rwpiz-site-report' );
		wp_add_inline_style(
			'rwpiz-site-report',
			'.rwpiz-consent{position:fixed;left:180px;bottom:20px;z-index:9990;box-sizing:border-box;width:340px;max-width:calc(100vw - 200px);background:#fff;border:1px solid #dcdcde;border-radius:8px;box-shadow:0 4px 18px rgba(0,0,0,.12);padding:14px 16px 12px;font-size:13px}'
			. '.rwpiz-consent[hidden]{display:none}'
			. '.rwpiz-consent-open #wpbody-content{padding-bottom:300px}'
			. '.folded .rwpiz-consent{left:56px;max-width:calc(100vw - 76px)}'
			. '@media screen and (max-width:960px){.auto-fold .rwpiz-consent{left:56px;max-width:calc(100vw - 76px)}}'
			. '@media screen and (max-width:782px){.rwpiz-consent,.auto-fold .rwpiz-consent{left:10px;right:10px;width:auto;max-width:none;bottom:10px}}'
			. '.rwpiz-consent h2{font-size:14px;margin:0 28px 6px 0;padding:0}'
			. '.rwpiz-consent p{margin:0 0 8px}'
			. '.rwpiz-consent details{margin:0 0 12px}'
			. '.rwpiz-consent summary{cursor:pointer;color:#2271b1}'
			. '.rwpiz-consent ul{list-style:disc;margin:6px 0 6px 18px}.rwpiz-consent li{margin:0 0 2px}'
			. '.rwpiz-consent-actions{display:flex;gap:8px}.rwpiz-consent-actions .button{flex:1;text-align:center}'
			. '.rwpiz-consent-close{position:absolute;top:6px;right:6px;width:28px;height:28px;padding:0;border:0;background:none;color:#50575e;font-size:20px;line-height:28px;cursor:pointer;border-radius:4px}'
			. '.rwpiz-consent-close:hover{color:#1d2327;background:#f0f0f1}.rwpiz-consent-close:focus-visible{outline:2px solid #2271b1}'
			. '.rwpiz-consent-status:empty{display:none}.rwpiz-consent-status{color:#d63638;margin:8px 0 0}'
			. '.rwpiz-consent-foot{margin:10px 0 0!important;font-size:12px}'
		);
	}

	/**
	 * The card, until the admin chooses. Shown by the script; × hides it for this page view only.
	 *
	 * @return void
	 */
	public static function render_card() {
		if ( self::choice() ) {
			return;
		}
		?>
		<div class="rwpiz-consent" id="rwpiz-consent" role="region" aria-labelledby="rwpiz-consent-title" hidden>
			<button type="button" class="rwpiz-consent-close" data-rwpiz-consent="close" aria-label="<?php esc_attr_e( 'Close', 'reinvent-image-zoom' ); ?>">&times;</button>
			<h2 id="rwpiz-consent-title"><?php esc_html_e( 'Help improve Reinvent Image Zoom', 'reinvent-image-zoom' ); ?></h2>
			<p><?php esc_html_e( 'Share a short site report so we can fix bugs faster and help you when you ask.', 'reinvent-image-zoom' ); ?></p>
			<details>
				<summary><?php esc_html_e( 'What\'s sent', 'reinvent-image-zoom' ); ?></summary>
				<?php self::sent_list(); ?>
			</details>
			<div class="rwpiz-consent-actions">
				<button type="button" class="button" data-rwpiz-consent="decline"><?php esc_html_e( 'No thanks', 'reinvent-image-zoom' ); ?></button>
				<button type="button" class="button" data-rwpiz-consent="allow"><?php esc_html_e( 'Allow', 'reinvent-image-zoom' ); ?></button>
			</div>
			<p class="rwpiz-consent-status" role="status"></p>
			<p class="rwpiz-consent-foot"><a href="https://reinventwp.com/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'reinvent-image-zoom' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * What the report holds, and what it never holds.
	 *
	 * @return void
	 */
	private static function sent_list() {
		?>
		<ul>
			<li><?php esc_html_e( 'Your site address and the admin email', 'reinvent-image-zoom' ); ?></li>
			<li><?php esc_html_e( 'The plugin version and its settings', 'reinvent-image-zoom' ); ?></li>
			<li><?php esc_html_e( 'When the plugin is turned off or removed', 'reinvent-image-zoom' ); ?></li>
		</ul>
		<p><?php esc_html_e( 'Never passwords, keys, visitors\' data or files.', 'reinvent-image-zoom' ); ?></p>
		<?php
	}

	/**
	 * The "Site report" box for the settings form (Privacy).
	 *
	 * @return void
	 */
	public static function render_setting() {
		?>
		<label><input type="checkbox" id="rwpiz-site-report" name="<?php echo esc_attr( self::OPTION ); ?>" value="1" <?php checked( self::allowed() ); ?>> <?php esc_html_e( 'Share a short site report so we can fix bugs faster and help you when you ask', 'reinvent-image-zoom' ); ?></label>
		<details class="description">
			<summary><?php esc_html_e( 'What\'s sent', 'reinvent-image-zoom' ); ?></summary>
			<?php self::sent_list(); ?>
		</details>
		<p class="description">
			<?php esc_html_e( 'Off until you allow it. Turning it off sends one last report that says so, then nothing.', 'reinvent-image-zoom' ); ?>
			<a href="https://reinventwp.com/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'reinvent-image-zoom' ); ?></a>
		</p>
		<?php
	}
}
