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
 * Anchor with a validated URL. "external" opens a new tab with rel="noopener noreferrer" and tells
 * assistive technology so; "current" marks the current page.
 */
final class Link implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::url('href', required: true),
            Prop::string('label', required: true, maxLength: 500),
            Prop::enum('variant', ['text', 'button', 'button-secondary'], 'text'),
            Prop::bool('current'),
            Prop::bool('external'),
            Prop::string('newTabLabel', 'opens in a new tab', maxLength: 200),
        ], ['before', 'after']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $external = $props->bool('external');
        $content = [];
        if ($slots->has('before')) {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-link__icon', 'aria-hidden' => 'true']), $slots->get('before'));
        }
        $content[] = $props->string('label');
        if ($slots->has('after')) {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-link__icon', 'aria-hidden' => 'true']), $slots->get('after'));
        }
        if ($external && $props->string('newTabLabel') !== '') {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-visually-hidden']), ' (' . $props->string('newTabLabel') . ')');
        }
        $variant = $props->string('variant');
        $attributes = Attributes::of([
            'id' => $props->nullableString('id'),
            'href' => $props->string('href'),
            'aria-current' => $props->bool('current') ? 'page' : null,
            'target' => $external ? '_blank' : null,
            'rel' => $external ? 'noopener noreferrer' : null,
        ])
            ->withClass('gt-ui-link')
            ->withClass(match ($variant) {
                'button' => 'gt-button',
                'button-secondary' => 'gt-button gt-button--secondary',
                default => '',
            })
            ->merge($props->attributes());

        return Element::render('a', $attributes, TrustedHtml::join(...$content));
    }
}
