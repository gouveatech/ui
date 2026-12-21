<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Mvc;

use Closure;
use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\RenderContext;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * Adapts one UI component to gouveatech/mvc's published ComponentInterface, without changing it.
 * MVC declares component slots to be trusted markup produced by application templates, so they are
 * passed on as TrustedHtml; properties are ordinary data and go through the UI schema validation.
 * The render scope is resolved on every call, so ids stay unique per request and never accumulate in
 * a long-lived adapter.
 */
final class MvcComponent implements ComponentInterface
{
    /** @param Closure(): RenderScope $scope */
    public function __construct(private readonly Closure $scope, private readonly string $component)
    {
    }

    /**
     * @param array<string, mixed> $properties
     * @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $trusted = [];
        foreach ($slots as $name => $markup) {
            $trusted[$name] = TrustedHtml::fromTrustedSource($markup);
        }

        return ($this->scope)()->render($this->component, $properties, $trusted)->toString();
    }
}
