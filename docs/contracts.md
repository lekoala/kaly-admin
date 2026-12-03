# Proposed contracts — deliberately small

All snippets below are design sketches, not working public API. Verify namespaces, constructor signatures and existing equivalents before implementation. Prefer concrete classes and callables over parallel interfaces and builder DSLs. Do not implement an example simply because it appears here.

## Resource

A resource has an explicit stable key, label and optional icon, a list definition, and optional record/form/actions. A list-only resource should not need dummy CRUD methods. Registration should use the existing module/container facilities without automatically discovering domain entities.

```php
// Illustrative only: names and signatures TBD by the spike.
new Resource(
    name: 'customers',
    label: 'Customers',
    source: $customerList,
    columns: [
        new Column('name', label: 'Name', sortable: true),
        new Column('email', label: 'Email'),
        new Column('status', label: 'Status'),
    ],
    // Optional capabilities, wired explicitly using existing application services.
);
```

Columns declare exposed projected keys, labels and permitted sorting/filtering where relevant. Reuse data-grid format identifiers and options where possible, not a separate formatting DSL. Distinguish machine values from display text when necessary. Do not serialize arbitrary entities or use dotted paths to traverse inaccessible fields. Row IDs are stable and opaque to admin; adapters project only allowed fields.

## Query boundary

```php
// Illustrative shape; names must be reconciled with data-grid.
interface DataSource
{
    public function load(Query $query): PageResult;
}
```

The scope must be part of the call context or bound to the source for this request; never rely on a singleton mutable current user. Prefer explicit context where it improves clarity. A read-only source has no save/delete methods. Do not create a general repository interface or generic SQL compiler. If a callable is enough, start there.

Query represents validated pagination, sort list and filters; optional search only if supported by the resource. Use actual grid protocol as the basis of the transport adapter. Specify page indexing, sort precedence, allowed operators, encoding, null semantics, and how malformed inputs are rejected after inspection. Use bounded positive page sizes and input lengths; unknown sort/filter keys, unsupported operators, conflicting values and malformed payloads should fail clearly (400/422 according to application conventions). Do not silently drop security-sensitive constraints. Implement deterministic ordering (stable tie-breaker where supported) and scoped total count. If a source cannot provide a reliable total, do not invent one: document limitations or defer that source until grid supports the necessary paging contract.

```text
HTML GET params OR grid request
    -> parse and normalize
    -> validate resource allowlist and pagination bounds
    -> authorized / scoped source query
    -> projected PageResult
    -> HTML template OR grid wire response
```

The source maps allowed logical keys to its own safe query implementation and parameterizes inputs. Admin does not decide SQL identifiers or filter all records after loading. Both paths use the same search and sort meaning; do not promise backend-independent case/accent behavior unless verified.

## Record and form boundary

A record lookup occurs through an application-provided, scoped operation (or equivalent policy-checked lookup). Use the same ID normalization in detail, edit and action routes. No generic `find($id)` followed by accidental serialization.

Reuse an existing kaly-forms definition. The application supplies initial values, authorized field set and the update operation. Admin owns the HTTP flow and delegates form processing to existing APIs. No admin field types, entity hydration, persistence hooks or automatic updates of unknown fields.

```text
GET edit: authorize -> scoped lookup -> bind existing form -> render
POST edit: authenticate + CSRF -> scoped lookup + authorize
           -> bind/validate allowed values -> application update service
           -> on success redirect (303); on invalid input render form errors
```

Validation errors keep safe submitted values and render accessible field messages. Business conflicts are handled explicitly (e.g. stale update rejected by domain service); do not add a generic optimistic-locking framework. Never echo sensitive form fields on error. Use configured application error/exception handling, not raw exception messages in HTML or JSON.

## Action boundary

An action has a stable key, label, explicit target scope, authorization and application callable/service. A row action operates on one authorized record. Global actions and bulk selections can wait. An action can optionally require existing kaly-forms parameters or a confirmation page. The confirmation UI is not a security guarantee.

```php
// Sketch: this remains a normal domain service, unaware of the admin UI.
$customerService->archive($customerId, $actor);
```

On execution re-check action existence, authorization and record scope; use CSRF and POST. The service owns transactionality, idempotency where appropriate, and invariants. Admin maps success/error to an appropriate redirect or validation response. Never select arbitrary method names, allow an unvalidated return URL, or replay a mutation on GET. Avoid broad catch-and-ignore.

## Authorization

Resource list permission is separate from row permissions. Conceptually: list, view, create, update and explicit named actions (delete only if enabled). Use actual application authorization API instead of inventing a second policy engine. Deny missing capabilities and policy decisions. Filter navigation and controls using the same policy, but authorize every request independently. An accessible list does not imply an accessible edit. A user allowed to update their own record cannot update another tenant's record by changing an ID.

Use consistent forbidden/not-found behavior according to application policy; avoid leaking cross-tenant record existence, counts or sensitive attributes. Authentication can be supplied by the host; no bundled users/passwords/roles system. Keep admin prefix protected even when new custom pages are mounted.

## Extension seams

1. Register a resource or ordinary custom page explicitly.
2. Reuse/override templates using the existing template mechanism, if needed.
3. Supply application query and domain services using Kaly DI.

These are sufficient for the spike. No event lifecycle, hook catalogue, plugin manager, generic field registry or renderer abstraction unless a demonstrated need survives review.
