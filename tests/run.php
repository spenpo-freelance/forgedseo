<?php
/**
 * Lightweight assertions for ForgedSEO Core SEO / AI-readiness helpers.
 *
 * Usage: php tests/run.php
 */

require_once __DIR__ . '/bootstrap.php';

$failures = array();
$passes = 0;

function fseo_fail( &$failures, $message ) {
    $failures[] = $message;
}

function fseo_pass( &$passes ) {
    $passes++;
}

function fseo_assert( $condition, $message, &$passes, &$failures ) {
    if ($condition) {
        fseo_pass($passes);
        return;
    }
    fseo_fail($failures, $message);
}

// --- FAQ catalog ---
foreach (array('home', 'service', 'enterprise', 'about') as $key) {
    $items = forgedseo_core_faq_items($key);
    fseo_assert($items !== array(), "FAQ items exist for {$key}", $passes, $failures);
    $seen = array();
    foreach ($items as $i => $item) {
        fseo_assert(is_array($item) && count($item) >= 2, "FAQ {$key}[{$i}] is a pair", $passes, $failures);
        $q = forgedseo_core_faq_plain_text($item[0]);
        $a = forgedseo_core_faq_plain_text($item[1]);
        fseo_assert($q !== '' && $a !== '', "FAQ {$key}[{$i}] has plain question and answer", $passes, $failures);
        fseo_assert(!isset($seen[$q]), "FAQ {$key} question unique: {$q}", $passes, $failures);
        $seen[$q] = true;
        fseo_assert(strpos($a, 'guaranteed ranking') === false, "FAQ {$key}[{$i}] does not invent ranking guarantees", $passes, $failures);
    }
}
fseo_assert(forgedseo_core_faq_items('blog') === array(), 'Unknown FAQ key is empty', $passes, $failures);

$service_blob = wp_json_encode(forgedseo_core_faq_items('service'));
fseo_assert(strpos($service_blob, forgedseo_core_promo_code()) !== false, 'Service FAQ includes promo code', $passes, $failures);
fseo_assert(strpos($service_blob, forgedseo_core_monthly_price()) !== false, 'Service FAQ includes monthly price', $passes, $failures);

// --- FAQ key detection ---
fseo_test_reset();
$GLOBALS['fseo_test']['is_front_page'] = true;
$GLOBALS['fseo_test']['post_content'] = '<!-- wp:pattern {"slug":"forgedseo/home"} /-->';
fseo_assert(forgedseo_core_current_faq_key() === 'home', 'Front page FAQ key is home', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_front_page'] = true;
fseo_assert(forgedseo_core_current_faq_key() === '', 'Front page without home pattern has no FAQ key', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'enterprise';
$GLOBALS['fseo_test']['post_content'] = '<!-- wp:pattern {"slug":"forgedseo/page-enterprise"} /-->';
fseo_assert(forgedseo_core_current_faq_key() === 'enterprise', 'Enterprise page FAQ key', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'enterprise';
$GLOBALS['fseo_test']['post_content'] = '<!-- wp:paragraph --><p>Seed copy without accordion.</p><!-- /wp:paragraph -->';
fseo_assert(forgedseo_core_current_faq_key() === '', 'Enterprise slug without FAQ markup has no FAQ key', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'privacy-policy';
fseo_assert(forgedseo_core_current_faq_key() === '', 'Privacy has no FAQ key', $passes, $failures);

// --- Organization node ---
$org = forgedseo_core_organization_node();
fseo_assert($org['@type'] === 'Organization', 'Organization @type', $passes, $failures);
fseo_assert(!empty($org['logo']['url']), 'Organization has logo URL', $passes, $failures);
fseo_assert(strpos($org['logo']['url'], 'forged-seo-s-logo-dim-1.png') !== false, 'Organization logo is the square brand mark', $passes, $failures);
fseo_assert(!empty($org['contactPoint']['email']), 'Organization has contactPoint email', $passes, $failures);
fseo_assert(!empty($org['sameAs']) && in_array('https://www.youtube.com/@spenpo', (array) $org['sameAs'], true), 'Organization sameAs includes YouTube channel from video.php', $passes, $failures);
fseo_assert(!isset($org['openingHours']), 'Organization does not invent openingHours', $passes, $failures);
fseo_assert(strpos(wp_json_encode($org['sameAs']), 'linkedin.com') === false, 'sameAs does not invent LinkedIn', $passes, $failures);

// --- Enrich Rank Math ProfessionalService node ---
$rm = array(
    'publisher' => array(
        '@type'        => 'ProfessionalService',
        '@id'          => 'https://forgedseo.com/#organization',
        'name'         => 'ForgedSEO',
        'url'          => 'https://forgedseo.com',
        'openingHours' => array('Mo,Tu,We,Th,Fr,Sa,Su 09:00-17:00'),
        'logo'         => array(
            '@type' => 'ImageObject',
            '@id'   => 'https://forgedseo.com/#logo',
            'url'   => 'https://forgedseo.com/wp-content/uploads/2026/03/cropped-forged-seo-favicon.png',
        ),
    ),
    'WebSite' => array(
        '@type' => 'WebSite',
        '@id'   => 'https://forgedseo.com/#website',
        'url'   => 'https://forgedseo.com',
    ),
    'WebPage' => array(
        '@type' => 'WebPage',
        '@id'   => 'https://forgedseo.com/blog/#webpage',
        'url'   => 'https://forgedseo.com/blog/',
    ),
);

fseo_test_reset();
$enriched = forgedseo_core_schema_enrich_graph($rm);
$pub = $enriched['publisher'];
$types = is_array($pub['@type']) ? $pub['@type'] : array($pub['@type']);
fseo_assert(in_array('Organization', $types, true), 'ProfessionalService also typed Organization', $passes, $failures);
fseo_assert(in_array('ProfessionalService', $types, true), 'ProfessionalService type preserved', $passes, $failures);
fseo_assert(!isset($pub['openingHours']), 'Invented openingHours stripped', $passes, $failures);
fseo_assert(!empty($pub['sameAs']), 'Enriched org has sameAs', $passes, $failures);
fseo_assert(strpos($pub['logo']['url'], 'forged-seo-s-logo-dim-1.png') !== false, 'Enriched logo uses brand mark', $passes, $failures);
fseo_assert($pub['logo']['@id'] === 'https://forgedseo.com/#logo', 'Rank Math #logo @id preserved', $passes, $failures);
fseo_assert($enriched['WebSite']['@type'] === 'WebSite', 'WebSite node left in place', $passes, $failures);
fseo_assert(!isset($enriched['FAQPage']), 'No FAQPage on views without accordion', $passes, $failures);

// --- FAQPage injected only with visible FAQ ---
fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'service';
$GLOBALS['fseo_test']['post_content'] = '<!-- wp:pattern {"slug":"forgedseo/page-service"} /-->';
$service_graph = forgedseo_core_schema_enrich_graph(array());
fseo_assert(isset($service_graph['FAQPage']), 'Service graph includes FAQPage', $passes, $failures);
fseo_assert(isset($service_graph['organization']) || isset($service_graph['FAQPage']), 'Service graph includes nodes', $passes, $failures);
$faq = $service_graph['FAQPage'];
fseo_assert($faq['@type'] === 'FAQPage', 'FAQPage @type', $passes, $failures);
fseo_assert(strpos((string) $faq['@id'], '/service/') !== false, 'Service FAQPage @id uses the service URL', $passes, $failures);
fseo_assert(!empty($faq['mainEntity']) && count($faq['mainEntity']) === count(forgedseo_core_faq_items('service')), 'FAQPage mainEntity count matches visible FAQ', $passes, $failures);
fseo_assert($faq['mainEntity'][0]['@type'] === 'Question', 'FAQ entity is Question', $passes, $failures);
fseo_assert($faq['mainEntity'][0]['acceptedAnswer']['@type'] === 'Answer', 'FAQ answer type', $passes, $failures);
$faq_json = wp_json_encode($faq);
fseo_assert(strpos($faq_json, '<a ') === false, 'FAQ JSON-LD has no raw HTML anchors', $passes, $failures);

// Second enrich does not duplicate FAQPage
$again = forgedseo_core_schema_enrich_graph($service_graph);
$faq_nodes = 0;
foreach ($again as $node) {
    if (is_array($node) && forgedseo_core_schema_node_is_type($node, 'FAQPage')) {
        $faq_nodes++;
    }
}
fseo_assert($faq_nodes === 1, 'FAQPage is not duplicated on re-enrich', $passes, $failures);

// AIOSEO-style list graph
fseo_test_reset();
$GLOBALS['fseo_test']['is_front_page'] = true;
$GLOBALS['fseo_test']['post_content'] = '<!-- wp:pattern {"slug":"forgedseo/home"} /-->';
$list = forgedseo_core_schema_enrich_graph(
    array(
        array('@type' => 'WebSite', '@id' => 'https://forgedseo.com/#website'),
    )
);
fseo_assert(forgedseo_core_schema_graph_is_list($list), 'AIOSEO graph stays a list', $passes, $failures);
$has_org = false;
$has_faq = false;
foreach ($list as $node) {
    if (is_array($node) && forgedseo_core_schema_item_is_organization($node)) {
        $has_org = true;
    }
    if (is_array($node) && forgedseo_core_schema_node_is_type($node, 'FAQPage')) {
        $has_faq = true;
    }
}
fseo_assert($has_org, 'List graph gained Organization', $passes, $failures);
fseo_assert($has_faq, 'Home list graph gained FAQPage', $passes, $failures);

// Fallback encode
$json = forgedseo_core_schema_json_encode(
    array(
        '@context' => 'https://schema.org',
        '@graph'   => array(forgedseo_core_organization_node()),
    )
);
fseo_assert($json !== '' && strpos($json, '</script>') === false, 'JSON-LD encode has no script break', $passes, $failures);
json_decode($json, true);
fseo_assert(json_last_error() === JSON_ERROR_NONE, 'JSON-LD encode is valid JSON', $passes, $failures);

// --- llms.txt ---
$llms = forgedseo_core_llms_txt_body();
fseo_assert(strpos($llms, '# ForgedSEO') === 0, 'llms.txt starts with H1', $passes, $failures);
fseo_assert(stripos($llms, 'services') !== false, 'llms.txt mentions services', $passes, $failures);
fseo_assert(stripos($llms, 'service area') !== false, 'llms.txt mentions service area', $passes, $failures);
fseo_assert(stripos($llms, 'Booking:') !== false, 'llms.txt mentions booking', $passes, $failures);
fseo_assert(strpos($llms, 'https://forgedseo.com/service/') !== false, 'llms.txt links Managed Service', $passes, $failures);
fseo_assert(strpos($llms, 'https://forgedseo.com/enterprise/') !== false, 'llms.txt links Enterprise', $passes, $failures);
fseo_assert(strpos($llms, 'https://forgedseo.com/about/') !== false, 'llms.txt links About', $passes, $failures);
fseo_assert(strpos($llms, 'https://forgedseo.com/blog/') !== false, 'llms.txt links Blog', $passes, $failures);
fseo_assert(strpos($llms, forgedseo_core_checkout_url()) !== false, 'llms.txt includes checkout URL', $passes, $failures);
fseo_assert(strpos($llms, forgedseo_core_organization_email()) !== false, 'llms.txt includes support email', $passes, $failures);
fseo_assert(strpos($llms, '350+') !== false, 'llms.txt includes grounded pilot stat', $passes, $failures);
fseo_assert(strpos($llms, 'linkedin.com') === false, 'llms.txt does not invent LinkedIn', $passes, $failures);
fseo_assert(strpos($llms, 'guarantee') === false || strpos($llms, 'does not add rankings guarantees') !== false, 'llms.txt does not claim ranking guarantees', $passes, $failures);
fseo_assert(strlen($llms) > 800, 'llms.txt is substantial prose, not an empty stub', $passes, $failures);

fseo_test_reset();
$_SERVER['REQUEST_URI'] = '/llms.txt';
$GLOBALS['fseo_test']['request_uri'] = '/llms.txt';
fseo_assert(forgedseo_core_is_llms_txt_request(), '/llms.txt is detected', $passes, $failures);
$_SERVER['REQUEST_URI'] = '/about/';
fseo_assert(!forgedseo_core_is_llms_txt_request(), '/about/ is not llms.txt', $passes, $failures);

$_SERVER['REQUEST_URI'] = '/llms.txt';
$req = forgedseo_core_llms_request(array('error' => '404', 'pagename' => 'llms-txt'));
fseo_assert(!empty($req[forgedseo_core_llms_query_var()]), 'request() marks llms query var', $passes, $failures);
fseo_assert(!isset($req['error']), 'request() clears 404 for llms.txt', $passes, $failures);

// --- Meta descriptions for the five scan misses ---
$pages = forgedseo_core_page_meta_descriptions();
$cats = forgedseo_core_category_meta_descriptions();
fseo_assert(isset($pages['terms'], $pages['privacy-policy']), 'Legal page descriptions exist', $passes, $failures);
fseo_assert(
    isset($cats['managed-service'], $cats['enterprise-paas'], $cats['knowledge-base-to-seo-content']),
    'Category descriptions exist for the three scan misses',
    $passes,
    $failures
);

foreach (array_merge($pages, $cats) as $slug => $desc) {
    $len = strlen($desc);
    fseo_assert($len >= 70 && $len <= 180, "Meta description length for {$slug} is {$len} (want 70-180)", $passes, $failures);
    fseo_assert(substr($desc, -1) === '.', "Meta description for {$slug} is a complete sentence", $passes, $failures);
}

fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'terms';
fseo_assert(forgedseo_core_current_fallback_meta_description() === $pages['terms'], 'Terms fallback description', $passes, $failures);
fseo_assert(forgedseo_core_filter_meta_description('') === $pages['terms'], 'Empty Rank Math description is filled for terms', $passes, $failures);
fseo_assert(forgedseo_core_filter_meta_description('Custom from Rank Math') === 'Custom from Rank Math', 'Non-empty Rank Math description is kept', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_category'] = true;
$GLOBALS['fseo_test']['term_slug'] = 'managed-service';
fseo_assert(forgedseo_core_current_fallback_meta_description() === $cats['managed-service'], 'Category fallback description', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_page'] = true;
$GLOBALS['fseo_test']['post_name'] = 'service';
fseo_assert(forgedseo_core_current_fallback_meta_description() === $pages['service'], 'Service fallback description matches canonical marketing copy', $passes, $failures);

fseo_test_reset();
$GLOBALS['fseo_test']['is_front_page'] = true;
fseo_assert(forgedseo_core_current_fallback_meta_description() === $pages['home'], 'Front page fallback description', $passes, $failures);

echo "Passed: {$passes}" . PHP_EOL;
if ($failures) {
    echo "Failed: " . count($failures) . PHP_EOL;
    foreach ($failures as $failure) {
        echo " - {$failure}" . PHP_EOL;
    }
    exit(1);
}

echo "Failed: 0" . PHP_EOL;
exit(0);
