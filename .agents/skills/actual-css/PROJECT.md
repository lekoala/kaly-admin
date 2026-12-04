# kaly-admin Actual CSS usage

This file narrows how kaly-admin uses Actual CSS. It does not redefine Actual
CSS API. Framework facts come from the installed `actual-css` package; this
repository currently ships the prebuilt 0.22.0 files.

## Imports

CSS loaded by this project:

```text
- @admin/vendor/actual-css/0.22.0/actual.full.min.css
- @admin/vendor/data-grid/3.12.0/data-grid.min.css
- @admin/vendor/data-grid/3.12.0/theme-actual.css
- @admin/admin.css (shell composition and admin patterns on Actual tokens)
```

JavaScript loaded by this project:

```text
- @admin/vendor/actual-css/0.22.0/actual.full.js (Actual runtime: flyout menu,
  dialog/drawer, command routing, status bar)
- @admin/admin.js (theme choice, command palette, flash → status bar, drawer
  close on widen); it never re-implements an Actual behavior
- data-grid 3.12.0 (list interaction only)
```

Icons: `@admin/vendor/tabler-icons/3.55.0/icons.svg`, an outline subset rendered
with `@admin/_icon`. Add a name to `tools/icons/icons.txt` and rebuild; do not
load an icon font or CDN.

## Theme

There is no application theme stylesheet yet. The package uses Actual CSS's
default token values; `assets/admin.css` derives every value from Actual tokens.
Light/dark follows the OS unless the user picks one in the account menu, which
sets `data-theme` on `<html>` (an inline head script applies it before paint).

## Page shell and layout conventions

```text
- Admin shell: .sidebar-shell with .admin-sidebar, a dialog.drawer copy of the
  navigation below 64rem, a .topbar with the palette trigger and account flyout
- Page heading: @admin/_page-header (title, lede, back link, actions)
- Key figures: .grid.admin-stats > .card.admin-stat
- Single-record pages and forms: .admin-narrow reading width
- Activity: ol.timeline; attention items: ul.list > li.list-item
- Vertical page flow: .stack
- Inline peers/actions: .cluster
- Bounded content: .card
- Single-object properties: dl.data-list
- Cross-record comparison: table.table inside data-grid
```

## Existing application wrappers

Reuse these before writing raw markup:

```text
- @admin/layout: shell, navigation, messages, noscript notice, asset stacks
- @admin/list: standard data-grid list with remote/local rows
- @admin/_nav: navigation partial
- @admin/_page-header, @admin/_icon, @admin/_time: page heading, icon, localized date
- @admin/_list-status: default status cell (intent from the status vocabulary)
```

## Application CSS conventions

- Keep palette literals out of templates; use Actual CSS classes and tokens.
- Keep `assets/admin.css` limited to shell/layout policy, not a second
  component library.
- Use `.data-list` for one record's label-value pairs; do not style raw `<dl>`
  markup per page.
- Use `.table` for cross-record comparison; data-grid owns filtering, sorting,
  pagination and row actions.
