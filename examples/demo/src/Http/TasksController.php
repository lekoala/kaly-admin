<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Tasks\Task;
use Demo\Tasks\TaskRepository;
use Kaly\Admin\Flash;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Failed tasks and one explicit retry operation. No generic task manager.
 */
final class TasksController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly TaskRepository $tasks,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        return View::of('admin/tasks', [
            'shell' => $this->shell,
            'tasks' => $this->tasks->failedFor($this->tenant()),
            'messages' => $this->flash()->take(),
        ]);
    }

    public function confirmRetry(string $id): View
    {
        $this->requireRetry();

        return View::of('admin/task-retry', [
            'shell' => $this->shell,
            'task' => $this->find($id),
            'messages' => $this->flash()->take(),
        ]);
    }

    public function retry(string $id): never
    {
        $this->requireRetry();
        $task = $this->find($id);

        if ($task->status !== 'failed') {
            throw new ConflictException('Only a failed task can be retried.');
        }
        if (!$this->tasks->retry($id, $this->tenant())) {
            throw new ConflictException('This task could not be retried.');
        }

        $this->flash()->add('success', 'Task queued for retry.');
        $this->redirectToRoute('admin:tasks');
    }

    private function find(string $id): Task
    {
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

    private function flash(): Flash
    {
        return new Flash($this->ctx()->session());
    }
}
