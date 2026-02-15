<?php
/**
 * Rewrite rules for the Page to MD plugin.
 *
 * Registers a custom rewrite rule that captures any URL ending
 * with .md and maps it to a query variable so WordPress can
 * hand the request off to our handler.
 *
 * @package PageToMd
 */

namespace PageToMd;

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rewrite
 *
 * Responsible for adding the .md rewrite rule and exposing
 * the custom query variable to WordPress.
 */
class Rewrite {

	/**
	 * The query variable name used to pass the requested slug.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'page_to_md_slug';

	/**
	 * Register all WordPress hooks related to URL rewriting.
	 *
	 * @return void
	 */
	public function register() {
		// Add the rewrite rule on the 'init' action so it is
		// registered on every page load (WordPress merges it
		// with persisted rules from the database).
		add_action( 'init', array( $this, 'add_rewrite_rules' ) );

		// Whitelist our custom query variable so WordPress does
		// not silently strip it from the query string.
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
	}

	/**
	 * Add the rewrite rule that captures .md URLs.
	 *
	 * Pattern breakdown:
	 *   ^(.+)\.md$  — Match any path that ends with .md
	 *   (.+)        — Capture the slug/path portion before .md
	 *
	 * The rule maps the captured group to our custom query var.
	 * 'top' priority ensures it is evaluated before default rules.
	 *
	 * @return void
	 */
	public function add_rewrite_rules() {
		add_rewrite_rule(
			'^(.+)\.md$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * Register the custom query variable with WordPress.
	 *
	 * Without this, WordPress would ignore the variable even if
	 * the rewrite rule successfully sets it.
	 *
	 * @param array $vars Existing public query variables.
	 * @return array Modified array including our variable.
	 */
	public function add_query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}
}
