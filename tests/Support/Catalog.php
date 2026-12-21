<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Support;

use GouveaTech\Ui\Html\TrustedHtml;

/** Valid, synthetic properties and slots for every built-in component. */
final class Catalog
{
    /** @return array<string, array{props: array<string, mixed>, slots: array<string, string|TrustedHtml>}> */
    public static function entries(): array
    {
        return [
            'container' => ['props' => ['size' => 'lg', 'tag' => 'main'], 'slots' => ['content' => 'Conteúdo']],
            'grid' => ['props' => ['columns' => '3'], 'slots' => ['content' => TrustedHtml::fromTrustedSource('<p>a</p><p>b</p>')]],
            'stack' => ['props' => ['direction' => 'horizontal', 'justify' => 'between'], 'slots' => ['content' => 'Item']],
            'card' => ['props' => ['title' => 'Pedido 123', 'elevated' => true], 'slots' => ['content' => 'Detalhes', 'footer' => 'Rodapé']],
            'button' => ['props' => ['label' => 'Salvar', 'type' => 'submit'], 'slots' => []],
            'link' => ['props' => ['href' => '/clientes', 'label' => 'Clientes', 'external' => true], 'slots' => []],
            'badge' => ['props' => ['label' => 'Ativo', 'tone' => 'success'], 'slots' => []],
            'alert' => ['props' => ['tone' => 'warning', 'title' => 'Atenção', 'message' => 'Revise os dados'], 'slots' => []],
            'label' => ['props' => ['for' => 'campo-nome', 'text' => 'Nome', 'required' => true], 'slots' => []],
            'field-error' => ['props' => ['message' => 'Campo obrigatório'], 'slots' => []],
            'input' => ['props' => ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'hint' => 'Use o e-mail da empresa', 'error' => 'E-mail inválido', 'required' => true], 'slots' => []],
            'select' => ['props' => ['name' => 'uf', 'label' => 'Estado', 'placeholder' => 'Escolha', 'value' => 'SP', 'options' => [['value' => 'SP', 'label' => 'São Paulo'], ['value' => 'RJ', 'label' => 'Rio de Janeiro']]], 'slots' => []],
            'textarea' => ['props' => ['name' => 'obs', 'label' => 'Observações', 'value' => 'Texto', 'hint' => 'Opcional'], 'slots' => []],
            'checkbox' => ['props' => ['name' => 'aceite', 'label' => 'Aceito os termos', 'required' => true, 'error' => 'Obrigatório'], 'slots' => []],
            'radio' => ['props' => ['name' => 'cor', 'value' => 'azul', 'label' => 'Azul', 'checked' => true], 'slots' => []],
            'radio-group' => ['props' => ['name' => 'plano', 'legend' => 'Plano', 'value' => 'pro', 'hint' => 'Pode mudar depois', 'options' => [['value' => 'basico', 'label' => 'Básico'], ['value' => 'pro', 'label' => 'Profissional', 'hint' => 'Mais usado']]], 'slots' => []],
            'form-grid' => ['props' => [], 'slots' => ['content' => 'Campos']],
            'navigation' => ['props' => ['label' => 'Principal', 'items' => [['label' => 'Início', 'href' => '/', 'current' => true], ['label' => 'Pedidos', 'href' => '/pedidos']]], 'slots' => []],
            'breadcrumb' => ['props' => ['items' => [['label' => 'Início', 'href' => '/'], ['label' => 'Pedidos', 'href' => '/pedidos'], ['label' => 'Pedido 123']]], 'slots' => []],
            'tabs' => ['props' => ['label' => 'Seções', 'selected' => 1, 'items' => [['label' => 'Resumo', 'content' => 'A'], ['label' => 'Histórico', 'content' => 'B']]], 'slots' => []],
            'accordion' => ['props' => ['exclusive' => true, 'items' => [['title' => 'Pergunta 1', 'content' => 'Resposta 1', 'open' => true], ['title' => 'Pergunta 2', 'content' => 'Resposta 2']]], 'slots' => []],
            'dialog' => ['props' => ['title' => 'Confirmar exclusão', 'triggerLabel' => 'Excluir'], 'slots' => ['content' => 'Tem certeza?', 'footer' => 'Ações']],
            'dropdown' => ['props' => ['label' => 'Mais ações', 'items' => [['label' => 'Exportar', 'href' => '/exportar'], ['label' => 'Arquivar', 'href' => '/arquivar']]], 'slots' => []],
            'pagination' => ['props' => ['current' => 3, 'total' => 9, 'hrefPattern' => '/pedidos?pagina={page}'], 'slots' => []],
            'empty-state' => ['props' => ['title' => 'Nenhum pedido', 'description' => 'Crie o primeiro pedido.'], 'slots' => ['actions' => 'Criar']],
            'loading-state' => ['props' => ['label' => 'Carregando pedidos'], 'slots' => []],
        ];
    }
}
