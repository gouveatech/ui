<?php

declare(strict_types=1);

namespace GouveaTech\Ui\Exception;

use InvalidArgumentException;

/** An element id was used twice in the same render scope. */
final class DuplicateIdException extends InvalidArgumentException implements UiException
{
}
