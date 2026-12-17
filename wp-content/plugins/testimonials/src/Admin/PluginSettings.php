<?php

namespace NorthernExposure\Testimonials\Admin;

/**
 * Registers the plugin settings page and grouped settings option.
 */
final class PluginSettings
{
	private const string OPTION_NAME = 'ne_testimonials_settings';
	private const string PAGE_SLUG   = 'ne-testimonials-settings';
	private const string SECTION_ID  = 'ne_testimonials_general';

	/**
	 * Return the default values for the grouped settings option.
	 */
	public static function get_defaults(): array
	{
		return [
			'page_title'         => 'Testimonials',
			'per_page'           => 10,
			'excerpt_length'     => 150,
			'order'              => 'DESC',
			'allow_submissions'  => true,
			'captcha_enabled'    => false,
			'captcha_site_key'   => '',
			'captcha_secret_key' => '',
		];
	}

	/**
	 * Register the settings page and Settings API fields.
	 */
	public static function init(): void
	{
		add_action( 'admin_menu', [ self::class, 'add_settings_page' ] );
		add_action( 'admin_init', [ self::class, 'register_settings' ] );
	}

	/**
	 * Add the settings page under the Settings menu.
	 */
	public static function add_settings_page(): void
	{
		add_options_page(
			__( 'Testimonials Settings', 'testimonials' ),
			__( 'Testimonials', 'testimonials' ),
			'manage_options',
			self::PAGE_SLUG,
			[ self::class, 'render_settings_page' ]
		);
	}

	/**
	 * Register the grouped option, section, and fields.
	 */
	public static function register_settings(): void
	{
		register_setting(
			self::OPTION_NAME,
			self::OPTION_NAME,
			[
				'type'              => 'array',
				'default'           => self::get_defaults(),
				'show_in_rest'      => false,
			]
		);

		add_settings_section(
			self::SECTION_ID,
			__( 'General Settings', 'testimonials' ),
			'__return_null',
			self::PAGE_SLUG
		);

		$fields = [
			'page_title'         => __( 'Testimonials Page Title', 'testimonials' ),
			'per_page'           => __( 'Testimonials Per Page', 'testimonials' ),
			'excerpt_length'     => __( 'Excerpt Length', 'testimonials' ),
			'order'              => __( 'Sorting Order', 'testimonials' ),
			'allow_submissions'  => __( 'Allow Testimonial Submissions', 'testimonials' ),
			'captcha_enabled'    => __( 'Enable CAPTCHA', 'testimonials' ),
			'captcha_site_key'   => __( 'CAPTCHA Site Key', 'testimonials' ),
			'captcha_secret_key' => __( 'CAPTCHA Secret Key', 'testimonials' ),
		];

		foreach ( $fields as $field_id => $field_label ) {
			add_settings_field(
				$field_id,
				$field_label,
				[ self::class, 'render_empty_field' ],
				self::PAGE_SLUG,
				self::SECTION_ID
			);
		}
	}

	/**
	 * Render the settings page shell; controls are added in Task 4.2.
	 */
	public static function render_settings_page(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Testimonials Settings', 'testimonials' ) . '</h1></div>';
	}

	/**
	 * Register fields without rendering controls until Task 4.2.
	 */
	public static function render_empty_field(): void
	{
	}
}
