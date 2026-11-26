<?php

namespace App\Exceptions;

use RuntimeException;

/** Invalid payroll status change (e.g. approving an empty run, reopening a paid run). */
class PayrollStateException extends RuntimeException
{
}
