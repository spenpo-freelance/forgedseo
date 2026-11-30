<?php
/**
 * Managed Service product-demo video: embed metadata and VideoObject JSON-LD.
 *
 * The YouTube player lives in the `forgedseo/page-service` pattern (not in
 * post_content), so Rank Math Pro auto-detect will not see it on save unless
 * we append the embed URL via `rank_math/video/parser_content`. Front-end
 * schema is injected into Rank Math's `rank_math/json_ld` graph on `/service/`
 * only, replacing any auto-generated VideoObject for this video on that page so
 * it does not emit a duplicate. Posts that embed the same YouTube id are not
 * touched. When Rank Math is absent (Playground / AIOSEO only), a single
 * JSON-LD script is printed on wp_head of `/service/`.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('rank_math/json_ld', 'forgedseo_core_rank_math_demo_video_json_ld', 99, 2);
add_filter('rank_math/video/parser_content', 'forgedseo_core_rank_math_demo_video_parser_content', 10, 2);
add_action('wp_head', 'forgedseo_core_print_demo_video_jsonld', 99);

/**
 * Canonical product-demo YouTube video.
 *
 * @return array{
 *   id: string,
 *   name: string,
 *   description: string,
 *   watch_url: string,
 *   embed_url: string,
 *   upload_date: string,
 *   duration: string,
 *   duration_seconds: int,
 *   thumbnails: string[],
 *   author_name: string,
 *   author_url: string
 * }
 */
function forgedseo_core_demo_video()
{
    $id = 'c58NZf8O_pg';

    return array(
        'id'               => $id,
        'name'             => 'Turn a Company Knowledge Base into SEO Content in Minutes',
        'description'      => 'Watch the ForgedSEO engine turn a company knowledge base into search-ready WordPress posts — the same pipeline behind Managed Service.',
        'watch_url'        => 'https://www.youtube.com/watch?v=' . $id,
        'embed_url'        => 'https://www.youtube.com/embed/' . $id,
        'upload_date'      => '2026-11-27T11:00:29Z',
        'duration'         => 'PT12M54S',
        'duration_seconds' => 774,
        'thumbnails'       => array(
            'https://i.ytimg.com/vi/' . $id . '/maxresdefault.jpg',
            'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
        ),
        'author_name'      => 'Spencer Pope',
        'author_url'       => 'https://www.youtube.com/@spenpo',
    );
}

/**
 * Home URL with trailing slash for schema @id values.
 *
 * @return string
 */
function forgedseo_core_demo_video_home_url()
{
    if (function_exists('home_url') && function_exists('trailingslashit')) {
        return trailingslashit(home_url());
    }

    return 'https://forgedseo.com/';
}

/**
 * VideoObject node for the Managed Service demo.
 *
 * @return array<string, mixed>
 */
function forgedseo_core_demo_video_object()
{
    $video = forgedseo_core_demo_video();
    $home = forgedseo_core_demo_video_home_url();

    $logo = array(
        '@type'  => 'ImageObject',
        'url'    => function_exists('forgedseo_core_organization_logo_url')
            ? forgedseo_core_organization_logo_url()
            : 'https://forgedseo.com/wp-content/uploads/2026/03/forged-seo-s-logo-dim-1.png',
        'width'  => function_exists('forgedseo_core_organization_logo_width')
            ? forgedseo_core_organization_logo_width()
            : 510,
        'height' => function_exists('forgedseo_core_organization_logo_height')
            ? forgedseo_core_organization_logo_height()
            : 509,
    );

    return array(
        '@type'         => 'VideoObject',
        '@id'           => $home . 'service/#demo-video',
        'name'          => $video['name'],
        'description'   => $video['description'],
        'thumbnailUrl'  => $video['thumbnails'],
        'uploadDate'    => $video['upload_date'],
        'duration'      => $video['duration'],
        'embedUrl'      => $video['embed_url'],
        'contentUrl'    => $video['watch_url'],
        'publisher'     => array(
            '@type' => 'Organization',
            'name'  => 'ForgedSEO',
            'url'   => $home,
            'logo'  => $logo,
        ),
        'author'        => array(
            '@type' => 'Person',
            'name'  => $video['author_name'],
            'url'   => $video['author_url'],
        ),
    );
}

/**
 * Whether this post is the Managed Service page that owns the product demo.
 *
 * Pages only. Matches `/service/` (covers an expanded pattern in the editor)
 * and/or a `forgedseo/page-service` pattern reference. A blog post that embeds
 * the same YouTube id is not a match.
 *
 * @param WP_Post|null $post
 * @return bool
 */
function forgedseo_core_post_embeds_demo_video($post = null)
{
    if (!$post instanceof WP_Post || $post->post_type !== 'page') {
        return false;
    }

    if ($post->post_name === 'service') {
        return true;
    }

    return strpos((string) $post->post_content, 'forgedseo/page-service') !== false;
}

/**
 * Front-end view is the Managed Service page that owns the product demo.
 *
 * @return bool
 */
function forgedseo_core_page_embeds_demo_video()
{
    if (!function_exists('is_page') || !is_page()) {
        return false;
    }

    $post = get_queried_object();

    return forgedseo_core_post_embeds_demo_video($post instanceof WP_Post ? $post : null);
}

/**
 * Remember that Rank Math already consumed our VideoObject for this request.
 *
 * @param bool|null $set
 * @return bool
 */
function forgedseo_core_demo_video_schema_via_rank_math($set = null)
{
    static $via_rank_math = false;
    if ($set === true) {
        $via_rank_math = true;
    }

    return $via_rank_math;
}

/**
 * @param mixed  $node
 * @param string $type
 * @return bool
 */
function forgedseo_core_schema_node_is_type($node, $type)
{
    if (!is_array($node) || !isset($node['@type'])) {
        return false;
    }

    $types = $node['@type'];
    if (is_string($types)) {
        return $types === $type;
    }

    return is_array($types) && in_array($type, $types, true);
}

/**
 * @param mixed $node
 * @return bool
 */
function forgedseo_core_schema_mentions_demo_video($node)
{
    $video = forgedseo_core_demo_video();
    $blob = function_exists('wp_json_encode') ? wp_json_encode($node) : json_encode($node);

    return is_string($blob) && strpos($blob, $video['id']) !== false;
}

/**
 * Swap a nested VideoObject for this demo with an @id reference.
 *
 * @param array<string, mixed> $node
 * @param string               $id
 * @return array<string, mixed>
 */
function forgedseo_core_schema_reference_demo_video($node, $id)
{
    if (!isset($node['video'])) {
        return $node;
    }

    $video = $node['video'];
    $ref = array('@id' => $id);

    if (is_array($video) && isset($video['@type'])) {
        if (forgedseo_core_schema_node_is_type($video, 'VideoObject') && forgedseo_core_schema_mentions_demo_video($video)) {
            $node['video'] = $ref;
        }

        return $node;
    }

    if (!is_array($video)) {
        return $node;
    }

    foreach ($video as $index => $item) {
        if (is_array($item) && forgedseo_core_schema_node_is_type($item, 'VideoObject') && forgedseo_core_schema_mentions_demo_video($item)) {
            $video[$index] = $ref;
        }
    }
    $node['video'] = $video;

    return $node;
}

/**
 * Inject the demo VideoObject into Rank Math's graph; drop Rank Math copies of it.
 *
 * @param array  $data
 * @param object $jsonld
 * @return array
 */
function forgedseo_core_rank_math_demo_video_json_ld($data, $jsonld)
{
    if (!is_array($data) || !forgedseo_core_page_embeds_demo_video()) {
        return $data;
    }

    $object = forgedseo_core_demo_video_object();
    $id = $object['@id'];

    foreach ($data as $key => $node) {
        if (!is_array($node)) {
            continue;
        }

        if (forgedseo_core_schema_node_is_type($node, 'VideoObject') && forgedseo_core_schema_mentions_demo_video($node)) {
            unset($data[$key]);
            continue;
        }

        $data[$key] = forgedseo_core_schema_reference_demo_video($node, $id);
    }

    $page_types = array('WebPage', 'AboutPage', 'CollectionPage', 'ProfilePage', 'ItemPage', 'FAQPage');
    foreach ($data as $key => $node) {
        if (!is_array($node)) {
            continue;
        }
        foreach ($page_types as $type) {
            if (!forgedseo_core_schema_node_is_type($node, $type)) {
                continue;
            }
            if (empty($node['video'])) {
                $node['video'] = array('@id' => $id);
                $data[$key] = $node;
            }
            break;
        }
    }

    $data['VideoObject'] = $object;
    forgedseo_core_demo_video_schema_via_rank_math(true);

    return $data;
}

/**
 * Give Rank Math's (Pro) video parser the embed URL on the Managed Service page
 * even when post_content is a pattern ref. Other posts are unchanged.
 *
 * @param string  $content
 * @param WP_Post $post
 * @return string
 */
function forgedseo_core_rank_math_demo_video_parser_content($content, $post)
{
    if (!forgedseo_core_post_embeds_demo_video($post instanceof WP_Post ? $post : null)) {
        return $content;
    }

    $video = forgedseo_core_demo_video();
    if (strpos((string) $content, $video['id']) !== false) {
        return $content;
    }

    return rtrim((string) $content) . "\n" . '<iframe src="' . esc_url($video['embed_url']) . '"></iframe>';
}

/**
 * Print VideoObject JSON-LD when Rank Math is not emitting the graph.
 *
 * @return void
 */
function forgedseo_core_print_demo_video_jsonld()
{
    if (forgedseo_core_demo_video_schema_via_rank_math()) {
        return;
    }

    if (!forgedseo_core_page_embeds_demo_video()) {
        return;
    }

    $graph = array_merge(
        array('@context' => 'https://schema.org'),
        forgedseo_core_demo_video_object()
    );

    $json = function_exists('wp_json_encode')
        ? wp_json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        : json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

    if (!is_string($json) || $json === '') {
        return;
    }

    echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON-LD object.
}
