<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Http\ConflictException;
use Demo\I18n\Feedback;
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
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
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
        private readonly TranslatorInterface $translator,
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
            throw new ConflictException($this->i18n()->translate('tasks.only_failed'));
        }
        if (!$this->tasks->retry($id, $this->tenant())) {
            throw new ConflictException($this->i18n()->translate('tasks.retry_failed'));
        }

        $this->flash->add($this->ctx()->session(), Message::success(Feedback::TaskQueued));
        throw new RedirectException($this->ctx()->urlFor([self::class, 'index']), RedirectException::OTHER_REDIRECT);
    }

    private function definition(): ListDefinition
    {
        $t = $this->i18n();
        $actions = [];
        if ($this->ctx()->auth()->allows(Permission::TasksRetry)) {
            $actions[] = new ListAction(
                name: 'retry',
                label: $t->translate('tasks.retry'),
                href: fn(array $row): string => $this->ctx()->urlFor([self::class, 'retry'], [
                    (string) ($row['id'] ?? ''),
                ]),
            );
        }

        return new ListDefinition(
            nav: 'tasks',
            title: $t->translate('tasks.title'),
            description: $t->translate('tasks.lede'),
            columns: [
                new ListColumn('name', $t->translate('tasks.task')),
                new ListColumn('attempts', $t->translate('tasks.attempts'), format: 'number'),
                new ListColumn('lastError', $t->translate('tasks.last_error')),
                new ListColumn('updatedAt', $t->translate('common.updated'), format: 'datetime'),
            ],
            rowActions: $actions,
            remote: false,
            filterable: false,
            emptyText: $t->translate('tasks.empty'),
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
        if (!$this->ctx()->auth()->allows(Permission::TasksRetry)) {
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

    private function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->translator, $this->ctx()->locale());
    }
}
