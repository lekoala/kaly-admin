# Public API inventory

**Status:** candidate 0.1, unreleased. Names may still change before the
maintainer freezes the release; internal classes are not covered by this list.
The supported runtime is a modern browser with JavaScript enabled. Ordinary
admin pages use Kaly's native convention routing; explicit routes remain an
escape hatch.

## Package surface

| Symbol | Responsibility |
| --- | --- |
| `Kaly\Admin\Admin::mount()` | Install the `@admin` template namespace, shell, guard and identity middleware. It leaves the routing strategy to the application. |
| `Kaly\Admin\AdminGuard` | Deny-by-default permission check on Kaly authentication; login is a named route or controller/action destination. |
| `Kaly\Admin\Shell`, `NavItem` | Explicit navigation with stable section keys, named/controller-action destinations, optional sprite icon, optional sidebar group and optional logout destination. |
| `Kaly\Admin\Flash` | One-shot messages on `SessionInterface`. Temporary until Kaly ships a generic feedback primitive. |
| `Kaly\Admin\List\ListSpec` | Allowed sort/filter fields, operators, defaults and page bounds. Data semantics only. |
| `Kaly\Admin\List\ListQuery` | Validated data-grid query shared by HTML and JSON. |
| `Kaly\Admin\List\ListPage` | Projected rows, scoped total, JSON shape and optional data-grid initial state. |
| `Kaly\Admin\List\ListSort`, `ListFilter` | One requested sort/filter value. |
| `Kaly\Admin\List\ListColumn` | One presentation column: field, label, filter mode, optional cell template, optional data-grid `format` (`date`, `datetime`, `number`, `boolean`) and `align`. |
| `Kaly\Admin\List\ListAction` | One row action: name, label, application-resolved URL, intent, confirm, visibility predicate and optional `default` row-click action. |
| `Kaly\Admin\List\ListDefinition` | One list page's stable nav key, endpoint destination, columns, filter options, actions and local/remote mode. |
| `Kaly\Admin\List\ListResponder` | HTML/JSON/data-grid boundary and row-action decoration. |

Templates exposed as `@admin`:

- `@admin/layout` — shell: grouped sidebar, drawer below 64rem, account menu
  with theme choice and sign-out, command palette (Ctrl/⌘ K), messages
  (success → status bar, others → alerts), `noscript` notice and asset stacks.
- `@admin/list` — standard list: page header, data-grid columns, optional
  declarative state and local rows.
- `@admin/_page-header` — title, lede, optional back link and trailing actions
  (captured with `$v->start('actions')` / `$v->block('actions')`).
- `@admin/_icon` — one sprite icon (`name` from `tools/icons/icons.txt`).
- `@admin/_time` — a date or instant in the reader's locale and time zone.
- `@admin/_list-status` — default status cell.
- `@admin/_nav` — navigation partial.

CSS hooks in `admin.css` (all derived from Actual tokens): `.admin-stats` /
`.admin-stat` / `.admin-stat-label` / `.admin-stat-value` for key figures,
`.admin-narrow` for single-record reading width, and a conventional status
vocabulary that colours `td[data-value=…] .badge` and `.badge[data-value=…]`
(`active`, `paid`, `done`… success; `open`, `pending`, `queued`… warning;
`overdue`, `failed`, `error`… danger). An application maps its own words with
one rule of the same shape.

Assets are served under the `admin` namespace; the package contributes Actual
CSS and its JavaScript runtime 0.22.0, data-grid 3.12.0, a Tabler Icons 3.55.0
outline subset (MIT, rebuilt by `tools/icons/build-sprite.php`), `admin.css`
and `admin.js`. The theme choice is stored in `localStorage`
(`kaly-admin-theme`); nothing else is persisted client-side.

## Boundaries

The application owns identity, permissions, tenant scope, repositories, SQL,
transactions, routing strategy, controllers, forms, business operations, row
actions and custom cell templates. The package never discovers fields, builds
SQL, reads a domain model by reflection or executes an action. `ListAction` is
presentation metadata: its URL points at an application handler that re-checks
authorization.

Navigation keys and list `nav` values are stable section identities, not route
names. Destinations accept a named route (`string`) or a controller/action pair
(`array`). Templates use `$url('name', $params)` for named routes and
`$url->for([Controller::class, 'action'], $args)` for conventional actions;
the latter requires the upstream Kaly `UrlView::for()` addition.

Not public: `examples/`, `tools/`, `tests/` and the package's Composer
`autoload-dev`.

## Deprecation / replacement notes

- `Flash` is admin-specific while Kaly investigates a generic feedback/flash
  primitive. Once that upstream primitive is available and accepted, adopt it
  and remove `Flash` rather than maintaining two stores.
- `ListDefinition::$template` exists for an application-level override; it is
  not a second data-grid configuration API. Only the curated fields above are
  exposed.
