<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Prints common/item-gallery.php and common/item-lightbox.php on real Shopclass core (no database) as JSON.
 * Usage: SHOPCLASS_CORE=/path/to/shopclass/ php tests/lib/item-gallery-run.php '<json>'
 *   json: photos [[width, height] or null per photo], keep (keep originals), title
 */

$case = (array) json_decode((string) ($argv[1] ?? '{}'), true) + array('photos' => array(), 'keep' => true, 'title' => 'Red bike');
$core = rtrim((string) (getenv('SHOPCLASS_CORE') ?: dirname(__DIR__, 3) . '/shopclass'), '/') . '/';
$root = dirname(__DIR__, 2);

require_once $core . 'tests/lib/boot.php';

function storefront_icon($name, $size = 16, $class = '')
{
    return '<svg data-icon="' . $name . '"></svg>';
}

foreach (array(
    'dimNormal' => '1600x1200', 'dimPreview' => '960x720', 'dimThumbnail' => '480x360',
    'keep_original_image' => $case['keep'] ? '1' : '0', 'force_aspect_image' => '1', 'enableField#images@items' => '1',
) as $name => $value) {
    osc_set_preference($name, $value);
}

$rows = array();
foreach ($case['photos'] as $i => $size) {
    $rows[] = array(
        'pk_i_id' => (string) (10 + $i), 'fk_i_item_id' => '3', 's_name' => 'x', 's_extension' => 'jpg',
        's_content_type' => 'image/jpeg', 's_path' => 'oc-content/uploads/0/', 's_storage' => 'local',
        'i_width' => $size === null ? null : (string) $size[0], 'i_height' => $size === null ? null : (string) $size[1],
    );
}
View::getInstance()->_exportVariableToView('item', array('pk_i_id' => '3', 'locale' => array('en_US' => array('s_title' => $case['title']))));
View::getInstance()->_exportVariableToView('resources', $rows);

ob_start();
require $root . '/common/item-gallery.php';
$gallery = ob_get_clean();
ob_start();
require $root . '/common/item-lightbox.php';
$lightbox = ob_get_clean();

echo json_encode(array('gallery' => $gallery, 'lightbox' => $lightbox, 'base' => osc_base_url() . 'oc-content/uploads/0/'));
