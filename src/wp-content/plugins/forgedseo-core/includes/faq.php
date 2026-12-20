<?php
/**
 * FAQ copy shared by marketing patterns and FAQPage JSON-LD.
 *
 * Visible accordion markup stays in forgedseo_core_s_faq(); this file is the
 * single source of question/answer pairs so schema cannot drift from the page.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Page keys that ship a visible FAQ accordion in plugin patterns.
 *
 * @return string[]
 */
function forgedseo_core_faq_page_keys()
{
    return array('home', 'service', 'enterprise', 'about');
}

/**
 * FAQ items for a marketing page: list of [question, answer].
 *
 * Answers may include inline HTML allowed by forgedseo_core_inline(); JSON-LD
 * strips tags. Copy is grounded in the existing Home / Service / Enterprise /
 * About patterns — no new product claims.
 *
 * @param string $key home|service|enterprise|about
 * @return array<int, array{0:string,1:string}>
 */
function forgedseo_core_faq_items($key)
{
    $key = is_string($key) ? $key : '';

    if ($key === 'home') {
        return array(
            array(
                'What is ForgedSEO?',
                'ForgedSEO is the agentic content engine for teams that need search authority without an in-house SEO army. It researches, writes and publishes search-ready WordPress posts grounded in your business knowledge. We run it for you, or your team runs it on our platform.',
            ),
            array(
                'What does Managed Service include?',
                'Three SEO-optimized posts per week, proprietary research and fact-checking, AI-generated featured images, and direct WordPress publishing and formatting. Review gates are on by default, so nothing ships without your sign-off.',
            ),
            array(
                'How is Managed Service priced?',
                sprintf(
                    /* translators: 1: first-month price, 2: promo code, 3: monthly price */
                    __('First month is %1$s with code %2$s (75%% off). Then %3$s/month. Cancel anytime in your first month.', 'forgedseo-core'),
                    forgedseo_core_first_month_price(),
                    forgedseo_core_promo_code(),
                    forgedseo_core_monthly_price()
                ),
            ),
            array(
                'Do I keep the publish button?',
                'Yes. Manual review gates mean nothing ships without your approval. Optional sync to your own Markdown vault.',
            ),
            array(
                'What is Enterprise PaaS?',
                'Your team runs the same agentic stack from the Command Center. Deploy ForgedSEO locally or in the cloud. Seats, rate limits and support terms are scoped during early access.',
            ),
        );
    }

    if ($key === 'service') {
        return array(
            array(
                'What happens after the first month?',
                sprintf(
                    /* translators: 1: first-month price, 2: promo code, 3: monthly price */
                    __('First month is %1$s with code %2$s. Then %3$s a month for three posts a week. Cancel anytime in your first month.', 'forgedseo-core'),
                    forgedseo_core_first_month_price(),
                    forgedseo_core_promo_code(),
                    forgedseo_core_monthly_price()
                ),
            ),
            array('Do I need to write anything?', 'No. Send brand guidelines and any documents that describe your product. The Researcher handles sources, and you approve before anything goes live.'),
            array('What access do you need?', 'A WordPress user that can publish posts and upload media. You can revoke it at any time.'),
            array('Can I review posts before they publish?', 'Yes. Review gates are on by default, so nothing ships without your sign-off.'),
            array('Do you work outside WordPress?', 'Publishing is WordPress-native today. On another CMS? Book a demo and we will talk it through.'),
        );
    }

    if ($key === 'enterprise') {
        return array(
            array('Can we deploy it ourselves?', 'Yes. Run ForgedSEO locally or in the cloud; we set it up with you during onboarding.'),
            array('How is it priced?', 'Seats, rate limits and support terms are scoped with each early-access team.'),
            array('Is it the same engine as Managed Service?', 'Yes. The stack that took our pilot client from zero to 350+ organic clicks a month is the one your team runs.'),
            array('Where does our data live?', 'Your knowledge base and proprietary data stay under your control.'),
        );
    }

    if ($key === 'about') {
        return array(
            array(
                'Why does ForgedSEO exist?',
                'Search rewards consistency: useful, accurate posts published on a schedule, for months. Most teams can’t staff that, and generic AI drafts don’t earn trust.',
            ),
            array(
                'How does the engine work?',
                'ForgedSEO builds a knowledge graph of your business, then researches, writes and publishes brand-aligned content straight to WordPress. Every claim is grounded in your documents or a cited source, and nothing ships without approval.',
            ),
            array(
                'Managed Service or Enterprise PaaS?',
                'Run it as a <a href="/service/">managed service</a>, or put your own team in the Command Center with <a href="/enterprise/">Enterprise PaaS</a>.',
            ),
            array(
                'What principles sit behind every post?',
                'Facts before fluency, consistency compounds, humans approve, and a versioned pipeline built by engineers — not a chat window.',
            ),
        );
    }

    return array();
}

/**
 * Intro line under the FAQ heading (may include inline links).
 *
 * @param string $key
 * @return string
 */
function forgedseo_core_faq_sub($key)
{
    if ($key === 'enterprise') {
        return 'Want a walkthrough? <a href="#contact">Request early access</a> and we will demo the Command Center and Strategist.';
    }

    if ($key === 'about') {
        return 'Something else? <a href="#contact">Get in touch</a> or email <a href="mailto:forgedseo@spenpo.com">forgedseo@spenpo.com</a>.';
    }

    return 'Something else on your mind? <a href="#contact">Book a demo</a> or email <a href="mailto:forgedseo@spenpo.com">forgedseo@spenpo.com</a>.';
}

/**
 * FAQ accordion markup for a page key, or empty when that page has no FAQ.
 *
 * @param string $key
 * @return string
 */
function forgedseo_core_faq_section($key)
{
    $items = forgedseo_core_faq_items($key);
    if ($items === array()) {
        return '';
    }

    return forgedseo_core_s_faq(
        array(
            'sub'   => forgedseo_core_faq_sub($key),
            'items' => $items,
        )
    );
}

/**
 * Pattern slugs that render a visible FAQ accordion for a catalog key.
 *
 * @return array<string, string[]>
 */
function forgedseo_core_faq_pattern_needles()
{
    return array(
        'home'       => array('forgedseo/home', 'forgedseo/home-faq'),
        'service'    => array('forgedseo/page-service'),
        'enterprise' => array('forgedseo/page-enterprise'),
        'about'      => array('forgedseo/page-about'),
    );
}

/**
 * Whether post_content will render the plugin FAQ (pattern ref or expanded markup).
 *
 * @param string $content
 * @param string $key
 * @return bool
 */
function forgedseo_core_content_has_visible_faq($content, $key)
{
    $content = (string) $content;
    if ($content === '') {
        return false;
    }

    $needles = forgedseo_core_faq_pattern_needles();
    if (isset($needles[$key])) {
        foreach ($needles[$key] as $needle) {
            if (strpos($content, $needle) !== false) {
                return true;
            }
        }
    }

    // Detached/expanded patterns still carry the accordion class.
    return strpos($content, 'fseo-faq') !== false;
}

/**
 * Current view's FAQ catalog key, or empty when the template has no accordion.
 *
 * Schema is emitted only when the page body will actually render FAQ markup
 * (plugin pattern reference or expanded `fseo-faq` HTML). A matching slug
 * alone is not enough — Playground seed copy and detached pages must not get
 * FAQPage JSON-LD without a visible accordion.
 *
 * @return string
 */
function forgedseo_core_current_faq_key()
{
    $post = function_exists('get_queried_object') ? get_queried_object() : null;
    $content = (is_object($post) && isset($post->post_content)) ? (string) $post->post_content : '';

    if (function_exists('is_front_page') && is_front_page()) {
        return forgedseo_core_content_has_visible_faq($content, 'home') ? 'home' : '';
    }

    if (!function_exists('is_page') || !is_page() || !is_object($post)) {
        return '';
    }

    $slug = isset($post->post_name) ? (string) $post->post_name : '';
    if ($slug !== '' && in_array($slug, forgedseo_core_faq_page_keys(), true)
        && forgedseo_core_content_has_visible_faq($content, $slug)
    ) {
        return $slug;
    }

    foreach (array_keys(forgedseo_core_faq_pattern_needles()) as $key) {
        if ($key !== 'home' && forgedseo_core_content_has_visible_faq($content, $key)) {
            return $key;
        }
    }

    return '';
}

/**
 * FAQ items for the current view.
 *
 * @return array<int, array{0:string,1:string}>
 */
function forgedseo_core_current_faq_items()
{
    return forgedseo_core_faq_items(forgedseo_core_current_faq_key());
}

/**
 * Plain text for JSON-LD (strip tags, collapse whitespace).
 *
 * @param string $html
 * @return string
 */
function forgedseo_core_faq_plain_text($html)
{
    $text = (string) $html;
    if (function_exists('wp_strip_all_tags')) {
        $text = wp_strip_all_tags($text, true);
    } else {
        $text = strip_tags($text);
    }

    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);

    return is_string($text) ? trim($text) : '';
}
