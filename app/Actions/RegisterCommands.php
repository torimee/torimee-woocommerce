<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Torimee\WooCommerce\Plugin;
use WP_CLI;

/**
 * `wp torimee <command>` — cli_init fires only under WP-CLI.
 */
final class RegisterCommands extends Action
{
    public string $hook = 'cli_init';

    public int $acceptedArgs = 0;

    public function handle(): void
    {
        foreach (Plugin::COMMANDS as $class) {
            $command = new $class();

            WP_CLI::add_command('torimee ' . $command->name, $command, [
                'shortdesc' => $command->shortdesc,
                'synopsis' => $command->synopsis(),
            ]);
        }
    }
}
