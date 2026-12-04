# P5 — Productivity exercise: Products vs Customers

> **P7 follow-up:** the list responder was prototyped on four list surfaces and
> promoted; see [p7-productivity.md](p7-productivity.md). The no-JS fallback
> mentioned below was later removed before 0.1, and the explicit route table was
> replaced by Kaly's convention routing. The P5 measurements and URL examples
> below are kept as the historical baseline and are not rewritten.

**Question:** with a second, deliberately ordinary resource, what does it cost
a developer to administer a new resource, and does that justify another package
primitive?

**Short answer:** the second resource still fits the existing primitives (no
`Resource` class, `src/` unchanged), but the **list layer** is now a credible
productivity target (~236/242 lines per resource, 98 % similar controllers).
A list responder and standard templates are worth prototyping **after** the
upcoming data-grid SSR work (the kaly-tpl template fallback landed in 0.7.0);
adding them now would likely generalize workarounds that are about to change.
No third resource for now.

## What Products adds

`/admin/products` is a normal application resource:

- search (SKU/name), status filter, SKU filter, six sortable columns, GET
  pagination;
- HTML page and `/products/data` JSON from the same `ListQuery`;
- one shared `ProductForm` for create and edit;
- detail page;
- `deactivate` confirmation (GET, no side effect) + POST, second attempt 409;
- nav entry; **separate** `products.create`, `products.update`,
  `products.deactivate` permissions; tenant-scoped records;
- opt-in `/products/grid` fallback, same as Customers.

Create is app-owned (`GET /products/new`, `POST /products`), with a per-tenant
unique SKU enforced by SQLite.

## Absolute code budget

Line counts at P5 (`wc -l`; comments included, tests excluded). Categories are
deliberate: **domain/input** is the application's irreducible business logic,
**forms** belong to kaly-forms definitions, **orchestration** is HTTP wiring, and
**presentation** is templates.

| Concern | Customers | Products | Category |
| --- | ---: | ---: | --- |
| Entity + input DTO + repository (+ duplicate exception) | 341 | 392 | domain/input |
| Form definition | 56 | 50 | kaly-forms presentation |
| List controller | 97 | 90 | list orchestration |
| List page + table template | 139 | 152 | list presentation |
| Record controller | 187 | 260 | record orchestration |
| Detail/edit/action templates | 116 | 127 | record presentation |
| Grid page (optional enhancement) | 53 | 48 | optional |
| Routes + nav registration | 23 | 25 | registration |
| **Total** | **1012** | **1144** | |

Share of a resource:

| Concern | Customers | Products |
| --- | ---: | ---: |
| Domain/input | 34 % | 34 % |
| Form definition | 6 % | 4 % |
| **List (controller + page/table)** | **23 %** | **21 %** |
| Record (controller + detail/action templates) | 30 % | 34 % |
| Grid enhancement | 5 % | 4 % |
| Routes/nav | 2 % | 2 % |

Products costs 132 lines more than Customers (1144 vs 1012). That extra code is
create, duplicate-SKU validation, extra permissions and the SKU filter — real
business/contract work, not accidental duplication.

### Duplication measure (secondary)

Method: strip comments/imports/blank lines; replace resource nouns, field names
and action names; compare non-blank lines with `difflib.SequenceMatcher`.

| Layer | Customers | Products | Similarity |
| --- | ---: | ---: | ---: |
| List controller (`*sController`) | 58 | 58 | 98 % |
| Record controller (`*Controller`) | 129 | 188 | 62 % |
| Data access (`*Repository`) | 203 | 223 | 73 % |
| Input DTO (`*Input`) | 18 | 19 | 76 % |
| Form definition (`*Form`) | 39 | 33 | 67 % |
| List/table/detail/action templates | 139 | 153 | 86 % |
| **Controller orchestration** | **187** | **246** | **65 %** |
| **All compared code** | **586** | **674** | **75 %** |

Similarity is an indicator, not a decision rule. Five duplicated lines at 100 %
are fine; a 100-line block at 60 % can still be a useful abstraction. The
decision below uses absolute lines and ownership, not the 80 % threshold.

## The list layer is the real target

A standard list currently costs ~236–242 lines (list controller + page/table
template), about 21–23 % of a resource, and the controllers are 98 % identical.
A small composition helper could keep all decisions explicit and remove only the
repetitive orchestration:

```php
public function index(ServerRequestInterface $request): View
{
    $tenant = $this->access->requireTenant($request);
    $this->access->requirePermission('products.view');

    return $this->lists->render(
        request: $request,
        spec: ProductRepository::listSpec(),
        load: fn (ListQuery $query) => $this->products->search($tenant, $query),
        template: '@admin/list', // or an app template
    );
}
```

What stays explicit: tenant, permission, data source, template, JSON metadata.
What could be shared: query parsing/validation, page bounds, view-model data
(query, page, pages), no-data state, sort/pagination URL building, and the
HTML/JSON split. The helper is opt-in: a resource can always return a custom
`View` or `JsonResult` directly.

The presentation side is the larger lever. A standard list should need **no
resource-specific template** unless cells/actions are customized:

```text
kaly-admin/templates/
  layout.phtml
  list.phtml          # heading, search/filter form, table, pagination
  table.phtml         # columns + rows, cell/action slots
  pagination.phtml
  confirmation.phtml

application/templates/
  products/detail.phtml
  products/form.phtml
  customers/detail.phtml
```

A generic table could expose per-column cell rendering and an actions slot; a
resource with special cells overrides only those. This is the SilverStripe
ModelAdmin productivity idea without a model layer: the app still owns the
repository, query, permissions and HTML escape hatch.

**Decision: do not implement the responder/templates in P5.** The upcoming
kaly-tpl per-file fallback and data-grid SSR initialization should change both
the template override mechanics and the need to duplicate fallback markup.
Building the abstraction now risks baking in current workarounds. Keep the
sketch above and revisit after those upstream changes land. Invoices and failed
tasks are the next real list implementations to test whether the helper is
generic (one external source, one operation-heavy list) without adding a third
resource.

*Update 2026-12-04:* kaly-tpl 0.7.0 shipped ordered per-namespace paths
(`prependPath()` / `appendPath()`), and data-grid 3.12.0 shipped the
`data-state` block (`initialQuery`/`initialResult`). Both blockers are gone:
the enhanced grid now starts from the server-rendered query and rows. The
`ListResponder` prototype is unblocked.

## Three levels (target for 0.1)

| Level | What the application writes | Status |
| --- | --- | --- |
| 1. Custom page | Controller + template; package supplies shell/nav/assets | Works (Dashboard, Settings) |
| 2. Standard list | Source/repository, `ListSpec`, permissions; package could orchestrate query + standard rendering | Works manually; helper/template prototype deferred |
| 3. Managed resource | Declaration of list/detail/form/actions in one definition | **Not for 0.1**; revisit only with real demand |

## Products contract checks

| Point | Status / evidence |
| --- | --- |
| SKU uniqueness | `UNIQUE (tenant, sku)` in SQLite; the repository also catches the DB unique violation and raises `DuplicateSkuException`. Duplicate create/edit tests now exercise the constraint path, not a pre-check. |
| Concurrent creation | A losing insert/update hits the same unique-constraint catch and becomes a 422 form error on `sku`; no true concurrency stress test (single-process test kernel), but there is no check-then-insert-only path. |
| Permissions | Separate `products.create`, `products.update`, `products.deactivate`; `nina` has only create and can create but is 403 on edit/deactivate. |
| Price | Persisted as integer `price_cents`; DTO is `int $priceCents`; only display divides for formatting. `jsonInt(..., 'priceCents')` asserts persistence. |
| Tenant isolation | Tenant comes from the authenticated principal, never the DTO; a submitted `tenant=b` on create is ignored and Bob cannot see the row. Cross-tenant detail/update/deactivate → 404. |
| Deactivation | One conditional `UPDATE ... WHERE status != 'inactive'`; a second POST is 409 and cannot double-deactivate. |
| CSRF | Kaly middleware on the module; create/update/deactivate without a token → 403, alongside archive/retry/settings coverage. |

## Decision

- Keep the current package contracts; no `Resource` class. `src/` did not change
  for P5.
- **List responder + standard templates: design captured, next prototype.**
  kaly-tpl fallback (0.7.0) and data-grid SSR (3.12.0) both landed. It remains
  the strongest productivity candidate (98 % controller duplication, ~236–242
  app lines per resource), not a speculative CRUD framework.
- Create stays app-owned and demonstrated; delete stays absent.
- No third resource. Invoices and failed tasks are enough to validate the list
  helper later. Suspend new features until the upstream work is integrated.
