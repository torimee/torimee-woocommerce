<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

enum RefundStatus: string
{
    case Requested = 'requested';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
