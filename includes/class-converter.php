<?php
/**
 * HTML-to-Markdown converter for the Page to MD plugin.
 *
 * Wraps the league/html-to-markdown library and applies
 * WordPress-specific pre-processing to produce clean Markdown.
 *
 * @package PageToMd
 */

namespace PageToMd;

use League\HTMLToMarkdown\HtmlConverter;
use League\HTMLToMarkdown\Converter\TableConverter;

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Converter
 *
 * Converts rendered WordPress post/page HTML into Markdown.
 */
class Converter {

	/**
	 * The underlying HTML-to-Markdown converter instance.
	 *
	 * @var HtmlConverter
	 */
	private $html_converter;

	/**
	 * Converter constructor.
	 *
	 * Initialises the league/html-to-markdown converter with
	 * sensible defaults for WordPress content.
	 */
	public function __construct() {
		$this->html_converter = new HtmlConverter( array(
			// Use ATX-style headers (# H1, ## H2, etc.).
			'header_style'            => 'atx',
			// Convert <br> tags to hard line breaks.
			'hard_break'              => true,
			// Strip HTML tags that have no Markdown equivalent.
			'strip_tags'              => true,
			// Remove <script> and <style> nodes entirely.
			'remove_nodes'            => 'script style',
			// Remove placeholder <a> tags (no href attribute).
			'strip_placeholder_links' => true,
		) );

		// Enable table conversion (WordPress content may
		// contain tables from the block editor or plugins).
		$this->html_converter->getEnvironment()->addConverter(
			new TableConverter()
		);
	}

	/**
	 * Convert a WP_Post object to a Markdown string.
	 *
	 * The output includes a YAML-like front-matter header with
	 * metadata (title, date, author, excerpt) followed by the
	 * converted body content.
	 *
	 * @param \WP_Post $post The WordPress post object.
	 * @return string The full Markdown representation.
	 */
	public function convert( \WP_Post $post ) {
		// ---------------------------------------------------------
		// Build front-matter metadata block.
		// ---------------------------------------------------------
		$title   = get_the_title( $post );
		$date    = get_the_date( 'Y-m-d', $post );
		$author  = get_the_author_meta( 'display_name', $post->post_author );
		$excerpt = wp_strip_all_tags( get_the_excerpt( $post ) );

		$front_matter  = "---\n";
		$front_matter .= 'title: "' . $this->escape_yaml_string( $title ) . "\"\n";
		$front_matter .= 'date: ' . $date . "\n";
		$front_matter .= 'author: "' . $this->escape_yaml_string( $author ) . "\"\n";

		if ( ! empty( $excerpt ) ) {
			$front_matter .= 'excerpt: "' . $this->escape_yaml_string( $excerpt ) . "\"\n";
		}

		$front_matter .= "---\n\n";

		// ---------------------------------------------------------
		// Prepare the HTML content for conversion.
		// ---------------------------------------------------------

		// Set up the global post context so shortcodes, embeds,
		// and content-filter plugins that depend on the current
		// post or loop state produce correct output.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Temporary override restored below.
		$GLOBALS['post'] = $post;
		setup_postdata( $post );

		// Apply WordPress content filters (shortcodes, blocks,
		// embeds, wpautop, etc.) so we convert the *rendered* HTML.
		$html = apply_filters( 'the_content', $post->post_content );

		// Restore the global post context from the main query.
		wp_reset_postdata();

		// Prepend the post title as an H1 heading.
		$html = '<h1>' . esc_html( $title ) . '</h1>' . "\n" . $html;

		// ---------------------------------------------------------
		// Convert the HTML to Markdown.
		// ---------------------------------------------------------
		$markdown = $this->html_converter->convert( $html );

		// Light clean-up: collapse excessive blank lines.
		$markdown = preg_replace( "/\n{3,}/", "\n\n", $markdown );

		return $front_matter . trim( $markdown ) . "\n";
	}

	/**
	 * Escape special characters in a string destined for YAML.
	 *
	 * @param string $value The raw string.
	 * @return string The escaped string safe for double-quoted YAML.
	 */
	private function escape_yaml_string( $value ) {
		return str_replace(
			array( '\\', '"' ),
			array( '\\\\', '\\"' ),
			$value
		);
	}
}
