<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/** Functions the theme no longer uses, kept for child themes. */

if (!function_exists('storefront_core_place_field')) {
    /**
     * Whether the core prints the Location field and owns its style setting.
     *
     * @deprecated 2.8.0 Every core the theme supports does. Call osc_place_field() without a check.
     */
    function storefront_core_place_field(): bool
    {
        return function_exists('osc_place_field') && function_exists('osc_item_place_style');
    }
}

if (!function_exists('storefront_has_menus')) {
    /**
     * Whether the core has Appearance > Menus.
     *
     * @deprecated 2.8.0 Every core the theme supports does. Call osc_menu() without a check.
     */
    function storefront_has_menus(): bool
    {
        return function_exists('osc_menu') && class_exists('mindstellar\\menu\\MenuService');
    }
}

if (!function_exists('storefront_listing_mark')) {
    /**
     * The required mark for a listing form label, when core's Listings settings require that field.
     *
     * @deprecated 2.8.0 Use osc_item_form_fields(), which prints the fields with their marks.
     *
     * @param string $field 'price', 'photos', 'country', 'region' or 'city'
     *
     * @return string
     */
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
