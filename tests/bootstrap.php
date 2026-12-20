<?php
/**
 * Minimal WordPress stubs so ForgedSEO Core SEO helpers can be unit-tested
 * without loading WordPress.
 */

if (defined('FORGEDSEO_CORE_TEST_BOOTSTRAPPED')) {
    return;
}

define('FORGEDSEO_CORE_TEST_BOOTSTRAPPED', true);
define('ABSPATH', '/tmp/forgedseo-core-tests/');

$plugin_dir = dirname(__DIR__) . '/src/wp-content/plugins/forgedseo-core/';
define('FORGEDSEO_CORE_DIR', $plugin_dir);
define('FORGEDSEO_CORE_URL', 'https://forgedseo.com/wp-content/plugins/forgedseo-core/');
define('FORGEDSEO_CORE_FILE', $plugin_dir . 'forgedseo-core.php');
if (!defined('FORGEDSEO_CORE_VERSION')) {
    define('FORGEDSEO_CORE_VERSION', '0.4.8');
}

$GLOBALS['fseo_test'] = array(
    'is_front_page' => false,
    'is_page'       => false,
    'is_home'       => false,
    'is_singular'   => false,
    'is_category'   => false,
    'is_admin'      => false,
    'is_feed'       => false,
    'is_robots'     => false,
    'is_preview'    => false,
    'is_404'        => false,
    'doing_ajax'    => false,
    'post_name'     => '',
    'post_content'  => '',
    'term_slug'     => '',
    'query_vars'    => array(),
    'request_uri'   => '/',
);

function fseo_test_reset()
{
    $GLOBALS['fseo_test']['is_front_page'] = false;
    $GLOBALS['fseo_test']['is_page'] = false;
    $GLOBALS['fseo_test']['is_home'] = false;
    $GLOBALS['fseo_test']['is_singular'] = false;
    $GLOBALS['fseo_test']['is_category'] = false;
    $GLOBALS['fseo_test']['is_admin'] = false;
    $GLOBALS['fseo_test']['is_feed'] = false;
    $GLOBALS['fseo_test']['is_robots'] = false;
    $GLOBALS['fseo_test']['is_preview'] = false;
    $GLOBALS['fseo_test']['is_404'] = false;
    $GLOBALS['fseo_test']['doing_ajax'] = false;
    $GLOBALS['fseo_test']['post_name'] = '';
    $GLOBALS['fseo_test']['post_content'] = '';
    $GLOBALS['fseo_test']['term_slug'] = '';
    $GLOBALS['fseo_test']['query_vars'] = array();
    $GLOBALS['fseo_test']['request_uri'] = '/';
    $_SERVER['REQUEST_URI'] = '/';
}

function __( $text, $domain = '' ) {
    unset($domain);
    return $text;
}

function esc_html( $text ) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function esc_attr( $text ) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function esc_url( $url ) {
    return (string) $url;
}

function home_url( $path = '/' ) {
    $base = 'https://forgedseo.com';
    $path = (string) $path;
    if ($path === '' || $path === '/') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function trailingslashit( $value ) {
    return rtrim((string) $value, '/') . '/';
}

function untrailingslashit( $value ) {
    return rtrim((string) $value, '/');
}

function wp_parse_url( $url, $component = -1 ) {
    return parse_url($url, $component);
}

function wp_json_encode( $data, $options = 0, $depth = 512 ) {
    return json_encode($data, $options, $depth);
}

function wp_strip_all_tags( $string, $remove_breaks = false ) {
    $text = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $string);
    $text = strip_tags($text);
    if ($remove_breaks) {
        $text = preg_replace('/[\r\n\t ]+/', ' ', $text);
    }
    return trim($text);
}

function wp_kses( $content, $allowed_html ) {
    unset($allowed_html);
    return (string) $content;
}

function apply_filters( $tag, $value ) {
    unset($tag);
    return $value;
}

function add_action() {
}

function add_filter() {
}

function add_shortcode() {
}

function is_admin() {
    return !empty($GLOBALS['fseo_test']['is_admin']);
}

function wp_doing_ajax() {
    return !empty($GLOBALS['fseo_test']['doing_ajax']);
}

function is_feed() {
    return !empty($GLOBALS['fseo_test']['is_feed']);
}

function is_robots() {
    return !empty($GLOBALS['fseo_test']['is_robots']);
}

function is_preview() {
    return !empty($GLOBALS['fseo_test']['is_preview']);
}

function is_404() {
    return !empty($GLOBALS['fseo_test']['is_404']);
}

function is_front_page() {
    return !empty($GLOBALS['fseo_test']['is_front_page']);
}

function is_home() {
    return !empty($GLOBALS['fseo_test']['is_home']);
}

function is_page() {
    return !empty($GLOBALS['fseo_test']['is_page']);
}

function is_singular() {
    return !empty($GLOBALS['fseo_test']['is_singular']);
}

function is_category() {
    return !empty($GLOBALS['fseo_test']['is_category']);
}

function get_queried_object() {
    if (!empty($GLOBALS['fseo_test']['is_category'])) {
        $term = new stdClass();
        $term->slug = (string) $GLOBALS['fseo_test']['term_slug'];
        return $term;
    }
    $post = new stdClass();
    $post->post_name = (string) $GLOBALS['fseo_test']['post_name'];
    $post->post_content = (string) $GLOBALS['fseo_test']['post_content'];
    $post->post_type = 'page';
    return $post;
}

function get_query_var( $var, $default = '' ) {
    $vars = $GLOBALS['fseo_test']['query_vars'];
    return array_key_exists($var, $vars) ? $vars[$var] : $default;
}

function wp_get_document_title() {
    return 'ForgedSEO — Agentic Content Engine';
}

function get_option( $name, $default = false ) {
    unset($name);
    return $default;
}

function update_option() {
    return true;
}

function get_post_meta() {
    return '';
}

function update_post_meta() {
    return true;
}

function get_permalink() {
    $name = isset($GLOBALS['fseo_test']['post_name']) ? (string) $GLOBALS['fseo_test']['post_name'] : '';
    if ($name === '') {
        return 'https://forgedseo.com/';
    }
    return 'https://forgedseo.com/' . $name . '/';
}

function get_term_link( $term ) {
    $slug = is_object($term) && isset($term->slug) ? (string) $term->slug : '';
    if ($slug === '') {
        return 'https://forgedseo.com/';
    }
    return 'https://forgedseo.com/category/' . $slug . '/';
}

function get_page_by_path() {
    return null;
}

function get_term_by() {
    return false;
}

function get_term_meta() {
    return '';
}

function update_term_meta() {
    return true;
}

function sanitize_file_name( $filename ) {
    return (string) $filename;
}

function sanitize_key( $key ) {
    return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $key));
}

function absint( $value ) {
    return abs((int) $value);
}

function current_user_can() {
    return false;
}

function plugin_dir_path( $file ) {
    return rtrim(dirname($file), '/') . '/';
}

function plugin_dir_url( $file ) {
    unset($file);
    return FORGEDSEO_CORE_URL;
}

function register_block_pattern() {
}

function register_block_pattern_category() {
}

function status_header() {
}

require_once FORGEDSEO_CORE_DIR . 'includes/aioseo.php';
require_once FORGEDSEO_CORE_DIR . 'includes/patterns.php';
require_once FORGEDSEO_CORE_DIR . 'includes/faq.php';
require_once FORGEDSEO_CORE_DIR . 'includes/schema.php';
require_once FORGEDSEO_CORE_DIR . 'includes/video.php';
require_once FORGEDSEO_CORE_DIR . 'includes/llms.php';
require_once FORGEDSEO_CORE_DIR . 'includes/meta.php';
