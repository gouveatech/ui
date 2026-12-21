<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** A tenant theme or theme configuration was refused. */
final class InvalidThemeException extends InvalidArgumentException implements UiException
{
}
