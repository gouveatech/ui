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
 * Native <button> styled by the design system. Disabled and loading buttons use the native disabled
 * attribute, so they cannot submit a form even without JavaScript; loading adds a decorative spinner and
 * a visually hidden status text.
 */
final class Button implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', required: true, maxLength: 500),
            Prop::enum('type', ['button', 'submit', 'reset'], 'button'),
            Prop::enum('variant', ['primary', 'secondary'], 'primary'),
            Prop::string('name', maxLength: 256),
            Prop::string('value', maxLength: 1000),
            Prop::bool('disabled'),
            Prop::bool('loading'),
            Prop::string('loadingLabel', 'Loading', maxLength: 200),
            Prop::bool('fullWidth'),
        ], ['before', 'after']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $loading = $props->bool('loading');
        $content = [];
        if ($loading) {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-spinner', 'aria-hidden' => 'true']));
        }
        if ($slots->has('before')) {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-button__icon', 'aria-hidden' => 'true']), $slots->get('before'));
        }
        $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-button__label']), $props->string('label'));
        if ($slots->has('after')) {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-button__icon', 'aria-hidden' => 'true']), $slots->get('after'));
        }
        if ($loading && $props->string('loadingLabel') !== '') {
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-visually-hidden']), ' (' . $props->string('loadingLabel') . ')');
        }
        $attributes = Attributes::of([
            'id' => $props->nullableString('id'),
            'type' => $props->string('type'),
            'name' => $props->nullableString('name'),
            'value' => $props->nullableString('value'),
            'disabled' => $props->bool('disabled') || $loading,
            'data-gt-loading' => $loading ? 'true' : null,
        ])
            ->withClass('gt-button', 'gt-ui-button')
            ->withClass($props->string('variant') === 'secondary' ? 'gt-button--secondary' : '')
            ->withClass($props->bool('fullWidth') ? 'gt-ui-button--full' : '')
            ->merge($props->attributes());

        return Element::render('button', $attributes, TrustedHtml::join(...$content));
    }
}
