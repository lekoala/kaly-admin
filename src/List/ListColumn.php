<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use InvalidArgumentException;

/**
 * One explicit list column. The application owns the field, label and any
 * cell presentation; nothing is inferred from the row shape.
 *
 * `format` and `align` are data-grid's own declarative column options
 * (`data-format`, `data-align`): the browser formats with Intl in the page
 * locale, the server keeps sending raw ISO dates and numbers.
 */
final readonly class ListColumn
{
    private const array FORMATS = ['date', 'datetime', 'number', 'boolean'];
    private const array ALIGNS = ['start', 'center', 'end'];

    /**
     * @param string|null $filter data-grid filter mode (`select` or null for text)
     * @param string|null $cellTemplate Optional template used for both the server-rendered cell and the data-grid cell template
     * @param string|null $format data-grid formatter: `date`, `datetime`, `number` or `boolean`
     * @param string|null $align Cell alignment: `start`, `center` or `end`
     */
    public function __construct(
        public string $field,
        public string $label,
        public ?string $filter = null,
        public ?string $cellTemplate = null,
        public ?string $format = null,
        public ?string $align = null,
    ) {
        if ($format !== null && !in_array($format, self::FORMATS, true)) {
            throw new InvalidArgumentException("Unknown list column format '{$format}'");
        }
        if ($align !== null && !in_array($align, self::ALIGNS, true)) {
            throw new InvalidArgumentException("Unknown list column alignment '{$align}'");
        }
    }
}
