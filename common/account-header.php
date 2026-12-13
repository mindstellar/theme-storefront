<?php
/*
 * Storefront — a Shopclass public theme.
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Partial: the account chrome on core's account pages, hung on core's
 * account_page_before hook: an identity band and the page's own heading. Core
 * draws the account menu and everything below it.
 * Reads $sf_page, the core page slug the hook passed.
 */

$sf_acct = sf_account_user();
$sf_name = osc_logged_user_name();

// Monogram avatar — the platform ships no avatar helper, so a branded initial
// stands in (first letter of the display name, uppercased, multibyte-safe).
$sf_initial = $sf_name !== '' ? mb_strtoupper(mb_substr($sf_name, 0, 1, 'UTF-8'), 'UTF-8') : '?';

// Member-since is just a year; a bare year needs no locale-aware formatter.
$sf_since = ($sf_acct && !empty($sf_acct['dt_reg_date']))
    ? date('Y', strtotime($sf_acct['dt_reg_date']))
    : '';

$sf_place = $sf_acct
    ? storefront_location_line(array($sf_acct['s_city'] ?? '', $sf_acct['s_region'] ?? ''))
    : '';

$sf_page = isset($sf_page) ? (string) $sf_page : '';

// A shopper (shop mode, signed in, not an admin) has no listings, alerts or wallet.
$sf_shopper = osc_is_shopper();

// Live listings only: the figure a seller watches, one COUNT on their own rows.
$sf_active = $sf_shopper ? 0 : (int) Item::getInstance()->countItemTypesByUserID(osc_logged_user_id(), 'active');

// The page heading on screen; core's own h1 is kept for screen readers and hidden
// (css/storefront.css). Some differ from core's on purpose, such as the dashboard's.
$sf_titles = array(
    'user-dashboard'      => $sf_shopper ? __('Your recent orders', 'storefront') : __('Your latest listings', 'storefront'),
    'user-items'          => __('My listings', 'storefront'),
    'user-alerts'         => __('Alerts', 'storefront'),
    'user-messages'       => __('Messages', 'storefront'),
    'user-conversation'   => __('Conversation', 'storefront'),
    'user-profile'        => __('Edit profile', 'storefront'),
    'user-signin'         => __('Sign-in details', 'storefront'),
    'user-delete_account' => __('Delete your account', 'storefront'),
    'user-addresses'      => __('Addresses', 'storefront'),
    'user-api_access'     => __('API access', 'storefront'),
    'billing-wallet'      => __('Credits', 'storefront'),
    'billing-buy'         => __('Buy credits', 'storefront'),
    'billing-orders'      => __('Your orders', 'storefront'),
);
?>
<div class="sf-account">
<header class="sf-account-head">
    <span class="sf-avatar sf-account-head__avatar">
        <?php if (sf_has_avatar()) { ?>
            <img src="<?php echo osc_esc_html(osc_user_avatar_url(osc_logged_user_id(), 'thumbnail')); ?>" alt="" width="60" height="60" />
        <?php } else { ?>
            <span class="sf-avatar__monogram" aria-hidden="true"><?php echo osc_esc_html($sf_initial); ?></span>
        <?php } ?>
    </span>
    <div class="sf-account-head__identity">
        <p class="sf-account-head__name" role="presentation"><?php echo osc_esc_html($sf_name); ?></p>
        <p class="sf-account-head__meta">
            <span><?php echo osc_esc_html(empty($sf_acct['b_company']) ? __('Individual', 'storefront') : __('Company', 'storefront')); ?></span>
            <?php if ($sf_place !== '') { ?>
                <span class="sf-account-head__sep" aria-hidden="true">&middot;</span>
                <span class="sf-account-head__place"><?php echo storefront_icon('map-pin', 13); ?><?php echo osc_esc_html($sf_place); ?></span>
            <?php } ?>
            <?php if ($sf_since !== '') { ?>
                <span class="sf-account-head__sep" aria-hidden="true">&middot;</span>
                <span><?php printf(osc_esc_html(__('Member since %s', 'storefront')), osc_esc_html($sf_since)); ?></span>
            <?php } ?>
        </p>
    </div>
    <?php if (!$sf_shopper) { ?>
    <div class="sf-account-head__actions">
        <?php $sf_profile_url = (string) osc_user_public_profile_url(osc_logged_user_id()); ?>
        <?php if ($sf_profile_url !== '') { ?>
        <a class="sf-btn sf-btn--secondary" href="<?php echo osc_esc_html($sf_profile_url); ?>">
            <?php echo storefront_icon('globe', 15, 'sf-btn__icon'); ?><span><?php _e('Public profile', 'storefront'); ?></span>
        </a>
        <?php } ?>
    </div>
    <?php } ?>
</header>

<?php if (isset($sf_titles[$sf_page])) { ?>
    <div class="sf-manage-head">
        <div>
            <h2 class="sf-section__title"><?php echo osc_esc_html($sf_titles[$sf_page]); ?></h2>
            <?php if ($sf_page === 'user-dashboard' && $sf_active > 0) { ?>
                <p class="sf-dash-lead">
                    <strong class="sf-dash-lead__count"><?php echo $sf_active; ?></strong>
                    <?php echo osc_esc_html($sf_active === 1 ? __('active listing', 'storefront') : __('active listings', 'storefront')); ?>
                </p>
            <?php } ?>
            <?php if ($sf_page === 'user-profile') { ?>
                <p class="sf-form__lede"><?php _e('This is how buyers and sellers see you across the marketplace.', 'storefront'); ?></p>
            <?php } ?>
        </div>
        <?php if ($sf_page === 'user-dashboard' && $sf_active > 0) { ?>
            <a class="sf-account-more" href="<?php echo osc_esc_html(osc_user_list_items_url()); ?>">
                <?php _e('Manage all', 'storefront'); ?><?php echo storefront_icon('chevron-right', 15); ?>
            </a>
        <?php } ?>
    </div>
<?php } ?>
</div>
