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

/**
 * Message banner (design system .gt-alert). The tone is also stated in text (visually hidden by default),
 * so colour is never the only cue. "live" adds role=status (polite) or role=alert (assertive) for
 * messages inserted after load; leave it "off" for messages rendered with the page.
 */
final class Alert implements ComponentInterface
{
    private const TONE_LABELS = ['info' => 'Information:', 'success' => 'Success:', 'warning' => 'Warning:', 'danger' => 'Error:'];

    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::enum('tone', ['info', 'success', 'warning', 'danger'], 'info'),
            Prop::string('title', maxLength: 500),
            Prop::string('message', maxLength: 5000),
            Prop::string('toneLabel', maxLength: 100),
            Prop::enum('live', ['off', 'polite', 'assertive'], 'off'),
        ], ['content', 'actions']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $tone = $props->string('tone');
        $toneLabel = $props->has('toneLabel') ? $props->string('toneLabel') : self::TONE_LABELS[$tone];
        $parts = [];
        $lead = [];
        if ($toneLabel !== '') {
            $lead[] = Element::render('span', Attributes::of(['class' => 'gt-visually-hidden']), $toneLabel . ' ');
        }
        if ($props->string('title') !== '') {
            $lead[] = Element::render('strong', Attributes::of(['class' => 'gt-ui-alert__title']), $props->string('title'));
        }
        if ($lead !== []) {
            $parts[] = Element::render('p', Attributes::of(['class' => 'gt-ui-alert__lead']), TrustedHtml::join(...$lead));
        }
        if ($props->string('message') !== '') {
            $parts[] = Element::render('p', Attributes::of(['class' => 'gt-ui-alert__message']), $props->string('message'));
        }
        if ($slots->has('content')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-alert__content']), $slots->get('content'));
        }
        if ($slots->has('actions')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-alert__actions gt-cluster']), $slots->get('actions'));
        }
        $live = $props->string('live');
        $attributes = Attributes::of([
            'id' => $props->nullableString('id'),
            'role' => match ($live) {
                'polite' => 'status',
                'assertive' => 'alert',
                default => null,
            },
        ])
            ->withClass('gt-alert', 'gt-alert--' . $tone, 'gt-ui-alert')
            ->merge($props->attributes());

        return Element::render('div', $attributes, TrustedHtml::join(...$parts));
    }
}
