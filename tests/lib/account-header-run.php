<?php
/*
 * Storefront — a Shopclass public theme.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Renders common/account-header.php on stub core functions and prints it.
 * Usage: php tests/lib/account-header-run.php <core_nav 0|1> [page]
 */

$core = ($argv[1] ?? '1') === '1';
$sf_page = $argv[2] ?? 'user-dashboard';

function __($s, $d = null) { return $s; }
function _e($s, $d = null) { echo $s; }
function osc_esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function sf_account_user() { return array('dt_reg_date' => '2024-01-01', 's_city' => '', 's_region' => '', 'b_company' => 0); }
function osc_logged_user_name() { return 'Ana'; }
function osc_logged_user_id() { return 1; }
function storefront_location_line($a) { return ''; }
function osc_is_shopper() { return false; }
function osc_billing_enabled() { return true; }
function osc_get_osclass_location() { return 'user'; }
function sf_has_avatar() { return false; }
function storefront_icon($n, $s = 16, $c = '') { return '<svg data-icon="' . $n . '"></svg>'; }
function osc_user_avatar_url() { return ''; }
function osc_user_public_profile_url() { return '/u/1'; }
function osc_user_dashboard_url() { return '/dash'; }
function osc_user_list_items_url() { return '/items'; }
function osc_user_alerts_url() { return '/alerts'; }
function osc_user_profile_url() { return '/profile'; }
function osc_change_user_email_url() { return '/signin'; }
function osc_billing_wallet_url() { return '/wallet'; }
function osc_apply_filter($n, $v) { return $v; }
function osc_run_hook($n) { echo '<!--hook:' . $n . '-->'; }
class Item
{
    public static function getInstance() { return new self(); }
    public function countItemTypesByUserID() { return 0; }
}
if ($core) {
    function osc_account_nav() { return '<nav class="oe-account-nav"><details class="oe-account-nav-menu"><ul><li class="opt_dashboard"><a href="/dash" aria-current="page">Dashboard</a></li></ul></details></nav>'; }
}

ob_start();
require dirname(__DIR__, 2) . '/common/account-header.php';
echo ob_get_clean();
