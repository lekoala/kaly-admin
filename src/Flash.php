<?php

declare(strict_types=1);

namespace Kaly\Admin;

use Kaly\Http\Session\SessionInterface;

/**
 * The smallest flash message store Kaly does not ship: a list of
 * `{type, message}` entries written before a redirect and pulled by the next
 * page. Escaping belongs to the template, not here.
 */
final readonly class Flash
{
    private const string KEY = 'admin.flash';
    private const array TYPES = ['success', 'warning', 'danger'];

    public function __construct(
        private SessionInterface $session,
    ) {}

    public function add(string $type, string $message): void
    {
        $messages = $this->session->get(self::KEY, []);
        if (!is_array($messages)) {
            $messages = [];
        }
        $messages[] = [
            'type' => in_array($type, self::TYPES, true) ? $type : 'success',
            'message' => $message,
        ];
        $this->session->set(self::KEY, $messages);
    }

    /**
     * @return list<array{type:string,message:string}>
     */
    public function take(): array
    {
        $messages = $this->session->pull(self::KEY, []);
        if (!is_array($messages)) {
            return [];
        }

        $valid = [];
        foreach ($messages as $message) {
            if (!is_array($message)) {
                continue;
            }
            $type = $message['type'] ?? null;
            $text = $message['message'] ?? null;
            if (is_string($type) && is_string($text)) {
                $valid[] = ['type' => in_array($type, self::TYPES, true) ? $type : 'success', 'message' => $text];
            }
        }

        return $valid;
    }
}
