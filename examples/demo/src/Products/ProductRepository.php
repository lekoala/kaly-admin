<?php

declare(strict_types=1);

namespace Demo\Products;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;

/**
 * The application-owned product read/write model. Its shape deliberately
 * mirrors CustomerRepository: a second ordinary resource needs no new package
 * primitive.
 */
final readonly class ProductRepository
{
    /**
     * @var array<string,string>
     */
    private const array SORT_COLUMNS = [
        'id' => 'id',
        'sku' => 'sku',
        'name' => 'name',
        'price' => 'price_cents',
        'status' => 'status',
        'updatedAt' => 'updated_at',
    ];

    /**
     * @var array<string,string>
     */
    private const array FILTER_COLUMNS = [
        'status' => 'status',
        'sku' => 'sku',
        'name' => 'name',
    ];

    public function __construct(
        private PDO $pdo,
    ) {}

    public static function listSpec(): ListSpec
    {
        return new ListSpec(
            sortable: ['id', 'sku', 'name', 'price', 'status', 'updatedAt'],
            filters: [
                'status' => ['eq', 'neq'],
                'sku' => ['contains', 'startsWith'],
                'name' => ['contains'],
            ],
            defaultSort: 'name',
            defaultPageSize: 10,
            maxPageSize: 100,
        );
    }

    public function list(string $tenant, ListQuery $query): ListPage
    {
        [$where, $params] = $this->where($tenant, $query);
        $total = $this->count('SELECT COUNT(*) FROM products WHERE ' . implode(' AND ', $where), $params);

        $sql =
            'SELECT id, tenant, sku, name, price_cents, status, updated_at, deactivated_at'
            . ' FROM products WHERE '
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
        return $this->count('SELECT COUNT(*) FROM products WHERE tenant = :tenant', [':tenant' => $tenant]);
    }

    public function find(string $id, string $tenant): ?Product
    {
        $statement = $this->pdo->prepare(
            'SELECT id, tenant, sku, name, price_cents, status, updated_at, deactivated_at'
            . ' FROM products WHERE id = :id AND tenant = :tenant',
        );
        $statement->execute([':id' => $id, ':tenant' => $tenant]);
        /** @var array<string,mixed>|false $row */
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    public function create(string $tenant, string $sku, string $name, int $priceCents): Product
    {
        $id = 'p-' . bin2hex(random_bytes(4));
        $statement = $this->pdo->prepare(
            'INSERT INTO products (id, tenant, sku, name, price_cents, status, updated_at, deactivated_at)'
            . " VALUES (:id, :tenant, :sku, :name, :price, 'active', :updated_at, NULL)",
        );
        try {
            $statement->execute([
                ':id' => $id,
                ':tenant' => $tenant,
                ':sku' => $sku,
                ':name' => $name,
                ':price' => $priceCents,
                ':updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            ]);
        } catch (PDOException $e) {
            if (self::isUniqueViolation($e)) {
                throw new DuplicateSkuException(previous: $e);
            }
            throw $e;
        }

        $product = $this->find($id, $tenant);
        if ($product === null) {
            throw new RuntimeException('The created product could not be read back');
        }

        return $product;
    }

    public function update(string $id, string $tenant, string $sku, string $name, int $priceCents): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE products SET sku = :sku, name = :name, price_cents = :price, updated_at = :updated_at'
            . ' WHERE id = :id AND tenant = :tenant',
        );
        try {
            $statement->execute([
                ':sku' => $sku,
                ':name' => $name,
                ':price' => $priceCents,
                ':updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
                ':id' => $id,
                ':tenant' => $tenant,
            ]);
        } catch (PDOException $e) {
            if (self::isUniqueViolation($e)) {
                throw new DuplicateSkuException(previous: $e);
            }
            throw $e;
        }

        return $statement->rowCount() > 0;
    }

    /**
     * Deactivation is its own operation: an active product becomes inactive
     * and keeps its row/history. A second call is a no-op.
     */
    public function deactivate(string $id, string $tenant): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $statement = $this->pdo->prepare(
            "UPDATE products SET status = 'inactive', deactivated_at = :deactivated_at, updated_at = :updated_at"
            . " WHERE id = :id AND tenant = :tenant AND status != 'inactive'",
        );
        $statement->execute([
            ':deactivated_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
            ':tenant' => $tenant,
        ]);

        return $statement->rowCount() > 0;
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
            $where[] = "(sku LIKE :search ESCAPE '\\' OR name LIKE :search ESCAPE '\\')";
            $params[':search'] = '%' . self::escapeLike($query->search) . '%';
        }

        foreach ($query->filters as $filter) {
            $column = self::FILTER_COLUMNS[$filter->field] ?? throw new LogicException(
                "Unmapped product filter '{$filter->field}'",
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
                case 'startsWith':
                    if (!is_string($value)) {
                        throw new LogicException('A pattern filter needs a string value');
                    }
                    $where[] = "{$column} LIKE {$parameter} ESCAPE '\\'";
                    $params[$parameter] = $filter->operator === 'contains'
                        ? '%' . self::escapeLike($value) . '%'
                        : self::escapeLike($value) . '%';
                    break;
                default:
                    throw new LogicException("Unsupported product filter operator '{$filter->operator}'");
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
                "Unmapped product sort '{$sort->field}'",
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
    private function hydrate(array $row): Product
    {
        return new Product(
            id: (string) $row['id'],
            tenant: (string) $row['tenant'],
            sku: (string) $row['sku'],
            name: (string) $row['name'],
            priceCents: (int) $row['price_cents'],
            status: (string) $row['status'],
            updatedAt: (string) $row['updated_at'],
            deactivatedAt: is_string($row['deactivated_at'] ?? null) ? $row['deactivated_at'] : null,
        );
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * SQLite reports a UNIQUE violation as SQLSTATE 23000 / driver code 19.
     * The message check is a fallback for drivers that do not fill errorInfo.
     */
    private static function isUniqueViolation(PDOException $e): bool
    {
        $driverCode = $e->errorInfo[1] ?? null;

        return $driverCode === 19 || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
