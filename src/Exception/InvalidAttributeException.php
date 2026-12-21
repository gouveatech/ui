<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** An HTML attribute is not allowed, conflicts with a component-controlled attribute or has an invalid value. */
final class InvalidAttributeException extends InvalidArgumentException implements UiException
{
}
