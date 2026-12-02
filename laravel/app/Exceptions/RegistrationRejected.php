<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a registration breaks a business rule (full, closed, duplicate).
 * The controller turns it into a normal form error.
 */
class RegistrationRejected extends RuntimeException {}
