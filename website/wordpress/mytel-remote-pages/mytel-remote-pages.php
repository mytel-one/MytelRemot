<?php
/**
 * Plugin Name:       MyTel Remote Pages
 * Plugin URI:        https://github.com/mytel-one/MytelRemot
 * Description:       The MyTel Remote product pages on the MyTel.one website: overview, download center, help and security, in Persian and in English. The download center reads the public GitHub releases of the repository.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            MyTel.one
 * Author URI:        https://mytel.one
 * Text Domain:       mytel-remote-pages
 * License:           AGPL-3.0-or-later
 *
 * The four pages are registered with rewrite rules; no post is created.
 * Persian lives at /remote/, /remote/download/, /remote/help/ and /remote/security/,
 * English under /remote/en/. The same content can be embedded with the
 * [mytel_remote] shortcode. The whole guide is in website/README.md.
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'MYTEL_REMOTE_PAGES_FILE' ) ) {
	return;
}

define( 'MYTEL_REMOTE_PAGES_VERSION', '1.0.0' );
define( 'MYTEL_REMOTE_PAGES_FILE', __FILE__ );
define( 'MYTEL_REMOTE_PAGES_DIR', plugin_dir_path( __FILE__ ) );

require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-plugin.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-routes.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-language.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-format.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-html.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-settings.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-releases.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-content.php';
require_once MYTEL_REMOTE_PAGES_DIR . 'includes/class-document.php';

MyTelRemotePages\Plugin::boot();
