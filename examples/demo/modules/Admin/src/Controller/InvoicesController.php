<?php

declare(strict_types=1);

namespace Admin\Controller;

use Demo\Auth\DemoUser;
use Demo\Invoices\FakeInvoiceSource;
use Demo\Invoices\InvoiceSourceException;
use Kaly\Admin\List\ListColumn;
use Kaly\Admin\List\ListDefinition;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListResponder;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Read-only list over an external-style source. A failed upstream call becomes
 * one safe message, never the upstream payload.
 */
final class InvoicesController extends AbstractController
{
    private const string UNAVAILABLE = 'The invoice source is temporarily unavailable.';

    public function __construct(
        ServerRequestInterface $request,
        private readonly FakeInvoiceSource $invoices,
        private readonly ListResponder $lists,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $query = $this->query();
        $definition = $this->definition();

        $meta = $this->lists->meta(null, $definition->filterOptions);

        try {
            $page = $this->invoices->list($this->tenant(), $query);
        } catch (InvoiceSourceException) {
            return $this->lists->view($this->ctx(), $definition, $query, null, $meta, self::UNAVAILABLE, status: 502);
        }

        return $this->lists->view($this->ctx(), $definition, $query, $page, $meta);
    }

    public function data(): JsonResult
    {
        $query = $this->query();
        $definition = $this->definition();

        try {
            $page = $this->invoices->list($this->tenant(), $query);
        } catch (InvoiceSourceException) {
            return JsonResult::of(['error' => self::UNAVAILABLE], 502);
        }

        return $this->lists->data($definition, $page, $this->lists->meta(null, $definition->filterOptions));
    }

    private function definition(): ListDefinition
    {
        return new ListDefinition(
            nav: 'invoices',
            title: 'Invoices',
            description: 'Read-only external-style source. No edit or delete capability is exposed.',
            endpoint: [InvoicesController::class, 'data'],
            columns: [
                new ListColumn('reference', 'Reference'),
                new ListColumn('customer', 'Customer'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('amount', 'Amount'),
                new ListColumn('issuedAt', 'Issued', cellTemplate: '@admin/_list-time'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'paid', 'text' => 'Paid'],
                    ['value' => 'open', 'text' => 'Open'],
                    ['value' => 'overdue', 'text' => 'Overdue'],
                ],
            ],
            emptyText: 'No invoices match this query.',
        );
    }

    private function query(): ListQuery
    {
        return ListQuery::fromQuery($this->request->getQueryParams(), FakeInvoiceSource::listSpec());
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
