# ForgedSEO Core

Custom plugin for forgedseo.com. Holds design tokens, CSS, JS, the `[forgedseo_cta]` shortcode, the vector logo, and the site layouts as block patterns. Deployed by GitHub Actions rsync on push to `main` (production only).

Layouts are built from shared section builders in `includes/sections.php`:

- Home: `patterns/home-*.php`, combined as `forgedseo/home`. Includes a Buttondown lead-magnet band (`#newsletter`) above contact; the same form is a compact box at the end of single posts. After subscribe, Buttondown redirects to plugin-owned virtual pages `/check-your-inbox/` then `/your-templates/` (rewrite rules in `includes/lead.php`, not database pages). The PDF download URL is `forgedseo_core_templates_pdf_url()`. Home, Managed Service, Enterprise, and About share FAQ copy from `includes/faq.php` (visible accordion plus FAQPage JSON-LD).
- Managed Service, Enterprise, About, Privacy Policy and Terms: `patterns/page-*.php` (`forgedseo/page-*`). Each page body is only `<!-- wp:pattern {"slug":"forgedseo/page-…"} /-->`, set by the `forgedseo_core_pages` migration in `includes/pages.php`. Managed Service includes a product-demo YouTube section (`#demo`); VideoObject JSON-LD is emitted from `includes/video.php` on that page only (`is_page()` plus slug `service` and/or the `forgedseo/page-service` pattern), never because another post embeds the same YouTube id.
- `/llms.txt` is a plugin-owned text document (`includes/llms.php`) describing services, positioning, and key pages. Organization JSON-LD (logo, contactPoint, sameAs when grounded) and FAQPage JSON-LD are emitted from `includes/schema.php`, injected into Rank Math’s graph when present so nodes are not duplicated.
- Blog index, single post and 404: `patterns/template-*.php`, referenced from the Twenty Twenty-Five `home`, `single` and `404` templates in the database by the same migration.
- Author archive: `patterns/template-author.php`, registered as the `author` block template (`register_block_template( 'forgedseo-core//author' )`) because Twenty Twenty-Five has no `author.html`. Name, bio, and nicename come from the WordPress user (edited in wp-admin or mcp-wp), not from this plugin.
- Author slug 301: `includes/author.php` 301s the previous nicename stored in option `forgedseo_core_author_old_nicename` to the live author's current archive.

Saving a page or template in the editor expands the pattern and detaches it from plugin updates. To re-attach, delete the `forgedseo_core_pages` (or `forgedseo_core_home`) option and load any page.

Do not install this from WordPress.org. After rsync, activate in wp-admin (Plugins → ForgedSEO Core). Pair with the Twenty Twenty-Five theme.
