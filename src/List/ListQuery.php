<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use Kaly\Http\Exception\BadRequestException;

/**
 * A validated list request shared by the HTML page and the JSON endpoint.
 *
 * It is parsed from data-grid's own query-string shape, so the enhanced view
 * and the plain page ask the same questions:
 *
 *     page=1&pageSize=25&search=ada
 *     &sort[0][field]=name&sort[0][direction]=asc
 *     &filters[status][operator]=eq&filters[status][value]=active
 *
 * Unknown parameters, fields, operators and directions are rejected with a
 * 400. Page size is capped by the spec; an out-of-range page is a normal empty
 * page so pagination never crashes.
 */
final readonly class ListQuery
{
    /**
     * @param list<ListSort> $sort
     * @param array<string,ListFilter> $filters
     */
    public function __construct(
        public int $page,
        public int $pageSize,
        public string $search,
        public array $sort,
        public array $filters,
    ) {}

    public const int MAX_PAGE = 1_000_000;
    public const int MAX_SEARCH_LENGTH = 200;
    public const int MAX_SORT_FIELDS = 3;
    public const int MAX_FILTER_VALUE_LENGTH = 200;

    /**
     * @param array<array-key,mixed> $query The raw query string (`$request->getQueryParams()`)
     */
    public static function fromQuery(array $query, ListSpec $spec): self
    {
        $known = ['page', 'pageSize', 'search', 'sort', 'filters'];
        foreach (array_keys($query) as $key) {
            if (!is_string($key) || !in_array($key, $known, true)) {
                throw new BadRequestException('Unknown list query parameter');
            }
        }

        $pageSize = self::positiveInt($query['pageSize'] ?? null, $spec->defaultPageSize, 'pageSize');
        if ($pageSize > $spec->maxPageSize) {
            $pageSize = $spec->maxPageSize;
        }

        return new self(
            page: self::positiveInt($query['page'] ?? null, 1, 'page', self::MAX_PAGE),
            pageSize: $pageSize,
            search: self::search($query['search'] ?? null),
            sort: self::sort($query['sort'] ?? null, $spec),
            filters: self::filters($query['filters'] ?? null, $spec),
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->pageSize;
    }

    public function withPage(int $page): self
    {
        return new self($page, $this->pageSize, $this->search, $this->sort, $this->filters);
    }

    /**
     * Toggle one sort column: first click ascending, second descending. Any
     * previous multi-sort is replaced, which keeps header links predictable.
     */
    public function withSort(string $field): self
    {
        $current = $this->sort[0] ?? null;
        $direction = $current !== null && $current->field === $field && $current->direction === 'asc' ? 'desc' : 'asc';

        return new self(
            $this->page,
            $this->pageSize,
            $this->search,
            [new ListSort($field, $direction)],
            $this->filters,
        );
    }

    /**
     * The canonical data-grid query shape, used for HTML links and form
     * round-trips.
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        $data = [
            'page' => $this->page,
            'pageSize' => $this->pageSize,
            'sort' => array_map(static fn(ListSort $sort): array => [
                'field' => $sort->field,
                'direction' => $sort->direction,
            ], $this->sort),
        ];
        if ($this->search !== '') {
            $data['search'] = $this->search;
        }
        foreach ($this->filters as $field => $filter) {
            $data['filters'][$field] = ['operator' => $filter->operator, 'value' => $filter->value];
        }

        return $data;
    }

    private static function positiveInt(mixed $raw, int $default, string $name, int $max = PHP_INT_MAX): int
    {
        if ($raw === null) {
            return $default;
        }
        if (is_array($raw) || is_bool($raw) || is_float($raw)) {
            throw new BadRequestException("Invalid {$name}");
        }
        $options = ['options' => ['min_range' => 1, 'max_range' => $max]];
        $value = filter_var($raw, FILTER_VALIDATE_INT, $options);
        if (!is_int($value)) {
            throw new BadRequestException("Invalid {$name}");
        }

        return $value;
    }

    private static function search(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }
        if (!is_string($raw)) {
            throw new BadRequestException('Invalid search');
        }
        $search = trim($raw);
        if (strlen($search) > self::MAX_SEARCH_LENGTH) {
            throw new BadRequestException('The search term is too long');
        }

        return $search;
    }

    /**
     * @return list<ListSort>
     */
    private static function sort(mixed $raw, ListSpec $spec): array
    {
        $default = [new ListSort($spec->defaultSort, $spec->defaultDirection)];
        if ($raw === null || $raw === []) {
            return $default;
        }
        if (!is_array($raw)) {
            throw new BadRequestException('Invalid sort');
        }

        /** @var array<string,ListSort> $sorts */
        $sorts = [];
        foreach ($raw as $entry) {
            $sort = self::sortEntry($entry, $spec);
            if (array_key_exists($sort->field, $sorts)) {
                throw new BadRequestException('Duplicate sort field');
            }
            $sorts[$sort->field] = $sort;
            if (count($sorts) > self::MAX_SORT_FIELDS) {
                throw new BadRequestException('Too many sort fields');
            }
        }

        return array_values($sorts);
    }

    private static function sortEntry(mixed $entry, ListSpec $spec): ListSort
    {
        if (!is_array($entry)) {
            throw new BadRequestException('Invalid sort entry');
        }
        /** @var array<string,mixed> $entry */
        foreach (array_keys($entry) as $key) {
            if (!in_array($key, ['field', 'direction'], true)) {
                throw new BadRequestException('Unknown sort key');
            }
        }
        if (!array_key_exists('field', $entry) || !is_string($entry['field'])) {
            throw new BadRequestException('Unknown sort field');
        }
        $field = $entry['field'];
        if (!in_array($field, $spec->sortable, true)) {
            throw new BadRequestException('Unknown sort field');
        }
        $direction = 'asc';
        if (array_key_exists('direction', $entry)) {
            if (!is_string($entry['direction'])) {
                throw new BadRequestException('Invalid sort direction');
            }
            $direction = $entry['direction'];
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            throw new BadRequestException('Invalid sort direction');
        }

        return new ListSort($field, $direction);
    }

    /**
     * @return array<string,ListFilter>
     */
    private static function filters(mixed $raw, ListSpec $spec): array
    {
        if ($raw === null || $raw === []) {
            return [];
        }
        if (!is_array($raw)) {
            throw new BadRequestException('Invalid filters');
        }

        /** @var array<string,ListFilter> $filters */
        $filters = [];
        foreach ($raw as $field => $definition) {
            if (!is_string($field) || !array_key_exists($field, $spec->filters)) {
                throw new BadRequestException('Unknown filter field');
            }
            $filter = self::filterEntry($field, $definition, $spec->filters[$field]);
            if ($filter !== null) {
                $filters[$field] = $filter;
            }
        }

        return $filters;
    }

    /**
     * @param list<string> $allowed
     */
    private static function filterEntry(string $field, mixed $definition, array $allowed): ?ListFilter
    {
        if (!is_array($definition)) {
            throw new BadRequestException('Invalid filter');
        }
        /** @var array<string,mixed> $definition */
        foreach (array_keys($definition) as $key) {
            if (!in_array($key, ['operator', 'value'], true)) {
                throw new BadRequestException('Unknown filter key');
            }
        }

        $operator = self::filterOperator($definition, $allowed);
        if (in_array($operator, ['empty', 'notEmpty'], true)) {
            return new ListFilter($field, $operator, '');
        }

        if ($operator === 'in' || $operator === 'between') {
            if (!array_key_exists('value', $definition) || !is_array($definition['value'])) {
                throw new BadRequestException('Invalid filter value');
            }

            return new ListFilter($field, $operator, self::listValue($definition['value'], $operator));
        }

        if (!array_key_exists('value', $definition) || !is_string($definition['value'])) {
            throw new BadRequestException('Invalid filter value');
        }
        $value = $definition['value'];
        if ($value === '') {
            // A select's "All" option submits an empty value: no filter.
            return null;
        }
        if (strlen($value) > self::MAX_FILTER_VALUE_LENGTH) {
            throw new BadRequestException('The filter value is too long');
        }

        return new ListFilter($field, $operator, $value);
    }

    /**
     * @param array<array-key,mixed> $definition
     * @param list<string> $allowed
     */
    private static function filterOperator(array $definition, array $allowed): string
    {
        if (!array_key_exists('operator', $definition)) {
            return 'eq';
        }
        if (!is_string($definition['operator']) || !in_array($definition['operator'], $allowed, true)) {
            throw new BadRequestException('Unsupported filter operator');
        }

        return $definition['operator'];
    }

    /**
     * @param array<array-key,mixed> $value
     * @return list<string>
     */
    private static function listValue(array $value, string $operator): array
    {
        if ($value === []) {
            throw new BadRequestException('Invalid filter value');
        }
        /** @var list<string> $values */
        $values = [];
        foreach ($value as $item) {
            if (!is_string($item) || strlen($item) > self::MAX_FILTER_VALUE_LENGTH) {
                throw new BadRequestException('Invalid filter value');
            }
            $values[] = $item;
        }
        if ($operator === 'between' && count($values) !== 2) {
            throw new BadRequestException('The between operator needs exactly two values');
        }

        return $values;
    }
}
