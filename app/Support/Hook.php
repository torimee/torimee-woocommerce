<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Support;

/**
 * Base of Actions\Action and Filters\Filter: the hook to attach to and a public `handle(...)` method.
 */
abstract class Hook
{
    public string $hook;

    public int $priority = 10;

    public int $acceptedArgs = 1;

    public function callback(): callable
    {
        $callback = [$this, 'handle'];

        if (!is_callable($callback)) {
            throw new \LogicException(static::class . ' must define a public handle() method.');
        }

        return $callback;
    }
}
