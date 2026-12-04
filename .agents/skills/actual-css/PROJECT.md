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
- @admin/admin.css (small layout policy on top of Actual tokens)
```

JavaScript enhancers loaded by this project:

```text
- data-grid 3.12.0 (list interaction only)
- no Actual CSS JS enhancer is required by the package templates
```

## Theme

There is no application theme stylesheet yet. The package uses Actual CSS's
default token values; `assets/admin.css` only contains small layout/shell
policy and derives values from Actual tokens.

## Page shell and layout conventions

```text
- Admin shell: .sidebar-shell with a narrow .admin-sidebar and .admin-main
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
- @admin/_list-status, @admin/_list-time: default cell presentations
```

## Application CSS conventions

- Keep palette literals out of templates; use Actual CSS classes and tokens.
- Keep `assets/admin.css` limited to shell/layout policy, not a second
  component library.
- Use `.data-list` for one record's label-value pairs; do not style raw `<dl>`
  markup per page.
- Use `.table` for cross-record comparison; data-grid owns filtering, sorting,
  pagination and row actions.
