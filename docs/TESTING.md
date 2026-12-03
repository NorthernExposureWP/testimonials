# Testing

## Structure

Unit and integration tests are organized at the project level:

tests/
├── bootstrap.php
├── Unit/
└── Integration/

`tests/Unit/` and `tests/Integration/` are prepared locations for future tests.
They currently contain only `.gitkeep` placeholders; no test cases have been
added yet.

Add unit tests under `tests/Unit/` and integration tests under
`tests/Integration/`. PHPUnit registers both directories in the root
`phpunit.xml`.

## Running Tests

Before running tests:

1. Start the Docker environment with `docker compose up -d --build`.
2. Install Composer dependencies with `docker compose exec -e XDEBUG_MODE=off php composer install`.
3. Complete WordPress setup so `public/wp-config.php` exists and the configured database is available and reachable. See the setup instructions in the [README](../README.md).

Both PHPUnit suites use the project bootstrap configured in `phpunit.xml`.
`tests/bootstrap.php` loads the project Composer autoloader and WordPress via
`public/wp-load.php`, so WordPress and its database must be configured for either
suite.

Run all tests:

docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit

Run only Unit tests:

docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit --testsuite Unit

Run only Integration tests:

docker compose exec -T \
-e XDEBUG_MODE=off \
-w /var/www/html \
php vendor/bin/phpunit --testsuite Integration

PHPUnit uses `tests/bootstrap.php`, which loads both the project Composer
autoloader and WordPress via `public/wp-load.php`.
