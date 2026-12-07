<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Runs inc/place-field.php's one-time style mapping on stub preferences and prints what it wrote as JSON.
 * Usage: php tests/lib/place-field-run.php
 */

$root   = dirname(__DIR__, 2);
$prefs  = [];
$writes = [];

function osc_get_preference($key, $section = 'osclass')
{
    return $GLOBALS['prefs'][$section . '/' . $key] ?? '';
}
function osc_set_preference($key, $value = '', $section = 'osclass')
{
    $GLOBALS['writes'][] = $section . '/' . $key . '=' . $value;
    $GLOBALS['prefs'][$section . '/' . $key] = $value;
}

require $root . '/inc/place-field.php';

$out = ['map' => []];
// Each case: the theme's choice and the core setting already saved; init runs twice.
foreach (['dropdown' => ['dropdown', ''], 'autocomplete' => ['autocomplete', ''], 'saved' => ['dropdown', 'single']] as $case => [$theme, $core]) {
    $prefs  = ['storefront/location_input_type' => $theme, 'osclass/item_place_style' => $core];
    $writes = [];
    storefront_map_place_style();
    storefront_map_place_style();
    $out['map'][$case] = ['style' => $prefs['osclass/item_place_style'], 'writes' => $writes];
}

echo json_encode($out);
