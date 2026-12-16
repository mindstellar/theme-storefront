<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

if (!function_exists('storefront_home_url')) {
    function storefront_home_url(): string
    {
        return function_exists('osc_home_url') ? osc_home_url() : osc_base_url();
    }
}

if (!function_exists('storefront_language_field')) {
    function storefront_language_field(): string
    {
        return function_exists('osc_language_field') ? osc_language_field() : '';
    }
}
