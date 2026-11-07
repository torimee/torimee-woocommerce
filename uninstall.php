<?php

/**
 * Removes the plugin settings and caches. Order data (Torimee payment ids in order meta) stays with the orders.
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('woocommerce_torimee_settings');
delete_transient('torimee_currencies');
