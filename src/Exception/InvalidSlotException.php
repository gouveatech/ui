<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** A slot is not declared by the component or has an unsupported value. */
final class InvalidSlotException extends InvalidArgumentException implements UiException
{
}
