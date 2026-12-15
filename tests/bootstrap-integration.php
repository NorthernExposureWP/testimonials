<?php

declare(strict_types=1);

$project_root = dirname( __DIR__ );

require_once $project_root . '/vendor/autoload.php';

$test_suite_directory = getenv( 'WP_TESTS_DIR' );
$expected_test_suite_directory = $project_root . '/vendor/wp-phpunit/wp-phpunit';

if ( false === $test_suite_directory || $expected_test_suite_directory !== rtrim( $test_suite_directory, '/' ) ) {
	throw new RuntimeException( 'WP_TESTS_DIR must point to the installed wp-phpunit/wp-phpunit package.' );
}

$test_config_file = getenv( 'WP_PHPUNIT__TESTS_CONFIG' );
$expected_test_config_file = $project_root . '/tests/wp-tests-config.php';

if ( false === $test_config_file || $expected_test_config_file !== $test_config_file ) {
	throw new RuntimeException( 'WP_PHPUNIT__TESTS_CONFIG must point to tests/wp-tests-config.php.' );
}

$test_functions_file = $test_suite_directory . '/includes/functions.php';
$test_bootstrap_file = $test_suite_directory . '/includes/bootstrap.php';

if ( ! is_file( $test_functions_file ) || ! is_file( $test_bootstrap_file ) ) {
	throw new RuntimeException( 'The WordPress Test Suite bootstrap files were not found in WP_TESTS_DIR.' );
}

require_once $test_functions_file;

$plugin_entry_point = $project_root . '/wp-content/plugins/testimonials/testimonials.php';

if ( ! is_file( $plugin_entry_point ) ) {
	throw new RuntimeException( 'The Testimonials plugin entry point could not be found.' );
}

$callback = static function () use ( $plugin_entry_point ): void {
	require_once $plugin_entry_point;
};

tests_add_filter( 'muplugins_loaded', $callback );

require_once $test_bootstrap_file;
