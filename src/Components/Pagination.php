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
 * Server-side pagination links in a labelled <nav>. "hrefPattern" must contain "{page}" exactly once;
 * every generated URL is validated by UrlPolicy. Long ranges are shortened with an ellipsis around the
 * current page.
 */
final class Pagination implements ComponentInterface
{
    public function schema(): ComponentSchema
    {
        return new ComponentSchema([
            Prop::id(),
            Prop::int('current', required: true, min: 1, max: 1_000_000),
            Prop::int('total', required: true, min: 1, max: 1_000_000),
            Prop::string('hrefPattern', required: true, maxLength: 2000),
            Prop::int('window', 1, 0, 5),
            Prop::string('label', 'Pagination', maxLength: 200),
            Prop::string('previousLabel', 'Previous', maxLength: 100),
            Prop::string('nextLabel', 'Next', maxLength: 100),
            Prop::string('pageLabel', 'Page', maxLength: 100),
        ]);
    }

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
    {
        $current = $props->int('current');
        $total = $props->int('total');
        $pattern = $props->string('hrefPattern');
        if ($current > $total) {
            throw new InvalidPropertyException('The current page cannot exceed the total.');
        }
        if (substr_count($pattern, '{page}') !== 1) {
            throw new InvalidPropertyException('The property "hrefPattern" must contain "{page}" exactly once.');
        }
        UrlPolicy::assertAllowed(str_replace('{page}', '1', $pattern));
        $href = static fn (int $page): string => str_replace('{page}', (string) $page, $pattern);

        $items = [];
        if ($current > 1) {
            $items[] = $this->item(Element::render('a', Attributes::of(['href' => $href($current - 1), 'rel' => 'prev', 'class' => 'gt-ui-pagination__link gt-ui-pagination__step']), $props->string('previousLabel')));
        }
        $window = $props->int('window');
        $firstVisible = max(2, $current - $window);
        $lastVisible = min($total - 1, $current + $window);
        $visiblePages = [1];
        for ($page = $firstVisible; $page <= $lastVisible; $page++) {
            $visiblePages[] = $page;
        }
        if ($total > 1) {
            $visiblePages[] = $total;
        }

        $previous = 0;
        foreach ($visiblePages as $page) {
            if ($page - $previous > 1) {
                $items[] = $this->item(Element::render('span', Attributes::of(['class' => 'gt-ui-pagination__gap', 'aria-hidden' => 'true']), '…'));
            }
            $items[] = $this->item(Element::render('a', Attributes::of([
                'href' => $href($page),
                'class' => 'gt-ui-pagination__link',
                'aria-current' => $page === $current ? 'page' : null,
                'aria-label' => $props->string('pageLabel') !== '' ? $props->string('pageLabel') . ' ' . $page : null,
            ]), (string) $page));
            $previous = $page;
        }
        if ($current < $total) {
            $items[] = $this->item(Element::render('a', Attributes::of(['href' => $href($current + 1), 'rel' => 'next', 'class' => 'gt-ui-pagination__link gt-ui-pagination__step']), $props->string('nextLabel')));
        }
        $attributes = Attributes::of(['id' => $props->nullableString('id'), 'aria-label' => $props->string('label')])
            ->withClass('gt-ui-pagination')
            ->merge($props->attributes());

        return Element::render('nav', $attributes, Element::render('ul', Attributes::of(['class' => 'gt-ui-pagination__list']), TrustedHtml::join(...$items)));
    }

    private function item(TrustedHtml $content): TrustedHtml
    {
        return Element::render('li', Attributes::none(), $content);
    }
}
