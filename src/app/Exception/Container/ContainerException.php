<?php

declare(strict_types=1);

namespace App\Exception\Container;

use Exception;
use Psr\Container\NotFoundExceptionInterface;

class ContainerException extends Exception implements NotFoundExceptionInterface {}
