<?php

declare(strict_types=1);

namespace Demo\Settings;

use PDO;

/**
 * Demo application settings. A normal application table, not an admin
 * abstraction: the settings page reads and writes these three keys.
 */
final readonly class SettingsRepository
{
    public function __construct(
        private PDO $pdo,
    ) {}

    /**
     * @return array<string,string>
     */
    public function all(): array
    {
        $statement = $this->pdo->query('SELECT key, value FROM settings');
        if ($statement === false) {
            return [];
        }

        $values = [];
        /** @var array<string,mixed> $row */
        foreach ($statement->fetchAll() as $row) {
            $values[(string) $row['key']] = (string) $row['value'];
        }

        return $values;
    }

    public function get(string $key, string $default = ''): string
    {
        $statement = $this->pdo->prepare('SELECT value FROM settings WHERE key = :key');
        $statement->execute([':key' => $key]);
        $value = $statement->fetchColumn();

        return is_string($value) ? $value : $default;
    }

    public function set(string $key, string $value): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, :updated_at)'
            . ' ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at',
        );
        $statement->execute([
            ':key' => $key,
            ':value' => $value,
            ':updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);
    }
}
