<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Customers\Customer;
use Demo\Customers\CustomerForm;
use Demo\Customers\CustomerInput;
use Demo\Customers\CustomerRepository;
use Demo\Http\ConflictException;
use Demo\I18n\Feedback;
use Kaly\Admin\AdminController;
use Kaly\Admin\AdminServices;
use Kaly\Admin\Form\FormContext;
use Kaly\Admin\List\ListAction;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListResponder;
use Kaly\Core\Feedback\Message;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Customer list, detail, edit and archive. The same query and row actions
 * drive the HTML page and the data-grid endpoint; every handler re-checks the
 * permission and scopes the lookup by tenant.
 */
final class CustomersController extends AdminController
{
    public function __construct(
        ServerRequestInterface $request,
        AdminServices $admin,
        private readonly CustomerRepository $customers,
        private readonly CustomerForm $form,
        private readonly ListResponder $lists,
    ) {
        parent::__construct($request, $admin);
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
        return $this->view('admin/customer', ['customer' => $this->find($id), 'messages' => $this->messages()]);
    }

    public function edit(string $id): View
    {
        $this->requirePermission(Permission::CustomersUpdate);

        return $this->editView($this->find($id), $this->formContext([self::class, 'edit'], [$id]));
    }

    public function editPost(string $id): View
    {
        $this->requirePermission(Permission::CustomersUpdate);
        $customer = $this->find($id);
        $result = $this->input(CustomerInput::class);

        if (!$result->isValid()) {
            return $this->editView(
                $customer,
                $this->formContext([self::class, 'edit'], [$id])->withSubmission($result),
            );
        }

        $input = $result->require();
        if (!$this->customers->update($id, $this->tenant(), $input->name, $input->email, $input->status)) {
            throw new NotFoundException();
        }

        $this->flash(Message::success(Feedback::CustomerSaved));
        $this->redirectFor([self::class, 'show'], [$id]);
    }

    public function archive(string $id): View
    {
        $this->requirePermission(Permission::CustomersUpdate);

        return $this->view('admin/customer-archive', ['customer' => $this->find($id), 'messages' => $this->messages()]);
    }

    public function archivePost(string $id): never
    {
        $this->requirePermission(Permission::CustomersUpdate);
        $customer = $this->find($id);

        if ($customer->status === 'archived') {
            throw new ConflictException($this->i18n()->translate('customers.already_archived'));
        }
        if (!$this->customers->archive($id, $this->tenant())) {
            throw new ConflictException($this->i18n()->translate('customers.archive_failed'));
        }

        $this->flash(Message::success(Feedback::CustomerArchived));
        $this->redirectFor([self::class, 'show'], [$id]);
    }

    private function editView(Customer $customer, FormContext $form): View
    {
        return $this->view(
            'admin/customer-edit',
            ['customer' => $customer, 'form' => $this->form->create($form, $customer)],
            $form->status,
        );
    }

    private function definition(): ListDefinition
    {
        $t = $this->i18n();

        return new ListDefinition(
            nav: 'customers',
            title: $t->translate('customers.title'),
            description: $t->translate('customers.lede'),
            endpoint: [self::class, 'data'],
            columns: [
                new ListColumn('id', $t->translate('common.id')),
                new ListColumn('name', $t->translate('common.name')),
                new ListColumn('email', $t->translate('common.email')),
                new ListColumn(
                    'status',
                    $t->translate('common.status'),
                    filter: 'select',
                    cellTemplate: '@admin/_list-status',
                ),
                new ListColumn('updatedAt', $t->translate('common.updated'), format: 'datetime'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'active', 'text' => $t->translate('status.active')],
                    ['value' => 'archived', 'text' => $t->translate('status.archived')],
                ],
            ],
            rowActions: [
                new ListAction(
                    name: 'view',
                    label: $t->translate('common.view'),
                    href: fn(array $row): string => $this->ctx()->urlFor([
                        self::class,
                        'show',
                    ], [
                        (string) ($row['id'] ?? ''),
                    ]),
                    default: true,
                ),
            ],
            emptyText: $t->translate('customers.empty'),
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
}
