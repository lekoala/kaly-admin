<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

/**
 * One requested filter. Scalar operators carry a string; `in` and `between`
 * carry a list of strings.
 */
final readonly class ListFilter
{
    /**
     * The operators the data-grid client can send, kept in one place so a spec
     * cannot allow a value the query parser does not understand.
     *
     * @var list<string>
     */
    public const array OPERATORS = [
        'eq',
        'neq',
        'contains',
        'notContains',
        'startsWith',
        'notStartsWith',
        'endsWith',
        'notEndsWith',
        'lt',
        'lte',
        'gt',
        'gte',
        'between',
        'in',
        'empty',
        'notEmpty',
    ];

    /**
     * @param string|list<string> $value
     */
    public function __construct(
        public string $field,
        public string $operator,
        public string|array $value,
    ) {}
}
