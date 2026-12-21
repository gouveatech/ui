<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** A URL was refused for an HTML URL attribute (unsupported scheme, ambiguous scheme, control characters or credentials). */
final class UnsafeUrlException extends InvalidArgumentException implements UiException
{
}
