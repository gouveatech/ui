<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Tests\Security;

use GouveaTech\Ui\Component\ComponentInterface;
use GouveaTech\Ui\Component\ComponentSchema;
use GouveaTech\Ui\Component\Props;
use GouveaTech\Ui\Component\Slots;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Exception\RenderDepthException;
use GouveaTech\Ui\Exception\UnknownComponentException;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Tests\Support\Catalog;
use GouveaTech\Ui\Ui;
use GouveaTech\Ui\UiConfiguration;
use PHPUnit\Framework\TestCase;

final class ScopeIsolationTest extends TestCase
{
    public function testEachScopeStartsClean(): void
    {
        $ui = Ui::create();
        $first = $ui->scope();
        $first->render('input', ['name' => 'a', 'label' => 'A', 'id' => 'campo']);
        $second = $ui->scope();

        self::assertFalse($second->hasId('campo'));
        self::assertStringContainsString('id="gtui-input-1"', $second->render('input', ['name' => 'a', 'label' => 'A'])->toString());
        self::assertStringContainsString('id="campo"', $second->render('input', ['name' => 'b', 'label' => 'B', 'id' => 'campo'])->toString());
    }

    public function testRenderingIsDeterministicAndStatelessAcrossScopes(): void
    {
        $ui = Ui::create();
        $outputs = [];
        for ($run = 0; $run < 2; $run++) {
            $scope = $ui->scope();
            $html = '';
            foreach (Catalog::entries() as $component => $entry) {
                $html .= $scope->render($component, $entry['props'], $entry['slots'])->toString();
            }
            $outputs[] = $html;
        }

        self::assertSame($outputs[0], $outputs[1]);
    }

    public function testConfigurationIsImmutable(): void
    {
        $base = UiConfiguration::defaults();
        $extended = $base->withComponent('hello', new class () implements ComponentInterface {
            public function schema(): ComponentSchema
            {
                return new ComponentSchema([]);
            }

            public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
            {
                return TrustedHtml::text('olá');
            }
        });

        self::assertFalse($base->components->has('hello'));
        self::assertSame('olá', Ui::create($extended)->scope()->render('hello')->toString());

        $this->expectException(UnknownComponentException::class);
        Ui::create($base)->scope()->render('hello');
    }

    public function testBuiltInComponentsCannotBeReplaced(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        UiConfiguration::defaults()->withComponent('button', new \GouveaTech\Ui\Components\Badge());
    }

    public function testRecursiveCompositionIsBounded(): void
    {
        $recursive = new class () implements ComponentInterface {
            public function schema(): ComponentSchema
            {
                return new ComponentSchema([]);
            }

            public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml
            {
                return $scope->render('loop');
            }
        };
        $scope = Ui::create(UiConfiguration::defaults()->withComponent('loop', $recursive)->withLimits(8, 100))->scope();

        $this->expectException(RenderDepthException::class);
        $scope->render('loop');
    }

    public function testIdBudgetIsBounded(): void
    {
        $scope = Ui::create(UiConfiguration::defaults()->withLimits(32, 5))->scope();

        $this->expectException(RenderDepthException::class);
        for ($i = 0; $i < 6; $i++) {
            $scope->id('x');
        }
    }

    public function testScopeAfterFailureKeepsWorking(): void
    {
        $scope = Ui::create()->scope();
        try {
            $scope->render('link', ['href' => 'javascript:x', 'label' => 'x']);
        } catch (\Throwable) {
        }

        self::assertStringContainsString('gt-button', $scope->render('button', ['label' => 'ok'])->toString());
    }
}
