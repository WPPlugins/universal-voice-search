<?php
/**
 * Settings storage, defaults, sanitizing and the upgrade from 3.1.x.
 *
 * @package Universal_Voice_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings model.
 */
class SPKWB_UVS_Settings {

	const OPTION         = 'spkwb_uvs_settings';
	const VERSION_OPTION = 'spkwb_uvs_version';

	/**
	 * Floating mic positions: stored value => 3.1.x value.
	 */
	const POSITIONS = array(
		'middle-right' => 'Middle Right',
		'middle-left'  => 'Middle Left',
		'top-right'    => 'Top Right',
		'top-left'     => 'Top Left',
		'bottom-right' => 'Bottom Right',
		'bottom-left'  => 'Bottom Left',
	);

	/**
	 * Options written by 3.1.x and earlier. Removed after migration.
	 * Includes the retired licence key, cloud access keys and usage counters.
	 */
	const LEGACY_OPTIONS = array(
		'uvs_license_key',
		'uvs_api_system_key',
		'uvs_navigation_voice_services_access_keys',
		'uvs_current_value',
		'uvs_last_value',
		'uvs_last_value_updated_at',
		'uvs_first_activation',
		'uvs_uuid',
		'uvs_version',
		'uvs_settings_updated_timestamp',
		'uvs_mute_audio_phrases',
		'uvs_selected_language',
		'uvs_floating_mic',
		'uvs_floating_mic_position',
		'uvs_mic_listening_timeout',
		'uvs_single_click',
		'uvs_elementor',
		'uvs_keyboard_mic_switch',
		'uvs_keyboard_special_key',
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'language'      => SPKWB_UVS_Languages::default_code(),
			'search_mics'   => true,
			'floating_mic'  => true,
			'position'      => 'middle-right',
			'single_click'  => false,
			'auto_submit'   => true,
			'timeout'       => 8,
			'keyboard_key'  => '',
			'show_credit'   => false,
			'spoken_reply'  => true,
			'reply_text'    => '',
		);
	}

	/**
	 * Current settings merged over defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), array_intersect_key( $stored, self::defaults() ) );
	}

	/**
	 * Allowed keyboard shortcut values ('' = off).
	 *
	 * @return string[]
	 */
	public static function keyboard_keys() {
		return array_merge( array( '', 'Alt', 'Control', 'Shift' ), range( 'a', 'z' ) );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		$language = isset( $input['language'] ) ? sanitize_text_field( wp_unslash( $input['language'] ) ) : '';
		if ( SPKWB_UVS_Languages::is_valid( $language ) ) {
			$out['language'] = $language;
		}

		foreach ( array( 'search_mics', 'floating_mic', 'single_click', 'auto_submit', 'show_credit', 'spoken_reply' ) as $flag ) {
			$out[ $flag ] = ! empty( $input[ $flag ] );
		}

		$position = isset( $input['position'] ) ? sanitize_key( wp_unslash( $input['position'] ) ) : '';
		if ( array_key_exists( $position, self::POSITIONS ) ) {
			$out['position'] = $position;
		}

		$timeout        = isset( $input['timeout'] ) ? absint( $input['timeout'] ) : 8;
		$out['timeout'] = min( 20, max( 5, $timeout ) );

		// Blank = the translated default ("Let me look this up for you.").
		$reply             = isset( $input['reply_text'] ) ? sanitize_text_field( wp_unslash( $input['reply_text'] ) ) : '';
		$out['reply_text'] = function_exists( 'mb_substr' ) ? mb_substr( $reply, 0, 120 ) : substr( $reply, 0, 120 );

		$key = isset( $input['keyboard_key'] ) ? sanitize_text_field( wp_unslash( $input['keyboard_key'] ) ) : '';
		if ( in_array( $key, self::keyboard_keys(), true ) ) {
			$out['keyboard_key'] = $key;
		}

		return $out;
	}

	/**
	 * Run the one-time migration from 3.1.x options when the version changes.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::VERSION_OPTION ) === SPKWB_UVS_VERSION ) {
			return;
		}

		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::migrate_legacy() );
		}

		foreach ( self::LEGACY_OPTIONS as $legacy ) {
			delete_option( $legacy );
		}

		update_option( self::VERSION_OPTION, SPKWB_UVS_VERSION );
	}

	/**
	 * Build 3.2.0 settings from the options 3.1.x stored, if any.
	 *
	 * @return array
	 */
	private static function migrate_legacy() {
		$settings = self::defaults();

		$language = get_option( 'uvs_selected_language' );
		if ( is_string( $language ) && SPKWB_UVS_Languages::is_valid( trim( $language ) ) ) {
			$settings['language'] = trim( $language );
		}

		$floating = get_option( 'uvs_floating_mic' );
		if ( false !== $floating ) {
			$settings['floating_mic'] = ( 'yes' === $floating );
		}

		$position = array_search( get_option( 'uvs_floating_mic_position' ), self::POSITIONS, true );
		if ( false !== $position ) {
			$settings['position'] = $position;
		}

		$timeout = absint( get_option( 'uvs_mic_listening_timeout', 8 ) );
		if ( $timeout ) {
			$settings['timeout'] = min( 20, max( 5, $timeout ) );
		}

		$settings['single_click'] = ( 'yes' === get_option( 'uvs_single_click' ) );

		// 3.1.x spoke a short phrase before searching unless "Do not play audio phrases" was ticked.
		$settings['spoken_reply'] = ( 'yes' !== get_option( 'uvs_mute_audio_phrases' ) );

		$special = get_option( 'uvs_keyboard_special_key' );
		$letter  = strtolower( (string) get_option( 'uvs_keyboard_mic_switch', '' ) );
		if ( in_array( $special, array( 'Alt', 'Control', 'Shift' ), true ) ) {
			$settings['keyboard_key'] = $special;
		} elseif ( 'OtherKey' === $special && in_array( $letter, range( 'a', 'z' ), true ) ) {
			$settings['keyboard_key'] = $letter;
		}

		return $settings;
	}
}
