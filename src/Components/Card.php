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

/** Surface for grouped content (design system .gt-card), labelled by its title when it has one. */
final class Card implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('title', maxLength: 500),
            Prop::int('headingLevel', 3, 2, 6),
            Prop::bool('elevated'),
            Prop::enum('tag', ['article', 'section', 'div'], 'article'),
        ], ['media', 'content', 'footer']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $parts = [];
        $titleId = null;
        if ($slots->has('media')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-card__media']), $slots->get('media'));
        }
        if ($props->string('title') !== '') {
            $titleId = $scope->id('card-title');
            $parts[] = Element::render(
                'h' . $props->int('headingLevel'),
                Attributes::of(['class' => 'gt-ui-card__title', 'id' => $titleId]),
                $props->string('title'),
            );
        }
        if ($slots->has('content')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-card__body']), $slots->get('content'));
        }
        if ($slots->has('footer')) {
            $parts[] = Element::render('div', Attributes::of(['class' => 'gt-ui-card__footer']), $slots->get('footer'));
        }
        $tag = $props->string('tag');
        $attributes = Attributes::of([
            'id' => $props->nullableString('id'),
            'aria-labelledby' => $tag !== 'div' ? $titleId : null,
        ])
            ->withClass('gt-card', 'gt-ui-card', $props->bool('elevated') ? 'gt-card--elevated' : '')
            ->merge($props->attributes());

        return Element::render($tag, $attributes, TrustedHtml::join(...$parts));
    }
}
