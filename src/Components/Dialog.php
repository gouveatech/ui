<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Components;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Component\ComponentSchema;
use GouveaTech\Ui\Component\Prop;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Html\UrlPolicy;
use GouveaTech\Ui\Render\RenderScope;

/**
 * Modal dialog, PHP-first. The trigger is a link to the dialog's fragment and the close control a link
 * back to the trigger, so without JavaScript the dialog opens through :target and closes by navigation
 * (a non-modal fallback). resources/js/dialog.mjs upgrades it to a native modal (showModal: focus moves
 * inside, the page behind is inert, Escape closes, focus returns to the trigger).
 */
final class Dialog implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('title', required: true, maxLength: 500),
            Prop::int('headingLevel', 2, 2, 6),
            Prop::string('triggerLabel', required: true, maxLength: 200),
            Prop::enum('triggerVariant', ['primary', 'secondary'], 'primary'),
            Prop::string('closeLabel', 'Close', maxLength: 100),
            Prop::enum('size', ['sm', 'md', 'lg'], 'md'),
            Prop::bool('open'),
        ], ['content', 'footer']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $dialogId = $scope->idOr($props->nullableString('id'), 'dialog');
        $triggerId = $scope->id('dialog-trigger');
        $titleId = $scope->id('dialog-title');
        $trigger = Element::render('a', Attributes::of([
            'id' => $triggerId,
            'href' => '#' . $dialogId,
            'aria-haspopup' => 'dialog',
            'data-gt-dialog-open' => $dialogId,
        ])->withClass('gt-button', $props->string('triggerVariant') === 'secondary' ? 'gt-button--secondary' : ''), $props->string('triggerLabel'));

        $header = Element::render('div', Attributes::of(['class' => 'gt-ui-dialog__header']), TrustedHtml::join(
            Element::render('h' . $props->int('headingLevel'), Attributes::of(['class' => 'gt-ui-dialog__title', 'id' => $titleId]), $props->string('title')),
            Element::render('a', Attributes::of([
                'href' => '#' . $triggerId,
                'class' => 'gt-button gt-button--secondary gt-ui-dialog__close',
                'data-gt-dialog-close' => 'true',
            ]), $props->string('closeLabel')),
        ));
        $panel = [$header];
        if ($slots->has('content')) {
            $panel[] = Element::render('div', Attributes::of(['class' => 'gt-ui-dialog__body']), $slots->get('content'));
        }
        if ($slots->has('footer')) {
            $panel[] = Element::render('div', Attributes::of(['class' => 'gt-ui-dialog__footer gt-cluster']), $slots->get('footer'));
        }
        $attributes = Attributes::of([
            'id' => $dialogId,
            'aria-labelledby' => $titleId,
            'tabindex' => '-1',
            'open' => $props->bool('open'),
            'data-gt-dialog' => 'true',
        ])
            ->withClass('gt-ui-dialog', 'gt-ui-dialog--' . $props->string('size'))
            ->merge($props->attributes());

        return TrustedHtml::join(
            $trigger,
            Element::render('dialog', $attributes, Element::render('div', Attributes::of(['class' => 'gt-ui-dialog__panel']), TrustedHtml::join(...$panel))),
        );
    }
}
