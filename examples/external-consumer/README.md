# External consumer

A minimal application that installs `lekoala/kaly-admin` through a Composer
path repository and uses no demo classes. It mounts the admin with a stub
identity, one remote AJAX-only list and the package list template. It has no
manual renderer wiring: Kaly uses its zero-configuration kaly-tpl renderer.

```sh
cd examples/external-consumer
composer install --no-dev
php -S 127.0.0.1:8098 -t public public/index.php
# http://127.0.0.1:8098/admin/items
```

The HTML action does not load the item source; `/admin/items/data` owns loading. The
list has `ListDefinition::$initialState = false`, so the first request is a
data-grid fetch rather than a server-rendered state block. The consumer is a
release-validation fixture, not a production application.

`composer verify:cold` installs it from scratch, without development
dependencies, and checks that it renders.
