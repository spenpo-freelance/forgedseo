<?php
/**
 * Fallback Rank Math / AIOSEO meta descriptions for views the plugins leave blank.
 *
 * Production scan (2026-12-20): terms, privacy-policy, and three category
 * archives had no meta description. Marketing pages that already have Rank Math
 * descriptions are not overwritten. Seeds empty `rank_math_description` post/
 * term meta when the matching content exists so wp-admin shows the same copy.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'forgedseo_core_rank_math_maybe_seed_descriptions', 30);
add_filter('rank_math/frontend/description', 'forgedseo_core_filter_meta_description');
add_filter('aioseo_description', 'forgedseo_core_filter_meta_description');
add_action('wp_head', 'forgedseo_core_print_fallback_meta_description', 20);

/**
 * Option that records the last Rank Math description seed.
 *
 * @return string
 */
function forgedseo_core_rank_math_meta_option()
{
    return 'forgedseo_core_rank_math_meta';
}

/**
 * Page slug => meta description. Grounded in plugin legal / marketing copy.
 *
 * @return array<string, string>
 */
function forgedseo_core_page_meta_descriptions()
{
    $home = 'ForgedSEO is the agentic content engine for teams that need search authority without an in-house SEO army. Managed service or Enterprise PaaS.';
    if (function_exists('forgedseo_core_homepage_seo_fields')) {
        $fields = forgedseo_core_homepage_seo_fields();
        if (!empty($fields['description'])) {
            $home = (string) $fields['description'];
        }
    }

    return array(
        'home'           => $home,
        'about'          => $home,
        'service'        => "Managed ForgedSEO \u{2014} we run research, content, and publishing so your search authority compounds.",
        'enterprise'     => "Enterprise PaaS \u{2014} orchestrate keyword campaigns on ForgedSEO\u{2019}s agentic platform.",
        'blog'           => 'Insights and playbooks from the ForgedSEO agentic content engine — managed service, Enterprise PaaS, and turning a knowledge base into SEO posts.',
        'terms'          => 'Terms that govern forgedseo.com and the ForgedSEO Managed Service and Enterprise PaaS, including billing, cancellation, and content ownership.',
        'privacy-policy' => 'How ForgedSEO collects and uses contact, billing, usage, and service information when you visit forgedseo.com, contact us, or start a subscription.',
    );
}

/**
 * Category slug => meta description. Grounded in existing page/blog positioning.
 *
 * @return array<string, string>
 */
function forgedseo_core_category_meta_descriptions()
{
    return array(
        'managed-service'              => 'Playbooks and notes on ForgedSEO Managed Service: research, content cadence, and WordPress publishing that compounds search authority.',
        'enterprise-paas'              => 'Playbooks for teams running ForgedSEO Enterprise PaaS: the agentic content engine orchestrated from your own Command Center.',
        'knowledge-base-to-seo-content'=> 'Guides to turning a company knowledge base into accurate, interlinked SEO posts with the ForgedSEO agentic pipeline.',
    );
}

/**
 * Meta description for the current view when Rank Math / AIOSEO left it empty.
 *
 * @return string
 */
function forgedseo_core_current_fallback_meta_description()
{
    $pages = forgedseo_core_page_meta_descriptions();

    if (function_exists('is_front_page') && is_front_page()) {
        return $pages['home'];
    }

    if (function_exists('is_home') && is_home()) {
        return $pages['blog'];
    }

    if (function_exists('is_page') && is_page()) {
        $post = function_exists('get_queried_object') ? get_queried_object() : null;
        $slug = ($post && isset($post->post_name)) ? (string) $post->post_name : '';
        if ($slug !== '' && isset($pages[$slug])) {
            return $pages[$slug];
        }
    }

    if (function_exists('is_category') && is_category()) {
        $term = function_exists('get_queried_object') ? get_queried_object() : null;
        $slug = ($term && isset($term->slug)) ? (string) $term->slug : '';
        $cats = forgedseo_core_category_meta_descriptions();
        if ($slug !== '' && isset($cats[$slug])) {
            return $cats[$slug];
        }
    }

    return '';
}

/**
 * Fill empty Rank Math descriptions so they show in wp-admin after rsync.
 *
 * Never overwrites a non-empty Rank Math value.
 *
 * @return void
 */
function forgedseo_core_rank_math_maybe_seed_descriptions()
{
    $done = (string) get_option(forgedseo_core_rank_math_meta_option(), '');
    if (version_compare($done, '1', '>=')) {
        return;
    }

    $ok = true;
    foreach (forgedseo_core_page_meta_descriptions() as $slug => $description) {
        if (!function_exists('get_page_by_path')) {
            $ok = false;
            break;
        }
        $post = get_page_by_path($slug, OBJECT, 'page');
        if (!$post || empty($post->ID)) {
            continue;
        }
        $existing = get_post_meta((int) $post->ID, 'rank_math_description', true);
        if (is_string($existing) && trim($existing) !== '') {
            continue;
        }
        if (!update_post_meta((int) $post->ID, 'rank_math_description', $description)) {
            $current = get_post_meta((int) $post->ID, 'rank_math_description', true);
            if ((string) $current !== $description) {
                $ok = false;
            }
        }
    }

    if (function_exists('get_term_by') && function_exists('get_term_meta') && function_exists('update_term_meta')) {
        foreach (forgedseo_core_category_meta_descriptions() as $slug => $description) {
            $term = get_term_by('slug', $slug, 'category');
            if (!$term || empty($term->term_id)) {
                continue;
            }
            $existing = get_term_meta((int) $term->term_id, 'rank_math_description', true);
            if (is_string($existing) && trim($existing) !== '') {
                continue;
            }
            if (!update_term_meta((int) $term->term_id, 'rank_math_description', $description)) {
                $current = get_term_meta((int) $term->term_id, 'rank_math_description', true);
                if ((string) $current !== $description) {
                    $ok = false;
                }
            }
        }
    }

    if ($ok) {
        update_option(forgedseo_core_rank_math_meta_option(), '1', true);
    }
}

/**
 * @param string $description
 * @return string
 */
/**
 * Description already handed to Rank Math / AIOSEO on this request.
 *
 * @param string|null $set
 * @return string
 */
function forgedseo_core_resolved_meta_description($set = null)
{
    static $resolved = '';
    if (is_string($set) && trim($set) !== '') {
        $resolved = trim($set);
    }

    return $resolved;
}

/**
 * @param string $description
 * @return string
 */
function forgedseo_core_filter_meta_description($description)
{
    if (is_string($description) && trim($description) !== '') {
        forgedseo_core_resolved_meta_description($description);

        return $description;
    }

    $fallback = forgedseo_core_current_fallback_meta_description();
    if ($fallback !== '') {
        forgedseo_core_resolved_meta_description($fallback);

        return $fallback;
    }

    return $description;
}

/**
 * Print a meta description when Rank Math / AIOSEO did not consume the filter.
 *
 * @return void
 */
function forgedseo_core_print_fallback_meta_description()
{
    if (forgedseo_core_resolved_meta_description() !== '') {
        return;
    }

    $description = forgedseo_core_current_fallback_meta_description();
    if ($description === '') {
        return;
    }

    forgedseo_core_resolved_meta_description($description);
    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
}
