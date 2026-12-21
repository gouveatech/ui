<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Component\PropType;
use GouveaTech\Ui\Tests\Support\Catalog;
use GouveaTech\Ui\Tests\Support\Dom;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every text property and string slot of every component is escaped in text and attribute positions. */
final class XssTest extends TestCase
{
    private const PAYLOADS = [
        '"><script>alert(1)</script>',
        "'><img src=x onerror=alert(1)>",
        '</textarea><script>alert(1)</script>',
        '<svg onload=alert(1)>',
        '" onmouseover="alert(1)" x="',
        '<a href="javascript:alert(1)">x</a>',
        '<style>body{display:none}</style>',
        '{{constructor.constructor("alert(1)")()}}',
    ];

    /** @return iterable<string, array{string, string}> */
    public static function componentsAndPayloads(): iterable
    {
        foreach (array_keys(Catalog::entries()) as $component) {
            foreach (self::PAYLOADS as $index => $payload) {
                yield $component . ' #' . $index => [$component, $payload];
            }
        }
    }

    #[DataProvider('componentsAndPayloads')]
    public function testTextPropertiesAndSlotsAreEscaped(string $component, string $payload): void
    {
        $ui = Ui::create();
        $entry = Catalog::entries()[$component];
        $schema = $ui->configuration()->components->get($component)->schema();
        $props = $entry['props'];
        foreach ($schema->props as $name => $prop) {
            if ($prop->type === PropType::String && strlen($payload) <= $prop->max && !in_array($name, ['for', 'hrefPattern', 'autocomplete', 'min', 'max', 'step', 'describedBy'], true)) {
                $props[$name] = $payload;
            }
            if ($prop->type === PropType::Content) {
                $props[$name] = $payload;
            }
            if ($prop->type === PropType::Items && isset($props[$name]) && is_array($props[$name])) {
                $items = [];
                foreach ($props[$name] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    foreach ($prop->itemProps as $itemProp) {
                        if (in_array($itemProp->type, [PropType::String, PropType::Content], true) && $itemProp->name !== 'value') {
                            $item[$itemProp->name] = $payload;
                        }
                    }
                    $items[] = $item;
                }
                $props[$name] = $items;
            }
        }
        $slots = [];
        foreach ($schema->slots as $slot) {
            $slots[$slot] = $payload;
        }

        $html = $ui->scope()->render($component, $props, $slots)->toString();
        $xpath = Dom::parse($html);

        self::assertSame([], Dom::dangers($xpath), $html);
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<svg', $html);
        self::assertStringNotContainsString('<style', $html);
        self::assertStringNotContainsString('<img', $html);
    }

    public function testEveryCatalogEntryRendersWithoutDangerousMarkup(): void
    {
        $scope = Ui::create()->scope();
        $problems = [];
        foreach (Catalog::entries() as $component => $entry) {
            $problems[$component] = Dom::dangers(Dom::parse($scope->render($component, $entry['props'], $entry['slots'])->toString()));
        }

        self::assertSame(array_fill_keys(array_keys(Catalog::entries()), []), $problems);
    }
}
