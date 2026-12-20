<?php
/**
 * Deleting the plugin keeps the menus, restaurant details and the Menu editor role, so reinstalling
 * brings everything back, unless "Delete all menus…" is ticked in Menus › Settings. Then it removes
 * the menus (with their revisions), both settings, the Menu editor role and the capabilities it added.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$armenus_settings = get_option( 'armenus_settings', array() );
if ( empty( $armenus_settings['delete_data'] ) ) {
	return;
}

require_once __DIR__ . '/includes/class-armenus-roles.php';
ARMenus_Roles::uninstall();

$armenus_ids = get_posts(
	array(
		'post_type'   => 'armenus_menu',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $armenus_ids as $armenus_id ) {
	wp_delete_post( $armenus_id, true ); // Revisions and post meta go with it.
}
delete_option( 'armenus_details' );
delete_option( 'armenus_locations' );
delete_option( 'armenus_settings' );
