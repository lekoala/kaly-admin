# Getting started in an existing Kaly application

This is the minimal path. The demo shows a fuller application with login,
SQLite, forms and actions. The package does not load itself as a Kaly module;
the application enables it explicitly.

## 1. Install

Until 0.1 is published, use a Composer path repository or a VCS repository:

```json
{
    "repositories": [{ "type": "path", "url": "../kaly-admin-starter" }],
    "require": { "lekoala/kaly-admin": "*" },
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

`composer install --no-dev` must be enough to run the application; the browser
harness and Mago/kaly-tests stay development-only. Users need a modern browser
with JavaScript enabled; the admin shell shows a notice instead of degraded
lists when scripts are off. The package also requires a Kaly release containing
`UrlView::for()` for controller/action destinations in templates.

## 2. Register the package

```php
use Kaly\Admin\Admin;
use Kaly\Asset\Middleware\AssetServer;
use Kaly\Core\App;
use Kaly\Http\Middleware\FileServer;

$app = App::default(__DIR__);
$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());
$app->middleware()->incoming(FileServer::class, priority: -100);
$app->middleware()->incoming(AssetServer::class, when: $app->isDebug(...));
```

In production, publish assets once with `AssetPublisher` and serve
`public/assets/<version>/`; the development server is not a production asset
server. The demo's `examples/demo/bin/publish-assets.php` is a working recipe.

## 3. Mount the admin

```php
use Admin\Controller\DashboardController;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Module;

return static function (Module $module, Definitions $di): void {
    Admin::mount(
        $module,
        $di,
        shell: new Shell('Admin', [
            new NavItem('dashboard', 'Home', [DashboardController::class, 'index']),
        ]),
        guard: new AdminGuard('admin.access'),
        identity: [AppIdentityMiddleware::class],
        path: 'admin',
    );
};
```

`Admin::mount()` installs identity → CSRF → guard in that order and leaves
Kaly's convention routing enabled. The application supplies the identity
middleware and its permission names. Controllers live in the module's
`Controller` namespace (for a module named `Admin`, `Admin\Controller`), and
public action methods answer conventional URLs:

| Method | Path | Action |
| --- | --- | --- |
| GET | `/admin` | `DashboardController::index` |
| GET | `/admin/customers` | `CustomersController::index` |
| GET | `/admin/customers/data` | `CustomersController::data` |
| GET | `/admin/customers/show/{id}` | `CustomersController::show` |
| GET/POST | `/admin/customers/edit/{id}` | `edit` / `editPost` |
| GET/POST | `/admin/customers/archive/{id}` | `archive` / `archivePost` |

Bare actions answer GET/HEAD; mutations use the `Post` suffix. Explicit routes
remain available with `$module->routes(...)`, and an application that wants only
explicit routes calls `$module->withoutConventionRouting()` itself.

## 4. Add a standard list

Declare a `ListSpec` in the repository, return a `ListPage`, then describe the
page with `ListDefinition` and render it with `ListResponder`:

```php
$definition = new ListDefinition(
    nav: 'items',
    title: 'Items',
    description: 'Searchable items.',
    endpoint: [ItemsController::class, 'data'],
    columns: [
        new ListColumn('id', 'ID'),
        new ListColumn('name', 'Name'),
        new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
    ],
    filterOptions: ['status' => [['value' => 'active', 'text' => 'Active']]],
);

return $this->lists->view($this->ctx(), $definition, $query, $page, $meta);
```

The HTML action can pass `page: null` for an AJAX-only list; the `/data` action
uses `ListResponder::data()`. Use `ListResponder::local()` for a small local
list with no JSON endpoint. Enhanced lists require JavaScript; do not add a
parallel PHP search/sort/pagination path. `nav` is a stable section key shared
with the matching `NavItem`; it is not a route name.

In templates, generate named routes with `$url('name', $params)` and
conventional actions with `$url->for([ItemsController::class, 'show'], [$id])`.
`UrlView::for()` is the upstream Kaly addition this migration depends on.

## 5. Verify

```sh
composer test           # package development checkout only
composer catalog        # in this repo; not needed by consumers
```

For a consumer, check the admin page in a browser, the data endpoint, direct
forbidden requests and the published asset URL. The
`examples/external-consumer` directory is a working minimal consumer with no
demo classes; `tools/cold-install.sh` installs it with `--no-dev`.

## Where to go next

- [Contracts](contracts.md) for the exact package/application boundary.
- [Public API](public-api.md) for the candidate surface.
- [Reference application](reference-app.md) and [adopting](adopting.md) for a
  full setup with forms, actions and tests.
