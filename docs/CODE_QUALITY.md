## PHPStan

Run static analysis:

docker compose run --rm \
-e XDEBUG_MODE=off \
-w /var/www/html \
php composer analyse

PHPStan is configured with a 512 MB memory limit because
WordPress analysis can exceed PHP's default 128 MB CLI limit. It analyzes
project plugins under `wp-content/plugins/` and excludes `vendor/` and `tests/`.
The analysis path remains valid before any custom plugin is added.

## PHP and Coding Style

The root Composer configuration requires PHP 8.4. Symfony Coding Standard is the primary coding style; follow WordPress conventions when working with WordPress APIs. No PHP-CS-Fixer, PHPCS/WPCS, or automated coding-style checker is currently planned.

For standalone plugins, keep runtime Composer dependencies and PSR-4 configuration in the plugin's own Composer configuration. PHPUnit, PHPStan, and other development tools remain project-level dependencies; do not duplicate them in a plugin unless required at runtime. See the [technical specification](technical-specification.md) for the Testimonials v1.0.0 architecture.
