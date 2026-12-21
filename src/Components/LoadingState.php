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
 * Progress indicator with role=status, so assistive technology announces it politely. The spinner is
 * decorative and stops animating under prefers-reduced-motion; the text label carries the meaning.
 */
final class LoadingState implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', 'Loading', maxLength: 200),
            Prop::bool('hideLabel'),
            Prop::enum('layout', ['inline', 'block'], 'block'),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $labelClass = $props->bool('hideLabel') ? 'gt-visually-hidden' : 'gt-ui-loading__label';
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'role' => 'status'])
            ->withClass('gt-ui-loading', 'gt-ui-loading--' . $props->string('layout'))
            ->merge($props->attributes());

        return Element::render('div', $attributes, TrustedHtml::join(
            Element::render('span', Attributes::of(['class' => 'gt-ui-spinner', 'aria-hidden' => 'true'])),
            Element::render('span', Attributes::of(['class' => $labelClass]), $props->string('label')),
        ));
    }
}
