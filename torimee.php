<?php

/**
 * Plugin Name:          Torimee
 * Plugin URI:           https://torimee.com
 * Description:          Torimee payment orchestration for WooCommerce — customers pay on the Torimee hosted checkout.
 * Version:              0.1.0
 * Requires at least:    6.8
 * Requires PHP:         8.3
 * Requires Plugins:     woocommerce
 * Author:               Torimee
 * Author URI:           https://torimee.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          torimee
 * Domain Path:          /languages
 * WC requires at least: 9.0
 * WC tested up to:      11.2
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

const TORIMEE_VERSION = '0.1.0';
const TORIMEE_FILE = __FILE__;

// A development checkout without `composer install`; the release zip always ships vendor/.
if (!is_readable(__DIR__ . '/vendor/autoload.php')) {
    return;
}

require_once __DIR__ . '/vendor/autoload.php';

Torimee\WooCommerce\Plugin::boot();
