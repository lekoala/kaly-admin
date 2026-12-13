<?php

declare(strict_types=1);

namespace Demo\Products;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use Kaly\Db\Database;
use Kaly\Db\Sql;
use Kaly\Db\SqlFragment;
use Kaly\Db\Table;
use LogicException;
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
        private Database $db,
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
        $where = $this->where($tenant, $query);
        $products = $this->products();
        $total = $products->count($where);

        $rows = [];
        foreach ($products->fetchBy($where, $this->orderBy($query), $query->pageSize, $query->offset()) as $product) {
            $rows[] = $product->toArray();
        }

        return new ListPage($rows, $total, $query);
    }

    public function countAll(string $tenant): int
    {
        return $this->products()->count(['tenant' => $tenant]);
    }

    public function find(string $id, string $tenant): ?Product
    {
        return $this->products()->fetchOneBy(['id' => $id, 'tenant' => $tenant]);
    }

    public function create(string $tenant, string $sku, string $name, int $priceCents): Product
    {
        $id = 'p-' . bin2hex(random_bytes(4));
        try {
            $this->products()->insert([
                'id' => $id,
                'tenant' => $tenant,
                'sku' => $sku,
                'name' => $name,
                'price_cents' => $priceCents,
                'status' => 'active',
                'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'deactivated_at' => null,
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
        try {
            $affected = $this->products()->update([
                'sku' => $sku,
                'name' => $name,
                'price_cents' => $priceCents,
                'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            ], ['id' => $id, 'tenant' => $tenant]);
        } catch (PDOException $e) {
            if (self::isUniqueViolation($e)) {
                throw new DuplicateSkuException(previous: $e);
            }
            throw $e;
        }

        return $affected > 0;
    }

    /**
     * Deactivation is its own operation: an active product becomes inactive
     * and keeps its row/history. A second call is a no-op.
     */
    public function deactivate(string $id, string $tenant): bool
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return $this->db->execute("UPDATE products SET status = 'inactive', deactivated_at = :deactivated_at, updated_at = :updated_at"
        . " WHERE id = :id AND tenant = :tenant AND status != 'inactive'", [
            'deactivated_at' => $now,
            'updated_at' => $now,
            'id' => $id,
            'tenant' => $tenant,
        ]) > 0;
    }

    private function where(string $tenant, ListQuery $query): SqlFragment
    {
        $conditions = [Sql::expr('tenant = ?', [$tenant])];

        if ($query->search !== '') {
            $search = '%' . self::escapeLike($query->search) . '%';
            $conditions[] = Sql::or(
                Sql::expr("sku LIKE ? ESCAPE '!'", [$search]),
                Sql::expr("name LIKE ? ESCAPE '!'", [$search]),
            );
        }

        foreach ($query->filters as $filter) {
            $column = self::FILTER_COLUMNS[$filter->field] ?? throw new LogicException(
                "Unmapped product filter '{$filter->field}'",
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
                case 'startsWith':
                    if (!is_string($value)) {
                        throw new LogicException('A pattern filter needs a string value');
                    }
                    $pattern = $filter->operator === 'contains'
                        ? '%' . self::escapeLike($value) . '%'
                        : self::escapeLike($value) . '%';
                    $conditions[] = Sql::expr("{$column} LIKE ? ESCAPE '!'", [$pattern]);
                    break;
                default:
                    throw new LogicException("Unsupported product filter operator '{$filter->operator}'");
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
                "Unmapped product sort '{$sort->field}'",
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
     * @return Table<Product>
     */
    private function products(): Table
    {
        return $this->db->table('products', map: $this->hydrate(...));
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
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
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
