# Integration inventory and preflight

This bundle has not checked out or executed the current repositories. Links are starting points, not verified compatibility claims. Fill this inventory in P0 and pin only versions actually exercised. Inspect actual source, README, test examples, composer/package metadata and changelogs. Prefer tagged releases unless a specific unreleased fix is justified.

| Component | Starting point | Verify before implementing |
| --- | --- | --- |
| Kaly | https://github.com/lekoala/kaly | Route groups, URL generation, middleware, request/response, authorization/session/CSRF facilities, module conventions |
| kaly-di | https://github.com/lekoala/kaly-di | Explicit service registration, definitions/merging and lifetimes; avoid collection machinery unless already available |
| kaly-forms | https://github.com/lekoala/kaly-forms | Definition reuse, initial values, binding, validation, errors, safe field allowlists, existing Actual CSS integration |
| Template integration | Start from Kaly's docs and examples | Actual available renderer/locator, template namespaces or override mechanism, autoescaping and safe output |
| Actual CSS | https://github.com/lekoala/actual-css | Current app/admin shell, forms and tables, responsive navigation, distribution assets, JS enhancements, theme API |
| data-grid | https://github.com/lekoala/data-grid | Exact remote data source protocol, query/result shapes, filters and operators, row keys/actions, safe formatter behavior, declarative table adoption and lifecycle |
| kaly-tests | https://github.com/lekoala/kaly-tests | Current HTTP and assertions conventions, suitable fixtures, test isolation |
| kaly-tasks | https://github.com/lekoala/kaly-tasks | Future integration only; no dependency needed for fixture retry |
| baresheet | https://github.com/lekoala/baresheet | Future export only; no dependency in spike |

## Evidence to collect

For each required component record tag/commit, PHP/JS version constraints, exact relevant symbols, tested example, license/distribution considerations and blockers. Keep direct dependencies limited to those imported by the admin package, and distinguish runtime Composer dependencies, frontend distribution assets and demo/test dependencies. Do not add a transitive component just to advertise the ecosystem.

### Highest-risk integration: data-grid

Confirm whether remote mode can adopt an already-rendered table and initial query without duplicate requests, duplicated controls or state loss. Check the actual remote request shape, how filter/search values are represented, whether sort is multi-column, what total means and which capabilities are opt-in. Test browser history/back and query synchronization; do not implement a general router in JS. If the component cannot enhance existing HTML cleanly, use an explicit JS opt-in with a functional server-rendered fallback, or ship HTML-only first. Record the tradeoff rather than forking data-grid.

### Forms and templates

Verify that a pre-existing application form is rendered with Actual CSS and can be bound/validated without a parallel schema. Ensure labels, errors, native selects, radios and checkbox groups work with the current renderer. If a missing capability is genuinely upstream, isolate a minimal reproducer; prefer an existing renderer extension or a small upstream fix to a second form renderer. Verify attribute and text escaping, and avoid raw HTML unless explicitly trusted.

### References for product direction

- https://kinetis.dev/blog/posts/kinetis-vector-1-0.html — inspiration: resources shared across UI/REST/MCP; do not adopt the entire stack.
- SilverStripe ModelAdmin — inspiration: straightforward registration and productive list/form workflow; do not reproduce the CMS/ORM coupling.
- Actual CSS Admini demo (locate in the current repository) — starting point for the visual shell; avoid custom admin-only components.
