<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Exception;

use InvalidArgumentException;

/**
 * Base class for rejected user input; the message is translated and shown to the user.
 */
abstract class InvalidInputException extends InvalidArgumentException {
}
