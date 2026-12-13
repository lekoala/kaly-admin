<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use Kaly\Db\Database;
use Kaly\Db\Sql;
use Kaly\Db\SqlFragment;
use Kaly\Db\Table;
use LogicException;

/**
 * The application-owned read model for customers. Every query is scoped by the
 * caller's tenant; public sort/filter names are mapped here, never taken from
 * the client as SQL identifiers.
 */
final readonly class CustomerRepository
{
    /**
     * @var array<string,string>
     */
    private const array SORT_COLUMNS = [
        'id' => 'id',
        'name' => 'name',
        'email' => 'email',
        'status' => 'status',
        'updatedAt' => 'updated_at',
    ];

    /**
     * @var array<string,string>
     */
    private const array FILTER_COLUMNS = [
        'status' => 'status',
        'name' => 'name',
        'email' => 'email',
    ];

    public function __construct(
        private Database $db,
    ) {}

    public static function listSpec(): ListSpec
    {
        return new ListSpec(
            sortable: ['id', 'name', 'email', 'status', 'updatedAt'],
            filters: [
                'status' => ['eq', 'neq'],
                'name' => ['contains', 'startsWith', 'endsWith'],
                'email' => ['contains'],
            ],
            defaultSort: 'name',
            defaultPageSize: 10,
            maxPageSize: 100,
        );
    }

    public function list(string $tenant, ListQuery $query): ListPage
    {
        $where = $this->where($tenant, $query);
        $customers = $this->customers();
        $total = $customers->count($where);

        $rows = [];
        foreach ($customers->fetchBy($where, $this->orderBy($query), $query->pageSize, $query->offset()) as $customer) {
            $rows[] = $customer->toArray();
        }

        return new ListPage($rows, $total, $query);
    }

    public function countAll(string $tenant): int
    {
        return $this->customers()->count(['tenant' => $tenant]);
    }

    /**
     * Explicit domain mutation: only the three editable columns are written.
     */
    public function update(string $id, string $tenant, string $name, string $email, string $status): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return $this->db->execute('UPDATE customers SET name = :name, email = :email, status = :status,'
        . ' archived_at = CASE WHEN :archived = 1 THEN COALESCE(archived_at, :archived_at) ELSE NULL END,'
        . ' updated_at = :updated_at'
        . ' WHERE id = :id AND tenant = :tenant', [
            'name' => $name,
            'email' => $email,
            'status' => $status,
            'archived' => $status === 'archived' ? 1 : 0,
            'archived_at' => $now,
            'updated_at' => $now,
            'id' => $id,
            'tenant' => $tenant,
        ]) > 0;
    }

    /**
     * Archive is its own operation, not a generic status write: an already
     * archived record is left untouched and reports false.
     */
    public function archive(string $id, string $tenant): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return $this->db->execute("UPDATE customers SET status = 'archived', archived_at = :archived_at, updated_at = :updated_at"
        . " WHERE id = :id AND tenant = :tenant AND status != 'archived'", [
            'archived_at' => $now,
            'updated_at' => $now,
            'id' => $id,
            'tenant' => $tenant,
        ]) > 0;
    }

    public function find(string $id, string $tenant): ?Customer
    {
        return $this->customers()->fetchOneBy(['id' => $id, 'tenant' => $tenant]);
    }

    private function where(string $tenant, ListQuery $query): SqlFragment
    {
        $conditions = [Sql::expr('tenant = ?', [$tenant])];

        if ($query->search !== '') {
            $search = '%' . self::escapeLike($query->search) . '%';
            $conditions[] = Sql::or(
                Sql::expr("name LIKE ? ESCAPE '!'", [$search]),
                Sql::expr("email LIKE ? ESCAPE '!'", [$search]),
            );
        }

        foreach ($query->filters as $filter) {
            $column = self::FILTER_COLUMNS[$filter->field] ?? throw new LogicException(
                "Unmapped customer filter '{$filter->field}'",
            );
            $value = $filter->value;

            switch ($filter->operator) {
                case 'eq':
                case 'neq':
                    if (!is_string($value)) {
                        throw new LogicException('A scalar filter needs a string value');
                    }
                    $conditions[] = Sql::expr($column . ($filter->operator === 'eq' ? ' = ?' : ' != ?'), [$value]);
                    break;
                case 'contains':
                case 'notContains':
                case 'startsWith':
                case 'notStartsWith':
                case 'endsWith':
                case 'notEndsWith':
                    if (!is_string($value)) {
                        throw new LogicException('A pattern filter needs a string value');
                    }
                    $operator = str_starts_with($filter->operator, 'not') ? 'NOT LIKE' : 'LIKE';
                    $conditions[] = Sql::expr("{$column} {$operator} ? ESCAPE '!'", [self::pattern(
                        $value,
                        $filter->operator,
                    )]);
                    break;
                case 'empty':
                    $conditions[] = Sql::expr("({$column} IS NULL OR {$column} = '')");
                    break;
                case 'notEmpty':
                    $conditions[] = Sql::expr("({$column} IS NOT NULL AND {$column} != '')");
                    break;
                default:
                    throw new LogicException("Unsupported customer filter operator '{$filter->operator}'");
            }
        }

        return Sql::and(...$conditions);
    }

    /**
     * @return array<string,string>
     */
    private function orderBy(ListQuery $query): array
    {
        $order = [];
        $hasId = false;
        foreach ($query->sort as $sort) {
            $column = self::SORT_COLUMNS[$sort->field] ?? throw new LogicException(
                "Unmapped customer sort '{$sort->field}'",
            );
            $hasId = $hasId || $sort->field === 'id';
            $order[$column] ??= $sort->direction === 'desc' ? 'DESC' : 'ASC';
        }
        if (!$hasId) {
            $order['id'] = 'ASC';
        }

        return $order;
    }

    /**
     * @return Table<Customer>
     */
    private function customers(): Table
    {
        return $this->db->table('customers', map: $this->hydrate(...));
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hydrate(array $row): Customer
    {
        return new Customer(
            id: (string) $row['id'],
            tenant: (string) $row['tenant'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            status: (string) $row['status'],
            updatedAt: (string) $row['updated_at'],
            archivedAt: is_string($row['archived_at'] ?? null) ? $row['archived_at'] : null,
        );
    }

    private static function pattern(string $value, string $operator): string
    {
        $escaped = self::escapeLike($value);

        return match ($operator) {
            'contains', 'notContains' => '%' . $escaped . '%',
            'startsWith', 'notStartsWith' => $escaped . '%',
            'endsWith', 'notEndsWith' => '%' . $escaped,
            default => throw new LogicException("Unsupported pattern operator '{$operator}'"),
        };
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
