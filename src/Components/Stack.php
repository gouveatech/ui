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
 * Vertical rhythm (design system .gt-stack) or a wrapping horizontal row (design system .gt-cluster).
 */
final class Stack implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::enum('direction', ['vertical', 'horizontal'], 'vertical'),
            Prop::enum('gap', ['sm', 'md', 'lg'], 'md'),
            Prop::enum('justify', ['start', 'center', 'end', 'between'], 'start'),
            Prop::enum('tag', ['div', 'section', 'ul', 'ol'], 'div'),
        ], ['content']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $horizontal = $props->string('direction') === 'horizontal';
        $gap = $props->string('gap');
        $justify = $props->string('justify');
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass($horizontal ? 'gt-cluster' : 'gt-stack')
            ->withClass($gap === 'md' ? '' : ($horizontal ? 'gt-ui-gap--' : 'gt-ui-stack--') . $gap)
            ->withClass($horizontal && $justify !== 'start' ? 'gt-ui-justify--' . $justify : '')
            ->withClass(in_array($props->string('tag'), ['ul', 'ol'], true) ? 'gt-ui-list-reset' : '')
            ->merge($props->attributes());

        return Element::render($props->string('tag'), $attributes, $slots->get('content'));
    }
}
