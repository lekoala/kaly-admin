<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

/**
 * One explicit list column. The application owns the field, label and any
 * cell presentation; nothing is inferred from the row shape.
 */
final readonly class ListColumn
{
    /**
     * @param string|null $filter data-grid filter mode (`select` or null for text)
     * @param string|null $cellTemplate Optional template used for both the server-rendered cell and the data-grid cell template
     */
    public function __construct(
        public string $field,
        public string $label,
        public ?string $filter = null,
        public ?string $cellTemplate = null,
    ) {}
}
