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
		$GLOBALS['wp_settings_errors'] = [];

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
		self::assertSame( [ PluginSettings::class, 'sanitize_settings' ], $registered_settings['ne_testimonials_settings']['sanitize_callback'] );

		delete_option( 'ne_testimonials_settings' );
		Activator::activate();
		self::assertFalse( self::option_exists( 'ne_testimonials_settings' ), 'Activation must not persist the defaults.' );
		self::assertSame( PluginSettings::get_defaults(), get_option( 'ne_testimonials_settings' ) );
	}

	public function test_it_registers_a_manage_options_page_and_all_eight_controls(): void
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
			self::assertSame( [ PluginSettings::class, 'render_field' ], $field['callback'] );
		}

		remove_filter( 'sanitize_option_ne_testimonials_settings', [ PluginSettings::class, 'sanitize_settings' ] );
		update_option(
			'ne_testimonials_settings',
			array_merge( PluginSettings::get_defaults(), [
				'page_title'         => '<script>alert("x")</script>',
				'captcha_secret_key' => 'secret-value',
			] )
		);
		add_filter( 'sanitize_option_ne_testimonials_settings', [ PluginSettings::class, 'sanitize_settings' ] );
		ob_start();
		PluginSettings::render_settings_page();
		$output = ob_get_clean();
		self::assertStringContainsString( 'name="ne_testimonials_settings[page_title]"', $output );
		self::assertStringContainsString( 'name="ne_testimonials_settings[captcha_secret_key]" value=""', $output );
		self::assertStringNotContainsString( 'value="secret-value"', $output );
		self::assertStringContainsString( 'value="&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;"', $output );
		self::assertStringContainsString( "name='option_page'", $output );
		self::assertStringContainsString( 'type="submit"', $output );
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

	public function test_it_sanitizes_valid_values_trims_strings_and_discards_unknown_keys(): void
	{
		$input = [
			'page_title'         => '  My Testimonials  ',
			'per_page'           => '0010',
			'excerpt_length'     => '0150',
			'order'              => ' ASC ',
			'allow_submissions'  => '1',
			'captcha_enabled'    => '1',
			'captcha_site_key'   => '  site-key  ',
			'captcha_secret_key' => '  secret  ',
			'unknown'            => 'must not persist',
		];

		self::assertSame(
			[
				'page_title'         => 'My Testimonials',
				'per_page'           => 10,
				'excerpt_length'     => 150,
				'order'              => 'ASC',
				'allow_submissions'  => true,
				'captcha_enabled'    => true,
				'captcha_site_key'   => 'site-key',
				'captcha_secret_key' => 'secret',
			],
			PluginSettings::sanitize_settings( $input )
		);
	}

	public function test_missing_checkbox_fields_become_false_and_missing_secret_is_preserved(): void
	{
		$previous = array_merge( PluginSettings::get_defaults(), [ 'captcha_secret_key' => 'saved-secret' ] );
		update_option( 'ne_testimonials_settings', $previous );
		$input = [
			'page_title'       => 'Title',
			'per_page'         => '10',
			'excerpt_length'   => '150',
			'order'            => 'DESC',
			'captcha_site_key' => '',
		];

		$result = PluginSettings::sanitize_settings( $input );
		self::assertFalse( $result['allow_submissions'] );
		self::assertFalse( $result['captcha_enabled'] );
		self::assertSame( 'saved-secret', $result['captcha_secret_key'] );
	}

	public function test_invalid_value_or_missing_required_field_rejects_the_whole_option(): void
	{
		$previous = array_merge( PluginSettings::get_defaults(), [ 'page_title' => 'Existing', 'captcha_secret_key' => 'do-not-disclose' ] );
		update_option( 'ne_testimonials_settings', $previous );
		$GLOBALS['wp_settings_errors'] = [];
		$input = [
			'page_title'         => 'New',
			'per_page'           => '12abc',
			'excerpt_length'     => '150',
			'order'              => 'DESC',
			'allow_submissions'  => '1',
			'captcha_enabled'    => '0',
			'captcha_site_key'   => '',
			'captcha_secret_key' => 'attacker-value',
		];

		self::assertSame( $previous, PluginSettings::sanitize_settings( $input ) );
		self::assertNotEmpty( $GLOBALS['wp_settings_errors'] );
		$error_text = wp_json_encode( $GLOBALS['wp_settings_errors'] );
		self::assertStringContainsString( 'Testimonials Per Page', (string) $error_text );
		self::assertStringNotContainsString( 'Allow Testimonial Submissions', (string) $error_text );
		self::assertStringNotContainsString( 'Enable CAPTCHA', (string) $error_text );
		self::assertStringNotContainsString( 'do-not-disclose', (string) $error_text );
		self::assertStringNotContainsString( 'attacker-value', (string) $error_text );

		$GLOBALS['wp_settings_errors'] = [];
		unset( $input['captcha_site_key'] );
		self::assertSame( $previous, PluginSettings::sanitize_settings( $input ) );
		$error_text = wp_json_encode( $GLOBALS['wp_settings_errors'] );
		self::assertStringContainsString( 'CAPTCHA Site Key', (string) $error_text );
	}

	public function test_checkbox_values_and_clear_precedence_are_strict(): void
	{
		$previous = array_merge( PluginSettings::get_defaults(), [ 'captcha_secret_key' => 'saved-secret' ] );
		update_option( 'ne_testimonials_settings', $previous );
		$input = [
			'page_title'         => 'Title',
			'per_page'           => '10',
			'excerpt_length'     => '150',
			'order'              => 'DESC',
			'allow_submissions'  => '1',
			'captcha_enabled'    => '1',
			'captcha_site_key'   => '',
			'captcha_secret_key' => 'replacement',
			'captcha_secret_key_clear' => '1',
		];
		self::assertSame( '', PluginSettings::sanitize_settings( $input )['captcha_secret_key'] );

		$input['allow_submissions'] = 'true';
		$input['captcha_secret_key_clear'] = '0';
		$GLOBALS['wp_settings_errors'] = [];
		$result = PluginSettings::sanitize_settings( $input );
		self::assertFalse( $result['allow_submissions'] );
		self::assertSame( 'replacement', $result['captcha_secret_key'] );
		self::assertSame( [], $GLOBALS['wp_settings_errors'] );
	}

	public function test_numeric_ranges_and_page_title_validation(): void
	{
		$base = [
			'page_title'         => str_repeat( 'x', 1001 ),
			'per_page'           => '100',
			'excerpt_length'     => '1000',
			'order'              => 'ASC',
			'allow_submissions'  => '1',
			'captcha_enabled'    => '1',
			'captcha_site_key'   => '',
			'captcha_secret_key' => '',
		];
		self::assertSame( 100, PluginSettings::sanitize_settings( $base )['per_page'] );
		self::assertSame( 1000, PluginSettings::sanitize_settings( $base )['excerpt_length'] );
		$base['per_page'] = '1';
		$base['excerpt_length'] = '1';
		self::assertSame( 1, PluginSettings::sanitize_settings( $base )['per_page'] );
		self::assertSame( 1, PluginSettings::sanitize_settings( $base )['excerpt_length'] );

		$previous = get_option( 'ne_testimonials_settings', PluginSettings::get_defaults() );
		foreach ( [ '0', '101', '-1', '1.5', '12abc' ] as $bad_number ) {
			$base['per_page'] = $bad_number;
			self::assertSame( $previous, PluginSettings::sanitize_settings( $base ) );
		}
		$base['per_page'] = '10';
		$base['page_title'] = '   ';
		self::assertSame( $previous, PluginSettings::sanitize_settings( $base ) );
	}

	private static function option_exists( string $option_name ): bool
	{
		global $wpdb;

		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name = %s", $option_name ) );
	}
}
