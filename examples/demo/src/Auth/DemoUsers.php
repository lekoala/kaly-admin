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
                Permission::AdminAccess,
                Permission::CustomersUpdate,
                Permission::ProductsCreate,
                Permission::ProductsUpdate,
                Permission::ProductsDeactivate,
                Permission::TasksRetry,
                Permission::SettingsUpdate,
            ]),
            new DemoUser('nina', 'Nina (creator A)', 'a', [Permission::AdminAccess, Permission::ProductsCreate]),
            new DemoUser('rita', 'Rita (reader A)', 'a', [Permission::AdminAccess]),
            new DemoUser('bob', 'Bob (editor B)', 'b', [
                Permission::AdminAccess,
                Permission::CustomersUpdate,
                Permission::ProductsCreate,
                Permission::ProductsUpdate,
                Permission::ProductsDeactivate,
                Permission::TasksRetry,
                Permission::SettingsUpdate,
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
