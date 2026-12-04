# Changelog

## 0.1.0 — unreleased

First release candidate. Not tagged or published; see the release checklist in
[CONTRIBUTING.md](CONTRIBUTING.md#releasing-010).

### Package

- `Admin::mount()` installs the `@admin` templates, the shell and the
  identity → CSRF → guard middleware chain. It leaves Kaly's convention
  routing enabled, so ordinary admin pages are plain controllers.
- `AdminGuard`: deny-by-default permission check on Kaly authentication,
  redirecting anonymous users to a named route or controller/action.
- `Shell` and `NavItem`: explicit navigation with stable section keys,
  destinations that are named routes or controller/action pairs, optional sprite
  icon, permission and sidebar group.
- `Flash`: one-shot messages on Kaly's session. Temporary until Kaly ships a
  generic feedback primitive.
- List layer: `ListSpec`, `ListQuery`, `ListPage`, `ListSort`, `ListFilter`
  validate data-grid's query shape and carry a scoped result.
  `ListDefinition`, `ListColumn`, `ListAction` and `ListResponder` serve one
  standard list as HTML (with optional initial state) and JSON. Remote and
  local lists are supported. Row actions can have a default action, used when
  the user clicks a row.
- Templates: `layout`, `list`, `_page-header`, `_icon`, `_time`, `_nav`,
  `_list-status`. Any one of them can be overridden with
  `ViewEngine::prependPath()`.
- Shell UX: grouped sidebar, drawer below 64rem, account menu with
  light/dark/system theme, Ctrl/⌘ K command palette, success messages in the
  status bar, dates in the reader's locale and time zone, conventional status
  colours.
- Assets, with no Node step: Actual CSS and runtime 0.22.0, data-grid 3.12.0,
  a Tabler Icons 3.55.0 outline subset, `admin.css` and `admin.js`.

### Design decisions

- Server-first, JavaScript required. Modern browsers with JavaScript are the
  supported runtime. The shell shows a `noscript` notice and there are no
  degraded fallbacks.
- data-grid is the only list interaction engine. There are no PHP
  search, sort or pagination controls.
- No Resource, ORM, reflection-driven CRUD, generated SQL, action executor or
  admin router. A four-list extraction showed that one shared responder was
  worth it, so per-resource list templates disappeared; nothing broader was
  justified.

### Requires

- PHP ^8.3, Kaly 0.18 plus `UrlView::for()` (staged upstream, release pending),
  kaly-tpl 0.7, kaly-forms 0.4.
