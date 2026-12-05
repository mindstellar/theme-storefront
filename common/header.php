<?php
/*
 * Storefront — site header and the opening of the page shell.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
?><!DOCTYPE html>
<html lang="<?php echo str_replace('_', '-', osc_current_user_locale()); ?>" dir="<?php echo osc_locale_text_direction() === 'rtl' ? 'rtl' : 'ltr'; ?>" data-theme="<?php echo osc_esc_html(storefront_setting('color_scheme', 'light')); ?>" data-palette="<?php echo osc_esc_html(storefront_setting('palette', 'teal')); ?>">
<head>
<?php osc_current_web_theme_path('common/head.php'); ?>
</head>
<body <?php storefront_body_class(); ?>>
<a class="sf-skip" href="#sf-main"><?php _e('Skip to content', 'storefront'); ?></a>
<header class="sf-header">
    <div class="sf-container sf-header__bar">
        <a class="sf-logo" href="<?php echo osc_base_url(); ?>"><?php echo storefront_logo(); ?></a>

        <?php echo sf_messaging_link('sf-nav__msg sf-header__msg'); ?>

        <button class="sf-nav-toggle" type="button" aria-expanded="false"
                aria-controls="sf-nav" aria-label="<?php echo osc_esc_html(__('Menu', 'storefront')); ?>"
                data-sf-nav-toggle>
            <span></span><span></span><span></span>
        </button>

        <nav id="sf-nav" class="sf-nav" aria-label="<?php echo osc_esc_html(__('Primary', 'storefront')); ?>">
            <div class="sf-nav__menu" data-sf-nav-menu>
                <?php $sf_main_menu = storefront_menu_links('main'); ?>
                <?php if ($sf_main_menu !== null) { ?>
                    <?php foreach ($sf_main_menu as $sf_link) { ?>
                        <a class="sf-nav__link" href="<?php echo osc_esc_html((string) $sf_link['url']); ?>"<?php echo storefront_menu_current((string) $sf_link['url']) ? ' aria-current="page"' : ''; ?>><?php echo osc_esc_html((string) $sf_link['label']); ?></a>
                    <?php } ?>
                <?php } else { ?>
                    <a class="sf-nav__link" href="<?php echo osc_base_url(); ?>"<?php echo osc_is_home_page() ? ' aria-current="page"' : ''; ?>><?php _e('Home', 'storefront'); ?></a>
                    <a class="sf-nav__link" href="<?php echo osc_search_show_all_url(); ?>"<?php echo osc_is_search_page() ? ' aria-current="page"' : ''; ?>><?php _e('Browse', 'storefront'); ?></a>
                    <a class="sf-nav__link" href="<?php echo osc_contact_url(); ?>"<?php echo osc_is_contact_page() ? ' aria-current="page"' : ''; ?>><?php _e('Help', 'storefront'); ?></a>
                <?php } ?>
            </div>
            <?php // Links that do not fit the bar move in here (storefront-core.js); the drawer shows them all inline. ?>
            <div class="sf-nav__more" data-sf-nav-more hidden>
                <button class="sf-nav__more-toggle" type="button" aria-expanded="false" aria-controls="sf-nav-more">
                    <?php _e('More', 'storefront'); ?><?php echo storefront_icon('chevron-down', 16); ?>
                </button>
                <div class="sf-nav__more-menu" id="sf-nav-more" hidden></div>
            </div>

            <?php echo sf_messaging_link(); ?>

            <?php if (osc_users_enabled()) { ?>
                <?php if (osc_is_web_user_logged_in()) {
                    // One account control: an avatar+name button that opens a menu
                    // (dashboard, listings, alerts, profile, log out). On desktop it is
                    // a dropdown; inside the mobile drawer the CSS shows the items inline.
                    // Replaces the old avatar-icon + "Hi, name" + top-level "Log out",
                    // which duplicated the dashboard target and left logout one mis-tap away.
                    $sf_uname = osc_logged_user_name();
                    $sf_umono = $sf_uname !== '' ? mb_strtoupper(mb_substr($sf_uname, 0, 1, 'UTF-8'), 'UTF-8') : '?';
                ?>
                    <div class="sf-account" data-sf-menu>
                        <button class="sf-account__toggle" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="sf-account-menu">
                            <span class="sf-avatar sf-account__avatar" aria-hidden="true">
                                <?php if (sf_has_avatar()) { ?>
                                    <img src="<?php echo osc_esc_html(osc_user_avatar_url(osc_logged_user_id(), 'thumbnail')); ?>" alt="" width="28" height="28" />
                                <?php } else { ?>
                                    <span class="sf-avatar__monogram"><?php echo osc_esc_html($sf_umono); ?></span>
                                <?php } ?>
                            </span>
                            <span class="sf-account__name"><?php echo osc_esc_html($sf_uname); ?></span>
                            <?php echo storefront_icon('chevron-down', 16); ?>
                        </button>
                        <?php
                        // Through user_menu_filter, the same hook osc_private_user_menu() applies, so a
                        // plugin adding an account entry reaches this theme without knowing it exists.
                        // Only the entries above the separator are filtered: log out stays put below it,
                        // where a plugin cannot displace it. Core's 'class' is carried onto the anchor
                        // for plugin CSS; the markup stays the theme's own, since the core helper emits
                        // a <ul> this dropdown has no place for.
                        $sf_account_menu = osc_apply_filter('user_menu_filter', array(
                            array('name' => __('Dashboard', 'storefront'),   'url' => osc_user_dashboard_url(),  'class' => 'opt_dashboard'),
                            array('name' => __('My listings', 'storefront'), 'url' => osc_user_list_items_url(), 'class' => 'opt_items'),
                            array('name' => __('Alerts', 'storefront'),      'url' => osc_user_alerts_url(),     'class' => 'opt_alerts'),
                            array('name' => __('Profile', 'storefront'),     'url' => osc_user_profile_url(),    'class' => 'opt_account'),
                        ));
                        ?>
                        <div class="sf-account__menu" id="sf-account-menu" role="menu" hidden>
                            <?php foreach ($sf_account_menu as $sf_item) {
                                if (empty($sf_item['url']) || empty($sf_item['name'])) {
                                    continue;
                                } ?>
                                <a class="sf-account__item <?php echo osc_esc_html($sf_item['class'] ?? ''); ?>" role="menuitem"
                                   href="<?php echo osc_esc_html($sf_item['url']); ?>"><?php echo osc_esc_html($sf_item['name']); ?></a>
                            <?php } ?>
                            <hr class="sf-account__sep" />
                            <a class="sf-account__item sf-account__item--logout" role="menuitem" href="<?php echo osc_esc_html(osc_user_logout_url()); ?>"><?php echo storefront_icon('log-out', 15); ?><span><?php _e('Log out', 'storefront'); ?></span></a>
                        </div>
                    </div>
                <?php } else { ?>
                    <?php // A link the saved main menu already shows is not printed again. ?>
                    <?php if (!storefront_menu_has('main', osc_user_login_url(), osc_base_url() . 'index.php?page=login')) { ?>
                        <a class="sf-nav__link sf-nav__login" href="<?php echo osc_user_login_url(); ?>"><?php _e('Log in', 'storefront'); ?></a>
                    <?php } ?>
                    <?php if (osc_user_registration_enabled() && !storefront_menu_has('main', osc_register_account_url(), osc_base_url() . 'index.php?page=register&action=register')) { ?>
                        <a class="sf-nav__link sf-nav__register" href="<?php echo osc_register_account_url(); ?>"><?php _e('Register', 'storefront'); ?></a>
                    <?php } ?>
                <?php } ?>
            <?php } ?>

            <?php if (storefront_can_post() && !storefront_menu_has('main', osc_item_post_url_in_category(), osc_item_post_url(), osc_base_url() . 'index.php?page=item&action=item_add')) { ?>
                <a class="sf-btn sf-btn--primary sf-nav__cta" href="<?php echo osc_item_post_url_in_category(); ?>">
                    <svg class="sf-btn__icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                    <?php _e('Post a listing', 'storefront'); ?>
                </a>
            <?php } ?>
        </nav>
    </div>
</header>
<?php // Scrim behind the open mobile nav drawer — click to dismiss; the drawer
      // becomes modal (scroll-locked, focus-trapped) while it is open. ?>
<div class="sf-nav-backdrop" data-sf-nav-close hidden></div>

<main id="sf-main" class="sf-main">
<?php osc_run_hook('before-main'); ?>
<?php
// Core queues user feedback (listing published, profile saved, invalid login, an
// alert subscription confirmed, …) as flash messages to render on the next page
// load. The theme must show them or that feedback is silently lost — the default
// theme does the same in its header. Capture first so the container is drawn only
// when there is actually a message, and so the (rare) flash on the full-bleed home
// still sits inside a container. Keep core's default class/id so its dismiss markup
// and any plugin JS keyed on them keep working; presentation is styled in the CSS.
ob_start();
osc_show_flash_message();
$sf_flash = trim(ob_get_clean());
if ($sf_flash !== '') {
    echo '<div class="sf-container sf-flash-wrap">' . $sf_flash . '</div>';
}
?>
<?php // Home is full-bleed (its sections carry their own inner containers); every
      // other view sits inside one padded container. ?>
<?php if (!osc_is_home_page()) { ?><div class="sf-container sf-main__pad"><?php } ?>
