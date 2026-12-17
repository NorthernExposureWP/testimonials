<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\Admin\PluginSettings;
use NorthernExposure\Testimonials\Activator;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class PluginSettingsTest extends \WP_UnitTestCase
{
	private array $administrator_capabilities = [];

	public function set_up(): void
	{
		parent::set_up();

		$administrator = get_role( 'administrator' );
		self::assertInstanceOf( \WP_Role::class, $administrator );
		foreach ( [
			'edit_testimonials',
			'edit_others_testimonials',
			'publish_testimonials',
			'read_private_testimonials',
			'delete_testimonials',
			'delete_private_testimonials',
			'delete_published_testimonials',
			'delete_others_testimonials',
			'edit_private_testimonials',
			'edit_published_testimonials',
		] as $capability ) {
			$this->administrator_capabilities[ $capability ] = $administrator->capabilities[ $capability ] ?? null;
		}
	}

	public function tear_down(): void
	{
		$administrator = get_role( 'administrator' );
		if ( $administrator instanceof \WP_Role ) {
			foreach ( $this->administrator_capabilities as $capability => $original_value ) {
				if ( null === $original_value ) {
					$administrator->remove_cap( $capability );
				} else {
					$administrator->add_cap( $capability, (bool) $original_value );
				}
			}
		}

		parent::tear_down();
	}

	public function test_it_registers_the_grouped_option_with_approved_defaults_and_no_rest_exposure(): void
	{
		self::assertSame( 10, has_action( 'admin_init', [ PluginSettings::class, 'register_settings' ] ) );
		self::assertSame( 10, has_action( 'admin_menu', [ PluginSettings::class, 'add_settings_page' ] ) );
		PluginSettings::register_settings();

		$registered_settings = get_registered_settings();
		self::assertArrayHasKey( 'ne_testimonials_settings', $registered_settings );
		self::assertSame( 'array', $registered_settings['ne_testimonials_settings']['type'] );
		self::assertFalse( $registered_settings['ne_testimonials_settings']['show_in_rest'] );
		self::assertSame( PluginSettings::get_defaults(), $registered_settings['ne_testimonials_settings']['default'] );

		delete_option( 'ne_testimonials_settings' );
		Activator::activate();
		self::assertFalse( self::option_exists( 'ne_testimonials_settings' ), 'Activation must not persist the defaults.' );
		self::assertSame( PluginSettings::get_defaults(), get_option( 'ne_testimonials_settings' ) );
	}

	public function test_it_registers_a_manage_options_page_and_all_eight_fields_without_controls(): void
	{
		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );
		PluginSettings::register_settings();
		PluginSettings::add_settings_page();

		global $submenu, $wp_settings_fields;

		$settings_menu_entry = null;
		foreach ( $submenu['options-general.php'] ?? [] as $menu_entry ) {
			if ( 'ne-testimonials-settings' === $menu_entry[2] ) {
				$settings_menu_entry = $menu_entry;
				break;
			}
		}

		self::assertIsArray( $settings_menu_entry );
		self::assertSame( 'manage_options', $settings_menu_entry[1] );
		self::assertArrayHasKey( 'ne_testimonials_general', $wp_settings_fields['ne-testimonials-settings'] );

		$fields = $wp_settings_fields['ne-testimonials-settings']['ne_testimonials_general'];
		self::assertEqualsCanonicalizing(
			array_keys( PluginSettings::get_defaults() ),
			array_keys( $fields )
		);

		foreach ( $fields as $field ) {
			self::assertSame( [ PluginSettings::class, 'render_empty_field' ], $field['callback'] );
		}
	}

	public function test_settings_page_callback_checks_manage_options(): void
	{
		wp_set_current_user( 0 );
		ob_start();
		PluginSettings::render_settings_page();
		$output = ob_get_clean();

		self::assertSame( '', $output );

		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );
		ob_start();
		PluginSettings::render_settings_page();
		$output = ob_get_clean();

		self::assertIsString( $output );
		self::assertStringContainsString( '<h1>Testimonials Settings</h1>', $output );
	}

	private static function option_exists( string $option_name ): bool
	{
		global $wpdb;

		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name = %s", $option_name ) );
	}
}
