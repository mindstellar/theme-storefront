<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The theme suggests 4:3 photo sizes, and its cards print photos through core's
 * osc_resource_image() with a slot-width hint.
 * Usage:  php tests/photo-sizes.php
 */

$root = dirname(__DIR__);
$fail = [];

$fn = (string) file_get_contents("$root/functions.php");
if (!preg_match("/osc_add_theme_support\(\s*'image-sizes'\s*,\s*array\(([^)]*)\)/", $fn, $m)) {
    $fail[] = 'functions.php does not declare image-sizes';
} else {
    preg_match_all("/'(\w+)'\s*=>\s*'(\d+x\d+)'/", $m[1], $pairs);
    $want = ['thumbnail' => '480x360', 'preview' => '960x720', 'normal' => '1600x1200'];
    if (array_combine($pairs[1], $pairs[2]) != $want) {
        $fail[] = 'image-sizes should be ' . json_encode($want);
    }
}

foreach (['common/loop.php' => 2, 'common/manage-list.php' => 1] as $view => $count) {
    $src = (string) file_get_contents("$root/$view");
    if (strpos($src, 'osc_resource_thumbnail_url') !== false) {
        $fail[] = "$view still prints the Thumbnail URL";
    }
    if (preg_match_all('/osc_resource_image\(\s*array\(.*?\'sizes\'\s*=>/s', $src) < $count) {
        $fail[] = "$view should call osc_resource_image() with sizes $count time(s)";
    }
}

if (!preg_match('/^Requires Shopclass:\s*7\.3\.0\s*$/m', (string) file_get_contents("$root/index.php"))) {
    $fail[] = 'index.php should require Shopclass 7.3.0';
}

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
