<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Exception\UnsafeUrlException;
use GouveaTech\Ui\Html\UrlPolicy;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UrlPolicyTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function refused(): iterable
    {
        $urls = [
            'javascript:alert(1)', 'JavaScript:alert(1)', 'JAVASCRIPT:alert(1)', ' javascript:alert(1)',
            "java\tscript:alert(1)", "java\nscript:alert(1)", "javascript\x00:alert(1)", 'javascript&colon;alert(1)',
            'jav&#x09;ascript:alert(1)', 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==', 'DATA:image/svg+xml,<svg>',
            'vbscript:msgbox(1)', 'file:///etc/passwd', 'blob:https://x/1', 'filesystem:https://x/temporary/a',
            '//evil.example/path', '\\\\evil.example', '/\\evil.example', 'https://user:pass@example.com/',
            'https://user@example.com/', 'http:///nohost', 'https:', 'ftp://example.com/', 'about:blank',
            '%0ajavascript:alert(1)', '/ok%00', '/ok%1f', '/ok%zz', "https://example.com/\u{200B}", "\u{FEFF}javascript:alert(1)",
            "/caminho\u{00A0}x", 'mailto:', 'tel:', '', str_repeat('a', 2049), "\xff\xfe", 'x:y/z',
        ];
        foreach ($urls as $url) {
            yield bin2hex(substr($url, 0, 40)) => [$url];
        }
    }

    /** @return iterable<string, array{string}> */
    public static function allowed(): iterable
    {
        foreach (['/', '/pedidos?pagina=2#lista', 'pedidos/1', '?q=a', '#secao', 'https://example.com/a?b=c', 'HTTP://EXAMPLE.COM', 'mailto:contato@example.com', 'tel:+5511999999999', '/a%20b', '../relativo', './x:y', '/busca?a=1&b=2'] as $url) {
            yield $url => [$url];
        }
    }

    #[DataProvider('refused')]
    public function testHostileUrlsAreRefused(string $url): void
    {
        self::assertFalse(UrlPolicy::isAllowed($url));
        $this->expectException(UnsafeUrlException::class);
        Ui::create()->scope()->render('link', ['href' => $url, 'label' => 'x']);
    }

    #[DataProvider('allowed')]
    public function testSafeUrlsAreAccepted(string $url): void
    {
        self::assertTrue(UrlPolicy::isAllowed($url));
        self::assertStringContainsString('href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5) . '"', Ui::create()->scope()->render('link', ['href' => $url, 'label' => 'x'])->toString());
    }

    public function testEveryUrlPropertyIsValidated(): void
    {
        $scope = Ui::create()->scope();
        $attempts = [
            fn () => $scope->render('navigation', ['label' => 'n', 'items' => [['label' => 'x', 'href' => 'javascript:alert(1)']]]),
            fn () => $scope->render('breadcrumb', ['items' => [['label' => 'x', 'href' => 'data:text/html,x'], ['label' => 'y']]]),
            fn () => $scope->render('dropdown', ['label' => 'd', 'items' => [['label' => 'x', 'href' => '//evil']]]),
            fn () => $scope->render('pagination', ['current' => 1, 'total' => 2, 'hrefPattern' => 'javascript:go({page})']),
        ];
        $refused = 0;
        foreach ($attempts as $attempt) {
            try {
                $attempt();
            } catch (UnsafeUrlException) {
                $refused++;
            }
        }

        self::assertSame(count($attempts), $refused);
    }
}
