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
 * Breadcrumb trail: a labelled <nav> with an ordered list. The last entry is the current page
 * (aria-current="page") and is not a link; separators are CSS-generated and hidden from assistive
 * technology.
 */
final class Breadcrumb implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', 'Breadcrumb', maxLength: 200),
            Prop::items('items', [
                Prop::string('label', required: true, maxLength: 200),
                Prop::url('href'),
            ], required: true, minItems: 1, maxItems: 50),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $entries = $props->items('items');
        $last = count($entries) - 1;
        $items = [];
        foreach ($entries as $index => $item) {
            $content = $index === $last
                ? Element::render('span', Attributes::of(['aria-current' => 'page', 'class' => 'gt-ui-breadcrumb__current']), $item->string('label'))
                : ($item->has('href')
                    ? Element::render('a', Attributes::of(['href' => $item->string('href'), 'class' => 'gt-ui-breadcrumb__link']), $item->string('label'))
                    : Element::render('span', Attributes::none(), $item->string('label')));
            $items[] = Element::render('li', Attributes::of(['class' => 'gt-ui-breadcrumb__item']), $content);
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'aria-label' => $props->string('label')])
            ->withClass('gt-ui-breadcrumb')
            ->merge($props->attributes());

        return Element::render('nav', $attributes, Element::render('ol', Attributes::of(['class' => 'gt-ui-breadcrumb__list']), TrustedHtml::join(...$items)));
    }
}
