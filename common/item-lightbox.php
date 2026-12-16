<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The photo viewer dialog and the photo list js/storefront-item.js reads. Required by item.php after
 * common/item-gallery.php, which sets $sf_photos.
 */

if (!$sf_photos) {
    return;
}
?>
<dialog class="sf-dialog sf-lightbox" id="sf-dialog-lightbox" aria-label="<?php echo osc_esc_html(__('Photo viewer', 'storefront')); ?>">
    <button type="button" class="sf-lightbox__btn sf-lightbox__close" data-dialog-close aria-label="<?php echo osc_esc_html(__('Close', 'storefront')); ?>"><?php echo storefront_icon('x', 20); ?></button>
    <?php // Seeded with the first photo; the closed dialog loads nothing until it opens. ?>
    <?php echo osc_resource_image(array(
        'photo' => $sf_photos[0]['row'], 'src' => 'original', 'alt' => $sf_photos[0]['alt'],
        'sizes' => '(min-width: 1146px) 1100px, 96vw', 'class' => 'sf-lightbox__img',
        'attrs' => array('data-lightbox-img' => true),
    )); ?>
    <?php if (count($sf_photos) > 1) { ?>
    <button type="button" class="sf-lightbox__btn sf-lightbox__nav sf-lightbox__nav--prev" data-lightbox-step="-1" aria-label="<?php echo osc_esc_html(__('Previous photo', 'storefront')); ?>"><?php echo storefront_icon('chevron-left', 24); ?></button>
    <button type="button" class="sf-lightbox__btn sf-lightbox__nav sf-lightbox__nav--next" data-lightbox-step="1" aria-label="<?php echo osc_esc_html(__('Next photo', 'storefront')); ?>"><?php echo storefront_icon('chevron-right', 24); ?></button>
    <?php } ?>
    <div class="sf-lightbox__bar">
        <?php if (count($sf_photos) > 1) { ?><span class="sf-lightbox__count" data-lightbox-count aria-live="polite"></span><?php } ?>
        <a class="sf-lightbox__dl sf-btn sf-btn--ghost" data-lightbox-dl target="_blank" rel="noopener" href="#"><?php echo storefront_icon('download', 16, 'sf-btn__icon'); ?><?php _e('Download', 'storefront'); ?></a>
    </div>
</dialog>
<script type="application/json" id="sf-gallery-data"><?php
    echo json_encode(array_map(static function (array $p): array {
        return array(
            'src' => $p['src'], 'srcset' => $p['srcset'], 'width' => $p['width'], 'height' => $p['height'],
            'full' => $p['full'], 'dl' => $p['dl'],
        );
    }, $sf_photos), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>
