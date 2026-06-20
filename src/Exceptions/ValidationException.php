<?php

declare(strict_types=1);

namespace Postscale\Exceptions;

/**
 * Exception thrown before sending a locally invalid SDK request.
 */
class ValidationException extends PostscaleException
{
}
