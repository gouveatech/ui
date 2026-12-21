<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Multitenant;

use GouveaTech\Multitenant\TenantId;

/**
 * Derives the design-system tenant theme id from a gouveatech/multitenant TenantId. Text tenant ids
 * may hold up to 128 ASCII letters (either case), digits, dots and underscores, while theme ids (and the
 * [data-gt-tenant] selector) accept only 1-32 characters of a-z, 0-9 and hyphens, so the key is "t"
 * plus 31 hex digits of the SHA-256 of the canonical tenant value: deterministic, type-aware (integer 7
 * and text "7" differ) and never made by copying tenant text into CSS or HTML.
 */
final class TenantThemeKey
{
    private function __construct()
    {
    }

    public static function for(TenantId $tenant): string
    {
        return 't' . substr(hash('sha256', $tenant->canonicalValue()), 0, 31);
    }
}
