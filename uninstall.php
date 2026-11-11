<?php
/**
 * Removes the plugin's options, schedule, and the photos it copied in.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'twtc_sync_event' );

$twtc_photos = get_posts(
	array(
		'post_type'   => 'attachment',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
		'meta_key'    => '_twtc_member_id', // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
foreach ( $twtc_photos as $twtc_photo ) {
	wp_delete_attachment( $twtc_photo, true );
}

foreach ( array( 'twtc_settings', 'twtc_cache', 'twtc_sync_status' ) as $twtc_option ) {
	delete_option( $twtc_option );
}
delete_site_transient( 'twtc_latest_release' );
