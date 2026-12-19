<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

use mindstellar\seo\PageGraph;

$core = rtrim((string) (getenv('SHOPCLASS_CORE') ?: getenv('OSC_CORE') ?: dirname(__DIR__, 2) . '/shopclass'), '/') . '/';
require_once $core . 'tests/lib/boot.php';
require_once $core . 'tests/lib/harness.php';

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

osc_set_preference(PageGraph::SOCIAL_PREFERENCE, '0');
osc_set_preference(PageGraph::JSONLD_PREFERENCE, '0');
$html = $head();
check('the theme respects both switches', !str_contains($html, 'og:') && !str_contains($html, 'twitter:card') && !str_contains($html, 'application/ld+json'));

exit(harness_result());
