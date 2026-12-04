<?php
/**
 * Settings page under the Reinvent WP menu (WordPress Settings API).
 *
 * @package ReinventImageZoom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen.
 */
class Rwpiz_Admin {

	/**
	 * Page hook.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RWPIZ_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . RWPIZ_MENU_SLUG );
	}

	/**
	 * Register the option.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'rwpiz',
			RWPIZ_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Rwpiz_Settings', 'sanitize' ),
				'default'           => Rwpiz_Settings::defaults(),
			)
		);
	}

	/**
	 * Reinvent WP > Image Zoom.
	 *
	 * @return void
	 */
	public static function menu() {
		self::$hook = (string) add_submenu_page(
			Rwpiz_Hub::SLUG,
			__( 'Reinvent Image Zoom', 'reinvent-image-zoom' ),
			__( 'Image Zoom', 'reinvent-image-zoom' ),
			'manage_options',
			RWPIZ_MENU_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Styles for the page, and the zoom itself for the preview.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		Rwpiz_Assets::enqueue( true );
		Rwpiz_Site_Report::enqueue();
		// The Reinvent WP Assistant's page tools (read and change the settings in includes/assistant-settings.json).
		wp_enqueue_script( 'rwpiz-admin', RWPIZ_URL . 'public/rwpiz-admin.js', array(), RWPIZ_VERSION, true );
		wp_add_inline_script(
			'rwpiz-admin',
			'window.rwpizAdmin = ' . wp_json_encode(
				array(
					'option'       => RWPIZ_OPTION,
					'reportOption' => Rwpiz_Site_Report::OPTION,
					'assistant'    => Rwpiz_Abilities::page_data(),
				)
			) . ';',
			'before'
		);
		wp_add_inline_script(
			'rwpiz-zoom',
			'document.addEventListener("input",function(e){if("rwpiz-level"===e.target.id){e.target.nextElementSibling.value=e.target.value+"\u00d7";}});'
		);
		wp_register_style( 'rwpiz-admin', false, array(), RWPIZ_VERSION );
		wp_enqueue_style( 'rwpiz-admin' );
		wp_add_inline_style(
			'rwpiz-admin',
			'.rwpiz-admin-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:24px;align-items:start}'
			. '.rwpiz-admin-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:4px 20px 12px;margin-bottom:16px}'
			. '.rwpiz-admin-card h2{font-size:15px;margin:16px 0 4px}'
			. '.rwpiz-admin-card .form-table th{width:150px}'
			. '.rwpiz-preview{display:grid;gap:12px;margin:12px 0 8px}'
			. '.rwpiz-preview img{display:block;width:100%;height:auto;border-radius:6px;background:#f0f0f1}'
			. '.rwpiz-level output{display:inline-block;min-width:3em;margin-left:8px;font-weight:600}'
			. '@media(max-width:1180px){.rwpiz-admin-grid{grid-template-columns:1fr}.rwpiz-preview{grid-template-columns:repeat(2,minmax(0,320px))}}'
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'reinvent-image-zoom' ) . '</a>' );
		return $links;
	}

	/**
	 * Recent library images for the preview, the larger the better.
	 *
	 * @return int[]
	 */
	private static function preview_ids() {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' ),
				'post_status'    => 'inherit',
				'posts_per_page' => 12,
				'fields'         => 'ids',
			)
		);
		$big = array();
		foreach ( $ids as $id ) {
			$full = Rwpiz_Markup::full( (int) $id );
			if ( $full && $full['width'] >= 800 ) {
				$big[] = (int) $id;
			}
			if ( count( $big ) >= 2 ) {
				break;
			}
		}
		return $big ? $big : array_slice( array_map( 'intval', $ids ), 0, 2 );
	}

	/**
	 * The settings page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = Rwpiz_Settings::all();
		$name = RWPIZ_OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Reinvent Image Zoom', 'reinvent-image-zoom' ); ?></h1>
			<?php settings_errors(); ?>
			<p><?php esc_html_e( 'Visitors move the mouse over an image to see its details up close. On phones and tablets they touch and hold, then drag. Changes apply to your whole site.', 'reinvent-image-zoom' ); ?></p>
			<div class="rwpiz-admin-grid">
				<form method="post" action="options.php">
					<?php settings_fields( 'rwpiz' ); ?>

					<div class="rwpiz-admin-card">
						<h2><?php esc_html_e( 'Where to zoom', 'reinvent-image-zoom' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Zoom on', 'reinvent-image-zoom' ); ?></th>
								<td>
									<fieldset>
										<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[images]" value="1" <?php checked( $s['images'] ); ?>> <?php esc_html_e( 'Images in posts and pages', 'reinvent-image-zoom' ); ?></label><br>
										<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[galleries]" value="1" <?php checked( $s['galleries'] ); ?>> <?php esc_html_e( 'Gallery images', 'reinvent-image-zoom' ); ?></label>
										<?php if ( Rwpiz_Woocommerce::active() ) : ?>
											<br><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[woocommerce]" value="1" <?php checked( $s['woocommerce'] ); ?>> <?php esc_html_e( 'WooCommerce product images (replaces WooCommerce\'s own zoom)', 'reinvent-image-zoom' ); ?></label>
										<?php else : ?>
											<input type="hidden" name="<?php echo esc_attr( $name ); ?>[woocommerce]" value="<?php echo $s['woocommerce'] ? '1' : ''; ?>">
										<?php endif; ?>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Which images', 'reinvent-image-zoom' ); ?></th>
								<td>
									<fieldset>
										<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[which]" value="all" <?php checked( $s['which'], 'all' ); ?>> <?php esc_html_e( 'Every image (recommended)', 'reinvent-image-zoom' ); ?></label><br>
										<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[which]" value="marked" <?php checked( $s['which'], 'marked' ); ?>> <?php esc_html_e( 'Only images I mark', 'reinvent-image-zoom' ); ?></label>
									</fieldset>
									<p class="description">
										<?php
										printf(
											/* translators: 1: CSS class that turns the zoom on, 2: CSS class that turns it off */
											esc_html__( 'To mark an image, add the CSS class %1$s to it or its block (Advanced → Additional CSS class). To skip one, add %2$s. Images shown smaller than 120 pixels never zoom.', 'reinvent-image-zoom' ),
											'<code>reinvent-zoom</code>',
											'<code>no-zoom</code>'
										);
										?>
									</p>
								</td>
							</tr>
						</table>
					</div>

					<div class="rwpiz-admin-card">
						<h2><?php esc_html_e( 'How it zooms', 'reinvent-image-zoom' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Style', 'reinvent-image-zoom' ); ?></th>
								<td>
									<fieldset>
										<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[style]" value="inside" <?php checked( $s['style'], 'inside' ); ?>> <?php esc_html_e( 'Inside the image: the image magnifies under the pointer', 'reinvent-image-zoom' ); ?></label><br>
										<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[style]" value="lens" <?php checked( $s['style'], 'lens' ); ?>> <?php esc_html_e( 'Round lens: a magnifying glass follows the pointer', 'reinvent-image-zoom' ); ?></label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="rwpiz-level"><?php esc_html_e( 'Zoom level', 'reinvent-image-zoom' ); ?></label></th>
								<td class="rwpiz-level">
									<input type="range" id="rwpiz-level" name="<?php echo esc_attr( $name ); ?>[level]" min="<?php echo esc_attr( (string) Rwpiz_Settings::LEVEL_MIN ); ?>" max="<?php echo esc_attr( (string) Rwpiz_Settings::LEVEL_MAX ); ?>" step="0.5" value="<?php echo esc_attr( (string) $s['level'] ); ?>">
									<output for="rwpiz-level"><?php echo esc_html( $s['level'] . '×' ); ?></output>
									<p class="description"><?php esc_html_e( 'How much larger than the image on the page. The zoom uses the full-size file from your Media Library, so detail stays sharp.', 'reinvent-image-zoom' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Phones and tablets', 'reinvent-image-zoom' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[touch]" value="1" <?php checked( $s['touch'] ); ?>> <?php esc_html_e( 'Touch and hold an image, then drag to look around', 'reinvent-image-zoom' ); ?></label>
									<p class="description"><?php esc_html_e( 'A normal swipe still scrolls the page.', 'reinvent-image-zoom' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<div class="rwpiz-admin-card">
						<h2><?php esc_html_e( 'Privacy', 'reinvent-image-zoom' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Site report', 'reinvent-image-zoom' ); ?></th>
								<td><?php Rwpiz_Site_Report::render_setting(); ?></td>
							</tr>
						</table>
					</div>
					<?php submit_button(); ?>
				</form>

				<div class="rwpiz-admin-card">
					<h2><?php esc_html_e( 'Try it', 'reinvent-image-zoom' ); ?></h2>
					<?php $preview = self::preview_ids(); ?>
					<?php if ( $preview ) : ?>
						<p class="description"><?php esc_html_e( 'Move the mouse over an image. Save first to see your latest changes.', 'reinvent-image-zoom' ); ?></p>
						<div class="rwpiz-preview">
							<?php
							foreach ( $preview as $id ) {
								$full = Rwpiz_Markup::full( $id );
								if ( ! $full ) {
									continue;
								}
								echo wp_get_attachment_image(
									$id,
									'medium_large',
									false,
									array(
										'data-rwpiz-full' => $full['url'],
										'data-rwpiz-w'    => (string) $full['width'],
										'data-rwpiz-h'    => (string) $full['height'],
										'sizes'           => '320px',
									)
								);
							}
							?>
						</div>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Upload an image to the Media Library to try the zoom here.', 'reinvent-image-zoom' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php Rwpiz_Site_Report::render_card(); ?>
		</div>
		<?php
	}
}
