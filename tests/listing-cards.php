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
function osc_item(): array { return ['pk_i_id' => $GLOBALS['row']]; }
function osc_item_url(): string { return '/item/' . ++$GLOBALS['urls']; }
function osc_premium_url(): string { return '/featured/' . ++$GLOBALS['urls']; }
function osc_item_description(): string { return 'Text ' . ++$GLOBALS['descriptions']; }
function osc_current_web_theme(): string { return $GLOBALS['theme']; }
function osc_is_search_page(): bool { return true; }
function osc_search_show_as(): string { return $GLOBALS['layout']; }
function osc_apply_filter($name, $value)
{
    if ($name === 'storefront_grid_descriptions') {
        return $GLOBALS['keep'];
    }

    return ($GLOBALS['said'][$name] ?? []) + $value;
}
function storefront_state_class(string $class): string { return $class === 'pending' ? 'muted' : $class; }
function osc_images_enabled_at_items(): bool { return false; }
function osc_item_is_active(): bool { return true; }
function osc_item_is_enabled(): bool { return $GLOBALS['enabled']; }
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

$enabled = true;
$said = [];
$fail = [];
foreach ([
    'grid'     => ['items', 'storefront', 'gallery', false, 0],
    'owner'    => ['items', 'storefront', 'gallery', false, 0],
    'latest'   => ['latestItems', 'storefront', 'gallery', false, 0],
    'featured' => ['premiums', 'storefront', 'gallery', false, 0],
    'list'     => ['items', 'storefront', 'list', false, 2],
    'child'    => ['items', 'child', 'gallery', false, 2],
    'opt-in'   => ['items', 'storefront', 'gallery', true, 2],
] as $case => [$type, $theme, $layout, $keep, $count]) {
    View::$data = ['listType' => $type, 'sfCardOwner' => $case === 'owner'];
    $row = $urls = $descriptions = 0;
    ob_start();
    require __DIR__ . '/../common/loop.php';
    $html = ob_get_clean();

    $path = $type === 'premiums' ? '/featured/' : '/item/';
    $links = $case === 'owner' ? 3 : 2;
    if ($urls !== 2 || substr_count($html, 'href="' . $path . '1"') !== $links || substr_count($html, 'href="' . $path . '2"') !== $links) {
        $fail[] = "$case URLs";
    }
    if ($descriptions !== $count || substr_count($html, '<p class="sf-card__desc">Text ') !== $count) {
        $fail[] = "$case descriptions";
    }
}
// An owner's card for a listing that is off: core's filters give the reason and take Edit away.
$enabled = false;
$card = static function (array $said): string {
    $GLOBALS['said'] = $said;
    View::$data = ['listType' => 'items', 'sfCardOwner' => true];
    $GLOBALS['row'] = 1;
    ob_start();
    require __DIR__ . '/../common/loop.php';

    return ob_get_clean();
};
$html = $card([]);
if (!str_contains($html, 'Blocked') || !str_contains($html, 'href="/edit"')) {
    $fail[] = 'a blocked card before 7.3';
}
$html = $card(['listing_row_badges' => ['status' => ['label' => 'Awaiting review', 'class' => 'pending']]]);
if (!str_contains($html, 'Awaiting review') || str_contains($html, 'Blocked') || !str_contains($html, 'href="/edit"')) {
    $fail[] = 'the reason on a card';
}
$html = $card(['listing_row_actions' => ['edit' => null]]);
if (!str_contains($html, 'Blocked') || str_contains($html, 'href="/edit"')) {
    $fail[] = 'a card without Edit';
}
if ($fail) {
    fwrite(STDERR, 'FAIL ' . implode(', ', $fail) . PHP_EOL);
    exit(1);
}
echo "PASS listing cards\n";
