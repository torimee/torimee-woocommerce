<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

/**
 * Translations shipped in languages/ (the plugin is not hosted on wordpress.org).
 */
final class LoadTranslations extends Action
{
    public string $hook = 'init';

    public int $acceptedArgs = 0;

    public function handle(): void
    {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- not on wordpress.org
        load_plugin_textdomain('torimee', false, dirname(plugin_basename(TORIMEE_FILE)) . '/languages');
    }
}
