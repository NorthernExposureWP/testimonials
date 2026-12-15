<?php

namespace NorthernExposure\Testimonials\Admin;

/**
 * Registers and renders the testimonial author details meta box.
 */
final class TestimonialMetaBox
{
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
		wp_nonce_field( 'save_testimonial_' . $post->ID, '_ne_testimonial_nonce' );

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

		?>
		<p>
			<label for="testimonial_content"><?php esc_html_e( 'Testimonial Text', 'testimonials' ); ?></label>
			<textarea class="widefat" id="testimonial_content" name="content" rows="10"><?php echo esc_textarea( $post->post_content ); ?></textarea>
		</p>
		<?php
	}
}
