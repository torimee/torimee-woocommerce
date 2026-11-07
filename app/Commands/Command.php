<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Commands;

/**
 * One class = one `wp torimee <name>` command; registered in Plugin::COMMANDS.
 */
abstract class Command
{
    public string $name;

    public string $shortdesc;

    /**
     * WP-CLI synopsis, e.g. [['type' => 'positional', 'name' => 'order_id']].
     *
     * @return list<array<string, mixed>>
     */
    public function synopsis(): array
    {
        return [];
    }

    /**
     * @param list<string> $args
     * @param array<string, string> $assocArgs
     */
    abstract public function __invoke(array $args, array $assocArgs): void;
}
