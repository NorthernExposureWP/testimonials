<?php

namespace NorthernExposure\Testimonials;

/**
 * Coordinates plugin startup.
 */
final class Plugin
{
	/**
	 * Start the plugin.
	 */
	public static function init(): void
	{
		add_action( 'init', [ self::class, 'register_testimonial_post_type' ] );
	}

	/**
	 * Register the testimonial custom post type.
	 */
	public static function register_testimonial_post_type(): void
	{
		register_post_type(
			'ne_testimonials',
			[
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'has_archive'        => false,
				'taxonomies'         => [],
				'rewrite'            => [ 'slug' => 'testimonials' ],
				'capability_type'    => [ 'testimonial', 'testimonials' ],
				'map_meta_cap'       => true,
			]
		);
	}
}
