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
use Kaly\I18n\LocalizedTranslator;
use Kaly\I18n\TranslatorInterface;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Read-only list over an external-style source. A failed upstream call becomes
 * one safe message, never the upstream payload.
 */
final class InvoicesController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly FakeInvoiceSource $invoices,
        private readonly ListResponder $lists,
        private readonly TranslatorInterface $translator,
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
            return $this->lists->view(
                $this->ctx(),
                $definition,
                $query,
                null,
                $meta,
                $this->i18n()->translate('invoices.unavailable'),
                status: 502,
            );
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
            return JsonResult::of(['error' => $this->i18n()->translate('invoices.unavailable')], 502);
        }

        return $this->lists->data($definition, $page, $this->lists->meta(null, $definition->filterOptions));
    }

    private function definition(): ListDefinition
    {
        $t = $this->i18n();

        return new ListDefinition(
            nav: 'invoices',
            title: $t->translate('invoices.title'),
            description: $t->translate('invoices.lede'),
            endpoint: [InvoicesController::class, 'data'],
            columns: [
                new ListColumn('reference', $t->translate('invoices.reference')),
                new ListColumn('customer', $t->translate('invoices.customer')),
                new ListColumn(
                    'status',
                    $t->translate('common.status'),
                    filter: 'select',
                    cellTemplate: '@admin/_list-status',
                ),
                new ListColumn('amount', $t->translate('invoices.amount'), align: 'end'),
                new ListColumn('issuedAt', $t->translate('invoices.issued'), format: 'date'),
            ],
            filterOptions: [
                'status' => [
                    ['value' => 'paid', 'text' => $t->translate('status.paid')],
                    ['value' => 'open', 'text' => $t->translate('status.open')],
                    ['value' => 'overdue', 'text' => $t->translate('status.overdue')],
                ],
            ],
            emptyText: $t->translate('invoices.empty'),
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

    private function i18n(): LocalizedTranslator
    {
        return new LocalizedTranslator($this->translator, $this->ctx()->locale());
    }
}
