# Reference application — one demo, four cases + Products (P05)

Use synthetic data only. Keep the demo runnable locally without external credentials or a frontend build. Follow the established Kaly installation/run conventions after P0. SQLite is the preferred customer fixture if PDO SQLite is available; an in-memory implementation is acceptable initially but prove update persistence across requests before claiming an end-to-end edit flow.

| Case | Expected UI | What it proves |
| --- | --- | --- |
| Customers | List, name/email/status, search, filters, sort, detail/edit, archive | Scoped data, grid, forms, explicit mutation |
| Invoices | Read-only external-style source with reference/status/amount | No ORM assumptions; API-style pagination adapter |
| Failed tasks | List, details, retry one task | Domain action without generic CRUD or kaly-tasks dependency |
| Settings | Custom page with a form | Arbitrary page using shared shell, no Resource subclass required |

## Implementation status (P4–P6a)

| Case | Demo route | Status / evidence |
| --- | --- | --- |
| Customers | `/admin/customers`, `/admin/customers/{id}`, `/edit`, `/archive`, `/data`, `/grid` | List/detail/edit/archive implemented; P02.customers, Q04, R06, F01–F05, A01–A03, R05, U01.plain, U01.grid |
| Products (P05) | `/admin/products`, `/new`, `/{id}`, `/edit`, `/{id}/deactivate`, `/data`, `/grid` | Second ordinary resource, shared create/edit, deactivate; P05.list, P05.form, P05.create, P05.permissions, P05.escape, P05.edit, P05.deactivate, P05.security; duplicate analysis in docs/p5-productivity.md |
| Invoices | `/admin/invoices`, `/admin/invoices/data` | Read-only fake, tenant-scoped, safe 502 on upstream failure; P02.invoices, P02.query, Q06 |
| Failed tasks | `/admin/tasks`, `/admin/tasks/{id}/retry` | One explicit retry action, confirmation + POST, tenant-scoped; A02.retry, A03 |
| Settings | `/admin/settings` | kaly-forms on the shared shell, validation + persistence; U05, P01.shell, P01.nav |

The four cases are covered by HTTP tests and a curl smoke run against
`composer serve`. The data-grid JavaScript path is asserted at the markup, state-block and
wire-contract level; a real browser run is still open (U02/U03).

## Fixture permissions

Use two tenants with overlapping-looking record IDs/labels and at least three principals: anonymous, restricted reader for tenant A, editor/operator for tenant A. Include a tenant B record that must never appear in A's list, total, details or actions. For invoices, use a fake remote adapter with explicit tenant scope and deterministic results; for tasks, retry records an observable state change or event. Never use real patient, billing or production task data. A demo-only login or injected test identity must be clearly separated from reusable package code.

## Demo walkthrough

1. Open admin as an editor: navigation, customers, filters and paging; change sort and follow a record link.
2. Edit one customer, submit an invalid value, correct it and save; verify state after redirect.
3. Archive the customer via a separate POST action. Verify its new state and list update.
4. Open invoices: inspect read-only data, no implicit edit or delete capability.
5. Retry a failed task with a confirmation and observe status change.
6. Save a setting using the same form tooling as a normal application page.
7. Repeat relevant paths as a reader, then try direct POSTs, another tenant's ID and malformed grid queries. Demonstrate denial with no mutation or leakage.
8. Disable JS and repeat the basic customer workflow. Enable JS and verify enhancement; document any intentionally unavailable enhanced convenience.

## UI constraints

Use Actual CSS existing app-shell/sidebar/nav/table/form patterns, Tabler icons if already used in the ecosystem, ordinary links and form buttons. No custom visual identity needed. Keep the header useful rather than decorative; no dashboard metrics unless supplied by the demo. Check a narrow viewport, keyboard navigation, focus visibility, empty state and errors. The goal is a real usable demo, not a pixel-perfect mockup.
