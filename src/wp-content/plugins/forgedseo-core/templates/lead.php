<?php
/**
 * Virtual lead-magnet pages: header + plugin sections + footer.
 */

if (!defined('ABSPATH')) {
    exit;
}

$markup = forgedseo_core_lead_block_template();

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
