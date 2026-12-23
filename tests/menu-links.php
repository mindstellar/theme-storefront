<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Sign in, Register and Post a listing print once: a saved main menu that holds them shows them in its
 * own order and the header leaves out its copies; with no saved menu, or signed in, the header is as before.
 * The footer skips its links the saved footer menu holds, and its post button when the menu holds the post
 * link or the setting is off. The search sidebar button has its own translation entry, and
 * a search_sidebar widget replaces the post box. Runs the real views on stub cores.
 * Usage:  php tests/menu-links.php
 */

$root = dirname(__DIR__);
$fail = [];
$pin  = static function (string $what, $want, $got) use (&$fail): void {
    if ($want !== $got) {
        $fail[] = $what . "\n    want " . json_encode($want) . "\n    got  " . json_encode($got);
    }
};

$render = static function (array $case) use ($root, &$fail): string {
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/lib/menu-links-run.php')
        . ' ' . escapeshellarg(json_encode($case)) . ' 2>&1');
    if (preg_match('/(Fatal error|Warning|Notice|Deprecated):[^\n]*/', $out, $m)) {
        $fail[] = 'PHP said: ' . $m[0];
    }

    return $out;
};
// The header nav's links as "label -> href", with [cta] / [login] / [register] marking the theme's own.
$nav = static function (array $case) use ($render): array {
    $html = $render($case + ['view' => 'header']);
    preg_match('#<nav id="sf-nav".*?</nav>#s', $html, $m);
    preg_match_all('#<a class="([^"]*)"[^>]*href="([^"]*)"[^>]*>(.*?)</a>#s', $m[0] ?? '', $links, PREG_SET_ORDER);
    $out = [];
    foreach ($links as $l) {
        $mark = preg_match('/sf-nav__(cta|login|register)\b/', $l[1], $k) ? ' [' . $k[1] . ']' : '';
        if (strpos($l[1], 'sf-account__item') === false) {
            $out[] = trim(strip_tags($l[3])) . ' -> ' . html_entity_decode($l[2]) . $mark;
        }
    }

    return $out;
};
$item = static fn (string $label, string $url): array => ['label' => $label, 'url' => $url];

$friendly = [$item('Register', 'http://localhost/user/register'), $item('Sign in', 'http://localhost/user/login'), $item('Publish a listing', 'http://localhost/item/new')];
$plain    = [$item('Register', 'http://localhost/index.php?page=register&action=register'), $item('Sign in', 'http://localhost/index.php?page=login'), $item('Publish a listing', 'http://localhost/index.php?page=item&action=item_add')];
$theme    = ['Sign in -> http://localhost/user/login [login]', 'Register -> http://localhost/user/register [register]', 'Post a listing -> http://localhost/item/new [cta]'];

$pin('no saved main menu: the theme prints its own links', $theme, $nav([]));
$pin('saved main menu holds all three: each once, in menu order', [
    'Register -> http://localhost/user/register', 'Sign in -> http://localhost/user/login', 'Publish a listing -> http://localhost/item/new',
], $nav(['main' => $friendly]));
$pin('plain URLs on both sides', [
    'Register -> http://localhost/index.php?page=register&action=register', 'Sign in -> http://localhost/index.php?page=login',
    'Publish a listing -> http://localhost/index.php?page=item&action=item_add',
], $nav(['main' => $plain, 'friendly' => false]));
$pin('a menu with plain URLs on a friendly site still counts', 3, count($nav(['main' => $plain])));
$pin('a menu without them leaves the theme links', array_merge(['Home -> http://localhost/'], $theme), $nav(['main' => [$item('Home', 'http://localhost/')]]));
$pin('only Sign in in the menu', [
    'Sign in -> http://localhost/user/login', 'Register -> http://localhost/user/register [register]', 'Post a listing -> http://localhost/item/new [cta]',
], $nav(['main' => [$friendly[1]]]));
$pin('signed in: account menu stays, the menu post link replaces the button', ['Publish a listing -> http://localhost/item/new'], $nav(['main' => [$friendly[2]], 'logged' => true]));
$pin('signed in, no saved menu: the button stays', ['Post a listing -> http://localhost/item/new [cta]'], $nav(['logged' => true]));
$pin('posting off: no button', ['Sign in -> http://localhost/user/login [login]', 'Register -> http://localhost/user/register [register]'], $nav(['post' => false]));
if (strpos($render(['logged' => true, 'main' => $friendly]), 'class="sf-account"') === false) {
    $fail[] = 'signed in: the account menu is gone';
}

$footer = $render(['view' => 'footer', 'footer' => [$item('Contact us', 'http://localhost/index.php?page=contact')]]);
$pin('footer: its Contact link gives way to the saved footer menu', 0, substr_count($footer, '>Contact</a>'));
$pin('footer: the saved menu link shows', 1, substr_count($footer, '>Contact us</a>'));
$pin('footer: no saved menu keeps Contact', 1, substr_count($render(['view' => 'footer']), '>Contact</a>'));

$cta = static fn (array $case): int => substr_count($render($case + ['view' => 'footer']), 'sf-footer__cta');
$pin('footer: the post button shows by default', 1, $cta([]));
$pin('footer: the post button gives way to the saved footer menu', 0, $cta(['footer' => [$friendly[2]]]));
$pin('footer: a plain post link in the menu counts too', 0, $cta(['footer' => [$plain[2]]]));
$pin('footer: an unrelated menu keeps the button', 1, $cta(['footer' => [$friendly[1]]]));
$pin('footer: the setting turns the button off', 0, $cta(['prefs' => ['footer_post_button' => '0']]));
$pin('footer: the setting on keeps it', 1, $cta(['prefs' => ['footer_post_button' => '1']]));
$pin('footer: posting off, no button', 0, $cta(['post' => false]));
$pin('footer: the button icon carries its class', 1, substr_count($render(['view' => 'footer']), 'class="sf-btn__icon"'));
$pin('the logo links to the translated home page', 1, substr_count($render(['view' => 'header']), 'class="sf-logo" href="/es/"'));
$pin('header: the post button icon carries its class', 1, substr_count($render(['view' => 'header']), 'class="sf-btn__icon"'));

// A translation set only on the "search sidebar button" context renames only that button.
$po = file_get_contents("$root/languages/en_US/theme.po");
$ctx = "msgctxt \"search sidebar button\"\nmsgid \"Post a listing\"\nmsgstr \"Post a listing\"";
$pin('the catalogue has the search sidebar button entry', 1, substr_count($po, $ctx));
$poFile = tempnam(sys_get_temp_dir(), 'sf-po');
file_put_contents($poFile, str_replace($ctx, str_replace('msgstr "Post a listing"', 'msgstr "Sell yours"', $ctx), $po));
$side = $render(['view' => 'search-sidebar', 'po' => $poFile]);
$pin('search submits the language once', 1, substr_count($side, 'name="lang" value="es"'));
preg_match('#<div class="sf-filters__promo">.*?</div>#s', $side, $box);
$pin('search sidebar: the button reads its own entry', 1, substr_count($box[0] ?? '', '>Sell yours</a>'));
$pin('search sidebar: the default box shows once', 1, substr_count($side, 'sf-filters__promo'));
$pin('header: its post button keeps the shared entry', 1, substr_count($render(['view' => 'header', 'po' => $poFile]), 'Post a listing'));
$pin('footer: its post links keep the shared entry', 0, substr_count($render(['view' => 'footer', 'po' => $poFile]), 'Sell yours'));
unlink($poFile);

$box = static fn (string $html): int => substr_count($html, 'sf-filters__promo');
$withWidget = $render(['view' => 'search-sidebar', 'widgets' => ['search_sidebar' => '<div class="my-widget">Not listed?</div>']]);
$pin('search sidebar: a widget replaces the default box', 0, $box($withWidget));
$pin('search sidebar: the widget prints once', 1, substr_count($withWidget, '<div class="my-widget">Not listed?</div>'));
$pin('search sidebar: an empty location keeps the default box', 1, $box($render(['view' => 'search-sidebar', 'widgets' => ['search_sidebar' => "  \n "]])));
$pin('search sidebar: a footer widget does not replace the box', 1, $box($render(['view' => 'search-sidebar', 'widgets' => ['footer' => '<p>x</p>']])));

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "OK  menu links\n";
