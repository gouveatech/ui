<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Browser;

/** Only the previously observed host socket exhaustion is safe to retry automatically. */
final class BrowserRetryPolicy
{
    public static function isKnownHostSocketExhaustion(string $message): bool
    {
        return preg_match('/\bnet::ERR_NO_BUFFER_SPACE\b/', $message) === 1;
    }
}
