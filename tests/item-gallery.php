<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The listing page gallery prints core's photo sizes: the stage picks from every real size at its slot width
 * with the size of its src, the blurred backdrop and the thumbs take the thumbnail, and the viewer opens on the
 * largest file. The photo list for the script carries the same sizes, and a listing card does too. Runs the real
 * partials on real core.
 * Usage:  SHOPCLASS_CORE=/path/to/shopclass/ php tests/item-gallery.php
 */

$root = dirname(__DIR__);
$fail = [];
$pin  = static function (string $what, $want, $got) use (&$fail): void {
    if ($want !== $got) {
        $fail[] = $what . "\n    want " . json_encode($want) . "\n    got  " . json_encode($got);
    }
};
$run = static function (array $case) use ($root): array {
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tests/lib/item-gallery-run.php')
        . ' ' . escapeshellarg(json_encode($case)) . ' 2>&1');
    $r = json_decode(substr($out, (int) strpos($out, '{"gallery"')), true);
    if (!is_array($r) || preg_match('/(Fatal error|Warning|Notice|Deprecated):/', $out)) {
        fwrite(STDERR, "FAIL\n  the gallery run crashed:\n" . $out . "\n");
        exit(1);
    }

    return $r;
};
/** Every <img> in $html as its attributes, keyed by the first of: stage, backdrop, thumb, lightbox. */
$imgs = static function (string $html): array {
    $doc = new DOMDocument();
    @$doc->loadHTML('<!DOCTYPE html><html><body>' . $html . '</body></html>');
    $out = ['stage' => [], 'backdrop' => [], 'thumb' => [], 'lightbox' => []];
    foreach ($doc->getElementsByTagName('img') as $img) {
        $a = [];
        foreach ($img->attributes as $attr) {
            $a[$attr->name] = $attr->value;
        }
        $kind = isset($a['data-gallery-stage']) ? 'stage' : (isset($a['data-gallery-backdrop']) ? 'backdrop'
            : (isset($a['data-lightbox-img']) ? 'lightbox' : 'thumb'));
        $out[$kind][] = $a;
    }

    return $out;
};
$widths = static fn (string $srcset): array => array_map(static fn (string $c): string => (string) preg_replace('/^.*\s/', '', trim($c)), explode(',', $srcset));
$island = static function (string $html): array {
    preg_match('#<script type="application/json" id="sf-gallery-data">(.*?)</script>#s', $html, $m);

    return (array) json_decode($m[1] ?? '[]', true);
};

$r = $run(['photos' => [[4000, 3000], [300, 200]], 'title' => 'Red "<b>" bike']);
$b = $r['base'];
if (!$r['sizes']) {
    // Shopclass before 7.3: one plain file per image, and the script still gets what it swaps.
    $i = $imgs($r['gallery'] . $r['lightbox']);
    $b = $r['base'];
    $pin('an older core shows the plain files', [$b . '10_preview.jpg', $b . '10_thumbnail.jpg', $b . '10_thumbnail.jpg', $b . '10.jpg'],
        [$i['stage'][0]['src'] ?? null, $i['backdrop'][0]['src'] ?? null, $i['thumb'][0]['src'] ?? null, $i['lightbox'][0]['src'] ?? null]);
    $pin('...with no srcset', false, isset($i['stage'][0]['srcset']));
    $pin('...and the script data', [$b . '11_preview.jpg', '', $b . '11.jpg'],
        [$island($r['lightbox'])[1]['src'] ?? null, $island($r['lightbox'])[1]['srcset'] ?? null, $island($r['lightbox'])[1]['full'] ?? null]);
    if ($fail) {
        fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
        exit(1);
    }
    echo "ok (core without photo sizes)\n";
    exit(0);
}
$i = $imgs($r['gallery'] . $r['lightbox']);
$stage = $i['stage'][0] ?? [];
$pin('the stage lists every real size of the photo', ['480w', '960w', '1600w', '4000w'], $widths($stage['srcset'] ?? ''));
$pin('the stage src is the preview, with its real size, not a made-up 800x600', [$b . '10_preview.jpg', '960', '720'],
    [$stage['src'] ?? null, $stage['width'] ?? null, $stage['height'] ?? null]);
$pin('the stage slot is 770px beside the aside and loads first', ['(min-width: 1200px) 770px, (min-width: 921px) calc(100vw - 430px), calc(100vw - 48px)', 'eager', 'high'],
    [$stage['sizes'] ?? null, $stage['loading'] ?? null, $stage['fetchpriority'] ?? null]);
$pin('the stage alt is the listing title', 'Red "<b>" bike', $stage['alt'] ?? null);

$back = $i['backdrop'][0] ?? [];
$pin('the blurred backdrop asks for a tiny slot, so it loads the thumbnail', [$b . '10_thumbnail.jpg', '64px', '', 'true'],
    [$back['src'] ?? null, $back['sizes'] ?? null, $back['alt'] ?? null, $back['aria-hidden'] ?? null]);

$pin('each thumb has its own sizes at the thumb slot', [[$b . '10_thumbnail.jpg', '80px', '480w'], [$b . '11.jpg', '80px', '300w']],
    array_map(static fn (array $a): array => [$a['src'] ?? null, $a['sizes'] ?? null, $widths($a['srcset'] ?? '')[0]], $i['thumb']));
$pin('a photo smaller than every box lists only its one real size', ['300w'], $widths($i['thumb'][1]['srcset'] ?? ''));

$box = $i['lightbox'][0] ?? [];
$pin('the viewer opens on the kept original and can pick a smaller size', [$b . '10_original.jpg', '(min-width: 1146px) 1100px, 96vw', '4000w'],
    [$box['src'] ?? null, $box['sizes'] ?? null, $widths($box['srcset'] ?? '')[3] ?? null]);

$data = $island($r['lightbox']);
$pin('the script gets src, srcset, size, full and download link per photo', [
    ['src', 'srcset', 'width', 'height', 'full', 'dl'], $b . '10_preview.jpg', 960, $b . '10_original.jpg', $b . '11.jpg',
], [array_keys($data[0] ?? []), $data[0]['src'] ?? null, $data[0]['width'] ?? null, $data[0]['full'] ?? null, $data[1]['full'] ?? null]);
$pin('the script srcset matches the stage', $stage['srcset'] ?? null, $data[0]['srcset'] ?? '');
$pin('the title cannot close the script tag', false, str_contains(explode('id="sf-gallery-data">', $r['lightbox'])[1] ?? '', '<b>'));

$r = $run(['photos' => [[4000, 3000]], 'keep' => false]);
$i = $imgs($r['gallery'] . $r['lightbox']);
$pin('with originals off the viewer opens on the normal size', [$r['base'] . '10.jpg', ['480w', '960w', '1600w']],
    [$i['lightbox'][0]['src'] ?? null, $widths($i['lightbox'][0]['srcset'] ?? '')]);
$pin('one photo prints no thumb strip', [], $i['thumb']);

$r = $run(['photos' => [null]]);
$i = $imgs($r['gallery']);
$pin('a photo with no recorded size shows its preview file with no sizes it cannot vouch for', [$r['base'] . '10_preview.jpg', null, null, null],
    [$i['stage'][0]['src'] ?? null, $i['stage'][0]['srcset'] ?? null, $i['stage'][0]['width'] ?? null, $i['stage'][0]['height'] ?? null]);
$pin('...and the script gets it with an empty srcset, so a thumb click still swaps it', [$r['base'] . '10_preview.jpg', ''], [$island($r['lightbox'])[0]['src'] ?? null, $island($r['lightbox'])[0]['srcset'] ?? null]);

$r    = $run(['photos' => [[4000, 3000]], 'title' => 'Red bike']);
$card = $imgs($r['card'])['thumb'][0] ?? [];
$pin('a listing card picks from every size at the card slot, with the size of its src', [
    ['480w', '960w', '1600w', '4000w'], '(max-width: 620px) 100vw, 300px', $r['base'] . '10_preview.jpg', '960', '720', 'Red bike', 'lazy',
], [$widths($card['srcset'] ?? ''), $card['sizes'] ?? null, $card['src'] ?? null, $card['width'] ?? null, $card['height'] ?? null, $card['alt'] ?? null, $card['loading'] ?? null]);
$pin('core reads the theme\'s suggested 4:3 sizes from functions.php', ['thumbnail' => '480x360', 'preview' => '960x720', 'normal' => '1600x1200'], $r['declared']);

$r = $run(['photos' => []]);
$pin('no photo prints the empty state and no viewer', [true, ''], [str_contains($r['gallery'], 'sf-gallery__empty'), $r['lightbox']]);

if ($fail) {
    fwrite(STDERR, "FAIL\n  " . implode("\n  ", $fail) . "\n");
    exit(1);
}
echo "ok\n";
