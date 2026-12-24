<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Render the home and listing heads with core to catch duplicate tags and graph nodes.
 * Usage: SHOPCLASS_CORE=/path/to/shopclass/ php tests/head.php
 */

declare(strict_types=1);

use mindstellar\seo\PageGraph;

$core = rtrim((string) (getenv('SHOPCLASS_CORE') ?: getenv('OSC_CORE') ?: dirname(__DIR__, 2) . '/shopclass'), '/') . '/';
require_once $core . 'tests/lib/boot.php';
require_once $core . 'tests/lib/harness.php';
require_once $core . 'tests/lib/listing-form-stubs.php';

symlink(dirname(__DIR__), osc_themes_path() . 'storefront');
WebThemes::getInstance()->setCurrentTheme('storefront');
osc_set_preference('pageTitle', 'Example Site');
osc_set_preference('pageDesc', 'A site.');
osc_set_preference('logo', 'test.png', 'storefront');
osc_set_preference('version', WebThemes::getInstance()->loadThemeInfo('storefront')['version'], 'storefront');
test_locales(['en_US']);
test_visit();
require dirname(__DIR__) . '/functions.php';

$head = static function (): string {
    ob_start();
    osc_current_web_theme_path('common/head.php');

    return (string) ob_get_clean();
};

$html = $head();
pin('one title for sharing', 1, substr_count($html, 'property="og:title"'));
pin('one Twitter card', 1, substr_count($html, 'name="twitter:card"'));
pin('one JSON-LD graph', 1, substr_count($html, 'type="application/ld+json"'));
pin('one feed link', 1, substr_count($html, 'type="application/rss+xml"'));
check('the share image uses the Storefront logo', str_contains($html, 'property="og:image" content="' . osc_base_url() . 'oc-content/uploads/test.png"'));

osc_set_preference('comment_ratings', '0');
listing_form_setting(['price' => 'optional']);
test_instance(Category::class, new class extends Category {
    public function __construct()
    {
    }

    public function findByPrimaryKey($categoryID, $locale = '')
    {
        return ['pk_i_id' => '3', 'fk_i_parent_id' => null, 's_name' => 'Vans', 'b_price_enabled' => '1'];
    }
});
test_instance(Currency::class, new class extends Currency {
    public function listAll()
    {
        return [['pk_c_code' => 'EUR', 's_name' => 'Euro', 'b_enabled' => '1', 'i_decimals' => '2']];
    }
});
$item = [
    'pk_i_id' => '9', 'fk_i_category_id' => '3', 'b_active' => '1', 'b_enabled' => '1', 'b_spam' => '0',
    's_category_name' => 'Vans', 's_contact_name' => 'Ana',
    'i_price' => '125500000', 'fk_c_currency_code' => 'EUR',
    'locale' => ['en_US' => ['s_title' => 'Red van', 's_description' => 'Runs well.']],
];
foreach (['active' => ['2999-01-01', 'InStock'], 'expired' => ['2000-01-01', 'OutOfStock']] as $status => [$expiry, $stock]) {
    harness_section("$status listing");
    test_instance(View::class, null);
    test_visit(['page' => 'item', 'id' => '9']);
    View::getInstance()->_exportVariableToView('item', $item + ['dt_expiration' => "$expiry 00:00:00"]);
    View::getInstance()->_exportVariableToView('canonical', 'https://example.test/item-9');
    View::getInstance()->_exportVariableToView('resources', []);

    $html = $head();
    foreach (['type', 'site_name', 'locale', 'url', 'title', 'description', 'image'] as $tag) {
        pin("one listing og:$tag", 1, substr_count($html, 'property="og:' . $tag . '"'));
    }
    pin('one listing Twitter card', 1, substr_count($html, 'name="twitter:card"'));
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $scripts);
    pin('one listing graph', 1, count($scripts[1]));
    $nodes = [];
    foreach ($scripts[1] as $script) {
        $data = json_decode($script, true, 512, JSON_THROW_ON_ERROR);
        $nodes = array_merge($nodes, $data['@graph']);
    }
    $counts = array_count_values(array_column($nodes, '@type'));
    pin('one breadcrumb trail', 1, $counts['BreadcrumbList'] ?? 0);
    pin('one product by default', 1, $counts['Product'] ?? 0);
    $product = array_column($nodes, null, '@type')['Product'] ?? [];
    pin('offer availability', "https://schema.org/$stock", $product['offers']['availability'] ?? null);
}

// Before 7.3 the theme prints the tags and the site has no switches.
if (class_exists(PageGraph::class)) {
    osc_set_preference(PageGraph::SOCIAL_PREFERENCE, '0');
    osc_set_preference(PageGraph::JSONLD_PREFERENCE, '0');
    $html = $head();
    check('the theme respects both switches', !str_contains($html, 'og:') && !str_contains($html, 'twitter:card') && !str_contains($html, 'application/ld+json'));
}

exit(harness_result());
