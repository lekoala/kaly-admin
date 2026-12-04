<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Http\ConflictException;
use Demo\Tasks\Task;
use Demo\Tasks\TaskRepository;
use Kaly\Admin\List\ListAction;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListResponder;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Core\Feedback\Flash;
use Kaly\Core\Feedback\Message;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\Exception\RedirectException;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Failed tasks and one explicit retry operation. No generic task manager.
 * The list is local: no JSON endpoint, no pagination service, no hidden
 * collection abstraction.
 */
final class TasksController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly TaskRepository $tasks,
        private readonly ListResponder $lists,
        private readonly Flash $flash,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $rows = array_map(static fn(Task $task): array => [
            'id' => $task->id,
            'name' => $task->name,
            'attempts' => $task->attempts,
            'lastError' => $task->lastError ?? '',
            'updatedAt' => $task->updatedAt,
        ], $this->tasks->failedFor($this->tenant()));

        return $this->lists->local(
            $this->ctx(),
            $this->definition(),
            $rows,
            messages: $this->flash->consume($this->ctx()->session()),
        );
    }

    public function retry(string $id): View
    {
        $this->requireRetry();

        return View::of('admin/task-retry', [
            'shell' => $this->shell,
            'task' => $this->find($id),
            'messages' => $this->flash->consume($this->ctx()->session()),
        ]);
    }

    public function retryPost(string $id): never
    {
        $this->requireRetry();
        $task = $this->find($id);

        if ($task->status !== 'failed') {
            throw new ConflictException('Only a failed task can be retried.');
        }
        if (!$this->tasks->retry($id, $this->tenant())) {
            throw new ConflictException('This task could not be retried.');
        }

        $this->flash->add($this->ctx()->session(), Message::success('Task queued for retry.'));
        throw new RedirectException($this->ctx()->urlFor([self::class, 'index']), RedirectException::OTHER_REDIRECT);
    }

    private function definition(): ListDefinition
    {
        $actions = [];
        if ($this->ctx()->auth()->allows(Permission::TASKS_RETRY)) {
            $actions[] = new ListAction(
                name: 'retry',
                label: 'Retry',
                href: fn(array $row): string => $this->ctx()->urlFor([self::class, 'retry'], [
                    (string) ($row['id'] ?? ''),
                ]),
            );
        }

        return new ListDefinition(
            nav: 'tasks',
            title: 'Failed tasks',
            description: 'Only failed tasks are listed. Retry queues one task; no generic task manager is exposed.',
            columns: [
                new ListColumn('name', 'Task'),
                new ListColumn('attempts', 'Attempts', format: 'number'),
                new ListColumn('lastError', 'Last error'),
                new ListColumn('updatedAt', 'Updated', format: 'datetime'),
            ],
            rowActions: $actions,
            remote: false,
            filterable: false,
            emptyText: 'No failed tasks.',
        );
    }

    private function find(string $id): Task
    {
        if (preg_match('/^[A-Za-z0-9-]+$/', $id) !== 1) {
            throw new NotFoundException();
        }
        $task = $this->tasks->find($id, $this->tenant());
        if ($task === null) {
            throw new NotFoundException();
        }

        return $task;
    }

    private function requireRetry(): void
    {
        if (!$this->ctx()->auth()->allows(Permission::TASKS_RETRY)) {
            throw new ForbiddenException();
        }
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }
}
