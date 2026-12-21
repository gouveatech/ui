<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Component;

use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Render\RenderScope;

/**
 * A server-rendered component. Implementations must be stateless: everything that changes between
 * renders (ids, theme, tenant) lives in the RenderScope, so one instance is safely shared by every
 * request, tenant and scope.
 */
interface ComponentInterface
{
    public function schema(): ComponentSchema;

    public function render(Props $props, Slots $slots, RenderScope $scope): TrustedHtml;
}
