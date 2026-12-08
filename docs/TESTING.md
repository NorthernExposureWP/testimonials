# Testing

## Structure

Unit and integration tests are organized at the project level:

```text
tests/
├── bootstrap.php
├── Unit/
└── Integration/
```

`tests/Unit/` and `tests/Integration/` are prepared locations for future tests. They currently contain only `.gitkeep` placeholders; no test cases have been added yet.

Add unit tests under `tests/Unit/` and integration tests under `tests/Integration/`. PHPUnit registers both directories in the root `phpunit.xml`.

Unit tests use PHPUnit and should not require a WordPress installation or database unless a test specifically needs those services. Integration tests use PHPUnit with the WordPress Test Suite and its test environment. Loading the regular development site's `public/wp-load.php` is not a substitute for the WordPress Test Suite.

## Running Tests

Install the project-level Composer development dependencies and use the documented Docker environment. Integration tests additionally require the WordPress Test Suite environment and its test database. Exact test database provisioning commands and bootstrap wiring are implementation details; the regular WordPress setup described in the [README](../README.md) alone does not provide the integration test environment.

Run all tests:

```bash
docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit
```

Run only Unit tests:

```bash
docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit --testsuite Unit
```

Run only Integration tests:

```bash
docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit --testsuite Integration
```

The root `phpunit.xml` currently points PHPUnit at `tests/bootstrap.php` and registers the `Unit` and `Integration` suites. The current `tests/bootstrap.php` loads the root Composer autoloader and the regular development installation through `public/wp-load.php`; that setup is not a WordPress Test Suite environment. When implementing the suites, use a lightweight bootstrap for unit tests and configure integration tests to load the WordPress Test Suite. Do not use `public/wp-load.php` as the integration test suite bootstrap.
