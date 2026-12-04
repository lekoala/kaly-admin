# Instructions for implementation agents

## Mission

Build the smallest useful administration layer for Kaly. Prefer reuse, composition and deletion of unnecessary abstractions. The success metric is how little application-specific glue is needed without sacrificing security or ordinary PHP readability.

## Non-negotiable direction

- Kaly owns request handling, DI and application integration. Use existing public APIs; do not fork or duplicate its infrastructure.
- Use Kaly's native convention routing for ordinary administrative pages and HTTP verb suffixes for mutations. Explicit routes remain an escape hatch for exceptional URL layouts or route-specific policy; never add an admin-specific router, resolver, CRUD route generator or Resource abstraction.
- Navigation identity is a stable section key, not a route name. Destinations may be a named route or a controller/action pair; reuse `url()` / `urlFor()` and the template `$url` capability.
- Actual CSS owns the visual vocabulary. data-grid owns enhanced data tables. kaly-forms owns field definitions, binding and form rendering. Use the existing template integration and its escaping rules.
- The application owns identity, authorization decisions, repositories, query semantics, transactions, validation of business invariants and domain operations. Admin coordinates them; it does not invent an ORM or domain layer.
- Server-first HTML, normal links and forms, POST for mutations, no mandatory Node/build pipeline or SPA. JavaScript is required for enhanced admin lists; no parallel frontend application.
- Explicit registration and explicit exposed fields/actions. No reflection-driven CRUD, scanning by default, implicit model exposure, auto-generated SQL or arbitrary field access.
- No new abstraction solely to accommodate a future API, MCP, alternate UI toolkit or ORM. Add a contract only when the spike demonstrates a need.
- Deny access by default. Scope both list and record operations. Check every direct request, not just button visibility. CSRF on mutations; escaping at the output boundary; no mass assignment.
- Follow existing Kaly package conventions for PHP version, namespace, Composer, style, tests and CI after inspecting current repositories. Do not select versions from memory.

## Kaly application skill

Before any framework-facing change, load the repository copy of Kaly's official
application-development skill: [.agents/skills/kaly/SKILL.md](.agents/skills/kaly/SKILL.md)
and the relevant files under `.agents/skills/kaly/references/`. It is a faithful
copy of Kaly's `skills/kaly` bundle for the installed/target Kaly version; the
installed source remains authoritative. Replace the whole bundle when Kaly is
upgraded rather than adapting it locally. Keep kaly-admin-specific guidance in
this file.

- `kaly-admin-starter` is a package consumed by Kaly applications, not a Kaly
  application itself. Its runnable applications live under `examples/`; the
  package owns `src/`, `templates/` and `assets/`.
- Keep `src/` a thin coordination layer. It may use Kaly's public APIs and
  conventions, but must not reimplement routing, DI, views, authentication,
  CSRF or URL generation.
- When a package primitive needs a destination, follow Kaly's existing `url()` /
  `urlFor()` semantics instead of inventing a parallel routing concept.
- Demo applications should model the recommended consumer setup, including
  Kaly's native convention routing. Do not add an admin-specific router,
  resolver, CRUD route generator or `Resource` abstraction.
- Treat the skill as guidance, not as a reason to add abstractions the spike
  does not need.

## Kaly Tests skill

For test design, resource composition, temporary probes, changed-file selection
or reviewing validation output, load
[.agents/skills/kaly-tests/SKILL.md](.agents/skills/kaly-tests/SKILL.md). Follow
this repository's actual commands and conventions:

- `composer test` is the full gate (Mago format/lint/analyze/guard plus the
  suite); `composer test:suite` runs only kaly-tests.
- Tests are `tests/*.test.php` files returning `[test(...)]`; one booted
  `DemoApp` per test comes from `tests/resources.php`.
- Scenario names are bare catalog IDs; `docs/test-catalog.md` owns titles and
  behavior descriptions. `composer catalog` checks inventory presence;
  `composer catalog:strict` treats the three intentional gaps as failures.
- Keep resource setup and cleanup in the lifecycle, not in the test body; use
  throw-away SQLite and the Kaly `TestClient` for real HTTP paths.

## Actual CSS skill

Before changing UI markup or classes, load
[.agents/skills/actual-css/SKILL.md](.agents/skills/actual-css/SKILL.md), its
relevant references and the local
[PROJECT.md](.agents/skills/actual-css/PROJECT.md). The bundle is a faithful copy
of Actual CSS's own skill; project choices stay in `PROJECT.md` and this file.
Prefer existing Actual components (`data-list` for one record's properties,
`table` inside data-grid for cross-record comparison, `cluster`/`stack`/`card`
for layout) before adding application CSS or new classes.

## Server-first, JavaScript-enabled

Kaly Admin is a server-first administration toolkit targeting modern browsers
with JavaScript enabled.

Server-first does not mean JavaScript-free.

JavaScript is an accepted runtime requirement for the administration interface.
Full functionality without JavaScript is explicitly a non-goal.

- Use native HTML and server-rendered templates where appropriate.
- Use data-grid as the primary list presentation and interaction engine.
- Do not duplicate client-side capabilities in PHP merely to support
  JavaScript-disabled browsers.
- Do not introduce fallback routes, templates, controls or execution paths
  solely for no-JavaScript support.
- Keep business logic, validation, authorization and data access server-side.
- Preserve accessibility, keyboard navigation, responsive layouts and
  meaningful loading and failure states.
- Do not require a SPA framework or a frontend build step in consuming
  applications.

Declarative initial state and server-rendered content remain useful capabilities,
but must be justified by performance, simplicity or actual application needs
rather than mandatory progressive enhancement.

## First assignment: spike, not product launch

1. Inspect actual releases and local app examples using docs/integrations.md. Record versions, real signatures and known incompatibilities.
2. Start with a tiny demo: an authorized custom page and a read-only resource. Prove normal HTML links, template registration and static assets without a frontend build.
3. Prove that a data-grid remote request can use the same validated, scoped query as an HTML list. Verify its actual wire format and response behavior rather than guessing.
4. Add one real edit form using kaly-forms and one explicit domain action (archive or retry). Reuse normal application services. Demonstrate denial for direct requests.
5. Add a read-only external-style source and a custom settings page; use fixtures or an in-memory fake rather than real external credentials.
6. Run tests and update SPIKE-REPORT.md, including code size, integration pain, removed abstractions and decisions still open. Stop before generalizing or tagging a release.

## Working method

- Prefer focused commits per milestone; keep dependencies unchanged unless a concrete blocker requires a change.
- Report upstream friction separately with a minimal reproducer; avoid sneaking upstream API redesign into this package.
- Test real HTTP paths, browser interaction and direct forbidden requests. JavaScript-disabled operation is not a test target.
- Do not claim compatibility, performance or test success without evidence. Distinguish implemented, proposed, deferred and blocked.
- Example names in docs are sketches; adapt them to the actual ecosystem. Keep a single source of truth for behavior.
- A small concrete function is better than a plugin system. No interface for every class, no event bus for hypothetical hooks, no generic adapter factory until a second real use demands it.

## Deliverable

A working local spike, runnable demo, tests, concise README and filled SPIKE-REPORT.md. Do not publish, tag, or push unrelated upstream changes without maintainer approval. If integration is more costly than expected, report it and propose a smaller viable scope.

## Current state

P0–P8 are done, including the pre-0.1 JavaScript-enabled simplification and convention-first routing migration: start with [HANDOFF.md](HANDOFF.md) (commands, conventions, traps, next steps). Keep `composer test` green on every commit.
