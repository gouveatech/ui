<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Components;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Component\ComponentSchema;
use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * Responsive grid. "auto" reuses the design system .gt-grid (auto-fit columns of at least 16rem); a
 * fixed column count collapses to fewer columns through container queries, so it never overflows.
 */
final class Grid implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::enum('columns', ['auto', '2', '3', '4'], 'auto'),
            Prop::enum('gap', ['sm', 'md', 'lg'], 'md'),
            Prop::enum('tag', ['div', 'section'], 'div'),
        ], ['content']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $columns = $props->string('columns');
        $gap = $props->string('gap');
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass($columns === 'auto' ? 'gt-grid' : 'gt-ui-grid gt-ui-grid--cols-' . $columns)
            ->withClass($gap === 'md' ? '' : 'gt-ui-gap--' . $gap)
            ->merge($props->attributes());

        return Element::render($props->string('tag'), $attributes, $slots->get('content'));
    }
}
