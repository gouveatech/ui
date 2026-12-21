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

/** Centred page-width wrapper (design system .gt-container) with an optional narrower size. */
final class Container implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::enum('size', ['sm', 'md', 'lg', 'xl', '2xl'], 'xl'),
            Prop::enum('tag', ['div', 'main', 'section', 'header', 'footer', 'article', 'aside'], 'div'),
        ], ['content']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $size = $props->string('size');
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass('gt-container', $size === 'xl' ? '' : 'gt-ui-container--' . $size)
            ->merge($props->attributes());

        return Element::render($props->string('tag'), $attributes, $slots->get('content'));
    }
}
