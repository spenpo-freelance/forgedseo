<?php
/**
 * Virtual Buttondown redirect pages and PDF attachment guard.
 *
 * `/check-your-inbox/` and `/your-templates/` are rewrite routes, not database
 * pages. Rsync deploys skip activation, so rewrites flush when the stored
 * version lags FORGEDSEO_CORE_VERSION. Neither URL is linked from nav, footer,
 * or sitemap; robots are noindex,nofollow.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'forgedseo_core_lead_register_rewrites', 10);
add_action('init', 'forgedseo_core_lead_maybe_flush', 20);
add_filter('query_vars', 'forgedseo_core_lead_query_vars');
add_filter('request', 'forgedseo_core_lead_request');
add_filter('pre_handle_404', 'forgedseo_core_lead_pre_handle_404', 10, 2);
add_filter('template_include', 'forgedseo_core_lead_template_include');
add_filter('redirect_canonical', 'forgedseo_core_lead_disable_canonical', 10, 2);
add_filter('body_class', 'forgedseo_core_lead_body_class');
add_filter('document_title_parts', 'forgedseo_core_lead_document_title');
add_filter('wp_robots', 'forgedseo_core_lead_wp_robots');
add_action('wp_head', 'forgedseo_core_lead_robots_meta', 99);
add_filter('rank_math/frontend/robots', 'forgedseo_core_lead_rank_math_robots');
add_filter('aioseo_robots_meta', 'forgedseo_core_lead_aioseo_robots');
add_filter('rank_math/sitemap/exclude_post_ids', 'forgedseo_core_lead_rank_math_exclude_ids');
add_filter('wp_sitemaps_posts_query_args', 'forgedseo_core_lead_core_sitemaps_exclude', 10, 2);
add_action('template_redirect', 'forgedseo_core_lead_attachment_redirect', 0);

register_activation_hook(FORGEDSEO_CORE_FILE, 'forgedseo_core_lead_activate');

/**
 * Query var for the virtual lead pages.
 *
 * @return string
 */
function forgedseo_core_lead_query_var()
{
    return 'forgedseo_lead';
}

/**
 * Option that records the last flushed rewrite version.
 *
 * @return string
 */
function forgedseo_core_lead_rewrites_option()
{
    return 'forgedseo_core_lead_rewrites';
}

/**
 * Public path => internal key.
 *
 * @return array<string, string>
 */
function forgedseo_core_lead_paths()
{
    return array(
        'check-your-inbox' => 'inbox',
        'your-templates'   => 'templates',
    );
}

/**
 * Production URL of the prompt-templates PDF (filterable).
 *
 * @return string
 */
function forgedseo_core_templates_pdf_url()
{
    return apply_filters(
        'forgedseo_core_templates_pdf_url',
        'https://forgedseo.com/wp-content/uploads/2026/12/The_ForgedSEO_Prompt_Templates.pdf'
    );
}

/**
 * Suggested filename for the download attribute.
 *
 * @return string
 */
function forgedseo_core_templates_pdf_filename()
{
    return 'The_ForgedSEO_Prompt_Templates.pdf';
}

/**
 * Production media id for the PDF attachment page.
 *
 * @return int
 */
function forgedseo_core_templates_pdf_attachment_id()
{
    return 194;
}

/**
 * Attachment post_name for `/the-forgedseo-prompt-templates/`.
 *
 * @return string
 */
function forgedseo_core_templates_pdf_attachment_slug()
{
    return 'the-forgedseo-prompt-templates';
}

/**
 * @return void
 */
function forgedseo_core_lead_register_rewrites()
{
    $var = forgedseo_core_lead_query_var();
    foreach (forgedseo_core_lead_paths() as $path => $key) {
        add_rewrite_rule('^' . $path . '/?$', 'index.php?' . $var . '=' . $key, 'top');
    }
}

/**
 * @param string[] $vars
 * @return string[]
 */
function forgedseo_core_lead_query_vars($vars)
{
    $vars[] = forgedseo_core_lead_query_var();

    return $vars;
}

/**
 * Match the public paths even if rewrite flush has not run yet (Playground,
 * first rsync request).
 *
 * @param array<string, mixed> $query_vars
 * @return array<string, mixed>
 */
function forgedseo_core_lead_request($query_vars)
{
    $var = forgedseo_core_lead_query_var();
    if (!empty($query_vars[$var])) {
        return $query_vars;
    }

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $path = trim((string) wp_parse_url($uri, PHP_URL_PATH), '/');
    foreach (forgedseo_core_lead_paths() as $slug => $key) {
        if ($path === $slug) {
            $query_vars[$var] = $key;
            unset($query_vars['error'], $query_vars['pagename'], $query_vars['name'], $query_vars['page'], $query_vars['attachment']);
            break;
        }
    }

    return $query_vars;
}

/**
 * Flush rewrites once per plugin version (rsync never runs activation).
 *
 * @return void
 */
function forgedseo_core_lead_maybe_flush()
{
    $done = (string) get_option(forgedseo_core_lead_rewrites_option(), '');
    if ($done === FORGEDSEO_CORE_VERSION) {
        return;
    }

    forgedseo_core_lead_register_rewrites();
    flush_rewrite_rules(false);
    update_option(forgedseo_core_lead_rewrites_option(), FORGEDSEO_CORE_VERSION, true);
}

/**
 * @return void
 */
function forgedseo_core_lead_activate()
{
    forgedseo_core_lead_register_rewrites();
    flush_rewrite_rules(false);
    update_option(forgedseo_core_lead_rewrites_option(), FORGEDSEO_CORE_VERSION, true);
}

/**
 * inbox|templates|''.
 *
 * @return string
 */
function forgedseo_core_lead_current()
{
    $key = get_query_var(forgedseo_core_lead_query_var(), '');

    return in_array($key, array('inbox', 'templates'), true) ? $key : '';
}

/**
 * @return bool
 */
function forgedseo_core_is_lead_page()
{
    return forgedseo_core_lead_current() !== '';
}

/**
 * Public URL for a lead page (pretty permalink).
 *
 * @param string $key inbox|templates
 * @return string
 */
function forgedseo_core_lead_url($key)
{
    foreach (forgedseo_core_lead_paths() as $path => $mapped) {
        if ($mapped === $key) {
            return home_url('/' . $path . '/');
        }
    }

    return home_url('/');
}

/**
 * @param bool     $handled
 * @param WP_Query $wp_query
 * @return bool
 */
function forgedseo_core_lead_pre_handle_404($handled, $wp_query)
{
    if (forgedseo_core_lead_current() === '') {
        return $handled;
    }

    $wp_query->is_404 = false;
    $wp_query->is_home = false;
    $wp_query->is_front_page = false;
    $wp_query->is_page = false;
    $wp_query->is_singular = false;
    $wp_query->is_archive = false;
    $wp_query->is_feed = false;
    status_header(200);

    return true;
}

/**
 * Use the block-theme canvas so header/footer layout CSS matches the rest of the site.
 *
 * @param string $template
 * @return string
 */
function forgedseo_core_lead_template_include($template)
{
    if (!forgedseo_core_is_lead_page()) {
        return $template;
    }

    status_header(200);

    global $_wp_current_template_content, $_wp_current_template_id;

    $theme = forgedseo_core_page_h1_theme_slug();
    $_wp_current_template_id = $theme . '//page';
    $_wp_current_template_content = forgedseo_core_lead_block_template();

    $canvas = ABSPATH . WPINC . '/template-canvas.php';
    if (is_readable($canvas)) {
        return $canvas;
    }

    return FORGEDSEO_CORE_DIR . 'templates/lead.php';
}

/**
 * Header + main + footer block markup for the current lead page.
 *
 * @return string
 */
function forgedseo_core_lead_block_template()
{
    $theme = forgedseo_core_page_h1_theme_slug();

    return '<!-- wp:template-part {"slug":"header","theme":"' . $theme . '"} /-->' . "\n\n"
        . '<!-- wp:group {"tagName":"main","className":"fseo-main","layout":{"type":"default"}} -->' . "\n"
        . '<main class="wp-block-group fseo-main">' . forgedseo_core_lead_markup() . '</main>' . "\n"
        . '<!-- /wp:group -->' . "\n\n"
        . '<!-- wp:template-part {"slug":"footer","theme":"' . $theme . '"} /-->';
}

/**
 * @param string|false $redirect
 * @param string       $requested
 * @return string|false
 */
function forgedseo_core_lead_disable_canonical($redirect, $requested)
{
    unset($requested);

    return forgedseo_core_is_lead_page() ? false : $redirect;
}

/**
 * @param string[] $classes
 * @return string[]
 */
function forgedseo_core_lead_body_class($classes)
{
    $key = forgedseo_core_lead_current();
    if ($key === '') {
        return $classes;
    }

    $classes[] = 'fseo-designed';
    $classes[] = 'fseo-lead';
    $classes[] = 'fseo-lead--' . sanitize_html_class($key);

    return $classes;
}

/**
 * @param array<string, string> $parts
 * @return array<string, string>
 */
function forgedseo_core_lead_document_title($parts)
{
    $key = forgedseo_core_lead_current();
    if ($key === 'inbox') {
        $parts['title'] = __('Check your inbox', 'forgedseo-core');
    } elseif ($key === 'templates') {
        $parts['title'] = __('Your ForgedSEO prompt templates', 'forgedseo-core');
    }

    return $parts;
}

/**
 * @param array<string, mixed> $robots
 * @return array<string, mixed>
 */
function forgedseo_core_lead_wp_robots($robots)
{
    if (!forgedseo_core_is_lead_page() && !forgedseo_core_is_templates_pdf_attachment()) {
        return $robots;
    }

    $robots['noindex'] = true;
    $robots['nofollow'] = true;
    unset($robots['index'], $robots['follow'], $robots['max-image-preview']);

    return $robots;
}

/**
 * Late fallback if Rank Math / AIOSEO replace wp_robots.
 *
 * @return void
 */
function forgedseo_core_lead_robots_meta()
{
    if (!forgedseo_core_is_lead_page() && !forgedseo_core_is_templates_pdf_attachment()) {
        return;
    }

    echo '<meta name="robots" content="noindex, nofollow">' . "\n";
}

/**
 * @param array<string, string> $robots
 * @return array<string, string>
 */
function forgedseo_core_lead_rank_math_robots($robots)
{
    if (!forgedseo_core_is_lead_page() && !forgedseo_core_is_templates_pdf_attachment()) {
        return $robots;
    }

    $robots['index'] = 'noindex';
    $robots['follow'] = 'nofollow';

    return $robots;
}

/**
 * @param array<string, string>|string $attributes
 * @return array<string, string>|string
 */
function forgedseo_core_lead_aioseo_robots($attributes)
{
    if (!forgedseo_core_is_lead_page() && !forgedseo_core_is_templates_pdf_attachment()) {
        return $attributes;
    }

    if (is_array($attributes)) {
        $attributes['noindex'] = 'noindex';
        $attributes['nofollow'] = 'nofollow';

        return $attributes;
    }

    return 'noindex, nofollow';
}

/**
 * @param int[] $ids
 * @return int[]
 */
function forgedseo_core_lead_rank_math_exclude_ids($ids)
{
    $ids = is_array($ids) ? $ids : array();
    $ids[] = forgedseo_core_templates_pdf_attachment_id();

    return array_values(array_unique(array_map('absint', $ids)));
}

/**
 * @param array  $args
 * @param string $post_type
 * @return array
 */
function forgedseo_core_lead_core_sitemaps_exclude($args, $post_type)
{
    if ($post_type !== 'attachment') {
        return $args;
    }

    $exclude = isset($args['post__not_in']) ? (array) $args['post__not_in'] : array();
    $exclude[] = forgedseo_core_templates_pdf_attachment_id();
    $args['post__not_in'] = array_map('absint', $exclude);

    return $args;
}

/**
 * @return bool
 */
function forgedseo_core_is_templates_pdf_attachment()
{
    if (!is_attachment()) {
        return false;
    }

    $id = get_queried_object_id();
    if ($id === forgedseo_core_templates_pdf_attachment_id()) {
        return true;
    }

    $post = get_queried_object();

    return $post instanceof WP_Post
        && $post->post_name === forgedseo_core_templates_pdf_attachment_slug();
}

/**
 * Send `/the-forgedseo-prompt-templates/` (and id 194) home, not to the file.
 *
 * @return void
 */
function forgedseo_core_lead_attachment_redirect()
{
    if (!forgedseo_core_is_templates_pdf_attachment()) {
        return;
    }

    wp_safe_redirect(home_url('/'), 301);
    exit;
}

/**
 * Block markup for the current lead page (no newsletter band/box).
 *
 * @return string
 */
function forgedseo_core_lead_markup()
{
    $key = forgedseo_core_lead_current();
    if ($key === 'templates') {
        return forgedseo_core_lead_templates_markup();
    }

    return forgedseo_core_lead_inbox_markup();
}

/**
 * @return string
 */
function forgedseo_core_lead_inbox_markup()
{
    return forgedseo_core_s_masthead(
        array(
            'class'       => 'fseo-masthead--compact fseo-lead-masthead',
            'kicker'      => __('Free templates', 'forgedseo-core'),
            'title'       => __('Check your inbox', 'forgedseo-core'),
            'title_class' => 'fseo-display fseo-display--l',
            'lede'        => __('Click the confirmation link in the email from Buttondown to get the free ForgedSEO prompt templates. If you don’t see it, check spam and promotions.', 'forgedseo-core'),
            'buttons'     => array(
                array('text' => __('Back to home', 'forgedseo-core'), 'href' => home_url('/')),
            ),
        )
    );
}

/**
 * @return string
 */
function forgedseo_core_lead_templates_markup()
{
    $pdf = forgedseo_core_templates_pdf_url();
    $download = '<a class="fseo-btn fseo-btn--primary fseo-lead-download" href="' . esc_url($pdf)
        . '" download="' . esc_attr(forgedseo_core_templates_pdf_filename()) . '">'
        . esc_html__('Download the templates', 'forgedseo-core') . '</a>';

    $service = '<a href="' . esc_url(home_url('/service/')) . '">'
        . esc_html__('See Managed Service', 'forgedseo-core') . '</a>';

    return forgedseo_core_s_masthead(
        array(
            'class'       => 'fseo-masthead--compact fseo-lead-masthead',
            'kicker'      => __('Free templates', 'forgedseo-core'),
            'title'       => __('Your ForgedSEO prompt templates', 'forgedseo-core'),
            'title_class' => 'fseo-display fseo-display--l',
            'lede'        => __('Thanks for confirming. This is the prompt pack I use to plan, research, and write ForgedSEO posts.', 'forgedseo-core'),
        )
    ) . "\n\n"
    . forgedseo_core_s_band(
        'paper',
        'fseo-lead-pack',
        forgedseo_core_b_p(__('What’s inside', 'forgedseo-core'), 'fseo-kicker') . "\n\n"
        . forgedseo_core_b_p(
            __('Six prompts in Standard workflow order, plus a Voice & audience bonus.', 'forgedseo-core'),
            'fseo-lede'
        ) . "\n\n"
        . forgedseo_core_b_list(
            array(
                'Metadata',
                'Plan',
                'Research',
                'Blueprint',
                'Draft',
                'Featured image',
                'Voice & audience (bonus)',
            )
        ) . "\n\n"
        . forgedseo_core_b_html($download) . "\n\n"
        . forgedseo_core_b_p(
            sprintf(
                /* translators: %s: Managed Service link */
                __('Want this running on your site? %s.', 'forgedseo-core'),
                $service
            ),
            'fseo-fineprint'
        )
    );
}
