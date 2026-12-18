<?php

namespace NorthernExposure\Testimonials;

use NorthernExposure\Testimonials\Admin\PluginSettings;

/**
 * Registers and renders the testimonials listing shortcode shell.
 */
final class TestimonialsShortcode
{
	private const string SHORTCODE_TAG = 'NE_TESTIMONIALS';
	private const string OPTION_NAME   = 'ne_testimonials_settings';

	/**
	 * Register the testimonials shortcode.
	 */
	public static function init(): void
	{
		add_shortcode( self::SHORTCODE_TAG, [ self::class, 'render' ] );
	}

	/**
	 * Return the listing wrapper and configured heading.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @param string|null  $content    Enclosed shortcode content, if any.
	 * @param string       $tag        Shortcode tag.
	 * @return string Shortcode markup.
	 */
	public static function render( array|string $attributes = [], ?string $content = null, string $tag = self::SHORTCODE_TAG ): string
	{
		$defaults = PluginSettings::get_defaults();
		$settings = get_option( self::OPTION_NAME, $defaults );
		$title    = $defaults['page_title'];

		if ( is_array( $settings ) && isset( $settings['page_title'] ) && is_string( $settings['page_title'] ) ) {
			$configured_title = trim( $settings['page_title'] );
			if ( '' !== $configured_title ) {
				$title = $configured_title;
			}
		}

		return '<div class="ne-testimonials"><h2>' . esc_html( $title ) . '</h2></div>';
	}
}
