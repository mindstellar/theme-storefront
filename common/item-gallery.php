<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * The listing page's photo stage and thumbnail strip, or the empty state. Required by item.php; it sets
 * $sf_photos (storefront_photo_data() per photo, plus the row and download link) for common/item-lightbox.php.
 */

$sf_photos = array();
if (osc_images_enabled_at_items()) {
    while (osc_has_item_resources()) {
        $sf_photo = storefront_photo_data();
        if ($sf_photo !== array()) {
            $sf_photos[] = $sf_photo + array('row' => osc_resource(), 'dl' => osc_resource_download_url());
        }
    }
    osc_reset_resources();
}
?>
<?php if ($sf_photos) { ?>
<figure class="sf-gallery" data-gallery>
    <button type="button" class="sf-gallery__stage" data-gallery-open
            aria-label="<?php echo osc_esc_html(__('View photo full size', 'storefront')); ?>">
        <?php echo storefront_photo(array(
            'photo' => $sf_photos[0]['row'], 'src' => 'thumbnail', 'sizes' => '64px', 'alt' => '',
            'class' => 'sf-gallery__backdrop', 'loading' => 'eager', 'fetchpriority' => 'low',
            'attrs' => array('aria-hidden' => 'true', 'data-gallery-backdrop' => true),
        )); ?>
        <?php echo storefront_photo(array(
            'photo' => $sf_photos[0]['row'], 'alt' => $sf_photos[0]['alt'],
            'sizes' => '(min-width: 1200px) 770px, (min-width: 921px) calc(100vw - 430px), calc(100vw - 48px)',
            'loading' => 'eager', 'fetchpriority' => 'high', 'attrs' => array('data-gallery-stage' => true),
        )); ?>
        <span class="sf-gallery__zoom"><?php echo storefront_icon('image', 14); ?><?php echo osc_esc_html(count($sf_photos) > 1 ? sprintf(__('%d photos', 'storefront'), count($sf_photos)) : __('View', 'storefront')); ?></span>
    </button>

    <?php if (count($sf_photos) > 1) { ?>
    <ul class="sf-gallery__thumbs">
        <?php foreach ($sf_photos as $sf_i => $sf_p) { ?>
        <li>
            <button type="button" class="sf-gallery__thumb"
                    data-gallery-select="<?php echo (int) $sf_i; ?>"
                    data-large="<?php echo osc_esc_html($sf_p['src']); ?>"
                    aria-pressed="<?php echo $sf_i === 0 ? 'true' : 'false'; ?>"
                    aria-label="<?php echo osc_esc_html(sprintf(__('Photo %1$d of %2$d', 'storefront'), $sf_i + 1, count($sf_photos))); ?>">
                <?php echo storefront_photo(array('photo' => $sf_p['row'], 'src' => 'thumbnail', 'sizes' => '80px', 'alt' => '')); ?>
            </button>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>
</figure>
<?php } else { ?>
<div class="sf-gallery__empty">
    <?php echo storefront_icon('image', 40); ?>
    <span><?php _e('No photo for this listing', 'storefront'); ?></span>
</div>
<?php } ?>
