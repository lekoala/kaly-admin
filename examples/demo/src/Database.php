<?php

declare(strict_types=1);

namespace Demo;

use PDO;
use RuntimeException;

/**
 * Demo-only SQLite setup. One file holds the fixtures so an edit or archive is
 * visible on the next request; tests point DEMO_DB_PATH at a throw-away file.
 */
final class Database
{
    public static function connect(string $path): PDO
    {
        if ($path !== ':memory:') {
            $directory = dirname($path);
            if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
                throw new RuntimeException("Could not create the database directory '{$directory}'");
            }
        }

        $pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');

        self::migrate($pdo);
        self::seed($pdo);

        return $pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS customers (
                id TEXT PRIMARY KEY,
                tenant TEXT NOT NULL,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                status TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                archived_at TEXT NULL
            )
            SQL);
        $pdo->exec('CREATE INDEX IF NOT EXISTS customers_tenant_status ON customers (tenant, status)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS customers_tenant_name ON customers (tenant, name)');

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS tasks (
                id TEXT PRIMARY KEY,
                tenant TEXT NOT NULL,
                name TEXT NOT NULL,
                status TEXT NOT NULL,
                attempts INTEGER NOT NULL,
                last_error TEXT NULL,
                updated_at TEXT NOT NULL
            )
            SQL);
        $pdo->exec('CREATE INDEX IF NOT EXISTS tasks_tenant_status ON tasks (tenant, status)');

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
            SQL);
    }

    private static function seed(PDO $pdo): void
    {
        self::seedCustomers($pdo);
        self::seedTasks($pdo);
        self::seedSettings($pdo);
    }

    private static function seedCustomers(PDO $pdo): void
    {
        $statement = $pdo->query('SELECT COUNT(*) FROM customers');
        if ($statement === false) {
            throw new RuntimeException('Could not count the seeded customers');
        }
        if ((int) $statement->fetchColumn() > 0) {
            return;
        }

        // Tenant B is deliberately not reachable from tenant A. One name
        // contains markup on purpose: every output path must escape it.
        $rows = [
            ['c-1001', 'a', 'Ada Lovelace', 'ada@example.test', 'active', '2026-11-01T09:00:00Z', null],
            [
                'c-1002',
                'a',
                'Grace Hopper',
                'grace@example.test',
                'archived',
                '2026-10-15T14:30:00Z',
                '2026-11-20T08:00:00Z',
            ],
            ['c-1003', 'a', 'Alan Turing', 'alan@example.test', 'active', '2026-11-12T11:15:00Z', null],
            [
                'c-1004',
                'a',
                'Eve <script>alert("x")</script>',
                'eve@example.test',
                'active',
                '2026-11-18T16:45:00Z',
                null,
            ],
            ['c-1005', 'a', 'Katherine Johnson', 'katherine@example.test', 'active', '2026-10-31T10:00:00Z', null],
            ['c-2001', 'b', 'Bob Target', 'bob-target@example.test', 'active', '2026-11-05T09:30:00Z', null],
            ['c-2002', 'b', 'Carol Danvers', 'carol@example.test', 'active', '2026-11-07T12:00:00Z', null],
            [
                'c-2003',
                'b',
                'Dave Bowman',
                'dave@example.test',
                'archived',
                '2026-09-20T08:20:00Z',
                '2026-11-01T09:00:00Z',
            ],
            ['c-2004', 'b', 'Ada Lovelace', 'ada@example.test', 'active', '2026-11-09T15:00:00Z', null],
        ];

        $statement = $pdo->prepare('INSERT INTO customers (id, tenant, name, email, status, updated_at, archived_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)');
        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $statement->execute($row);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function seedTasks(PDO $pdo): void
    {
        $statement = $pdo->query('SELECT COUNT(*) FROM tasks');
        if ($statement === false) {
            throw new RuntimeException('Could not count the seeded tasks');
        }
        if ((int) $statement->fetchColumn() > 0) {
            return;
        }

        $rows = [
            [
                'task-1001',
                'a',
                'Sync customer records',
                'failed',
                3,
                'Connection timed out after 30s',
                '2026-11-20T07:40:00Z',
            ],
            ['task-1002', 'a', 'Rebuild search index', 'queued', 1, null, '2026-11-21T09:10:00Z'],
            ['task-2001', 'b', 'Import billing export', 'failed', 1, '401 from upstream', '2026-11-19T18:00:00Z'],
        ];

        $insert = $pdo->prepare('INSERT INTO tasks (id, tenant, name, status, attempts, last_error, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($rows as $row) {
            $insert->execute($row);
        }
    }

    private static function seedSettings(PDO $pdo): void
    {
        $insert = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value, updated_at) VALUES (?, ?, ?)');
        foreach ([
            ['siteName',     'Kaly Admin demo'],
            ['supportEmail', 'support@example.test'],
            ['itemsPerPage', '10'],
        ] as [$key, $value]) {
            $insert->execute([$key, $value, '2026-11-01T00:00:00Z']);
        }
    }
}
