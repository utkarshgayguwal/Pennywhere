<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A statement could not be read. The message is shown to the user, so it must never contain statement text.
 */
class StatementException extends RuntimeException {}
