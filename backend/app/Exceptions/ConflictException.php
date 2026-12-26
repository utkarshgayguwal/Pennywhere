<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The request is valid but clashes with the current state. The message is shown to the user.
 */
class ConflictException extends RuntimeException {}
