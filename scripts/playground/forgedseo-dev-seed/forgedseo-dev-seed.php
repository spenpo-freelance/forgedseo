<?php
/**
 * Plugin Name: ForgedSEO Dev Seed
 * Description: Seeds Home, Managed Service, Enterprise, About, Blog, and the main nav for the local Playground site. Not shipped to Hostinger.
 * Version: 1
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FORGEDSEO_DEV_SEED_VERSION', '4');
define('FORGEDSEO_DEV_SEED_OPTION', 'forgedseo_dev_seeded');
define('FORGEDSEO_DEV_SEED_MEDIA_DIR', '/wordpress/wp-content/uploads/forgedseo-seed-media');

add_action('init', 'forgedseo_dev_seed_maybe_run', 50);
add_action('init', 'forgedseo_dev_seed_handle_reseed', 45);
add_action('init', 'forgedseo_dev_seed_ensure_nav', 60);

/**
 * Admin-only reseed: visit /?forgedseo_reseed=1 while logged in.
 */
function forgedseo_dev_seed_handle_reseed()
{
    if (!isset($_GET['forgedseo_reseed'])) {
        return;
    }
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        return;
    }
    delete_option(FORGEDSEO_DEV_SEED_OPTION);
}

/**
 * @return void
 */
function forgedseo_dev_seed_maybe_run()
{
    if (get_option(FORGEDSEO_DEV_SEED_OPTION) === FORGEDSEO_DEV_SEED_VERSION) {
        return;
    }
    if (function_exists('wp_installing') && wp_installing()) {
        return;
    }

    forgedseo_dev_seed_run();
    update_option(FORGEDSEO_DEV_SEED_OPTION, FORGEDSEO_DEV_SEED_VERSION, false);
}

/**
 * @return void
 */
function forgedseo_dev_seed_run()
{
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/taxonomy.php';

    $user = get_user_by('login', 'admin');
    if ($user) {
        wp_set_password('admin', $user->ID);
    }

    forgedseo_dev_seed_drop_default_content();
    forgedseo_dev_seed_free_import_id(4);
    $media = forgedseo_dev_seed_media();

    $home_id = forgedseo_dev_seed_page(
        'home',
        'Home',
        forgedseo_dev_seed_home_content(),
        4
    );
    forgedseo_dev_seed_page(
        'service',
        'Managed Service',
        forgedseo_dev_seed_service_content(),
        25
    );
    forgedseo_dev_seed_page(
        'enterprise',
        'Enterprise',
        forgedseo_dev_seed_enterprise_content(),
        29
    );
    forgedseo_dev_seed_page(
        'about',
        'About',
        forgedseo_dev_seed_about_content(),
        0
    );
    $blog_id = forgedseo_dev_seed_page(
        'blog',
        'Blog',
        forgedseo_dev_seed_blog_content(),
        37
    );

    update_option('show_on_front', 'page');
    if ($home_id) {
        update_option('page_on_front', $home_id);
    }
    if ($blog_id) {
        update_option('page_for_posts', $blog_id);
    }
    update_option('blogname', 'ForgedSEO');
    update_option('blogdescription', 'Agentic Content Engine');
    update_option('permalink_structure', '/%postname%/');

    if (!empty($media['logo'])) {
        set_theme_mod('custom_logo', (int) $media['logo']);
    }
    if (!empty($media['favicon'])) {
        update_option('site_icon', (int) $media['favicon']);
    }

    forgedseo_dev_seed_navigation();

    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }
}

/**
 * Drop Hello World / Sample Page so /blog/ shows the branded empty state.
 *
 * @return void
 */
function forgedseo_dev_seed_drop_default_content()
{
    $hello = get_page_by_path('hello-world', OBJECT, 'post');
    if ($hello instanceof WP_Post) {
        wp_delete_post($hello->ID, true);
    }

    $sample = get_page_by_path('sample-page');
    if ($sample instanceof WP_Post) {
        wp_delete_post($sample->ID, true);
    }
}

/**
 * Drop a leftover default post so import_id can reuse it (TT5 Navigation is often ID 4).
 *
 * @param int $id
 * @return void
 */
function forgedseo_dev_seed_free_import_id($id)
{
    $id = absint($id);
    if ($id <= 0) {
        return;
    }

    $post = get_post($id);
    if (!$post instanceof WP_Post) {
        return;
    }

    if ($post->post_type === 'page' && $post->post_name === 'home') {
        return;
    }

    if ($post->post_type === 'wp_navigation' && $post->post_name === 'primary') {
        return;
    }

    wp_delete_post($id, true);
}

/**
 * Sideload production lockup (attachment 33) and org mark (attachment 22).
 *
 * @return array<string, int>
 */
function forgedseo_dev_seed_media()
{
    $ids = array();

    $ids['logo'] = forgedseo_dev_seed_sideload(
        'header-lockup.png',
        'https://forgedseo.com/wp-content/uploads/2026/03/cropped-forged-seo-app-logo.png',
        33,
        'ForgedSEO'
    );
    $ids['org'] = forgedseo_dev_seed_sideload(
        'org-logo.png',
        'https://forgedseo.com/wp-content/uploads/2026/03/forged-seo-s-logo-dim-1.png',
        22,
        'ForgedSEO organization mark'
    );
    $ids['favicon'] = forgedseo_dev_seed_sideload(
        'favicon.png',
        'https://forgedseo.com/wp-content/uploads/2026/03/cropped-forged-seo-favicon-192x192.png',
        21,
        'ForgedSEO'
    );

    return array_filter($ids);
}

/**
 * @param string $filename File under the mounted media cache.
 * @param string $fallback_url Public production URL if the cache file is missing.
 * @param int    $import_id Preferred attachment ID (matches forgedseo-core constants).
 * @param string $title
 * @return int
 */
function forgedseo_dev_seed_sideload($filename, $fallback_url, $import_id, $title)
{
    $local = rtrim(FORGEDSEO_DEV_SEED_MEDIA_DIR, '/') . '/' . $filename;
    if (is_readable($local)) {
        return forgedseo_dev_seed_sideload_file($local, $filename, $import_id, $title);
    }

    $existing = get_post($import_id);
    if ($existing && $existing->post_type === 'attachment') {
        return $import_id;
    }

    $tmp = download_url($fallback_url, 30);
    if (is_wp_error($tmp)) {
        return 0;
    }

    return forgedseo_dev_seed_sideload_tmp($tmp, $filename, $import_id, $title);
}

/**
 * @param string $path
 * @param string $name
 * @param int    $import_id
 * @param string $title
 * @return int
 */
function forgedseo_dev_seed_sideload_file($path, $name, $import_id, $title)
{
    $existing = get_post($import_id);
    if ($existing && $existing->post_type === 'attachment') {
        return $import_id;
    }

    $tmp = wp_tempnam($name);
    if (!$tmp || !copy($path, $tmp)) {
        return 0;
    }

    return forgedseo_dev_seed_sideload_tmp($tmp, $name, $import_id, $title);
}

/**
 * @param string $tmp
 * @param string $name
 * @param int    $import_id
 * @param string $title
 * @return int
 */
function forgedseo_dev_seed_sideload_tmp($tmp, $name, $import_id, $title)
{
    $file_array = array(
        'name'     => $name,
        'tmp_name' => $tmp,
    );
    $post_data = array(
        'import_id'  => (int) $import_id,
        'post_title' => $title,
    );
    $id = media_handle_sideload($file_array, 0, $title, $post_data);
    if (is_wp_error($id)) {
        @unlink($tmp);
        return 0;
    }
    return (int) $id;
}

/**
 * @param string $slug
 * @param string $title
 * @param string $content
 * @param int    $import_id
 * @return int
 */
function forgedseo_dev_seed_page($slug, $title, $content, $import_id = 0)
{
    $existing = get_page_by_path($slug);
    $data = array(
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_name'    => $slug,
        'post_title'   => $title,
        'post_content' => $content,
        'post_author'  => 1,
    );
    if ($existing instanceof WP_Post) {
        $data['ID'] = $existing->ID;
        $id = wp_update_post($data, true);
        return is_wp_error($id) ? 0 : (int) $id;
    }
    if ($import_id > 0 && !get_post($import_id)) {
        $data['import_id'] = (int) $import_id;
    }
    $id = wp_insert_post($data, true);
    return is_wp_error($id) ? 0 : (int) $id;
}

/**
 * @param string $text
 * @return string
 */
function forgedseo_dev_seed_p($text)
{
    return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n\n";
}

/**
 * Point Home at the plugin-owned pattern (same contract as production).
 *
 * @return string
 */
function forgedseo_dev_seed_home_content()
{
    return '<!-- wp:pattern {"slug":"forgedseo/home"} /-->';
}

/**
 * Point /service/ at the plugin-owned pattern (same contract as production).
 *
 * @return string
 */
function forgedseo_dev_seed_service_content()
{
    return '<!-- wp:pattern {"slug":"forgedseo/page-service"} /-->';
}

/**
 * Point /enterprise/ at the plugin-owned pattern (same contract as production).
 *
 * @return string
 */
function forgedseo_dev_seed_enterprise_content()
{
    return '<!-- wp:pattern {"slug":"forgedseo/page-enterprise"} /-->';
}

/**
 * Point /about/ at the plugin-owned pattern (same contract as production).
 *
 * @return string
 */
function forgedseo_dev_seed_about_content()
{
    return '<!-- wp:pattern {"slug":"forgedseo/page-about"} /-->';
}

/**
 * Blog page body is unused when it is the posts page; keep a short placeholder.
 *
 * @return string
 */
function forgedseo_dev_seed_blog_content()
{
    return forgedseo_dev_seed_p('Insights and playbooks from the ForgedSEO agentic content engine.');
}

/**
 * Main nav: Home, Service, Enterprise, About, Blog.
 *
 * @return void
 */
function forgedseo_dev_seed_navigation()
{
    $markup = <<<'HTML'
<!-- wp:navigation-link {"label":"Home","url":"/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Service","url":"/service/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Enterprise","url":"/enterprise/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"About","url":"/about/","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Blog","url":"/blog/","kind":"custom"} /-->
HTML;

    $existing = get_posts(
        array(
            'post_type'   => 'wp_navigation',
            'post_status' => 'publish',
            'title'       => 'Primary',
            'numberposts' => 1,
        )
    );

    $data = array(
        'post_type'    => 'wp_navigation',
        'post_status'  => 'publish',
        'post_title'   => 'Primary',
        'post_name'    => 'primary',
        'post_content' => $markup,
    );

    if ($existing) {
        $data['ID'] = $existing[0]->ID;
        wp_update_post($data);
        $nav_id = (int) $existing[0]->ID;
    } else {
        $nav_id = (int) wp_insert_post($data);
    }

    if ($nav_id) {
        forgedseo_dev_seed_bind_template_nav($nav_id);
    }
}

/**
 * Re-bind Primary nav after chrome/theme customizes header/footer on later requests.
 *
 * @return void
 */
function forgedseo_dev_seed_ensure_nav()
{
    $existing = get_posts(
        array(
            'post_type'   => 'wp_navigation',
            'post_status' => 'publish',
            'title'       => 'Primary',
            'numberposts' => 1,
        )
    );
    if ($existing) {
        forgedseo_dev_seed_bind_template_nav((int) $existing[0]->ID);
    }
}

/**
 * Point Twenty Twenty-Five header/footer navigation at the seeded Primary menu.
 *
 * @param int $nav_id
 * @return void
 */
function forgedseo_dev_seed_bind_template_nav($nav_id)
{
    if (!function_exists('get_block_templates') || !function_exists('wp_update_post')) {
        return;
    }

    $ref = '<!-- wp:navigation {"ref":' . (int) $nav_id . '} /-->';
    $parts = get_block_templates(
        array('slug__in' => array('header', 'footer')),
        'wp_template_part'
    );
    if (!is_array($parts)) {
        return;
    }

    foreach ($parts as $part) {
        if (empty($part->content) || empty($part->wp_id)) {
            continue;
        }

        $updated = preg_replace(
            '/<!-- wp:navigation(\s+\{[^}]*\})? \/\-->/',
            $ref,
            $part->content
        );
        if (!is_string($updated)) {
            $updated = $part->content;
        }
        $updated = preg_replace(
            '/<!-- wp:navigation\b[^>]*-->.*?<!-- \/wp:navigation -->/s',
            $ref,
            $updated
        );
        if (!is_string($updated) || $updated === $part->content) {
            continue;
        }

        wp_update_post(
            array(
                'ID'           => (int) $part->wp_id,
                'post_content' => $updated,
            )
        );
    }
}
