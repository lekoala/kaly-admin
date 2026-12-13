# Dependencies

The installed source is always authoritative. Check it, not memory, before you
change an integration, and update this page in the same commit when you change
a version.

## Versions

| Component | Version | Kind | Notes |
| --- | --- | --- | --- |
| lekoala/kaly | ^0.20.0 | runtime | `ModuleConfig` and module-first controller views |
| lekoala/kaly-di | ^0.7.0 | runtime | Explicit `instance()`/`bind()`/`factory()` registrations |
| lekoala/kaly-contracts | ^1.2 | runtime | |
| lekoala/kaly-tpl | ^0.7.0 | runtime | |
| lekoala/kaly-forms | ^0.4 | runtime | Ships `ActualTheme` / `ActualProfile` |
| Actual CSS | 0.22.0 | vendored asset, MIT | `actual.full.min.css` + `actual.full.js`, byte-identical to npm |
| data-grid | 3.12.0 | vendored asset, MIT | `data-grid.min.js/css` + `theme-actual.css` |
| Tabler Icons | 3.55.0 | vendored asset, MIT | Outline subset sprite, built by `tools/icons/build-sprite.php` |
| lekoala/kaly-db | ^0.2 | dev (demo) | Strict PDO companion used by the demo repositories; not a package runtime dependency |
| lekoala/kaly-tests | ^0.14 | dev | Test runner, native Markdown catalog and experimental semantic web client |
| carthage-software/mago | 1.63.2 | dev | Format, lint, analyze, guard |
| nyholm/psr7, psr7-server | ^1.8.3, ^1.1 | dev (demo) | 1.8.3 avoids a PHP 8.5 deprecation under `--prefer-lowest` |
| masterminds/html5 | ^2.8 | dev, transitive floor | HTML parsing for test assertions |
| symfony/browser-kit, dom-crawler, css-selector | ^7.4 \|\| ^8.0 | dev, web-client pilot only | Browser-independent form/document semantics for the pilot |
| Playwright | see `tools/browser/package.json` | dev, optional | Browser harness only |

Vendored assets live under `assets/vendor/<name>/<version>/` with their
license. To update one, replace the directory with the published files of the
new version, update the paths in `templates/` and the version in this table,
and run the browser harness.

## Facts the package relies on

### Kaly

- Kaly never loads modules from `vendor/`: the application's
  `modules/Admin/config.php` calls `Admin::mount()`. The configuration closure
  receives the public `ModuleConfig`; the loaded `Module` model is internal.
- Convention routing maps `<Module>\Controller\XController::action` to
  `/<prefix>/x/action`; a `Post` suffix answers POST; bare actions answer
  GET/HEAD. Explicit routing for an action removes its conventional URL.
- URL generation: `$ctx->url()` / `$ctx->urlFor()` in PHP, `$url('name')` /
  `$url->for([Controller::class, 'action'], $args)` in templates.
- `App::addAssetSource()` contributes an asset namespace without replacing the
  application's. Development serves `/_assets/…` through `AssetServer`.
  Production serves `/assets/<version>/…` after `AssetPublisher::publish()`.
- Auth: `Authentication::isAuthenticated()/principal()/allows()`, flat
  permission strings, reached through `Kaly\Core\HttpContext::from($request)->auth()`.
- CSRF: `CsrfMiddleware`, field `_csrf`, header `X-CSRF-Token`, 403 on failure.
  Login and logout rotate the secret.
- Feedback (experimental): `Kaly\Core\Feedback\Message::success|info|warning|error()`,
  and `Flash::add($session, …)` / `consume($session)`, which is destructive and
  explicit. A plain string is literal text, never a translation id. Templates
  resolve a message with `$i18n->resolve($message)`.
- `RedirectException` defaults to 307. Use `OTHER_REDIRECT` (303), or
  `redirectToRoute()`, which defaults to 303.
- i18n: `App::locales()` feeds the router and `LocaleResolver` (route locale,
  then `$ctx->useLocale()`, then `Accept-Language`, then the default).
  `TranslatorInterface` is bound to the native `Translator` (PHP catalogs
  `{domain}.{locale}.php`, later paths win key by key, no plurals, no file
  cache). Each render gets `$i18n`, a `LocalizedTranslator`;
  `resolve()` translates only a `TranslationKey`/`Translatable`, never a plain
  string. `KalyTplRenderer`'s `formatterFor` gives each render a
  locale-specific value formatter.
- Template variables `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are reserved.
  `$csp->nonce()` signs the shell's inline theme script.
- An unnamespaced controller view belongs to the module that owns the route.
  In the `Admin` module it therefore resolves under the application's `@admin`;
  package templates use the separate `@kaly-admin` namespace and are appended
  as lower-priority fallbacks. kaly-tpl resolves names referenced inside a
  template through the engine rather than relatively to the current template,
  so cross-template references stay explicit.

### kaly-tpl 0.7

- There is no auto-escaping. Use `$v->e()`, `attr()` and `url()` (unsafe
  schemes become `#`). Trusted markup goes only through `Kaly\Tpl\Html`.
- Each namespace has an ordered list of paths. `prependPath()` overrides single
  files; a file that is not overridden still comes from the package.
  `addPath()`/`setPath()` replaces every path of a namespace; ordered overlays
  use `prependPath()` or `appendPath()`.
- Blocks: `start()/end()/block()`. Stacks: `push()/end()/stack()`. Layouts do
  not receive page data.
- Formatters: `$v->datetime()`, `date()`, `number()`, `money()` (intl when
  available).

### kaly-forms 0.4

- `FormFactory::create(name, action, method, children, actions, …)`, the
  `Fields` facade, `FormState::from(values, errors)` and `Form::withState()`.
  Render with `<?= $form ?>`.
- No field allow-list: a `RequestInput` DTO mapped by
  `InputMapper::mapResult()` is the allow-list. Missing fields come back as a
  400 status; form controllers re-render them as a 422.
- Flat field names only. An unchecked checkbox sends nothing, so declare it
  `bool $x = false` in the DTO. CSRF is a hidden `_csrf` field filled from the
  state.

### kaly-db 0.2

- The demo uses it as a PDO companion only. There is no ORM, query builder,
  active record, schema runtime or implicit entity hydration.
- `Database::fetch*()`/`execute()` keep SQL and bound parameters separate.
  `executeScript()` runs the demo's trusted multi-statement SQLite DDL.
  Named parameter arrays omit the leading colon; scalar binding is strict, so
  SQLite comparisons must use matching value types.
- `Table` covers simple equality/`IS NULL` CRUD. Reads may instead take one
  trusted positional `SqlFragment` predicate; the demo composes list filters
  with `Sql::and()`/`Sql::or()` and reuses the same fragment for `count()` and
  `fetchBy()`. Writes, `CASE` updates, upserts, unions and other
  domain-specific SQL stay handwritten.
- `Sql::expr()` is for trusted developer-authored expressions and predicates,
  never request input. The application still owns identifier allowlists and
  `LIKE` pattern escaping. Mappers remain ordinary PHP methods.
- kaly-db is a dev dependency because only the example application uses it;
  consumers of `Kaly\Admin` may choose any persistence mechanism.

### data-grid 3.12

- **Remote mode.** The `src` attribute makes a plain GET with `page`
  (1-based), `pageSize`, `search`, `sort[i][field|direction]` and
  `filters[field][operator|value]`.
  - Operators: `eq neq contains notContains startsWith notStartsWith endsWith
    notEndsWith lt lte gt gte between in empty notEmpty`.
  - PHP's `$_GET` parses this shape natively.
- **Response.** `{rows, total, hasMore?, meta?: {unfilteredTotal, filters,
  actions}}`. The row key is `id`; per-row actions go in `row.$actions`. Any
  non-2xx response sets `data-error`.
- **Declarative table.** A child `<table>` with `th[data-field]` declares the
  columns, together with `data-sortable`, `data-filter`, `data-format` (`date`,
  `datetime`, `number`, `boolean`) and `data-align`. Local rows use
  `tr[data-row-key]`, `td[data-value]` and `td[data-actions]`. Formats apply to
  fetched rows only: local rows keep their server HTML.
- **Initial state.** A direct child
  `<script type="application/json" data-state>` with `initialQuery` and
  `initialResult` is used once, for the first load. Encode it with
  `JSON_HEX_TAG`.
- **Labels.** A direct child `<script type="application/json" data-labels>`
  overrides the interface text for one grid (unknown keys are ignored).
  Dates and numbers use the nearest `lang` attribute. A cell template binds
  only the raw value (`data-dg-text="value"`), so enumeration values cannot be
  given localized labels.
- **Safety.** Cells are rendered as text unless HTML is opted into, and
  `javascript:`/`data:` action URLs are neutralized.

### Actual CSS 0.22

- Shell: `.sidebar-shell` (aside + content from 64rem), `.topbar`,
  `dialog.drawer` and `dialog.modal` opened with `command="show-modal"
  commandfor=…`, flyout menus with `data-enhance="flyout"`, and the status bar
  `.status-bar[data-status]` driven by the `actual:status` event.
- Components the package uses: `nav-link[aria-current]`, `card`, `list`,
  `timeline`, `badge`, `alert`, `avatar`, `key`, `overline`, `sr-only`, and
  `grid` with `--grid-min`.
- Intent tokens (`--intent`, `--intent-fg`, `--intent-soft-fg`) colour
  components. `data-theme="light|dark"` on `<html>` pins a theme.
- Project-specific notes: [.agents/skills/actual-css/PROJECT.md](../.agents/skills/actual-css/PROJECT.md).
