<?php
/**
 * Uninstall cleanup for 9heaven-instagram feed.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-nhif-media-cache.php';

// Delete plugin options.
delete_option( 'nhif_account_settings' );
delete_option( 'nhif_reels_settings' );
delete_option( 'nhif_posts_settings' );

// Delete tracked media cache transients (normal + stale).
$nhif_cache_keys = get_option( 'nhif_cache_keys', array() );
if ( is_array( $nhif_cache_keys ) ) {
	foreach ( $nhif_cache_keys as $nhif_key ) {
		delete_transient( $nhif_key );
	}
}
delete_option( 'nhif_cache_keys' );

// Delete locally cached Instagram thumbnails.
NHIF_Media_Cache::clear_all();

// Clear scheduled token refresh cron event.
$nhif_timestamp = wp_next_scheduled( 'nhif_refresh_token_event' );
if ( $nhif_timestamp ) {
	wp_unschedule_event( $nhif_timestamp, 'nhif_refresh_token_event' );
}
