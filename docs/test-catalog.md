# Test catalog

This catalog describes the expected behavior of Kaly Admin independently of its
test implementations. It is the source of truth for the scenarios the test
suite verifies.

## Identifier conventions

Scenario identifiers are stable references with the following structure:

`<PREFIX><NUMBER>[.<scenario>]`

Examples: `Q04`, `R06.tenant`, `U01.script`.

### Prefixes

| Prefix | Family | Responsibility |
| --- | --- | --- |
| P | Pages | Server-rendered pages, navigation and resource presentation |
| Q | Queries | Search, filtering, sorting, pagination and data sources |
| R | Routing, access and request boundaries | Routing configuration, authentication, authorization, permissions and tenant isolation |
| F | Forms | Form definitions, input allow-lists, validation and re-rendering |
| A | Actions | Mutations, commands and their effects |
| U | User interface and delivery | Progressive enhancement, browser behaviour and installability |

`F` is retained from the original acceptance checklist (forms are a distinct
family here). `R` is broader than "Rights" because the original checklist also
used it for routing and request boundaries. `U04` covers the demo's installability
guarantee because it historically belonged to that family. New prefixes require
an explicit addition to this table.

Classify scenarios according to the behavior they protect, not the technical
mechanism used to verify it. A test may use HTTP, SQL and HTML and still belong
to `R` because the guarantee is tenant isolation.

### Identity rules

- Identifiers are unique within the project.
- Numbers identify behaviors; they do not represent priority or execution order.
- Gaps in numbering are allowed.
- Optional scenario suffixes use lowercase kebab-case.
- A scenario identifier remains stable when its title, implementation or test
  location changes.
- Retired identifiers must not be reassigned to unrelated behaviors.
- Combined identifiers such as `R03/R04` are not supported.
- The identifier grammar is
  `^[A-Z][0-9]{2}(?:\.[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?$`.
- A test name is either an exact catalog identifier or an ordinary test name.
  Names that start with an identifier-like prefix but contain a title, a slash
  or an invalid suffix are rejected rather than silently treated as ordinary.

### Implementation rules

Each executable catalog scenario has a corresponding PHP test definition:

```php
test('Q04', static function (DemoApp $demo): void {
    // Verify the documented behavior.
});
```

The catalog owns the canonical title and expected behavior. PHP owns the
implementation. Datasets may provide multiple execution cases for one scenario.

Ordinary tests without a catalog identifier remain valid. Implementation
completeness indicates whether a documented scenario has a corresponding test.
It does not establish that its assertions are sufficient or that the behavior is
correct.

Run `composer catalog` for the native kaly-tests presence report.
`composer catalog:strict` adds `--require-complete` so missing scenarios fail.
The report consumes a full, unrestricted inventory and acquires no resources.
Kaly-tests validates the catalog during discovery, so a malformed reference
fails normal runs too; keep the catalog and test names in sync.

## P — Pages and presentation

### P01.shell — Shared shell and escaped account label

An authorized editor gets the shared shell, navigation and account label. The
label is escaped rather than rendered as trusted markup.

### P01.nav — Shared navigation marks the active page

Multiple pages share one navigation and each marks only its own entry as
current.

### P02.customers — Tenant-scoped customer list page

The customer list page is tenant-scoped, searchable, filterable and sortable,
and marks its navigation entry as active.

### P02.invoices — Tenant-scoped invoice list page

The invoice page presents a read-only, tenant-scoped external-style source
without assuming an ORM or a writable resource.

### P03.settings — Custom settings page

A custom settings page uses the shared shell, navigation and form tooling
without a resource-specific base class or generic CRUD machinery.

### P05.list — Product list page

The second ordinary resource renders a searchable, filterable and sortable
product list with tenant-scoped rows and totals through the same list transport.

### P05.escape — Product text is escaped

Product text is escaped in the list, detail and form, including values that
contain markup.

### P06.dashboard — Tenant-scoped dashboard

The admin home shows the tenant's key figures (customers, products, outstanding
invoices, failed tasks), what needs attention and the latest changes. Every
figure links to its list, every change links to its record, and record text is
escaped.

### P06.reader — Dashboard shortcuts follow permissions

A reader does not get the product creation shortcut; the target handler still
authorizes its own request.

### P07 — List column presentation options are validated

A list column accepts only data-grid's own formats (`date`, `datetime`,
`number`, `boolean`) and alignments (`start`, `center`, `end`); anything else
fails when the definition is built, not in the browser.

## Q — Queries and data sources

### Q01.defaults — Query defaults and canonical round trip

A valid or absent page, page size, search and sort produce deterministic scoped
results. The parsed query round-trips to data-grid's canonical query shape, and
page size is capped by the resource specification.

### Q01.filters — Multi-column sort and filters

Multi-column sort and supported filters (`in`, `between`, empty and non-empty)
are parsed into the same allow-listed query model.

### Q02.http — Invalid HTTP list queries are rejected or bounded

Unknown query keys, fields, operators and directions are rejected with 400.
Oversized input is rejected or capped as documented, never passed through as an
unrestricted query.

### Q02.parser — Malformed list query structures are rejected

Malformed sort, filter and scalar structures are explicit 400s in the query
parser. The parser never repairs an invalid shape into a broader query.

### Q03 — Injection-like values remain parameterized

Search terms, sort names and filter values containing SQL-like syntax never
become SQL identifiers or unparameterized fragments.

### Q04 — HTML state and JSON return equivalent results

For an identical query, the declarative HTML state block and the JSON endpoint
return the same row identities, ordering and total.

### Q05 — Empty, final and out-of-range pages

Empty results, the final page and a page beyond the end are valid responses with
a consistent total and no crash.

### Q06 — External-style source failure is safe

When an external-style source fails, the response is one safe error and never
contains the upstream payload or private exception details.

### Q07.source — External source reuses the validated list query

The invoice source consumes the same validated `ListQuery` as the SQL-backed
lists rather than maintaining a second query protocol.

## R — Routing, access and request boundaries

### R01 — Duplicate navigation entries fail explicitly

Two navigation entries with the same stable section key are a configuration
error, not a silently deduplicated menu. A destination may be a named route or
a controller/action pair.

### R02 — Mounted at a non-default prefix

The admin can be mounted at another path. Generated URLs, forms, navigation and
the guard follow that prefix, and the old prefix is not still reachable.

### R03.anonymous — Anonymous access is redirected

An anonymous request to the admin scope is redirected to the configured login
page and grants no access.

### R03.no-access — Authenticated user without admin access is forbidden

An authenticated principal without the admin permission receives a denial, not
a partially rendered shell.

### R03.list-data — List and data endpoints enforce the guard

The HTML list and its JSON endpoint apply the same authentication and admin
permission checks as every other admin route.

### R04 — Reader versus editor

A reader can view allowed records but direct edit, archive, retry or settings
mutations are denied. Button visibility is not the authorization boundary.

### R05 — Cross-tenant record identifiers

A record identifier from another tenant, or a malformed identifier, returns
404 for detail, edit and every action, without disclosing existence or
mutating the foreign record.

### R06 — Cross-tenant list rows and totals

Rows and totals belonging to another tenant never appear in list or data
responses. Tenant filtering applies before search, sorting and pagination.

### R07 — Unknown action and unsupported method

Unknown resources or actions are a predictable 404, unsupported methods are a
405, and no route parameter is ever used for dynamic class or method invocation.

### R08.permissions — Create is independent of edit and deactivate

A principal with only `products.create` can create a product and is denied edit
and deactivate through direct requests.

### R09.security — Product mutations enforce permissions, CSRF and tenant scope

Product create, update and deactivate enforce their separate permissions, CSRF
and tenant-scoped lookups. A submitted tenant is ignored in favour of the
authenticated principal.

### R10 — Dashboard figures and activity stay in the tenant

Counts, invoice totals and recent changes on the dashboard come only from the
principal's tenant; another tenant's records, names and identifiers never
appear.

## F — Forms and input handling

### F01 — Valid update

An allowed update persists the submitted fields, redirects with 303 and shows
one flash message after the redirect.

### F02.update — Invalid record update

Invalid input re-renders the form with 422, field errors and safe submitted
values, and mutates nothing.

### F02.login — Unknown login user

An unknown login identifier re-renders the login form with an error and does not
establish an identity.

### F03 — Additional unauthorized fields

Submitted fields outside the `RequestInput` allow-list are ignored and never
reach the domain mutation.

### F04.form — Record mutations require CSRF

Record create, update, archive, retry and deactivate requests without a valid
CSRF token are rejected with no side effect.

### F04.login — Login requires CSRF

Signing in without a valid CSRF token is rejected and grants no identity.

### F04.logout — Logout is a CSRF-protected POST

Logout has no GET side effect, rejects a missing token, and closes admin access
after a valid POST.

### F05 — Stored text is escaped

Stored or untrusted text is escaped in HTML cells, labels, detail pages, form
values and error messages, and is not rendered as trusted markup.

### F06.shared — Create and edit share one form definition

Create and edit use one `ProductForm` definition and one `ProductInput`
allow-list, so the two flows cannot drift.

### F07.context — A refused form keeps its destination and session

A refused create, edit or settings submission re-renders a form that posts to
the same action. Its CSRF token comes from the current session: it is accepted
there and refused in another session. A submitted value outside the form's
fields is never shown again.

### F07.prefix — A refused form follows the mount prefix

Under another admin prefix, a refused form posts to the prefixed action.

### F08 — Unmapped input is a 400, refused input a 422

An input that cannot be mapped onto its DTO (a non-integer price) re-renders
the form with 400, its error and the submitted text. A valid input that the
application refuses, such as a duplicate SKU on edit, re-renders with 422 and
the error on its field.

### F09 — Refused values follow an explicit contract

After a refused submission, `AdminForms` shows each form field as it was sent
(an empty string, `"0"`, `false`, `0`, `null` or a list of choices), the
declared absent value for a field the browser omitted (an unchecked checkbox,
an empty multiple select), and the initial value otherwise or for a nested
shape. Fields outside the form are dropped and the CSRF token is always the
context's. Declaring an absent value for a field the form does not show fails.

## A — Actions and mutations

### A01 — Confirmation via GET has no side effect

The archive and retry confirmation pages render without changing any record.

### A02.archive — Authorized archive via POST

An authorized archive is a POST, invokes the application service and produces
the expected record state.

### A02.retry — Authorized retry via POST

An authorized retry is a POST, invokes the application service and removes the
failed task from the failed list.

### A03 — Impossible transition

An action that is no longer valid, such as a second archive or deactivate,
returns 409 with no side effect.

### A04 — No open redirect or dynamic invocation

No submitted return URL can redirect an action elsewhere, and no request value
selects a class or method to invoke.

### A05.create — Product create and duplicate SKU handling

A product can be created. Invalid input and a duplicate SKU do not persist, and
the duplicate is reported as a form error on `sku`.

### A06.edit — Product edit persists and rejects duplicate SKUs

A valid edit persists and redirects. An edit that would duplicate another SKU is
rejected without mutating the record.

### A07.deactivate — Product deactivation requires confirmation and POST

Deactivation has a GET confirmation without side effect, a POST that changes the
status, and a second POST that returns 409 without a second transition.

## U — User interface and delivery

### U01.script — JavaScript is the supported runtime

The standard list declares its data-grid columns and script (and endpoint for
remote lists) without duplicating search, sort or pagination controls in PHP.
The shell shows one global `noscript` notice instead of a degraded list
implementation.

### U01.grid — Initial list state is preserved

The standard list page can embed the same query and page as its JSON endpoint in
a server-rendered state block. When present, the first enhanced load does not
refetch page one or lose the current sort and filters.

### U02 — JavaScript enhancement works

With JavaScript enabled, the grid loads, sorts, filters and pages without
duplicate controls, unintended data requests or lost selection and query state.
Clicking a row activates its default view action. In the shell, Ctrl/⌘ K
opens the command palette with ranked destinations and the current page's
actions, Escape closes it, the theme choice applies and persists, and a success
message appears in the status bar.

### U03 — Narrow viewport and keyboard

The shell remains usable at narrow widths, focus is visible, and navigation,
forms, dialogs and grid controls are operable from the keyboard.

### U04 — Cold install

The demo starts with the documented PHP steps and distributed frontend assets.
No mandatory Node build, unpublished credential or hidden service is required.

### U05 — Package template override

An application can prepend one `@kaly-admin` template path while composing the
application and override a package template before the first request. Other
package templates still resolve, and a same-named template in the application
module's `@admin` namespace remains independent.

### U06.locale — The interface follows the request language

With a French request, the shell (`lang`, package text, data-grid labels),
navigation, list labels, row actions in JSON, validation errors and flash
messages render in French. English stays the default without a preference.

### U06.choice — A chosen language persists for the session

The demo's language choice is a CSRF-protected POST. It survives sign-in and
wins over the browser preference; an unsupported value changes nothing.

### U06.catalogs — Catalogs are complete in every locale

Every locale of the package and demo catalogs has the same keys as English, and
every typed key the demo uses exists in each of them.
