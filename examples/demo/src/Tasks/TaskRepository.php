<?php

declare(strict_types=1);

namespace Demo\Tasks;

use Kaly\Db\Database;
use Kaly\Db\Sql;

/**
 * Failed-task fixture and its one explicit domain operation: retry. There is
 * no generic task manager and no kaly-tasks dependency.
 */
final readonly class TaskRepository
{
    public function __construct(
        private Database $db,
    ) {}

    /**
     * @return list<Task>
     */
    public function failedFor(string $tenant): array
    {
        $rows = $this->db->table('tasks')->fetchBy(['tenant' => $tenant, 'status' => 'failed'], [
            'updated_at' => 'DESC',
            'id' => 'ASC',
        ]);

        $tasks = [];
        foreach ($rows as $row) {
            $tasks[] = $this->hydrate($row);
        }

        return $tasks;
    }

    public function find(string $id, string $tenant): ?Task
    {
        $row = $this->db->table('tasks')->fetchOneBy(['id' => $id, 'tenant' => $tenant]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Queue a failed task for another attempt. Returns false when the task is
     * not failed (already queued, completed or foreign), so a double submit
     * cannot count twice.
     */
    public function retry(string $id, string $tenant): bool
    {
        return $this->db->table('tasks')->update([
            'status' => 'queued',
            'attempts' => Sql::expr('attempts + ?', [1]),
            'last_error' => null,
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ], ['id' => $id, 'tenant' => $tenant, 'status' => 'failed']) > 0;
    }

    /**
     * @param array<string,mixed> $row
     */
    private function hydrate(array $row): Task
    {
        return new Task(
            id: (string) $row['id'],
            tenant: (string) $row['tenant'],
            name: (string) $row['name'],
            status: (string) $row['status'],
            attempts: (int) $row['attempts'],
            lastError: is_string($row['last_error'] ?? null) ? $row['last_error'] : null,
            updatedAt: (string) $row['updated_at'],
        );
    }
}
