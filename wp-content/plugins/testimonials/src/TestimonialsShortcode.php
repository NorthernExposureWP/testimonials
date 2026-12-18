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
	 * Return the listing wrapper, configured heading, and published testimonials.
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
		$per_page = $defaults['per_page'];
		$order    = $defaults['order'];

		if ( is_array( $settings ) ) {
			if ( isset( $settings['page_title'] ) && is_string( $settings['page_title'] ) ) {
				$configured_title = trim( $settings['page_title'] );
				if ( '' !== $configured_title ) {
					$title = $configured_title;
				}
			}

			if ( isset( $settings['per_page'] ) && ( is_int( $settings['per_page'] ) || ( is_string( $settings['per_page'] ) && ctype_digit( $settings['per_page'] ) ) ) ) {
				$configured_per_page = (int) $settings['per_page'];
				if ( 1 <= $configured_per_page && 100 >= $configured_per_page ) {
					$per_page = $configured_per_page;
				}
			}

			if ( isset( $settings['order'] ) && is_string( $settings['order'] ) && in_array( strtoupper( $settings['order'] ), [ 'ASC', 'DESC' ], true ) ) {
				$order = strtoupper( $settings['order'] );
			}
		}

		$query = new \WP_Query(
			[
				'post_type'      => 'ne_testimonials',
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'orderby'        => 'date',
				'order'          => $order,
			]
		);

		$markup = '<div class="ne-testimonials"><h2 class="ne-testimonials__title">' . esc_html( $title ) . '</h2>';
		$date_format = (string) get_option( 'date_format', 'F j, Y' );

		foreach ( $query->posts as $testimonial ) {
			$first_name = (string) get_post_meta( $testimonial->ID, '_ne_testimonial_first_name', true );
			$last_name  = (string) get_post_meta( $testimonial->ID, '_ne_testimonial_last_name', true );
			$company    = (string) get_post_meta( $testimonial->ID, '_ne_testimonial_company', true );
			$timestamp  = get_post_timestamp( $testimonial );
			$date       = wp_date( $date_format, $timestamp );
			$iso_date   = wp_date( 'c', $timestamp );

			$markup .= '<article class="ne-testimonial">';
			$markup .= '<h3 class="ne-testimonial__author">' . esc_html( trim( $first_name . ' ' . $last_name ) ) . '</h3>';

			if ( '' !== trim( $company ) ) {
				$markup .= '<p class="ne-testimonial__company">' . esc_html( $company ) . '</p>';
			}

			$markup .= '<time class="ne-testimonial__date" datetime="' . esc_attr( $iso_date ) . '">' . esc_html( (string) $date ) . '</time>';
			$markup .= '<div class="ne-testimonial__content">' . nl2br( esc_html( $testimonial->post_content ), false ) . '</div>';
			$markup .= '</article>';
		}

		wp_reset_postdata();

		return $markup . '</div>';
	}
}
