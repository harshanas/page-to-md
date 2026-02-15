=== Page to MD ===
Contributors: harshanas
Tags: markdown, export, content, api, md
Requires at least: 5.0
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically serves Markdown versions of all pages and posts. Append .md to any post/page URL to get its Markdown representation.

== Description ==

**Page to MD** lets you access any WordPress page or post as clean Markdown by simply appending `.md` to its URL.

For example, if your post lives at `https://example.com/hello-world`, visiting `https://example.com/hello-world.md` will return a Markdown version complete with YAML front-matter metadata.

= Features =

* **Zero configuration** — activate the plugin and every public post/page instantly gets a `.md` endpoint.
* **YAML front-matter** — each Markdown response includes title, date, author, and excerpt metadata.
* **Built-in caching** — converted Markdown is cached using the WordPress Transients API and automatically invalidated when a post is updated.
* **Hierarchical pages** — supports parent/child page structures (e.g. `parent/child.md`).
* **Password-protected posts** — returns a 403 response instead of leaking protected content.
* **Proper HTTP headers** — serves `text/markdown` content type, `Last-Modified`, and `Cache-Control` headers.
* **Developer-friendly** — multiple filters available to customise post types, cache TTL, cache keys, and more.

= Use Cases =

* Feed your WordPress content into static site generators or documentation tools.
* Provide a machine-readable Markdown API for your content.
* Enable AI tools and LLMs to consume your content in a clean text format.
* Back up or migrate content in Markdown format.

= Filters =

* `page_to_md_allowed_post_types` — control which post types can be served as Markdown (default: `post`, `page`).
* `page_to_md_cache_ttl` — adjust the cache lifetime in seconds (default: 1 hour).
* `page_to_md_cache_key_parts` — add custom components to the cache key (e.g. user role).
* `page_to_md_use_cache` — enable or disable caching per request.

== Installation ==

1. Upload the `page-to-md` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress plugin screen.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. That's it! Append `.md` to any post or page URL to get the Markdown version.

= Requirements =

* WordPress 5.0 or higher.
* PHP 7.4 or higher.

== Frequently Asked Questions ==

= How do I access the Markdown version of a post? =

Simply add `.md` to the end of any post or page URL. For example:
`https://example.com/my-post.md`

= Does it work with custom post types? =

By default, only `post` and `page` types are supported. You can add custom post types using the `page_to_md_allowed_post_types` filter:

`add_filter( 'page_to_md_allowed_post_types', function ( $types ) {
    $types[] = 'product';
    return $types;
} );`

= Does it work with hierarchical (nested) pages? =

Yes. If your page URL is `https://example.com/parent/child`, the Markdown URL is `https://example.com/parent/child.md`.

= Are password-protected posts accessible? =

No. Password-protected posts return a `403 Forbidden` response when accessed via the `.md` endpoint.

= Can I change the cache duration? =

Yes. Use the `page_to_md_cache_ttl` filter:

`add_filter( 'page_to_md_cache_ttl', function ( $ttl, $post_id ) {
    return 2 * HOUR_IN_SECONDS;
}, 10, 2 );`

= Is the cache automatically cleared when I update a post? =

Yes. The cache is invalidated whenever a post is saved, updated, or trashed.

= Do I need to flush permalinks after activation? =

No. The plugin automatically flushes rewrite rules on activation.

== Screenshots ==

1. Example Markdown output with YAML front-matter for a blog post.

== Changelog ==

= 1.0.0 =
* Initial release.
* Markdown endpoint for posts and pages via `.md` URL suffix.
* YAML front-matter with title, date, author, and excerpt.
* Transient-based caching with automatic invalidation.
* Support for hierarchical page slugs.
* Password-protected post handling.
* Developer filters for post types, cache TTL, cache keys, and cache toggling.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
