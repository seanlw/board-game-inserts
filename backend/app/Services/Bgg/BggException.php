<?php

namespace App\Services\Bgg;

use RuntimeException;

/** BGG answered with an error, or couldn't be reached. */
class BggException extends RuntimeException {}
