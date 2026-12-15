<?php

namespace NorthernExposure\Testimonials;

/**
 * Handles plugin activation.
 */
final class Activator
{
	/**
	 * Run activation tasks.
	 */
	public static function activate(): void
	{
		TestimonialPostType::register_testimonial_post_type();

		$administrator = get_role( 'administrator' );

		if ( null !== $administrator ) {
			$capabilities = [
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
			];

			foreach ( $capabilities as $capability ) {
				$administrator->add_cap( $capability );
			}
		}

		flush_rewrite_rules();
	}
}
