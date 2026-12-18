<?php
/**
 * Front-end assets. Everything visible is built by assets/js/universal-voice-search.js,
 * which does nothing in browsers without the Web Speech API.
 *
 * @package Universal_Voice_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end loader.
 */
class SPKWB_UVS_Frontend {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueue the voice search script and stylesheet.
	 *
	 * @return void
	 */
	public static function enqueue() {
		/**
		 * Filters whether Universal Voice Search loads on the current front-end request.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spkwb_uvs_enabled', true ) ) {
			return;
		}

		$settings = SPKWB_UVS_Settings::get();

		wp_enqueue_style(
			'spkwb-uvs',
			SPKWB_UVS_URL . 'assets/css/universal-voice-search.css',
			array(),
			self::asset_version( 'assets/css/universal-voice-search.css' )
		);

		wp_enqueue_script(
			'spkwb-uvs',
			SPKWB_UVS_URL . 'assets/js/universal-voice-search.js',
			array(),
			self::asset_version( 'assets/js/universal-voice-search.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$config = array(
			'lang'        => $settings['language'],
			'searchMics'  => (bool) $settings['search_mics'],
			'floatingMic' => (bool) $settings['floating_mic'],
			'position'    => $settings['position'],
			'singleClick' => (bool) $settings['single_click'],
			'autoSubmit'  => (bool) $settings['auto_submit'],
			'timeout'     => (int) $settings['timeout'],
			'keyboardKey' => $settings['keyboard_key'],
			'searchUrl'   => home_url( '/' ),
			// Spoken with the browser's own voice just before an automatic search ('' = off).
			'spokenReply' => $settings['spoken_reply']
				? ( '' !== $settings['reply_text'] ? $settings['reply_text'] : __( 'Let me look this up for you.', 'universal-voice-search' ) )
				: '',
			'credit'      => $settings['show_credit'] ? array(
				'text' => __( 'Voice search by speak2web', 'universal-voice-search' ),
				'url'  => 'https://wordpress.org/plugins/universal-voice-search/',
			) : null,
			'i18n'        => array(
				'mic'         => __( 'Search by voice', 'universal-voice-search' ),
				'stop'        => __( 'Stop listening', 'universal-voice-search' ),
				'listening'   => __( 'Listening… speak now', 'universal-voice-search' ),
				'noSpeech'    => __( 'No speech was detected. Please try again.', 'universal-voice-search' ),
				'denied'      => __( 'Microphone access is blocked. Allow the microphone for this site in your browser settings.', 'universal-voice-search' ),
				'unavailable' => __( 'Voice input is not available in this browser.', 'universal-voice-search' ),
				'error'       => __( 'Voice input stopped. Please try again.', 'universal-voice-search' ),
				'panelTitle'  => __( 'Voice search', 'universal-voice-search' ),
				'placeholder' => __( 'Speak or type your search', 'universal-voice-search' ),
				'search'      => __( 'Search', 'universal-voice-search' ),
				'close'       => __( 'Close', 'universal-voice-search' ),
			),
		);

		wp_add_inline_script( 'spkwb-uvs', 'var spkwbUvsConfig = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Plugin version plus the file's modification time, so browsers and page
	 * caches never keep an old copy of a changed file.
	 *
	 * @param string $relative Path inside the plugin folder.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$mtime = @filemtime( SPKWB_UVS_DIR . $relative ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return $mtime ? SPKWB_UVS_VERSION . '.' . $mtime : SPKWB_UVS_VERSION;
	}
}
