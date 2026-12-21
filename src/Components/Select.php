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

/** Labelled native <select>; the option matching "value" is selected. */
final class Select implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            ...Field::commonProps(),
            Prop::items('options', [
                Prop::string('value', required: true, maxLength: 1000),
                Prop::string('label', required: true, maxLength: 500),
                Prop::bool('disabled'),
            ], required: true, minItems: 1, maxItems: 2000),
            Prop::string('value', maxLength: 1000),
            Prop::string('placeholder', maxLength: 500),
            Prop::string('autocomplete', maxLength: 250),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $parts = Field::parts($props, $scope, 'select');
        $selected = $props->nullableString('value');
        $options = [];
        if ($props->has('placeholder')) {
            $options[] = Element::render('option', Attributes::of(['value' => '', 'selected' => $selected === null || $selected === '']), $props->string('placeholder'));
        }
        foreach ($props->items('options') as $option) {
            $options[] = Element::render('option', Attributes::of([
                'value' => $option->string('value'),
                'selected' => $selected !== null && $option->string('value') === $selected,
                'disabled' => $option->bool('disabled'),
            ]), $option->string('label'));
        }
        $select = Element::render('select', Attributes::of([
            'id' => $parts['id'],
            'name' => $props->string('name'),
            'autocomplete' => Field::autocomplete($props->nullableString('autocomplete')),
            'required' => $props->bool('required'),
            'disabled' => $props->bool('disabled'),
            'aria-invalid' => $parts['invalid'] ? 'true' : null,
            'aria-describedby' => $parts['describedBy'],
        ])->withClass('gt-select')->merge($props->attributes()), TrustedHtml::join(...$options));

        return Field::wrapper($props, TrustedHtml::join(
            Field::label($props, $parts['id']),
            $parts['hint'],
            $parts['error'],
            $select,
        ));
    }
}
