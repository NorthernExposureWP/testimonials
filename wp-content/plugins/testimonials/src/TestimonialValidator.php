<?php

namespace NorthernExposure\Testimonials;

/**
 * Validates and sanitizes testimonial data for server-side submission flows.
 */
final class TestimonialValidator
{
	/**
	 * Validate and sanitize unslashed testimonial fields.
	 *
	 * Expected keys are `first_name`, `last_name`, `email`, `company`, and `content`.
	 * The returned array contains the same keys with sanitized string values.
	 *
	 * @param array<string, mixed> $data Unslashed, untrusted testimonial field data.
	 * @return array{first_name: string, last_name: string, email: string, company: string, content: string}|\WP_Error Sanitized data or the first validation error.
	 */
	public static function validate( array $data ): array|\WP_Error
	{
		$fields = [
			'first_name' => [ 'label' => __( 'First Name', 'testimonials' ), 'required' => true, 'limit' => 30 ],
			'last_name'  => [ 'label' => __( 'Last Name', 'testimonials' ), 'required' => true, 'limit' => 30 ],
			'email'      => [ 'label' => __( 'Email', 'testimonials' ), 'required' => true, 'limit' => 50 ],
			'company'    => [ 'label' => __( 'Company', 'testimonials' ), 'required' => false, 'limit' => 100 ],
		];
		$validated = [];

		foreach ( $fields as $key => $field ) {
			$value = $data[ $key ] ?? '';

			if ( ! is_string( $value ) ) {
				return new \WP_Error(
					'invalid_testimonial_field',
					sprintf(
						/* translators: %s: testimonial field label. */
						__( '%s must be text.', 'testimonials' ),
						$field['label']
					),
					[ 'status' => 400, 'field' => $key ]
				);
			}

			$raw_value = $value;
			$value     = 'email' === $key ? sanitize_email( $value ) : sanitize_text_field( $value );

			if ( $field['required'] && '' === $value ) {
				if ( 'email' === $key && '' !== trim( $raw_value ) ) {
					return new \WP_Error(
						'invalid_testimonial_email',
						__( 'Please enter a valid email address.', 'testimonials' ),
						[ 'status' => 400, 'field' => $key ]
					);
				}

				return new \WP_Error(
					'missing_testimonial_field',
					sprintf(
						/* translators: %s: testimonial field label. */
						__( '%s is required.', 'testimonials' ),
						$field['label']
					),
					[ 'status' => 400, 'field' => $key ]
				);
			}

			if ( mb_strlen( $value, 'UTF-8' ) > $field['limit'] ) {
				return new \WP_Error(
					'testimonial_field_too_long',
					sprintf(
						/* translators: 1: testimonial field label, 2: maximum character count. */
						__( '%1$s must not exceed %2$d characters.', 'testimonials' ),
						$field['label'],
						$field['limit']
					),
					[ 'status' => 400, 'field' => $key ]
				);
			}

			if ( 'email' === $key && ! is_email( $value ) ) {
				return new \WP_Error(
					'invalid_testimonial_email',
					__( 'Please enter a valid email address.', 'testimonials' ),
					[ 'status' => 400, 'field' => $key ]
				);
			}

			$validated[ $key ] = $value;
		}

		$content = $data['content'] ?? '';

		if ( ! is_string( $content ) ) {
			return new \WP_Error(
				'invalid_testimonial_field',
				__( 'Testimonial Text must be text.', 'testimonials' ),
				[ 'status' => 400, 'field' => 'content' ]
			);
		}

		$text_content = trim( str_replace( [ "\r\n", "\r" ], "\n", $content ) );

		if ( $text_content !== wp_strip_all_tags( $text_content ) ) {
			return new \WP_Error(
				'invalid_testimonial_markup',
				__( 'Testimonial Text must not contain HTML markup.', 'testimonials' ),
				[ 'status' => 400, 'field' => 'content' ]
			);
		}

		if ( '' === $text_content ) {
			return new \WP_Error(
				'missing_testimonial_field',
				__( 'Testimonial Text is required.', 'testimonials' ),
				[ 'status' => 400, 'field' => 'content' ]
			);
		}

		if ( mb_strlen( $text_content, 'UTF-8' ) > 5000 ) {
			return new \WP_Error(
				'testimonial_field_too_long',
				__( 'Testimonial Text must not exceed 5000 characters.', 'testimonials' ),
				[ 'status' => 400, 'field' => 'content' ]
			);
		}

		$validated['content'] = $text_content;

		return $validated;
	}
}
