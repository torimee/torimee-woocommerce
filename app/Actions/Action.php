<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Torimee\WooCommerce\Support\Hook;

/**
 * One class = one add_action hook; registered in Plugin::ACTIONS.
 */
abstract class Action extends Hook
{
}
