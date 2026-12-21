<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** The requested component is not registered. */
final class UnknownComponentException extends InvalidArgumentException implements UiException
{
}
