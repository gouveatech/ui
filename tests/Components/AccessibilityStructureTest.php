<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Components;

use DOMXPath;
use GouveaTech\Ui\Tests\Support\Catalog;
use GouveaTech\Ui\Tests\Support\Dom;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\TestCase;

/**
 * Structural accessibility checks over the rendered catalog. These prove markup properties (labels,
 * references, landmarks, focusability); they do not replace testing with assistive technology.
 */
final class AccessibilityStructureTest extends TestCase
{
    private DOMXPath $xpath;

    protected function setUp(): void
    {
        $scope = Ui::create()->scope();
        $html = '<input id="campo-nome" name="nome">';
        foreach (Catalog::entries() as $component => $entry) {
            $html .= $scope->render($component, $entry['props'], $entry['slots'])->toString();
        }
        $this->xpath = Dom::parse($html);
    }

    public function testIdReferencesPointToExistingElements(): void
    {
        $ids = [];
        foreach (Dom::elements($this->xpath, '//*[@id]') as $element) {
            $ids[$element->getAttribute('id')] = true;
        }
        $missing = [];
        foreach (['for', 'aria-describedby', 'aria-labelledby', 'aria-controls'] as $attribute) {
            foreach (Dom::elements($this->xpath, '//*[@' . $attribute . ']') as $element) {
                foreach (explode(' ', $element->getAttribute($attribute)) as $reference) {
                    if (!isset($ids[$reference])) {
                        $missing[] = $attribute . '=' . $reference;
                    }
                }
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryFormControlHasAnAssociatedLabel(): void
    {
        $unlabelled = [];
        foreach (Dom::elements($this->xpath, '//input[not(@type="hidden")] | //select | //textarea') as $control) {
            $id = $control->getAttribute('id');
            if ($id === 'campo-nome') {
                continue;
            }
            $labels = Dom::elements($this->xpath, '//label[@for="' . $id . '"]');
            if ($id === '' || count($labels) !== 1 || trim($labels[0]->textContent) === '') {
                $unlabelled[] = $control->getAttribute('name');
            }
        }

        self::assertSame([], $unlabelled);
    }

    public function testRadioGroupsAreNamedFieldsets(): void
    {
        $fieldsets = Dom::elements($this->xpath, '//fieldset');
        self::assertNotSame([], $fieldsets);
        foreach ($fieldsets as $fieldset) {
            $first = $fieldset->firstElementChild;
            self::assertNotNull($first);
            self::assertSame('legend', $first->tagName);
            self::assertNotSame('', trim($first->textContent));
        }
    }

    public function testLandmarksAndListsAreLabelled(): void
    {
        foreach (Dom::elements($this->xpath, '//nav') as $nav) {
            self::assertNotSame('', $nav->getAttribute('aria-label'));
        }
        foreach (Dom::elements($this->xpath, '//ul[contains(@class,"gt-ui-tabs__list")]') as $list) {
            self::assertNotSame('', $list->getAttribute('aria-label'));
        }
    }

    public function testNoPositiveTabindexAndNoAutofocus(): void
    {
        foreach (Dom::elements($this->xpath, '//*[@tabindex]') as $element) {
            self::assertLessThanOrEqual(0, (int) $element->getAttribute('tabindex'));
        }
        self::assertSame([], Dom::elements($this->xpath, '//*[@autofocus]'));
    }

    public function testInteractiveElementsAreNativeControls(): void
    {
        // Every actionable element is a native link, button, summary or form control: keyboard operable
        // without JavaScript. No div/span carries a click role.
        self::assertSame([], Dom::elements($this->xpath, '//div[@role="button"] | //span[@role="button"] | //*[@role="link"]'));
        foreach (Dom::elements($this->xpath, '//a') as $link) {
            self::assertTrue($link->hasAttribute('href'));
            self::assertNotSame('', trim($link->textContent));
        }
        foreach (Dom::elements($this->xpath, '//button') as $button) {
            self::assertNotSame('', trim($button->textContent));
            self::assertTrue($button->hasAttribute('type'));
        }
    }

    public function testDecorativeMarksAreHiddenFromAssistiveTechnology(): void
    {
        foreach (Dom::elements($this->xpath, '//*[contains(@class,"gt-ui-spinner") or contains(@class,"gt-ui-required") or contains(@class,"gt-ui-dropdown__icon") or contains(@class,"gt-ui-pagination__gap")]') as $element) {
            self::assertSame('true', $element->getAttribute('aria-hidden'));
        }
    }
}
