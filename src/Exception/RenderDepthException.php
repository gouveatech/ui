<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use RuntimeException;

/** Component composition exceeded the maximum nesting depth, or a scope exceeded its id budget. */
final class RenderDepthException extends RuntimeException implements UiException
{
}
