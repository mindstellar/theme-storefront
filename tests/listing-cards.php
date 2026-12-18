<?php
/*
 * Storefront — listing cards.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

// Render two cards. A URL that changes on each call catches both repeated
// calls within a card and accidental reuse across cards.
final class View
{
    public static array $data = [];

    public static function getInstance(): self
    {
        return new self();
    }

    public function _exists($key): bool
    {
        return isset(self::$data[$key]);
    }

    public function _get($key): mixed
    {
        return self::$data[$key];
    }
}

function osc_has_items(): bool { return ++$GLOBALS['row'] <= 2; }
function osc_has_premiums(): bool { return osc_has_items(); }
function osc_has_latest_items(): bool { return osc_has_items(); }
function osc_item_url(): string { return '/item/' . ++$GLOBALS['urls']; }
function osc_premium_url(): string { return '/featured/' . ++$GLOBALS['urls']; }
function osc_item_description(): string { return 'Text'; }
function osc_images_enabled_at_items(): bool { return false; }
function osc_item_is_active(): bool { return true; }
function osc_item_is_enabled(): bool { return true; }
function osc_item_is_expired(): bool { return false; }
function osc_item_is_spam(): bool { return false; }
function osc_item_is_highlighted(): bool { return false; }
function osc_item_is_premium(): bool { return false; }
function osc_item_is_urgent(): bool { return false; }
function osc_item_category(): string { return ''; }
function osc_item_formated_price(): string { return '£5'; }
function osc_item_title(): string { return 'Bike'; }
function osc_item_city(): string { return 'York'; }
function osc_item_pub_date(): string { return '2026-12-01'; }
function osc_item_edit_url(): string { return '/edit'; }
function osc_item_delete_url(): string { return '/delete'; }
function osc_premium_category(): string { return ''; }
function osc_premium_formated_price(): string { return '£5'; }
function osc_premium_title(): string { return 'Bike'; }
function osc_premium_city(): string { return 'York'; }
function osc_premium_pub_date(): string { return '2026-12-01'; }
function osc_format_date($value): string { return $value; }
function osc_esc_html($value): string { return htmlspecialchars($value); }
function __($value): string { return $value; }
function _e($value): void { echo $value; }
function storefront_distance_search(): bool { return false; }
function storefront_icon(): string { return ''; }
function storefront_excerpt($value): string { return $value; }

$fail = [];
foreach (['grid' => 'items', 'owner' => 'items', 'latest' => 'latestItems', 'featured' => 'premiums'] as $case => $type) {
    View::$data = ['listType' => $type, 'sfCardOwner' => $case === 'owner'];
    $row = $urls = 0;
    ob_start();
    require __DIR__ . '/../common/loop.php';
    $html = ob_get_clean();

    $path = $type === 'premiums' ? '/featured/' : '/item/';
    $links = $case === 'owner' ? 3 : 2;
    if ($urls !== 2 || substr_count($html, 'href="' . $path . '1"') !== $links || substr_count($html, 'href="' . $path . '2"') !== $links) {
        $fail[] = "$case URLs";
    }
}
if ($fail) {
    fwrite(STDERR, 'FAIL ' . implode(', ', $fail) . PHP_EOL);
    exit(1);
}
echo "PASS listing cards\n";
