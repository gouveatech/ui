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
 * Disclosure dropdown on native <details>/<summary> (no ARIA menu semantics, which suit application
 * menus rather than lists of links). Works without JavaScript; resources/js/dropdown.mjs adds Escape to
 * close with focus returned to the toggle, closing on outside click or focus loss, and one open at a time.
 */
final class Dropdown implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', required: true, maxLength: 200),
            Prop::enum('variant', ['primary', 'secondary'], 'secondary'),
            Prop::enum('align', ['start', 'end'], 'start'),
            Prop::items('items', [
                Prop::string('label', required: true, maxLength: 200),
                Prop::url('href', required: true),
                Prop::bool('current'),
            ], maxItems: 100),
        ], ['content']);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $items = $props->items('items');
        if ($items === [] && !$slots->has('content')) {
            throw new InvalidPropertyException('A dropdown needs items or a content slot.');
        }
        $panel = [];
        if ($items !== []) {
            $links = [];
            foreach ($items as $item) {
                $links[] = Element::render('li', Attributes::none(), Element::render('a', Attributes::of([
                    'href' => $item->string('href'),
                    'class' => 'gt-ui-dropdown__link',
                    'aria-current' => $item->bool('current') ? 'page' : null,
                ]), $item->string('label')));
            }
            $panel[] = Element::render('ul', Attributes::of(['class' => 'gt-ui-dropdown__list']), TrustedHtml::join(...$links));
        }
        if ($slots->has('content')) {
            $panel[] = $slots->get('content') ?? TrustedHtml::empty();
        }
        $summary = Element::render('summary', Attributes::none()->withClass(
            'gt-button',
            $props->string('variant') === 'secondary' ? 'gt-button--secondary' : '',
            'gt-ui-dropdown__toggle',
        ), TrustedHtml::join(
            Element::render('span', Attributes::none(), $props->string('label')),
            Element::render('span', Attributes::of(['class' => 'gt-ui-dropdown__icon', 'aria-hidden' => 'true'])),
        ));
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'data-gt-dropdown' => 'true'])
            ->withClass('gt-ui-dropdown', 'gt-ui-dropdown--' . $props->string('align'))
            ->merge($props->attributes());

        return Element::render('details', $attributes, TrustedHtml::join(
            $summary,
            Element::render('div', Attributes::of(['class' => 'gt-ui-dropdown__panel']), TrustedHtml::join(...$panel)),
        ));
    }
}
