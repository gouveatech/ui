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

/**
 * Accordion built on native <details>/<summary>: keyboard operable and announced as expandable without
 * any JavaScript. "exclusive" groups the items with a shared name so opening one closes the others
 * (browsers without exclusive-details support simply allow several open).
 */
final class Accordion implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::bool('exclusive'),
            Prop::items('items', [
                Prop::id(),
                Prop::string('title', required: true, maxLength: 500),
                Prop::content('content', required: true),
                Prop::bool('open'),
            ], required: true, minItems: 1, maxItems: 100),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $group = $props->bool('exclusive') ? $scope->id('accordion') : null;
        $items = [];
        foreach ($props->items('items') as $item) {
            $items[] = Element::render('details', Attributes::of([
                'id' => $item->nullableString('id'),
                'class' => 'gt-ui-accordion__item',
                'name' => $group,
                'open' => $item->bool('open'),
            ]), TrustedHtml::join(
                Element::render('summary', Attributes::of(['class' => 'gt-ui-accordion__summary']), $item->string('title')),
                Element::render('div', Attributes::of(['class' => 'gt-ui-accordion__panel']), $item->content('content')),
            ));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass('gt-ui-accordion')
            ->merge($props->attributes());

        return Element::render('div', $attributes, TrustedHtml::join(...$items));
    }
}
