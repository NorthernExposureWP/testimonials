# WordPress Plugin Development Template

Reusable local development environment for building and testing WordPress plugins.
It provides WordPress Core, Docker, Composer, WP-CLI, and the default WordPress theme.

## Requirements

* Docker Engine
* Docker Compose
* Git

## Setup

### 1. Clone the repository

```bash
git clone <repository-url>
cd <repository-directory>
```

### 2. Create environment file

```bash
cp .env.example .env
```

The example database settings are `MYSQL_DATABASE=wordpress`,
`MYSQL_USER=wordpress`, `MYSQL_PASSWORD=wordpress`, and
`MYSQL_ROOT_PASSWORD=root`. `MYSQL_ROOT_PASSWORD` configures the MySQL server's
root account for MySQL administration; it is not used in the WordPress database
configuration wizard. WordPress uses `MYSQL_DATABASE`, `MYSQL_USER`, and
`MYSQL_PASSWORD`, with `mysql` as the database host. If you change the database
name, user, or password in `.env`, use the matching values in the wizard.

`.env.example` also contains the Integration test database settings. Before
starting MySQL, replace the `MYSQL_TEST_PASSWORD` placeholder in `.env` with a
password of at least 32 characters using only letters, digits, underscores
(`_`), and hyphens (`-`). See [Integration test setup](docs/TESTING.md#integration-test-setup)
for the database provisioning and test commands.

### 3. Start Docker

```bash
docker compose up -d --build
```

### 4. Install Composer dependencies

```bash
docker compose exec -e XDEBUG_MODE=off php composer install
```

### 5. Install WordPress

Open the site in your browser:

```text
http://localhost:8080
```

In the WordPress database configuration wizard, enter the database name, user,
and password from `.env`. Set the database host to `mysql` and leave the table
prefix as `wp_` unless you need a different prefix.

After validating the database connection, WordPress creates
`public/wp-config.php`. If it cannot write the file, it displays the generated
configuration for you to save manually as `public/wp-config.php`.

If you cannot create `public/wp-config.php` because `public/` is owned by root,
run this from the repository root to give the directory to your current user:

```bash
sudo chown "$(id -un):$(id -gn)" public
```

Then create or save `public/wp-config.php` using your editor.

Before clicking **Run the installation**, add the project Composer autoloader
and the project content directory settings to `public/wp-config.php`:

```php
require_once dirname(__DIR__) . '/vendor/autoload.php';

define('WP_CONTENT_DIR', dirname(__DIR__) . '/wp-content');
define('WP_CONTENT_URL', 'http://localhost:8080/wp-content');
```

Then complete the WordPress installation in the browser. The project-level
`wp-content/` directory is exposed by Docker/Apache at `/wp-content/`.

## Project layout

* `public/` contains WordPress Core and is the web document root.
* `wp-content/` at the repository root contains project content, including plugins,
  themes, and uploads. The setup above configures WordPress to use this directory.
* `wp-content/themes/twentytwentyfive/` contains the default WordPress theme.
* `docker/` contains the PHP, Apache, and local server configuration.
* `bin/install.php` installs the Apache rewrite configuration during Composer setup.
* `docs/` and `tests/` contain project architecture guidance and test locations.

The template does not include custom site provisioning or automatic site setup.

## WP-CLI

Use the project wrapper:

```bash
./wpcli core version
./wpcli plugin list
./wpcli theme list
```

The wrapper uses the project's `wp-cli.yml` configuration.

## Composer configuration

The root Composer configuration manages WordPress and shared development
dependencies. The root autoloader is loaded from `public/wp-config.php` for
project-level code and tooling.

Standalone plugins that are distributed independently manage their PSR-4
autoloading and runtime dependencies in a plugin-local `composer.json`. The
plugin's main file loads its own `vendor/autoload.php`; its release includes that
`vendor/` directory and does not depend on the root Composer configuration or
root `vendor/`. Keep PHPUnit, PHPStan, and other development tools in the root
Composer configuration unless a true plugin runtime dependency exists.

See [Composer Responsibilities](docs/ARCHITECTURE.md) for project guidance and
the [technical specification](docs/technical-specification.md) for the
Testimonials v1.0.0 architecture.

## Template architecture

The repository contains a WordPress development environment for plugin projects.

Committed:

* Docker configuration;
* WordPress Core in `public/`;
* project-level WordPress content in `wp-content/`;
* Composer configuration;
* WP-CLI configuration;
* the default WordPress theme;
* PHPUnit and PHPStan configuration.

No custom plugin scaffold or project-specific site content is included.

## Possible issues

### Image uploads

The optional `wordpress_uploads` volume in `compose.yaml` is commented out. If you
enable it, set its service mount target to `/var/www/html/wp-content/uploads`,
which is the active project content directory, and uncomment both the service
mapping and the top-level volume declaration. Then rebuild:

```bash
docker compose up -d --build
```
