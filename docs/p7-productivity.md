# P7 — Standard list extraction

**Question:** do four real list surfaces justify a shared package responder
without becoming a resource framework?

**Answer:** yes for consistency and per-resource cost. The historical P5/P6
measurements remain in [p5-productivity.md](p5-productivity.md) and
[SPIKE-REPORT.md](../SPIKE-REPORT.md).

## What changed

- One `@admin/list` template and `ListResponder` replace eight resource-specific
  templates and the `/customers/grid` + `/products/grid` routes.
- Customers, Products and Invoices are remote paginated lists; failed Tasks is a
  local data-grid list with no JSON endpoint.
- Row actions are PHP declarations with real URLs and visibility predicates.
  Authorization stays in the target handlers.

## P7 measurements (`wc -l`, comments included, tests excluded)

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
is paid once; per-resource presentation templates disappear.

## Pre-0.1 simplification

The initial extraction kept a server-rendered no-JS fallback. The project then
made JavaScript-enabled browsers the supported runtime, so the fallback form,
pagination links and remote `<tbody>` rows were removed. The same four-list
measurement is now:

| Concern | P7 | After simplification |
| --- | ---: | ---: |
| App list controllers | 512 | 508 |
| Shared package classes | 241 | 240 |
| Shared package templates | 271 | 162 |
| **Total repository list code** | **1024** | **910 (-114, -11.1 %)** |

`ListQuery` and `ListPage` also lost the link/toggle helpers that only served the
fallback: 395 → 366 lines (-29), not included in the table above. Remote lists
now render only data-grid column declarations, an endpoint and optional
`data-state`; local lists still render their rows as data-grid's dataset. One
`noscript` notice in the shell replaces the degraded controls.

## Pre-0.1 convention routing

The admin demo declared every action in `modules/Admin/config.php`. Kaly's
native convention routing already expresses the same information through
controller/action URLs and HTTP verb suffixes, so the migration removed the
route table, moved controllers to `modules/Admin/src/Controller`
(`Admin\Controller`), and made navigation keys independent from route names.

| Concern (`wc -l`, comments included) | Before | After |
| --- | ---: | ---: |
| Demo admin `config.php` | 110 | 54 |
| Demo admin controllers | 1109 | 1099 |
| Package `src/` | 991 | 1033 |
| **Total measured** | **2210** | **2186 (-24, -1.1 %)** |
| External consumer config + controller | 116 | 114 |

The config shrinks by 56 lines; controllers stay roughly flat because the
detail/list split is kept for readability and Mago's method threshold. The
package grows by 42 lines for destination unions, the endpoint resolver and
navigation-key validation. The real gain is declarative: adding a page is a
controller action plus a `NavItem`, not a route-table entry. The full
controller/action table is in [architecture.md](architecture.md#routing-and-transport).

## Decision

Promote `ListResponder`, `ListColumn`, `ListAction`, `ListDefinition` and the
standard templates. Keep `ListSpec`/`ListQuery`/`ListPage`; no unnecessary
complexity was found. No `Resource`, reflection, ORM or generic action executor.
If the package must stay at absolute minimum surface, the responder can remain
demo-only; that is the recorded tradeoff.
