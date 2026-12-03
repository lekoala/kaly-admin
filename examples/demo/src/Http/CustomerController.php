<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Auth\Permission;
use Demo\Customers\Customer;
use Demo\Customers\CustomerForm;
use Demo\Customers\CustomerInput;
use Demo\Customers\CustomerRepository;
use Demo\Forms\FormErrors;
use Kaly\Admin\Flash;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Forms\FormState;
use Kaly\Http\Csrf\Csrf;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\Exception\NotFoundException;
use Kaly\Http\Input\InputMapperInterface;
use Kaly\Http\Input\InputResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Customer detail, edit and archive. Every handler re-checks the permission
 * and scopes the lookup by tenant; a direct request is denied, not just the
 * button.
 */
final class CustomerController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly CustomerRepository $customers,
        private readonly CustomerForm $form,
        private readonly InputMapperInterface $inputs,
        private readonly FormErrors $formErrors,
        private readonly Csrf $csrf,
    ) {
        parent::__construct($request);
    }

    public function show(string $id): View
    {
        return View::of('admin/customer', [
            'shell' => $this->shell,
            'customer' => $this->find($id),
            'messages' => $this->flash()->take(),
        ]);
    }

    public function edit(string $id): View
    {
        $this->requireUpdate();
        $customer = $this->find($id);

        return View::of('admin/customer-edit', [
            'shell' => $this->shell,
            'customer' => $customer,
            'form' => $this->form->create($this->updateUrl($id), $this->csrfToken(), $customer),
        ]);
    }

    public function update(string $id): View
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
                    'form' => $this->form->create($this->updateUrl($id), $token, $customer, $state),
                ],
                422,
            );
        }

        /** @var CustomerInput $input */
        $input = $result->require();

        if (!$this->customers->update($id, $this->tenant(), $input->name, $input->email, $input->status)) {
            throw new NotFoundException();
        }

        $this->flash()->add('success', 'Customer saved.');
        $this->redirectToRoute('admin:customers:show', ['id' => $id]);
    }

    public function confirmArchive(string $id): View
    {
        $this->requireUpdate();

        return View::of('admin/customer-archive', [
            'shell' => $this->shell,
            'customer' => $this->find($id),
            'messages' => $this->flash()->take(),
        ]);
    }

    public function archive(string $id): never
    {
        $this->requireUpdate();
        $customer = $this->find($id);

        if ($customer->status === 'archived') {
            throw new ConflictException('This customer is already archived.');
        }
        if (!$this->customers->archive($id, $this->tenant())) {
            throw new ConflictException('This customer could not be archived.');
        }

        $this->flash()->add('success', 'Customer archived.');
        $this->redirectToRoute('admin:customers:show', ['id' => $id]);
    }

    private function find(string $id): Customer
    {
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
        if (!$principal instanceof DemoUser) {
            throw new ForbiddenException();
        }

        return $principal->tenant;
    }

    private function updateUrl(string $id): string
    {
        return $this->ctx()->url('admin:customers:update', ['id' => $id]);
    }

    private function csrfToken(): string
    {
        return $this->csrf->token($this->ctx()->session());
    }

    private function flash(): Flash
    {
        return new Flash($this->ctx()->session());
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
