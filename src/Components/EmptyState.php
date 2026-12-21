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

/** Container for an empty result set: a heading, an explanation and optional actions. */
final class EmptyState implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('title', required: true, maxLength: 500),
            Prop::string('description', maxLength: 2000),
            Prop::int('headingLevel', 2, 2, 6),
        ], ['icon', 'content', 'actions']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $titleId = $scope->id('empty-title');
        $parts = [];
        if ($slots->has('icon')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-empty__icon', 'aria-hidden' => 'true']), $slots->get('icon'));
        }
        $parts[] = Element::render('h' . $props->int('headingLevel'), Attributes::of(['class' => 'gt-ui-empty__title', 'id' => $titleId]), $props->string('title'));
        if ($props->string('description') !== '') {
            $parts[] = Element::render('p', Attributes::of(['class' => 'gt-ui-empty__description']), $props->string('description'));
        }
        if ($slots->has('content')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-empty__content']), $slots->get('content'));
        }
        if ($slots->has('actions')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-empty__actions gt-cluster']), $slots->get('actions'));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'aria-labelledby' => $titleId])
            ->withClass('gt-ui-empty')
            ->merge($props->attributes());

        return Element::render('section', $attributes, TrustedHtml::join(...$parts));
    }
}
