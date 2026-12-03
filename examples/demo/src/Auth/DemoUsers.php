<?php

declare(strict_types=1);

namespace Demo\Auth;

/**
 * Demo-only identity store: fixed principals, two tenants, no passwords.
 *
 * Never reuse outside the demo; a real application resolves its own users.
 */
final readonly class DemoUsers
{
    /**
     * @param array<string,DemoUser> $users
     */
    private function __construct(
        private array $users,
    ) {}

    public static function fixtures(): self
    {
        $users = [
            // The name carries markup on purpose: it must always be escaped.
            new DemoUser('alice', 'Alice <Editor A>', 'a', [
                Permission::ADMIN_ACCESS,
                Permission::CUSTOMERS_UPDATE,
                Permission::PRODUCTS_CREATE,
                Permission::PRODUCTS_UPDATE,
                Permission::PRODUCTS_DEACTIVATE,
                Permission::TASKS_RETRY,
                Permission::SETTINGS_UPDATE,
            ]),
            new DemoUser('nina', 'Nina (creator A)', 'a', [Permission::ADMIN_ACCESS, Permission::PRODUCTS_CREATE]),
            new DemoUser('rita', 'Rita (reader A)', 'a', [Permission::ADMIN_ACCESS]),
            new DemoUser('bob', 'Bob (editor B)', 'b', [
                Permission::ADMIN_ACCESS,
                Permission::CUSTOMERS_UPDATE,
                Permission::PRODUCTS_CREATE,
                Permission::PRODUCTS_UPDATE,
                Permission::PRODUCTS_DEACTIVATE,
                Permission::TASKS_RETRY,
                Permission::SETTINGS_UPDATE,
            ]),
            new DemoUser('victor', 'Victor (no admin access)', 'a', []),
        ];

        $byId = [];
        foreach ($users as $user) {
            $byId[$user->id] = $user;
        }

        return new self($byId);
    }

    public function find(string $id): ?DemoUser
    {
        return $this->users[$id] ?? null;
    }

    /**
     * @return list<DemoUser>
     */
    public function all(): array
    {
        return array_values($this->users);
    }
}
