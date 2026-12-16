<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Storefront's real item-post.php on real Shopclass core: one call prints core's groups with their legends and the
 * fields in core's order with the theme's classes; a field or group with nothing to ask prints nothing.
 * Needs a scratch database (core's test helpers).
 * Usage:  SHOPCLASS_CORE=/path/to/shopclass/ php tests/listing-form.php
 */

$root = dirname(__DIR__);
$fail = [];
$pin  = static function (string $what, $want, $got) use (&$fail): void {
    if ($want !== $got) {
        $fail[] = $what . "\n    want " . json_encode($want) . "\n    got  " . json_encode($got);
    }
};
$run = static function (array $case = []) use ($root): string {
    $cmd = [PHP_BINARY, $root . '/tests/lib/listing-form-run.php', json_encode($case)];
    $out = (string) shell_exec(implode(' ', array_map('escapeshellarg', $cmd)) . ' 2>&1');
    $r   = json_decode(substr($out, (int) strpos($out, '{"html"')), true);
    if (!is_array($r)) {
        fwrite(STDERR, "FAIL\n  the page run crashed:\n" . $out . "\n");
        exit(1);
    }

    return $r['html'];
};
/** Group legends, the custom-field hook and field wrappers, in page order. */
$seq = static function (string $html): array {
    preg_match_all('#<legend class="oe-item-form__legend">(.*?)</legend>|class="oe-item-field oe-item-field--([a-z_]+)|(id="plugin-hook")#', $html, $m, PREG_SET_ORDER);

    return array_map(static fn (array $x): string => ($x[3] ?? '') !== '' ? 'hook' : (($x[2] ?? '') !== '' ? $x[2] : 'h:' . $x[1]), $m);
};
$form = static fn (string $html): string => explode('</form>', explode('id="item-post"', $html)[1] ?? '')[0];

$html = $run();
$pin('the listing form keeps the language once', 1, substr_count($html, 'name=lang value=es'));
$pin('one call prints core groups, legends and fields in core order, custom fields after Description', [
    'h:General information', 'title', 'description', 'hook', 'price', 'photos',
    'h:Listing location', 'location', 'city_area', 'address',
    'h:Your contact information', 'contact_name', 'contact_email', 'contact_phone',
], $seq($html));
$pin('the theme prints no heading and no field label of its own but Category', [0, ['Category*']], [
    preg_match_all('#<h[2-6]#', $form($html)),
    (static function (string $form): array {
        preg_match_all('#<label(?![^>]*(?:oe-item-field|osc-uploader|oe-sr-only))[^>]*>(.*?)</label>#s', $form, $m);

        return array_map('strip_tags', $m[1]);
    })($form($html)),
]);
$pin('the category picker comes before the groups, the submit button after', true,
    strpos($html, 'id="catId"') < strpos($html, '<fieldset') && strrpos($html, '</fieldset>') < strpos($html, 'type="submit"'));
$pin('fields get the theme classes', [true, true], [
    str_contains($html, 'oe-item-field--title oe-item-field--full sf-field"'), str_contains($html, 'oe-item-field__req sf-req'),
]);
$pin('Price, City area and Address are half width', [true, true, true], [
    str_contains($html, 'oe-item-field--price oe-item-field--half'), str_contains($html, 'oe-item-field--city_area oe-item-field--half'),
    str_contains($html, 'oe-item-field--address oe-item-field--half'),
]);

$html = $run(['logged' => true, 'rules' => ['contact_phone' => ['mode' => 'off']]]);
$pin('a signed-in poster with Phone Off gets no contact group, legend and all', [false, false], [
    str_contains($html, 'oe-item-form__group--contact'), str_contains($html, 'Your contact information'),
]);
$html = $run(['logged' => true]);
$pin('a signed-in poster still sees Phone, so the group shows', ['h:Your contact information', 'contact_phone'], array_slice($seq($html), -2));

$html = $run(['order' => ['description', 'title', 'photos', 'price', 'address', 'location', 'city_area', 'contact_phone', 'contact_name', 'contact_email'], 'rules' => ['city_area' => ['mode' => 'off']]]);
$pin('a saved order is followed within each group; City area set Off is not printed', [
    'h:General information', 'description', 'hook', 'title', 'photos', 'price',
    'h:Listing location', 'address', 'location',
    'h:Your contact information', 'contact_phone', 'contact_name', 'contact_email',
], $seq($html));

$html = $run(['words' => ['address' => ['label' => 'Street', 'help' => 'Buyers see it on the listing.']]]);
$pin('Address takes its saved label and help', [true, true], [
    str_contains($html, 'for="address">Street</label>'), str_contains($html, 'id="address-help">Buyers see it on the listing.'),
]);

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
