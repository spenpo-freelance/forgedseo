<?php
/**
 * Serve /llms.txt — a concise, prose-first brief for AI crawlers.
 *
 * Intercepts the request on template_redirect so a rewrite flush is not
 * required after rsync. Copy is grounded in plugin patterns and SEO fields.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('query_vars', 'forgedseo_core_llms_query_vars');
add_filter('request', 'forgedseo_core_llms_request');
add_filter('redirect_canonical', 'forgedseo_core_llms_disable_canonical', 10, 2);
add_action('template_redirect', 'forgedseo_core_llms_template_redirect', 0);

/**
 * @return string
 */
function forgedseo_core_llms_query_var()
{
    return 'forgedseo_llms';
}

/**
 * @param string[] $vars
 * @return string[]
 */
function forgedseo_core_llms_query_vars($vars)
{
    $vars[] = forgedseo_core_llms_query_var();

    return $vars;
}

/**
 * Path of the current request, relative to home, without leading/trailing slash.
 *
 * @return string
 */
function forgedseo_core_llms_request_path()
{
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $path = '';
    if (function_exists('wp_parse_url')) {
        $parsed = wp_parse_url($uri, PHP_URL_PATH);
        $path = is_string($parsed) ? $parsed : '';
    } else {
        $parsed = parse_url($uri, PHP_URL_PATH);
        $path = is_string($parsed) ? $parsed : '';
    }

    $path = trim($path, '/');

    if (function_exists('home_url') && function_exists('wp_parse_url')) {
        $home = wp_parse_url(home_url('/'), PHP_URL_PATH);
        $home = is_string($home) ? trim($home, '/') : '';
        if ($home !== '' && ($path === $home || strpos($path, $home . '/') === 0)) {
            $path = $path === $home ? '' : substr($path, strlen($home) + 1);
        }
    }

    return is_string($path) ? $path : '';
}

/**
 * @return bool
 */
function forgedseo_core_is_llms_txt_request()
{
    if (function_exists('get_query_var') && (string) get_query_var(forgedseo_core_llms_query_var(), '') === '1') {
        return true;
    }

    return forgedseo_core_llms_request_path() === 'llms.txt';
}

/**
 * Mark /llms.txt even when rewrite rules have not been flushed.
 *
 * @param array<string, mixed> $query_vars
 * @return array<string, mixed>
 */
function forgedseo_core_llms_request($query_vars)
{
    $var = forgedseo_core_llms_query_var();
    if (!empty($query_vars[$var])) {
        return $query_vars;
    }

    if (forgedseo_core_llms_request_path() !== 'llms.txt') {
        return $query_vars;
    }

    $query_vars[$var] = '1';
    unset(
        $query_vars['error'],
        $query_vars['pagename'],
        $query_vars['name'],
        $query_vars['page'],
        $query_vars['attachment']
    );

    return $query_vars;
}

/**
 * @param string|false $redirect
 * @param string       $requested
 * @return string|false
 */
function forgedseo_core_llms_disable_canonical($redirect, $requested)
{
    unset($requested);
    if (forgedseo_core_is_llms_txt_request()) {
        return false;
    }

    return $redirect;
}

/**
 * Public absolute URL for a site path.
 *
 * @param string $path
 * @return string
 */
function forgedseo_core_llms_url($path = '/')
{
    $path = is_string($path) ? $path : '/';
    if (function_exists('home_url')) {
        if ($path === '/' || $path === '') {
            return function_exists('trailingslashit')
                ? trailingslashit(home_url('/'))
                : rtrim(home_url('/'), '/') . '/';
        }

        return home_url('/' . ltrim($path, '/'));
    }

    $base = 'https://forgedseo.com';

    return $path === '/' || $path === '' ? $base . '/' : $base . '/' . ltrim($path, '/');
}

/**
 * Body of /llms.txt (Markdown, prose first).
 *
 * @return string
 */
function forgedseo_core_llms_txt_body()
{
    $home = forgedseo_core_llms_url('/');
    $service = forgedseo_core_llms_url('/service/');
    $enterprise = forgedseo_core_llms_url('/enterprise/');
    $about = forgedseo_core_llms_url('/about/');
    $blog = forgedseo_core_llms_url('/blog/');
    $privacy = forgedseo_core_llms_url('/privacy-policy/');
    $terms = forgedseo_core_llms_url('/terms/');
    $contact = $home . '#contact';
    $newsletter = $home . '#newsletter';
    $demo = $service . '#demo';
    $email = function_exists('forgedseo_core_organization_email')
        ? forgedseo_core_organization_email()
        : 'forgedseo@spenpo.com';
    $checkout = function_exists('forgedseo_core_checkout_url')
        ? forgedseo_core_checkout_url()
        : 'https://buy.stripe.com/fZu7sL9wo2JYdiBbhd6Zy01?prefilled_promo_code=forged75';
    $first = function_exists('forgedseo_core_first_month_price') ? forgedseo_core_first_month_price() : '$250';
    $monthly = function_exists('forgedseo_core_monthly_price') ? forgedseo_core_monthly_price() : '$1,000';
    $promo = function_exists('forgedseo_core_promo_code') ? forgedseo_core_promo_code() : 'FORGED75';
    $video = function_exists('forgedseo_core_demo_video') ? forgedseo_core_demo_video() : array(
        'watch_url' => 'https://www.youtube.com/watch?v=c58NZf8O_pg',
        'name'      => 'Turn a Company Knowledge Base into SEO Content in Minutes',
    );

    $lines = array(
        '# ForgedSEO',
        '',
        '> ForgedSEO is the agentic content engine for teams that need search authority without an in-house SEO army. Managed service or Enterprise PaaS.',
        '',
        'ForgedSEO researches, writes, and publishes search-ready WordPress posts grounded in a private knowledge base of the customer’s business. Specialist agents handle research, outlines, drafts, featured images, and publishing. Humans keep the publish button: review gates are on by default, and every claim is grounded in the customer’s documents or a cited source.',
        '',
        'It is built and maintained by an engineer on a versioned pipeline (Node.js, BullMQ, and PostgreSQL with pgvector) rather than a chat window.',
        '',
        '## Services',
        '',
        '### Managed Service',
        '',
        'We run the engine. ForgedSEO researches, writes, and publishes three search-ready posts a week to the customer’s WordPress site. The customer provides brand guidelines and product facts, approves drafts, and keeps WordPress access. ForgedSEO owns the research graph, calendar, drafting, fact-checking, on-page hygiene, and reporting.',
        '',
        'Pricing: ' . $first . ' first month with code ' . $promo . ' (75% off), then ' . $monthly . '/month. Cancel anytime in the first month. Booking: start a subscription at ' . $checkout . ' or book a walkthrough via the contact form at ' . $contact . '.',
        '',
        'Typical first 90 days: intake and first wave (days 1–30), cadence locked (days 31–60), compounding with refresh passes (days 61–90). Cadence and volume are scoped during onboarding.',
        '',
        '### Enterprise PaaS',
        '',
        'The customer’s team runs the same agentic stack from the Command Center. Early access: seats, rate limits, and support terms are scoped during onboarding. Deploy locally or in the cloud. Knowledge-base and proprietary data stay under the customer’s control. Request early access at ' . $enterprise . '#contact or email ' . $email . '.',
        '',
        '## Who it is for, and service area',
        '',
        'Lean marketing teams, founder-led B2B companies, in-house content and SEO teams, agencies and white-label operators, and teams that want rules for voice, facts, and publish rights. ForgedSEO is a remote software product and managed service. There is no local storefront; the service area is not limited to a geographic region.',
        '',
        '## How the pipeline works',
        '',
        '1. Build a private knowledge base from brand guidelines, whitepapers, and case studies.',
        '2. Generate a cluster from one campaign goal. The Strategist plans supporting posts that drive authority back to a pillar.',
        '3. Run specialist agents (Researcher, Blueprinter, Illustrator, Publisher) from the Command Center, then publish to WordPress with review gates on.',
        '',
        'Public pilot (first 90 days, published on the homepage): 42 high-intent posts on a consistent schedule, 350+ organic clicks every 28 days starting from zero visibility, three posts per week.',
        '',
        '## Key pages',
        '',
        '- Home: ' . $home,
        '- Managed Service: ' . $service,
        '- Product demo (YouTube, on Managed Service): ' . $demo . ' — ' . $video['name'] . ' (' . $video['watch_url'] . ')',
        '- Enterprise PaaS: ' . $enterprise,
        '- About: ' . $about,
        '- Blog: ' . $blog,
        '- Contact / book a walkthrough: ' . $contact,
        '- Newsletter (ForgedSEO prompt templates): ' . $newsletter,
        '- Privacy Policy: ' . $privacy,
        '- Terms of Service: ' . $terms,
        '',
        '## Contact',
        '',
        'Email: ' . $email,
        'Managed Service checkout: ' . $checkout,
        '',
        'This file is generated by the ForgedSEO Core WordPress plugin. It describes only what the public site already states; it does not add rankings guarantees or unpublished social profiles.',
        '',
    );

    return implode("\n", $lines);
}

/**
 * @return void
 */
function forgedseo_core_llms_send()
{
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=300');

    echo forgedseo_core_llms_txt_body(); // phpcs:ignore WordPress.Security.EscapeOutput -- text/plain document.
    exit;
}

/**
 * @return void
 */
function forgedseo_core_llms_template_redirect()
{
    if (!forgedseo_core_is_llms_txt_request()) {
        return;
    }

    forgedseo_core_llms_send();
}
