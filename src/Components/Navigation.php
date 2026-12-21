<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Components;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Component\ComponentSchema;
use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Html\UrlPolicy;
use GouveaTech\Ui\Render\RenderScope;

/** Labelled <nav> landmark with a list of links; the current page carries aria-current="page". */
final class Navigation implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', required: true, maxLength: 200),
            Prop::enum('orientation', ['horizontal', 'vertical'], 'horizontal'),
            Prop::items('items', [
                Prop::string('label', required: true, maxLength: 200),
                Prop::url('href', required: true),
                Prop::bool('current'),
            ], required: true, minItems: 1, maxItems: 100),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $items = [];
        foreach ($props->items('items') as $item) {
            $items[] = Element::render('li', Attributes::none(), Element::render('a', Attributes::of([
                'href' => $item->string('href'),
                'aria-current' => $item->bool('current') ? 'page' : null,
            ])->withClass('gt-ui-nav__link'), $item->string('label')));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'aria-label' => $props->string('label')])
            ->withClass('gt-nav', 'gt-ui-nav', 'gt-ui-nav--' . $props->string('orientation'))
            ->merge($props->attributes());

        return Element::render('nav', $attributes, Element::render('ul', Attributes::of(['class' => 'gt-ui-nav__list']), TrustedHtml::join(...$items)));
    }
}
