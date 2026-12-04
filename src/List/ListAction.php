<?php

declare(strict_types=1);

namespace Kaly\Admin\List;

use Closure;

/**
 * One row action. The closure resolves the real URL for a row; authorization
 * and domain rules stay in the controller that builds the action.
 */
final readonly class ListAction
{
    /**
     * @param Closure(array<string,mixed>):string $href
     * @param (Closure(array<string,mixed>):bool)|null $visible
     */
    public function __construct(
        public string $name,
        public string $label,
        public Closure $href,
        public string $intent = 'default',
        public ?string $confirm = null,
        public ?Closure $visible = null,
        public bool $default = false,
    ) {}

    /**
     * @param array<string,mixed> $row
     */
    public function hrefFor(array $row): string
    {
        return ($this->href)($row);
    }

    /**
     * @param array<string,mixed> $row
     */
    public function isVisible(array $row): bool
    {
        return $this->visible === null || ($this->visible)($row);
    }

    /**
     * The serializable shape accepted by data-grid server-driven actions.
     *
     * @param array<string,mixed> $row
     * @return array{name:string,label:string,href:string,intent:string,confirm?:string,default?:bool}
     */
    public function toGridAction(array $row): array
    {
        $action = [
            'name' => $this->name,
            'label' => $this->label,
            'href' => $this->hrefFor($row),
            'intent' => $this->intent,
        ];
        if ($this->confirm !== null) {
            $action['confirm'] = $this->confirm;
        }
        if ($this->default) {
            $action['default'] = true;
        }

        return $action;
    }
}
