<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** The UI configuration is invalid. */
final class InvalidConfigurationException extends InvalidArgumentException implements UiException
{
}
