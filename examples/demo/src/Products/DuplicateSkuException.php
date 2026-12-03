<?php

declare(strict_types=1);

namespace Demo\Products;

use RuntimeException;
use Throwable;

/**
 * Raised by the database constraint itself, not only by a pre-check: a
 * concurrent insert can lose the race after the controller looked.
 */
final class DuplicateSkuException extends RuntimeException
{
    public function __construct(
        string $message = 'This SKU already exists for this tenant.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
