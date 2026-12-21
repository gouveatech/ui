<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Exception\InvalidAttributeException;
use GouveaTech\Ui\Exception\UnsafeUrlException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AttributesTest extends TestCase
{
    /** @return iterable<string, array{array<mixed>}> */
    public static function refusedUserAttributes(): iterable
    {
        yield 'onclick' => [['onclick' => 'alert(1)']];
        yield 'ONCLICK' => [['ONCLICK' => 'alert(1)']];
        yield 'onfocus' => [['onfocus' => 'x']];
        yield 'style' => [['style' => 'background:url(javascript:alert(1))']];
        yield 'srcdoc' => [['srcdoc' => '<script>']];
        yield 'href' => [['href' => '/x']];
        yield 'formaction' => [['formaction' => 'javascript:x']];
        yield 'id' => [['id' => 'x']];
        yield 'role' => [['role' => 'button']];
        yield 'tabindex' => [['tabindex' => '1']];
        yield 'autofocus' => [['autofocus' => true]];
        yield 'reserved data-gt' => [['data-gt-tenant' => 'other']];
        yield 'reserved data-gt-tabs' => [['data-gt-tabs' => 'true']];
        yield 'aria-hidden' => [['aria-hidden' => 'true']];
        yield 'attribute name injection' => [['class" onclick="x' => 'y']];
        yield 'space in name' => [['data-a b' => 'y']];
        yield 'numeric key' => [[0 => 'x']];
        yield 'array value' => [['title' => ['x']]];
        yield 'bad class token' => [['class' => 'a"b']];
        yield 'bad dir' => [['dir' => 'sideways']];
        yield 'bad lang' => [['lang' => 'en us']];
        yield 'control char' => [['title' => "a\x01b"]];
        yield 'invalid utf8' => [['title' => "\xff"]];
        yield 'bare true title' => [['title' => true]];
        yield 'bad describedby' => [['aria-describedby' => 'ok "bad"']];
    }

    /** @param array<mixed> $attributes */
    #[DataProvider('refusedUserAttributes')]
    public function testUnsafeOrControlledUserAttributesAreRefused(array $attributes): void
    {
        $this->expectException(InvalidAttributeException::class);
        Attributes::fromUser($attributes);
    }

    public function testComponentAttributesRefuseHandlersStylesAndUnsafeUrls(): void
    {
        $refused = [];
        foreach (['onclick' => 'x', 'style' => 'color:red', 'srcdoc' => 'x', 'popovertarget' => 'x'] as $name => $value) {
            try {
                Attributes::of([$name => $value]);
            } catch (InvalidAttributeException) {
                $refused[] = $name;
            }
        }
        self::assertSame(['onclick', 'style', 'srcdoc', 'popovertarget'], $refused);

        $this->expectException(UnsafeUrlException::class);
        Attributes::of(['href' => 'javascript:alert(1)']);
    }

    public function testAllowedUserAttributesAreEscapedAndMerged(): void
    {
        $html = Ui::create()->scope()->render('button', [
            'label' => 'Ok',
            'attributes' => [
                'class' => '  extra   another ',
                'data-track' => '"><script>x</script>',
                'aria-label' => 'Confirmar pedido',
                'title' => "Fulano's",
                'hidden' => false,
                'lang' => 'pt-BR',
            ],
        ])->toString();

        self::assertStringContainsString('class="gt-button gt-ui-button extra another"', $html);
        self::assertStringContainsString('data-track="&quot;&gt;&lt;script&gt;x&lt;/script&gt;"', $html);
        self::assertStringContainsString('aria-label="Confirmar pedido"', $html);
        self::assertStringContainsString('title="Fulano&apos;s"', $html);
        self::assertStringNotContainsString('hidden', $html);
    }

    public function testUserAttributesCannotOverrideComponentControlledOnes(): void
    {
        $this->expectException(InvalidAttributeException::class);
        $this->expectExceptionMessage('controlled by the component');
        Ui::create()->scope()->render('navigation', [
            'label' => 'Principal',
            'items' => [['label' => 'Início', 'href' => '/']],
            'attributes' => ['aria-label' => 'Outro rótulo'],
        ]);
    }

    public function testConflictingNonTokenAttributeIsRefused(): void
    {
        $this->expectException(InvalidAttributeException::class);
        Attributes::of(['title' => 'a'])->merge(Attributes::fromUser(['title' => 'b']));
    }

    public function testTokenListsMerge(): void
    {
        $merged = Attributes::of(['aria-describedby' => 'hint-1', 'class' => 'a'])
            ->merge(Attributes::fromUser(['aria-describedby' => 'extra-2', 'class' => 'b a']));

        self::assertSame(' aria-describedby="hint-1 extra-2" class="a b"', $merged->render());
    }
}
