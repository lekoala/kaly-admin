# Roadmap — from spike to 0.1

Legend: `[x]` done with evidence in SPIKE-REPORT.md, `[~]` partly done, `[ ]` not started.

Each phase is a reviewable increment, not a requirement to create a PR immediately. The first target is a working spike; the 0.1 public API is decided only after the spike.

## P0 — Evidence and boundaries

- [x] Inspect Kaly, kaly-di, kaly-forms, template integration, Actual CSS, data-grid and kaly-tests releases.
- [x] Identify actual route registration, middleware/auth, CSRF, template overrides, form handling, grid protocol, asset distribution and test APIs.
- [x] Record precise commit/tag references and the minimum compatible versions actually tested.
- [x] Establish a package/demo skeleton matching existing Kaly conventions; keep a single demo app.
- [x] Note what is already available in MyConsultation Next, without requiring that application as a dependency.

**Gate:** no invented interfaces needed merely to bridge an API that already exists. Unresolved prerequisites have an explicit workaround or are marked blockers.

## P1 — Shell and custom page

- [x] Mount under a configurable admin prefix, with explicit registration and a protected group of routes. *(R02: `/staff` mount, old prefix 404, every URL follows)*
- [~] Render navigation, active state, title, content slot, messages and account area using Actual CSS. *(all but messages/flash, deferred until P3 actions need feedback)*
- [x] Add a custom page via normal Kaly controller/handler + shared layout. *(dashboard and settings)*
- [x] Verify asset installation/serving without Node at runtime and document deployment. *(dev server + publisher; README § Assets)*
- [x] Verify unauthenticated / unauthorized behavior and that two different page links work. *(anonymous → 303 login, authenticated-without-access → 403, two active nav states)*

**Gate:** usable layout with no JavaScript and no generated app/router layer.

## P2 — Read-only resources and list transport

- [x] Register one explicit resource (customers). Add minimal list metadata and record link generation. *(app controller + routes + nav + `ListSpec`; no resource class)*
- [x] Implement a scoped query, a page result, allowlisted filters/sorts and capped page size. *(`ListQuery`/`ListSpec`/`ListPage`; tenant scope in the repository; pageSize capped at 100)*
- [x] Render the same data in HTML with GET-based search/filter/sort/pagination and in a data-grid enhanced view. Verify actual data-grid contract and choose one mapping location. *(Q04; one `ListQuery` for both; P7 later replaced the opt-in `/grid` page with the standard list)*
- [x] Verify empty results, out-of-range pages, error handling, stable IDs and safe output. *(Q02/Q03/Q05, escaped markup, stable `id` tie-break)*
- [x] Implement a second read-only source backed by an external-style fake, not SQL. *(invoices; same query, safe 502 on upstream failure — Q06)*

**Gate:** no ORM dependency; the second source requires only application-specific query code, not a change to the admin core. Enhanced and non-enhanced paths produce equivalent authorized results. P7 settled the presentation as one standard list with a no-JS fallback.

## P3 — Forms and domain actions

- [x] Add customer details/edit using existing kaly-forms and application update service. *(F01/F02; `CustomerForm` + `CustomerInput` + repository `update()`)*
- [x] Use existing CSRF mechanism (or application integration if not supplied by Kaly), validation, safe binding, errors and redirect-after-success. *(F01–F04; Kaly CSRF + `InputMapper` + `ValidatableInput`, 422 re-render, 303)*
- [x] Add a single explicit archive action with confirmation, POST and record-level authorization. *(A01–A03; GET confirm has no side effect, POST archives, second attempt 409)*
- [x] Add a failed-task fixture with retry action; no generic task manager. *(A02; failed list, confirmation, POST retry, tenant-scoped)*
- [x] Confirm record-level authorization and scoped lookup across all endpoints. *(R04/R05; reader 403, cross-tenant 404, direct POSTs tested)*
- [x] Add settings as a custom page using kaly-forms; no special settings abstraction. *(P03.settings; same shell/form, validation, persistence, flash)*

**Gate:** actions remain callable from ordinary application code; admin does not implement business logic or a generic persistence mechanism. Invalid and denied requests produce no mutation.

## P4 — Spike review and candidate 0.1

- [x] Verify the four demo cases in docs/reference-app.md. *(tests + curl against `composer serve`; status table in docs/reference-app.md)*
- [~] Run acceptance/security tests, browser smoke tests and dependency compatibility checks. *(37 HTTP/package tests green on PHP 8.3/8.4/8.5; real browser and `--prefer-lowest` still open)*
- [x] Audit dependencies and LOC; remove speculative interfaces, adapters and options. A few thousand lines of PHP/templates at most is a directional target, not a quota. *(src 761 lines / 10 classes; no Resource/ORM/query builder; P4 fixes recorded)*
- [x] Document minimal setup, resource examples, permissions, customization, assets and limitations. *(README + docs/adopting.md + docs/contracts.md + architecture update)*
- [x] Decide whether create/delete add real value immediately. Include explicit create if validated with the customer form; deletion is never assumed (archive is enough for the spike). *(neither in 0.1; archive preserves history; recorded in SPIKE-REPORT)*
- [~] Freeze only the demonstrated public contracts; review before tagging 0.1. *(candidate contracts listed; P5 reopens the freeze; not tagged/published, maintainer approval required)*

## P5 — Productivity exercise (before tagging 0.1)

- [x] Implement a second ordinary resource (Products) without changing the package abstractions: list/search/filter/sort, shared create/edit form, detail, deactivate confirmation, nav and permissions. *(tests/Products.test.php)*
- [x] Compare its structural duplication with Customers, and record absolute lines split by domain/orchestration/presentation. *(docs/p5-productivity.md: 1012 vs 1144 lines; list layer 236/242; 98 % list controller, 65 % controller orchestration, 75 % overall)*
- [x] Decide whether a new primitive is justified. *(no Resource in P5; `ListResponder` + standard templates is the next prototype; kaly-tpl fallback and data-grid SSR both shipped; no third resource)*
- [x] Reintroduce create and prove it before freezing contracts. *(app-owned create + DB-enforced per-tenant SKU uniqueness, 422 on collision; separate create/update/deactivate permissions; delete stays absent)*
- [x] Update to Kaly 0.18.0, kaly-tpl 0.7.0, kaly-forms 0.4.0, kaly-tests 0.8.0, data-grid 3.12.0 and mago 1.63.2, and remove the workarounds they make unnecessary. *(additive asset source; shipped `ActualProfile`; per-file template overrides; grid `data-state`; static closures enforced)*

**Next:** complete P8 release validation (cold install, external consumer, browser harness, lowest dependencies, API inventory) before freezing 0.1.

**Gate:** another developer can install and configure the demo from the docs; all critical tests pass; no hidden build step or implicit record exposure. Unresolved contract/security issues block release, not necessarily the spike report.

## P6a — Test catalog spike (Kaly Admin only)

- [x] Replace `docs/acceptance.md` with a single scenario catalog and update links. *(docs/test-catalog.md)*
- [x] Normalize scenario IDs (`U01.plain`, `U01.grid`, `P05.list`, `R06` versus `Q06`) and use identifier-only PHP test names. *(one definition per scenario)*
- [x] Build a small external comparator over a complete `kaly-tests --plan` document. *(composer catalog; parser and diff covered by tests/TestCatalog.test.php; removed in P6b)*
- [x] Report documented, implemented, missing, unknown, duplicate and uncatalogued entries, with a catalog SHA-256; keep completeness non-blocking and expose `--require-complete`. *(49 documented, 46 implemented, 3 missing, 0 unknown/duplicate)*
- [x] Phase 6b: decide from real use whether kaly-tests needs contract metadata, catalog titles in output, execution status, evidence fingerprints or a registered API. *(adopted native catalog titles and completeness in kaly-tests 0.8.0; execution status and evidence fingerprints remain deferred)*

## P6b — Native catalog adoption

- [x] Replay the 6a catalog on kaly-tests 0.8.0: 49 documented, 46 implemented, 3 missing, 0 unknown/duplicate/uncatalogued; `--require-complete` exits 1 on U02/U03/U04.
- [x] Verify titles in text/plan/run JSON, stable `file::name` identities and history across title edits, unchanged JUnit, and no measurable no-catalog overhead.
- [x] Remove the app comparator (844 lines: CLI script, support classes and tool tests) and point `composer catalog` / `composer catalog:strict` at native `--catalog-check`.

## P7 — Productivity consolidation

- [x] Prototype the standard list in the demo first; use AJAX-first data-grid with optional declarative initial state. *(Customers, Products, Invoices, failed Tasks)*
- [x] Reuse data-grid's native table/configuration/rendering; remove redundant list routes and templates. *(`/customers/grid`, `/products/grid` and eight templates removed)*
- [x] Keep authorization, tenant scope, loading and business operations explicit; no Resource/reflection. *(typed `ListDefinition`/`ListColumn`/`ListAction`; actions carry real URLs)*
- [x] Validate the four list surfaces and measure app LOC, package LOC and customization cost. *(966 → 512 app lines; 490 package lines; total 1002; [docs/p7-productivity.md](docs/p7-productivity.md))*
- [x] Promote only the stable parts into `src/` and revisit `ListSpec`/`ListQuery`/`ListPage`. *(promoted `ListResponder` and value objects/templates; existing list query classes unchanged)*

## P8 — Release validation

- [ ] Automate cold installation and production asset publication.
- [ ] Validate a minimal external consumer without dev dependencies.
- [ ] Add a dev-only browser harness for critical interactions, responsive layout and keyboard navigation.
- [ ] Verify template overrides after Kaly boot.
- [ ] Run lowest-dependency validation and `composer validate --strict`.
- [ ] Check catalog consistency and distinguish automated from manual evidence.
- [ ] Review remaining Mago warnings without suppressing genuine problems.
- [ ] Establish an explicit public API inventory and internal boundaries.
- [ ] Provide a minimal getting-started recipe for an existing Kaly application.

## Later, only when justified

| Candidate | Trigger |
| --- | --- |
| Bulk actions | Real workflow requiring multiple records; explicit bounded selection, per-record authorization, failure semantics |
| Related lists / nested resources | Two real use cases; prefer links and filtered resources first |
| CSV/XLSX export | Reuse baresheet; scope data exactly like the list and handle large datasets |
| Background actions | A real slow operation; reuse kaly-tasks and authorize at appropriate execution boundaries |
| More dashboard components | Repeated layout needs; prefer custom pages and Actual CSS recipes |
| Audit trail | Real application requirement; integrate existing audit services first |
| Public admin API / MCP | Actual consumers and a separate threat model; reuse application services and policies |

## Explicit non-goals

ORM, query builder, CMS/site tree, generic authentication system, custom form DSL, own grid, SPA, mandatory JS build, workflow engine, widget framework, schema compiler, automatic entity discovery, AI assistant, generic plugin marketplace, universal backend adapter. Do not add these to 0.1.
