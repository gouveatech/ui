<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Exception\DuplicateIdException;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Tests\Support\Catalog;
use GouveaTech\Ui\Tests\Support\Dom;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\TestCase;

final class TrustedHtmlAndIdsTest extends TestCase
{
    public function testStringSlotsAreEscapedAndTrustedHtmlIsInsertedVerbatim(): void
    {
        $scope = Ui::create()->scope();

        $escaped = $scope->render('card', ['title' => 'T'], ['content' => '<em>texto</em>'])->toString();
        $trusted = $scope->render('card', ['title' => 'T'], ['content' => TrustedHtml::fromTrustedSource('<em>texto</em>')])->toString();

        self::assertStringContainsString('&lt;em&gt;texto&lt;/em&gt;', $escaped);
        self::assertStringContainsString('<em>texto</em>', $trusted);
    }

    public function testTrustedHtmlIsAnExplicitPromiseNotASanitizer(): void
    {
        // Documented behaviour: fromTrustedSource() never cleans its input. Escaping is the default;
        // arbitrary third-party HTML must be sanitized by the application before it is declared trusted.
        $html = TrustedHtml::fromTrustedSource('<b onclick="x">b</b>')->toString();

        self::assertSame('<b onclick="x">b</b>', $html);
        self::assertSame('&lt;b&gt;', TrustedHtml::text('<b>')->toString());
        self::assertSame('a&lt;b&gt;<i>c</i>', TrustedHtml::join('a', '<b>', TrustedHtml::fromTrustedSource('<i>c</i>'))->toString());
    }

    public function testContentPropertiesAcceptOnlyStringsOrTrustedHtml(): void
    {
        $this->expectException(InvalidPropertyException::class);
        Ui::create()->scope()->render('tabs', ['label' => 'x', 'items' => [['label' => 'a', 'content' => new \ArrayObject()]]]);
    }

    public function testDuplicateExplicitIdsInOneScopeAreRefused(): void
    {
        $scope = Ui::create()->scope();
        $scope->render('button', ['id' => 'salvar', 'label' => 'Salvar']);

        $this->expectException(DuplicateIdException::class);
        $scope->render('badge', ['id' => 'salvar', 'label' => 'x']);
    }

    public function testDuplicateIdsInsideOneComponentAreRefused(): void
    {
        $this->expectException(DuplicateIdException::class);
        Ui::create()->scope()->render('accordion', ['items' => [
            ['id' => 'faq', 'title' => 'a', 'content' => 'a'],
            ['id' => 'faq', 'title' => 'b', 'content' => 'b'],
        ]]);
    }

    public function testGeneratedIdsNeverReuseAnExplicitId(): void
    {
        $scope = Ui::create()->scope();
        $scope->claimId('gtui-input-1');
        $html = $scope->render('input', ['name' => 'n', 'label' => 'Nome'])->toString();

        self::assertStringNotContainsString('id="gtui-input-1"', $html);
        self::assertStringContainsString('id="gtui-input-2"', $html);
    }

    public function testAnExplicitIdEqualToAnEarlierGeneratedIdIsRefused(): void
    {
        $scope = Ui::create()->scope();
        $scope->render('input', ['name' => 'n', 'label' => 'Nome']);

        $this->expectException(DuplicateIdException::class);
        $scope->render('button', ['id' => 'gtui-input-1', 'label' => 'x']);
    }

    public function testWholeCatalogHasUniqueIds(): void
    {
        $scope = Ui::create()->scope();
        $html = '';
        foreach (Catalog::entries() as $component => $entry) {
            $html .= $scope->render($component, $entry['props'], $entry['slots'])->toString();
        }
        $ids = [];
        foreach (Dom::elements(Dom::parse($html), '//*[@id]') as $element) {
            $ids[] = $element->getAttribute('id');
        }

        self::assertNotEmpty($ids);
        self::assertSame(count($ids), count(array_unique($ids)));
    }

    public function testInvalidIdsAreRefused(): void
    {
        $refused = 0;
        foreach (['1abc', 'a b', 'a"b', '', 'a:b', str_repeat('a', 129)] as $id) {
            try {
                Ui::create()->scope()->render('button', ['id' => $id, 'label' => 'x']);
            } catch (InvalidPropertyException) {
                $refused++;
            }
        }

        self::assertSame(6, $refused);
    }
}
