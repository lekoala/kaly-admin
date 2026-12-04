# Contracts — implemented in the spike

**Status after P8, the JavaScript-enabled simplification and convention-first
routing:** the contracts below are the ones exercised by the demo and the tests. The package still has no
released public API; everything may change before 0.1. The original "Resource/DataSource/Action class" sketches were not
implemented and are kept here only as rejected design directions.

## What the package owns

| Contract | Purpose | Evidence |
| --- | --- | --- |
| `Admin::mount(Module, Definitions, Shell, AdminGuard, identity, path)` | Installs the template namespace, `Shell`, guard and the identity → CSRF → guard middleware chain. Leaves Kaly's routing strategy to the application. | R02, R03, R07 |
| `AdminGuard(permission, ?loginRoute)` | Anonymous → 303 login or 403; missing permission → 403. Login may be a named route or controller/action destination. | R03 |
| `Shell(brand, nav, ?logoutRoute)` + `NavItem(key, label, route, params, icon, permission)` | Explicit menu with stable section keys and duplicate-key detection. `route` is a named route or controller/action destination. | R01 |
| `ListSpec(sortable, filters, defaultSort, defaultDirection, defaultPageSize, maxPageSize)` | Per-resource allow-list of public sort/filter names and bounds. | Q02 |
| `ListQuery::fromQuery(array, ListSpec)` | Validated data-grid query for HTML and JSON; 400 on unknown/invalid input. | Q01, Q02, Q04 |
| `ListPage(rows, total, query)` | Projected rows + scoped total + `{rows,total,hasMore,meta}`. | Q04, R06 |
| `ListSort`, `ListFilter` | One requested sort/filter value. | Q01 |
| `ListColumn(field, label, ?filter, ?cellTemplate)` | One explicit list column and optional cell presentation. | P02, P05.list |
| `ListAction(name, label, href, intent, confirm, visible, default)` | One row action with an application-resolved URL, visibility predicate and optional default action for row clicks. | P02, P05.list, A02.retry |
| `ListDefinition(nav, title, description, columns, endpoint, filters, actions, template, ...)` | Application-owned description of one standard list. `nav` is a stable section key; `endpoint` is a named route or controller/action destination. `template` can point at an app override. | P02, P05.list, Q06 |
| `ListResponder::view/data/local/meta` | Shared HTML/JSON/data-grid boundary, optional state, action decoration and filter metadata. | P02, P05.list, Q06, U01.* |
| `Flash::add()` / `Flash::take()` | One-shot messages on Kaly's `SessionInterface`. | F01, P03.settings |

There is **no** `Resource`, `ResourceRegistry`, `Navigation`, `Query`,
`PageResult`, `DataSource` or generic `Action` class. `ListColumn`/`ListAction`/
`ListDefinition` describe one list; they do not create or mutate resources. A
resource is still the application's controller + actions + repository + rows;
ordinary actions use Kaly's convention routing, and the package supplies the
query, the standard list boundary and the shell.

## Routing contract

- `Admin::mount()` configures the admin scope, not the routing strategy. The
  module keeps Kaly's convention routing; an application that wants only
  explicit routes calls `$module->withoutConventionRouting()` itself.
- Ordinary admin controllers live in `<Module>\Controller` and use Kaly's
  controller/action convention. Public methods are actions; mutations use the
  HTTP verb suffix (`editPost`, `archivePost`, `retryPost`). Explicit routes
  remain available for exceptional URL layouts or route-specific middleware.
- `NavItem::$key` and `ListDefinition::$nav` are stable section identities.
  `NavItem::$route`, `Shell::$logoutRoute`, `AdminGuard::$loginRoute` and
  `ListDefinition::$endpoint` accept a named route (`string`) or a
  controller/action destination (`array`).
- Templates generate named routes with `$url('name', $params)` and
  conventional actions with `$url->for([Controller::class, 'action'], $args)`.
  Both use the locale captured for the render.

## List contract

```text
HTML GET params OR data-grid request
    -> ListQuery::fromQuery($request->getQueryParams(), $spec)   // 400 on bad input
    -> application repository: tenant scope + allowlisted mapping + parameters
    -> ListPage (projected rows + total)
    -> ListDefinition (columns, filters, real row-action URLs)
    -> ListResponder::view/data
    -> @admin/list + data-grid state OR JsonResult {rows,total,hasMore,meta}
```

- Query shape: `page`, `pageSize`, `search`, `sort[i][field|direction]`,
  `filters[f][operator|value]`. Unknown top-level keys, fields, operators and
  directions are a 400; `pageSize` is capped by the spec; a page beyond the end
  is a valid empty page.
- The repository—not the package—maps public names to SQL columns and adds the
  tenant to every `WHERE`, including the `COUNT(*)`. No client string becomes an
  identifier.
- The same `ListPage` feeds both transports; Q04 asserts equal IDs, order and
  total. `meta.unfilteredTotal` and filter options are added by the application
  for data-grid.
- Remote lists render the data-grid column declarations and script; data-grid
  loads rows from the endpoint. The page may embed the same query and page as an
  optional `data-state` block (`initialQuery`/`initialResult`), so the first
  load uses the server result instead of refetching. There is no PHP search,
  sort or pagination control path.
- Row actions are links with real URLs. The same `ListAction` declarations feed
  local row markup, `row.$actions` in the JSON response and data-grid's actions
  column. The first action marked `default: true` is also what a row click
  activates (`rowClick: "action"`); data-grid falls back to no row click when
  no default is declared. The application still authorizes the target handler;
  the responder never executes a domain operation.
- A list with no server pagination (for example failed tasks) uses
  `ListResponder::local()`: data-grid reads the server-rendered rows as its local
  dataset, with no fake JSON endpoint.

## Form and record contract

```text
GET edit:  permission -> tenant-scoped lookup -> kaly-forms -> render
POST edit: CSRF -> permission -> tenant-scoped lookup
           -> InputMapper -> RequestInput DTO (allow-list) -> validate
           -> invalid: 422 + FormErrors + safe submitted values
           -> valid: application update service -> Flash -> 303 redirect
```

- `RequestInput`/`ValidatableInput` are the schema and the business rules; the
  form definition only owns presentation. Never persist `InputResult::values()`.
- kaly-forms' missing fields are a 400 from `InputResult::status()`; form
  controllers deliberately re-render them as 422 with field errors.
- The application's repository/domain service owns the update. Admin does not
  hydrate entities, discover fields or update unknown columns.
- Record-level authorization is explicit in each handler: permission first, then
  a lookup scoped by tenant. A foreign id is a 404; a missing permission is a 403.
- The same IDs are used in detail, edit and action routes; no arbitrary class or
  method name is accepted from the URL.
- **Create** reuses the same DTO/form/input pipeline with an empty initial state
  and an application create service. Products demonstrate it (`GET` and `POST`
  `/product/create`, per-tenant unique SKU → 422 `FormError`). Create, update
  and deactivate are separate permissions in the demo. There is no generic
  create contract.

## Action contract

An action is an application service call exposed by one confirmation GET (no
side effect) and one POST (CSRF + permission + scoped lookup). The demo's
`archive`, `deactivate` and `retry` are the examples. Success is a flash + 303;
an impossible transition is a 409 with no mutation. There is no generic action
registry, no bulk action and no delete.

## Authorization

The guard answers "is this an admin user?"; resources still decide list, view,
update and named actions. Navigation hides links, but every request is checked.
Cross-tenant rows, counts and record lookups are scoped in SQL; a foreign id must
not disclose existence or data.

## Extension seams

1. Add an ordinary Kaly controller + template for a custom page.
2. For an ordinary list, declare routes/nav, a `ListSpec` + repository, and a
   `ListDefinition` with columns/filter options/row actions. Use
   `ListResponder` and the `@admin/list` template; add a custom cell template
   only when the default escaped text is not enough.
3. Use application services for forms/actions; use Kaly DI for composition.

No event lifecycle, hook catalogue, plugin manager, generic field registry or
renderer abstraction exists. Add one only when two real use cases demand it.
