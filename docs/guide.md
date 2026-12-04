# Guide

How to add Kaly Admin to an existing Kaly application. The
[demo](../examples/demo) is the complete reference. The
[external consumer](../examples/external-consumer) is the smallest working
setup.

The package does not own identity, tenants, repositories, SQL, forms or
business rules. It owns the guarded admin scope, the shell, a validated list
query that HTML and JSON share, the standard list page and how feedback
messages are presented. Messages themselves are Kaly's `Kaly\Core\Feedback`.

## 1. Install

Requirements: PHP ≥ 8.3, Kaly 0.19, kaly-tpl 0.7,
kaly-forms 0.4. Users need a modern browser with JavaScript; the shell shows a
notice when scripts are off. No Node step at any point.

Until 0.1 is published, install through a path or VCS repository:

```json
{
    "repositories": [{ "type": "path", "url": "../kaly-admin" }],
    "require": { "lekoala/kaly-admin": "*" },
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

Register the package's assets next to your own:

```php
use Kaly\Admin\Admin;

$app->addAssetSource(Admin::NAMESPACE, Admin::assetsDir());
```

- **Development** (`APP_DEBUG=true`): Kaly's `AssetServer` serves
  `/_assets/<namespace>/…` directly from the source directories.
- **Production** (`APP_DEBUG=false`): URLs become
  `/assets/<version>/<namespace>/…`. Publish once from your build with
  `AssetPublisher::publish()`, which hashes the sources (or takes
  `APP_ASSETS_VERSION`) and refuses symlinks and executables. Then serve
  `public/assets` statically. Never publish during a request. The demo's
  `bin/publish-assets.php` is a working recipe.

## 2. Mount the admin

Kaly never loads modules from `vendor/`, so the application enables the admin
from its own `modules/Admin/config.php`:

```php
use Admin\Controller\CustomersController;
use Admin\Controller\DashboardController;
use Admin\Controller\SettingsController;
use App\Auth\Permission;
use App\Auth\ResolveUser;
use Kaly\Admin\Admin;
use Kaly\Admin\AdminGuard;
use Kaly\Admin\NavItem;
use Kaly\Admin\Shell;
use Kaly\Core\Module;
use Kaly\Di\Definitions;

return static function (Module $module, Definitions $di): void {
    Admin::mount(
        $module,
        $di,
        shell: new Shell(
            brand: 'My admin',
            nav: [
                new NavItem('dashboard', 'Dashboard', [DashboardController::class, 'index'], icon: 'layout-dashboard'),
                new NavItem('customers', 'Customers', [CustomersController::class, 'index'], icon: 'users', group: 'Records'),
                new NavItem(
                    'settings',
                    'Settings',
                    [SettingsController::class, 'index'],
                    icon: 'settings',
                    permission: Permission::SettingsUpdate,
                    group: 'Operations',
                ),
            ],
            logoutRoute: 'login:logout',
        ),
        guard: new AdminGuard(Permission::AdminAccess, loginRoute: 'login:form'),
        identity: [ResolveUser::class],
        path: 'admin',
    );
};
```

- `Admin::mount()` always installs, in order, your identity middleware, Kaly's
  `CsrfMiddleware` and `AdminGuard`. The admin cannot be mounted without the
  guard.
- The guard only answers "may this user enter the admin?". Anonymous users go
  to `loginRoute` (303), or get a 403 if no `loginRoute` is set. A signed-in
  user without the permission gets a 403.
- `path` changes the URL segment. Every generated URL follows it.
- A nav item's key (`customers`) is a stable section identity, not a route
  name. Its destination is a named route (`string`) or a controller/action pair
  (`array`). Items whose `permission` (a string or backed enum) the user
  lacks are hidden; consecutive items that share a `group` are rendered under
  one heading. `icon` names a
  symbol of the bundled sprite (see `tools/icons/icons.txt`).
- **Do not create `modules/Admin/templates/`.** Kaly would register it with
  `addPath()`, replacing the `@admin` namespace. Put pages in app templates.

## 3. Add a page

Ordinary admin pages use Kaly's convention routing. In a module named `Admin`,
`Admin\Controller\SettingsController::index` answers `GET /admin/settings` and
`indexPost` answers `POST` on the same path. `show(string $id)` answers
`/admin/customers/show/{id}`. Public methods are actions, so keep helpers
private.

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

The template opts into the shell. Layouts do not see page data, so pass `shell`
and the current nav key explicitly:

```php
<?php
$v->layout('@admin/layout', ['shell' => $shell, 'current' => 'dashboard']);
$v->title('Dashboard');

$v->start('actions') ?>
    <a class="btn primary" href="<?= $v->url($url->for([ProductController::class, 'create'])) ?>"><?= $v->inc('@admin/_icon', ['name' => 'plus']) ?>New product</a>
<?php $v->end() ?>
<?= $v->inc('@admin/_page-header', [
    'title' => 'Dashboard',
    'description' => 'What changed today.',
    'actions' => $v->block('actions'),
]) ?>
```

In templates, `$url('name', $params)` generates a named route and
`$url->for([Controller::class, 'action'], $args)` a conventional action.

### Building blocks

| Need | Use |
| --- | --- |
| Page title, lede, back link, primary actions | `@admin/_page-header` with `title`, `description`, `back: {label, href}` and `actions`. Its actions also appear in the command palette. |
| An icon | `@admin/_icon` with `name` |
| A date or an instant | `@admin/_time` with `value`, `format` (`datetime` or `date`) and `style` (`short`, `medium`, `long`). The server renders a UTC fallback; the browser switches to the reader's locale and time zone. |
| A status | `<span class="badge" data-value="active">active</span>`. Common words are coloured: `active`, `paid`, `done`… in green, `open`, `pending`, `queued`… in amber, `overdue`, `failed`, `error`… in red. Add your own words with one CSS rule of the same shape (see `assets/admin.css`). |
| Key figures | `.grid.admin-stats` of `.card.admin-stat` with `.admin-stat-label` and `.admin-stat-value` |
| Record or form page | wrap the content in `.admin-narrow` |
| Anything else | Actual CSS components: `card`, `list`, `timeline`, `data-list`, `badge`, `alert`… |

A page can push assets into the layout with `$v->push('head')` and
`$v->push('scripts')`.

## 4. Add a list

There is no Resource class. The application owns the SQL and the tenant scope;
the package validates the query and renders the list.

**Specify what clients may ask for.** A `ListSpec` lists the sortable fields,
the filter operators allowed per field, defaults and the page size cap:

```php
public static function listSpec(): ListSpec
{
    return new ListSpec(
        sortable: ['id', 'name', 'email', 'status', 'updatedAt'],
        filters: ['status' => ['eq', 'neq']],
        defaultSort: 'name',
        defaultPageSize: 10,
        maxPageSize: 100,
    );
}
```

`ListQuery::fromQuery($request->getQueryParams(), $spec)` parses data-grid's
query shape:

```text
page=1&pageSize=25&search=ada
&sort[0][field]=name&sort[0][direction]=asc
&filters[status][operator]=eq&filters[status][value]=active
```

It rejects unknown keys, fields, operators and directions with a 400. It caps
`pageSize`, and treats a page beyond the end as a valid empty page.

**Load the rows.** Your repository maps the allowed public names to its own
columns, adds the tenant to every `WHERE` (the count included), binds every
value, and returns a `ListPage` with projected rows and the scoped total.

**Describe and serve the list.** One controller answers both the page and the
data endpoint:

```php
final class CustomersController extends AbstractController
{
    public function index(): View
    {
        $definition = $this->definition();
        $query = ListQuery::fromQuery($this->request->getQueryParams(), CustomerRepository::listSpec());
        $page = $this->customers->search($this->tenant(), $query);

        return $this->lists->view(
            $this->ctx(),
            $definition,
            $query,
            $page, // or null: the first rows then come from the endpoint
            $this->lists->meta($this->customers->count($this->tenant()), $definition->filterOptions),
        );
    }

    public function data(): JsonResult
    {
        // Same query, same repository call; answers {rows, total, hasMore, meta}.
        return $this->lists->data($definition, $page, $meta);
    }

    private function definition(): ListDefinition
    {
        return new ListDefinition(
            nav: 'customers',
            title: 'Customers',
            description: 'Everyone your workspace bills.',
            endpoint: [self::class, 'data'],
            columns: [
                new ListColumn('id', 'ID'),
                new ListColumn('name', 'Name'),
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@admin/_list-status'),
                new ListColumn('updatedAt', 'Updated', format: 'datetime'),
            ],
            filterOptions: ['status' => [['value' => 'active', 'text' => 'Active']]],
            rowActions: [
                new ListAction(
                    'view',
                    'View',
                    fn(array $row): string => $this->ctx()->urlFor([CustomersController::class, 'show'], [$row['id']]),
                    default: true,
                ),
            ],
            headerActions: [['label' => 'New customer', 'href' => '…', 'intent' => 'primary', 'icon' => 'plus']],
        );
    }
}
```

- When the page passes a `ListPage`, the page embeds it as data-grid's initial
  state, so the first render does not refetch.
- `ListColumn` accepts data-grid's own `format` (`date`, `datetime`, `number`,
  `boolean`) and `align` (`start`, `center`, `end`).
- A row click activates the action marked `default: true`.
- `ListAction` is presentation metadata. Its URL points at a handler that
  re-checks authorization; the package never executes an action.
- data-grid owns search, sort, filters and pagination. Do not add PHP controls
  for them.
- A short list with no server pagination (the demo's failed tasks) uses
  `ListResponder::local($ctx, $definition, $rows)`, with no JSON endpoint.

## 5. Forms

Keep one `RequestInput` DTO per form. It is the allow-list: fields that are not
constructor parameters never reach your code.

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

Build the form with kaly-forms, bound once with
`new FormFactory(profile: ActualProfile::create())`:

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

The handler then:

1. checks the permission and looks the record up **with the tenant** (an id
   from another tenant is a 404);
2. maps the request: `InputMapperInterface::mapResult($request, CustomerInput::class)`;
3. if the input is invalid, re-renders with 422 and the field errors, keeping
   only the DTO's fields from the submitted values;
4. if it is valid, calls the application service, adds a success message
   with Kaly's `Flash` and redirects with 303. The destination page consumes
   the messages and passes them to the layout as `messages`; a success appears
   in the status bar.

Create is the same flow without an existing record. Render a form with
`<?= $form ?>`; never escape it or pass it to `raw()`. Never persist
`InputResult::values()`.

## 6. Actions

An action is an application service behind two requests. A GET renders a
confirmation and changes nothing. A POST re-checks CSRF, the permission, the
tenant-scoped record and the transition. On success it adds a flash and
redirects with 303. A transition that is no longer possible (a second archive)
returns 409 and changes nothing. Name the POST action with the `Post` suffix
(`archivePost`).

## 7. Permissions and tenant scope

The guard is structural. Every handler still decides:

```php
if (!$this->ctx()->auth()->allows(Permission::CustomersUpdate)) {
    throw new ForbiddenException();
}
$customer = $this->customers->find($id, $this->tenant());
if ($customer === null) {
    throw new NotFoundException();
}
```

Navigation hides what a user cannot open, but that is convenience, not
security: direct requests are always checked. Keep capabilities separate where
workflows differ. In the demo, creating, editing and deactivating products are
three permissions.

## 8. Languages

The package's own text (shell, palette, list, data-grid labels) is in an
`admin` catalog domain, in English and French. `Admin::mount()` adds it to
Kaly's native `Translator`; with another engine, load `Admin::langDir()`
yourself. Everything else follows the request locale that Kaly resolves:

1. declare the languages, default first: `$app->locales(['en', 'fr'])`
   (or `APP_LOCALES`). Kaly negotiates `Accept-Language` among them; a
   middleware may impose a stored choice with `$ctx->useLocale()`;
2. register your catalogs on the translator, after the package path:

   ```php
   $di->callback(TranslatorInterface::class, static function (TranslatorInterface $t): void {
       if ($t instanceof Translator) {
           $t->addPath(__DIR__ . '/lang'); // messages.fr.php, validation.fr.php, input.fr.php…
       }
   });
   ```

3. let server-side numbers, money and dates follow the locale:

   ```php
   $di->parameter(KalyTplRenderer::class, 'formatterFor', static fn(): Closure =>
       static fn(string $locale): DefaultValueFormatter => new DefaultValueFormatter($locale));
   ```

Where each kind of text is translated:

| Text | How |
| --- | --- |
| Navigation (configured at boot) | A `TranslationKey` enum as `NavItem` label or group |
| Lists, row actions, filter options, forms | Translate in the controller with `new LocalizedTranslator($translator, $this->ctx()->locale())`; the package receives display text |
| Flash messages | `Message::success(YourKey::Saved)`: the key travels through the session and is translated on the page that shows it |
| Validation errors | Kaly's violations carry ids in the `validation` and `input` domains; provide `validation.fr.php` / `input.fr.php` |
| Templates | `$i18n->translate('…')` |

Kaly's native translator has no plural rules: choose a `_one`/`_other` key in
the template, or use Symfony Translation with ICU. data-grid shows a status
cell's raw value, so localized enumeration labels in remote lists are not
possible yet. To add a language to the package, add `admin.<locale>.php` with
every key of `admin.en.php` to one of your catalog paths.

## 9. Override a package template

To change one package template, prepend a directory that contains only that
file:

```php
$app->container()->get(ViewEngine::class)->prependPath('admin', __DIR__ . '/templates/admin-overrides');
```

Every other template is still served by the package. To use an override for one
list only, set `ListDefinition::$template`.

## 10. Test

Drive real HTTP: the list page, its JSON endpoint, direct forbidden requests,
requests for another tenant's ids, and mutations without a CSRF token. The demo
suite (`tests/`) shows the pattern with kaly-tests and Kaly's `TestClient`, and
`tools/browser` is a Playwright harness for the client-side behaviour.
