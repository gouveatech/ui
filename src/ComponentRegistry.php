<?php

declare(strict_types=1);

namespace GouveaTech\Ui;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Components;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Exception\UnknownComponentException;

/** Immutable, explicit name-to-component map; components are never chosen from request data. */
final class ComponentRegistry
{
    public const NAME_PATTERN = '/\A[a-z][a-z0-9]*(?:-[a-z0-9]+)*\z/D';

    /** @param array<string, ComponentInterface> $components */
    private function __construct(private readonly array $components)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /** Every component shipped with gouveatech/ui. */
    public static function builtIn(): self
    {
        return new self([
            'container' => new Components\Container(),
            'grid' => new Components\Grid(),
            'stack' => new Components\Stack(),
            'card' => new Components\Card(),
            'button' => new Components\Button(),
            'link' => new Components\Link(),
            'badge' => new Components\Badge(),
            'alert' => new Components\Alert(),
            'label' => new Components\Label(),
            'field-error' => new Components\FieldError(),
            'input' => new Components\Input(),
            'select' => new Components\Select(),
            'textarea' => new Components\Textarea(),
            'checkbox' => new Components\Checkbox(),
            'radio' => new Components\Radio(),
            'radio-group' => new Components\RadioGroup(),
            'form-grid' => new Components\FormGrid(),
            'navigation' => new Components\Navigation(),
            'breadcrumb' => new Components\Breadcrumb(),
            'tabs' => new Components\Tabs(),
            'accordion' => new Components\Accordion(),
            'dialog' => new Components\Dialog(),
            'dropdown' => new Components\Dropdown(),
            'pagination' => new Components\Pagination(),
            'empty-state' => new Components\EmptyState(),
            'loading-state' => new Components\LoadingState(),
        ]);
    }

    /** A copy with one more component; replacing an existing name is refused. */
    public function with(string $name, ComponentInterface $component): self
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1 || strlen($name) > 64) {
            throw new InvalidConfigurationException('Component names must be lowercase words separated by hyphens.');
        }
        if (isset($this->components[$name])) {
            throw new InvalidConfigurationException('A component with this name is already registered.');
        }
        $components = $this->components;
        $components[$name] = $component;

        return new self($components);
    }

    public function has(string $name): bool
    {
        return isset($this->components[$name]);
    }

    public function get(string $name): ComponentInterface
    {
        return $this->components[$name] ?? throw new UnknownComponentException('The requested UI component is not registered.');
    }

    /** @return array<string, ComponentInterface> */
    public function all(): array
    {
        return $this->components;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->components);
    }
}
