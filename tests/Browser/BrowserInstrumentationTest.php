<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Browser;

use PHPUnit\Framework\TestCase;

final class BrowserInstrumentationTest extends TestCase
{
    public function testOnlyKnownHostSocketExhaustionIsRetried(): void
    {
        self::assertTrue(BrowserRetryPolicy::isKnownHostSocketExhaustion('net::ERR_NO_BUFFER_SPACE'));
        self::assertFalse(BrowserRetryPolicy::isKnownHostSocketExhaustion('net::ERR_CONNECTION_RESET'));
        self::assertFalse(BrowserRetryPolicy::isKnownHostSocketExhaustion('net::ERR_EMPTY_RESPONSE'));
        self::assertFalse(BrowserRetryPolicy::isKnownHostSocketExhaustion('Uncaught TypeError in catalogue page'));
    }

    public function testPhpServerDiagnosticsAreDetectedWithoutRetainingLogContent(): void
    {
        $output = "[server] 127.0.0.1 GET / [200]\nPHP Warning: synthetic failure with request data\nPHP Fatal error: synthetic failure\n";

        self::assertSame(['warning', 'fatal error'], PhpServerDiagnostics::errorTypes($output));
        self::assertSame([], PhpServerDiagnostics::errorTypes('[server] 127.0.0.1 GET / [200]'));
    }
}
