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
| `Kaly\Admin\Shell`, `NavItem` | Explicit navigation with stable section keys, named/controller-action destinations and optional logout destination. |
| `Kaly\Admin\Flash` | One-shot messages on `SessionInterface`. Temporary until Kaly ships a generic feedback primitive. |
| `Kaly\Admin\List\ListSpec` | Allowed sort/filter fields, operators, defaults and page bounds. Data semantics only. |
| `Kaly\Admin\List\ListQuery` | Validated data-grid query shared by HTML and JSON. |
| `Kaly\Admin\List\ListPage` | Projected rows, scoped total, JSON shape and optional data-grid initial state. |
| `Kaly\Admin\List\ListSort`, `ListFilter` | One requested sort/filter value. |
| `Kaly\Admin\List\ListColumn` | One presentation column: field, label, filter mode, optional cell template. |
| `Kaly\Admin\List\ListAction` | One row action: name, label, application-resolved URL, intent, confirm, visibility predicate and optional `default` row-click action. |
| `Kaly\Admin\List\ListDefinition` | One list page's stable nav key, endpoint destination, columns, filter options, actions and local/remote mode. |
| `Kaly\Admin\List\ListResponder` | HTML/JSON/data-grid boundary and row-action decoration. |

Templates exposed as `@admin`:

- `@admin/layout` — shell, navigation, messages, `noscript` notice and asset stacks.
- `@admin/list` — standard list: data-grid columns, optional declarative state
  and local rows.
- `@admin/_list-status`, `@admin/_list-time` — default cell presentations.
- `@admin/_nav` — navigation partial.

Assets are served under the `admin` namespace; the package contributes Actual
CSS, data-grid 3.12.0 and `admin.css`.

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
