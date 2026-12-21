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

/** A <label> bound to a control id, with optional required mark and "optional" text. */
final class Label implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('for', required: true, maxLength: 128),
            Prop::string('text', required: true, maxLength: 500),
            Prop::bool('required'),
            Prop::string('requiredMark', '*', maxLength: 10),
            Prop::bool('optional'),
            Prop::string('optionalLabel', '(optional)', maxLength: 100),
            Prop::bool('visuallyHidden'),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        if (!Attributes::isValidId($props->string('for'))) {
            throw new InvalidPropertyException('The property "for" must be an element id.');
        }
        $content = [$props->string('text')];
        if ($props->bool('required') && $props->string('requiredMark') !== '') {
            $content[] = ' ';
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-required', 'aria-hidden' => 'true']), $props->string('requiredMark'));
        }
        if ($props->bool('optional') && !$props->bool('required') && $props->string('optionalLabel') !== '') {
            $content[] = ' ';
            $content[] = Element::render('span', Attributes::of(['class' => 'gt-ui-optional']), $props->string('optionalLabel'));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'for' => $props->string('for')])
            ->withClass('gt-field__label', $props->bool('visuallyHidden') ? 'gt-visually-hidden' : '')
            ->merge($props->attributes());

        return Element::render('label', $attributes, TrustedHtml::join(...$content));
    }
}
