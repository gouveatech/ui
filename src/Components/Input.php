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

/** Labelled single-line text input with hint, error, required, disabled, readonly and form-grid span. */
final class Input implements ComponentInterface
{
    private const TYPES = ['text', 'email', 'password', 'search', 'tel', 'url', 'number', 'date', 'time', 'datetime-local', 'month', 'week'];

    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            ...Field::commonProps(),
            Prop::enum('type', self::TYPES, 'text'),
            Prop::string('value', maxLength: 10_000),
            Prop::string('placeholder', maxLength: 500),
            Prop::bool('readonly'),
            Prop::string('autocomplete', maxLength: 250),
            Prop::enum('inputmode', ['none', 'text', 'decimal', 'numeric', 'tel', 'search', 'email', 'url']),
            Prop::string('min', maxLength: 64),
            Prop::string('max', maxLength: 64),
            Prop::string('step', maxLength: 64),
            Prop::int('minlength', null, 0, 1_000_000),
            Prop::int('maxlength', null, 0, 1_000_000),
            Prop::string('pattern', maxLength: 1000),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        foreach (['min', 'max', 'step'] as $bound) {
            $value = $props->nullableString($bound);
            if ($value !== null && preg_match('/\A(?:any|-?[0-9][0-9:.TWZ+-]*)\z/D', $value) !== 1) {
                throw new InvalidPropertyException('The property "' . $bound . '" must be a number, date or time value.');
            }
        }
        $parts = Field::parts($props, $scope, 'input');
        $input = Element::render('input', Attributes::of([
            'id' => $parts['id'],
            'name' => $props->string('name'),
            'type' => $props->string('type'),
            'value' => $props->nullableString('value'),
            'placeholder' => $props->nullableString('placeholder'),
            'autocomplete' => Field::autocomplete($props->nullableString('autocomplete')),
            'inputmode' => $props->nullableString('inputmode'),
            'min' => $props->nullableString('min'),
            'max' => $props->nullableString('max'),
            'step' => $props->nullableString('step'),
            'minlength' => $props->nullableInt('minlength'),
            'maxlength' => $props->nullableInt('maxlength'),
            'pattern' => $props->nullableString('pattern'),
            'required' => $props->bool('required'),
            'disabled' => $props->bool('disabled'),
            'readonly' => $props->bool('readonly'),
            'aria-invalid' => $parts['invalid'] ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
        ])->withClass('gt-input')->merge($props->attributes()));

        return Field::wrapper($props, TrustedHtml::join(
            Field::label($props, $parts['id']),
            $parts['hint'],
            $parts['error'],
            $input,
        ));
    }
}
