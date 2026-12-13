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

Requirements: PHP ≥ 8.4, Kaly 0.20, kaly-tpl 0.7,
kaly-forms 0.4. Users need a modern browser with JavaScript; the shell shows a
notice when scripts are off. No Node step at any point.

Kaly uses its zero-configuration kaly-tpl renderer when the package is
installed: ordinary applications register no `ViewEngine` or
`RendererInterface` themselves. The demo only keeps explicit renderer wiring
because it customizes the formatter of each request locale.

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
use Kaly\Core\ModuleConfig;
use Kaly\Di\Definitions;

return static function (ModuleConfig $module, Definitions $di): void {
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
- `modules/Admin/templates/` is the natural place for application admin
  pages. Kaly registers it as the module's own `@admin` namespace. Package
  templates never use that namespace: layouts and partials provided by this
  package live under `@kaly-admin`.

## 3. Add a page

Ordinary admin pages use Kaly's convention routing. In a module named `Admin`,
`Admin\Controller\SettingsController::index` answers `GET /admin/settings` and
`indexPost` answers `POST` on the same path. `show(string $id)` answers
`/admin/customers/show/{id}`. Public methods are actions, so keep helpers
private.

```php
namespace Admin\Controller;

final class DashboardController extends AdminController
{
    public function __construct(ServerRequestInterface $request, AdminServices $admin)
    {
        parent::__construct($request, $admin);
    }

    public function index(): View
    {
        return $this->view('dashboard', ['messages' => $this->messages()]);
    }
}
```

`AdminController` is optional: it extends Kaly's `AbstractController` and
gathers the HTTP plumbing of an admin page into protected helpers. Its one
dependency, `AdminServices`, groups the shared services, so a subclass passes
one argument to its parent. A plain `AbstractController` that injects `Shell`
works just as well.

The example resolves `modules/Admin/templates/dashboard.phtml`: controller
views are module-local, so `dashboard` needs no namespace and a nested page is
simply `customers/edit`. Namespaces are for crossing ownership boundaries.

Application context stays in the application. The demo adds it with its own
abstract `Demo\Http\DemoAdminController extends AdminController`, which adds
`user()` and `tenant()`. Keep such a base class outside the controller
directory, so convention routing never treats it as a page.

| Helper | Does |
| --- | --- |
| `view($template, $data, $status)` | `View::of()` with the shell added |
| `messages()` | consume this session's feedback messages; pass them as `messages` where a page shows them |
| `flash(Message ...)` | keep messages for the next page |
| `redirectFor([Controller::class, 'action'], $args)` | 303 to a conventional action |
| `requirePermission($permission)` | 403 unless the principal has it (string or backed enum) |
| `i18n()` | the translator in the request locale |
| `input(Input::class)` | `InputMapperInterface::mapResult()` on this request |
| `formContext([Controller::class, 'action'], $args)` | a `FormContext` for this request (see Forms) |

The template opts into the shell. Layouts do not see page data, so pass `shell`
and the current nav key explicitly:

```php
<?php
$v->layout('@kaly-admin/layout', ['shell' => $shell, 'current' => 'dashboard']);
$v->title('Dashboard');

$v->start('actions') ?>
    <a class="btn primary" href="<?= $v->url($url->for([ProductController::class, 'create'])) ?>"><?= $v->inc('@kaly-admin/_icon', ['name' => 'plus']) ?>New product</a>
<?php $v->end() ?>
<?= $v->inc('@kaly-admin/_page-header', [
    'title' => 'Dashboard',
    'description' => 'What changed today.',
    'actions' => $v->block('actions'),
]) ?>
```

In templates, `$url('name', $params)` generates a named route and
`$url->for([Controller::class, 'action'], $args)` a conventional action.

kaly-tpl 0.7 does not resolve a template reference relative to the template
that contains it: names inside templates are resolved by the engine. Use an
explicit `@admin/...` for another template of the application module and
`@kaly-admin/...` for a package template. The initial controller view remains
unnamespaced.

### Building blocks

| Need | Use |
| --- | --- |
| Page title, lede, back link, primary actions | `@kaly-admin/_page-header` with `title`, `description`, `back: {label, href}` and `actions`. Its actions also appear in the command palette. |
| An icon | `@kaly-admin/_icon` with `name` |
| A date or an instant | `@kaly-admin/_time` with `value`, `format` (`datetime` or `date`) and `style` (`short`, `medium`, `long`). The server renders a UTC fallback; the browser switches to the reader's locale and time zone. |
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
value, and returns a `ListPage` with projected rows and the scoped total. The
demo uses `lekoala/kaly-db` for this persistence boundary: simple equality CRUD
uses `Table`, while filtered list queries compose one explicit SQL predicate
fragment reused by the scoped count and page read. Kaly Admin does not require
that choice.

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
                new ListColumn('status', 'Status', filter: 'select', cellTemplate: '@kaly-admin/_list-status'),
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

Describe the form once, as a shared service. `AdminForms::post()` builds a
kaly-forms POST form and adds what every admin form repeats: the CSRF field and
token, a "Save" button from the `admin` catalog (or your `submit:` label) and,
after a refused submission, the submitted values and the translated errors.
Bind kaly-forms once with `new FormFactory(profile: ActualProfile::create())`.

```php
final readonly class CustomerForm
{
    public function __construct(private AdminForms $forms, private Fields $fields) {}

    public function create(FormContext $context, Customer $customer): Form
    {
        $t = $context->i18n;

        return $this->forms->post($context, 'customer', [
            $this->fields->text('name', $t->translate('common.name'), required: true, maxLength: 120),
            $this->fields->email('email', $t->translate('common.email'), required: true),
            $this->fields->choice('status', $t->translate('common.status'), [/* … */]),
        ], [
            'name' => $customer->name,
            'email' => $customer->email,
            'status' => $customer->status,
        ]);
    }
}
```

The definition keeps its own typed arguments. A `FormContext` carries what
belongs to the request: the translator in its locale, the submission URL, the
CSRF token of the current session and, after a refused POST, the submission.
Never store one in a service.

After a refused submission the form shows each of its fields as sent, an
empty string, `"0"` or a list of choices included. Anything submitted outside
the initial values' keys is dropped, and the CSRF token is always the
session's. A browser does not send an unchecked checkbox or an empty multiple
select: declare what those mean, otherwise the initial value is shown again.

```php
return $this->forms->post($context, 'user', $children, [
    'name' => $user->name,
    'enabled' => $user->enabled,
    'roles' => $user->roles,
], absent: ['enabled' => false, 'roles' => []]);
```

The handler then:

```php
public function editPost(string $id): View
{
    $this->requirePermission(Permission::CustomersUpdate);
    $customer = $this->find($id); // scoped by tenant: a foreign id is a 404
    $result = $this->input(CustomerInput::class);

    if (!$result->isValid()) {
        return $this->editView($customer, $this->formContext([self::class, 'edit'], [$id])->withSubmission($result));
    }

    $input = $result->require();
    $this->customers->update($id, $this->tenant(), $input->name, $input->email, $input->status);
    $this->flash(Message::success(Feedback::CustomerSaved));
    $this->redirectFor([self::class, 'show'], [$id]);
}

private function editView(Customer $customer, FormContext $form): View
{
    return $this->view('customers/edit', ['form' => $this->form->create($form, $customer)], $form->status);
}
```

- A refused submission re-renders with Kaly's status: 400 when the input
  cannot be mapped onto the DTO (`abc` for an integer), 422 when its values are
  refused.
- An error only the application knows, such as a duplicate key, goes in
  `withSubmission($result, new FormError($message, field: 'sku'))` and makes the
  page a 422.
- On success, call the application service, add a message and redirect with
  303. The destination page passes `messages()` to the layout; a success
  appears in the status bar.

Create is the same flow without an existing record, posting to its own action. Render a form with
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
   $formatters = [
       'en' => new DefaultValueFormatter('en'),
       'fr' => new DefaultValueFormatter('fr'),
   ];

   $di->parameters(
       KalyTplRenderer::class,
       formatterFor: new Literal(static fn(string $locale): ?ValueFormatter => $formatters[$locale] ?? null),
   );
   ```

   `Literal` injects the closure itself instead of treating it as a DI factory.
   Keeping the formatter instances lets each `DefaultValueFormatter` reuse its
   ICU formatters across renders.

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
file while composing the application:

```php
$app->configure(static function (Definitions $di): void {
    $di->callback(ViewEngine::class, static function (ViewEngine $engine): void {
        $engine->prependPath('kaly-admin', __DIR__ . '/templates/admin-overrides');
    });
});
```

The package contributes its own directory as a lower-priority fallback, so
every other template still comes from the package. To use an override for one
list only, set `ListDefinition::$template`.

## 10. Test

Drive real HTTP: the list page, its JSON endpoint, direct forbidden requests,
requests for another tenant's ids, and mutations without a CSRF token. The demo
suite (`tests/`) shows the pattern with kaly-tests and Kaly's `TestClient`, and
`tools/browser` is a Playwright harness for the client-side behaviour.
