<?php

declare(strict_types=1);

namespace Torimee\WooCommerce;

use Torimee\WooCommerce\Actions\Action;
use Torimee\WooCommerce\Commands\Command;
use Torimee\WooCommerce\Filters\Filter;
use Torimee\WooCommerce\RestApiRoutes\RestApiRoute;

/**
 * Registers every hook, REST route and WP-CLI command of the plugin. New classes are added to the lists below.
 */
final class Plugin
{
    /** @var list<class-string<Action>> */
    private const array ACTIONS = [
        Actions\DeclareCompatibility::class,
        Actions\LoadTranslations::class,
        Actions\RegisterBlocksIntegration::class,
        Actions\RegisterRestRoutes::class,
        Actions\RegisterCommands::class,
        Actions\SyncPaymentOnThankYou::class,
    ];

    /** @var list<class-string<Filter>> */
    private const array FILTERS = [
        Filters\RegisterGateway::class,
        Filters\AddSettingsLink::class,
    ];

    /** @var list<class-string<RestApiRoute>> */
    public const array REST_API_ROUTES = [
        RestApiRoutes\WebhookRoute::class,
        RestApiRoutes\TestConnectionRoute::class,
    ];

    /** @var list<class-string<Command>> */
    public const array COMMANDS = [
        Commands\TestConnectionCommand::class,
        Commands\PaymentCommand::class,
        Commands\SyncCommand::class,
    ];

    public static function boot(): void
    {
        foreach (self::ACTIONS as $class) {
            $action = new $class();
            add_action($action->hook, $action->callback(), $action->priority, $action->acceptedArgs);
        }

        foreach (self::FILTERS as $class) {
            $filter = new $class();
            add_filter($filter->hook, $filter->callback(), $filter->priority, $filter->acceptedArgs);
        }
    }

    public static function url(string $path = ''): string
    {
        return plugins_url($path, TORIMEE_FILE);
    }

    public static function path(string $path = ''): string
    {
        return plugin_dir_path(TORIMEE_FILE) . $path;
    }
}
