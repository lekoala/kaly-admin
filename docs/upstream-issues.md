# Upstream notes

The integration issues that shaped the early spike are resolved in released
versions and need no open issue:

- **Kaly 0.18.0:** `App::addAssetSource()` lets a package contribute an asset
  namespace without replacing the application's namespaces.
- **kaly-tpl 0.7.0:** `ViewEngine::prependPath()` overrides one package template
  without copying the whole namespace.
- **data-grid 3.12.0:** the declarative `data-state` block provides
  `initialQuery`/`initialResult`, so an enhanced grid can keep server-rendered
  state without a first fetch.

No upstream blocker remains for 0.1.

One documentation-only mismatch remains in Kaly: `docs/views.md` mentions
`kaly-tpl:^0.4` and `@Module/template`, while the code uses a newer constraint
and decamelized module ids. This was not filed; it is a maintainer decision.
