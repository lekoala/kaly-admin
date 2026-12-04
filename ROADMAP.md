# Roadmap

The spike is complete through P8. Candidate 0.1 is not tagged or published. Do
not push, tag or publish without maintainer approval.

## Delivered

- **P0–P4:** guarded admin module, shell/nav, pages, assets without Node,
  tenant-scoped Customers list over SQLite with HTML/JSON parity, invoices
  failure path, forms and explicit record actions, settings, docs.
- **P5:** second resource (Products) with app-owned create, shared form,
  per-tenant SKU uniqueness and separate permissions; no Resource abstraction.
- **P6:** identifier-only test catalog; native kaly-tests 0.8.0 catalog support;
  app comparator removed after 49/46/3 parity at that time.
- **P7:** one standard list responder/template for Customers, Products, Invoices
  and failed Tasks; grid routes and eight templates removed. See
  [p7-productivity.md](docs/p7-productivity.md).
- **Pre-0.1:** server-first, JavaScript-enabled runtime decision. Removed the
  no-JS fallback template, fallback-only query helpers and remote server rows;
  added one global `noscript` notice. List code 1024 → 910 lines (-11.1 %).
- **Pre-0.1 routing:** `Admin::mount()` no longer disables Kaly's convention
  routing. Demo/consumer controllers moved to `Controller` namespaces; mutations
  use HTTP verb suffixes; navigation keys are decoupled from route names;
  destinations accept named routes or controller/action pairs. Demo admin config
  110 → 54 lines. Requires Kaly's staged `UrlView::for()` addition.

## P8 — Release validation

- [x] Minimal external consumer with no demo classes and `--no-dev` install.
- [x] Cold-install and production-asset publication script (`composer verify:cold`).
- [x] Dev-only browser harness for grid interactions, narrow viewport and keyboard.
- [x] Template override integration test (`U05`).
- [x] Lowest-dependency run (`--prefer-lowest --prefer-stable`) green.
- [x] Catalog consistency: 50 documented, 47 implemented, 3 missing.
- [x] Mago review: no errors; remaining warnings are `mixed` assignments in
  PDO/JSON/test boundaries and are documented, not suppressed.
- [x] Public API inventory ([public-api.md](docs/public-api.md)) and minimal
  getting-started recipe ([getting-started.md](docs/getting-started.md)).
- [x] JavaScript-enabled runtime simplification and LOC re-measurement.
- [x] Convention-first routing migration and LOC re-measurement.
- [ ] Release Kaly with `UrlView::for()`, then bump the constraint and rerun
  `composer verify:cold`.
- [ ] Maintainer review and explicit approval for the 0.1 tag/publication.

## Later, only when justified

| Candidate | Trigger |
| --- | --- |
| Adopt Kaly feedback/Flash | Generic upstream primitive available and accepted |
| Bulk actions | Real workflow needing multiple records; explicit bounded selection |
| Related lists / export | Two real use cases; reuse the existing list/query boundary |
| Background actions | A real slow operation; authorize at execution boundaries |
| Public admin API / MCP | Actual consumers and a separate threat model |

## Non-goals

No resource/ORM abstraction, reflection-driven CRUD, generic plugin system,
speculative extension points, delete without retention semantics, or mandatory
Node build. Examples and tools are not package runtime.
