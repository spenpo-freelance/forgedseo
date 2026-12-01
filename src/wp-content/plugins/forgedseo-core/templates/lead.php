<?php
/**
 * Virtual lead-magnet pages: header + plugin sections + footer.
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme = forgedseo_core_page_h1_theme_slug();
$inner = forgedseo_core_lead_markup();
$markup = '<!-- wp:template-part {"slug":"header","theme":"' . $theme . '"} /-->' . "\n\n"
    . '<!-- wp:group {"tagName":"main","className":"fseo-main","layout":{"type":"default"}} -->' . "\n"
    . '<main class="wp-block-group fseo-main">' . $inner . '</main>' . "\n"
    . '<!-- /wp:group -->' . "\n\n"
    . '<!-- wp:template-part {"slug":"footer","theme":"' . $theme . '"} /-->';

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo do_blocks($markup); // phpcs:ignore WordPress.Security.EscapeOutput -- builders escape. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
