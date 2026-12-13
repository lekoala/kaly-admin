# Architecture: compose, do not replace

## Ownership

| Concern | Owner |
| --- | --- |
| HTTP, DI, middleware, routing, sessions, CSRF, URL generation | Kaly |
| Templates and escaping | kaly-tpl |
| Visual vocabulary: layout, controls, menus, dialogs, status bar | Actual CSS |
| List interaction: search, sort, filters, pagination | data-grid |
| Field definitions, binding, form rendering | kaly-forms |
| Guard, shell, navigation, list query contract, standard list, feedback presentation | **kaly-admin** |
| Identity, permissions, tenant scope, controllers, SQL, transactions, business operations | Application |

```mermaid
flowchart TD
  HTTP[Page or data-grid request] --> K[Kaly routing + identity → CSRF → AdminGuard]
  K --> C[Application controller]
  C --> P[Application permission + tenant scope]
  C --> Q[Application repository or service]
  C --> F[kaly-forms]
  C --> L[ListResponder / View]
  L --> UI[@kaly-admin templates · Actual CSS · data-grid]
```

A resource is a logical set of administrable records: the application's
controllers, repository and rows. It is a concept, not a class. A custom page is
an ordinary Kaly controller that uses the shell. An action is an application
service behind a confirmation GET and a POST.

## Runtime: server-first, JavaScript required

The server owns routing, data, authorization and the HTML. The supported
browsers are modern ones with JavaScript enabled. Lists use data-grid as their
only interaction engine, and there is no PHP search/sort/pagination path. The
shell relies on Actual's runtime (flyout, drawer, dialogs, status bar) plus a
small `admin.js` (theme, command palette, date localization). Pages, forms and
navigation stay ordinary server-rendered links and forms. Accessibility,
keyboard operation, responsive layout and visible loading or failure states
are requirements. The `noscript` notice is the only no-JavaScript affordance.

## Package shape

```text
src/
  Admin.php             mount(): templates, Shell, identity → CSRF → guard
  AdminGuard.php        deny-by-default permission on Kaly authentication
  Shell.php             brand, explicit nav, optional logout destination
  NavItem.php           key, label, destination, params, icon, permission, group
  AdminController.php   optional base: view, messages, flash, redirectFor, permission, form context
  AdminServices.php     its shared services, as one dependency
  Form/
    AdminForms.php      POST form on kaly-forms: CSRF, submitted values, translated errors
    FormContext.php     request-local: translator, action, token, refused submission
  List/
    ListSpec.php        allowed sorts/filters/operators, page bounds
    ListQuery.php       validated data-grid query for HTML and JSON
    ListPage.php        projected rows, scoped total, JSON and initial state
    ListSort.php, ListFilter.php
    ListColumn.php      one column: field, label, filter, cell template, format, align
    ListAction.php      one row action: application-resolved URL, visibility, default
    ListDefinition.php  one standard list: nav key, endpoint, columns, filters, actions
    ListResponder.php   HTML / JSON / local boundary
templates/              layout, list, _page-header, _icon, _time, _nav, _list-status
lang/                   admin.en.php, admin.fr.php: the package's own interface text
assets/                 admin.css, admin.js, vendored Actual CSS, data-grid, icon sprite
```

Template ownership follows the same boundary. Templates of the application's
`Admin` module belong to its own `@admin` namespace, so controller views are
module-local (`dashboard`, `customers/edit`). Templates provided by this package
belong to `@kaly-admin` and are referenced explicitly. Inside a template,
kaly-tpl resolves names through the engine rather than relatively to the
current template, so references to another template stay namespaced.

## Routing

Ordinary admin pages use Kaly's convention routing. A module named `Admin` maps
`Admin\Controller\CustomersController::index` to `/admin/customers`, `data` to
`/admin/customers/data` and `show(string $id)` to `/admin/customers/show/{id}`.
Mutations use the HTTP verb suffix (`editPost`, `archivePost`), and bare actions
answer GET/HEAD only.

| Method | Path under the admin prefix | Role |
| --- | --- | --- |
| GET | `/` | Admin home (`IndexController::index`) |
| GET | `/{resource}` | List page |
| GET | `/{resource}/data` | data-grid endpoint |
| GET | `/{resource}/show/{id}` | Record |
| GET/POST | `/{resource}/edit/{id}` | Form / update |
| GET/POST | `/{resource}/{action}/{id}` | Confirmation / action |
| GET/POST | `/{resource}/create` | Form / create |

- `Admin::mount()` configures the admin scope, not the routing strategy. An
  application may add explicit routes for an exceptional URL or route-specific
  middleware, or call `$module->withoutConventionRouting()`.
- Navigation keys (`NavItem::$key`, `ListDefinition::$nav`) are stable section
  identities. Destinations (`NavItem::$route`, `Shell::$logoutRoute`,
  `AdminGuard::$loginRoute`, `ListDefinition::$endpoint`) are a named route
  (`string`) or a controller/action pair (`array`).
- Public controller methods are reachable, so helpers must be private. No URL
  value ever selects a class or method; the prefix is configurable, and
  templates never hard-code `/admin`.

## List contract

```text
page or data-grid request
  → ListQuery::fromQuery($request->getQueryParams(), $spec)    400 on bad input
  → application repository: tenant scope + allow-listed column mapping + bound values
  → ListPage (projected rows + scoped total)
  → ListDefinition (columns, filter options, real row-action URLs)
  → ListResponder::view / data / local
  → @kaly-admin/list + optional data-state   |   JSON {rows, total, hasMore, meta}
```

- **Query shape:** `page`, `pageSize`, `search`, `sort[i][field|direction]`,
  `filters[f][operator|value]`. Unknown keys, fields, operators and directions
  are a 400, and `pageSize` is capped. A page beyond the end is a valid empty
  page.
- **SQL stays in the repository.** The repository, not the package, maps public
  names to columns and puts the tenant in every `WHERE`, `COUNT(*)` included. No
  client string ever becomes an identifier.
- **One result, two transports.** HTML and JSON are built from the same
  `ListPage`. Q04 asserts identical ids, order and total.
- **Remote lists** render the data-grid column declarations and the endpoint.
  They can embed the same query and page as a `data-state` block, so the first
  render needs no fetch. **Local lists** render their rows once, and data-grid
  uses them as its dataset.
- **Row actions are links with real URLs.** The same `ListAction` declarations
  feed local rows, `row.$actions` in JSON and data-grid's actions column. The
  first `default: true` action is what a row click activates. The target
  handler authorizes; the responder never executes anything.

## Form and record contract

```text
GET  edit: permission → tenant-scoped lookup → FormContext → form definition → render
POST edit: CSRF → permission → tenant-scoped lookup
           → InputMapper → RequestInput DTO (allow-list) → validate
           → refused: 400 (unmapped) or 422 + field errors + the form's own submitted values
           → valid:   application service → Kaly Flash → 303
```

- The `RequestInput` DTO is both the allow-list and the business validation;
  the form definition only owns presentation. `InputResult::values()` is never
  persisted.
- Authorization is explicit in each handler: permission first (403), then a
  lookup scoped by tenant (a foreign or malformed id is a 404 and discloses
  nothing).
- Create reuses the same DTO, form and pipeline with an application create
  service. There is no generic create or delete; archive and deactivate keep the
  record.

## Action contract

An action is one confirmation GET with no side effect, plus one POST that
checks CSRF, the permission, the scoped lookup and the transition. Success is a
flash and a 303. An impossible transition is a 409 with no mutation. No action
registry, no bulk actions, no delete without retention semantics.

## Authorization

The guard answers "is this an admin user?". The handlers decide list, view,
update and named actions. Navigation, the command palette and the dashboard
shortcuts hide what a user cannot use, but every direct request is checked.
Rows, totals, record lookups and dashboard figures are scoped by tenant in SQL.

## Extension seams

1. A custom page: an ordinary controller and template on `@kaly-admin/layout`.
2. A standard list: a `ListSpec` and repository, then a `ListDefinition`
   rendered by `ListResponder`. Add a cell template only when escaped text is
   not enough.
3. Forms and actions: application services, composed with Kaly DI. A form
   definition is a shared service that takes a request-local `FormContext`.
4. Presentation: override one package template with
   `ViewEngine::prependPath('kaly-admin', $dir)`, or point one list at its own
   template with `ListDefinition::$template`. Theme through Actual tokens.

## Non-goals

No Resource/ORM/query-builder abstraction, reflection-driven CRUD, field
registry, generic action executor, event lifecycle, plugin system or admin
router. No delete without retention semantics, no mandatory Node build, no CDN,
no SPA. Add a contract only when two real use cases demand it. The
[candidates](../CONTRIBUTING.md#later-only-when-justified) are listed with
their triggers.

Lean review questions for any change:

- Can an existing dependency already do this?
- Is the abstraction required by two concrete cases, or by a real boundary
  (security, transport, ownership)?
- Is this the application's responsibility rather than the admin's?
- Would a custom controller or template solve it more simply?
- Does it work without a frontend build, and can it be tested over HTTP?
