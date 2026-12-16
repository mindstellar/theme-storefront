<?php
/*
 * Storefront — a Shopclass public theme.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

$sf_action = 'item_add_post';
$sf_edit = false;
if (Params::getParam('action') === 'item_edit') {
    $sf_action = 'item_edit_post';
    $sf_edit = true;
}
$sf_args = ['class' => 'sf-field', 'req_class' => 'sf-req', 'hint_class' => 'sf-field__hint', 'item' => $sf_edit ? osc_item() : null];

// Region/City location autocomplete + core's vanilla photo uploader for this form
// (shared by publish and edit, which renders through this view).
storefront_enqueue_search();
osc_enqueue_script('osc-uploader');
osc_enqueue_style('osc-uploader');
// Queued before the header so core's base styles print ahead of the theme's skin.
osc_enqueue_style('osc-ui-common');
osc_enqueue_script('osc-place-field');
osc_current_web_theme_path('common/header.php');
?>
<section class="sf-form sf-post">
    <?php if (!$sf_edit) {
        // Core sets this quote when the next listing is held for payment; its flash names the cost.
        $sf_quote = View::getInstance()->_exists('listingPostQuote') ? (array) View::getInstance()->_get('listingPostQuote') : null;
        if ($sf_quote === null) { ?>
            <div class="sf-hero__kicker"><?php _e('Free to post', 'storefront'); ?></div>
        <?php }
    } ?>
    <h1>
        <?php echo $sf_edit ? osc_esc_html(__('Edit your listing', 'storefront')) : osc_esc_html(__('Post a listing', 'storefront')); ?>
    </h1>
    <p class="text-muted" style="font-size:15px; margin-bottom:var(--space-6);">
        <?php echo osc_esc_html(storefront_post_intro($sf_edit)); ?>
        <?php echo str_replace('*', '<span class="sf-req" aria-hidden="true">*</span>', osc_esc_html(__('Fields marked * are required.', 'storefront'))); ?>
    </p>

    <ul id="error_list"></ul>
    <form name="item" action="<?php echo osc_base_url(true); ?>" method="post" enctype="multipart/form-data" id="item-post">
        <?php echo storefront_language_field(); ?>
        <input type="hidden" name="action" value="<?php echo osc_esc_html($sf_action); ?>" />
        <input type="hidden" name="page" value="item" />
        <?php if ($sf_edit) { ?>
            <input type="hidden" name="id" value="<?php echo osc_item_id(); ?>" />
            <input type="hidden" name="secret" value="<?php echo osc_esc_html(osc_item_secret()); ?>" />
        <?php } ?>

        <div class="sf-field">
            <label for="catId"><?php _e('Category', 'storefront'); ?><?php echo storefront_required_mark(); ?></label>
            <?php ItemForm::category_select(null, null, __('Select a category', 'storefront')); ?>
        </div>
        <?php osc_item_form_fields($sf_args); ?>

        <?php
        // Show the challenge exactly when core will verify it: the item-post toggle
        // AND an active provider. Passing a context lets Turnstile label the action;
        // osc_show_captcha() emits nothing when no provider is configured.
        $sf_item_captcha = osc_recaptcha_items_enabled() && osc_captcha_enabled();
        if ($sf_item_captcha) { ?>
        <div class="sf-field">
            <?php osc_show_captcha('item_post'); ?>
        </div>
        <?php } ?>

        <div class="sf-form__actions">
            <button type="submit" class="sf-btn sf-btn--primary">
                <?php
                if ($sf_edit) {
                    echo osc_esc_html(__('Update', 'storefront'));
                } else {
                    // Core says "Save and pay" when the listing is held for payment.
                    echo osc_esc_html(osc_item_post_submit_label());
                } ?>
            </button>
        </div>
    </form>
</section>
<?php osc_current_web_theme_path('common/footer.php'); ?>
