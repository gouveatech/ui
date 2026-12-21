<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Integration;

use GouveaTech\Mvc\View\ComponentRegistry as MvcComponentRegistry;
use GouveaTech\Mvc\View\HtmlEscaper;
use GouveaTech\Mvc\View\MvcConfiguration;
use GouveaTech\Mvc\View\RenderCoordinator;
use GouveaTech\Mvc\View\ViewPathResolver;
use GouveaTech\Mvc\View\ViewRenderer;
use GouveaTech\Mvc\Exception\RenderingException;
use GouveaTech\Ui\Exception\InvalidPropertyException;
use GouveaTech\Ui\Integration\Mvc\MvcComponents;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Ui;
use PHPUnit\Framework\TestCase;

/** Real gouveatech/mvc rendering with UI components, through the unchanged MVC component contract. */
final class MvcIntegrationTest extends TestCase
{
    private string $views;

    protected function setUp(): void
    {
        $this->views = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-ui-mvc-' . bin2hex(random_bytes(6));
        mkdir($this->views);
        file_put_contents($this->views . '/page.php', <<<'PHP'
<?php /** @var \GouveaTech\Mvc\View\RenderContext $context */ ?>
<main><?= $context->component('ui.card', ['title' => $context->get('title')], ['content' => '<p>' . $context->text($context->get('body')) . '</p>']) ?><?= $context->component('ui.input', ['name' => 'nome', 'label' => 'Nome']) ?></main>
PHP);
        file_put_contents($this->views . '/bad.php', <<<'PHP'
<?php /** @var \GouveaTech\Mvc\View\RenderContext $context */ ?>
<?= $context->component('ui.link', ['href' => $context->get('href'), 'label' => 'x']) ?>
PHP);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->views . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->views);
    }

    public function testMvcTemplatesRenderUiComponentsWithAScopePerRequest(): void
    {
        $ui = Ui::create();
        $current = $ui->scope();
        $components = MvcComponents::map($ui, static function () use (&$current): RenderScope {
            return $current;
        });
        $configuration = new MvcConfiguration([$this->views], components: $components);
        $renderer = new ViewRenderer(new ViewPathResolver($configuration->viewDirectories), new MvcComponentRegistry($configuration->components), new HtmlEscaper(), new RenderCoordinator());

        $first = $renderer->render('page', ['title' => 'Pedido <1>', 'body' => '<script>x</script>']);
        $current = $ui->scope();
        $second = $renderer->render('page', ['title' => 'Pedido <1>', 'body' => '<script>x</script>']);

        self::assertStringContainsString('<h3 class="gt-ui-card__title" id="gtui-card-title-1">Pedido &lt;1&gt;</h3>', $first);
        self::assertStringContainsString('<p>&lt;script&gt;x&lt;/script&gt;</p>', $first, 'MVC slots are trusted template markup; the template escaped the data.');
        self::assertStringContainsString('id="gtui-input-2"', $first);
        self::assertSame($first, $second, 'A fresh scope per request yields the same ids; nothing accumulates.');
        self::assertArrayHasKey('ui.dialog', $components);
    }

    public function testUiValidationStillAppliesInsideMvc(): void
    {
        $ui = Ui::create();
        $scope = $ui->scope();
        $configuration = new MvcConfiguration([$this->views], components: MvcComponents::map($ui, static fn (): RenderScope => $scope));
        $renderer = new ViewRenderer(new ViewPathResolver($configuration->viewDirectories), new MvcComponentRegistry($configuration->components), new HtmlEscaper(), new RenderCoordinator());

        try {
            $renderer->render('bad', ['href' => 'javascript:alert(1)']);
            self::fail('The unsafe URL was rendered.');
        } catch (RenderingException $failure) {
            self::assertInstanceOf(\GouveaTech\Ui\Exception\UnsafeUrlException::class, $failure->getPrevious()?->getPrevious() ?? $failure->getPrevious());
        }
    }

    public function testInvalidPrefixIsRefused(): void
    {
        $this->expectException(\GouveaTech\Ui\Exception\InvalidConfigurationException::class);
        $ui = Ui::create();
        MvcComponents::map($ui, static fn (): RenderScope => $ui->scope(), '9bad');
    }

    public function testPropertiesAreValidatedThroughTheAdapter(): void
    {
        $ui = Ui::create();
        $component = MvcComponents::map($ui, static fn (): RenderScope => $ui->scope())['ui.button'];
        $this->expectException(InvalidPropertyException::class);
        $reflection = new \ReflectionClass(\GouveaTech\Mvc\View\RenderContext::class);
        $component->render($reflection->newInstanceWithoutConstructor(), ['label' => 'x', 'onclick' => 'y']);
    }
}
