# Adopting kaly-admin

This is the shortest path from an existing Kaly application to the demo in
[`examples/demo`](../examples/demo). It documents the spike as implemented; the
API may still change before 0.1.

The package is a thin composition layer. It does **not** own identity, tenants,
repositories, SQL, forms or business rules. It owns the guarded admin scope, the
shell, a validated list query shared by HTML and JSON, and a one-shot flash.

## 1. Requirements and assets

- PHP ≥ 8.3, `pdo_sqlite` for the demo fixtures, Composer. No Node.
- A modern browser with JavaScript enabled. Full no-JavaScript operation is a
  non-goal; the shell only shows a `noscript` notice.
- Kaly 0.18.x with the `UrlView::for()` addition (staged upstream; required for
  controller/action destinations in templates), kaly-di 0.6.x, kaly-tpl 0.7.x,
  kaly-forms 0.4.x.

The package contributes its asset namespace additively; the application keeps
its own `assets/` and module namespaces:

```php
use Kaly\Admin\Admin;

$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());
```

A fully custom `AssetSources` binding still works, but combining it with
`addAssetSource()` fails explicitly.

Development (`APP_DEBUG=true`) serves `/_assets/...` through `AssetServer`.
Production (`APP_DEBUG=false`) requires a build step:

```sh
composer demo:publish   # or call AssetPublisher::publish() from your build
```

See the README section "Assets: development vs deployment".

## 2. Mount the guarded admin scope

An application module named `Admin` enables the package. Kaly never loads
modules from `vendor/`, so this explicit stub is required:

```php
use Admin\Controller\DashboardController;
use Admin\Controller\SettingsController;
use App\Auth\Permission;
use App\Auth\ResolveUser;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;

return static function (Module $module, Definitions $di): void {
    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'My admin',
            nav: [
                new NavItem('dashboard', 'Dashboard', [DashboardController::class, 'index']),
                new NavItem(
                    'settings',
                    'Settings',
                    [SettingsController::class, 'index'],
                    permission: Permission::SETTINGS_UPDATE,
                ),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard('admin.access', loginRoute: 'login:form'),
        identity: [ResolveUser::class],   // your identity middleware
        path: 'admin',                    // configurable URL segment
    );
};
```

`Admin::mount()` always installs, in order: identity middleware → Kaly's
`CsrfMiddleware` → `AdminGuard`. There is no way to mount without the guard.
It does not choose the routing strategy: Kaly's convention routing stays
enabled, and an application that wants only explicit routes calls
`$module->withoutConventionRouting()` itself. `path` only changes the URL
segment; all generated URLs follow a non-default prefix (R02).

Ordinary controllers live in the module's `Controller` namespace. A module
named `Admin` maps `Admin\Controller\SettingsController::index` to
`/admin/settings`; `SettingsController::indexPost` answers POST on the same
path. Public methods are actions, so keep helpers private or protected.

**Do not create `modules/Admin/templates/`**: module template discovery
registers the directory with `addPath()`, which replaces the `@admin` namespace.
Pages are app templates. To override a single package template, register the
directory explicitly with `ViewEngine::prependPath('admin', …)` (kaly-tpl 0.7):
fallback applies only to missing files, so the package still serves the rest.

## 3. Add a custom page

A page is an ordinary Kaly controller returning a `View`, plus a template that
opts into the shell:

```php
namespace Admin\Controller;

final class DashboardController extends AbstractController
{
    public function __construct(ServerRequestInterface $request, private readonly Shell $shell)
    {
        parent::__construct($request);
    }

    public function index(): View
    {
        return View::of('admin/dashboard', ['shell' => $this->shell]);
    }
}
```

```php
$v->layout('@admin/layout', ['shell' => $shell, 'current' => 'dashboard']);
$v->title('Dashboard');
?>
<h1>Dashboard</h1>
```

The layout renders navigation, active state, account area, logout, flash
messages and the content slot. Pages may push per-page assets into the layout:

```php
$v->push('head'); ?> <link rel="stylesheet" href="<?= $v->url($asset('@admin/vendor/data-grid/3.12.0/data-grid.min.css')) ?>"> <?php $v->end();
$v->push('scripts'); ?> <script type="module" src="<?= $v->url($asset('@admin/vendor/data-grid/3.12.0/data-grid.min.js')) ?>"></script> <?php $v->end();
```

## 4. Add a read-only list

There is deliberately **no Resource class**. The application declares the
controller actions, owns the SQL and tenant scope, and passes a `ListSpec`:

```php
$spec = new ListSpec(
    sortable: ['id', 'name', 'email', 'status', 'updatedAt'],
    filters: ['status' => ['eq', 'neq']],
    defaultSort: 'name',
    defaultPageSize: 10,
    maxPageSize: 100,
);
```

`ListQuery::fromQuery($request->getQueryParams(), $spec)` accepts the data-grid
query shape for both transports:

```text
page=1&pageSize=25&search=ada
&sort[0][field]=name&sort[0][direction]=asc
&filters[status][operator]=eq&filters[status][value]=active
```

It rejects unknown keys/fields/operators/directions (400), caps `pageSize`, and
treats a page beyond the end as an empty page. The repository maps only the
public names it allowed to its own columns and always adds the tenant to the
`WHERE` clause. It returns `ListPage` with projected rows and a scoped total.

One controller then serves both with a `ListDefinition` and `ListResponder`:

```php
$definition = new ListDefinition(
    nav: 'customers',
    title: 'Customers',
    description: 'Tenant-scoped customer list.',
    endpoint: [CustomersController::class, 'data'],
    columns: [
        new ListColumn('id', 'ID'),
        new ListColumn('name', 'Name'),
        new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
    ],
    filterOptions: ['status' => [['value' => 'active', 'text' => 'Active']]],
    rowActions: [
        new ListAction(
            'view',
            'View',
            fn(array $row): string => $this->ctx()->urlFor(
                [CustomersController::class, 'show'],
                [$row['id']],
            ),
            default: true,
        ),
    ],
);

return $this->lists->view(
    $this->ctx(),
    $definition,
    $query,
    $page,
    $this->lists->meta($total, $definition->filterOptions),
);
```

The JSON action returns `$this->lists->data($definition, $page, $meta)`, which
answers `{rows, total, hasMore, meta}` for data-grid. The standard list template
declares the columns and endpoint, and may embed a `data-state` block built from
the same `ListQuery`/`ListPage` so the first load does not refetch. data-grid
owns search, sort, filters and pagination; there is no parallel PHP control path.

The application still owns columns, filters, tenant scope, permissions, row
loading and every row-action URL. No resource-specific page/table/grid template
is needed for an ordinary list. A local list (for example failed tasks) uses
`ListResponder::local()`: its rows are rendered once and data-grid consumes them
as the local dataset, with no JSON endpoint.

## 5. Forms and explicit actions

Keep one `RequestInput` DTO per form; it is the only allow-list:

```php
final readonly class CustomerInput implements RequestInput, ValidatableInput
{
    public function __construct(
        public string $name,
        public string $email,
        public string $status,
    ) {}

    public function validate(Validator $validator): void
    {
        $validator->notBlank('name', $this->name)
            ->length('name', $this->name, max: 120)
            ->email('email', $this->email)
            ->oneOf('status', $this->status, ['active', 'archived']);
    }
}
```

Build the form with kaly-forms (0.4 ships `Kaly\Forms\Theme\ActualProfile`;
the demo binds it once with `new FormFactory(profile: ActualProfile::create())`):

```php
$this->forms->create(
    name: 'customer',
    action: $this->ctx()->urlFor([CustomersController::class, 'editPost'], [$id]),
    children: [
        $this->fields->text('name', 'Name', required: true, maxLength: 120),
        $this->fields->email('email', 'Email', required: true),
        $this->fields->choice('status', 'Status', ['active' => 'Active', 'archived' => 'Archived']),
        $this->fields->hidden('_csrf'),
    ],
    actions: [new SubmitAction('save', 'Save')],
)->withState($state);
```

In the controller:

1. Check the permission and look the record up **with the tenant**; a foreign id
   is a 404.
2. `InputMapperInterface::mapResult($request, CustomerInput::class)`.
3. Invalid → re-render with 422 and `FormErrors` from `InputResult::validation()`;
   keep only the DTO fields from `values()`.
4. Valid → call the application service, add a `Flash`, redirect with 303.

**Create** is the same flow with a new-record branch: a GET form action, a POST
that calls the application create service, and the same 422 re-render. Products
demonstrate it with a per-tenant unique SKU: `ProductForm::build()` is shared by
create and edit, and a duplicate is added as a `FormError` on `sku`. There is no
generic create/delete contract; creation stays an application service.

Never persist `InputResult::values()` and never render a form with
`$v->e($form)` or `$v->raw($form)`; use `<?= $form ?>`.

For an action, use a separate confirmation page (GET, no side effect) and a POST
that re-checks permission, tenant and transition. The demo's archive and task
retry show the pattern; an impossible transition is a 409 with no mutation.

## 6. Permissions and tenant scope

The guard only answers "is this an admin user?". Every handler still decides:

```php
if (!$this->ctx()->auth()->allows(Permission::CUSTOMERS_UPDATE)) {
    throw new ForbiddenException();
}
$customer = $this->customers->find($id, $this->tenant());
if ($customer === null) {
    throw new NotFoundException();
}
```

Keep capabilities independent where the workflow differs: Products uses
`products.create`, `products.update` and `products.deactivate` separately, so a
creator is not automatically an editor or operator. Navigation hides links the
principal cannot use, but direct requests are always checked. The
list/repository adds the tenant to every `WHERE` (including the total), so rows,
counts and record lookups cannot cross tenants.

## 7. Tests

Tests are kaly-tests files returning `[test(...)]`, booting the demo through
`DemoApp` and driving real HTTP through `$demo->client`. Use
`$demo->signInAs('alice')` and `$demo->csrfToken($path)`; `tests/helpers.php` has
JSON/state helpers. Cover HTML, the JSON endpoint, direct forbidden requests and
the browser harness.

```sh
composer test          # format, lint, analyze, guard, suite
composer test:suite    # 47 tests
```

## 8. Current limitations and decisions

- No generic create/delete. Create is demonstrated as an app-owned flow
  (Products); archive/deactivate preserve records. Delete needs retention
  semantics and is not part of 0.1.
- No resource/ORM/query-builder abstraction: controller actions, SQL, tenant
  scope and business operations stay in the app. The package owns the list
  query, the standard `ListDefinition`/`ListResponder` boundary and the
  templates. P7
  measured the tradeoff honestly: P7 was 1024 total list lines; the
  JavaScript-enabled simplification brought it to 910 (-11.1 %); see
  `docs/p7-productivity.md`.
- data-grid is the only list presentation engine; JavaScript is a supported
  runtime requirement, not a progressive enhancement target. The grid starts
  from an optional declarative `data-state` block; the shell shows one
  `noscript` notice instead of degraded list controls.
- kaly-forms ships the `ActualProfile`; the demo binds it. `FormErrors` stays
  app code. No second form renderer.
- Flash is a tiny package class on `SessionInterface`; there is no toast/JS
  system.
- Custom error pages and a generic audit trail are not included.
- The package is not published or tagged. Do not push, tag or publish without
  maintainer approval.
