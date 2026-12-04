# Reference application — one demo, four cases + Products

Use synthetic data only. Keep the demo runnable locally without external credentials or a frontend build. Follow the established Kaly installation/run conventions after P0. SQLite is the preferred customer fixture if PDO SQLite is available; an in-memory implementation is acceptable initially but prove update persistence across requests before claiming an end-to-end edit flow.

| Case | Expected UI | What it proves |
| --- | --- | --- |
| Customers | List, name/email/status, search, filters, sort, detail/edit, archive | Scoped data, grid, forms, explicit mutation |
| Invoices | Read-only external-style source with reference/status/amount | No ORM assumptions; API-style pagination adapter |
| Failed tasks | List, details, retry one task | Domain action without generic CRUD or kaly-tasks dependency |
| Settings | Custom page with a form | Arbitrary page using shared shell, no Resource subclass required |

## Implementation status (P8)

| Case | Demo route | Status / evidence |
| --- | --- | --- |
| Customers | `/admin/customers`, `/data`, `/show/{id}`, `/edit/{id}`, `/archive/{id}` | List/detail/edit/archive implemented; P02.customers, Q04, R06, F01–F05, A01–A03, R05, U01.script, U01.grid |
| Products | `/admin/products`, `/data`; `/admin/product/create`, `/show/{id}`, `/edit/{id}`, `/deactivate/{id}` | Second ordinary resource, shared create/edit, deactivate; P05.list, P05.escape, F06.shared, A05.create, A06.edit, A07.deactivate, R08.permissions, R09.security; duplicate analysis in docs/p5-productivity.md |
| Invoices | `/admin/invoices`, `/admin/invoices/data` | Read-only fake, tenant-scoped, safe 502 on upstream failure; P02.invoices, Q07.source, Q06 |
| Failed tasks | `/admin/tasks`, `/admin/tasks/retry/{id}` | One explicit retry action, confirmation + POST, tenant-scoped; A02.retry, A03 |
| Settings | `/admin/settings` | kaly-forms on the shared shell, validation + persistence; P03.settings, P01.shell, P01.nav |

The admin controllers live in `examples/demo/modules/Admin/src/Controller` under
`Admin\Controller`; `modules/Admin/config.php` declares the shell, guard and
identity middleware but no route table. Mutations use HTTP verb suffixes, and
navigation keys (`customers`, `products`, …) are independent from route names.
The four cases are covered by HTTP tests, a cold-install/consumer check and the
dev-only Playwright harness (`tools/browser`). U02/U03 remain browser-harness
evidence rather than PHP catalog definitions.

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
8. With JavaScript enabled, verify grid loading, sorting, filtering, pagination, row actions, the narrow viewport and keyboard focus. JavaScript-disabled operation is a non-goal; the shell only shows its notice.

## UI constraints

Use Actual CSS existing app-shell/sidebar/nav/table/form patterns, Tabler icons if already used in the ecosystem, ordinary links and form buttons. No custom visual identity needed. Keep the header useful rather than decorative; no dashboard metrics unless supplied by the demo. Check a narrow viewport, keyboard navigation, focus visibility, empty state and errors. The goal is a real usable demo, not a pixel-perfect mockup.
