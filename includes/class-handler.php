<?php
/**
 * Request handler for the Page to MD plugin.
 *
 * Intercepts WordPress template loading for .md requests,
 * resolves the slug to a post/page, converts it to Markdown,
 * and sends the response with appropriate HTTP headers.
 *
 * @package PageToMd
 */

namespace PageToMd;

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Handler
 *
 * Orchestrates slug resolution, conversion, caching, and
 * HTTP response for Markdown requests.
 */
class Handler {

	/**
	 * The HTML-to-Markdown converter.
	 *
	 * @var Converter
	 */
	private $converter;

	/**
	 * The caching layer.
	 *
	 * @var Cache
	 */
	private $cache;

	/**
	 * Post types that are allowed to be served as Markdown.
	 *
	 * Filterable via the 'page_to_md_allowed_post_types' hook.
	 *
	 * @var array
	 */
	private $allowed_post_types = array( 'post', 'page' );

	/**
	 * Handler constructor.
	 *
	 * @param Converter $converter The Markdown converter instance.
	 * @param Cache     $cache     The cache instance.
	 */
	public function __construct( Converter $converter, Cache $cache ) {
		$this->converter = $converter;
		$this->cache     = $cache;
	}

	/**
	 * Register the template_redirect hook that intercepts .md
	 * requests before WordPress renders its normal template.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'handle_request' ) );
	}

	/**
	 * Main request handler.
	 *
	 * Checks for the custom query variable, resolves the slug,
	 * converts to Markdown (with caching), and outputs the result.
	 *
	 * @return void
	 */
	public function handle_request() {
		// --------------------------------------------------------
		// 1. Check whether this is a .md request.
		// --------------------------------------------------------
		$slug = get_query_var( Rewrite::QUERY_VAR, false );

		if ( false === $slug || '' === $slug ) {
			// Not a .md request — let WordPress continue normally.
			return;
		}

		// Sanitize each path segment individually so that
		// hierarchical slugs (e.g. "parent/child") are preserved.
		$slug = implode( '/', array_map( 'sanitize_title', explode( '/', $slug ) ) );

		// --------------------------------------------------------
		// 2. Resolve the slug to a published post or page.
		// --------------------------------------------------------
		$post = $this->resolve_post( $slug );

		if ( ! $post ) {
			$this->send_404();
			return;
		}

		// --------------------------------------------------------
		// 2b. Block password-protected posts.
		// --------------------------------------------------------
		if ( post_password_required( $post ) ) {
			$this->send_password_required();
			return;
		}

		// --------------------------------------------------------
		// 3. Check cache first; convert on miss.
		//    Skip cache for logged-in users so user-specific
		//    rendered content never bleeds across visitors.
		// --------------------------------------------------------

		/**
		 * Filter whether to use the Markdown cache for this request.
		 *
		 * Defaults to true for logged-out visitors, false for
		 * logged-in users (whose content may vary by role/caps).
		 *
		 * @param bool     $use_cache Whether caching is active.
		 * @param \WP_Post $post      The resolved post object.
		 */
		$use_cache = (bool) apply_filters(
			'page_to_md_use_cache',
			! is_user_logged_in(),
			$post
		);

		$markdown = $use_cache ? $this->cache->get( $post->ID ) : false;

		if ( false === $markdown ) {
			// Cache miss or cache bypassed — convert to Markdown.
			$markdown = $this->converter->convert( $post );

			if ( $use_cache ) {
				$this->cache->set( $post->ID, $markdown );
			}
		}

		// --------------------------------------------------------
		// 4. Send the Markdown response.
		// --------------------------------------------------------
		$this->send_response( $markdown, $post );
	}

	/**
	 * Attempt to find a published post or page by its slug.
	 *
	 * First tries an exact slug match among allowed post types.
	 * Falls back to a path-based lookup for hierarchical types
	 * (e.g. pages with parent/child relationships).
	 *
	 * @param string $slug The sanitized URL slug.
	 * @return \WP_Post|null The found post, or null on failure.
	 */
	private function resolve_post( $slug ) {
		/**
		 * Filter the post types that can be served as Markdown.
		 *
		 * @param array $types Default: array( 'post', 'page' ).
		 */
		$allowed_types = (array) apply_filters(
			'page_to_md_allowed_post_types',
			$this->allowed_post_types
		);

		// --------------------------------------------------------
		// Primary: Use url_to_postid() which respects the site's
		// permalink structure (date-based, category-based, custom).
		// --------------------------------------------------------
		$url     = home_url( '/' . ltrim( $slug, '/' ) );
		$post_id = url_to_postid( $url );

		if ( ! $post_id ) {
			// Some permalink structures require a trailing slash.
			$post_id = url_to_postid( trailingslashit( $url ) );
		}

		if ( $post_id ) {
			$found = get_post( $post_id );

			if ( $found
				&& 'publish' === $found->post_status
				&& in_array( $found->post_type, $allowed_types, true )
			) {
				return $found;
			}
		}

		// --------------------------------------------------------
		// Fallback 1: get_page_by_path() for hierarchical types
		// (pages with parent/child slug paths).
		// --------------------------------------------------------
		foreach ( $allowed_types as $post_type ) {
			$found = get_page_by_path( $slug, OBJECT, $post_type );

			if ( $found && 'publish' === $found->post_status ) {
				return $found;
			}
		}

		// --------------------------------------------------------
		// Fallback 2: Query by the last segment of the slug
		// across all allowed types.
		// --------------------------------------------------------
		$query = new \WP_Query( array(
			'name'           => basename( $slug ),
			'post_type'      => $allowed_types,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true, // Skip counting for performance.
		) );

		if ( $query->have_posts() ) {
			return $query->posts[0];
		}

		return null;
	}

	/**
	 * Send the Markdown content as an HTTP response and terminate.
	 *
	 * @param string   $markdown The Markdown content.
	 * @param \WP_Post $post     The source post (used for headers).
	 * @return void
	 */
	private function send_response( $markdown, \WP_Post $post ) {
		// Set the correct Content-Type for Markdown.
		// RFC 7763 defines text/markdown as the official MIME type.
		header( 'Content-Type: text/markdown; charset=utf-8' );

		// Suggest a filename for clients that may download the file.
		header(
			'Content-Disposition: inline; filename="'
			. sanitize_file_name( $post->post_name ) . '.md"'
		);

		// Allow browsers/CDNs to cache the response for 1 hour.
		header( 'Cache-Control: public, max-age=3600' );

		// Set Last-Modified based on the post's modification date
		// so conditional requests (If-Modified-Since) can work.
		$modified = get_post_modified_time( 'D, d M Y H:i:s', true, $post );
		if ( $modified ) {
			header( 'Last-Modified: ' . $modified . ' GMT' );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown plain text output.
		echo $markdown;
		exit;
	}

	/**
	 * Send a 404 Not Found response and terminate.
	 *
	 * Uses WordPress' own 404 handling for consistency, then
	 * returns a plain-text Markdown-style error message.
	 *
	 * @return void
	 */
	private function send_404() {
		global $wp_query;

		if ( $wp_query ) {
			$wp_query->set_404();
		}

		status_header( 404 );
		nocache_headers();
		header( 'Content-Type: text/markdown; charset=utf-8' );

		/* translators: Markdown 404 heading shown when a .md URL does not match any published post. */
		$title = __( '404 — Not Found', 'page-to-md' );
		/* translators: Markdown 404 body text. */
		$message = __( 'The requested page or post does not exist.', 'page-to-md' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text Markdown output.
		echo "# {$title}\n\n{$message}\n";
		exit;
	}

	/**
	 * Send a 403 Forbidden response for password-protected posts
	 * and terminate.
	 *
	 * @return void
	 */
	private function send_password_required() {
		status_header( 403 );
		nocache_headers();
		header( 'Content-Type: text/markdown; charset=utf-8' );

		/* translators: Markdown heading shown when a password-protected post is requested via .md URL. */
		$title = __( '403 — Forbidden', 'page-to-md' );
		/* translators: Markdown body text for password-protected posts. */
		$message = __( 'This content is password-protected and cannot be accessed in Markdown format.', 'page-to-md' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text Markdown output.
		echo "# {$title}\n\n{$message}\n";
		exit;
	}
}
