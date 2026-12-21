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

/** Short status label. Tones reuse the design system's audited status colour pairs. */
final class Badge implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', required: true, maxLength: 200),
            Prop::enum('tone', ['neutral', 'info', 'success', 'warning', 'danger'], 'neutral'),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $attributes = Attributes::of(['id' => $props->nullableString('id')])
            ->withClass('gt-ui-badge', 'gt-ui-badge--' . $props->string('tone'))
            ->merge($props->attributes());

        return Element::render('span', $attributes, $props->string('label'));
    }
}
