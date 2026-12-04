<?php

declare(strict_types=1);

namespace Demo\Invoices;

use Kaly\Admin\List\ListPage;
use Kaly\Admin\List\ListQuery;
use Kaly\Admin\List\ListSpec;
use LogicException;

/**
 * An external-style, read-only source: fixed data in PHP instead of SQL, with
 * the same tenant scope, pagination and failure semantics a real API client
 * would need. The admin core is not involved beyond ListQuery/ListPage.
 */
final readonly class FakeInvoiceSource
{
    /**
     * @var array<string,string>
     */
    private const array SORT_KEYS = [
        'reference' => 'reference',
        'customer' => 'customer',
        'status' => 'status',
        'amount' => 'amount',
        'issuedAt' => 'issuedAt',
    ];

    /**
     * @param list<array{id:string,tenant:string,reference:string,customer:string,status:string,amount:int,issuedAt:string}> $invoices
     */
    public function __construct(
        private array $invoices,
        private bool $unavailable = false,
    ) {}

    public static function fixtures(bool $unavailable = false): self
    {
        return new self([
            [
                'id' => 'inv-1001',
                'tenant' => 'a',
                'reference' => 'INV-2026-001',
                'customer' => 'Ada Lovelace',
                'status' => 'paid',
                'amount' => 120_000,
                'issuedAt' => '2026-11-01',
            ],
            [
                'id' => 'inv-1002',
                'tenant' => 'a',
                'reference' => 'INV-2026-002',
                'customer' => 'Grace Hopper',
                'status' => 'open',
                'amount' => 45_000,
                'issuedAt' => '2026-11-08',
            ],
            [
                'id' => 'inv-1003',
                'tenant' => 'a',
                'reference' => 'INV-2026-003',
                'customer' => 'Alan Turing',
                'status' => 'overdue',
                'amount' => 9_900,
                'issuedAt' => '2026-10-20',
            ],
            [
                'id' => 'inv-2001',
                'tenant' => 'b',
                'reference' => 'INV-2026-001',
                'customer' => 'Bob Target',
                'status' => 'open',
                'amount' => 75_000,
                'issuedAt' => '2026-11-02',
            ],
            [
                'id' => 'inv-2002',
                'tenant' => 'b',
                'reference' => 'INV-2026-002',
                'customer' => 'Carol Danvers',
                'status' => 'paid',
                'amount' => 18_000,
                'issuedAt' => '2026-10-28',
            ],
        ], $unavailable);
    }

    public static function listSpec(): ListSpec
    {
        return new ListSpec(
            sortable: ['reference', 'customer', 'status', 'amount', 'issuedAt'],
            filters: ['status' => ['eq', 'neq']],
            defaultSort: 'issuedAt',
            defaultDirection: 'desc',
            defaultPageSize: 10,
            maxPageSize: 50,
        );
    }

    /**
     * Totals for the dashboard, with the same tenant scope and failure
     * semantics as list().
     *
     * @return array{open:int,overdue:int,paid:int,outstandingCents:int}
     */
    public function summary(string $tenant): array
    {
        if ($this->unavailable) {
            throw new InvoiceSourceException('Invoice upstream is unavailable');
        }

        $summary = ['open' => 0, 'overdue' => 0, 'paid' => 0, 'outstandingCents' => 0];
        foreach ($this->invoices as $invoice) {
            if ($invoice['tenant'] !== $tenant) {
                continue;
            }
            if (in_array($invoice['status'], ['open', 'overdue', 'paid'], true)) {
                $summary[$invoice['status']]++;
            }
            if ($invoice['status'] !== 'paid') {
                $summary['outstandingCents'] += $invoice['amount'];
            }
        }

        return $summary;
    }

    public function list(string $tenant, ListQuery $query): ListPage
    {
        if ($this->unavailable) {
            // Never surface the upstream payload; the controller only shows a
            // generic message.
            throw new InvoiceSourceException('Invoice upstream is unavailable');
        }

        $rows = array_values(array_filter(
            $this->invoices,
            static fn(array $invoice): bool => $invoice['tenant'] === $tenant,
        ));

        if ($query->search !== '') {
            $needle = strtolower($query->search);
            $rows = array_values(array_filter($rows, static fn(array $invoice): bool => str_contains(
                strtolower($invoice['reference'] . ' ' . $invoice['customer'] . ' ' . $invoice['status']),
                $needle,
            )));
        }

        foreach ($query->filters as $filter) {
            $value = $filter->value;
            if (!is_string($value)) {
                throw new LogicException('A scalar invoice filter needs a string value');
            }
            $rows = array_values(array_filter($rows, static fn(array $invoice): bool => $filter->operator === 'eq'
                ? $invoice['status'] === $value
                : $invoice['status'] !== $value));
        }

        usort($rows, static function (array $left, array $right) use ($query): int {
            foreach ($query->sort as $sort) {
                $key = self::SORT_KEYS[$sort->field] ?? throw new LogicException(
                    "Unmapped invoice sort '{$sort->field}'",
                );
                $comparison = $left[$key] <=> $right[$key];
                if ($comparison !== 0) {
                    return $sort->direction === 'desc' ? -$comparison : $comparison;
                }
            }

            return $left['id'] <=> $right['id'];
        });

        $total = count($rows);
        $pageRows = array_slice($rows, $query->offset(), $query->pageSize);
        $projected = array_map(static fn(array $invoice): array => [
            'id' => $invoice['id'],
            'reference' => $invoice['reference'],
            'customer' => $invoice['customer'],
            'status' => $invoice['status'],
            'amount' => number_format($invoice['amount'] / 100, 2, '.', ' ') . ' EUR',
            'issuedAt' => $invoice['issuedAt'],
        ], $pageRows);

        return new ListPage($projected, $total, $query);
    }
}
