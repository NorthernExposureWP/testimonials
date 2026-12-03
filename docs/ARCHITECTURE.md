## Project Layout

- `public/` contains WordPress Core and is the web document root.
- The project-level `wp-content/` directory is at the repository root.
- Custom plugins belong in `wp-content/plugins/`; themes belong in `wp-content/themes/`.
- Composer dependencies are managed from the repository root in `composer.json` and installed in the root `vendor/` directory.

## Project-level Composer Autoloading

Composer dependencies are managed at the **project level**, not separately inside
each custom plugin. The root `composer.json` does not define PSR-4 mappings for
custom plugins by default. Add a project-level mapping only when a plugin needs
Composer autoloading, for example:

```json
"autoload": {
    "psr-4": {
        "Vendor\\Plugin\\": "wp-content/plugins/plugin-name/"
    }
}
```

For mapped classes to autoload during WordPress execution, load the project-level
Composer autoloader from the generated `public/wp-config.php`:

```php
require_once dirname(__DIR__) . '/vendor/autoload.php';
```

This is also needed for WP-CLI: it uses its **own Composer autoloader** inside the
`wp-cli.phar` and does not automatically load the project's `vendor/autoload.php`.

Therefore, without the `require_once` above:

```bash
./wpcli eval 'var_dump(class_exists(\Vendor\Plugin\ExampleClass::class));'
```

may return:

```text
bool(false)
```

even though the project's Composer autoloader works correctly.

After adding or changing a PSR-4 mapping in the root `composer.json`, regenerate
the Composer autoloader:

```bash
docker compose run --rm \
    -e XDEBUG_MODE=off \
    -w /var/www/html \
    php composer dump-autoload
```

Then verify that the project's class can be autoloaded:

```bash
./wpcli eval 'var_dump(class_exists(\Vendor\Plugin\ExampleClass::class));'
```

Expected result:

```text
bool(true)
```

### Important rule for custom plugins

By convention, custom plugins should not contain their own `composer.json` or
`vendor/` directory, or load Composer using:

```php
require_once __DIR__ . '/vendor/autoload.php';
```

Use the project-level Composer autoloader loaded by `wp-config.php`. A plugin-local
Composer setup should be introduced only when a specific project requirement
justifies that exception.

When a custom plugin needs Composer autoloading:

1. Add its PSR-4 namespace to the root `composer.json`.
2. Run `composer dump-autoload`.
3. Make sure the project-level autoloader is loaded from `wp-config.php`.
4. The plugin can then use its namespaced classes without a local Composer installation.
