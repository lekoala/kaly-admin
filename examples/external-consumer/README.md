# External consumer

A minimal application that installs `lekoala/kaly-admin` through a Composer
path repository and uses no demo classes. It mounts the admin with a stub
identity, one remote AJAX-only list and the package list template.

```sh
cd examples/external-consumer
composer install --no-dev
php -S 127.0.0.1:8098 -t public public/router.php
# http://127.0.0.1:8098/admin/items
```

The HTML action does not load the item source; `/admin/items/data` owns loading. The
list has `ListDefinition::$initialState = false`, so the first request is a
data-grid fetch rather than a server-rendered state block. The consumer is a
release-validation fixture, not a production application.

This fixture requires a Kaly release containing `UrlView::for()`. Until that
release exists, `composer verify:cold` stops with an explicit message; the
consumer can be exercised locally by syncing the staged Kaly `UrlView.php`.
