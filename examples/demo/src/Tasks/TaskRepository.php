<?php

declare(strict_types=1);

namespace Demo\Tasks;

use PDO;

/**
 * Failed-task fixture and its one explicit domain operation: retry. There is
 * no generic task manager and no kaly-tasks dependency.
 */
final readonly class TaskRepository
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @return list<Task>
     */
    public function failedFor(string $tenant): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, tenant, name, status, attempts, last_error, updated_at'
            . " FROM tasks WHERE tenant = :tenant AND status = 'failed' ORDER BY updated_at DESC, id ASC",
        );
        $statement->execute([':tenant' => $tenant]);

        $tasks = [];
        foreach ($this->rows($statement) as $row) {
            $tasks[] = $this->hydrate($row);
        }

        return $tasks;
    }

    public function find(string $id, string $tenant): ?Task
    {
        $statement = $this->pdo->prepare('SELECT id, tenant, name, status, attempts, last_error, updated_at'
        . ' FROM tasks WHERE id = :id AND tenant = :tenant');
        $statement->execute([':id' => $id, ':tenant' => $tenant]);
        /** @var array<string,mixed>|false $row */
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * Queue a failed task for another attempt. Returns false when the task is
     * not failed (already queued, completed or foreign), so a double submit
     * cannot count twice.
     */
    public function retry(string $id, string $tenant): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE tasks SET status = 'queued', attempts = attempts + 1, last_error = NULL, updated_at = :updated_at"
            . " WHERE id = :id AND tenant = :tenant AND status = 'failed'",
        );
        $statement->execute([
            ':updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            ':id' => $id,
            ':tenant' => $tenant,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function rows(\PDOStatement $statement): array
    {
        /** @var list<array<string,mixed>> $rows */
        // @mago-expect lint:inline-variable-return
        $rows = $statement->fetchAll();

        return $rows;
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
