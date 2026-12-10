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
				'labels'             => [
					'name'               => __( 'Testimonials', 'testimonials' ),
					'singular_name'      => __( 'Testimonial', 'testimonials' ),
					'menu_name'          => __( 'Testimonials', 'testimonials' ),
					'add_new'            => __( 'Add New', 'testimonials' ),
					'add_new_item'       => __( 'Add New Testimonial', 'testimonials' ),
					'edit_item'          => __( 'Edit Testimonial', 'testimonials' ),
					'new_item'           => __( 'New Testimonial', 'testimonials' ),
					'view_item'          => __( 'View Testimonial', 'testimonials' ),
					'search_items'       => __( 'Search Testimonials', 'testimonials' ),
					'not_found'          => __( 'No testimonials found', 'testimonials' ),
					'not_found_in_trash' => __( 'No testimonials found in Trash', 'testimonials' ),
				],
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

		foreach (
			[
				'_ne_testimonial_first_name',
				'_ne_testimonial_last_name',
				'_ne_testimonial_email',
				'_ne_testimonial_company',
			] as $meta_key
		) {
			register_post_meta(
				'ne_testimonials',
				$meta_key,
				[
					'type'         => 'string',
					'single'       => true,
					'show_in_rest' => false,
				]
			);
		}
	}
}
