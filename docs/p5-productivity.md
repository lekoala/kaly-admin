# P5 — Productivity exercise: Products vs Customers

**Question:** with a second, deliberately ordinary resource, is the duplicated
orchestration high enough (≈80 %) to justify another package primitive?

**Answer: no, not yet.** Controller orchestration is **68 %** similar and the
whole demonstrated surface is **78 %** similar. The list endpoints alone are
98 % similar, but they are small and the abstraction would hide the parts that
must stay application-owned (tenant scope, permissions, template, JSON meta).
The two resources stay app code; revisit with a third list.

## What Products adds

`/admin/products` is a normal application resource:

- search (SKU/name), status filter, six sortable columns, GET pagination;
- HTML page and `/products/data` JSON from the same `ListQuery`;
- one shared `ProductForm` for create and edit (same fields/action flow);
- detail page;
- `deactivate` confirmation (GET, no side effect) + POST, second attempt 409;
- nav entry, `products.update` permission for editors, tenant-scoped records;
- opt-in `/products/grid` fallback, same as Customers.

It also reintroduces **create** (`GET /products/new`, `POST /products`) with a
per-tenant unique SKU. A duplicate is a 422 form error, not an exception.

## Measurement

Method: strip comments, imports, `declare`/`<?php` and blank lines; replace
resource nouns (`Customers`/`Products`, `customer`/`product`), field names
(`name`/`sku`/`email`/`priceCents`, `FIELD`) and action names
(`archive`/`deactivate`, `ACTION`); compare the remaining non-blank lines with
`difflib.SequenceMatcher`.

| Layer | Customers | Products | Similarity |
| --- | ---: | ---: | ---: |
| List controller (`*sController`) | 58 | 58 | **98 %** |
| Record controller (`*Controller`) | 129 | 185 | **68 %** |
| Data access (`*Repository`) | 203 | 216 | **74 %** |
| Input DTO (`*Input`) | 18 | 19 | **76 %** |
| Form definition (`*Form`) | 39 | 33 | **67 %** |
| Presentation: list, table, detail, action confirmation | 139 | 145 | **89 %** |
| **All compared code** | **586** | **656** | **78 %** |
| **Controller orchestration only** | **187** | **243** | **68 %** |

The shared form is a different comparison: Customers has an edit-only
`CustomerForm`; Products has a create/edit `ProductForm`. Both are built from
`FormFactory`/`Fields` and a `RequestInput` DTO; the field lists and initial
values differ.

## What is actually duplicated

- `index()` / `grid()` / `data()` / `page()` / `tenant()` in the list
  controllers are almost identical (98 %).
- Sort headers, empty state, pagination and the table fallback are near copies
  (92–95 % for the list templates).
- `show()`/detail shell, `find()` + permission + tenant lookup, form-error
  re-render and flash/303 flow are structurally the same.
- `archive` and `deactivate` share the confirmation-page + POST shape.

## What genuinely differs

- Products needs **create** (empty initial state, create route, duplicate SKU
  error) and has no edit-only assumption; Customers has no create.
- Product fields, formatting and per-tenant SKU uniqueness are domain-specific.
- The record controller is 129 vs 185 non-blank lines: the extra 56 lines are
  the create/duplicate-SKU path, not duplication of Customers.
- Products has `deactivate` semantics; Customers has `archive`. The repository
  mutations and status values differ even though the HTTP shape is the same.

## Decision

**Keep the current contracts; add no primitive in P5.**

- Controller orchestration is below the 80 % threshold, and the extra product
  behavior is real, not accidental copy.
- The only clear duplicate contract is the list transport (98 %), but a
  `ListController`/`ListEndpoint` primitive would need resource-specific
  knowledge: repository type, tenant source, template, JSON meta, filter
  options. At two resources it would save roughly the 50-line `page()`/`render()`
  block while coupling HTTP to templates and risking a forgotten tenant scope.
- `ListQuery`/`ListSpec`/`ListPage` are already the reused primitive; they carry
  the validated query and projection without owning SQL.
- **Create is now demonstrated** as an app-owned flow (route + DTO + form +
  repository + duplicate rule). It does not justify a generic create abstraction
  yet. **Delete remains absent.**

## When to revisit

- A third list resource repeats the 98 % list-controller block.
- A real bug shows the repeated tenant/permission lookup is being forgotten.
- A create flow repeats the same duplicate/uniqueness orchestration in a second
  resource.

Until then, duplication is visible, tested and cheaper than a premature
abstraction.
