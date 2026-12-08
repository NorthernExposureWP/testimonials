## Project Layout

- `public/` contains WordPress Core and is the web document root.
- The project-level `wp-content/` directory is at the repository root.
- Custom plugins belong in `wp-content/plugins/`; themes belong in `wp-content/themes/`.
- The root Composer configuration manages WordPress and shared development dependencies. Standalone plugins that ship independently may have their own Composer configuration and runtime `vendor/` directory.

## Composer Responsibilities

This repository supports two independent Composer configurations for standalone plugins that must be distributable on their own:

- The root `composer.json` manages WordPress, shared development dependencies, and development tools such as PHPUnit and PHPStan.
- A plugin's `composer.json` manages its PSR-4 autoloading and runtime dependencies. Its main plugin file loads that plugin's `vendor/autoload.php`.

A released plugin includes its runtime `vendor/` directory and must not depend on the repository's Composer configuration or root `vendor/`. Do not duplicate development tools in plugin Composer configuration unless a real runtime requirement exists. The project WordPress configuration may load the root Composer autoloader for project-level tools or shared development needs; plugin runtime loading remains independent of it.

The plugin path, namespace, and other project-specific architecture decisions for Testimonials v1.0.0 are documented in the [technical specification](technical-specification.md).
