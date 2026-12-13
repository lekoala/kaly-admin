# Demo application

The reference consumer of Kaly Admin. It runs locally with PHP and SQLite only,
uses synthetic data, and is what the test suite drives.

```sh
# from the repository root
composer install
composer serve   # http://127.0.0.1:8080/
```

The first boot seeds `temp/demo.sqlite`. Delete that file to start over.

## Profiles

| Profile | Tenant | Can |
| --- | --- | --- |
| `alice` | A | Everything: edit customers, create/edit/deactivate products, retry tasks, settings |
| `nina` | A | Enter the admin and create products, nothing else |
| `rita` | A | Read only |
| `bob` | B | Everything, on another tenant's data |
| `victor` | A | Nothing: the admin answers 403 |

Alice's display name contains markup on purpose: it must always appear escaped.

## Languages

The demo runs in English and French. The browser's language decides by default;
the buttons under the sign-in form store a choice for the session. Catalogs are
in `lang/` (`messages`, plus French text for Kaly's `validation` and `input`
violations), and typed keys for navigation and flash messages in `src/I18n/`.
Status badges in the lists keep their raw values: data-grid cannot label them
yet.

## What each section shows

| Section | Pattern |
| --- | --- |
| Dashboard | A custom page: key figures, what needs attention and recent changes from a small read model (`src/Dashboard/Overview.php`) |
| Customers | Remote list, record page, edit form, archive action |
| Products | A second ordinary resource: create and edit share one form, separate permissions for create/edit/deactivate, per-tenant unique SKU |
| Invoices | A read-only list over an external-style source (`FakeInvoiceSource`), with a safe 502 when it fails |
| Tasks | A local list (no endpoint) with a retry action |
| Settings | A custom form page, hidden from users without the permission |

## Where things are

```text
bootstrap.php                       composition shared by the web front controller and tests
modules/Admin/config.php            Admin::mount(): shell, navigation, guard, identity
modules/Admin/src/Controller/       admin controllers (convention routing)
modules/Login/                      demo sign-in with profile cards
src/                                application code: auth, repositories, inputs, forms, read models
templates/admin/                    admin pages referenced as @app-admin/* (records, forms, confirmations, dashboard)
assets/demo.css                     sign-in page styles
bin/publish-assets.php              production asset publication recipe
lang/                               en/fr catalogs of the demo
src/I18n/                           typed translation keys, stored language choice
```

## Walkthrough

1. As `alice`, open Customers. Search, filter and sort, then click a row to
   open the record.
2. Edit the customer with an invalid email and see the 422 re-render (a non-numeric price on a product is a 400). Fix it
   and save: the confirmation appears in the status bar.
3. Archive the customer through its confirmation page.
4. Press <kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>K</kbd>, type `new` on the products
   page and create a product. Try a duplicate SKU.
5. Open Invoices and Tasks, then retry a failed task.
6. Switch the theme from the account menu. Sign out, choose Français and sign
   in again: navigation, lists, forms, errors and messages follow.
7. Sign in as `rita` and `bob`. Actions disappear, another tenant's ids return
   404, and direct POSTs are refused.
