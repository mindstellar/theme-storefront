<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

define('STOREFRONT_THEME_VERSION', '2.7.2');
define('STOREFRONT_THEME_FOLDER', __DIR__);
require_once STOREFRONT_THEME_FOLDER . '/inc/place-field.php';
require_once STOREFRONT_THEME_FOLDER . '/inc/text-settings.php';

if (!OC_ADMIN) {
    // Vanilla, jQuery-free assets. Defer every script — all of the theme's behaviour
    // waits for the DOM, so non-blocking `defer` is safe and lets the parser run
    // uninterrupted. The stylesheet + core chrome load on every page (header hook);
    // each view enqueues its own feature bundle where the markup lives (below), so a
    // page never ships JS it cannot use.
    osc_add_filter('scripts_defer', static function () { return true; });
    osc_add_hook('header', 'storefront_enqueue_base', 5);
    require_once STOREFRONT_THEME_FOLDER . '/inc/core-pages.php';
} else {
    // The SVG sanitizer is admin-only (it's only ever run against an uploaded logo),
    // but must be in place before storefront_admin_actions() below can run.
    require_once STOREFRONT_THEME_FOLDER . '/admin/StorefrontSvg.php';
}

/**
 * Resolve a theme asset URL, preferring the built + minified sibling when it exists.
 * Releases ship the storefront*.min.css/js built by `npm run build`; local dev with
 * no build simply serves the readable source. `osc_asset_url_versioned` cache-busts
 * on the served file's mtime.
 *
 * @param string $file theme-root-relative path, e.g. 'css/storefront.css'
 *
 * @return string
 */
if (!function_exists('storefront_asset')) {
    function storefront_asset($file)
    {
        // Note: osc_current_web_theme_path() *includes* a file, it does not return a
        // path — so resolve existence against the theme folder directly.
        $min = preg_replace('/\.(css|js)$/', '.min.$1', $file);
        if (file_exists(STOREFRONT_THEME_FOLDER . '/' . $min)) {
            $file = $min;
        }

        return osc_asset_url_versioned(osc_current_web_theme_url($file));
    }
}

/**
 * Whether the theme offers a "Post a listing" link. In shop mode the public form is closed.
 *
 * @return bool
 */
if (!function_exists('storefront_can_post')) {
    function storefront_can_post()
    {
        if (function_exists('osc_site_mode') && osc_site_mode() === 'shop') {
            return false;
        }

        return osc_users_enabled() || !osc_reg_user_post();
    }
}

/** Whether the visitor's next listing costs nothing, so "free" copy is true. Always true on core 7.0. */
if (!function_exists('storefront_posting_is_free')) {
    function storefront_posting_is_free(): bool
    {
        if (!function_exists('osc_billing_credits_enabled') || !osc_billing_credits_enabled()) {
            return true;
        }
        if (!osc_is_web_user_logged_in() || !method_exists('mindstellar\\billing\\ListingCheckout', 'postingRule')) {
            return false;
        }

        return \mindstellar\billing\ListingCheckout::postingRule((int) osc_logged_user_id()) === \mindstellar\billing\ListingCheckout::POST_PUBLISH;
    }
}

/**
 * The line under the post form's heading, saying what happens after the poster saves. It
 * follows core's rules for admin approval and for the e-mail link a poster must confirm.
 *
 * @param bool $edit
 *
 * @return string
 */
if (!function_exists('storefront_post_intro')) {
    function storefront_post_intro($edit)
    {
        if ($edit) {
            return osc_moderate_admin_edit()
                ? __('Fill in the details below. An admin approves your changes before they go live.', 'storefront')
                : __('Fill in the details below. Listings are reviewed and go live within minutes.', 'storefront');
        }
        if (osc_moderate_admin_post()) {
            return __('Fill in the details below. An admin approves each listing before it goes live.', 'storefront');
        }
        $moderate = osc_moderate_items();
        if (osc_is_web_user_logged_in()) {
            $user    = osc_user();
            $confirm = $moderate >= 0 && !osc_logged_user_item_validation()
                && ($moderate === 0 || (int) ($user['i_items'] ?? 0) < $moderate);
        } else {
            $confirm = $moderate >= 0;
        }

        return $confirm
            ? __('Fill in the details below. We e-mail you a link to confirm your listing before it goes live.', 'storefront')
            : __('Fill in the details below. Listings are reviewed and go live within minutes.', 'storefront');
    }
}

/**
 * The mark after the label of a field core refuses to save empty.
 *
 * @return string
 */
if (!function_exists('storefront_required_mark')) {
    function storefront_required_mark()
    {
        return ' <span class="sf-req" aria-hidden="true">*</span><span class="sf-sr-only"> ' . osc_esc_html(__('(required field)', 'storefront')) . '</span>';
    }
}

/**
 * The required mark for a listing form label when core's Listings settings make that field required.
 * Older cores have no such settings and mark nothing.
 *
 * @param string $field 'price', 'photos', 'country', 'region' or 'city'
 *
 * @return string
 */
if (!function_exists('storefront_listing_mark')) {
    function storefront_listing_mark($field)
    {
        if ($field === 'price') {
            $required = function_exists('osc_item_price_required') && osc_item_price_required();
        } elseif ($field === 'photos') {
            $required = function_exists('osc_item_photos_min') && osc_item_photos_min() > 0;
        } else {
            $required = function_exists('osc_item_location_required') && osc_item_location_required($field);
        }

        return $required ? storefront_required_mark() : '';
    }
}

/**
 * Every page: the design system stylesheet + core chrome (header nav, account menus,
 * dialogs, confirm guards, flash dismiss). Runs on the `header` hook at priority 5,
 * before core prints the queue at 8.
 */
if (!function_exists('storefront_enqueue_base')) {
    function storefront_enqueue_base()
    {
        osc_enqueue_style('storefront', storefront_asset('css/storefront.css'));
        osc_register_script('storefront-core', storefront_asset('js/storefront-core.js'));
        osc_enqueue_script('storefront-core');
    }
}

/**
 * Enqueue one of the theme's page bundles (js/storefront-<name>.js). Views call this
 * at their top, before the header include, so the script prints in <head>. Page
 * detection via osc_is_*() is unreliable at header time for some views (the item
 * page resolves to an "error" location before its controller data is ready), so the
 * view itself — the definitive signal that a page is rendering — declares its needs.
 *
 * @param string            $name bundle short name: 'item' | 'search' | 'account'
 * @param string|array|null $deps registered script id(s) this bundle needs first
 */
if (!function_exists('storefront_enqueue_bundle')) {
    function storefront_enqueue_bundle($name, $deps = null)
    {
        $id = 'storefront-' . $name;
        osc_register_script($id, storefront_asset('js/' . $id . '.js'), $deps);
        osc_enqueue_script($id);
    }
}

/**
 * Search-surface + location-autocomplete bundle — used by the search results page,
 * the home hero, and the item post/edit form. Depends on core's shared combobox
 * (osc-ui-common → oscAutocomplete), which core otherwise loads only on the item
 * form; the dependency pulls it in and orders it first on these pages.
 */
if (!function_exists('storefront_enqueue_search')) {
    function storefront_enqueue_search()
    {
        storefront_enqueue_bundle('search', 'osc-ui-common');
    }
}

/**
 * First-run defaults.
 */
if (!function_exists('storefront_theme_install')) {
    function storefront_theme_install()
    {
        osc_set_preference('version', STOREFRONT_THEME_VERSION, 'storefront');
        osc_set_preference('footer_link', '1', 'storefront');
        osc_set_preference('defaultShowAs@all', 'gallery', 'storefront');
        osc_set_preference('defaultShowAs@search', 'gallery');

        // Settings-backend defaults, added later. Guarded (unlike the seeds above) so
        // re-running install — an upgrade path can call this — never clobbers a value
        // an operator already set. `header_logo_text` and `footer_message` are left
        // unseeded: '' is already their fallback-triggering default.
        if (!osc_get_preference('palette', 'storefront')) {
            osc_set_preference('palette', 'teal', 'storefront');
        }
        if (!osc_get_preference('color_scheme', 'storefront')) {
            osc_set_preference('color_scheme', 'light', 'storefront');
        }
        if (!osc_get_preference('hero_show_decor', 'storefront')) {
            osc_set_preference('hero_show_decor', '1', 'storefront');
        }
        if (!osc_get_preference('hero_show_chips', 'storefront')) {
            osc_set_preference('hero_show_chips', '1', 'storefront');
        }
        if (!osc_get_preference('location_input_type', 'storefront')) {
            osc_set_preference('location_input_type', 'autocomplete', 'storefront');
        }
        if (!osc_get_preference('search_location_type', 'storefront')) {
            osc_set_preference('search_location_type', 'autocomplete', 'storefront');
        }
        if (!osc_get_preference('home_show_featured', 'storefront')) {
            osc_set_preference('home_show_featured', '1', 'storefront');
        }

        osc_reset_preferences();
    }
}

/**
 * Idempotent upgrade path from a stored version to the current one.
 */
if (!function_exists('storefront_theme_update')) {
    function storefront_theme_update($current_version)
    {
        if ($current_version === 0 || $current_version === '') {
            storefront_theme_install();
        }
        storefront_migrate_text_settings();
        osc_set_preference('version', STOREFRONT_THEME_VERSION, 'storefront');
        osc_reset_preferences();
    }
}

if (!function_exists('storefront_check_install')) {
    function storefront_check_install()
    {
        $current_version = osc_get_preference('version', 'storefront');
        if ($current_version === '') {
            storefront_theme_update(0);
        } elseif (version_compare((string) $current_version, STOREFRONT_THEME_VERSION, '<')) {
            storefront_theme_update($current_version);
        }
    }
}

/**
 * Read a theme preference with a real fallback: '' or false — an unset preference,
 * or one explicitly cleared — falls back to $default; a stored '0' is a genuine value
 * and passes straight through (a checkbox toggled off is not "unset").
 */
if (!function_exists('storefront_setting')) {
    function storefront_setting($key, $default = '')
    {
        $value = osc_get_preference($key, 'storefront');
        if ($value === '' || $value === false) {
            return $default;
        }

        return $value;
    }
}

/**
 * Site brand mark. Each of the two logo slots (primary, compact) independently holds
 * EITHER a sanitized inline SVG or an uploaded raster filename — never both, an upload
 * of one clears the other — and each is rendered as: the SVG markup if set (it was
 * already run through StorefrontSvg::clean() at save time, so it is safe to print
 * as-is here); else the raster <img> if set; else, for the compact slot only, the
 * primary mark (there is no compact-specific asset to fall back to first). With no
 * logo at all, the site name renders as a plain wordmark.
 *
 * Default call emits BOTH marks side by side, wrapped so the stylesheet can swap
 * between them at a breakpoint (`.sf-logo__mark--compact` hides above it, `--full`
 * hides below). Pass $compact = true from a context that only ever has room for one
 * mark (no responsive swap wanted) to get just the compact-preferring mark back.
 *
 * @param bool $compact when true, return a single compact-preferring mark instead of
 *                       the full+compact pair
 *
 * @return string
 */
if (!function_exists('storefront_logo')) {
    function storefront_logo($compact = false)
    {
        $siteName = storefront_text_setting('header_logo_text', osc_page_title());
        $wordmark = '<span class="sf-wordmark">' . osc_esc_html($siteName) . '</span>';

        $resolveMark = static function ($svgKey, $rasterKey) use ($siteName) {
            $svg = osc_get_preference($svgKey, 'storefront');
            if ($svg !== '' && $svg !== false) {
                return $svg; // sanitized on save — printed inline as-is
            }
            $raster = osc_get_preference($rasterKey, 'storefront');
            if ($raster !== '' && $raster !== false) {
                $src = osc_base_url() . 'oc-content/uploads/' . $raster;

                return '<img src="' . osc_esc_html($src) . '" alt="' . osc_esc_html($siteName) . '">';
            }

            return null;
        };

        $full        = $resolveMark('brand_logo_svg', 'logo');
        $compactMark = $resolveMark('brand_logo_svg_compact', 'logo_compact');

        if ($full === null && $compactMark === null) {
            return $wordmark;
        }

        if ($full === null) { $full = $wordmark; } // only a compact asset was set
        if ($compact) {
            return $compactMark !== null ? $compactMark : $full;
        }

        $compactContent = $compactMark !== null ? $compactMark : $full;

        return '<span class="sf-logo__mark sf-logo__mark--full">' . $full . '</span>'
            . '<span class="sf-logo__mark sf-logo__mark--compact">' . $compactContent . '</span>';
    }
}

/**
 * Top-level category <select> for the search forms. Rendered here rather than through
 * core's osc_categories_select(), whose CategoryForm helper emits a blank <option>
 * after every category — they show up as empty rows in the dropdown. Only parent
 * categories are listed.
 *
 * @param string     $name          field name, e.g. 'sCategory'
 * @param string|int $selected      currently selected category id, or '' for none
 * @param string     $default_label label for the leading "any category" option
 */
if (!function_exists('storefront_category_select')) {
    function storefront_category_select($name, $selected, $default_label, $aria_label = '')
    {
        $selected = (string) $selected;
        echo '<select name="' . osc_esc_html($name) . '" id="' . osc_esc_html($name) . '"'
            . ($aria_label !== '' ? ' aria-label="' . osc_esc_html($aria_label) . '"' : '') . '>';
        echo '<option value="">' . osc_esc_html($default_label) . '</option>';
        osc_goto_first_category();
        while (osc_has_categories()) {
            $id = (string) osc_category_id();
            echo '<option value="' . osc_esc_html($id) . '"'
                . ($selected !== '' && $selected === $id ? ' selected' : '') . '>'
                . osc_esc_html(osc_category_name()) . '</option>';
        }
        echo '</select>';
    }
}

/**
 * Emit the <body> class attribute. Each view passes its own page class.
 */
if (!function_exists('storefront_body_class')) {
    function storefront_body_class($extra = '')
    {
        $classes = ['sf'];
        if (osc_is_home_page())   { $classes[] = 'sf-home'; }
        if (osc_is_search_page()) {
            $classes[] = 'sf-search';
            // List vs. grid view drives the card layout in css/storefront.css.
            if (osc_search_show_as() === 'list') { $classes[] = 'sf-list'; }
        }
        if (osc_is_static_page()) { $classes[] = 'sf-page'; }
        if (storefront_is_full_width()) { $classes[] = 'layout-full-width'; }
        if ($extra !== '')        { $classes[] = $extra; }

        echo 'class="' . osc_esc_html(implode(' ', $classes)) . '"';
    }
}

/**
 * A short plain-text teaser from a listing's description, for the list-view card.
 * The description is core-formatted HTML; here it is deliberately stripped and
 * collapsed to a single run of words, then clamped, because a card teaser is text,
 * not markup. Returns '' when there is nothing to show. Multibyte-safe.
 */
if (!function_exists('storefront_excerpt')) {
    function storefront_excerpt($html, $len = 180)
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
        if ($text === '') { return ''; }
        if (function_exists('mb_strlen')) {
            if (mb_strlen($text) <= $len) { return $text; }
            return rtrim(mb_substr($text, 0, $len)) . '…';
        }
        if (strlen($text) <= $len) { return $text; }

        return rtrim(substr($text, 0, $len)) . '…';
    }
}

/**
 * Related listings: other live ads in the current item's category. Returns an
 * array of item rows (Search already filters to enabled + active items). The
 * picked ids are cached per category for a few minutes, so most item views run
 * one lookup by id instead of the category searches.
 */
if (!function_exists('storefront_related_items')) {
    function storefront_related_items($max = 4)
    {
        $max = max(1, (int) $max);
        $currentId = (int) osc_item_id();
        $catId = (int) osc_item_category_id();

        $key   = 'storefront_related_' . $catId . '_' . $max;
        $found = false;
        $ids   = osc_cache_get($key, $found);
        if ($found !== false && is_array($ids)) {
            $ids = array_slice(array_values(array_diff($ids, array($currentId))), 0, $max);
            $items = array();
            if ($ids) {
                $s = new Search();
                $s->fromPrimaryKeys($ids);
                $items = (array) $s->doSearch(true, false);
            }
        } else {
            // One more than shown, so the list stays full for whichever item of the
            // category is being viewed once that item is dropped from it.
            $rows  = storefront_related_rows($catId, $max + 1);
            osc_cache_set($key, array_map('intval', array_column($rows, 'pk_i_id')), 300);
            $items = array();
            foreach ($rows as $row) {
                if ((int) $row['pk_i_id'] === $currentId) { continue; }
                $items[] = $row;
                if (count($items) >= $max) { break; }
            }
        }

        osc_prime_item_upgrades($items);

        return $items;
    }
}

/**
 * Up to $max live listings for a category: its own first, then its parent's other
 * subcategories, then the newest anywhere, so a thin category still fills the row.
 */
if (!function_exists('storefront_related_rows')) {
    function storefront_related_rows($catId, $max)
    {
        $items = array();
        $seen  = array();

        $collect = static function (Search $search) use (&$items, &$seen, $max) {
            $search->order('dt_pub_date', 'DESC');
            $search->limit(0, $max * 3);
            foreach ((array) $search->doSearch(true, false) as $it) {
                if (count($items) >= $max) { break; }
                $id = (int) $it['pk_i_id'];
                if (isset($seen[$id])) { continue; }
                $items[] = $it;
                $seen[$id] = true;
            }
        };

        if ($catId > 0) {
            $s = new Search();
            $s->addCategory($catId);
            $collect($s);
        }
        if (count($items) < $max && $catId > 0) {
            $cat = Category::getInstance()->findByPrimaryKey($catId);
            $parentId = isset($cat['fk_i_parent_id']) ? (int) $cat['fk_i_parent_id'] : 0;
            if ($parentId > 0) {
                $s = new Search();
                $s->addCategory($parentId);
                $collect($s);
            }
        }
        if (count($items) < $max) {
            $collect(new Search());
        }

        return $items;
    }
}

/**
 * Price display state for the detail page: 'price' (a real amount), 'free' (a
 * zero price) or 'ask' (price-on-ask, or prices disabled). Lets the template
 * show "Check with seller" without rendering it in the money colour, and keeps
 * the detail page's price wording in step with the listing card.
 */
if (!function_exists('storefront_price_state')) {
    function storefront_price_state()
    {
        if (!osc_price_enabled_at_items()) { return 'ask'; }
        $price = osc_item_price();
        if ($price === null || $price === '') { return 'ask'; }
        if ((float) $price === 0.0) { return 'free'; }

        return 'price';
    }
}

/**
 * Build a human place line from location tiers: drop empties, and drop any tier that
 * repeats the one before it (case-insensitively) — so a city inside a same-named
 * region reads "Delhi, India", not "Delhi, Delhi, India". Ordered narrow → wide.
 *
 * @param string[] $parts e.g. [city area, city, region, country]
 *
 * @return string comma-joined location line
 */
if (!function_exists('storefront_location_line')) {
    function storefront_location_line(array $parts)
    {
        $out = array();
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part === '') { continue; }
            $prev = end($out);
            if ($prev !== false && mb_strtolower($part) === mb_strtolower($prev)) { continue; }
            $out[] = $part;
        }

        return implode(', ', $out);
    }
}

/**
 * Inline icon set (feather-style, one consistent stroke). Drawn SVG, never glyphs.
 * A theme-global function so both item.php and the partials it pulls in through
 * osc_current_web_theme_path() — which requires them in their own scope, out of
 * reach of a page-local closure — can render the same icons.
 */
if (!function_exists('storefront_icon')) {
    function storefront_icon($name, $size = 16, $class = '')
    {
        $p = array(
            'share'         => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
            'flag'          => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
            'mail'          => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
            'phone'         => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.1-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
            'map-pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'edit'          => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
            'trash'         => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
            'info'          => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
            'x'             => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
            'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
            'chevron-left'  => '<polyline points="15 18 9 12 15 6"/>',
            'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
            'chevron-down'  => '<polyline points="6 9 12 15 18 9"/>',
            'log-out'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'credit-card'   => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
            'image'         => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
            'alert'         => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            'copy'          => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
            'check'         => '<polyline points="20 6 9 17 4 12"/>',
            'zap'           => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
            'clock'         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'star'          => '<polygon points="12 2 15.1 8.6 22 9.3 17 14.1 18.2 21 12 17.6 5.8 21 7 14.1 2 9.3 8.9 8.6 12 2"/>',
            'lock'          => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'ban'           => '<circle cx="12" cy="12" r="10"/><line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/>',
            'settings'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'search'        => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
            'sliders'       => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
            'layout'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
            'list'          => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
            'bell'          => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'user'          => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'globe'         => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
            'plus'          => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'eye'           => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'message-circle' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
            'external-link' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
            'rss'           => '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
        );
        $d = isset($p[$name]) ? $p[$name] : '';

        $cls = $class !== '' ? ' class="' . osc_esc_html($class) . '"' : '';

        return '<svg' . $cls . ' width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    }
}

/**
 * The current listing's category path, root first: each entry is ['name', 'url'].
 * Read once per listing.
 *
 * @return array<int,array{name:string,url:string}>
 */
if (!function_exists('storefront_item_category_path')) {
    function storefront_item_category_path()
    {
        static $paths = array();
        $id = (int) osc_item_category_id();
        if ($id === 0) {
            return array();
        }
        if (!isset($paths[$id])) {
            $paths[$id] = array();
            foreach (Category::getInstance()->toRootTree($id) as $cat) {
                if (is_array($cat) && !empty($cat['pk_i_id'])) {
                    $paths[$id][] = array(
                        'name' => (string) ($cat['s_name'] ?? ''),
                        'url'  => osc_search_url(array('sCategory' => (int) $cat['pk_i_id'])),
                    );
                }
            }
        }

        return $paths[$id];
    }
}

/**
 * The logged-in user's own row, fetched once per request.
 *
 * The account chrome (identity band + tabs) shows on every account page, but
 * osc_user_field()/osc_user_is_company()/osc_user_regdate() read the `user` view
 * variable, and core exports that only on the profile and alerts routes. On the
 * dashboard and the listings page it is unset, so those helpers silently report
 * "Individual" with no location or join date. Read the row straight off the model
 * keyed by the session user id instead, so identity is consistent wherever the
 * band renders. Returns an array, or null for a guest.
 */
if (!function_exists('sf_account_user')) {
    function sf_account_user()
    {
        static $row = false;
        if ($row !== false) { return $row; }

        $id = osc_logged_user_id();
        $row = $id ? User::getInstance()->findByPrimaryKey($id) : null;
        if (!is_array($row)) { $row = null; }

        return $row;
    }
}

/**
 * Core's Messages link for the header, with the theme's icon. '' on core 7.0, with messaging
 * off, for a guest and for a shopper. $class places it: in the nav, or in the bar on a phone.
 */
if (!function_exists('sf_messaging_link')) {
    function sf_messaging_link(string $class = 'sf-nav__msg'): string
    {
        if (!function_exists('osc_messaging_link')) {
            return '';
        }

        return osc_messaging_link(array('class' => $class, 'icon' => storefront_icon('message-circle', 20)));
    }
}

/**
 * Whether the avatar-upload UI should be offered.
 *
 * Two gates: the core build must actually ship the avatar helpers (older cores
 * don't, and the theme bundles into whatever core it lands on), and the operator
 * must have the feature switched on. Existing avatars still *display* wherever
 * osc_has_user_avatar() is true even if uploads are switched off — this only
 * governs the editing affordance.
 */
if (!function_exists('sf_avatars_enabled')) {
    function sf_avatars_enabled()
    {
        return (bool) osc_get_preference('enabled_user_avatars');
    }
}

/**
 * True when this user has an uploaded avatar, guarded for cores without the API.
 */
if (!function_exists('sf_has_avatar')) {
    function sf_has_avatar($userId = null)
    {
        return osc_has_user_avatar($userId);
    }
}

/**
 * The uppercase monogram fallback for a user with no photo — first letter of the
 * display name, multibyte-safe. Shared by the identity band and the editor.
 */
if (!function_exists('sf_user_monogram')) {
    function sf_user_monogram($name = null)
    {
        if ($name === null) { $name = osc_logged_user_name(); }

        return $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') : '?';
    }
}

/**
 * True only on installs that actually span more than one country. A country
 * <select> with a single option is a control you cannot operate, so the search
 * rail renders it only when the choice is real and passes the code through as a
 * hidden field otherwise. Answered once per request.
 */
if (!function_exists('storefront_search_multi_country')) {
    function storefront_search_multi_country()
    {
        return count(storefront_countries()) > 1;
    }
}

/**
 * One line describing the current alert's saved search, or null when the core cannot say.
 * Works on any core: locations are shown only when the core stores alerts as search values,
 * since older ones keep them as SQL. 'paused' is set for an alert the core has paused.
 *
 * @return array{text:string,paused:bool}|null
 */
if (!function_exists('storefront_alert_summary')) {
    function storefront_alert_summary()
    {
        $raw = osc_get_raw_search((array) json_decode((string) osc_alert_field('s_search'), true));
        if (!is_array($raw)) {
            return null;
        }
        if (!empty($raw['held'])) {
            return array('text' => __('Paused: delete this alert and save the search again.', 'storefront'), 'paused' => true);
        }

        $parts = array();
        if (!empty($raw['sPattern']) && is_string($raw['sPattern'])) {
            $parts[] = '“' . $raw['sPattern'] . '”';
        }
        $keys = isset($raw['params']) ? array('aCategories', 'city_areas', 'cities', 'regions', 'countries') : array('aCategories');
        foreach ($keys as $key) {
            if (!empty($raw[$key]) && is_array($raw[$key])) {
                $parts[] = implode(', ', array_filter($raw[$key], 'is_scalar'));
            }
        }
        $min = !empty($raw['price_min']) ? (float) $raw['price_min'] : null;
        $max = !empty($raw['price_max']) ? (float) $raw['price_max'] : null;
        if ($min !== null && $max !== null) {
            $parts[] = sprintf(__('Price %1$s – %2$s', 'storefront'), $min, $max);
        } elseif ($min !== null) {
            $parts[] = sprintf(__('Price from %s', 'storefront'), $min);
        } elseif ($max !== null) {
            $parts[] = sprintf(__('Price up to %s', 'storefront'), $max);
        }

        return array('text' => $parts ? implode(' · ', $parts) : __('All listings', 'storefront'), 'paused' => false);
    }
}

/**
 * Every country, for the search rail. Kept in the object cache, since the list rarely changes.
 */
if (!function_exists('storefront_countries')) {
    function storefront_countries()
    {
        static $countries = null;
        if ($countries === null) {
            $found     = false;
            $countries = osc_cache_get('storefront_countries', $found);
            if ($found === false || !is_array($countries)) {
                $countries = (array) Country::getInstance()->listAll();
                osc_cache_set('storefront_countries', $countries, 680);
            }
        }
        // Names are translated per request; the cached rows stay untranslated.

        return function_exists('_osc_location_list') ? (array) _osc_location_list($countries, 'country') : $countries;
    }
}

/**
 * The category the current search is scoped to, as array{id:int, name:string}.
 * osc_search_category_id() returns an array (a search may span several); the
 * refinement tree descends from ONE parent, so the first id is authoritative.
 * Name is '' when browsing all categories.
 */
if (!function_exists('storefront_search_category')) {
    function storefront_search_category()
    {
        $ids = (array) osc_search_category_id();
        if (empty($ids)) { return array('id' => 0, 'name' => ''); }
        $id  = (int) reset($ids);
        $cat = $id ? Category::getInstance()->findByPrimaryKey($id) : array();

        return array('id' => $id, 'name' => !empty($cat['s_name']) ? $cat['s_name'] : '');
    }
}

/**
 * Every filter narrowing the current results, each paired with the URL that
 * removes just that one — rendered as chips on the results head so the applied
 * state is stated on the page. It otherwise lived only in the rail's filled-in
 * controls, invisible the moment the mobile drawer closed. Removal is a URL, not
 * a form submit, so each chip stays bookmarkable and back-button safe;
 * osc_search_url() prunes the null out, and iPage is dropped alongside every
 * removal so widening never strands the user on a page that no longer exists.
 *
 * @return array list of array{label:string, url:string}
 */
if (!function_exists('storefront_active_filters')) {
    function storefront_active_filters()
    {
        $filters = array();
        $add = function ($label, array $remove) use (&$filters) {
            $remove['iPage'] = null;
            $filters[] = array('label' => $label, 'url' => osc_update_search_url($remove));
        };

        $pattern = trim((string) osc_search_pattern());
        if ($pattern !== '') { $add($pattern, array('sPattern' => null)); }

        $cat = storefront_search_category();
        if ($cat['name'] !== '') { $add($cat['name'], array('sCategory' => null)); }

        $city = trim((string) osc_search_city());
        if ($city !== '') { $add($city, array('sCity' => null, 'cityId' => null)); }

        $region = trim((string) osc_search_region());
        if ($region !== '') { $add($region, array('sRegion' => null, 'regionId' => null)); }

        // One chip for the price: min and max are two inputs but a single decision.
        // A zero bound narrows nothing, so it is not treated as an applied filter.
        $min = trim((string) osc_search_price_min());
        $max = trim((string) osc_search_price_max());
        if (is_numeric($min) && (float) $min == 0.0) { $min = ''; }
        if (is_numeric($max) && (float) $max == 0.0) { $max = ''; }
        if ($min !== '' || $max !== '') {
            if ($min !== '' && $max !== '') { $label = $min . ' – ' . $max; }
            elseif ($min !== '')            { $label = sprintf(__('Over %s', 'storefront'), $min); }
            else                            { $label = sprintf(__('Under %s', 'storefront'), $max); }
            $add($label, array('sPriceMin' => null, 'sPriceMax' => null));
        }

        if (osc_search_has_pic()) { $add(__('With photos', 'storefront'), array('bPic' => null)); }

        if (storefront_distance_search() && osc_search_radius() > 0) {
            $add(sprintf(__('Within %s', 'storefront'), osc_distance_label(osc_search_radius())), array('iRadius' => null, 'sLat' => null, 'sLng' => null));
        }

        // One chip per option filter (meta[fieldId]); removing it keeps the others.
        $meta = Params::getParamsAsArray()['meta'] ?? array();
        if (is_array($meta)) {
            foreach ($meta as $fieldId => $value) {
                $text = storefront_option_filter_text($value);
                if ($text === '' || !is_numeric($fieldId)) { continue; }
                $field = Field::getInstance()->findByPrimaryKey((int) $fieldId);
                $name  = is_array($field) && !empty($field['s_name']) ? $field['s_name'] : '';
                $label = $name === '' ? $text : ($text === '1' ? $name : $name . ': ' . $text);
                $rest  = $meta;
                unset($rest[$fieldId]);
                $add($label, array('meta' => $rest));
            }
        }

        return $filters;
    }
}

/**
 * The value of one option filter as plain text: a scalar, a list, or a from/to pair.
 * Empty string when nothing is set.
 */
if (!function_exists('storefront_option_filter_text')) {
    function storefront_option_filter_text($value)
    {
        if (!is_array($value)) { return trim((string) $value); }
        $from = trim((string) ($value['from'] ?? ''));
        $to   = trim((string) ($value['to'] ?? ''));
        if (isset($value['from']) || isset($value['to'])) {
            if ($from !== '' && $to !== '') { return $from . ' – ' . $to; }
            return $from !== '' ? sprintf(__('From %s', 'storefront'), $from) : ($to !== '' ? sprintf(__('Up to %s', 'storefront'), $to) : '');
        }
        $parts = array_filter(array_map(static fn ($v) => is_scalar($v) ? trim((string) $v) : '', $value), static fn ($v) => $v !== '');
        return implode(', ', $parts);
    }
}

/**
 * Category-refinement rows for the search rail: a way back up, the current
 * category as a heading, then its enabled subcategories as links. Rendered as
 * <a href> navigation, not form controls, so every level is bookmarkable,
 * shareable and openable in a new tab (a category IS a URL). Read from the
 * category tree the page has already loaded. Echoes <li> rows into the caller's <ul>.
 */
if (!function_exists('storefront_subcategories')) {
    function storefront_subcategories()
    {
        $cat      = storefront_search_category();
        $parentId = (int) $cat['id'];

        $subs = $parentId
            ? Category::getInstance()->toSubTree($parentId)
            : Category::getInstance()->toTree();

        // Drilled into a category: offer the way out and say where you are.
        if ($parentId) { ?>
            <li class="sf-cat-reset">
                <a href="<?php echo osc_esc_html(osc_update_search_url(array('sCategory' => null, 'iPage' => null))); ?>">
                    <?php echo storefront_icon('chevron-left', 14); ?>
                    <?php _e('All categories', 'storefront'); ?>
                </a>
            </li>
            <?php if ($cat['name'] !== '') { ?>
                <li class="sf-cat-current" aria-current="true"><?php echo osc_esc_html($cat['name']); ?></li>
            <?php }
        }

        if (empty($subs)) {
            // A leaf category. An empty panel reads as broken, so say the true thing.
            if ($parentId) {
                printf('<li class="sf-cat-empty">%s</li>', osc_esc_html(__('No subcategories', 'storefront')));
            }

            return;
        }

        foreach ($subs as $sub) {
            $sid = (int) $sub['pk_i_id'];
            ?>
            <li>
                <a class="sf-cat-link" href="<?php echo osc_esc_html(osc_update_search_url(array('sCategory' => $sid, 'iPage' => null))); ?>">
                    <span class="sf-cat-name"><?php echo osc_esc_html($sub['s_name']); ?></span>
                    <?php echo storefront_icon('chevron-right', 14); ?>
                </a>
            </li>
            <?php
        }
    }
}

/**
 * URL of the adjacent live listing by id order — 'prev' is the next-older listing
 * (lower id), 'next' the next-newer (higher id). One indexed round trip, filtered
 * to live listings only (enabled + active + not spam), so prev/next never point at
 * a hidden listing. Returns '' when there is no neighbour, so the control renders
 * only when it leads somewhere.
 */
if (!function_exists('storefront_adjacent_item_url')) {
    function storefront_adjacent_item_url($dir = 'next')
    {
        return osc_item_adjacent_url($dir === 'prev' ? 'prev' : 'next');
    }
}

/**
 * Front-of-site moderation endpoint for the admin bar on the listing page. Every
 * request is gated (admin only), CSRF-checked (osc_csrf_check fails closed by
 * redirecting), and the action is whitelisted before it selects a branch — the
 * param never reaches a method name, query or path. Moderation goes through
 * ItemActions so core's search index stays in step.
 */
if (!function_exists('storefront_admin_item_action')) {
    function storefront_admin_item_action()
    {
        if (Params::getParam('route') !== 'storefront-item-admin') { return; }

        if (!osc_is_admin_user_logged_in()) {
            osc_add_flash_error_message(__('You are not allowed to do that.', 'storefront'));
            osc_redirect_to(osc_base_url(true));
        }

        // Fails closed: on a bad/missing token this redirects with an error instead
        // of returning. Core auto-injects the token into any form not marked nocsrf.
        osc_csrf_check();

        $action  = (string) Params::getParam('admin_action');
        $allowed = array('block', 'unblock', 'deactivate', 'activate', 'spam', 'unspam', 'premium', 'unpremium');
        if (!in_array($action, $allowed, true)) {
            osc_add_flash_error_message(__('Unknown action.', 'storefront'));
            osc_redirect_to(osc_base_url(true));
        }

        $id  = (int) Params::getParam('id');
        $row = $id ? Item::getInstance()->findByPrimaryKey($id) : array();
        if (empty($row)) {
            osc_add_flash_error_message(__("This listing doesn't exist.", 'storefront'));
            osc_redirect_to(osc_base_url(true));
        }

        $mItem = new ItemActions(true); // admin context
        switch ($action) {
            case 'block':      $mItem->disable($id); break;
            case 'unblock':    $mItem->enable($id); break;
            case 'deactivate': $mItem->deactivate($id); break;
            case 'activate':   $mItem->activate($id); break;
            case 'spam':       $mItem->spam($id, true); break;
            case 'unspam':     $mItem->spam($id, false); break;
            case 'premium':    $mItem->premium($id, true); break;
            default:           $mItem->premium($id, false); break; // 'unpremium'
        }

        $messages = array(
            'block'      => __('Listing blocked — hidden from the site and search.', 'storefront'),
            'unblock'    => __('Listing unblocked.', 'storefront'),
            'deactivate' => __('Listing deactivated.', 'storefront'),
            'activate'   => __('Listing activated.', 'storefront'),
            'spam'       => __('Marked as spam.', 'storefront'),
            'unspam'     => __('No longer marked as spam.', 'storefront'),
            'premium'    => __('Listing is now featured.', 'storefront'),
            'unpremium'  => __('Listing is no longer featured.', 'storefront'),
        );
        osc_add_flash_ok_message($messages[$action], 'pubMessages');

        // osc_item_url() reads the exported view var for the redirect back.
        View::getInstance()->_exportVariableToView('item', $row);
        osc_redirect_to(osc_item_url());
    }
}
// A hook route: it acts then redirects, so it must reach the handler before any
// output is written.
osc_add_route_hook('storefront-item-admin', 'item/moderate/?$', 'item/moderate');
osc_add_hook('storefront-item-admin', 'storefront_admin_item_action');

/**
 * Unlink a logo slot's stored raster file, if any, from the uploads folder. Shared by
 * the upload/remove admin actions and the on-uninstall cleanup — none of them should
 * leave an orphaned file behind after the preference pointing at it is gone.
 */
if (!function_exists('storefront_logo_unlink_raster')) {
    function storefront_logo_unlink_raster($rasterKey)
    {
        $raster = osc_get_preference($rasterKey, 'storefront');
        if ($raster === '' || $raster === false) { return; }

        $path = osc_uploads_path() . $raster;
        if (file_exists($path)) { @unlink($path); }
    }
}

/**
 * Theme admin panel actions: brand text, logo upload/remove, and the settings form.
 * Hooked on `init_admin` (before any admin output). Core puts a CSRF token in each form;
 * every action checks it before it changes anything.
 */
if (!function_exists('storefront_admin_actions')) {
    function storefront_admin_actions()
    {
        $adminUrl = static function ($page) {
            return osc_admin_render_theme_url('oc-content/themes/storefront/admin/' . $page . '.php');
        };

        $action = (string) Params::getParam('action_specific');
        if (in_array($action, array('storefront_brand', 'storefront_upload_logo', 'storefront_remove_logo', 'storefront_settings'), true)) {
            // Theme settings are for administrators; a moderator's post changes nothing.
            if (osc_is_moderator()) {
                return;
            }
            osc_csrf_check();
        }

        switch ($action) {
            case 'storefront_brand':
                storefront_save_text('header_logo_text');
                osc_reset_preferences();
                osc_add_flash_ok_message(__('Brand settings updated correctly.', 'storefront'), 'admin');
                osc_redirect_to($adminUrl('header'));
                break;

            case 'storefront_upload_logo':
                $slot      = Params::getParam('slot') === 'compact' ? 'compact' : 'primary';
                $suffix    = $slot === 'compact' ? '_compact' : '';
                $svgKey    = 'brand_logo_svg' . $suffix;
                $rasterKey = 'logo' . $suffix;

                $file = Params::getFiles('logo_file');
                if (empty($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
                    osc_add_flash_error_message(__('An error has occurred, please try again.', 'storefront'), 'admin');
                    osc_redirect_to($adminUrl('header'));
                    break;
                }

                $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

                if ($ext === 'svg') {
                    $raw   = @file_get_contents($file['tmp_name']);
                    $clean = $raw !== false ? StorefrontSvg::clean($raw) : '';
                    if ($clean === '') {
                        osc_add_flash_error_message(
                            __('That SVG could not be used — it may be malformed, unsafe, or over the size limit.', 'storefront'),
                            'admin'
                        );
                        osc_redirect_to($adminUrl('header'));
                        break;
                    }

                    storefront_logo_unlink_raster($rasterKey);
                    osc_delete_preference($rasterKey, 'storefront');
                    osc_set_preference($svgKey, $clean, 'storefront');
                    osc_reset_preferences();
                    osc_add_flash_ok_message(__('The logo has been uploaded correctly.', 'storefront'), 'admin');
                } elseif ($ext === 'jpg' || $ext === 'jpeg' || $ext === 'png') {
                    try {
                        if (class_exists('mindstellar\\image\\Processor')) {
                            $processor = \mindstellar\image\Processor::site();
                            $image     = $processor->open($file['tmp_name']);
                            $fileExt   = $processor->defaultExt($image);
                            $filename  = 'storefront_logo' . $suffix . '.' . $fileExt;
                            $processor->save($image, osc_uploads_path() . $filename, $fileExt);
                        } else {
                            $img      = ImageResizer::fromFile($file['tmp_name']);
                            $fileExt  = $img->getExt();
                            $filename = 'storefront_logo' . $suffix . '.' . $fileExt;
                            $img->saveToFile(osc_uploads_path() . $filename);
                        }
                    } catch (Exception $e) {
                        osc_add_flash_error_message(__('An error has occurred, please try again.', 'storefront'), 'admin');
                        osc_redirect_to($adminUrl('header'));
                        break;
                    }

                    storefront_logo_unlink_raster($rasterKey);
                    osc_delete_preference($svgKey, 'storefront');
                    osc_set_preference($rasterKey, $filename, 'storefront');
                    osc_reset_preferences();
                    osc_add_flash_ok_message(__('The logo has been uploaded correctly.', 'storefront'), 'admin');
                } else {
                    osc_add_flash_error_message(__('Unsupported file type — upload an SVG, JPG or PNG.', 'storefront'), 'admin');
                }
                osc_redirect_to($adminUrl('header'));
                break;

            case 'storefront_remove_logo':
                $slot      = Params::getParam('slot') === 'compact' ? 'compact' : 'primary';
                $suffix    = $slot === 'compact' ? '_compact' : '';
                $svgKey    = 'brand_logo_svg' . $suffix;
                $rasterKey = 'logo' . $suffix;

                storefront_logo_unlink_raster($rasterKey);
                osc_delete_preference($svgKey, 'storefront');
                osc_delete_preference($rasterKey, 'storefront');
                osc_reset_preferences();
                osc_add_flash_ok_message(__('The logo has been removed.', 'storefront'), 'admin');
                osc_redirect_to($adminUrl('header'));
                break;

            case 'storefront_settings':
                $set = static function ($key) {
                    osc_set_preference($key, Params::getParam($key), 'storefront');
                };
                $setCheckbox = static function ($key) {
                    osc_set_preference($key, Params::getParam($key) ? '1' : '0', 'storefront');
                };

                $set('palette');
                $set('color_scheme');
                storefront_save_text('hero_headline');
                storefront_save_text('hero_tagline');
                $setCheckbox('hero_show_decor');
                $setCheckbox('hero_show_chips');
                $setCheckbox('home_show_featured');
                if (!storefront_core_place_field()) {
                    $set('location_input_type');
                }
                $set('search_location_type');
                storefront_save_text('keyword_placeholder');
                osc_set_preference('defaultShowAs@all', Params::getParam('defaultShowAs@all'), 'storefront');
                osc_set_preference('defaultShowAs@search', Params::getParam('defaultShowAs@all'));
                storefront_save_text('footer_message');
                if (!storefront_has_menus()) {
                    $set('social_facebook');
                    $set('social_twitter');
                    $set('social_instagram');
                    $set('social_youtube');
                    $set('social_linkedin');
                }
                $setCheckbox('footer_post_button');
                $setCheckbox('footer_link');

                osc_reset_preferences();
                osc_add_flash_ok_message(__('Theme settings updated correctly.', 'storefront'), 'admin');
                osc_redirect_to($adminUrl('settings'));
                break;
        }
    }
}

/**
 * On theme uninstall: drop every stored preference plus any raster logo files —
 * nothing of the theme's own state should survive it being removed.
 */
if (!function_exists('storefront_theme_delete')) {
    function storefront_theme_delete()
    {
        storefront_logo_unlink_raster('logo');
        storefront_logo_unlink_raster('logo_compact');
        Preference::getInstance()->delete(array('s_section' => 'storefront'));
    }
}

osc_admin_menu_appearance(
    __('Storefront: Brand', 'storefront'),
    osc_admin_render_theme_url('oc-content/themes/storefront/admin/header.php'),
    'storefront_brand'
);
osc_admin_menu_appearance(
    __('Storefront: Settings', 'storefront'),
    osc_admin_render_theme_url('oc-content/themes/storefront/admin/settings.php'),
    'storefront_settings'
);
// Name the theme's own admin screens in core's page title instead of "Appearance".
if (OC_ADMIN) {
    $storefrontAdminTitles = array(
        'oc-content/themes/storefront/admin/header.php'   => __('Storefront: Brand', 'storefront'),
        'oc-content/themes/storefront/admin/settings.php' => __('Storefront: Settings', 'storefront'),
    );
    $storefrontAdminFile = Params::getParamString('file');
    if (isset($storefrontAdminTitles[$storefrontAdminFile])) {
        $storefrontAdminTitle = $storefrontAdminTitles[$storefrontAdminFile];
        osc_add_filter('custom_appearance_title', static fn () => $storefrontAdminTitle);
    }
    unset($storefrontAdminTitles, $storefrontAdminFile, $storefrontAdminTitle);
}

// The theme prints its own feed link with a friendlier title than core's.
osc_add_theme_support('head', array('feed' => false));

osc_add_theme_support('widget_locations', array(
    'footer'         => array(
        'label'       => __('Footer', 'storefront'),
        'description' => __('Above the copyright line, on every page', 'storefront'),
    ),
    'search_sidebar' => array(
        'label'       => __('Search sidebar', 'storefront'),
        'description' => __('Below the filters on the search page', 'storefront'),
    ),
    'item_sidebar'   => array(
        'label'       => __('Listing sidebar', 'storefront'),
        'description' => __('Beside a listing', 'storefront'),
    ),
    'user-dashboard' => array(
        'label'       => __('Account dashboard', 'storefront'),
        'description' => __('On the signed-in user\'s dashboard', 'storefront'),
    ),
));

osc_add_hook('init_admin', 'storefront_migrate_social_fields');
osc_add_hook('init_admin', 'storefront_admin_actions');
osc_add_hook('theme_delete_storefront', 'storefront_theme_delete');

// Run once per request, mirroring bender: register defaults / migrate on load.
storefront_check_install();

if (!function_exists('storefront_distance_search')) {
    /**
     * Whether the site offers distance search.
     */
    function storefront_distance_search()
    {
        return osc_geo_search_enabled();
    }
}

// The sidebar draws the distance field in its location group, not at the end of the form.
osc_remove_hook('search_form', 'osc_search_distance_field');

/**
 * The "Full width" page template: the theme's own page.php without the narrow reading column.
 * The id is shared by our themes, so a page keeps the template when the site changes theme.
 */
if (!function_exists('storefront_page_templates')) {
    function storefront_page_templates(): void
    {
        if (function_exists('osc_register_page_template')) {
            osc_register_page_template('theme.full_width', array(
                'label'       => __('Full width', 'storefront'),
                'description' => __('The page uses the whole width of the content area.', 'storefront'),
                'render'      => 'page.php',
            ));
        }
    }
}

osc_add_hook('init', 'storefront_page_templates');

osc_add_hook('init', 'storefront_map_place_style');

/** Names the menu places the theme shows in Appearance > Menus. Older cores have no menus. */
if (!function_exists('storefront_menu_places')) {
    function storefront_menu_places(): void
    {
        if (function_exists('osc_menu')) {
            osc_add_theme_support('menus', array(
                'main'   => array('label' => __('Header', 'storefront'), 'depth' => 1, 'default' => array(
                    array('type' => 'builtin', 'ref' => 'home', 'label' => __('Home', 'storefront')),
                    array('type' => 'builtin', 'ref' => 'search', 'label' => __('Browse', 'storefront')),
                    array('type' => 'builtin', 'ref' => 'contact', 'label' => __('Help', 'storefront')),
                )),
                'footer' => array('label' => __('Footer', 'storefront'), 'depth' => 1),
                'social' => array(
                    'label' => __('Social icons', 'storefront'),
                    'depth' => 1,
                    'hint'  => __('Each link shows as an icon picked from its address, such as TikTok or Facebook; other sites get a plain link icon.', 'storefront'),
                ),
            ));
        }
    }
}

osc_add_hook('init', 'storefront_menu_places');

/** True on cores with Appearance > Menus. */
if (!function_exists('storefront_has_menus')) {
    function storefront_has_menus(): bool
    {
        return function_exists('osc_menu') && class_exists('mindstellar\\menu\\MenuService');
    }
}

/** Moves the old social_* fields into the Social icons menu, once, on cores with menus. */
if (!function_exists('storefront_migrate_social_fields')) {
    function storefront_migrate_social_fields(): void
    {
        if (!storefront_has_menus()) {
            return;
        }
        $icons = storefront_social_icons();
        $old   = array();
        $items = array();
        foreach (array('facebook', 'twitter', 'instagram', 'youtube', 'linkedin') as $key) {
            $url = trim((string) osc_get_preference('social_' . $key, 'storefront'));
            if ($url === '') {
                continue;
            }
            $old[] = $key;
            // An address typed without its scheme ("facebook.com/page") still moves.
            $url = preg_match('#^https?://#i', $url) ? $url : 'https://' . ltrim($url, '/');
            if (filter_var($url, FILTER_VALIDATE_URL) !== false) {
                $items[] = array('type' => 'link', 'url' => $url, 'label' => array(osc_language() => (string) ($icons[$key][0] ?? ucfirst($key))));
            }
        }
        if ($old === array()) {
            return;
        }
        $menus = \mindstellar\menu\MenuService::getInstance();
        // A Social menu that already exists wins; the old fields are no longer read.
        if ($menus->load('social') === null && $items !== array()
            && $menus->save('social', $items, __('Social icons', 'storefront')) !== array()
        ) {
            return;
        }
        foreach ($old as $key) {
            osc_delete_preference('social_' . $key, 'storefront');
        }
        osc_reset_preferences();
    }
}

/**
 * The menu the owner saved in Appearance > Menus, or null when there is none (or the core has no menus).
 *
 * @return array{label:string,items:array<int,array<string,mixed>>}|null
 */
if (!function_exists('storefront_saved_menu')) {
    function storefront_saved_menu(string $id): ?array
    {
        if (!storefront_has_menus()) {
            return null;
        }
        $saved = \mindstellar\menu\MenuService::getInstance()->load($id);
        if ($saved === null) {
            return null;
        }
        $items = array();
        foreach (osc_menu($id) as $item) {
            if (!empty($item['url']) && isset($item['label']) && (string) $item['label'] !== '') {
                $items[] = $item;
            }
        }

        return $items === array() ? null : array('label' => (string) $saved['label'], 'items' => $items);
    }
}

/**
 * True when the menu the owner saved for $id links to one of $urls, so the theme leaves out its own copy.
 * Pass the friendly and the plain URL of the page, since a menu can hold either.
 */
if (!function_exists('storefront_menu_has')) {
    function storefront_menu_has(string $id, string ...$urls): bool
    {
        static $keys = array();
        if (!isset($keys[$id])) {
            $keys[$id] = array();
            foreach (storefront_saved_menu($id)['items'] ?? array() as $item) {
                $keys[$id][storefront_url_key((string) $item['url'])] = true;
            }
        }
        foreach ($urls as $url) {
            if ($url !== '' && isset($keys[$id][storefront_url_key($url)])) {
                return true;
            }
        }

        return false;
    }
}

/**
 * The links of a menu place from Appearance > Menus, saved or the theme's default. Null on
 * cores without menus, and on cores without menu defaults while nothing is saved.
 *
 * @return array<int,array<string,mixed>>|null
 */
if (!function_exists('storefront_menu_links')) {
    function storefront_menu_links(string $id): ?array
    {
        if (!storefront_has_menus()) {
            return null;
        }
        $menus = \mindstellar\menu\MenuService::getInstance();
        if (!method_exists($menus, 'themeDefault') && $menus->load($id) === null) {
            return null;
        }
        $items = array();
        foreach (osc_menu($id) as $item) {
            if (!empty($item['url']) && isset($item['label']) && (string) $item['label'] !== '') {
                $items[] = $item;
            }
        }

        return $items;
    }
}

/**
 * Footer social icons: key => [label, sites, SVG path]. The key also names the old social_<key> field.
 * Developers add icons through the storefront_social_icons filter; the SVG path is printed as is.
 *
 * @return array<string,array{0:string,1:array<int,string>,2:string}>
 */
if (!function_exists('storefront_social_icons')) {
    function storefront_social_icons(): array
    {
        $icons = array(
            'facebook' => array(__('Facebook', 'storefront'), array('facebook.com', 'fb.com'), '<path d="M22 12a10 10 0 1 0-11.5 9.87v-6.98H7.9V12h2.6V9.8c0-2.57 1.53-4 3.87-4 1.12 0 2.3.2 2.3.2v2.5h-1.3c-1.28 0-1.68.8-1.68 1.62V12h2.86l-.46 2.89h-2.4v6.98A10 10 0 0 0 22 12z"/>'),
            'twitter' => array(__('Twitter / X', 'storefront'), array('x.com', 'twitter.com'), '<path d="M18.24 2h3.3l-7.2 8.23L23 22h-6.63l-5.2-6.8L5.1 22H1.8l7.7-8.8L1 2h6.8l4.7 6.2L18.24 2zm-1.16 18h1.83L7.02 3.9H5.06L17.08 20z"/>'),
            'instagram' => array(__('Instagram', 'storefront'), array('instagram.com'), '<path d="M12 2c2.72 0 3.06.01 4.12.06 1.07.05 1.79.22 2.43.46.66.26 1.22.6 1.77 1.15.55.55.9 1.11 1.15 1.77.24.64.41 1.36.46 2.43.05 1.06.06 1.4.06 4.12s-.01 3.06-.06 4.12c-.05 1.07-.22 1.79-.46 2.43-.26.66-.6 1.22-1.15 1.77-.55.55-1.11.9-1.77 1.15-.64.24-1.36.41-2.43.46-1.06.05-1.4.06-4.12.06s-3.06-.01-4.12-.06c-1.07-.05-1.79-.22-2.43-.46-.66-.26-1.22-.6-1.77-1.15-.55-.55-.9-1.11-1.15-1.77-.24-.64-.41-1.36-.46-2.43C2.01 15.06 2 14.72 2 12s.01-3.06.06-4.12c.05-1.07.22-1.79.46-2.43.26-.66.6-1.22 1.15-1.77.55-.55 1.11-.9 1.77-1.15.64-.24 1.36-.41 2.43-.46C8.94 2.01 9.28 2 12 2zm0 5a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8.2a3.2 3.2 0 1 1 0-6.4 3.2 3.2 0 0 1 0 6.4zm5.4-8.4a1.17 1.17 0 1 0 0-2.34 1.17 1.17 0 0 0 0 2.34z"/>'),
            'youtube' => array(__('YouTube', 'storefront'), array('youtube.com', 'youtu.be'), '<path d="M23.5 7.2a3 3 0 0 0-2.1-2.1C19.5 4.6 12 4.6 12 4.6s-7.5 0-9.4.5A3 3 0 0 0 .5 7.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 4.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-4.8zM9.6 15.6V8.4L15.8 12l-6.2 3.6z"/>'),
            'linkedin' => array(__('LinkedIn', 'storefront'), array('linkedin.com'), '<path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1 4.98 2.12 4.98 3.5zM.24 8.5h4.5V23H.24V8.5zM8.28 8.5h4.32v1.98h.06c.6-1.14 2.07-2.34 4.26-2.34 4.56 0 5.4 3 5.4 6.9V23h-4.5v-6.24c0-1.49-.03-3.4-2.07-3.4-2.07 0-2.39 1.62-2.39 3.3V23H8.28V8.5z"/>'),
            'tiktok' => array(__('TikTok', 'storefront'), array('tiktok.com'), '<path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/>'),
        );
        $filtered = osc_apply_filter('storefront_social_icons', $icons);

        return is_array($filtered) ? $filtered : $icons;
    }
}

/** The icon for a social link, chosen by its site; a plain link icon for a site with none. */
if (!function_exists('storefront_social_icon')) {
    function storefront_social_icon(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (storefront_social_icons() as $icon) {
            foreach ((array) ($icon[1] ?? array()) as $site) {
                if ($host === $site || str_ends_with($host, '.' . $site)) {
                    return (string) $icon[2];
                }
            }
        }

        return '<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>';
    }
}

/** A URL reduced to path and sorted query, so two links to the same page compare equal. */
if (!function_exists('storefront_url_key')) {
    function storefront_url_key(string $url): string
    {
        $path = rtrim(preg_replace('#/index\.php$#', '', (string) parse_url($url, PHP_URL_PATH)), '/');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        ksort($query);

        return $path . '?' . http_build_query($query);
    }
}

/** True when a menu link points at the page being shown. */
if (!function_exists('storefront_menu_current')) {
    function storefront_menu_current(string $url): bool
    {
        $key = storefront_url_key($url);
        if ($key === storefront_url_key((string) ($_SERVER['REQUEST_URI'] ?? '/'))) {
            return true;
        }
        // Home, Browse and Contact stay current on every page of their kind, filtered searches included.
        if ($key === storefront_url_key(osc_base_url())) {
            return osc_is_home_page();
        }
        if ($key === storefront_url_key(osc_search_url(array('page' => 'search')))) {
            return osc_is_search_page();
        }
        if ($key === storefront_url_key(osc_contact_url())) {
            return osc_is_contact_page();
        }

        return false;
    }
}

/** Whether the current static page uses the Full width template. */
if (!function_exists('storefront_is_full_width')) {
    function storefront_is_full_width(): bool
    {
        if (!osc_is_static_page()) {
            return false;
        }
        $meta = json_decode((string) osc_static_page_field('s_meta'), true);

        return is_array($meta) && ($meta['template'] ?? '') === 'theme.full_width';
    }
}
