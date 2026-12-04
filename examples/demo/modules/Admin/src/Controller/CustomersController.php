<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Customers\Customer;
use Demo\Customers\CustomerForm;
use Demo\Customers\CustomerInput;
use Demo\Customers\CustomerRepository;
use Demo\Forms\FormErrors;
use Demo\Http\ConflictException;
use Kaly\Admin\List\ListAction;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListResponder;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Core\Feedback\Flash;
use Kaly\Core\Feedback\Message;
use Kaly\Forms\FormState;
use Kaly\Http\Csrf\Csrf;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\Exception\RedirectException;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\Http\Input\InputResult;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Customer list, detail, edit and archive. The same query and row actions
 * drive the HTML page and the data-grid endpoint; every handler re-checks the
 * permission and scopes the lookup by tenant.
 */
final class CustomersController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly CustomerRepository $customers,
        private readonly CustomerForm $form,
        private readonly ListResponder $lists,
        private readonly InputMapperInterface $inputs,
        private readonly FormErrors $formErrors,
        private readonly Csrf $csrf,
        private readonly Flash $flash,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        [$query, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->view($this->ctx(), $definition, $query, $page, $this->meta($definition));
    }

    public function data(): JsonResult
    {
        [, $page] = $this->page();
        $definition = $this->definition();

        return $this->lists->data($definition, $page, $this->meta($definition));
    }

    public function show(string $id): View
    {
        return View::of('admin/customer', [
            'shell' => $this->shell,
            'customer' => $this->find($id),
            'messages' => $this->flash->consume($this->ctx()->session()),
        ]);
    }

    public function edit(string $id): View
    {
        $this->requireUpdate();
        $customer = $this->find($id);

        return View::of('admin/customer-edit', [
            'shell' => $this->shell,
            'customer' => $customer,
            'form' => $this->form->create($this->editUrl($id), $this->csrfToken(), $customer),
        ]);
    }

    public function editPost(string $id): View
    {
        $this->requireUpdate();
        $customer = $this->find($id);
        $result = $this->inputs->mapResult($this->request, CustomerInput::class);
        $token = $this->csrfToken();

        if (!$result->isValid()) {
            $state = FormState::from(
                values: [...$this->submittedValues($result, $customer), '_csrf' => $token],
                errors: $this->formErrors->fromValidation($result->validation(), $this->ctx()->locale()),
            );

            return View::of(
                'admin/customer-edit',
                [
                    'shell' => $this->shell,
                    'customer' => $customer,
                    'form' => $this->form->create($this->editUrl($id), $token, $customer, $state),
                ],
                422,
            );
        }

        $input = $result->require();

        if (!$this->customers->update($id, $this->tenant(), $input->name, $input->email, $input->status)) {
            throw new NotFoundException();
        }

        $this->flash->add($this->ctx()->session(), Message::success('Customer saved.'));
        throw new RedirectException(
            $this->ctx()->urlFor([self::class, 'show'], [$id]),
            RedirectException::OTHER_REDIRECT,
        );
    }

    public function archive(string $id): View
    {
        $this->requireUpdate();

        return View::of('admin/customer-archive', [
            'shell' => $this->shell,
            'customer' => $this->find($id),
            'messages' => $this->flash->consume($this->ctx()->session()),
        ]);
    }

    public function archivePost(string $id): never
    {
        $this->requireUpdate();
        $customer = $this->find($id);

        if ($customer->status === 'archived') {
            throw new ConflictException('This customer is already archived.');
        }
        if (!$this->customers->archive($id, $this->tenant())) {
            throw new ConflictException('This customer could not be archived.');
        }

        $this->flash->add($this->ctx()->session(), Message::success('Customer archived.'));
        throw new RedirectException(
            $this->ctx()->urlFor([self::class, 'show'], [$id]),
            RedirectException::OTHER_REDIRECT,
        );
    }

    private function definition(): ListDefinition
    {
        return new ListDefinition(
            nav: 'customers',
            title: 'Customers',
            description: 'Tenant-scoped customer list. The same query feeds the HTML state and the JSON endpoint.',
            endpoint: [self::class, 'data'],
            columns: [
                new ListColumn('id', 'ID'),
                new ListColumn('name', 'Name'),
                new ListColumn('email', 'Email'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('updatedAt', 'Updated', format: 'datetime'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'archived', 'text' => 'Archived'],
                ],
            ],
            rowActions: [
                new ListAction(
                    name: 'view',
                    label: 'View',
                    href: fn(array $row): string => $this->ctx()->urlFor([
                        self::class,
                        'show',
                    ], [
                        (string) ($row['id'] ?? ''),
                    ]),
                    default: true,
                ),
            ],
            emptyText: 'No customers match this query.',
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function meta(ListDefinition $definition): array
    {
        return $this->lists->meta($this->customers->countAll($this->tenant()), $definition->filterOptions);
    }

    /**
     * @return array{0:ListQuery,1:ListPage}
     */
    private function page(): array
    {
        $query = ListQuery::fromQuery($this->request->getQueryParams(), CustomerRepository::listSpec());
        $page = $this->customers->list($this->tenant(), $query);

        return [$query, $page];
    }

    private function find(string $id): Customer
    {
        if (preg_match('/^[A-Za-z0-9-]+$/', $id) !== 1) {
            throw new NotFoundException();
        }
        $customer = $this->customers->find($id, $this->tenant());
        if ($customer === null) {
            throw new NotFoundException();
        }

        return $customer;
    }

    private function requireUpdate(): void
    {
        if (!$this->ctx()->auth()->allows(Permission::CUSTOMERS_UPDATE)) {
            throw new ForbiddenException();
        }
    }

    private function tenant(): string
    {
        $principal = $this->ctx()->auth()->principal();

        // The guard has already authenticated; this keeps a misconfigured
        // identity from silently listing another tenant's rows.
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }

    private function editUrl(string $id): string
    {
        return $this->ctx()->urlFor([self::class, 'edit'], [$id]);
    }

    private function csrfToken(): string
    {
        return $this->csrf->token($this->ctx()->session());
    }

    /**
     * Re-render only the fields the DTO accepts, never every submitted value.
     *
     * @return array{name:string,email:string,status:string}
     */
    private function submittedValues(InputResult $result, Customer $customer): array
    {
        $values = $result->values();
        $submitted = static fn(string $key, string $default): string => is_string($values[$key] ?? null)
            ? $values[$key]
            : $default;

        return [
            'name' => $submitted('name', $customer->name),
            'email' => $submitted('email', $customer->email),
            'status' => $submitted('status', $customer->status),
        ];
    }
}
