# Kaly Admin — project starter

> A lean, server-first admin toolkit for Kaly applications.
> Assemble existing components. Keep business logic in the application.

**Status:** design proposal / spike, not a released package. API sketches in this bundle are deliberately non-normative. Date: 2026-12-02.

Kaly Admin aims to bring the productivity of SilverStripe ModelAdmin to Kaly without requiring an ORM, a CMS, an SPA, a frontend build or a second form system. It is an optional application-level composition package, not an expansion of Kaly core.

## Start here

1. Read [AGENTS.md](AGENTS.md): constraints and first assignment.
2. Read [ROADMAP.md](ROADMAP.md): small, ordered deliverables and stop/go gates.
3. Read [architecture](docs/architecture.md) and [contracts](docs/contracts.md): proposed boundaries and examples.
4. Use [integration inventory](docs/integrations.md) to verify real dependency APIs before writing code.
5. Follow [reference application](docs/reference-app.md) and [acceptance tests](docs/acceptance.md).
6. Record decisions and evidence in [SPIKE-REPORT.md](SPIKE-REPORT.md).

## Target experience

An application with existing authentication, repositories and forms registers a resource, adds it to the navigation and gets a usable list with links to record pages and allowed actions. A custom administration page is just a normal application page using the admin shell. Existing services remain usable outside admin.

The first successful implementation should be boring: small PHP contracts, existing routing, templates, Actual CSS, data-grid and kaly-forms. No new framework within the framework.

## Status of this bundle

This is a hand-off for an implementation agent, not a package skeleton, installable Composer package or working demo. No dependency versions or current public signatures are asserted; verify them against the checked-out releases. The proposed API and directory names can change during the spike. The architectural constraints should not change without an explicit decision.
