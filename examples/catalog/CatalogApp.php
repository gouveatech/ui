<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Examples\Catalog;

use GouveaTech\Assets\AssetCompiler;
use GouveaTech\Assets\AssetManifest;
use GouveaTech\Assets\AssetPublisher;
use GouveaTech\Assets\AssetUrlResolver;
use GouveaTech\Assets\HtmlAssetRenderer;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Integration\Assets\UiAssets;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Theme\TenantThemes;
use GouveaTech\Ui\Theme\ThemeMode;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use GouveaTech\Ui\UiResources;

/**
 * Demonstration catalogue of every component, with synthetic data only. Served by router.php on a
 * loopback address; every HTML response carries a strict Content-Security-Policy without
 * 'unsafe-inline' or 'unsafe-eval'. Requires the gouveatech/assets dev dependency.
 */
final class CatalogApp
{
    public const CSP = "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'";

    /** Two fictitious tenants; both pass the design system contrast audit in light and dark. */
    public const TENANTS = [
        'aurora' => [
            'shared' => ['--gt-radius-md' => '0.25rem', '--gt-radius-lg' => '0.375rem'],
            'light' => [
                '--gt-color-brand' => '#0b5d1e', '--gt-color-link' => '#0b5d1e', '--gt-color-link-hover' => '#084a17',
                '--gt-color-action-bg' => '#0b5d1e', '--gt-color-action-bg-hover' => '#084a17', '--gt-color-action-bg-active' => '#063812',
                '--gt-color-focus-ring' => '#0b5d1e',
            ],
            'dark' => [
                '--gt-color-brand' => '#7fd69a', '--gt-color-link' => '#8fe0a8', '--gt-color-link-hover' => '#b5ecc6',
                '--gt-color-action-bg' => '#7fd69a', '--gt-color-action-bg-hover' => '#a3e3b6', '--gt-color-action-bg-active' => '#c4eecf',
                '--gt-color-focus-ring' => '#7fd69a',
            ],
        ],
        'boreal' => [
            'shared' => ['--gt-radius-md' => '0.75rem', '--gt-radius-lg' => '1rem', '--gt-font-family-brand' => '"Georgia", "Times New Roman", serif'],
            'light' => [
                '--gt-color-brand' => '#6b1d7a', '--gt-color-link' => '#6b1d7a', '--gt-color-link-hover' => '#57166a',
                '--gt-color-action-bg' => '#6b1d7a', '--gt-color-action-bg-hover' => '#57166a', '--gt-color-action-bg-active' => '#45105a',
                '--gt-color-focus-ring' => '#6b1d7a',
            ],
            'dark' => [
                '--gt-color-brand' => '#d9a6e6', '--gt-color-link' => '#e3bdee', '--gt-color-link-hover' => '#efd8f5',
                '--gt-color-action-bg' => '#d9a6e6', '--gt-color-action-bg-hover' => '#e6c3ef', '--gt-color-action-bg-active' => '#f0dcf5',
                '--gt-color-focus-ring' => '#d9a6e6',
            ],
        ],
    ];

    private readonly Ui $ui;
    private ?HtmlAssetRenderer $assets = null;

    public function __construct(private readonly string $buildDirectory)
    {
        $this->ui = Ui::create(UiConfiguration::defaults()->withTenantThemes(TenantThemes::fromConfig(self::TENANTS)));
    }

    public function ui(): Ui
    {
        return $this->ui;
    }

    /** Compile and publish the UI stylesheet and modules through gouveatech/assets. */
    public function build(): void
    {
        $public = $this->buildDirectory . DIRECTORY_SEPARATOR . 'assets';
        if (!is_dir($public) && !mkdir($public, 0777, true) && !is_dir($public)) {
            throw new \RuntimeException('The catalogue build directory cannot be created.');
        }
        $build = (new AssetCompiler(UiAssets::sourceRoot()))->compile(UiAssets::catalog());
        (new AssetPublisher($public))->publish($build)->verifyIntegrity($public);
    }

    /**
     * @param array<mixed> $query
     * @param array<mixed> $post
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function handle(string $method, string $path, array $query, array $post): array
    {
        if (preg_match('~\A/assets/([0-9a-f]{64}\.(?:css|mjs))\z~D', $path, $match) === 1) {
            return $this->asset($match[1]);
        }
        if ($path === '/favicon.ico') {
            return ['status' => 204, 'headers' => ['Cache-Control' => 'max-age=86400'], 'body' => ''];
        }
        if ($path === '/foundation.css') {
            return $this->css(UiResources::foundation()->css);
        }
        if (preg_match('~\A/tenant/([a-z0-9-]{1,32})\.css\z~D', $path, $match) === 1 && $this->ui->configuration()->tenantThemes->has($match[1])) {
            return $this->css($this->ui->configuration()->tenantThemes->stylesheet($match[1])->css);
        }
        if ($path === '/csp-control') {
            // Deliberate violations, used only to prove that the browser check detects them.
            return $this->html('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Controle CSP</title><style>body{color:red}</style></head><body><p style="color:red">x</p><script>document.title="x"</script></body></html>');
        }
        $theme = ThemeMode::tryFrom(is_string($query['theme'] ?? null) ? $query['theme'] : 'auto') ?? ThemeMode::Auto;
        $tenant = is_string($query['tenant'] ?? null) && $this->ui->configuration()->tenantThemes->has($query['tenant']) ? $query['tenant'] : null;

        return match ($path) {
            '/' => $this->html($this->catalogPage($theme, $tenant)),
            '/tenants' => $this->html($this->tenantsPage($theme)),
            '/form' => $this->html($this->formPage($theme, $tenant, $method === 'POST' ? $post : null)),
            default => ['status' => 404, 'headers' => ['Content-Type' => 'text/plain; charset=utf-8'], 'body' => 'Not found'],
        };
    }

    private function catalogPage(ThemeMode $theme, ?string $tenant): string
    {
        $scope = $this->ui->scope($theme, $tenant);
        $query = $this->query($theme, $tenant);
        $sections = [
            $this->section($scope, 'tema', 'Tema e tenant', $this->themeSwitcher($scope, $theme, $tenant)),
            $this->section($scope, 'acoes', 'Botões, links e selos', TrustedHtml::join(
                $scope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                    $scope->render('button', ['label' => 'Salvar pedido']),
                    $scope->render('button', ['label' => 'Cancelar', 'variant' => 'secondary']),
                    $scope->render('button', ['label' => 'Indisponível', 'disabled' => true]),
                    $scope->render('button', ['label' => 'Enviando', 'loading' => true, 'loadingLabel' => 'aguarde']),
                )]),
                $scope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                    $scope->render('link', ['href' => '/form' . $query, 'label' => 'Abrir formulário']),
                    $scope->render('link', ['href' => '/tenants' . $query, 'label' => 'Comparar tenants', 'variant' => 'button-secondary']),
                    $scope->render('link', ['href' => 'https://example.com/', 'label' => 'Site externo fictício', 'external' => true, 'newTabLabel' => 'abre em nova aba']),
                )]),
                $scope->render('stack', ['direction' => 'horizontal', 'gap' => 'sm'], ['content' => TrustedHtml::join(
                    $scope->render('badge', ['label' => 'Rascunho']),
                    $scope->render('badge', ['label' => 'Em análise', 'tone' => 'info']),
                    $scope->render('badge', ['label' => 'Aprovado', 'tone' => 'success']),
                    $scope->render('badge', ['label' => 'Pendente', 'tone' => 'warning']),
                    $scope->render('badge', ['label' => 'Recusado', 'tone' => 'danger']),
                )]),
            )),
            $this->section($scope, 'alertas', 'Alertas', $scope->render('stack', [], ['content' => TrustedHtml::join(
                $scope->render('alert', ['tone' => 'info', 'title' => 'Novidade', 'message' => 'O relatório mensal fictício já está disponível.', 'toneLabel' => 'Informação:']),
                $scope->render('alert', ['tone' => 'success', 'title' => 'Pedido salvo', 'message' => 'O pedido PED-0001 foi registrado.', 'toneLabel' => 'Sucesso:']),
                $scope->render('alert', ['tone' => 'warning', 'title' => 'Atenção', 'message' => 'O prazo de entrega de teste vence amanhã.', 'toneLabel' => 'Aviso:']),
                $scope->render('alert', ['tone' => 'danger', 'title' => 'Falha', 'message' => 'Não foi possível conectar ao serviço de exemplo.', 'toneLabel' => 'Erro:'], [
                    'actions' => $scope->render('link', ['href' => '/' . $query, 'label' => 'Tentar de novo', 'variant' => 'button-secondary']),
                ]),
            )])),
            $this->section($scope, 'cartoes', 'Cartões em grade', $scope->render('grid', ['columns' => '3'], ['content' => TrustedHtml::join(
                $this->orderCard($scope, 'PED-0001', 'Clínica Exemplo Alfa', 'Aprovado', 'success'),
                $this->orderCard($scope, 'PED-0002', 'Consultório Fictício Beta', 'Em análise', 'info'),
                $this->orderCard($scope, 'PED-0003', 'Laboratório Demonstração Gama', 'Pendente', 'warning'),
            )])),
            $this->section($scope, 'formulario', 'Formulário em grade de 12 colunas', $this->orderForm($scope, null, [])),
            $this->section($scope, 'abas', 'Abas', $scope->render('tabs', ['label' => 'Detalhes do pedido', 'items' => [
                ['label' => 'Resumo', 'content' => 'Pedido fictício com 3 itens e entrega prevista para a próxima semana.'],
                ['label' => 'Histórico', 'content' => 'Criado, revisado e aprovado em ambiente de demonstração.'],
                ['label' => 'Anexos', 'content' => 'Nenhum anexo real; dados sintéticos.'],
            ]])),
            $this->section($scope, 'acordeao', 'Acordeão', $scope->render('accordion', ['exclusive' => true, 'items' => [
                ['title' => 'Como os dados desta página são gerados?', 'content' => 'Todos os dados são fictícios e fixos no código do exemplo.', 'open' => true],
                ['title' => 'Funciona sem JavaScript?', 'content' => 'Sim: o acordeão usa details e summary nativos.'],
                ['title' => 'Posso abrir vários itens?', 'content' => 'Este exemplo é exclusivo: abrir um item fecha o outro.'],
            ]])),
            $this->section($scope, 'dialogo', 'Diálogo e menu suspenso', $scope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                $scope->render('dialog', ['id' => 'confirmar-exclusao', 'title' => 'Excluir pedido PED-0003?', 'triggerLabel' => 'Excluir pedido', 'triggerVariant' => 'secondary', 'closeLabel' => 'Fechar', 'size' => 'sm'], [
                    'content' => 'Esta ação é apenas demonstrativa e não altera nenhum dado.',
                    'footer' => $scope->render('button', ['label' => 'Confirmar exclusão']),
                ]),
                $scope->render('dropdown', ['label' => 'Mais ações', 'items' => [
                    ['label' => 'Exportar CSV', 'href' => '/' . $query . '#acoes'],
                    ['label' => 'Duplicar pedido', 'href' => '/' . $query . '#cartoes'],
                    ['label' => 'Arquivar', 'href' => '/' . $query . '#estados'],
                ]]),
            )])),
            $this->section($scope, 'paginacao', 'Paginação', $scope->render('pagination', [
                'current' => 4, 'total' => 12, 'hrefPattern' => '/?pagina={page}' . ($query === '' ? '' : '&' . substr($query, 1)),
                'label' => 'Paginação dos pedidos', 'previousLabel' => 'Anterior', 'nextLabel' => 'Próxima', 'pageLabel' => 'Página',
            ])),
            $this->section($scope, 'estados', 'Estados vazio e carregando', $scope->render('grid', ['columns' => '2'], ['content' => TrustedHtml::join(
                $scope->render('empty-state', ['title' => 'Nenhum pedido encontrado', 'description' => 'Ajuste os filtros fictícios ou crie um pedido de teste.', 'headingLevel' => 3], [
                    'actions' => $scope->render('link', ['href' => '/form' . $query, 'label' => 'Criar pedido', 'variant' => 'button']),
                ]),
                $scope->render('loading-state', ['label' => 'Carregando pedidos de exemplo']),
            )])),
        ];

        return $this->layout($scope, 'Catálogo de componentes', [['label' => 'Início', 'href' => '/' . $query], ['label' => 'Catálogo']], TrustedHtml::join(...$sections), $tenant === null ? [] : [$tenant]);
    }

    private function tenantsPage(ThemeMode $theme): string
    {
        $scope = $this->ui->scope($theme);
        $columns = [];
        foreach ([null, 'aurora', 'boreal'] as $tenant) {
            $tenantScope = $this->ui->scope($theme, $tenant, $tenant ?? 'base');
            $columns[] = $tenantScope->themed($tenantScope->render('card', ['title' => $tenant === null ? 'Tema base' : 'Tenant ' . $tenant, 'attributes' => ['data-tenant-sample' => $tenant ?? 'base']], [
                'content' => $tenantScope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                    $tenantScope->render('button', ['label' => 'Ação principal']),
                    $tenantScope->render('link', ['href' => '/tenants', 'label' => 'Link de exemplo']),
                )]),
            ]));
        }

        return $this->layout($scope, 'Dois tenants independentes', [['label' => 'Início', 'href' => '/'], ['label' => 'Tenants']], $this->section(
            $scope,
            'comparacao',
            'Base, Aurora e Boreal na mesma página',
            $scope->render('grid', ['columns' => '3'], ['content' => TrustedHtml::join(...$columns)]),
        ), ['aurora', 'boreal']);
    }

    /** @param ?array<mixed> $post */
    private function formPage(ThemeMode $theme, ?string $tenant, ?array $post): string
    {
        $scope = $this->ui->scope($theme, $tenant);
        $errors = [];
        $values = [];
        $status = TrustedHtml::empty();
        if ($post !== null) {
            foreach (['nome', 'email', 'plano', 'observacoes'] as $field) {
                $values[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
            }
            $values['aceite'] = ($post['aceite'] ?? null) === 'sim' ? 'sim' : '';
            if ($values['nome'] === '') {
                $errors['nome'] = 'Informe o nome do responsável.';
            }
            if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Informe um e-mail válido, como nome@example.com.';
            }
            if (!in_array($values['plano'], ['basico', 'profissional'], true)) {
                $errors['plano'] = 'Escolha um plano.';
            }
            if ($values['aceite'] !== 'sim') {
                $errors['aceite'] = 'Confirme que os dados são fictícios.';
            }
            $status = $errors === []
                ? $scope->render('alert', ['tone' => 'success', 'title' => 'Cadastro de teste recebido', 'message' => 'Nada foi gravado: este é um exemplo.', 'toneLabel' => 'Sucesso:', 'id' => 'resultado'])
                : $scope->render('alert', ['tone' => 'danger', 'title' => 'Corrija ' . count($errors) . ' campo(s)', 'message' => 'Os campos com erro estão indicados abaixo.', 'toneLabel' => 'Erro:', 'id' => 'resultado']);
        }
        $query = $this->query($theme, $tenant);

        return $this->layout($scope, 'Formulário sem JavaScript', [['label' => 'Início', 'href' => '/' . $query], ['label' => 'Formulário']], $this->section(
            $scope,
            'cadastro',
            'Cadastro fictício',
            TrustedHtml::join($status, $this->orderForm($scope, '/form' . $query, $values, $errors)),
        ), $tenant === null ? [] : [$tenant]);
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function orderForm(RenderScope $scope, ?string $action, array $values, array $errors = []): TrustedHtml
    {
        $fields = TrustedHtml::join(
            $scope->render('input', ['name' => 'nome', 'label' => 'Responsável', 'required' => true, 'span' => 6, 'autocomplete' => 'name', 'value' => $values['nome'] ?? null, 'error' => $errors['nome'] ?? null]),
            $scope->render('input', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'required' => true, 'span' => 6, 'autocomplete' => 'email', 'hint' => 'Use um endereço fictício.', 'value' => $values['email'] ?? null, 'error' => $errors['email'] ?? null]),
            $scope->render('select', ['name' => 'uf', 'label' => 'Estado', 'span' => 4, 'placeholder' => 'Escolha', 'options' => [['value' => 'SP', 'label' => 'São Paulo'], ['value' => 'RJ', 'label' => 'Rio de Janeiro'], ['value' => 'MG', 'label' => 'Minas Gerais']]]),
            $scope->render('input', ['name' => 'cep', 'label' => 'CEP', 'span' => 4, 'inputmode' => 'numeric', 'autocomplete' => 'postal-code', 'maxlength' => 9]),
            $scope->render('input', ['name' => 'codigo', 'label' => 'Código interno', 'span' => 4, 'value' => 'DEMO-001', 'readonly' => true]),
            $scope->render('radio-group', ['name' => 'plano', 'legend' => 'Plano', 'required' => true, 'inline' => true, 'span' => 6, 'value' => $values['plano'] ?? null, 'error' => $errors['plano'] ?? null, 'errorPrefix' => 'Erro:', 'options' => [
                ['value' => 'basico', 'label' => 'Básico'],
                ['value' => 'profissional', 'label' => 'Profissional'],
            ]]),
            $scope->render('input', ['name' => 'cupom', 'label' => 'Cupom', 'span' => 6, 'disabled' => true, 'hint' => 'Indisponível na demonstração.']),
            $scope->render('textarea', ['name' => 'observacoes', 'label' => 'Observações', 'rows' => 3, 'value' => $values['observacoes'] ?? null]),
            $scope->render('checkbox', ['name' => 'aceite', 'value' => 'sim', 'label' => 'Confirmo que os dados são fictícios', 'required' => true, 'checked' => ($values['aceite'] ?? '') === 'sim', 'error' => $errors['aceite'] ?? null, 'errorPrefix' => 'Erro:']),
            $scope->render('stack', ['direction' => 'horizontal'], ['content' => TrustedHtml::join(
                $scope->render('button', ['label' => 'Enviar cadastro', 'type' => 'submit']),
                $scope->render('button', ['label' => 'Limpar', 'type' => 'reset', 'variant' => 'secondary']),
            )]),
        );
        $grid = $scope->render('form-grid', [], ['content' => $fields]);

        // The <form> element is application markup; novalidate lets the server-side errors be shown.
        return TrustedHtml::fromTrustedSource('<form method="post" action="' . htmlspecialchars($action ?? '/form', ENT_QUOTES | ENT_HTML5) . '" novalidate>' . $grid . '</form>');
    }

    private function orderCard(RenderScope $scope, string $code, string $client, string $status, string $tone): TrustedHtml
    {
        return $scope->render('card', ['title' => $code], [
            'content' => TrustedHtml::join(
                TrustedHtml::fromTrustedSource('<p>'),
                $client,
                TrustedHtml::fromTrustedSource('</p>'),
                $scope->render('badge', ['label' => $status, 'tone' => $tone]),
            ),
            'footer' => $scope->render('link', ['href' => '/#' . strtolower($code), 'label' => 'Ver ' . $code]),
        ]);
    }

    private function themeSwitcher(RenderScope $scope, ThemeMode $theme, ?string $tenant): TrustedHtml
    {
        $themes = [];
        foreach ([ThemeMode::Auto, ThemeMode::Light, ThemeMode::Dark] as $mode) {
            $themes[] = ['label' => ['auto' => 'Automático', 'light' => 'Claro', 'dark' => 'Escuro'][$mode->value], 'href' => '/' . $this->query($mode, $tenant), 'current' => $mode === $theme];
        }
        $tenants = [['label' => 'Base', 'href' => '/' . $this->query($theme, null), 'current' => $tenant === null]];
        foreach (['aurora', 'boreal'] as $id) {
            $tenants[] = ['label' => ucfirst($id), 'href' => '/' . $this->query($theme, $id), 'current' => $tenant === $id];
        }

        return $scope->render('stack', ['direction' => 'horizontal', 'justify' => 'between'], ['content' => TrustedHtml::join(
            $scope->render('navigation', ['label' => 'Tema', 'items' => $themes]),
            $scope->render('navigation', ['label' => 'Tenant', 'items' => $tenants]),
        )]);
    }

    private function section(RenderScope $scope, string $id, string $title, TrustedHtml $content): TrustedHtml
    {
        $scope->claimId($id);
        $headingId = $scope->id('section');

        return TrustedHtml::join(
            TrustedHtml::fromTrustedSource('<section class="gt-stack" id="' . $id . '" aria-labelledby="' . $headingId . '"><h2 id="' . $headingId . '">'),
            $title,
            TrustedHtml::fromTrustedSource('</h2>'),
            $content,
            TrustedHtml::fromTrustedSource('</section>'),
        );
    }

    /**
     * @param list<array{label: string, href?: string}> $breadcrumb
     * @param list<string> $tenantSheets
     */
    private function layout(RenderScope $scope, string $title, array $breadcrumb, TrustedHtml $main, array $tenantSheets): string
    {
        $assets = $this->assets();
        $head = [
            '<meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1">',
            $scope->colorSchemeMeta()->toString(),
            '<title>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5) . ' | GouveaTech UI</title>',
            UiResources::foundation()->linkTag('/foundation.css'),
            $assets->stylesheet('gouveatech-ui/ui.css'),
        ];
        foreach ($tenantSheets as $tenant) {
            $head[] = $this->ui->configuration()->tenantThemes->stylesheet($tenant)->linkTag('/tenant/' . $tenant . '.css');
        }
        foreach (array_keys(UiResources::MODULES) as $module) {
            $head[] = $assets->moduleScript('gouveatech-ui/' . $module . '.mjs');
        }

        return '<!DOCTYPE html><html lang="pt-BR"' . $scope->rootAttributes()->render() . '><head>' . implode('', $head) . '</head><body>'
            . '<a class="gt-skip-link" href="#conteudo">Pular para o conteúdo</a>'
            . '<header class="gt-header"><div class="gt-container gt-header__inner"><strong>GouveaTech UI</strong>'
            . $scope->render('navigation', ['label' => 'Principal', 'items' => [
                ['label' => 'Catálogo', 'href' => '/', 'current' => $title === 'Catálogo de componentes'],
                ['label' => 'Formulário', 'href' => '/form', 'current' => $title === 'Formulário sem JavaScript'],
                ['label' => 'Tenants', 'href' => '/tenants', 'current' => $title === 'Dois tenants independentes'],
            ]])
            . '</div></header>'
            . '<main id="conteudo" tabindex="-1" class="gt-container gt-section gt-stack">'
            . $scope->render('breadcrumb', ['label' => 'Você está em', 'items' => $breadcrumb])
            . '<h1>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5) . '</h1>'
            . '<p>Demonstração com dados exclusivamente fictícios.</p>'
            . $main
            . '</main><footer class="gt-footer"><div class="gt-container">GouveaTech UI ' . Ui::VERSION . ' · MIT</div></footer></body></html>';
    }

    private function assets(): HtmlAssetRenderer
    {
        if ($this->assets === null) {
            $manifest = $this->buildDirectory . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'asset-manifest.json';
            if (!is_file($manifest)) {
                $this->build();
            }
            $this->assets = new HtmlAssetRenderer(new AssetUrlResolver(AssetManifest::load($manifest, false), '/assets'));
        }

        return $this->assets;
    }

    private function query(ThemeMode $theme, ?string $tenant): string
    {
        $parameters = array_filter(['theme' => $theme === ThemeMode::Auto ? null : $theme->value, 'tenant' => $tenant]);

        return $parameters === [] ? '' : '?' . http_build_query($parameters);
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function html(string $body): array
    {
        return ['status' => 200, 'headers' => [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => self::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ], 'body' => $body];
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function css(string $css): array
    {
        return ['status' => 200, 'headers' => ['Content-Type' => 'text/css; charset=utf-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store'], 'body' => $css];
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    private function asset(string $file): array
    {
        $path = $this->buildDirectory . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . $file;
        $body = is_file($path) ? file_get_contents($path) : false;
        if ($body === false) {
            return ['status' => 404, 'headers' => ['Content-Type' => 'text/plain; charset=utf-8'], 'body' => 'Not found'];
        }

        return ['status' => 200, 'headers' => [
            'Content-Type' => str_ends_with($file, '.css') ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ], 'body' => $body];
    }
}
