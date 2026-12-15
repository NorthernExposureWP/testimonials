<?php

namespace NorthernExposure\Testimonials;

/**
 * Registers the testimonial custom post type.
 */
final class TestimonialPostType
{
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
		remove_post_type_support( 'ne_testimonials', 'title' );
		remove_post_type_support( 'ne_testimonials', 'editor' );

		TestimonialMeta::register_post_meta();
	}
}
