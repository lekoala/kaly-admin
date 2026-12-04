<?php

declare(strict_types=1);

namespace Demo\Http;

use Demo\Auth\DemoUser;
use Demo\Products\ProductRepository;
use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\Shell;
use Kaly\Core\AbstractController;
use Kaly\Http\Exception\ForbiddenException;
use Kaly\Http\JsonResult;
use Kaly\View\View;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Product list transports, deliberately mirroring CustomersController.
 */
final class ProductsController extends AbstractController
{
    public function __construct(
        ServerRequestInterface $request,
        private readonly Shell $shell,
        private readonly ProductRepository $products,
    ) {
        parent::__construct($request);
    }

    public function index(): View
    {
        return $this->render('admin/products');
    }

    public function grid(): View
    {
        return $this->render('admin/products-grid', $this->listMeta());
    }

    public function data(): JsonResult
    {
        [$query, $page] = $this->page();

        return JsonResult::of($page->toArray($this->listMeta()), headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * @return array<string,mixed>
     */
    private function listMeta(): array
    {
        return [
            'unfilteredTotal' => $this->products->countAll($this->tenant()),
            'filters' => [
                'status' => [
                    ['value' => 'active', 'text' => 'Active'],
                    ['value' => 'inactive', 'text' => 'Inactive'],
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
        $query = ListQuery::fromQuery($this->request->getQueryParams(), ProductRepository::listSpec());
        $page = $this->products->list($this->tenant(), $query);

        return [$query, $page];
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
