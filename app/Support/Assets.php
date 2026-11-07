<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Support;

use Torimee\WooCommerce\Plugin;

/**
 * Scripts built by Vite into assets/build/{entry}.js. Dependencies must match the externals in vite.config.ts.
 */
final class Assets
{
    /**
     * @param list<string> $dependencies
     */
    public static function registerScript(string $handle, string $entry, array $dependencies): void
    {
        $file = "assets/build/{$entry}.js";
        $path = Plugin::path($file);
        $version = is_readable($path) ? (string)filemtime($path) : TORIMEE_VERSION;

        wp_register_script($handle, Plugin::url($file), $dependencies, $version, ['in_footer' => true]);
        wp_set_script_translations($handle, 'torimee', Plugin::path('languages'));
    }
}
