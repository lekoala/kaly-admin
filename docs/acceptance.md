# Acceptance and regression checklist

Use the existing test tooling and actual Kaly HTTP integration. Test semantics rather than implementation details. Use browser smoke tests for enhancement behavior and HTML accessibility where available; record exact commands and unavailable environments.

| ID | Scenario | Expected |
| --- | --- | --- |
| R01 | Duplicate resource key or conflicting route | Explicit configuration failure |
| R02 | Mounted at a non-default prefix | All URLs, forms and navigation work |
| R03 | Anonymous access to custom page/list/data/mutation | Host authentication boundary enforced |
| R04 | Reader vs editor | Reader gets allowed data only; direct mutations denied |
| R05 | Cross-tenant record ID in detail/edit/action | No record disclosure or mutation |
| R06 | Cross-tenant list/filtered count | Rows AND total scoped correctly |
| R07 | Unknown resource/action, unsupported capability | Predictable 404/405/denial; never dynamic invocation |
| Q01 | Valid page/sort/filter/search | Deterministic scoped results |
| Q02 | Unknown key/operator, invalid page, oversized input | Explicit rejection or documented safe bound; no unrestricted query |
| Q03 | Injection-like values | No arbitrary SQL identifiers, no unparameterized query execution |
| Q04 | HTML vs JSON with equivalent query | Same projected record IDs, ordering, count and permissions |
| Q05 | Empty, final and out-of-range pages | Documented consistent behavior, no crash |
| Q06 | External-style data source failure | Safe error response, no private upstream payloads |
| F01 | Valid update | Allowed fields saved; redirect and feedback |
| F02 | Invalid update | Errors and safe submitted values; no mutation |
| F03 | Additional unauthorized fields | Not bound to domain mutation, no mass assignment |
| F04 | Missing/invalid CSRF on mutation | Rejected, no side effect |
| F05 | Stored/untrusted text in cells, labels and errors | Escaped in HTML; safe DOM rendering in grid |
| A01 | Confirmation via GET | No side effect |
| A02 | Authorized archive/retry via POST | Domain service invoked; correct result |
| A03 | Forbidden action or status transition | No side effect; clear failure |
| A04 | Arbitrary return URL or method/class input | No open redirect or arbitrary invocation |
| U01 | JS disabled | Core navigation, list/query links and form/action workflow work |
| U02 | JS enabled | Grid works without duplicate controls, unintended data fetches or lost selection/query state |
| U03 | Narrow viewport / keyboard | Responsive shell, visible focus, usable controls |
| U04 | Cold install | Demo starts with documented PHP steps and distributed frontend assets; no mandatory Node build |
| U05 | Custom settings page | Uses common shell and form without Resource-specific machinery |
| P5 | Second ordinary resource (Products) | List/search/filter/sort, shared create/edit, detail, deactivate with confirmation, nav/permissions; structural duplication measured before any abstraction |

## Release gate

All security and core integration scenarios are mandatory. Browser-specific convenience gaps may be deferred with a documented fallback. No version compatibility claims beyond what was tested. Verify no real secrets or data, no debug output, no unsafe trusted HTML, and no new optional dependency sneaked into runtime. Review dependency inventory and code size separately from test count. A failed gate means revise or explicitly stop; not add complexity just to pass an unnecessary feature.
