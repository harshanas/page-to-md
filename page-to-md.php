<?php
/**
 * Plugin Name: Page to MD
 * Plugin URI:  https://github.com/harshanas/page-to-md
 * Description: Automatically serves Markdown versions of all pages and posts. Append .md to any post/page URL to get its Markdown representation.
 * Version:     1.0.0
 * Author:      Harshana Serasinghe
 * Author URI:  https://harshana.xyz
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: page-to-md
 * Requires at least: 5.0
 * Tested up to: 6.7
 * Requires PHP: 7.4
 *
 * @package PageToMd
 */

// ------------------------------------------------------------------
// Security: Prevent direct file access outside of WordPress.
// ------------------------------------------------------------------
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ------------------------------------------------------------------
// Plugin constants used throughout the codebase.
// ------------------------------------------------------------------
define( 'PAGE_TO_MD_VERSION', '1.0.0' );
define( 'PAGE_TO_MD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAGE_TO_MD_PLUGIN_FILE', __FILE__ );

// ------------------------------------------------------------------
// Autoloader: Load Composer dependencies (league/html-to-markdown)
// and the PSR-4 autoloaded plugin classes under includes/.
// ------------------------------------------------------------------
$autoloader = PAGE_TO_MD_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! file_exists( $autoloader ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'Page to MD: Composer dependencies are missing. Please run "composer install" in the plugin directory.',
			'page-to-md'
		);
		echo '</p></div>';
	} );
	return;
}

require_once $autoloader;

// ------------------------------------------------------------------
// Include the plugin class files.
// ------------------------------------------------------------------
require_once PAGE_TO_MD_PLUGIN_DIR . 'includes/class-rewrite.php';
require_once PAGE_TO_MD_PLUGIN_DIR . 'includes/class-converter.php';
require_once PAGE_TO_MD_PLUGIN_DIR . 'includes/class-cache.php';
require_once PAGE_TO_MD_PLUGIN_DIR . 'includes/class-handler.php';

// ------------------------------------------------------------------
// Boot: Wire up all hooks when plugins are loaded.
// ------------------------------------------------------------------
add_action( 'plugins_loaded', 'page_to_md_init' );

/**
 * Initialise the plugin by instantiating the core components
 * and registering their WordPress hooks.
 *
 * @return void
 */
function page_to_md_init() {
	$cache     = new PageToMd\Cache();
	$converter = new PageToMd\Converter();
	$rewrite   = new PageToMd\Rewrite();
	$handler   = new PageToMd\Handler( $converter, $cache );

	// Register rewrite rules and query variables.
	$rewrite->register();

	// Register the template redirect that intercepts .md requests.
	$handler->register();
}

// ------------------------------------------------------------------
// Activation: Flush rewrite rules so the new .md endpoint works
// immediately after activation.
// ------------------------------------------------------------------
register_activation_hook( PAGE_TO_MD_PLUGIN_FILE, 'page_to_md_activate' );

/**
 * Runs on plugin activation.
 * Registers rewrite rules and flushes them so they take effect.
 *
 * @return void
 */
function page_to_md_activate() {
	$rewrite = new PageToMd\Rewrite();
	$rewrite->add_rewrite_rules();
	flush_rewrite_rules();
}

// ------------------------------------------------------------------
// Deactivation: Remove custom rewrite rules by flushing the
// stored rules so they no longer contain our additions.
// ------------------------------------------------------------------
register_deactivation_hook( PAGE_TO_MD_PLUGIN_FILE, 'page_to_md_deactivate' );

/**
 * Runs on plugin deactivation.
 * Flushes rewrite rules to remove the custom .md endpoint.
 *
 * @return void
 */
function page_to_md_deactivate() {
	flush_rewrite_rules();
}
