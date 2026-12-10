<?php
/**
 * Uninstall of MyTel Remote Pages: removes what this plugin stored, and only
 * that. Its two options and its one transient. The rewrite rules were removed
 * on deactivation; the plugin never created a post, a term, a table, a
 * capability or a file, so there is nothing else to remove.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mytel_remote_pages_settings' );
delete_option( 'mytel_remote_pages_stable' );
delete_transient( 'mytel_remote_pages_releases' );
