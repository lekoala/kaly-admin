<?php

declare(strict_types=1);

namespace Demo\Http;

use Kaly\Http\Exception\HttpException;

/**
 * A rejected state transition (eg: archiving an archived customer). The body
 * is a safe message; no mutation happened.
 */
final class ConflictException extends HttpException
{
    public function __construct(string $message = 'Conflict')
    {
        parent::__construct($message, 409);
    }
}
