<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Unit;

use NorthernExposure\Testimonials\TestimonialValidator;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialValidatorTest extends TestCase
{
	public function test_it_sanitizes_fields_and_preserves_allowed_markup(): void
	{
		$result = TestimonialValidator::validate(
			[
				'first_name' => ' Ada ',
				'last_name'  => 'Lovelace',
				'email'      => 'ada@example.com',
				'content'    => '<p>A <strong>kind</strong> testimonial.</p><script>alert(1)</script>',
			]
		);

		self::assertIsArray( $result );
		self::assertSame( 'Ada', $result['first_name'] );
		self::assertSame( '', $result['company'] );
		self::assertStringContainsString( '<strong>kind</strong>', $result['content'] );
		self::assertStringNotContainsString( '<script', $result['content'] );
	}

	public function test_it_requires_all_required_fields(): void
	{
		$result = TestimonialValidator::validate( [] );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'missing_testimonial_field', $result->get_error_code() );
	}

	public function test_it_rejects_invalid_email_addresses(): void
	{
		$result = TestimonialValidator::validate( $this->validData( [ 'email' => 'not-an-email' ] ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'invalid_testimonial_email', $result->get_error_code() );
	}

	public function test_it_enforces_name_email_and_company_character_limits(): void
	{
		$overlong_fields = [
			'first_name' => str_repeat( 'a', 31 ),
			'last_name'  => str_repeat( 'b', 31 ),
			'email'      => str_repeat( 'a', 40 ) . '@example.com',
			'company'    => str_repeat( 'c', 101 ),
		];

		foreach ( $overlong_fields as $field => $value ) {
			$result = TestimonialValidator::validate( $this->validData( [ $field => $value ] ) );

			self::assertInstanceOf( \WP_Error::class, $result, $field );
			self::assertSame( 'testimonial_field_too_long', $result->get_error_code(), $field );
		}
	}

	public function test_it_counts_unicode_characters_after_removing_markup_and_decoding_entities(): void
	{
		$valid_content = '<p>' . str_repeat( 'é', 5000 ) . '</p>';
		$valid_result  = TestimonialValidator::validate( $this->validData( [ 'content' => $valid_content ] ) );

		self::assertIsArray( $valid_result );
		self::assertSame( $valid_content, $valid_result['content'] );

		$invalid_result = TestimonialValidator::validate( $this->validData( [ 'content' => str_repeat( 'é', 5001 ) ] ) );
		self::assertInstanceOf( \WP_Error::class, $invalid_result );
		self::assertSame( 'testimonial_field_too_long', $invalid_result->get_error_code() );

		$entity_result = TestimonialValidator::validate( $this->validData( [ 'content' => str_repeat( '&amp;', 5001 ) ] ) );
		self::assertInstanceOf( \WP_Error::class, $entity_result );
		self::assertSame( 'testimonial_field_too_long', $entity_result->get_error_code() );
	}

	/**
	 * Return valid data with any requested overrides.
	 *
	 * @param array<string, string> $overrides Field values to override.
	 * @return array<string, string> Valid testimonial field values.
	 */
	private function validData( array $overrides = [] ): array
	{
		return array_merge(
			[
				'first_name' => 'Ada',
				'last_name'  => 'Lovelace',
				'email'      => 'ada@example.com',
				'company'    => '',
				'content'    => 'An excellent testimonial.',
			],
			$overrides
		);
	}
}
