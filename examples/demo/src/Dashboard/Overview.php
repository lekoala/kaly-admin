<?php

declare(strict_types=1);

namespace Demo\Dashboard;

use Demo\Invoices\FakeInvoiceSource;
use Demo\Invoices\InvoiceSourceException;
use InvalidArgumentException;
use PDO;

/**
 * Dashboard read model: a handful of tenant-scoped counts and the latest
 * changes across customers, products and tasks. Plain SQL with bound
 * parameters; nothing here is reachable from request input except the
 * principal's tenant.
 */
final readonly class Overview
{
    public function __construct(
        private PDO $pdo,
        private FakeInvoiceSource $invoices,
    ) {}

    /**
     * @return array<string,int> Row count per status
     */
    public function statusCounts(string $table, string $tenant): array
    {
        $sql = match ($table) {
            'customers' => 'SELECT status, COUNT(*) AS n FROM customers WHERE tenant = :tenant GROUP BY status',
            'products' => 'SELECT status, COUNT(*) AS n FROM products WHERE tenant = :tenant GROUP BY status',
            'tasks' => 'SELECT status, COUNT(*) AS n FROM tasks WHERE tenant = :tenant GROUP BY status',
            default => throw new InvalidArgumentException("No status counts for '{$table}'"),
        };
        $statement = $this->pdo->prepare($sql);
        $statement->execute([':tenant' => $tenant]);

        /** @var list<array{status:string,n:int|string}> $rows */
        $rows = $statement->fetchAll();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }

        return $counts;
    }

    /**
     * @return array{open:int,overdue:int,paid:int,outstandingCents:int}|null Null when the source is down
     */
    public function invoiceSummary(string $tenant): ?array
    {
        try {
            return $this->invoices->summary($tenant);
        } catch (InvoiceSourceException) {
            return null;
        }
    }

    /**
     * @return list<array{kind:string,id:string,name:string,status:string,updatedAt:string}>
     */
    public function recentActivity(string $tenant, int $limit = 6): array
    {
        $statement = $this->pdo->prepare(
            "SELECT 'customer' AS kind, id, name, status, updated_at FROM customers WHERE tenant = :t1"
            . " UNION ALL SELECT 'product', id, name, status, updated_at FROM products WHERE tenant = :t2"
            . " UNION ALL SELECT 'task', id, name, status, updated_at FROM tasks WHERE tenant = :t3"
            . ' ORDER BY updated_at DESC, id ASC LIMIT :limit',
        );
        $statement->bindValue(':t1', $tenant);
        $statement->bindValue(':t2', $tenant);
        $statement->bindValue(':t3', $tenant);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        /** @var list<array{kind:string,id:string,name:string,status:string,updated_at:string}> $rows */
        $rows = $statement->fetchAll();
        $events = [];
        foreach ($rows as $row) {
            $events[] = [
                'kind' => $row['kind'],
                'id' => $row['id'],
                'name' => $row['name'],
                'status' => $row['status'],
                'updatedAt' => $row['updated_at'],
            ];
        }

        return $events;
    }
}
