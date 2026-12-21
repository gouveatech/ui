<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Integration\Mvc;

use Closure;
use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Ui\Exception\InvalidConfigurationException;
use GouveaTech\Ui\Render\RenderScope;
use GouveaTech\Ui\Ui;

/** Builds the explicit component map for gouveatech/mvc's MvcConfiguration ("ui.button", "ui.card", ...). */
final class MvcComponents
{
    private function __construct()
    {
    }

    /**
     * @param Closure(): RenderScope $scope returns the current request's scope (for example a SCOPED
     *                                       container service); it must not return one shared scope for
     *                                       every request of a long-running worker
     * @return array<string, ComponentInterface>
     */
    public static function map(Ui $ui, Closure $scope, string $prefix = 'ui.'): array
    {
        if (preg_match('/\A[A-Za-z][A-Za-z0-9_.-]{0,31}\z/D', $prefix) !== 1) {
            throw new InvalidConfigurationException('The MVC component prefix must start with a letter and use letters, digits, ".", "_" or "-".');
        }
        $map = [];
        foreach ($ui->configuration()->components->names() as $name) {
            $map[$prefix . $name] = new MvcComponent($scope, $name);
        }

        return $map;
    }
}
