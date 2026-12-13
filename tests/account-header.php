<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The account header draws the name band and the page heading and no tab list of its own:
 * core draws the menu. Runs the real partial on stub core functions.
 * Usage:  php tests/account-header.php
 */

$root = dirname(__DIR__);
$fail = [];

$dom = static function (string $core, string $page) use ($root, &$fail): DOMXPath {
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/lib/account-header-run.php')
        . ' ' . $core . ' ' . escapeshellarg($page) . ' 2>&1');
    if (preg_match('/(Fatal error|Warning|Notice|Deprecated):[^\n]*/', $out, $m)) {
        $fail[] = 'PHP said: ' . $m[0];
    }
    $d = new DOMDocument();
    @$d->loadHTML('<?xml encoding="utf-8"?><body>' . $out . '</body>');

    return new DOMXPath($d);
};
$count = static fn (DOMXPath $x, string $q): int => $x->query($q)->length;
$cls   = static fn (string $c): string => "//*[contains(concat(' ', normalize-space(@class), ' '), ' $c ')]";

$new = $dom('1', 'user-profile');
if ($count($new, $cls('sf-account-head')) !== 1) {
    $fail[] = 'core nav: the name band is missing';
}
if ($count($new, $cls('sf-account-tabs')) !== 0 || $count($new, $cls('sf-settings-nav')) !== 0) {
    $fail[] = 'core nav: the header still prints its own tab lists';
}
if ($count($new, $cls('sf-manage-head')) !== 1) {
    $fail[] = 'core nav: the page heading is missing';
}

if ($count($dom('1', 'user-api_access'), $cls('sf-manage-head')) !== 1) {
    $fail[] = 'API access has no page heading';
}

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
