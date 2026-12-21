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

/**
 * One radio button with its label. Group related radios with RadioGroup, which adds the fieldset and
 * legend that name the group for assistive technology.
 */
final class Radio implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('name', required: true, maxLength: 256),
            Prop::string('value', required: true, maxLength: 1000),
            Prop::string('label', required: true, maxLength: 500),
            Prop::string('hint', maxLength: 1000),
            Prop::bool('checked'),
            Prop::bool('disabled'),
            Prop::bool('required'),
            Prop::bool('invalid'),
            Prop::string('describedBy', maxLength: 1000),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        return self::markup(
            $scope,
            $scope->idOr($props->nullableString('id'), 'radio'),
            $props->string('name'),
            $props->string('value'),
            $props->string('label'),
            $props->string('hint'),
            $props->bool('checked'),
            $props->bool('disabled'),
            $props->bool('required'),
            $props->bool('invalid'),
            $props->nullableString('describedBy'),
            $props->attributes(),
        );
    }

    /** @internal shared with RadioGroup, whose option ids were already claimed by the scope */
    public static function markup(
        RenderScope $scope,
        string $id,
        string $name,
        string $value,
        string $label,
        string $hintText,
        bool $checked,
        bool $disabled,
        bool $required,
        bool $invalid,
        ?string $describedBy,
        Attributes $extra,
    ): TrustedHtml {
        if ($describedBy !== null) {
            foreach (explode(' ', $describedBy) as $reference) {
                if (!Attributes::isValidId($reference)) {
                    throw new InvalidPropertyException('describedBy must be a space-separated list of element ids.');
                }
            }
        }
        $hint = TrustedHtml::empty();
        if ($hintText !== '') {
            $hintId = $scope->id('hint');
            $describedBy = trim(($describedBy ?? '') . ' ' . $hintId);
            $hint = Element::render('p', Attributes::of(['class' => 'gt-field__hint gt-ui-check__hint', 'id' => $hintId]), $hintText);
        }
        $input = Element::render('input', Attributes::of([
            'id' => $id,
            'type' => 'radio',
            'name' => $name,
            'value' => $value,
            'checked' => $checked,
            'disabled' => $disabled,
            'required' => $required,
            'aria-invalid' => $invalid ? 'true' : null,
            'aria-describedby' => $describedBy,
        ])->withClass('gt-ui-check__input')->merge($extra));

        return Element::render('div', Attributes::of(['class' => 'gt-ui-check']), TrustedHtml::join(
            $input,
            Element::render('label', Attributes::of(['class' => 'gt-ui-check__label', 'for' => $id]), $label),
            $hint,
        ));
    }
}
