<?php
/**
 * Plugin Name:       Universal Voice Search
 * Plugin URI:        https://wordpress.org/plugins/universal-voice-search/
 * Description:       Adds a microphone to your site's search boxes and an optional floating mic. Visitors speak their search; the browser's built-in speech recognition turns it into text. Free, no licence key, no account.
 * Version:           3.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            speak2web
 * Author URI:        https://speak2web.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       universal-voice-search
 *
 * @package Universal_Voice_Search
 */

/*
 * Copyright (c) 2018-2026 speak2web
 *
 * Universal Voice Search is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License, version 2 or, at
 * your discretion, any later version, as published by the Free
 * Software Foundation.
 *
 * Universal Voice Search is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

defined( 'ABSPATH' ) || exit;

define( 'SPKWB_UVS_VERSION', '3.2.0' );
define( 'SPKWB_UVS_FILE', __FILE__ );
define( 'SPKWB_UVS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPKWB_UVS_URL', plugin_dir_url( __FILE__ ) );

require_once SPKWB_UVS_DIR . 'includes/class-spkwb-uvs-languages.php';
require_once SPKWB_UVS_DIR . 'includes/class-spkwb-uvs-settings.php';
require_once SPKWB_UVS_DIR . 'includes/class-spkwb-uvs-frontend.php';
require_once SPKWB_UVS_DIR . 'includes/class-spkwb-uvs-admin.php';

SPKWB_UVS_Settings::init();
SPKWB_UVS_Frontend::init();

if ( is_admin() ) {
	SPKWB_UVS_Admin::init();
}

/**
 * Register the Elementor "Voice Mic" widget when Elementor is active.
 *
 * @param object $widgets_manager Elementor widgets manager.
 * @return void
 */
function spkwb_uvs_register_elementor_widget( $widgets_manager ) {
	require_once SPKWB_UVS_DIR . 'includes/class-spkwb-uvs-elementor-widget.php';
	$widgets_manager->register( new SPKWB_UVS_Elementor_Widget() );
}
add_action( 'elementor/widgets/register', 'spkwb_uvs_register_elementor_widget' );

/**
 * Register the "speak2web" Elementor widget category.
 *
 * @param object $elements_manager Elementor elements manager.
 * @return void
 */
function spkwb_uvs_register_elementor_category( $elements_manager ) {
	$elements_manager->add_category(
		'speak2web',
		array(
			'title' => esc_html__( 'speak2web', 'universal-voice-search' ),
			'icon'  => 'fa fa-plug',
		)
	);
}
add_action( 'elementor/elements/categories_registered', 'spkwb_uvs_register_elementor_category' );
