<?php
/**
 * Organization + FAQPage JSON-LD, injected into Rank Math (and AIOSEO) graphs.
 *
 * Rank Math already emits a `rank-math-schema` graph on some views (Home, Blog,
 * categories, and `/service/` once VideoObject is injected) and skips others
 * (About, Enterprise, Privacy, Terms). This file:
 *
 * - Enriches any Organization / ProfessionalService node with the square brand
 *   logo, contactPoint, and sameAs URLs that exist in plugin copy.
 * - Adds a FAQPage node only when the current template renders a visible FAQ.
 * - Prints a fallback graph on wp_head when neither Rank Math nor AIOSEO
 *   consumed the filter, so pages Rank Math leaves blank still have JSON-LD.
 *
 * Does not invent social profiles, street addresses, or opening hours.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('rank_math/json_ld', 'forgedseo_core_rank_math_schema_json_ld', 100, 2);
add_action('wp_head', 'forgedseo_core_print_schema_jsonld', 999);

/**
 * Official profiles that already appear in plugin copy (YouTube demo channel).
 *
 * @return string[]
 */
function forgedseo_core_organization_same_as()
{
    $urls = array();
    if (function_exists('forgedseo_core_demo_video')) {
        $video = forgedseo_core_demo_video();
        if (!empty($video['author_url'])) {
            $urls[] = (string) $video['author_url'];
        }
    } else {
        $urls[] = 'https://www.youtube.com/@spenpo';
    }

    $urls = array_values(array_unique(array_filter($urls)));

    return $urls;
}

/**
 * Trailing-slash site URL for schema @id values.
 *
 * @return string
 */
function forgedseo_core_schema_home_url()
{
    if (function_exists('home_url') && function_exists('trailingslashit')) {
        return trailingslashit(home_url('/'));
    }

    return 'https://forgedseo.com/';
}

/**
 * Canonical URL of the current public view.
 *
 * @return string
 */
function forgedseo_core_schema_current_url()
{
    if (function_exists('is_front_page') && is_front_page()) {
        return forgedseo_core_schema_home_url();
    }

    if (function_exists('is_home') && is_home() && function_exists('get_permalink') && function_exists('get_option')) {
        $page_id = (int) get_option('page_for_posts');
        if ($page_id > 0) {
            $link = get_permalink($page_id);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }
    }

    $is_singular = (function_exists('is_singular') && is_singular())
        || (function_exists('is_page') && is_page());
    if ($is_singular && function_exists('get_permalink')) {
        $link = get_permalink();
        if (is_string($link) && $link !== '') {
            return $link;
        }
    }

    if (function_exists('is_category') && is_category() && function_exists('get_term_link')) {
        $term = function_exists('get_queried_object') ? get_queried_object() : null;
        if ($term) {
            $link = get_term_link($term);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }
    }

    return forgedseo_core_schema_home_url();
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
 * Organization or a Rank Math ProfessionalService Knowledge Graph node.
 *
 * @param mixed $item
 * @return bool
 */
function forgedseo_core_schema_item_is_organization($item)
{
    if (!is_array($item)) {
        return false;
    }

    if (forgedseo_core_schema_node_is_type($item, 'Organization')
        || forgedseo_core_schema_node_is_type($item, 'ProfessionalService')
    ) {
        return true;
    }

    if (function_exists('forgedseo_core_aioseo_graph_item_is_organization')) {
        return forgedseo_core_aioseo_graph_item_is_organization($item);
    }

    return false;
}

/**
 * Whether a graph array is a JSON list (0..n) rather than Rank Math's keyed map.
 *
 * @param array $graph
 * @return bool
 */
function forgedseo_core_schema_graph_is_list($graph)
{
    // Empty graphs are treated as keyed maps so Rank Math's json_ld filter
    // (which starts as []) receives 'organization' / 'FAQPage' keys. AIOSEO
    // lists are non-empty numeric arrays and stay lists.
    if ($graph === array()) {
        return false;
    }

    $keys = array_keys($graph);

    return $keys === range(0, count($graph) - 1);
}

/**
 * Complete Organization node (logo, contactPoint, sameAs when grounded).
 *
 * @param string $base_url
 * @return array<string, mixed>
 */
function forgedseo_core_organization_node($base_url = '')
{
    $home = is_string($base_url) && $base_url !== '' ? $base_url : forgedseo_core_schema_home_url();
    if (substr($home, -1) !== '/') {
        $home .= '/';
    }

    $logo = function_exists('forgedseo_core_organization_logo_image_object')
        ? forgedseo_core_organization_logo_image_object($home)
        : array(
            '@type'  => 'ImageObject',
            '@id'    => $home . '#logo',
            'url'    => 'https://forgedseo.com/wp-content/uploads/2026/03/forged-seo-s-logo-dim-1.png',
            'width'  => 510,
            'height' => 509,
        );

    // Rank Math already uses #logo; keep that @id so existing image refs resolve.
    if (empty($logo['@id']) || substr((string) $logo['@id'], -18) === '#organizationLogo') {
        $logo['@id'] = $home . '#logo';
    }

    $description = 'ForgedSEO is the agentic content engine for teams that need search authority without an in-house SEO army. Managed service or Enterprise PaaS.';
    if (function_exists('forgedseo_core_homepage_seo_fields')) {
        $fields = forgedseo_core_homepage_seo_fields();
        if (!empty($fields['description'])) {
            $description = (string) $fields['description'];
        }
    }

    $node = array(
        '@type'        => 'Organization',
        '@id'          => $home . '#organization',
        'name'         => 'ForgedSEO',
        'url'          => rtrim($home, '/'),
        'email'        => function_exists('forgedseo_core_organization_email')
            ? forgedseo_core_organization_email()
            : 'forgedseo@spenpo.com',
        'description'  => $description,
        'logo'         => $logo,
        'image'        => array('@id' => $logo['@id']),
        'contactPoint' => function_exists('forgedseo_core_organization_contact_point')
            ? forgedseo_core_organization_contact_point()
            : array(
                '@type'       => 'ContactPoint',
                'email'       => 'forgedseo@spenpo.com',
                'contactType' => 'customer support',
            ),
    );

    $same = forgedseo_core_organization_same_as();
    if ($same !== array()) {
        $node['sameAs'] = $same;
    }

    return $node;
}

/**
 * Overlay grounded Organization fields onto a Rank Math / AIOSEO node.
 *
 * Preserves @id and extra Rank Math fields (inLanguage, caption, …). Drops
 * openingHours — Rank Math fills weekday hours that are not in site copy.
 *
 * @param array<string, mixed> $item
 * @return array<string, mixed>
 */
function forgedseo_core_schema_enrich_organization_node($item)
{
    $base = forgedseo_core_schema_home_url();
    if (!empty($item['@id']) && is_string($item['@id']) && substr($item['@id'], -13) === '#organization') {
        $base = substr($item['@id'], 0, -13);
        if ($base === '') {
            $base = forgedseo_core_schema_home_url();
        }
    }

    $complete = forgedseo_core_organization_node($base);

    $types = isset($item['@type']) ? $item['@type'] : 'Organization';
    if (is_string($types)) {
        $types = array($types);
    }
    if (!is_array($types)) {
        $types = array('Organization');
    }
    if (!in_array('Organization', $types, true)) {
        $types[] = 'Organization';
    }
    $item['@type'] = count($types) === 1 ? $types[0] : array_values($types);

    if (empty($item['@id'])) {
        $item['@id'] = $complete['@id'];
    }
    if (empty($item['name'])) {
        $item['name'] = $complete['name'];
    }
    if (empty($item['url'])) {
        $item['url'] = $complete['url'];
    }
    if (empty($item['email'])) {
        $item['email'] = $complete['email'];
    }
    if (empty($item['description'])) {
        $item['description'] = $complete['description'];
    }

    $logo = $complete['logo'];
    if (isset($item['logo']) && is_array($item['logo']) && !empty($item['logo']['@id'])) {
        $logo['@id'] = $item['logo']['@id'];
    }
    $item['logo'] = $logo;
    $item['image'] = array('@id' => $logo['@id']);
    $item['contactPoint'] = $complete['contactPoint'];

    if (!empty($complete['sameAs'])) {
        $item['sameAs'] = $complete['sameAs'];
    }

    // Not grounded in plugin copy (Rank Math Local SEO default).
    unset($item['openingHours']);

    return $item;
}

/**
 * FAQPage node for the current view, or null when there is no visible FAQ.
 *
 * @param array<int, array{0:string,1:string}>|null $items
 * @param string                                    $page_url
 * @return array<string, mixed>|null
 */
function forgedseo_core_faqpage_node($items = null, $page_url = '')
{
    if ($items === null) {
        $items = function_exists('forgedseo_core_current_faq_items')
            ? forgedseo_core_current_faq_items()
            : array();
    }
    if (!is_array($items) || $items === array()) {
        return null;
    }

    $url = is_string($page_url) && $page_url !== '' ? $page_url : forgedseo_core_schema_current_url();
    $entities = array();
    foreach ($items as $item) {
        if (!is_array($item) || count($item) < 2) {
            continue;
        }
        $question = function_exists('forgedseo_core_faq_plain_text')
            ? forgedseo_core_faq_plain_text($item[0])
            : trim(strip_tags((string) $item[0]));
        $answer = function_exists('forgedseo_core_faq_plain_text')
            ? forgedseo_core_faq_plain_text($item[1])
            : trim(strip_tags((string) $item[1]));
        if ($question === '' || $answer === '') {
            continue;
        }
        $entities[] = array(
            '@type'          => 'Question',
            'name'           => $question,
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text'  => $answer,
            ),
        );
    }

    if ($entities === array()) {
        return null;
    }

    $home = forgedseo_core_schema_home_url();

    return array(
        '@type'      => 'FAQPage',
        '@id'        => $url . '#faq',
        'url'        => $url,
        'mainEntity' => $entities,
        'isPartOf'   => array('@id' => $url . '#webpage'),
        'about'      => array('@id' => $home . '#organization'),
    );
}

/**
 * Minimal WebPage node used when Rank Math/AIOSEO did not emit a graph.
 *
 * @param string $page_url
 * @return array<string, mixed>
 */
function forgedseo_core_webpage_node($page_url = '')
{
    $url = is_string($page_url) && $page_url !== '' ? $page_url : forgedseo_core_schema_current_url();
    $home = forgedseo_core_schema_home_url();
    $name = 'ForgedSEO';
    if (function_exists('wp_get_document_title')) {
        $title = wp_get_document_title();
        if (is_string($title) && $title !== '') {
            $name = $title;
        }
    }

    $node = array(
        '@type'     => 'WebPage',
        '@id'       => $url . '#webpage',
        'url'       => $url,
        'name'      => $name,
        'isPartOf'  => array('@id' => $home . '#website'),
        'about'     => array('@id' => $home . '#organization'),
        'publisher' => array('@id' => $home . '#organization'),
    );

    $faq = forgedseo_core_faqpage_node(null, $url);
    if ($faq !== null) {
        $node['hasPart'] = array('@id' => $faq['@id']);
    }

    return $node;
}

/**
 * Whether this request should emit public schema (not admin, feeds, lead pages).
 *
 * @return bool
 */
function forgedseo_core_schema_should_output()
{
    if (function_exists('is_admin') && is_admin()) {
        return false;
    }
    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
        return false;
    }
    if (function_exists('is_feed') && is_feed()) {
        return false;
    }
    if (function_exists('is_robots') && is_robots()) {
        return false;
    }
    if (function_exists('is_preview') && is_preview()) {
        return false;
    }
    if (function_exists('is_404') && is_404()) {
        return false;
    }
    if (function_exists('forgedseo_core_is_lead_page') && forgedseo_core_is_lead_page()) {
        return false;
    }
    if (function_exists('forgedseo_core_is_llms_txt_request') && forgedseo_core_is_llms_txt_request()) {
        return false;
    }

    return true;
}

/**
 * Remember that Rank Math or AIOSEO will print the graph for this request.
 *
 * @param bool|null $set
 * @return bool
 */
function forgedseo_core_schema_via_seo_plugin($set = null)
{
    static $via = false;
    if ($set === true) {
        $via = true;
    }

    return $via;
}

/**
 * Insert or replace a node in a graph (list or keyed map).
 *
 * @param array              $graph
 * @param string             $key
 * @param array<string,mixed> $node
 * @return array
 */
function forgedseo_core_schema_graph_put($graph, $key, $node)
{
    if (forgedseo_core_schema_graph_is_list($graph)) {
        foreach ($graph as $index => $item) {
            if (is_array($item) && !empty($item['@id']) && isset($node['@id']) && $item['@id'] === $node['@id']) {
                $graph[$index] = $node;

                return $graph;
            }
        }
        $graph[] = $node;

        return $graph;
    }

    $graph[$key] = $node;

    return $graph;
}

/**
 * Enrich a Rank Math keyed graph or AIOSEO list with Organization + FAQPage.
 *
 * @param array $graph
 * @return array
 */
function forgedseo_core_schema_enrich_graph($graph)
{
    if (!is_array($graph)) {
        return $graph;
    }

    $found_org = false;
    foreach ($graph as $key => $item) {
        if (!is_array($item) || !forgedseo_core_schema_item_is_organization($item)) {
            continue;
        }
        $graph[$key] = forgedseo_core_schema_enrich_organization_node($item);
        $found_org = true;
    }

    if (!$found_org) {
        $graph = forgedseo_core_schema_graph_put($graph, 'organization', forgedseo_core_organization_node());
    }

    $faq = forgedseo_core_faqpage_node();
    if ($faq === null) {
        return $graph;
    }

    foreach ($graph as $item) {
        if (is_array($item) && forgedseo_core_schema_node_is_type($item, 'FAQPage')) {
            return $graph;
        }
    }

    $page_types = array('WebPage', 'AboutPage', 'CollectionPage', 'ProfilePage', 'ItemPage');
    foreach ($graph as $key => $item) {
        if (!is_array($item)) {
            continue;
        }
        foreach ($page_types as $type) {
            if (!forgedseo_core_schema_node_is_type($item, $type)) {
                continue;
            }
            if (empty($item['hasPart'])) {
                $item['hasPart'] = array('@id' => $faq['@id']);
                $graph[$key] = $item;
            }
            break;
        }
    }

    return forgedseo_core_schema_graph_put($graph, 'FAQPage', $faq);
}

/**
 * Inject Organization + FAQPage into Rank Math's graph.
 *
 * @param array  $data
 * @param object $jsonld
 * @return array
 */
function forgedseo_core_rank_math_schema_json_ld($data, $jsonld = null)
{
    unset($jsonld);

    if (!is_array($data) || !forgedseo_core_schema_should_output()) {
        return $data;
    }

    forgedseo_core_schema_via_seo_plugin(true);

    return forgedseo_core_schema_enrich_graph($data);
}

/**
 * Encode a JSON-LD payload.
 *
 * @param array<string, mixed> $payload
 * @return string
 */
function forgedseo_core_schema_json_encode($payload)
{
    $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;
    if (defined('JSON_HEX_AMP')) {
        $flags |= JSON_HEX_AMP;
    }

    $json = function_exists('wp_json_encode')
        ? wp_json_encode($payload, $flags)
        : json_encode($payload, $flags);

    return is_string($json) ? $json : '';
}

/**
 * Print Organization (+ WebPage + FAQPage) when Rank Math / AIOSEO did not.
 *
 * @return void
 */
function forgedseo_core_print_schema_jsonld()
{
    if (forgedseo_core_schema_via_seo_plugin()) {
        return;
    }
    if (!forgedseo_core_schema_should_output()) {
        return;
    }

    $url = forgedseo_core_schema_current_url();
    $graph = array(
        forgedseo_core_organization_node(),
        forgedseo_core_webpage_node($url),
    );
    $faq = forgedseo_core_faqpage_node(null, $url);
    if ($faq !== null) {
        $graph[] = $faq;
    }

    $json = forgedseo_core_schema_json_encode(
        array(
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        )
    );
    if ($json === '') {
        return;
    }

    echo '<script type="application/ld+json" class="forgedseo-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON-LD object.
}
