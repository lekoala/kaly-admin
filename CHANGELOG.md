# Changelog

## 0.1.0 — unreleased

First release candidate. Not tagged or published; see the release checklist in
[CONTRIBUTING.md](CONTRIBUTING.md#releasing-010).

### Package

- `Admin::mount()` installs the `@kaly-admin` templates, the shell and the
  identity → CSRF → guard middleware chain. It leaves Kaly's convention
  routing enabled, so ordinary admin pages are plain controllers.
- `AdminGuard`: deny-by-default permission check on Kaly authentication,
  redirecting anonymous users to a named route or controller/action.
  Permissions, here and on `NavItem`, are strings or backed enums, as in Kaly.
- `Shell` and `NavItem`: explicit navigation with stable section keys,
  destinations that are named routes or controller/action pairs, optional sprite
  icon, permission and sidebar group.
- List layer: `ListSpec`, `ListQuery`, `ListPage`, `ListSort`, `ListFilter`
  validate data-grid's query shape and carry a scoped result.
  `ListDefinition`, `ListColumn`, `ListAction` and `ListResponder` serve one
  standard list as HTML (with optional initial state) and JSON. Remote and
  local lists are supported. Row actions can have a default action, used when
  the user clicks a row.
- Templates: `layout`, `list`, `_page-header`, `_icon`, `_time`, `_nav`,
  `_list-status`. Any one of them can be overridden by prepending a path to
  the `@kaly-admin` namespace.
- Shell UX: grouped sidebar, drawer below 64rem, account menu with
  light/dark/system theme, Ctrl/⌘ K command palette, Kaly feedback messages
  (success in the status bar, others as alerts), dates in the reader's locale
  and time zone, conventional status colours.
- Forms and pages: `AdminForms` builds a kaly-forms POST form with the CSRF
  field and the current session's token, a default "Save" label, and, from a
  request-local `FormContext`, the refused submission limited to the form's
  fields and its violations translated by Kaly. Refused values are kept as
  sent (`""`, `"0"`, `false`, `null`, lists); a field the browser omits, such
  as an unchecked checkbox, takes its declared `absent` value. A refused form keeps Kaly's
  status: 400 when the input cannot be mapped, 422 when it is refused. The
  optional `AdminController` adds protected `view()`, `messages()`, `flash()`,
  `redirectFor()`, `requirePermission()`, `i18n()`, `input()` and
  `formContext()`, with one `AdminServices` dependency.
- Languages: the package's own text (shell, palette, list, data-grid labels)
  comes from an `admin` catalog domain shipped in English and French, which
  `Admin::mount()` registers with Kaly's translator. `<html lang>` follows the
  request locale, so data-grid and dates format accordingly. `NavItem` labels
  and groups accept a `TranslationKey`, resolved per render;
  `ListDefinition::$emptyText` defaults to the catalog.
- Assets, with no Node step: Actual CSS and runtime 0.22.0, data-grid 3.12.0,
  a Tabler Icons 3.55.0 outline subset, `admin.css` and `admin.js`.

### Design decisions

- Server-first, JavaScript required. Modern browsers with JavaScript are the
  supported runtime. The shell shows a `noscript` notice and there are no
  degraded fallbacks.
- data-grid is the only list interaction engine. There are no PHP
  search, sort or pagination controls.
- Forms are composed, not inherited: a form definition injects `AdminForms`
  and keeps its own typed arguments. There is no base form class and no
  generic entity or CRUD flow.
- No Resource, ORM, reflection-driven CRUD, generated SQL, action executor or
  admin router. A four-list extraction showed that one shared responder was
  worth it, so per-resource list templates disappeared; nothing broader was
  justified.
- The demo's repositories use `lekoala/kaly-db` as a strict PDO companion:
  simple equality CRUD goes through `Table`, filtered lists compose explicit
  SQL predicate fragments, and upserts or domain-specific updates remain
  handwritten SQL. The package itself still has no database dependency.

### Requires

- PHP ^8.4, Kaly 0.20, kaly-tpl 0.7, kaly-forms 0.4.
