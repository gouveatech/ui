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
 * Field validation message. Reference its id from the control's aria-describedby (Input, Select,
 * Textarea, Checkbox and RadioGroup do this themselves when given an "error").
 */
final class FieldError implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('message', required: true, maxLength: 1000),
            Prop::string('prefix', 'Error:', maxLength: 100),
        ], withAttributes: false);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $id = $scope->idOr($props->nullableString('id'), 'error');

        return Field::error($id, $props->string('prefix'), $props->string('message'));
    }
}
