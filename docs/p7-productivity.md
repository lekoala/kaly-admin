# P7 — Productivity consolidation: standard lists

**Question:** with four real list surfaces (Customers, Products, Invoices and
failed Tasks), does a small list responder remove enough repetition to justify a
package API, without becoming a resource framework?

**Short answer:** yes for consistency and per-resource customization, with an
important caveat: the total line count is essentially unchanged. The win is that
four different list pages now share one template and one HTML/JSON/data-grid
boundary, and a new list needs no presentation template unless it customizes a
cell.

This document supersedes the P5 list prototype decision only. The P5 and P6
measurements stay as recorded in `docs/p5-productivity.md` and `SPIKE-REPORT.md`.

## What changed

- One standard list template (`templates/list.phtml`) replaces
  `customers.phtml`, `customers-grid.phtml`, `_customers-table.phtml` and the
  same three files for Products, plus the bespoke Invoices and Tasks templates.
- `/customers/grid` and `/products/grid` are gone. The standard list is the
  enhanced list: it loads data-grid, server-renders the fallback table and can
  embed the optional initial state.
- `src/List/ListResponder` owns the HTML/JSON split, data-grid wiring, optional
  initial state, row-action decoration and page metadata. `ListColumn`,
  `ListAction` and `ListDefinition` are explicit value objects; there is no
  reflection, field discovery, ORM integration or resource class.
- Customers, Products and Invoices remain server-paginated via
  `ListQuery`/`ListPage`. Failed tasks are a local data-grid table with no JSON
  endpoint and no fake pagination service.
- Row actions are declared in PHP with real URLs and authorization decisions.
  The same actions feed the server-rendered links, data-grid's `row.$actions`
  and the JSON response.
- The no-JS fallback keeps search, filter, sort and pagination in a `noscript`
  form; with JavaScript enabled data-grid owns those controls, so there are no
  duplicate visible controls.

## Measurements

Line counts use `wc -l`, comments included, tests excluded, as in P5.

| Concern | Before P7 | After P7 |
| --- | ---: | ---: |
| List controllers (Customers, Products, Invoices, Tasks) | 392 | 512 |
| App list templates | 574 | 0 |
| **Application list code** | **966** | **512** |
| Shared package classes (`src/List/List{Column,Action,Definition,Responder}.php`) | 0 | 241 |
| Shared package templates (`list`, status/time cells) | 0 | 249 |
| **Total list code in this repository** | **966** | **1002** |

Per resource, application-owned list code drops sharply because the templates
are now shared:

| Resource | Before (controller + templates) | After (controller only) |
| --- | ---: | ---: |
| Customers | 306 | 116 |
| Products | 305 | 149 |
| Invoices | 199 | 106 |
| Failed Tasks | 156 | 141 |
| **Total app-owned** | **966** | **512** |

The shared package cost is **490 lines**. The existing `ListSpec`/`Query`/
`Page`/`Sort`/`Filter` classes are unchanged. Total repository lines are up by
36 (3.7 %). The abstraction is therefore not a line-count win at four lists; it
becomes one only when the shared template and boundary are reused by more
surfaces. The real win at four lists is that a new list has no page/table/grid
template to maintain and cannot drift from the HTML/JSON contract.

## Customization cost

A new ordinary list now needs:

```php
return new ListDefinition(
    nav: 'admin:things',
    title: 'Things',
    description: '...',
    route: 'admin:things',
    endpoint: 'admin:things:data',
    columns: [new ListColumn('id', 'ID'), new ListColumn('name', 'Name')],
    filterOptions: [...],
    rowActions: [new ListAction('view', 'View', fn(array $row): string => $this->ctx()->url('admin:things:show', ['id' => $row['id']]))],
);
```

The application still owns the repository, `ListSpec`, tenant scope,
permissions, row loading, action semantics and any custom cell template. What is
gone is the repeated page/table/grid template and the duplicated JSON endpoint
shape. A resource that needs a special cell adds one small template; a resource
that needs a completely different presentation can set `ListDefinition::$template`
or return its own `View`.

## Validation

- `composer test` green: 46 tests / 341 assertions.
- `composer catalog`: 49 documented, 46 implemented, 3 missing (`U02`, `U03`,
  `U04`), 0 unknown/duplicate/uncatalogued.
- A real Chromium run against `composer serve` confirmed: data-grid initializes
  from the state block without a first data request, sorting and the status
  filter issue one request each, row actions are present, inactive products omit
  Deactivate, and the local Tasks grid renders Retry without a JSON endpoint.
- The HTTP tests cover the server-rendered fallback, JSON/HTML parity, tenant
  scope, permissions, 502 invoice failure and the removed grid routes.

## Decision

Promote the stable, generic parts: `ListResponder`, `ListColumn`, `ListAction`,
`ListDefinition` and the standard list/cell templates. Keep `ListSpec`,
`ListQuery` and `ListPage`; the experiment did not reveal unnecessary
complexity in them, and `ListPage::toInitialState()` remains the single source of
the data-grid state.

The tradeoff is explicit: at four lists the total code is roughly neutral. If
the package must stay at its absolute minimum surface, the responder can remain
demo-only. It was promoted because four genuinely different list surfaces
validated it, it removes two routes and eight templates, and it centralizes the
progressive-enhancement contract that P8 must test in a real browser.

Not promoted: a `Resource` abstraction, generic CRUD, reflection, ORM coupling
or extension points. No third resource was added.
