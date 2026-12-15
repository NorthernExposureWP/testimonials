<?php

namespace NorthernExposure\Testimonials;

/**
 * Registers testimonial metadata.
 */
final class TestimonialMeta
{
	/**
	 * Register testimonial post metadata.
	 */
	public static function register_post_meta(): void
	{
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
