<?php
/**
 * Plugin Name:       TalkLiveChat
 * Plugin URI:        https://talklivechat.com/integrations
 * Description:       Add real-time live chat, 24/7 Google Gemini AI replies, and offline email-to-chat continuity to your WordPress site in seconds. Works seamlessly with Elementor, Divi, WooCommerce, and Gutenberg.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            TalkLiveChat
 * Author URI:        https://talklivechat.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       talklivechat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TALKLIVECHAT_VERSION', '1.0.0' );
define( 'TALKLIVECHAT_PLUGIN_FILE', __FILE__ );
define( 'TALKLIVECHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TALKLIVECHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TALKLIVECHAT_OPTION_KEY', 'talklivechat_options' );
define( 'TALKLIVECHAT_DEFAULT_APP_URL', 'https://talklivechat.com' );

require_once TALKLIVECHAT_PLUGIN_DIR . 'includes/class-tlc-settings.php';
require_once TALKLIVECHAT_PLUGIN_DIR . 'includes/class-tlc-frontend.php';

/**
 * Return plugin options merged with safe defaults.
 *
 * @return array<string, mixed>
 */
function talklivechat_get_options() {
	$defaults = array(
		'enabled'          => 1,
		'site_key'         => '',
		'app_url'          => TALKLIVECHAT_DEFAULT_APP_URL,
		'primary_color'    => '#1F5B3A',
		'hide_for_admins'  => 0,
		'display_mode'     => 'all', // all | front_only | exclude_ids | include_ids
		'page_ids'         => '',
		'connected_name'   => '',
		'connected_domain' => '',
	);

	$saved = get_option( TALKLIVECHAT_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Bootstrap the TalkLiveChat WordPress plugin.
 */
function talklivechat_init() {
	if ( is_admin() ) {
		$settings = new TalkLiveChat_Settings();
		$settings->register();
	}

	$frontend = new TalkLiveChat_Frontend();
	$frontend->register();
}
add_action( 'plugins_loaded', 'talklivechat_init' );

/**
 * Add default option values upon activation without overwriting existing config.
 */
function talklivechat_activate() {
	if ( false === get_option( TALKLIVECHAT_OPTION_KEY, false ) ) {
		add_option( TALKLIVECHAT_OPTION_KEY, talklivechat_get_options(), '', true );
	}
}
register_activation_hook( __FILE__, 'talklivechat_activate' );
