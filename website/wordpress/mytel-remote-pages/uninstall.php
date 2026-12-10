<?php
/**
 * Uninstall of MyTel Remote Pages: removes what this plugin stored, and only
 * that. Its settings, the cached answer of GitHub, and one row for each
 * repository of which a stable release was seen. The rewrite rules were
 * removed on deactivation; the plugin never created a post, a term, a table,
 * a capability or a file, so there is nothing else to remove.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-releases.php';

delete_option( 'mytel_remote_pages_settings' );
MyTelRemotePages\Releases::forget();
MyTelRemotePages\Releases::forget_stable();
