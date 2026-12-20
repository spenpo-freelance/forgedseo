<?php
/**
 * Plugin Name: ForgedSEO Core
 * Description: Design tokens, typography, and marketing layout for forgedseo.com.
 * Version: 0.4.8
 * Author: ForgedSEO
 * Text Domain: forgedseo-core
 * Requires at least: 6.7
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FORGEDSEO_CORE_VERSION', '0.4.8');
define('FORGEDSEO_CORE_FILE', __FILE__);
define('FORGEDSEO_CORE_DIR', plugin_dir_path(__FILE__));
define('FORGEDSEO_CORE_URL', plugin_dir_url(__FILE__));

require_once FORGEDSEO_CORE_DIR . 'includes/enqueue.php';
require_once FORGEDSEO_CORE_DIR . 'includes/shortcodes.php';
require_once FORGEDSEO_CORE_DIR . 'includes/aioseo.php';
require_once FORGEDSEO_CORE_DIR . 'includes/rank-math.php';
require_once FORGEDSEO_CORE_DIR . 'includes/perf.php';
require_once FORGEDSEO_CORE_DIR . 'includes/chrome.php';
require_once FORGEDSEO_CORE_DIR . 'includes/page-h1.php';
require_once FORGEDSEO_CORE_DIR . 'includes/blog-empty.php';
require_once FORGEDSEO_CORE_DIR . 'includes/faq.php';
require_once FORGEDSEO_CORE_DIR . 'includes/schema.php';
require_once FORGEDSEO_CORE_DIR . 'includes/video.php';
require_once FORGEDSEO_CORE_DIR . 'includes/sections.php';
require_once FORGEDSEO_CORE_DIR . 'includes/patterns.php';
require_once FORGEDSEO_CORE_DIR . 'includes/home.php';
require_once FORGEDSEO_CORE_DIR . 'includes/pages.php';
require_once FORGEDSEO_CORE_DIR . 'includes/author.php';
require_once FORGEDSEO_CORE_DIR . 'includes/brand.php';
require_once FORGEDSEO_CORE_DIR . 'includes/lead.php';
require_once FORGEDSEO_CORE_DIR . 'includes/llms.php';
require_once FORGEDSEO_CORE_DIR . 'includes/meta.php';
