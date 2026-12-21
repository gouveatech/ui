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

/** Twelve-column form layout; fields choose their span and collapse to full width in narrow containers. */
final class FormGrid implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::enum('gap', ['sm', 'md', 'lg'], 'md'),
        ], ['content']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $gap = $props->string('gap');
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass('gt-ui-form-grid', $gap === 'md' ? '' : 'gt-ui-gap--' . $gap)
            ->merge($props->attributes());

        return Element::render('div', $attributes, $slots->get('content'));
    }
}
