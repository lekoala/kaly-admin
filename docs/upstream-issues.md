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

## data-grid — no declarative initial result/query — **resolved in 3.12.0**

- Version: data-grid-component 3.11.0 (`src/data-grid.js`, `setupInitialState`/`setupDataSource`).
- Problem: `initialResult` and `initialQuery` were JS properties only. With `src`, the connected grid refetched and discarded the server-rendered `<tbody>`.
- Resolution: 3.12.0 adds a child `<script type="application/json" data-state>` with `initialQuery` and `initialResult`; the first load adopts the server rows. `demo/ssr.html` demonstrates it. The stale `demo/demo-server.php` was removed at the same time.
- Adopted here: both grid pages embed the state block from the same `ListQuery`/`ListPage` as `/data`, so the enhanced view keeps the current page, sort and filters without a first fetch.

## Kaly docs — outdated mentions

- `docs/views.md:205` says `composer require lekoala/kaly-tpl:^0.4`, while `composer.json` suggests `^0.6`.
- `docs/views.md:244` writes `@Module/template`, but the code registers the decamelized module id (`@module/...`).
