<?php
/**
 * Settings screen (Settings > Universal Voice Search).
 *
 * @package Universal_Voice_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
class SPKWB_UVS_Admin {

	const PAGE         = 'universal-voice-search-settings';
	const GROUP        = 'spkwb_uvs_settings_group';
	const NOTICE_META  = 'spkwb_uvs_dismissed_320_notice';
	const NOTICE_NONCE = 'spkwb_uvs_dismiss_notice';

	/**
	 * Screen hook suffix of the settings page.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_spkwb_uvs_dismiss_notice', array( __CLASS__, 'dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SPKWB_UVS_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'update_option_' . SPKWB_UVS_Settings::OPTION, array( __CLASS__, 'purge_page_caches' ) );
		add_action( 'add_option_' . SPKWB_UVS_Settings::OPTION, array( __CLASS__, 'purge_page_caches' ) );
	}

	/**
	 * Add the settings page under Settings.
	 *
	 * @return void
	 */
	public static function add_page() {
		self::$hook = (string) add_options_page(
			__( 'Universal Voice Search', 'universal-voice-search' ),
			__( 'Universal Voice Search', 'universal-voice-search' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the setting.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			SPKWB_UVS_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'SPKWB_UVS_Settings', 'sanitize' ),
				'default'           => SPKWB_UVS_Settings::defaults(),
			)
		);
	}

	/**
	 * Admin CSS/JS, on this plugin's settings screen only.
	 *
	 * @param string $hook_suffix Current admin screen.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook || $hook_suffix !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'spkwb-uvs-admin', SPKWB_UVS_URL . 'assets/css/admin.css', array(), SPKWB_UVS_Frontend::asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'spkwb-uvs-admin', SPKWB_UVS_URL . 'assets/js/admin.js', array(), SPKWB_UVS_Frontend::asset_version( 'assets/js/admin.js' ), true );
		wp_add_inline_script(
			'spkwb-uvs-admin',
			'var spkwbUvsAdmin = ' . wp_json_encode(
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NOTICE_NONCE ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'universal-voice-search' ) . '</a>' );
		return $links;
	}

	/**
	 * The settings are printed into every page, so a full-page cache would keep
	 * serving the old ones. Ask the common caching plugins and hosts to purge.
	 *
	 * @return void
	 */
	public static function purge_page_caches() {
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache(); // SiteGround Speed Optimizer.
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain(); // WP Rocket.
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all(); // W3 Total Cache.
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache(); // WP Super Cache.
		}
		do_action( 'litespeed_purge_all' ); // LiteSpeed Cache.
		do_action( 'breeze_clear_all_cache' ); // Breeze (Cloudways).
	}

	/**
	 * Extra links under the plugin's description on the Plugins screen.
	 *
	 * @param string[] $links Row meta links.
	 * @param string   $file  Plugin basename of the row.
	 * @return string[]
	 */
	public static function row_meta( $links, $file ) {
		if ( plugin_basename( SPKWB_UVS_FILE ) !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/universal-voice-search/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'universal-voice-search' ) . '</a>';
		$links[] = '<a href="' . esc_url( 'https://speak2web.com/products/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'More plugins by speak2web', 'universal-voice-search' ) . '</a>';
		return $links;
	}

	/**
	 * AJAX: remember that the current user dismissed the 3.2.0 notice.
	 *
	 * @return void
	 */
	public static function dismiss_notice() {
		check_ajax_referer( self::NOTICE_NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), self::NOTICE_META, SPKWB_UVS_VERSION );
		wp_send_json_success();
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s    = SPKWB_UVS_Settings::get();
		$name = SPKWB_UVS_Settings::OPTION;

		$ain_install = admin_url( 'plugin-install.php?s=speak2web-ai-navigator&tab=search&type=term' );
		$ain_wporg   = 'https://wordpress.org/plugins/speak2web-ai-navigator/';
		?>
		<div class="wrap spkwb-uvs-wrap">
			<h1><?php esc_html_e( 'Universal Voice Search', 'universal-voice-search' ); ?></h1>

			<?php if ( get_user_meta( get_current_user_id(), self::NOTICE_META, true ) !== SPKWB_UVS_VERSION ) : ?>
				<div id="spkwb-uvs-whatsnew" class="notice notice-info is-dismissible">
					<p>
						<strong><?php esc_html_e( 'Universal Voice Search 3.2.0 is completely free.', 'universal-voice-search' ); ?></strong>
						<?php esc_html_e( 'No licence key and no speak2web account are needed any more. Voice input now uses the speech recognition built into the visitor\'s browser and works in Chrome, Edge and Safari. The former Pro cloud services have been retired and removed from the plugin.', 'universal-voice-search' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( ! is_ssl() ) : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'This site is not served over HTTPS. Browsers only allow microphone access on secure (HTTPS) pages, so the voice search mic stays hidden for visitors until the site uses HTTPS.', 'universal-voice-search' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="spkwb-uvs-columns">
				<div class="spkwb-uvs-main">
					<form method="post" action="options.php">
						<?php settings_fields( self::GROUP ); ?>

						<h2><?php esc_html_e( 'Voice input', 'universal-voice-search' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="spkwb-uvs-language"><?php esc_html_e( 'Recognition language', 'universal-voice-search' ); ?></label></th>
								<td>
									<select id="spkwb-uvs-language" name="<?php echo esc_attr( $name ); ?>[language]">
										<?php foreach ( SPKWB_UVS_Languages::all() as $code => $label ) : ?>
											<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $s['language'], $code ); ?>><?php echo esc_html( $label . ' — ' . $code ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'The language visitors are expected to speak. Choose the language of your site\'s content.', 'universal-voice-search' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Search boxes', 'universal-voice-search' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[search_mics]" value="1" <?php checked( $s['search_mics'] ); ?> /> <?php esc_html_e( 'Add a microphone button to search boxes on the page', 'universal-voice-search' ); ?></label><br />
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[auto_submit]" value="1" <?php checked( $s['auto_submit'] ); ?> /> <?php esc_html_e( 'Run the search as soon as the visitor stops speaking', 'universal-voice-search' ); ?></label>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Spoken reply', 'universal-voice-search' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[spoken_reply]" value="1" <?php checked( $s['spoken_reply'] ); ?> /> <?php esc_html_e( 'Say a short phrase before running the search', 'universal-voice-search' ); ?></label>
									<p>
										<label for="spkwb-uvs-reply-text" class="screen-reader-text"><?php esc_html_e( 'Phrase to say', 'universal-voice-search' ); ?></label>
										<input id="spkwb-uvs-reply-text" type="text" class="regular-text" maxlength="120" name="<?php echo esc_attr( $name ); ?>[reply_text]" value="<?php echo esc_attr( $s['reply_text'] ); ?>" placeholder="<?php esc_attr_e( 'Let me look this up for you.', 'universal-voice-search' ); ?>" />
									</p>
									<p class="description"><?php esc_html_e( 'Spoken with the visitor\'s browser voice when the search runs automatically. Leave the phrase empty to use the default in your site\'s language.', 'universal-voice-search' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="spkwb-uvs-timeout"><?php esc_html_e( 'Listening time limit', 'universal-voice-search' ); ?></label></th>
								<td>
									<input id="spkwb-uvs-timeout" type="number" min="5" max="20" step="1" class="small-text" name="<?php echo esc_attr( $name ); ?>[timeout]" value="<?php echo esc_attr( (string) $s['timeout'] ); ?>" />
									<?php esc_html_e( 'seconds (5–20). The mic also stops by itself when the visitor stops speaking.', 'universal-voice-search' ); ?>
								</td>
							</tr>
						</table>

						<h2><?php esc_html_e( 'Floating mic', 'universal-voice-search' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Floating mic', 'universal-voice-search' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[floating_mic]" value="1" <?php checked( $s['floating_mic'] ); ?> /> <?php esc_html_e( 'Show a floating mic button that opens a voice search box on every page', 'universal-voice-search' ); ?></label><br />
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[single_click]" value="1" <?php checked( $s['single_click'] ); ?> /> <?php esc_html_e( 'Start listening as soon as the floating mic is clicked (single click)', 'universal-voice-search' ); ?></label>
									<p class="description"><?php esc_html_e( 'The floating mic hides itself on pages that show a speak2web AI Navigator or AI Concierge chat widget, which has its own mic. Mics in search boxes still appear.', 'universal-voice-search' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="spkwb-uvs-position"><?php esc_html_e( 'Position', 'universal-voice-search' ); ?></label></th>
								<td>
									<select id="spkwb-uvs-position" name="<?php echo esc_attr( $name ); ?>[position]">
										<?php
										$positions = array(
											'middle-right' => __( 'Middle right', 'universal-voice-search' ),
											'middle-left'  => __( 'Middle left', 'universal-voice-search' ),
											'top-right'    => __( 'Top right', 'universal-voice-search' ),
											'top-left'     => __( 'Top left', 'universal-voice-search' ),
											'bottom-right' => __( 'Bottom right', 'universal-voice-search' ),
											'bottom-left'  => __( 'Bottom left', 'universal-voice-search' ),
										);
										foreach ( $positions as $value => $label ) :
											?>
											<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="spkwb-uvs-key"><?php esc_html_e( 'Keyboard shortcut', 'universal-voice-search' ); ?></label></th>
								<td>
									<select id="spkwb-uvs-key" name="<?php echo esc_attr( $name ); ?>[keyboard_key]">
										<option value="" <?php selected( $s['keyboard_key'], '' ); ?>><?php esc_html_e( 'Off', 'universal-voice-search' ); ?></option>
										<option value="Alt" <?php selected( $s['keyboard_key'], 'Alt' ); ?>>Alt</option>
										<option value="Control" <?php selected( $s['keyboard_key'], 'Control' ); ?>>Ctrl</option>
										<option value="Shift" <?php selected( $s['keyboard_key'], 'Shift' ); ?>>Shift</option>
										<?php foreach ( range( 'a', 'z' ) as $letter ) : ?>
											<option value="<?php echo esc_attr( $letter ); ?>" <?php selected( $s['keyboard_key'], $letter ); ?>><?php echo esc_html( strtoupper( $letter ) ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Press the chosen key twice quickly to start voice search without the mouse. Letter keys are ignored while the visitor is typing in a field.', 'universal-voice-search' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Credit link', 'universal-voice-search' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_credit]" value="1" <?php checked( $s['show_credit'] ); ?> /> <?php esc_html_e( 'Show a small "Voice search by speak2web" link in the floating voice search box (off by default)', 'universal-voice-search' ); ?></label>
								</td>
							</tr>
						</table>

						<?php submit_button(); ?>
					</form>
				</div>

				<div class="spkwb-uvs-side">
					<div class="spkwb-uvs-card">
						<h2><?php esc_html_e( 'Browser support', 'universal-voice-search' ); ?></h2>
						<p><?php esc_html_e( 'The mic appears only where the browser offers speech recognition: Chrome, Edge and Safari on desktop and mobile. In other browsers (for example Firefox) it stays hidden and search works as usual.', 'universal-voice-search' ); ?></p>
						<p><?php esc_html_e( 'The plugin sends nothing to speak2web. The browser\'s speech service turns speech into text; depending on the browser this can happen on a server run by the browser vendor (for example Google for Chrome, Apple for Safari).', 'universal-voice-search' ); ?></p>
						<p><?php esc_html_e( 'Using Elementor? Add the "Voice Mic" widget from the speak2web category to place a mic anywhere.', 'universal-voice-search' ); ?></p>
					</div>

					<div class="spkwb-uvs-card spkwb-uvs-promo">
						<img src="<?php echo esc_url( SPKWB_UVS_URL . 'assets/images/ai-navigator-icon.png' ); ?>" width="48" height="48" alt="" />
						<h2><?php esc_html_e( 'Want answers, not just search results?', 'universal-voice-search' ); ?></h2>
						<p><?php esc_html_e( 'speak2web AI Navigator is our free AI assistant for WordPress. Visitors ask a question in their own words; it answers from your site\'s content and takes them to the right page.', 'universal-voice-search' ); ?></p>
						<p>
							<a class="button button-primary" href="<?php echo esc_url( $ain_install ); ?>"><?php esc_html_e( 'Find it in Add Plugins', 'universal-voice-search' ); ?></a>
							<a class="button" href="<?php echo esc_url( $ain_wporg ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View on WordPress.org', 'universal-voice-search' ); ?></a>
						</p>
					</div>

					<div class="spkwb-uvs-card">
						<h2><?php esc_html_e( 'More from speak2web', 'universal-voice-search' ); ?></h2>
						<p><?php esc_html_e( 'Universal Voice Search is made by speak2web. We build AI assistants, voice and search tools for WordPress.', 'universal-voice-search' ); ?></p>
						<ul class="spkwb-uvs-links">
							<li><a href="https://speak2web.com/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'speak2web.com', 'universal-voice-search' ); ?></a></li>
							<li><a href="https://speak2web.com/products/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'All speak2web plugins', 'universal-voice-search' ); ?></a></li>
							<li><a href="https://wordpress.org/support/plugin/universal-voice-search/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support forum', 'universal-voice-search' ); ?></a></li>
							<li><a href="https://wordpress.org/support/plugin/universal-voice-search/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Rate this plugin', 'universal-voice-search' ); ?></a></li>
						</ul>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
