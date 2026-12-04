# P7 — Standard list extraction

**Question:** do four real list surfaces justify a shared package responder
without becoming a resource framework?

**Answer:** yes for consistency and per-resource cost; total repository lines
grow by 6 %. The historical P5/P6 measurements remain in
[p5-productivity.md](p5-productivity.md) and [SPIKE-REPORT.md](../SPIKE-REPORT.md).

## What changed

- One `@admin/list` template and `ListResponder` replace eight resource-specific
  templates and the `/customers/grid` + `/products/grid` routes.
- Customers, Products and Invoices are server-paginated remote lists; failed
  Tasks is a local data-grid list with no JSON endpoint.
- Server-rendered rows and links are the no-JS fallback; `noscript` carries
  search/filter/sort/pagination. With JS, data-grid owns those controls.
- Row actions are PHP declarations with real URLs and visibility predicates.
  Authorization stays in the target handlers.

## Measurements (`wc -l`, comments included, tests excluded)

| Concern | Before | After |
| --- | ---: | ---: |
| App list controllers | 392 | 512 |
| App list templates | 574 | 0 |
| **App-owned list code** | **966** | **512** |
| Shared package classes | 0 | 241 |
| Shared package templates | 0 | 271 |
| **Total repository list code** | **966** | **1024 (+58, 6.0 %)** |

Per resource, app-owned list code drops from 306/305/199/156 lines to
116/149/106/141 for Customers/Products/Invoices/Tasks. The shared package cost
is paid once; per-resource presentation templates disappear. This is not a
line-count win at four lists, but it is a consistency and customization win.

## Decision

Promote `ListResponder`, `ListColumn`, `ListAction`, `ListDefinition` and the
standard templates. Keep `ListSpec`/`ListQuery`/`ListPage`; no unnecessary
complexity was found. No `Resource`, reflection, ORM or generic action executor.
If the package must stay at absolute minimum surface, the responder can remain
demo-only; that is the recorded tradeoff.
