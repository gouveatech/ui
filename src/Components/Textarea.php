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

/** Labelled multi-line text input. */
final class Textarea implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            ...Field::commonProps(),
            Prop::string('value', maxLength: 100_000),
            Prop::string('placeholder', maxLength: 500),
            Prop::int('rows', 4, 2, 50),
            Prop::bool('readonly'),
            Prop::string('autocomplete', maxLength: 250),
            Prop::int('minlength', null, 0, 1_000_000),
            Prop::int('maxlength', null, 0, 1_000_000),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $parts = Field::parts($props, $scope, 'textarea');
        $textarea = Element::render('textarea', Attributes::of([
            'id' => $parts['id'],
            'name' => $props->string('name'),
            'rows' => $props->int('rows'),
            'placeholder' => $props->nullableString('placeholder'),
            'autocomplete' => Field::autocomplete($props->nullableString('autocomplete')),
            'minlength' => $props->nullableInt('minlength'),
            'maxlength' => $props->nullableInt('maxlength'),
            'required' => $props->bool('required'),
            'disabled' => $props->bool('disabled'),
            'readonly' => $props->bool('readonly'),
            'aria-invalid' => $parts['invalid'] ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
        ])->withClass('gt-textarea')->merge($props->attributes()), $props->string('value'));

        return Field::wrapper($props, TrustedHtml::join(
            Field::label($props, $parts['id']),
            $parts['hint'],
            $parts['error'],
            $textarea,
        ));
    }
}
