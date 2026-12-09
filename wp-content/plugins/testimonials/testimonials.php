<?php
/**
 * Plugin Name: Testimonials
 * Description: Manage and display customer testimonials.
 * Version: 1.0.0
 * Text Domain: testimonials
 */

defined( 'ABSPATH' ) || exit;

define( 'NE_TESTIMONIALS_VERSION', '1.0.0' );
define( 'NE_TESTIMONIALS_FILE', __FILE__ );
define( 'NE_TESTIMONIALS_DIR', plugin_dir_path( __FILE__ ) );

require_once NE_TESTIMONIALS_DIR . 'vendor/autoload.php';

register_activation_hook( NE_TESTIMONIALS_FILE, [ NorthernExposure\Testimonials\Activator::class, 'activate' ] );
register_deactivation_hook( NE_TESTIMONIALS_FILE, [ NorthernExposure\Testimonials\Deactivator::class, 'deactivate' ] );

NorthernExposure\Testimonials\Plugin::init();
