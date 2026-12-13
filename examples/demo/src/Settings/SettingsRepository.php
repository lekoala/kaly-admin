<?php

declare(strict_types=1);

namespace Demo\Settings;

use Kaly\Db\Database;

/**
 * Demo application settings. A normal application table, not an admin
 * abstraction: the settings page reads and writes these three keys.
 */
final readonly class SettingsRepository
{
    public function __construct(
        private Database $db,
    ) {}

    /**
     * @return array<string,string>
     */
    public function all(): array
    {
        /** @var array<int|string,string> $pairs */
        $pairs = $this->db->fetchPairs('SELECT key, value FROM settings');

        $values = [];
        foreach ($pairs as $key => $value) {
            $values[(string) $key] = $value;
        }

        return $values;
    }

    public function get(string $key, string $default = ''): string
    {
        $row = $this->db->table('settings')->fetchOneBy(['key' => $key]);
        if ($row === null || !isset($row['value']) || !is_string($row['value'])) {
            return $default;
        }

        return $row['value'];
    }

    public function set(string $key, string $value): void
    {
        $this->db->execute('INSERT INTO settings (key, value, updated_at) VALUES (:key, :value, :updated_at)'
        . ' ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at', [
            'key' => $key,
            'value' => $value,
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);
    }
}
