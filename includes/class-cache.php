<?php
/**
 * Caching layer for the Page to MD plugin.
 *
 * Uses the WordPress Transients API to store converted Markdown
 * output. Transients integrate with persistent object caches
 * (Memcached, Redis) when available, falling back to the
 * wp_options table otherwise.
 *
 * @package PageToMd
 */

namespace PageToMd;

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cache
 *
 * Provides get / set / delete operations for cached Markdown
 * and automatically invalidates the cache when a post is updated.
 */
class Cache {

	/**
	 * Prefix applied to all transient keys to avoid collisions.
	 *
	 * @var string
	 */
	const PREFIX = 'ptmd_';

	/**
	 * Default cache lifetime in seconds (1 hour).
	 *
	 * Filterable via the 'page_to_md_cache_ttl' hook.
	 *
	 * @var int
	 */
	const DEFAULT_TTL = HOUR_IN_SECONDS;

	/**
	 * Cache constructor.
	 *
	 * Registers the hooks that automatically bust the cache
	 * whenever a post or page is created, updated, or trashed.
	 */
	public function __construct() {
		// Invalidate cache on post save / update.
		add_action( 'save_post', array( $this, 'invalidate' ), 10, 1 );

		// Invalidate cache when a post moves to the trash.
		add_action( 'wp_trash_post', array( $this, 'invalidate' ), 10, 1 );
	}

	/**
	 * Retrieve cached Markdown for a given post ID.
	 *
	 * @param int $post_id The WordPress post ID.
	 * @return string|false The cached Markdown string, or false on miss.
	 */
	public function get( $post_id ) {
		return get_transient( $this->key( $post_id ) );
	}

	/**
	 * Store Markdown in the cache for a given post ID.
	 *
	 * @param int    $post_id  The WordPress post ID.
	 * @param string $markdown The Markdown content to cache.
	 * @return bool True if the value was set, false otherwise.
	 */
	public function set( $post_id, $markdown ) {
		/**
		 * Filter the cache TTL (time-to-live) in seconds.
		 *
		 * @param int $ttl     Cache lifetime in seconds.
		 * @param int $post_id The post ID being cached.
		 */
		$ttl = (int) apply_filters( 'page_to_md_cache_ttl', self::DEFAULT_TTL, $post_id );

		return set_transient( $this->key( $post_id ), $markdown, $ttl );
	}

	/**
	 * Delete the cached Markdown for a given post ID.
	 *
	 * Called automatically when the post is saved or trashed.
	 *
	 * @param int $post_id The WordPress post ID.
	 * @return bool True if the transient was deleted, false otherwise.
	 */
	public function invalidate( $post_id ) {
		return delete_transient( $this->key( $post_id ) );
	}

	/**
	 * Build the transient key for a given post ID.
	 *
	 * WordPress limits transient names to 172 characters; our
	 * key is always well within that limit.
	 *
	 * @param int $post_id The WordPress post ID.
	 * @return string The transient key.
	 */
	private function key( $post_id ) {
		/**
		 * Filter the cache key components.
		 *
		 * Add custom elements (e.g. user role) if your rendered
		 * content varies by factors beyond post ID and locale.
		 *
		 * @param array $parts   Associative array of key components.
		 * @param int   $post_id The post ID being cached.
		 */
		$parts = (array) apply_filters(
			'page_to_md_cache_key_parts',
			array(
				'post_id' => (int) $post_id,
				'locale'  => get_locale(),
			),
			$post_id
		);

		// Use a hash to keep the transient key short and uniform.
		return self::PREFIX . md5( wp_json_encode( $parts ) );
	}
}
