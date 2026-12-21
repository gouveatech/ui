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

/** A fieldset of radio buttons named by its legend, with shared hint, error and required state. */
final class RadioGroup implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('name', required: true, maxLength: 256),
            Prop::string('legend', required: true, maxLength: 500),
            Prop::items('options', [
                Prop::id(),
                Prop::string('value', required: true, maxLength: 1000),
                Prop::string('label', required: true, maxLength: 500),
                Prop::string('hint', maxLength: 1000),
                Prop::bool('disabled'),
            ], required: true, minItems: 1, maxItems: 200),
            Prop::string('value', maxLength: 1000),
            Prop::string('hint', maxLength: 1000),
            Prop::string('error', maxLength: 1000),
            Prop::string('errorPrefix', 'Error:', maxLength: 100),
            Prop::bool('required'),
            Prop::bool('disabled'),
            Prop::bool('inline'),
            Prop::string('requiredMark', '*', maxLength: 10),
            Prop::int('span', 12, 1, 12),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $describedBy = [];
        $hint = TrustedHtml::empty();
        if ($props->string('hint') !== '') {
            $hintId = $scope->id('hint');
            $describedBy[] = $hintId;
            $hint = Element::render('p', Attributes::of(['class' => 'gt-field__hint', 'id' => $hintId]), $props->string('hint'));
        }
        $error = TrustedHtml::empty();
        $invalid = $props->string('error') !== '';
        if ($invalid) {
            $errorId = $scope->id('error');
            $describedBy[] = $errorId;
            $error = Field::error($errorId, $props->string('errorPrefix'), $props->string('error'));
        }
        $legend = [$props->string('legend')];
        if ($props->bool('required') && $props->string('requiredMark') !== '') {
            $legend[] = ' ';
            $legend[] = Element::render('span', Attributes::of(['class' => 'gt-ui-required', 'aria-hidden' => 'true']), $props->string('requiredMark'));
        }
        $radios = [];
        foreach ($props->items('options') as $option) {
            $radios[] = Radio::markup(
                $scope,
                $scope->idOr($option->nullableString('id'), 'radio'),
                $props->string('name'),
                $option->string('value'),
                $option->string('label'),
                $option->string('hint'),
                $option->string('value') === $props->nullableString('value'),
                $option->bool('disabled'),
                $props->bool('required'),
                $invalid,
                $describedBy === [] ? null : implode(' ', $describedBy),
                Attributes::none(),
            );
        }
        $attributes = Attributes::of([
            'id' => $props->nullableString('id'),
            'disabled' => $props->bool('disabled'),
        ])
            ->withClass('gt-ui-fieldset', 'gt-ui-col-' . $props->int('span'))
            ->merge($props->attributes());

        return Element::render('fieldset', $attributes, TrustedHtml::join(
            Element::render('legend', Attributes::of(['class' => 'gt-field__label gt-ui-fieldset__legend']), TrustedHtml::join(...$legend)),
            $hint,
            $error,
            Element::render('div', Attributes::of(['class' => $props->bool('inline') ? 'gt-ui-choices gt-ui-choices--inline' : 'gt-ui-choices']), TrustedHtml::join(...$radios)),
        ));
    }
}
