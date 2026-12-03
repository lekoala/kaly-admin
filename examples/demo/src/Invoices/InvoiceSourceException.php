<?php

declare(strict_types=1);

namespace Demo\Invoices;

use RuntimeException;

/**
 * The fake behaves like a failed upstream call: callers get no payload.
 */
final class InvoiceSourceException extends RuntimeException {}
