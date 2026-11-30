<?php
/**
 * 301 the previous author archive slug to the live author's current archive.
 *
 * The old nicename is stored in option `forgedseo_core_author_old_nicename`
 * (set by the 0.4.3 migrate; production already has it). The destination is
 * the current nicename of the live user — the plugin does not own or rewrite
 * their profile.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('template_redirect', 'forgedseo_core_author_old_slug_redirect');

/**
 * Option storing the previous author nicename for a 301.
 *
 * @return string
 */
function forgedseo_core_author_old_nicename_option()
{
    return 'forgedseo_core_author_old_nicename';
}

/**
 * Option storing the author user ID once resolved.
 *
 * @return string
 */
function forgedseo_core_author_user_id_option()
{
    return 'forgedseo_core_author_user_id';
}

/**
 * Bootstrap nicename used only to find the author for the old-slug 301.
 *
 * Production already uses this slug. It is never written back onto the user.
 *
 * @return string
 */
function forgedseo_core_author_bootstrap_nicename()
{
    return 'spencer-pope';
}

/**
 * Live author whose archive is the 301 destination.
 *
 * Prefers a stored user ID so a later nicename change still redirects.
 * Bootstraps once by looking up the current production slug.
 *
 * @return WP_User|null
 */
function forgedseo_core_author_user()
{
    $id = absint(get_option(forgedseo_core_author_user_id_option(), 0));
    if ($id > 0) {
        $user = get_userdata($id);
        if ($user instanceof WP_User) {
            return $user;
        }
    }

    $user = get_user_by('slug', forgedseo_core_author_bootstrap_nicename());
    if (!$user instanceof WP_User) {
        return null;
    }

    update_option(forgedseo_core_author_user_id_option(), (int) $user->ID, true);

    return $user;
}

/**
 * Current author archive slug from the live user.
 *
 * @return string
 */
function forgedseo_core_author_current_nicename()
{
    $user = forgedseo_core_author_user();
    if (!$user instanceof WP_User) {
        return '';
    }

    return sanitize_title((string) $user->user_nicename);
}

/**
 * 301 the previous author archive URL to the live author's archive.
 *
 * Runs on 404 as well: after the nicename change the old slug is not an author.
 *
 * @return void
 */
function forgedseo_core_author_old_slug_redirect()
{
    $from = sanitize_title((string) get_option(forgedseo_core_author_old_nicename_option(), ''));
    $to = forgedseo_core_author_current_nicename();
    if ($from === '' || $to === '' || $from === $to) {
        return;
    }

    global $wp;
    $request = isset($wp->request) ? trim((string) $wp->request, '/') : '';
    if ($request === '') {
        return;
    }

    $prefix = 'author/' . $from;
    if ($request !== $prefix && strpos($request, $prefix . '/') !== 0) {
        return;
    }

    $suffix = ($request === $prefix) ? '' : substr($request, strlen($prefix));
    $target = user_trailingslashit(home_url('/author/' . $to . $suffix));
    wp_safe_redirect($target, 301);
    exit;
}
