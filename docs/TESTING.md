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

Add unit tests under `tests/Unit/` and integration tests under `tests/Integration/`.

Unit tests use PHPUnit and should not require a WordPress installation or database unless a test specifically needs those services. Integration tests use PHPUnit with the WordPress Test Suite and its test environment. Loading the regular development site's `public/wp-load.php` is not a substitute for the WordPress Test Suite.

## Running Tests

Install the project-level Composer development dependencies and use the documented Docker environment. The repository has two PHPUnit configurations: `phpunit.xml` is the default configuration and uses `tests/bootstrap.php`; `phpunit.integration.xml` uses `tests/bootstrap-integration.php` to load the WordPress Test Suite bootstrap. The default bootstrap loads the regular development WordPress site, not the WordPress Test Suite, so it cannot run tests that extend `WP_UnitTestCase`. Use the `Unit` suite with the default configuration and `phpunit.integration.xml` for integration tests.

### Integration test setup

The Integration tests use the `wordpress_test` database and `wordpress_test`
database user. Set `MYSQL_TEST_PASSWORD` in `.env` as described in the
[README setup instructions](../README.md#2-create-environment-file). When using
a fresh MySQL data volume, provision the test database and user with:

```bash
docker compose exec -T mysql bash /docker-entrypoint-initdb.d/10-create-test-database.sh
```

The script uses `MYSQL_TEST_PASSWORD` from the MySQL container environment. This
provisioning step is required for a fresh MySQL data volume, but does not need to
be repeated before every test run.

Run tests in the `Unit` suite with the default PHPUnit configuration:

```bash
docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit
```

The bare `phpunit` command uses `phpunit.xml`, which discovers tests in both
the `Unit` and `Integration` directories. Its `tests/bootstrap.php` loads the
regular development WordPress site and does not define `WP_UnitTestCase`, so
running the bare command can fail when it discovers integration tests. Use
`--testsuite Unit` to run tests with this bootstrap.

Run only Unit tests:

```bash
docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit --testsuite Unit
```

Run Integration tests in the WordPress Test Suite environment:

```bash
docker compose exec -T -e XDEBUG_MODE=off -w /var/www/html php vendor/bin/phpunit -c phpunit.integration.xml
```

The `phpunit.integration.xml` configuration uses `tests/bootstrap-integration.php`, which loads the WordPress Test Suite. It is configured to use the dedicated test database through the environment variables in `compose.yaml` and `tests/wp-tests-config.php`.
