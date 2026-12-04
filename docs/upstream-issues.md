# Upstream issue drafts

Drafts only. Nothing here was filed: opening issues is a maintainer decision. Each entry has a minimal reproducer and the workaround used in this repo.

## Kaly — a library cannot add an asset namespace — **resolved in 0.18.0**

- Version: lekoala/kaly 0.17.1 (`src/Core/App.php:651-659`, `src/Asset/AssetSources.php`).
- Problem: `AssetSources` is built only from the app `assets/` and `modules/*/assets`. It is final and immutable, so a Composer package can only be added by redefining the **whole** list. Doing that silently drops every module namespace the app had.
- Reproducer: an app with `modules/Shop/assets/x.css` plus, in `configure()`:
  `$di->rebind(AssetSources::class, new AssetSources(['app' => $dir . '/assets', 'admin' => Admin::assetsDir()]))`.
  After that, `$asset('@shop/x.css')` throws `Unknown asset namespace '@shop'`.
- Smallest fix idea: `AssetSources::with(string $namespace, string $dir): self`, used with `Definitions::callback()`. Alternatively, let a module declare an extra asset root.
- Resolution: kaly 0.18.0 adds `App::addAssetSource(namespace, dir)` and
  `AssetSources::with()`; contributions merge before boot and conflicting
  namespaces fail. `examples/demo/bootstrap.php` now uses `addAssetSource()`.

## kaly-tpl — no per-file template fallback — **resolved in 0.7.0**

- Version: lekoala/kaly-tpl 0.6.2 (`src/TemplateLocator.php:47`).
- Problem: `addPath()` replaces a namespace's directory. A package's `@admin/layout` cannot be overridden without copying every template of the namespace.
- Reproducer: `addPath('admin', $package)` then `addPath('admin', $app)`. Every package template that the app did not copy becomes missing.
- Smallest fix idea: an ordered list of directories per namespace (first hit wins), like Twig's `FilesystemLoader::prependPath()`.
- Resolution: kaly-tpl 0.7.0 adds `ViewEngine::prependPath()` /
  `appendPath()` per namespace; resolution uses the first existing file, and
  fallback applies only to missing files. The package still registers its own
  directory with `setPath()`; an app can now override one template with
  `prependPath('admin', $dir)`.

## data-grid — no declarative initial result/query

- Version: data-grid-component 3.11.0 (`src/data-grid.js`, `setupInitialState`/`setupDataSource`).
- Problem: `initialResult` and `initialQuery` are JS properties only. With `src`, the connected grid always refetches and discards the server-rendered `<tbody>`, so a server-first page cannot avoid a duplicate fetch or carry the current query without inline JS. There is no attribute form and no "adopt the existing rows" mode while a source is configured.
- Reproducer: `<data-grid src="/data"><table><tbody><tr data-row-key="1">…</tr></tbody></table></data-grid>` — the authored row is discarded and a GET to `/data?page=1&pageSize=10` fires on connect.
- Smallest fix idea: `initial-result` / `initial-query` JSON attributes (or a `<script type="application/json">` child) read before the first fetch; alternatively, keep the authored rows until the user changes a query.
- Workaround here: enhancement is opt-in at `/customers/grid`; the plain HTML list is the supported path. The grid page starts at page 1 and does not preserve the plain page's query (documented in SPIKE-REPORT).

## data-grid — stale PHP demo server

- Version: data-grid-component 3.10.0 / 3.11.0 (`demo/demo-server.php`).
- Problem: it answers `{"meta":{"total","filtered"},"data":[...]}`, while `parseResult` (`src/data-source.js:350-361`) expects `{"rows":[...],"total":n}`. It also reads only `sort[0]`.
- Fix: align it with `docs/server-data.md` / `demo/server.js`.

## Kaly docs — outdated mentions

- `docs/views.md:205` says `composer require lekoala/kaly-tpl:^0.4`, while `composer.json` suggests `^0.6`.
- `docs/views.md:244` writes `@Module/template`, but the code registers the decamelized module id (`@module/...`).
