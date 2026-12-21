<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Components;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Component\ComponentSchema;
use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Components\Support\Field;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/** A single checkbox with its label after the box, plus optional hint and error. */
final class Checkbox implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            ...Field::commonProps(),
            Prop::string('value', 'on', maxLength: 1000),
            Prop::bool('checked'),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $parts = Field::parts($props, $scope, 'checkbox');
        $input = Element::render('input', Attributes::of([
            'id' => $parts['id'],
            'type' => 'checkbox',
            'name' => $props->string('name'),
            'value' => $props->string('value'),
            'checked' => $props->bool('checked'),
            'required' => $props->bool('required'),
            'disabled' => $props->bool('disabled'),
            'aria-invalid' => $parts['invalid'] ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
        ])->withClass('gt-ui-check__input')->merge($props->attributes()));

        return Field::wrapper($props, TrustedHtml::join(
            Element::render('div', Attributes::of(['class' => 'gt-ui-check']), TrustedHtml::join(
                $input,
                Field::label($props, $parts['id'], 'gt-ui-check__label'),
            )),
            $parts['hint'],
            $parts['error'],
        ), 'gt-ui-field--check');
    }
}
