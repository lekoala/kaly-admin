PHP ?= php
MAGO ?= vendor/bin/mago
KALY_TESTS ?= vendor/bin/kaly-tests

.PHONY: help install serve test test-suite catalog catalog-strict format format-check lint analyze guard demo-publish verify-cold browser

help:
	@printf '%s\n' \
		'make install        Install Composer dependencies' \
		'make serve          Run the demo on http://127.0.0.1:8080/' \
		'make test           Run format/lint/analyze/guard and the test suite' \
		'make test-suite     Run only kaly-tests' \
		'make catalog        Check test catalog presence' \
		'make verify-cold    Verify cold install and the external consumer' \
		'make browser        Run the optional browser harness' \
		'make format         Rewrite PHP files with Mago'

install:
	composer install

serve:
	$(PHP) -S 127.0.0.1:8080 -t examples/demo/public examples/demo/public/index.php

test: format-check lint analyze guard test-suite

test-suite:
	$(KALY_TESTS) --bootstrap=tests/bootstrap.php

catalog:
	$(KALY_TESTS) catalog --bootstrap=tests/bootstrap.php --catalog=docs/test-catalog.md

catalog-strict:
	$(KALY_TESTS) catalog --bootstrap=tests/bootstrap.php --catalog=docs/test-catalog.md --require-complete

format:
	$(MAGO) fmt

format-check:
	$(MAGO) fmt --check

lint:
	$(MAGO) lint --minimum-report-level warning

analyze:
	$(MAGO) analyze

guard:
	$(MAGO) guard

demo-publish:
	$(PHP) examples/demo/bin/publish-assets.php

verify-cold:
	tools/cold-install.sh

browser:
	tools/browser/run.sh
