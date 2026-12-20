<?php
/**
 * Expose Rank Math SEO post meta on the WordPress REST API.
 *
 * Rank Math stores focus keyword and meta description as ordinary post meta
 * but does not register those keys for /wp/v2. REST clients (application
 * passwords, MCP connectors) can then read and write them via the post/page
 * `meta` object without going through Rank Math's own admin routes.
 *
 * Organization / FAQPage JSON-LD is not registered here; includes/schema.php
 * injects those nodes into `rank_math/json_ld` (and prints a fallback graph
 * when Rank Math skips a view). Fallback meta descriptions live in
 * includes/meta.php. /llms.txt is served from includes/llms.php.
 *
 * VideoObject for the Managed Service YouTube demo is not registered here.
 * Rank Math Pro auto-detects YouTube iframes from post_content (and, with
 * Autodetect Video, from `rank_math/video/parser_content`) then stores
 * `rank_math_schema_VideoObject` post meta. The service page body is only a
 * `core/pattern` reference, so includes/video.php injects a complete
 * VideoObject into `rank_math/json_ld` on `/service/` only and replaces any
 * auto-generated copy of that video on that page instead of printing a second
 * JSON-LD script. Blog posts that embed the same YouTube id are left alone.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', 'forgedseo_core_register_rank_math_rest_meta');

/**
 * Meta keys Rank Math reads for focus keyword and meta description.
 *
 * @return string[]
 */
function forgedseo_core_rank_math_rest_meta_keys()
{
    return array(
        'rank_math_focus_keyword',
        'rank_math_description',
    );
}

/**
 * Post types that expose Rank Math REST meta.
 *
 * @return string[]
 */
function forgedseo_core_rank_math_rest_meta_post_types()
{
    return array('post', 'page');
}

/**
 * Register Rank Math meta keys as REST-visible string fields.
 *
 * Hooked on rest_api_init (not init) so registration applies only on REST
 * requests. Rank Math's metabox and Gutenberg saves still use
 * update_post_meta on these same keys; we do not replace Rank Math's
 * sanitization on non-REST admin loads.
 *
 * @return void
 */
function forgedseo_core_register_rank_math_rest_meta()
{
    $args = array(
        'show_in_rest'  => true,
        'single'        => true,
        'type'          => 'string',
        'auth_callback' => 'forgedseo_core_rank_math_rest_meta_auth',
    );

    foreach (forgedseo_core_rank_math_rest_meta_post_types() as $type) {
        foreach (forgedseo_core_rank_math_rest_meta_keys() as $key) {
            register_post_meta($type, $key, $args);
        }
    }
}

/**
 * Whether the current user may write Rank Math REST meta.
 *
 * @return bool
 */
function forgedseo_core_rank_math_rest_meta_auth()
{
    return current_user_can('edit_posts') || current_user_can('edit_pages');
}
