<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** A component property is unknown, missing or of the wrong type. */
final class InvalidPropertyException extends InvalidArgumentException implements UiException
{
}
