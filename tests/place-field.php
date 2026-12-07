<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The Location field: the old dropdown choice moves to core's style setting once, and the skin
 * uses theme tokens only.
 * Usage:  php tests/place-field.php
 */

$root = dirname(__DIR__);
$fail = [];
$pin  = static function (string $what, $want, $got) use (&$fail): void {
    if ($want !== $got) {
        $fail[] = $what . "\n    want " . json_encode($want) . "\n    got  " . json_encode($got);
    }
};

preg_match_all('/([^{}]*\.oe-place[^{}]*)\{([^{}]*)\}/', (string) file_get_contents("$root/css/storefront.css"), $rules, PREG_SET_ORDER);
foreach ($rules as $r) {
    if (preg_match('/#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/', $r[2])) {
        $fail[] = 'colour literal in ' . trim($r[1]);
    }
    if (preg_match('/box-shadow\s*:(?![^;]*var\()[^;]*[1-9]/', $r[2])) {
        $fail[] = 'raw shadow in ' . trim($r[1]);
    }
}

$json = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/lib/place-field-run.php'));
$new  = (array) json_decode((string) $json, true);
$pin('a theme dropdown site gets the core dropdown, and the next request writes nothing', ['dropdown', ['osclass/item_place_style=dropdown', 'storefront/place_style_mapped=1']], [$new['map']['dropdown']['style'] ?? null, $new['map']['dropdown']['writes'] ?? null]);
$pin('an autocomplete site keeps the core default', ['', ['storefront/place_style_mapped=1']], [$new['map']['autocomplete']['style'] ?? null, $new['map']['autocomplete']['writes'] ?? null]);
$pin('a saved core style is never overwritten', ['single', ['storefront/place_style_mapped=1']], [$new['map']['saved']['style'] ?? null, $new['map']['saved']['writes'] ?? null]);

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
