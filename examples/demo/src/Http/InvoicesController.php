<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Invoices\FakeInvoiceSource;
use Demo\Invoices\InvoiceSourceException;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\Shell;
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
        private readonly Shell $shell,
        private readonly FakeInvoiceSource $invoices,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        $query = $this->query();
        try {
            $page = $this->invoices->list($this->tenant(), $query);
        } catch (InvoiceSourceException) {
            return View::of(
                'admin/invoices',
                [
                    'shell' => $this->shell,
                    'query' => $query,
                    'page' => null,
                    'error' => self::UNAVAILABLE,
                ],
                502,
            );
        }

        return View::of('admin/invoices', [
            'shell' => $this->shell,
            'query' => $query,
            'page' => $page,
            'error' => null,
        ]);
    }

    public function data(): JsonResult
    {
        $query = $this->query();
        try {
            $page = $this->invoices->list($this->tenant(), $query);
        } catch (InvoiceSourceException) {
            return JsonResult::of(['error' => self::UNAVAILABLE], 502);
        }

        return JsonResult::of($page->toArray(), headers: ['Cache-Control' => 'no-store']);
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
