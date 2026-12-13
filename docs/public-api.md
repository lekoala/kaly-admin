# Public API inventory

**Status:** candidate 0.1, unreleased. Names may still change before the
maintainer freezes the release; internal classes are not covered by this list.
The supported runtime is a modern browser with JavaScript enabled. Ordinary
admin pages use Kaly's native convention routing; explicit routes remain an
escape hatch.

## Package surface

| Symbol | Responsibility |
| --- | --- |
| `Kaly\Admin\Admin::mount()` | Install the `@kaly-admin` template namespace, the `admin` catalogs, shell, guard and identity middleware. It leaves the routing strategy to the application. |
| `Kaly\Admin\Admin::langDir()` | Directory of the package catalogs (`admin.en.php`, `admin.fr.php`), for applications that use another translation engine. |
| `Kaly\Admin\AdminGuard` | Deny-by-default permission check on Kaly authentication (a string or backed enum, as Kaly accepts); login is a named route or controller/action destination. |
| `Kaly\Admin\Shell`, `NavItem` | Explicit navigation with stable section keys, named/controller-action destinations, optional sprite icon, optional sidebar group and optional logout destination. A nav label or group is a string (literal) or a `TranslationKey`, resolved in the request locale. |
| `Kaly\Admin\AdminController` | Optional base controller over Kaly's `AbstractController`: protected `view()` (adds the shell), `messages()`, `flash()`, `redirectFor()` (303), `requirePermission()`, `i18n()`, `input()` and `formContext()`. No business rule. |
| `Kaly\Admin\AdminServices` | The shared services `AdminController` takes as its one dependency (shell, flash, forms, input mapper, translator). |
| `Kaly\Admin\Form\AdminForms` | Stateless builder of admin POST forms on kaly-forms: CSRF field and token, default submit label, refused values limited to the form's fields and kept as sent, declared `absent` values for fields a browser omits, violations translated with Kaly's `ViolationMessageResolver`. `context()` builds a `FormContext` from an `HttpContext`. |
| `Kaly\Admin\Form\FormContext` | Request-local form input: translator, submission URL, session CSRF token and, after `withSubmission($result, ...$errors)`, the refused values, violations, extra errors and status (400 unmapped, 422 refused). |
| `Kaly\Admin\List\ListSpec` | Allowed sort/filter fields, operators, defaults and page bounds. Data semantics only. |
| `Kaly\Admin\List\ListQuery` | Validated data-grid query shared by HTML and JSON. |
| `Kaly\Admin\List\ListPage` | Projected rows, scoped total, JSON shape and optional data-grid initial state. |
| `Kaly\Admin\List\ListSort`, `ListFilter` | One requested sort/filter value. |
| `Kaly\Admin\List\ListColumn` | One presentation column: field, label, filter mode, optional cell template, optional data-grid `format` (`date`, `datetime`, `number`, `boolean`) and `align`. |
| `Kaly\Admin\List\ListAction` | One row action: name, label, application-resolved URL, intent, confirm, visibility predicate and optional `default` row-click action. |
| `Kaly\Admin\List\ListDefinition` | One list page's stable nav key, endpoint destination, columns, filter options, actions and local/remote mode. Its labels are display text the application has already translated; `emptyText` defaults to the catalog. |
| `Kaly\Admin\List\ListResponder` | HTML/JSON/data-grid boundary and row-action decoration. |

The `admin` catalog keys (`lang/admin.en.php`) are part of the template
contract: an application changes a wording or adds a language by registering
its own `admin.<locale>.php` after the package path (later paths win key by
key).

Templates exposed as `@kaly-admin`:

- `@kaly-admin/layout` — shell: grouped sidebar, drawer below 64rem, account menu
  with theme choice and sign-out, command palette (Ctrl/⌘ K), `messages`, a
  `list<Kaly\Core\Feedback\Message>` (success → status bar, error → `danger`
  alert, warning → `warning` alert, info → plain alert), `noscript` notice and asset stacks.
- `@kaly-admin/list` — standard list: page header, data-grid columns, optional
  declarative state and local rows.
- `@kaly-admin/_page-header` — title, lede, optional back link and trailing actions
  (captured with `$v->start('actions')` / `$v->block('actions')`).
- `@kaly-admin/_icon` — one sprite icon (`name` from `tools/icons/icons.txt`).
- `@kaly-admin/_time` — a date or instant in the reader's locale and time zone.
- `@kaly-admin/_list-status` — default status cell.
- `@kaly-admin/_nav` — navigation partial.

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
transactions, routing strategy, controllers, form definitions, business operations, row
actions and custom cell templates. The package never discovers fields, builds
SQL, reads a domain model by reflection or executes an action. `ListAction` is
presentation metadata: its URL points at an application handler that re-checks
authorization.

Navigation keys and list `nav` values are stable section identities, not route
names. Destinations accept a named route (`string`) or a controller/action pair
(`array`). Templates use `$url('name', $params)` for named routes and
`$url->for([Controller::class, 'action'], $args)` for conventional actions
(Kaly 0.20).

Not public: `examples/`, `tools/`, `tests/` and the package's Composer
`autoload-dev`.

## Deprecation / replacement notes

- Page feedback uses Kaly's `Kaly\Core\Feedback` (`Message`, `Flash`), which
  Kaly marks experimental. The package only renders `Message` values; it keeps
  no store of its own.
- `ListDefinition::$template` exists for an application-level override; it is
  not a second data-grid configuration API. Only the curated fields above are
  exposed.
