<?php

declare(strict_types=1);

$database_environment = [
	'name'     => getenv( 'WP_TESTS_DB_NAME' ),
	'user'     => getenv( 'WP_TESTS_DB_USER' ),
	'password' => getenv( 'WP_TESTS_DB_PASSWORD' ),
	'host'     => getenv( 'WP_TESTS_DB_HOST' ),
];

foreach ( $database_environment as $name => $value ) {
	if ( false === $value || '' === $value ) {
		throw new RuntimeException( sprintf( 'The WP_TESTS_DB_%s environment variable must be set.', strtoupper( $name ) ) );
	}
}

if (
	'wordpress_test' !== $database_environment['name'] ||
	'wordpress_test' !== $database_environment['user'] ||
	'mysql' !== $database_environment['host']
) {
	throw new RuntimeException( 'The WordPress Test Suite must use the restricted wordpress_test database account on mysql.' );
}

define( 'DB_NAME', $database_environment['name'] );
define( 'DB_USER', $database_environment['user'] );
define( 'DB_PASSWORD', $database_environment['password'] );
define( 'DB_HOST', $database_environment['host'] );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_';

define( 'ABSPATH', dirname( __DIR__ ) . '/public/' );
define( 'WP_CONTENT_DIR', dirname( __DIR__ ) . '/wp-content' );
define( 'WP_CONTENT_URL', 'http://example.test/wp-content' );

define( 'WP_TESTS_DOMAIN', 'example.test' );
define( 'WP_TESTS_EMAIL', 'admin@example.test' );
define( 'WP_TESTS_TITLE', 'Testimonials Integration Tests' );
define( 'WP_PHP_BINARY', PHP_BINARY );
