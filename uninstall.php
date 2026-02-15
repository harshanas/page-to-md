<?php
/**
 * Uninstall routine for the Page to MD plugin.
 *
 * Cleans up all data stored by the plugin (transient cache entries)
 * and flushes rewrite rules so the .md endpoint is fully removed.
 *
 * This file is executed by WordPress when the plugin is deleted
 * via the admin interface.
 *
 * @package PageToMd
 */

// If uninstall was not called by WordPress, abort.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Delete all plugin transients (cached Markdown output).
// The prefix 'ptmd_' is defined in Cache::PREFIX.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_ptmd_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_ptmd_' ) . '%'
	)
);

// Flush rewrite rules to remove the .md endpoint.
flush_rewrite_rules();
