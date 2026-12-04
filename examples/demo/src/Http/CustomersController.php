<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Customers\CustomerRepository;
use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * One read model, two transports: the plain HTML page and the data-grid JSON
 * endpoint parse the same ListQuery and call the same tenant-scoped repository.
 */
final class CustomersController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly CustomerRepository $customers,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        return $this->render('admin/customers');
    }

    /**
     * Opt-in enhancement: this page is the only one loading data-grid assets.
     */
    public function grid(): View
    {
        return $this->render('admin/customers-grid', $this->listMeta());
    }

    public function data(): JsonResult
    {
        [$query, $page] = $this->page();

        return JsonResult::of($page->toArray($this->listMeta()), headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * Metadata shared by the JSON endpoint and the grid's initial state.
     *
     * @return array<string,mixed>
     */
    private function listMeta(): array
    {
        return [
            'unfilteredTotal' => $this->customers->countAll($this->tenant()),
            'filters' => [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'archived', 'text' => 'Archived'],
                ],
            ],
        ];
    }

    /**
     * @param array<string,mixed> $meta
     */
    private function render(string $template, array $meta = []): View
    {
        [$query, $page] = $this->page();

        return View::of($template, [
            'shell' => $this->shell,
            'query' => $query,
            'page' => $page,
            'meta' => $meta,
        ]);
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
