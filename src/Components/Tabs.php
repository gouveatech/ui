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
 * Tabs, PHP-first. Without JavaScript the tab list is a list of in-page links and every panel is shown,
 * each labelled by its link, so all content stays reachable. resources/js/tabs.mjs upgrades the same
 * markup to the WAI-ARIA tabs pattern (tablist/tab/tabpanel, roving tabindex, arrow keys, Home/End).
 */
final class Tabs implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::string('label', required: true, maxLength: 200),
            Prop::int('selected', 0, 0, 49),
            Prop::items('items', [
                Prop::id(),
                Prop::string('label', required: true, maxLength: 200),
                Prop::content('content', required: true),
            ], required: true, minItems: 1, maxItems: 50),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $items = $props->items('items');
        $selected = $props->int('selected');
        if ($selected >= count($items)) {
            throw new InvalidPropertyException('The property "selected" must index one of the tabs.');
        }
        $tabs = [];
        $panels = [];
        foreach ($items as $index => $item) {
            $panelId = $scope->idOr($item->nullableString('id'), 'tab-panel');
            $tabId = $scope->id('tab');
            $tabs[] = Element::render('li', Attributes::of(['class' => 'gt-ui-tabs__item']), Element::render('a', Attributes::of([
                'id' => $tabId,
                'href' => '#' . $panelId,
                'class' => 'gt-ui-tabs__tab',
                'data-gt-selected' => $index === $selected ? 'true' : null,
            ]), $item->string('label')));
            $panels[] = Element::render('section', Attributes::of([
                'id' => $panelId,
                'class' => 'gt-ui-tabs__panel',
                'aria-labelledby' => $tabId,
                'tabindex' => '-1',
            ]), $item->content('content'));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'data-gt-tabs' => 'true'])
            ->withClass('gt-ui-tabs')
            ->merge($props->attributes());

        return Element::render('div', $attributes, TrustedHtml::join(
            Element::render('ul', Attributes::of(['class' => 'gt-ui-tabs__list', 'aria-label' => $props->string('label')]), TrustedHtml::join(...$tabs)),
            ...$panels,
        ));
    }
}
