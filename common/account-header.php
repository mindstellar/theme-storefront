<?php
/*
 * Storefront — a Shopclass public theme.
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Partial: the account chrome on core's account pages, hung on core's
 * account_page_before hook: an identity band and the page's own heading. Core
 * draws the account menu and everything below it; older cores get the theme's tabs.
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

// Core draws the account menu itself. Older cores have no osc_account_nav(), so the theme keeps its own tabs for them.
$sf_core_nav = function_exists('osc_account_nav');
if (!$sf_core_nav) {
    $sf_settings = in_array($sf_page, array('user-profile', 'user-signin', 'user-delete_account'), true);
    // The pay step is about one listing, so it sits under My listings, not Credits.
    $sf_tabs = array(
        array('name' => __('Dashboard', 'storefront'),   'url' => osc_user_dashboard_url(),  'icon' => 'layout', 'current' => $sf_page === 'user-dashboard'),
        array('name' => __('My listings', 'storefront'), 'url' => osc_user_list_items_url(), 'icon' => 'list',   'current' => in_array($sf_page, array('user-items', 'billing-publish'), true), 'seller' => true),
        array('name' => __('Alerts', 'storefront'),      'url' => osc_user_alerts_url(),     'icon' => 'bell',   'current' => $sf_page === 'user-alerts', 'seller' => true),
        // "Settings", not "Profile": the sub-tabs below own "Profile". `soft` keeps it
        // active without a second aria-current, which the sub-tab carries.
        array('name' => __('Settings', 'storefront'),    'url' => osc_user_profile_url(),    'icon' => 'settings', 'soft' => true, 'current' => $sf_settings),
    );
    if (osc_billing_enabled()) {
        $sf_tabs[] = array('name' => __('Credits', 'storefront'), 'url' => osc_billing_wallet_url(), 'icon' => 'credit-card', 'current' => osc_get_osclass_location() === 'billing' && $sf_page !== 'billing-publish', 'seller' => true);
    }
    if ($sf_shopper) {
        $sf_tabs = array_values(array_filter($sf_tabs, static fn (array $sf_t): bool => empty($sf_t['seller'])));
    }

    // Entries plugins and core add through user_menu_filter, such as a plugin's account page.
    // The ones the tabs above already cover are skipped.
    $sf_covered = array('opt_dashboard', 'opt_items', 'opt_alerts', 'opt_account', 'opt_signin', 'opt_publicprofile', 'opt_logout', 'opt_billing_wallet', 'opt_billing_buy');
    $sf_where   = static function (string $url): array {
        $parts = parse_url($url) ?: array();
        parse_str((string) ($parts['query'] ?? ''), $query);

        return array($parts['path'] ?? '', $query['page'] ?? '', $query['action'] ?? '', $query['route'] ?? '');
    };
    $sf_here = $sf_where((string) ($_SERVER['REQUEST_URI'] ?? ''));
    foreach ((array) osc_apply_filter('user_menu_filter', array()) as $sf_extra) {
        if (!is_array($sf_extra) || empty($sf_extra['url']) || empty($sf_extra['name']) || in_array($sf_extra['class'] ?? '', $sf_covered, true)) {
            continue;
        }
        $sf_msg = ($sf_extra['class'] ?? '') === 'opt_messages';
        $sf_tabs[] = array(
            'name'    => (string) $sf_extra['name'],
            'url'     => (string) $sf_extra['url'],
            'icon'    => $sf_msg ? 'message-circle' : 'zap',
            'current' => $sf_msg ? in_array($sf_page, array('user-messages', 'user-conversation'), true) : $sf_where((string) $sf_extra['url']) === $sf_here,
        );
    }

    $sf_settings_tabs = array(
        // Delete account is reached from the profile page, so it keeps Profile lit.
        array('name' => __('Profile', 'storefront'),          'url' => osc_user_profile_url(),      'current' => in_array($sf_page, array('user-profile', 'user-delete_account'), true)),
        // Core draws email, username and password on one page.
        array('name' => __('Sign-in details', 'storefront'), 'url' => osc_change_user_email_url(), 'current' => $sf_page === 'user-signin'),
    );
}

// The heading each page had when the theme drew it; core's own h1 is kept for
// screen readers and hidden on screen (css/storefront.css).
$sf_titles = array(
    'user-dashboard'      => $sf_shopper ? __('Your recent orders', 'storefront') : __('Your latest listings', 'storefront'),
    'user-items'          => __('My listings', 'storefront'),
    'user-alerts'         => __('Alerts', 'storefront'),
    'user-messages'       => __('Messages', 'storefront'),
    'user-conversation'   => __('Conversation', 'storefront'),
    'user-profile'        => __('Edit profile', 'storefront'),
    'user-signin'         => __('Sign-in details', 'storefront'),
    'user-delete_account' => __('Delete your account', 'storefront'),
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

<?php if (!$sf_core_nav) { ?>
<nav class="sf-account-tabs" aria-label="<?php echo osc_esc_html(__('Your account', 'storefront')); ?>">
    <?php foreach ($sf_tabs as $sf_tab) { ?>
        <a class="sf-account-tab<?php echo $sf_tab['current'] ? ' is-active' : ''; ?>"
           href="<?php echo osc_esc_html($sf_tab['url']); ?>"<?php echo ($sf_tab['current'] && empty($sf_tab['soft'])) ? ' aria-current="page"' : ''; ?>>
            <?php echo storefront_icon($sf_tab['icon'], 16); ?><span><?php echo osc_esc_html($sf_tab['name']); ?></span>
        </a>
    <?php }
        // PLUGIN CONTRACT — plugins hang extra account-menu items off this hook.
        osc_run_hook('user_menu');
    ?>
</nav>

<?php if ($sf_settings) { ?>
    <nav class="sf-settings-nav" aria-label="<?php echo osc_esc_html(__('Account settings', 'storefront')); ?>">
        <?php foreach ($sf_settings_tabs as $sf_st) { ?>
            <a class="sf-settings-nav__tab<?php echo $sf_st['current'] ? ' is-active' : ''; ?>"
               href="<?php echo osc_esc_html($sf_st['url']); ?>"<?php echo $sf_st['current'] ? ' aria-current="page"' : ''; ?>>
                <?php echo osc_esc_html($sf_st['name']); ?>
            </a>
        <?php } ?>
    </nav>
<?php } ?>
<?php } ?>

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
