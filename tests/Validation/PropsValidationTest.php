<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Validation;

use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Exception\InvalidSlotException;
use GouveaTech\Ui\Exception\UnknownComponentException;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PropsValidationTest extends TestCase
{
    /** @return iterable<string, array{string, array<mixed>}> */
    public static function invalidProps(): iterable
    {
        yield 'unknown property' => ['button', ['label' => 'x', 'onclick' => 'y']];
        yield 'missing required' => ['button', []];
        yield 'string expected' => ['button', ['label' => 123]];
        yield 'no stringable coercion' => ['button', ['label' => new \ArrayObject()]];
        yield 'bool expected' => ['button', ['label' => 'x', 'disabled' => 'true']];
        yield 'enum value' => ['button', ['label' => 'x', 'type' => 'image']];
        yield 'int expected' => ['card', ['headingLevel' => '2']];
        yield 'int below range' => ['card', ['headingLevel' => 1]];
        yield 'int above range' => ['card', ['headingLevel' => 7]];
        yield 'invalid utf8' => ['button', ['label' => "\xc3\x28"]];
        yield 'control chars' => ['button', ['label' => "a\x00b"]];
        yield 'too long' => ['badge', ['label' => str_repeat('a', 201)]];
        yield 'items not list' => ['navigation', ['label' => 'n', 'items' => ['a' => ['label' => 'x', 'href' => '/']]]];
        yield 'items empty' => ['navigation', ['label' => 'n', 'items' => []]];
        yield 'item not array' => ['navigation', ['label' => 'n', 'items' => ['x']]];
        yield 'item unknown key' => ['navigation', ['label' => 'n', 'items' => [['label' => 'x', 'href' => '/', 'target' => '_blank']]]];
        yield 'item missing required' => ['navigation', ['label' => 'n', 'items' => [['href' => '/']]]];
        yield 'attributes not array' => ['button', ['label' => 'x', 'attributes' => 'class="x"']];
        yield 'numeric property name' => ['button', ['label' => 'x', 0 => 'y']];
    }

    /** @param array<mixed> $props */
    #[DataProvider('invalidProps')]
    public function testInvalidPropertiesAreRefused(string $component, array $props): void
    {
        $this->expectException(InvalidPropertyException::class);
        Ui::create()->scope()->render($component, $props);
    }

    public function testUndeclaredSlotsAndNonStringSlotsAreRefused(): void
    {
        $refused = 0;
        foreach ([['footer' => 'x'], ['before' => 123], [0 => 'x'], ['before' => "\xff"]] as $slots) {
            try {
                Ui::create()->scope()->render('button', ['label' => 'x'], $slots);
            } catch (InvalidSlotException) {
                $refused++;
            }
        }

        self::assertSame(4, $refused);
    }

    public function testUnknownComponent(): void
    {
        $this->expectException(UnknownComponentException::class);
        Ui::create()->scope()->render('form-builder');
    }

    public function testConfigurationValidation(): void
    {
        $refused = 0;
        $attempts = [
            fn () => UiConfiguration::defaults()->withIdPrefix('Bad Prefix'),
            fn () => UiConfiguration::defaults()->withLimits(0, 10),
            fn () => UiConfiguration::defaults()->withLimits(10, 0),
            fn () => UiConfiguration::defaults()->withComponent('Bad_Name', new \GouveaTech\Ui\Components\Badge()),
            fn () => Prop::enum('x', ['a'], 'b'),
            fn () => Prop::string('Bad-Name'),
            fn () => Ui::create()->scope(idPrefix: '9x'),
            fn () => Ui::create()->scope()->id('Bad Hint'),
        ];
        foreach ($attempts as $attempt) {
            try {
                $attempt();
            } catch (InvalidConfigurationException) {
                $refused++;
            }
        }

        self::assertSame(count($attempts), $refused);
    }

    public function testIdPrefixIsConfigurablePerScope(): void
    {
        $html = Ui::create()->scope(idPrefix: 'sidebar')->render('input', ['name' => 'q', 'label' => 'Buscar'])->toString();

        self::assertStringContainsString('id="sidebar-input-1"', $html);
    }

    public function testBuiltInRegistryListsEveryComponent(): void
    {
        self::assertSame([
            'container', 'grid', 'stack', 'card', 'button', 'link', 'badge', 'alert', 'label', 'field-error',
            'input', 'select', 'textarea', 'checkbox', 'radio', 'radio-group', 'form-grid', 'navigation',
            'breadcrumb', 'tabs', 'accordion', 'dialog', 'dropdown', 'pagination', 'empty-state', 'loading-state',
        ], UiConfiguration::defaults()->components->names());
    }
}
