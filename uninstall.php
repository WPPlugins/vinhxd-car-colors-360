<?php
/**
 * Remove plugin data on uninstall (car entries and their settings). Media files are kept.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mxot_ids = get_posts(
	array(
		'post_type'      => 'mxot_xe',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
foreach ( $mxot_ids as $mxot_id ) {
	wp_delete_post( $mxot_id, true );
}
