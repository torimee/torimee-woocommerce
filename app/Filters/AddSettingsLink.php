<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Filters;

use Torimee\WooCommerce\Gateway\TorimeeGateway;

/**
 * "Settings" next to "Deactivate" on the Plugins screen.
 */
final class AddSettingsLink extends Filter
{
    public function __construct()
    {
        $this->hook = 'plugin_action_links_' . plugin_basename(TORIMEE_FILE);
    }

    /**
     * @param array<string|int, string> $links
     * @return array<string|int, string>
     */
    public function handle(array $links): array
    {
        $url = admin_url('admin.php?page=wc-settings&tab=checkout&section=' . TorimeeGateway::ID);

        return ['settings' => sprintf('<a href="%s">%s</a>', esc_url($url), esc_html__('Settings', 'torimee'))] + $links;
    }
}
