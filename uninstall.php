<?php
/**
 * Uninstall: remove everything Universal Voice Search stored, including options left by 3.1.x.
 *
 * @package Universal_Voice_Search
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$spkwb_uvs_options = array(
	'spkwb_uvs_settings',
	'spkwb_uvs_version',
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

foreach ( $spkwb_uvs_options as $spkwb_uvs_option ) {
	delete_option( $spkwb_uvs_option );
}

delete_metadata( 'user', 0, 'spkwb_uvs_dismissed_320_notice', '', true );
