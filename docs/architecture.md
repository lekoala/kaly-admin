# Architecture — compose, do not replace

## Ownership

| Concern | Owner |
| --- | --- |
| HTTP, DI, middleware, response, session integration | Kaly / application |
| Principal, permissions, tenant scope | Application |
| Form schema, binding, field rendering | kaly-forms |
| Layout, controls, responsive shell | Actual CSS |
| Enhanced data table | data-grid |
| Templates and escaping | Existing Kaly template integration |
| Resource registration, navigation, HTTP orchestration, view models | kaly-admin |
| Query implementation, persistence, transactions, side effects | Application |

```mermaid
flowchart TD
  HTTP[HTML or grid request] --> K[Kaly routing and middleware]
  K --> A[Admin handler]
  A --> P[Application access policy]
  A --> Q[Application query or domain service]
  A --> F[kaly-forms]
  A --> V[Template / grid response mapping]
  V --> UI[Actual CSS and data-grid]
```

A resource is a logical set of administrable records, not necessarily a model. A custom page is a normal Kaly handler using the shared shell. An action is a named operation bound to an application service. These are concepts, not a requirement for three class hierarchies.

## Proposed package shape (adjust after P0)

```text
src/
  Admin.php             # mounting/configuration if needed
  Resource.php          # explicit metadata and operations
  ResourceRegistry.php  # lookup and duplicate checking, if useful
  Navigation.php        # derived menu with explicit entries/overrides
  Query.php             # validated list request, if no suitable existing type
  PageResult.php        # rows + count
  Action.php            # operation metadata + callable, if justified
  Http/                 # list, detail, edit and action handlers
  View/                 # only necessary view models/helpers
  ...
templates/              # shell, list, detail/form, error/confirmation
assets/                 # minimal integration JS, only if needed
examples/demo/          # single runnable demo
tests/                  # unit, HTTP integration, browser smoke
```

Do not create all these files by default. Begin with the shell and one list, extract shared code only when duplication has become real. Use the actual Kaly naming conventions. Prefer one package with default templates; no separate core/UI/bridge packages in the spike.

## Routes and transport

Illustrative route design (not a prescribed Kaly API):

| Method | Path relative to configured admin prefix | Role |
| --- | --- | --- |
| GET | `/` | Landing or explicit custom page |
| GET | `/{resource}` | HTML list |
| GET | `/{resource}/data` | Internal grid endpoint |
| GET | `/{resource}/{id}` | Record detail or edit form |
| POST | `/{resource}/{id}` | Update, when explicitly enabled |
| GET | `/{resource}/{id}/actions/{action}` | Optional confirmation/parameters, no side effects |
| POST | `/{resource}/{id}/actions/{action}` | Execute explicit action |

Resolve literal segments before record IDs or use separate unambiguous route namespaces, according to the actual router. Reserve slugs and reject duplicates at startup. No destructive GET, no arbitrary class/method resolution from a URL. Use named URL generation where supported. Support configurable prefix and safe ID encoding; no hardcoded `/admin` in templates. Creation is opt-in and may be added after the initial edit flow. Custom pages should not collide with resource routes.

HTML and internal JSON share one validated query and access boundary. JSON is a grid transport, not a general-purpose admin API. Do not design a transport-neutral command bus just for a possible MCP adapter. When future transports arrive, they should call the same application services/policies and receive their own authentication/authorization boundary.

## Presentation

Start with Actual CSS's existing admin/app-shell recipes and current class names; no new design system. Navigation, page title, breadcrumbs where useful, toolbar, content and feedback. Keep custom pages unrestricted. Use the installed template engine's normal override mechanism if available; expose only a small documented set of slots. Use ordinary anchors and forms; enhance only when there is a measured UX benefit. Avoid dual owners of table filters/pagination: one canonical query, one active controller of UI state, fallback markup retained where technically viable.

Ship or reference version-matched upstream distribution assets according to ecosystem conventions; document license/notice obligations and explicit version updates. No mandatory external CDN, automatic production download, or Node pipeline for adopters. No inline arbitrary JavaScript from resource definitions. If a minimal bridge is required, keep it localized and compatible with the project's CSP strategy.

## Lean review questions

- Can an existing dependency already do this?
- Is this abstraction required by at least two concrete cases, or by a necessary boundary (security, transport, ownership)?
- Is this an application responsibility rather than admin behavior?
- Can a custom controller or template solve it more simply?
- Does it work without a frontend build, and can it be tested through ordinary HTTP?
