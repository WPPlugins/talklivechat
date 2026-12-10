<?php
/**
 * Uninstall TalkLiveChat — clean up all plugin options from wp_options.
 *
 * @package TalkLiveChat
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'talklivechat_options' );
delete_site_option( 'talklivechat_options' );
