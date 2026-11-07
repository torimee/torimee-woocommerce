<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Filters;

use Torimee\WooCommerce\Support\Hook;

/**
 * One class = one add_filter hook; registered in Plugin::FILTERS.
 */
abstract class Filter extends Hook
{
}
