<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Components;

use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Tests\Support\Dom;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\TestCase;

final class ComponentBehaviourTest extends TestCase
{
    public function testButtonStates(): void
    {
        $scope = Ui::create()->scope();
        $disabled = $scope->render('button', ['label' => 'Enviar', 'type' => 'submit', 'disabled' => true])->toString();
        $loading = $scope->render('button', ['label' => 'Enviar', 'loading' => true, 'loadingLabel' => 'enviando'])->toString();
        $secondary = $scope->render('button', ['label' => 'Voltar', 'variant' => 'secondary'])->toString();

        self::assertStringContainsString('type="submit" disabled', $disabled);
        self::assertStringContainsString(' disabled data-gt-loading="true"', $loading);
        self::assertStringContainsString('<span class="gt-ui-spinner" aria-hidden="true"></span>', $loading);
        self::assertStringContainsString('<span class="gt-visually-hidden"> (enviando)</span>', $loading);
        self::assertStringContainsString('gt-button--secondary', $secondary);
    }

    public function testExternalAndCurrentLinks(): void
    {
        $html = Ui::create()->scope()->render('link', ['href' => 'https://example.com', 'label' => 'Site', 'external' => true, 'current' => true, 'newTabLabel' => 'abre em nova aba'])->toString();

        self::assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
        self::assertStringContainsString('aria-current="page"', $html);
        self::assertStringContainsString('(abre em nova aba)', $html);
    }

    public function testInputWiresHintErrorAndInvalidState(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('input', [
            'name' => 'cpf', 'label' => 'CPF', 'hint' => 'Somente números', 'error' => 'CPF inválido', 'required' => true, 'span' => 4,
            'inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => 11,
        ])->toString());
        $input = Dom::elements($xpath, '//input')[0];
        $described = explode(' ', $input->getAttribute('aria-describedby'));

        self::assertSame('true', $input->getAttribute('aria-invalid'));
        self::assertTrue($input->hasAttribute('required'));
        self::assertSame('numeric', $input->getAttribute('inputmode'));
        self::assertSame('Somente números', Dom::elements($xpath, '//*[@id="' . $described[0] . '"]')[0]->textContent);
        self::assertStringContainsString('CPF inválido', Dom::elements($xpath, '//*[@id="' . $described[1] . '"]')[0]->textContent);
        self::assertCount(1, Dom::elements($xpath, '//div[contains(@class,"gt-ui-col-4")]'));
    }

    public function testInputRejectsMalformedAttributeLikeValues(): void
    {
        $refused = 0;
        foreach ([['autocomplete' => 'on" onfocus="x'], ['min' => '1;x'], ['step' => 'x']] as $extra) {
            try {
                Ui::create()->scope()->render('input', ['name' => 'n', 'label' => 'N', ...$extra]);
            } catch (InvalidPropertyException) {
                $refused++;
            }
        }

        self::assertSame(3, $refused);
    }

    public function testSelectMarksTheSelectedOption(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('select', [
            'name' => 'uf', 'label' => 'UF', 'value' => 'RJ', 'placeholder' => 'Escolha',
            'options' => [['value' => 'SP', 'label' => 'SP'], ['value' => 'RJ', 'label' => 'RJ'], ['value' => 'MG', 'label' => 'MG', 'disabled' => true]],
        ])->toString());

        self::assertSame(['RJ'], array_map(static fn ($o) => $o->getAttribute('value'), Dom::elements($xpath, '//option[@selected]')));
        self::assertCount(1, Dom::elements($xpath, '//option[@disabled][@value="MG"]'));
        self::assertCount(1, Dom::elements($xpath, '//option[@value=""]'));
    }

    public function testTabsFallbackIsLinksToLabelledPanels(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('tabs', ['label' => 'Seções', 'selected' => 1, 'items' => [
            ['label' => 'Um', 'content' => 'A', 'id' => 'painel-um'],
            ['label' => 'Dois', 'content' => TrustedHtml::fromTrustedSource('<p>B</p>')],
        ]])->toString());
        $links = Dom::elements($xpath, '//a[contains(@class,"gt-ui-tabs__tab")]');
        $panels = Dom::elements($xpath, '//section[contains(@class,"gt-ui-tabs__panel")]');

        self::assertCount(2, $links);
        self::assertSame('#painel-um', $links[0]->getAttribute('href'));
        self::assertSame('true', $links[1]->getAttribute('data-gt-selected'));
        self::assertFalse($panels[0]->hasAttribute('hidden'), 'Without JavaScript every panel must stay visible.');
        self::assertSame($links[0]->getAttribute('id'), $panels[0]->getAttribute('aria-labelledby'));
        self::assertSame([], Dom::elements($xpath, '//*[@role]'), 'ARIA tab roles are added only by tabs.mjs.');
    }

    public function testTabsRejectOutOfRangeSelection(): void
    {
        $this->expectException(InvalidPropertyException::class);
        Ui::create()->scope()->render('tabs', ['label' => 'x', 'selected' => 2, 'items' => [['label' => 'a', 'content' => 'a']]]);
    }

    public function testAccordionUsesNativeDisclosure(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('accordion', ['exclusive' => true, 'items' => [
            ['title' => 'A', 'content' => 'a', 'open' => true],
            ['title' => 'B', 'content' => 'b'],
        ]])->toString());
        $details = Dom::elements($xpath, '//details');

        self::assertCount(2, $details);
        self::assertTrue($details[0]->hasAttribute('open'));
        self::assertSame($details[0]->getAttribute('name'), $details[1]->getAttribute('name'));
        self::assertCount(2, Dom::elements($xpath, '//details/summary'));
    }

    public function testDialogFallbackLinksAndLabel(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('dialog', ['id' => 'confirmar', 'title' => 'Confirmar', 'triggerLabel' => 'Abrir', 'closeLabel' => 'Fechar'], ['content' => 'Texto'])->toString());
        $trigger = Dom::elements($xpath, '//a[@data-gt-dialog-open]')[0];
        $dialog = Dom::elements($xpath, '//dialog')[0];
        $close = Dom::elements($xpath, '//a[@data-gt-dialog-close]')[0];

        self::assertSame('#confirmar', $trigger->getAttribute('href'));
        self::assertSame('dialog', $trigger->getAttribute('aria-haspopup'));
        self::assertSame('#' . $trigger->getAttribute('id'), $close->getAttribute('href'));
        self::assertSame('Fechar', $close->textContent);
        self::assertSame('Confirmar', Dom::elements($xpath, '//*[@id="' . $dialog->getAttribute('aria-labelledby') . '"]')[0]->textContent);
        self::assertFalse($dialog->hasAttribute('open'));
        self::assertSame('-1', $dialog->getAttribute('tabindex'));
    }

    public function testDropdownIsANativeDisclosureOfLinks(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('dropdown', ['label' => 'Ações', 'align' => 'end', 'items' => [['label' => 'Exportar', 'href' => '/exportar', 'current' => true]]])->toString());

        self::assertCount(1, Dom::elements($xpath, '//details[@data-gt-dropdown]/summary'));
        self::assertCount(1, Dom::elements($xpath, '//details//a[@href="/exportar"][@aria-current="page"]'));
        self::assertSame([], Dom::elements($xpath, '//*[@role="menu" or @role="menuitem"]'));

        $this->expectException(InvalidPropertyException::class);
        Ui::create()->scope()->render('dropdown', ['label' => 'Vazio']);
    }

    public function testPaginationWindowAndCurrentPage(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('pagination', ['current' => 1, 'total' => 20, 'hrefPattern' => '/p/{page}', 'previousLabel' => 'Anterior', 'nextLabel' => 'Próxima', 'pageLabel' => 'Página'])->toString());
        $labels = array_map(static fn ($a) => $a->textContent, Dom::elements($xpath, '//a'));

        self::assertSame(['1', '2', '20', 'Próxima'], $labels);
        self::assertSame('Página 1', Dom::elements($xpath, '//a[@aria-current="page"]')[0]->getAttribute('aria-label'));
        self::assertSame('/p/2', Dom::elements($xpath, '//a[@rel="next"]')[0]->getAttribute('href'));
    }

    public function testPaginationRenderingWorkIsBoundedByItsVisibleWindow(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('pagination', [
            'current' => 500_000,
            'total' => 1_000_000,
            'hrefPattern' => '/p/{page}',
        ])->toString());
        $labels = array_map(static fn ($link) => $link->textContent, Dom::elements($xpath, '//a'));

        self::assertSame(['Previous', '1', '499999', '500000', '500001', '1000000', 'Next'], $labels);
        self::assertCount(2, Dom::elements($xpath, '//span[contains(@class,"gt-ui-pagination__gap")]'));
    }

    public function testPaginationValidatesItsPattern(): void
    {
        $refused = 0;
        foreach ([['current' => 3, 'total' => 2, 'hrefPattern' => '/p/{page}'], ['current' => 1, 'total' => 2, 'hrefPattern' => '/p'], ['current' => 1, 'total' => 2, 'hrefPattern' => '/{page}/{page}']] as $props) {
            try {
                Ui::create()->scope()->render('pagination', $props);
            } catch (InvalidPropertyException) {
                $refused++;
            }
        }

        self::assertSame(3, $refused);
    }

    public function testBreadcrumbMarksTheLastEntryAsCurrent(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('breadcrumb', ['label' => 'Você está em', 'items' => [['label' => 'Início', 'href' => '/'], ['label' => 'Pedido']]])->toString());

        self::assertSame('Você está em', Dom::elements($xpath, '//nav')[0]->getAttribute('aria-label'));
        self::assertCount(1, Dom::elements($xpath, '//ol/li/a[@href="/"]'));
        self::assertSame('Pedido', Dom::elements($xpath, '//*[@aria-current="page"]')[0]->textContent);
    }

    public function testAlertLiveRegionsAndToneText(): void
    {
        $scope = Ui::create()->scope();
        $static = $scope->render('alert', ['tone' => 'danger', 'message' => 'Falhou'])->toString();
        $polite = $scope->render('alert', ['tone' => 'success', 'message' => 'Salvo', 'live' => 'polite', 'toneLabel' => 'Sucesso:'])->toString();
        $assertive = $scope->render('alert', ['message' => 'Erro', 'live' => 'assertive'])->toString();

        self::assertStringNotContainsString('role=', $static);
        self::assertStringContainsString('Error: </span>', $static);
        self::assertStringContainsString('role="status"', $polite);
        self::assertStringContainsString('Sucesso: </span>', $polite);
        self::assertStringContainsString('role="alert"', $assertive);
    }

    public function testLoadingAndEmptyStates(): void
    {
        $scope = Ui::create()->scope();
        $loading = Dom::parse($scope->render('loading-state', ['label' => 'Carregando', 'hideLabel' => true])->toString());
        $empty = Dom::parse($scope->render('empty-state', ['title' => 'Nada aqui', 'headingLevel' => 3])->toString());

        self::assertCount(1, Dom::elements($loading, '//div[@role="status"]//span[@class="gt-visually-hidden"][.="Carregando"]'));
        $section = Dom::elements($empty, '//section')[0];
        self::assertSame('Nada aqui', Dom::elements($empty, '//h3[@id="' . $section->getAttribute('aria-labelledby') . '"]')[0]->textContent);
    }

    public function testCheckboxRadioAndGroup(): void
    {
        $scope = Ui::create()->scope();
        $checkbox = Dom::parse($scope->render('checkbox', ['name' => 'a', 'label' => 'Aceito', 'checked' => true, 'disabled' => true])->toString());
        $group = Dom::parse($scope->render('radio-group', ['name' => 'p', 'legend' => 'Plano', 'value' => 'b', 'required' => true, 'error' => 'Escolha', 'inline' => true, 'options' => [['value' => 'a', 'label' => 'A'], ['value' => 'b', 'label' => 'B']]])->toString());

        self::assertCount(1, Dom::elements($checkbox, '//input[@type="checkbox"][@checked][@disabled]'));
        self::assertCount(2, Dom::elements($group, '//fieldset/div//input[@type="radio"][@name="p"][@required][@aria-invalid="true"]'));
        self::assertSame(['b'], array_map(static fn ($i) => $i->getAttribute('value'), Dom::elements($group, '//input[@checked]')));
        self::assertCount(1, Dom::elements($group, '//div[contains(@class,"gt-ui-choices--inline")]'));
    }

    public function testLayoutComponents(): void
    {
        $scope = Ui::create()->scope();

        self::assertSame('<main class="gt-container gt-ui-container--md">x</main>', $scope->render('container', ['size' => 'md', 'tag' => 'main'], ['content' => 'x'])->toString());
        self::assertSame('<div class="gt-grid">x</div>', $scope->render('grid', [], ['content' => 'x'])->toString());
        self::assertSame('<div class="gt-ui-grid gt-ui-grid--cols-4 gt-ui-gap--lg">x</div>', $scope->render('grid', ['columns' => '4', 'gap' => 'lg'], ['content' => 'x'])->toString());
        self::assertSame('<ul class="gt-cluster gt-ui-gap--sm gt-ui-justify--end gt-ui-list-reset">x</ul>', $scope->render('stack', ['direction' => 'horizontal', 'gap' => 'sm', 'justify' => 'end', 'tag' => 'ul'], ['content' => 'x'])->toString());
        self::assertSame('<div class="gt-ui-form-grid">x</div>', $scope->render('form-grid', [], ['content' => 'x'])->toString());
    }

    public function testCardIsLabelledByItsTitle(): void
    {
        $xpath = Dom::parse(Ui::create()->scope()->render('card', ['title' => 'Resumo', 'headingLevel' => 2], ['content' => 'x', 'media' => 'm'])->toString());
        $article = Dom::elements($xpath, '//article')[0];

        self::assertSame('Resumo', Dom::elements($xpath, '//h2[@id="' . $article->getAttribute('aria-labelledby') . '"]')[0]->textContent);
    }

    public function testLabelAndFieldError(): void
    {
        $scope = Ui::create()->scope();
        self::assertSame(
            '<label for="nome" class="gt-field__label">Nome <span class="gt-ui-optional">(opcional)</span></label>',
            $scope->render('label', ['for' => 'nome', 'text' => 'Nome', 'optional' => true, 'optionalLabel' => '(opcional)'])->toString(),
        );
        self::assertSame(
            '<p class="gt-ui-field-error" id="erro-nome"><span class="gt-visually-hidden">Erro: </span>Obrigatório</p>',
            $scope->render('field-error', ['id' => 'erro-nome', 'message' => 'Obrigatório', 'prefix' => 'Erro:'])->toString(),
        );

        $this->expectException(InvalidPropertyException::class);
        $scope->render('label', ['for' => 'x y', 'text' => 'x']);
    }
}
