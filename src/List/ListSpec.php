<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use InvalidArgumentException;

/**
 * What a resource allows the client to ask for.
 *
 * This is explicit configuration, not reflection: only listed fields can be
 * sorted or filtered, and only listed operators are accepted. The resource
 * maps these public names to its own columns itself.
 */
final readonly class ListSpec
{
    /**
     * @var list<string>
     */
    public array $sortable;

    /**
     * @var array<string,list<string>>
     */
    public array $filters;

    /**
     * @param list<string> $sortable Public sortable field names
     * @param array<string,list<string>> $filters Public filter field => allowed operators
     */
    public function __construct(
        array $sortable,
        array $filters = [],
        public string $defaultSort = 'id',
        public string $defaultDirection = 'asc',
        public int $defaultPageSize = 25,
        public int $maxPageSize = 100,
    ) {
        if ($sortable === []) {
            throw new InvalidArgumentException('A list spec needs at least one sortable field');
        }
        if (!in_array($defaultSort, $sortable, true)) {
            throw new InvalidArgumentException("The default sort '{$defaultSort}' is not sortable");
        }
        if (!in_array($defaultDirection, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException("Invalid default sort direction '{$defaultDirection}'");
        }
        if ($defaultPageSize < 1 || $defaultPageSize > $maxPageSize) {
            throw new InvalidArgumentException('The default page size must be between 1 and the maximum page size');
        }

        foreach ($filters as $field => $operators) {
            if ($field === '' || $operators === []) {
                throw new InvalidArgumentException('A filter needs a field name and at least one operator');
            }
            foreach ($operators as $operator) {
                if (!in_array($operator, ListFilter::OPERATORS, true)) {
                    throw new InvalidArgumentException("Unsupported filter operator '{$operator}'");
                }
            }
        }

        $this->sortable = array_values($sortable);
        $this->filters = $filters;
    }
}
