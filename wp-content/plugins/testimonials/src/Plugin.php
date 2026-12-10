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
		add_action( 'add_meta_boxes_ne_testimonials', [ self::class, 'add_testimonial_meta_box' ] );
	}

	/**
	 * Add the testimonial author details meta box.
	 */
	public static function add_testimonial_meta_box(): void
	{
		add_meta_box(
			'testimonial_author_details',
			__( 'Author Details', 'testimonials' ),
			[ self::class, 'render_testimonial_meta_box' ],
			'ne_testimonials',
			'normal'
		);
	}

	/**
	 * Render the testimonial author details fields.
	 *
	 * @param \WP_Post $post Current testimonial post.
	 */
	public static function render_testimonial_meta_box( \WP_Post $post ): void
	{
		$fields = [
			'_ne_testimonial_first_name' => __( 'First Name', 'testimonials' ),
			'_ne_testimonial_last_name'  => __( 'Last Name', 'testimonials' ),
			'_ne_testimonial_email'      => __( 'Email', 'testimonials' ),
			'_ne_testimonial_company'    => __( 'Company', 'testimonials' ),
		];

		foreach ( $fields as $meta_key => $label ) {
			$value = get_post_meta( $post->ID, $meta_key, true );
			?>
			<p>
				<label for="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_html( $label ); ?></label>
				<input class="widefat" type="text" id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $value ); ?>">
			</p>
			<?php
		}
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
