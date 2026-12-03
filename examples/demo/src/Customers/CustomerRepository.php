<?php

declare(strict_types=1);

namespace Demo\Customers;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use LogicException;
use PDO;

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
        private PDO $pdo,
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
        [$where, $params] = $this->where($tenant, $query);
        $total = $this->count('SELECT COUNT(*) FROM customers WHERE ' . implode(' AND ', $where), $params);

        $sql =
            'SELECT id, tenant, name, email, status, updated_at, archived_at'
            . ' FROM customers WHERE '
            . implode(' AND ', $where)
            . ' ORDER BY '
            . $this->orderBy($query)
            . ' LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->bindValue(':limit', $query->pageSize, PDO::PARAM_INT);
        $statement->bindValue(':offset', $query->offset(), PDO::PARAM_INT);
        $statement->execute();

        /** @var list<array<string,mixed>> $fetched */
        $fetched = $statement->fetchAll();
        $rows = [];
        foreach ($fetched as $row) {
            $rows[] = $this->hydrate($row)->toArray();
        }

        return new ListPage($rows, $total, $query);
    }

    public function countAll(string $tenant): int
    {
        return $this->count('SELECT COUNT(*) FROM customers WHERE tenant = :tenant', [':tenant' => $tenant]);
    }

    /**
     * Explicit domain mutation: only the three editable columns are written.
     */
    public function update(string $id, string $tenant, string $name, string $email, string $status): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $statement = $this->pdo->prepare(
            'UPDATE customers SET name = :name, email = :email, status = :status,'
            . " archived_at = CASE WHEN :archived = '1' THEN COALESCE(archived_at, :archived_at) ELSE NULL END,"
            . ' updated_at = :updated_at'
            . ' WHERE id = :id AND tenant = :tenant',
        );
        $statement->execute([
            ':name' => $name,
            ':email' => $email,
            ':status' => $status,
            ':archived' => $status === 'archived' ? 1 : 0,
            ':archived_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
            ':tenant' => $tenant,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * Archive is its own operation, not a generic status write: an already
     * archived record is left untouched and reports false.
     */
    public function archive(string $id, string $tenant): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $statement = $this->pdo->prepare(
            "UPDATE customers SET status = 'archived', archived_at = :archived_at, updated_at = :updated_at"
            . " WHERE id = :id AND tenant = :tenant AND status != 'archived'",
        );
        $statement->execute([
            ':archived_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
            ':tenant' => $tenant,
        ]);

        return $statement->rowCount() > 0;
    }

    public function find(string $id, string $tenant): ?Customer
    {
        $statement = $this->pdo->prepare('SELECT id, tenant, name, email, status, updated_at, archived_at'
        . ' FROM customers WHERE id = :id AND tenant = :tenant');
        $statement->execute([':id' => $id, ':tenant' => $tenant]);
        /** @var array<string,mixed>|false $row */
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @param array<string,string> $params
     */
    private function count(string $sql, array $params): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{0:list<string>,1:array<string,string>}
     */
    private function where(string $tenant, ListQuery $query): array
    {
        $where = ['tenant = :tenant'];
        $params = [':tenant' => $tenant];

        if ($query->search !== '') {
            $where[] = "(name LIKE :search ESCAPE '\\' OR email LIKE :search ESCAPE '\\')";
            $params[':search'] = '%' . self::escapeLike($query->search) . '%';
        }

        foreach ($query->filters as $filter) {
            $column = self::FILTER_COLUMNS[$filter->field] ?? throw new LogicException(
                "Unmapped customer filter '{$filter->field}'",
            );
            $parameter = ':filter_' . $filter->field;
            $value = $filter->value;

            switch ($filter->operator) {
                case 'eq':
                case 'neq':
                    if (!is_string($value)) {
                        throw new LogicException('A scalar filter needs a string value');
                    }
                    $where[] = $column . ($filter->operator === 'eq' ? ' = ' : ' != ') . $parameter;
                    $params[$parameter] = $value;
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
                    $where[] = "{$column} {$operator} {$parameter} ESCAPE '\\'";
                    $params[$parameter] = self::pattern($value, $filter->operator);
                    break;
                case 'empty':
                    $where[] = "({$column} IS NULL OR {$column} = '')";
                    break;
                case 'notEmpty':
                    $where[] = "({$column} IS NOT NULL AND {$column} != '')";
                    break;
                default:
                    throw new LogicException("Unsupported customer filter operator '{$filter->operator}'");
            }
        }

        return [$where, $params];
    }

    private function orderBy(ListQuery $query): string
    {
        $order = [];
        $hasId = false;
        foreach ($query->sort as $sort) {
            $column = self::SORT_COLUMNS[$sort->field] ?? throw new LogicException(
                "Unmapped customer sort '{$sort->field}'",
            );
            $hasId = $hasId || $sort->field === 'id';
            $direction = $sort->direction === 'desc' ? 'DESC' : 'ASC';
            $order[] = "{$column} {$direction}";
        }
        if (!$hasId) {
            $order[] = 'id ASC';
        }

        return implode(', ', $order);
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
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
