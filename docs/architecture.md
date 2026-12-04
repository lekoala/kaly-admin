# Architecture — compose, do not replace

## Ownership

| Concern | Owner |
| --- | --- |
| HTTP, DI, middleware, response, session integration | Kaly / application |
| Principal, permissions, tenant scope | Application |
| Form schema, binding, field rendering | kaly-forms |
| Layout, controls, responsive shell | Actual CSS |
| Enhanced data table | data-grid |
| Templates and escaping | Existing Kaly template integration |
| Guard, navigation, list query contract, flash, HTTP orchestration | kaly-admin |
| Routing strategy, controllers, SQL, tenant scope, persistence, transactions, side effects | Application |

```mermaid
flowchart TD
  HTTP[HTML or grid request] --> K[Kaly routing and middleware]
  K --> A[Admin handler]
  A --> P[Application access policy]
  A --> Q[Application query or domain service]
  A --> F[kaly-forms]
  A --> V[Template / grid response mapping]
  V --> UI[Actual CSS and data-grid]
```

A resource is a logical set of administrable records, not necessarily a model. A custom page is a normal Kaly handler using the shared shell. An action is a named operation bound to an application service. These are concepts, not a requirement for three class hierarchies.

## Runtime: server-first, JavaScript-enabled

Kaly Admin targets modern browsers with JavaScript enabled. Server-first means
the server owns routing, data, authorization and the primary HTML; it does not
mean the interface must work with JavaScript disabled. Enhanced lists use
data-grid as their only presentation and interaction engine. The package does
not ship a second, PHP-only list control path. Ordinary pages, forms and
navigation stay server-rendered. Accessibility, keyboard operation, responsive
layout and visible loading/failure states remain requirements; the
`noscript` notice in the shell is the only no-JavaScript affordance.

## Implemented package shape (P8)

```text
src/
  Admin.php             # mount(): templates, Shell, guard, identity -> CSRF -> guard
  AdminGuard.php        # deny-by-default permission on Kaly Authentication
  Shell.php             # brand + explicit nav + optional logout destination
  NavItem.php           # stable key, label, route/action destination, params, icon, permission, group
  Flash.php             # one-shot messages on SessionInterface
  List/
    ListSpec.php        # allowed sorts/filters/operators, page bounds
    ListQuery.php       # validated data-grid query for HTML and JSON
    ListPage.php        # projected rows + scoped total + grid response
    ListSort.php
    ListFilter.php
    ListColumn.php      # explicit column/display declaration (+ data-grid format/align)
    ListAction.php      # row action with application-resolved URL and default row click
    ListDefinition.php  # one standard list: nav key, endpoint, columns/filters/actions
    ListResponder.php   # HTML/JSON/data-grid boundary
templates/
  layout.phtml          # sidebar shell, drawer, account menu, palette, status bar
  list.phtml            # standard list, local rows or remote state
  _page-header.phtml    # title, lede, back link, actions
  _icon.phtml           # sprite icon
  _time.phtml           # localized <time>
  _list-status.phtml
  _nav.phtml            # grouped navigation
assets/
  admin.css             # shell composition + admin patterns on Actual tokens
  admin.js              # theme, palette, status-bar flash, drawer close
  vendor/actual-css/0.22.0/   # CSS + JS runtime
  vendor/data-grid/3.12.0/
  vendor/tabler-icons/3.55.0/ # outline subset sprite (tools/icons)
examples/demo/          # one runnable app: routes, SQL, forms, actions
tests/                  # HTTP integration + package parser tests
```

The sketches for a `Resource`, `ResourceRegistry`, `Navigation`, `Query`,
`PageResult` and `Action` class hierarchy were **not** implemented: routes, SQL
and business operations stay in the application. The package list layer is a
validated query/page contract plus one standard presentation boundary; it does
not discover fields, build SQL or execute actions. No generic repository, query
builder, field registry or transport-neutral command bus exists. Custom cell
templates are app-owned. See `examples/demo/src/Customers`, `Tasks`, `Settings`
and `docs/p7-productivity.md`.

## Routing and transport

Ordinary admin pages use Kaly's native convention routing. A module named
`Admin` maps `Admin\Controller\CustomersController::index` to
`/admin/customers`, `data` to `/admin/customers/data`, and `show(string $id)`
to `/admin/customers/show/{id}`. Mutations carry the HTTP verb suffix:
`editPost`, `archivePost`, `deactivatePost`, `retryPost`. Bare actions answer
GET/HEAD only.

| Method | Path relative to configured admin prefix | Role |
| --- | --- | --- |
| GET | `/` | Module index (`IndexController::index`) |
| GET | `/{resource}` | HTML list |
| GET | `/{resource}/data` | Internal grid endpoint |
| GET | `/{resource}/show/{id}` | Record detail |
| GET/POST | `/{resource}/edit/{id}` | Edit form / update |
| GET/POST | `/{resource}/archive/{id}` | Confirmation / explicit action |
| GET/POST | `/{resource}/create` | Create form / create |

`Admin::mount()` does not choose the routing strategy. An application may keep
explicit routes with `$module->routes(...)`, or opt out of convention routing
with `$module->withoutConventionRouting()`. Explicit routing takes ownership of
an action: Kaly then neither resolves nor generates its conventional URL.

Public controller methods are reachable actions; helpers must be private or
protected. Identifier validation, permission checks and tenant scoping stay in
the handlers and repositories. No destructive GET, no arbitrary class/method
resolution from a URL. Support configurable prefix and safe ID encoding; no
hardcoded `/admin` in templates.

HTML and internal JSON share one validated query and access boundary. JSON is a grid transport, not a general-purpose admin API. Do not design a transport-neutral command bus just for a possible MCP adapter. When future transports arrive, they should call the same application services/policies and receive their own authentication/authorization boundary.

## Presentation

Start with Actual CSS's existing admin/app-shell recipes and current class names; no new design system. Navigation, page title, breadcrumbs where useful, toolbar, content and feedback. Keep custom pages unrestricted. Use the installed template engine's normal override mechanism if available; expose only a small documented set of slots. Use ordinary anchors and forms for navigation and mutations. Lists have one canonical query and one active UI controller: data-grid. Do not maintain a parallel PHP search/sort/pagination path.

Ship or reference version-matched upstream distribution assets according to ecosystem conventions; document license/notice obligations and explicit version updates. No mandatory external CDN, automatic production download, or Node pipeline for adopters. No inline arbitrary JavaScript from resource definitions. If a minimal bridge is required, keep it localized and compatible with the project's CSP strategy.

## Lean review questions

- Can an existing dependency already do this?
- Is this abstraction required by at least two concrete cases, or by a necessary boundary (security, transport, ownership)?
- Is this an application responsibility rather than admin behavior?
- Can a custom controller or template solve it more simply?
- Does it work without a frontend build, and can it be tested through ordinary HTTP?
