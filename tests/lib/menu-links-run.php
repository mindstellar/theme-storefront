<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Loads functions.php on stub core functions, renders common/header.php, common/footer.php or
 * common/search-sidebar.php and prints the page.
 * Usage: php tests/lib/menu-links-run.php '<json>'  with keys view, main, footer (saved menu items or null),
 * friendly, logged, register, post, prefs (theme settings), po (a catalogue read through core's gettext),
 * widgets (HTML per widget location).
 */

namespace mindstellar\menu {
    final class MenuService
    {
        public static function getInstance(): self
        {
            return new self();
        }

        public function load(string $id): ?array
        {
            return isset($GLOBALS['sf_case'][$id]) ? array('label' => '', 'items' => $GLOBALS['sf_case'][$id]) : null;
        }

        public function themeDefault(string $id): array
        {
            return array();
        }
    }
}

namespace {
    final class Params
    {
        public static function getParam($key)
        {
            return '';
        }
    }
    final class Search
    {
        public static function getAllowedTypesForSorting()
        {
            return array('' => 'desc');
        }
    }

    $sf_case = (array) json_decode((string) ($argv[1] ?? '{}'), true) + array(
        'view' => 'header', 'main' => null, 'footer' => null, 'friendly' => true,
        'logged' => false, 'register' => true, 'post' => true, 'prefs' => array(), 'po' => null, 'widgets' => array(),
    );
    define('OC_ADMIN', false);

    function osc_home_url(): string
    {
        return '/es/';
    }
    function osc_language_field(): string
    {
        return '<input type="hidden" name="lang" value="es">';
    }
    function osc_base_url($with_index = false)
    {
        return 'http://localhost/';
    }
    function sf_url(string $friendly, string $plain): string
    {
        return 'http://localhost/' . ($GLOBALS['sf_case']['friendly'] ? $friendly : 'index.php?' . $plain);
    }
    function osc_user_login_url($return = '')
    {
        return sf_url('user/login', 'page=login');
    }
    function osc_register_account_url($return = '')
    {
        return sf_url('user/register', 'page=register&action=register');
    }
    function osc_item_post_url()
    {
        return sf_url('item/new', 'page=item&action=item_add');
    }
    function osc_item_post_url_in_category()
    {
        return osc_item_post_url();
    }
    function osc_search_show_all_url()
    {
        return sf_url('search', 'page=search');
    }
    function osc_search_url($params = array())
    {
        return osc_search_show_all_url();
    }
    function osc_contact_url()
    {
        return sf_url('contact', 'page=contact');
    }
    function osc_menu(string $id): array
    {
        return (array) ($GLOBALS['sf_case'][$id] ?? array());
    }
    function osc_is_web_user_logged_in()
    {
        return (bool) $GLOBALS['sf_case']['logged'];
    }
    function osc_user_registration_enabled()
    {
        return (bool) $GLOBALS['sf_case']['register'];
    }
    function storefront_can_post(): bool
    {
        return (bool) $GLOBALS['sf_case']['post'];
    }
    function osc_users_enabled()
    {
        return true;
    }
    function osc_logged_user_name()
    {
        return 'Asha';
    }
    function osc_esc_html($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES);
    }
    function osc_apply_filter($name, $value)
    {
        return $value;
    }
    function osc_account_nav_items($items = null, $markCurrent = true)
    {
        return array(
            array('name' => 'Dashboard', 'url' => '/dash', 'class' => 'opt_dashboard'),
            array('name' => 'Sign out', 'url' => '/out', 'class' => 'opt_logout'),
        );
    }
    function osc_settings_text_value($key, $section, $code)
    {
        return (string) ($GLOBALS['sf_case']['prefs'][$key] ?? '');
    }
    function osc_get_preference($key, $section = 'osclass')
    {
        return $section === 'storefront' ? (string) ($GLOBALS['sf_case']['prefs'][$key] ?? '') : '';
    }
    function osc_get_regions($country = '')
    {
        return array();
    }
    function osc_show_widgets($location)
    {
        echo $GLOBALS['sf_case']['widgets'][$location] ?? '';
    }
    function osc_search_user()
    {
        return array();
    }
    function storefront_countries()
    {
        return array();
    }
    function storefront_search_category()
    {
        return array('id' => 0, 'name' => '');
    }
    function storefront_posting_is_free(): bool
    {
        return true;
    }
    $sf_gt = null;
    if ($sf_case['po'] !== null) {
        require rtrim((string) (getenv('SHOPCLASS_CORE') ?: dirname(__DIR__, 3) . '/shopclass'), '/') . '/oc-includes/vendor/autoload.php';
        $sf_gt = new \Gettext\Translator();
        $sf_gt->loadTranslations(\Gettext\Translations::fromPoFile($sf_case['po'])->setDomain('storefront'));
    }
    function __($text, $domain = '')
    {
        return $GLOBALS['sf_gt'] ? $GLOBALS['sf_gt']->dgettext($domain, $text) : $text;
    }
    function _x($text, $context, $domain = '')
    {
        return $GLOBALS['sf_gt'] ? $GLOBALS['sf_gt']->dpgettext($domain, $context, $text) : $text;
    }
    function _e($text, $domain = '')
    {
        echo __($text, $domain);
    }
    function storefront_body_class(): void
    {
    }
    function storefront_logo(): string
    {
        return 'Logo';
    }
    function sf_messaging_link($class = ''): string
    {
        return '';
    }
    function sf_has_avatar(): bool
    {
        return false;
    }
    foreach (array(
        'osc_add_filter', 'osc_add_hook', 'osc_add_theme_support', 'osc_add_route_hook', 'osc_run_hook',
        'osc_current_web_theme_path', 'osc_show_flash_message', 'osc_reset_static_pages',
        'osc_has_static_pages', 'osc_is_home_page', 'osc_is_search_page', 'osc_is_contact_page',
        'osc_count_web_enabled_locales', 'osc_page_description', 'osc_page_title', 'osc_logged_user_id',
        'osc_user_dashboard_url', 'osc_user_list_items_url', 'osc_user_alerts_url', 'osc_user_profile_url',
        'osc_user_logout_url', 'osc_user_avatar_url', 'osc_locale_text_direction', 'osc_admin_menu_appearance', 'osc_admin_render_theme_url', 'osc_language',
        'osc_remove_hook', 'osc_set_preference', 'osc_reset_preferences', 'osc_delete_preference',
        'osc_search_city', 'osc_search_region', 'osc_search_pattern', 'osc_search_price_min', 'osc_search_price_max',
        'osc_search_has_pic', 'osc_search_order', 'osc_search_order_type', 'osc_search_show_as',
        'osc_search_category_id', 'osc_price_enabled_at_items', 'osc_images_enabled_at_items', 'osc_alert_form',
        'osc_geo_search_enabled', 'storefront_subcategories',
    ) as $fn) {
        if (!function_exists($fn)) {
            eval('function ' . $fn . '(...$args) { return ""; }');
        }
    }
    function osc_current_user_locale()
    {
        return 'en_US';
    }

    require dirname(__DIR__, 2) . '/functions.php';
    require dirname(__DIR__, 2) . '/common/' . $sf_case['view'] . '.php';
}
