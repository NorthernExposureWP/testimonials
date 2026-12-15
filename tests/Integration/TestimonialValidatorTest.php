<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\TestimonialValidator;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialValidatorTest extends TestCase
{
	public function test_it_sanitizes_fields_and_normalizes_plain_text(): void
	{
		$result = TestimonialValidator::validate(
			[
				'first_name' => ' Ada ',
				'last_name'  => 'Lovelace',
				'email'      => 'ada@example.com',
				'content'    => "\r\n A kind\r\ntestimonial. \r\n",
			]
		);

		self::assertIsArray( $result );
		self::assertSame( 'Ada', $result['first_name'] );
		self::assertSame( '', $result['company'] );
		self::assertSame( "A kind\ntestimonial.", $result['content'] );
	}

	public function test_it_normalizes_mixed_line_endings_and_preserves_internal_line_breaks(): void
	{
		$content = "First line\r\nSecond line\rThird line\nFourth line";
		$result  = TestimonialValidator::validate( $this->validData( [ 'content' => $content ] ) );

		self::assertIsArray( $result );
		self::assertSame( "First line\nSecond line\nThird line\nFourth line", $result['content'] );
	}

	public function test_it_rejects_actual_html_markup_without_stripping_it(): void
	{
		$content = '<strong>Text</strong>';
		$result  = TestimonialValidator::validate( $this->validData( [ 'content' => $content ] ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'invalid_testimonial_markup', $result->get_error_code() );
		self::assertSame( 'content', $result->get_error_data()['field'] );
	}

	public function test_it_accepts_comparison_symbols_and_entity_text_as_plain_text(): void
	{
		foreach ( [ '1 < 2', '5 > 3', '&lt;strong&gt;' ] as $content ) {
			$result = TestimonialValidator::validate( $this->validData( [ 'content' => $content ] ) );

			self::assertIsArray( $result, $content );
			self::assertSame( $content, $result['content'] );
		}
	}

	public function test_it_preserves_backslashes_in_unslashed_testimonial_text(): void
	{
		$content = "It's a C:\\Temp path.";
		$result  = TestimonialValidator::validate( $this->validData( [ 'content' => $content ] ) );

		self::assertIsArray( $result );
		self::assertSame( $content, $result['content'] );
	}

	public function test_it_rejects_empty_text_after_trimming(): void
	{
		$result = TestimonialValidator::validate( $this->validData( [ 'content' => " \r\n\t " ] ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'missing_testimonial_field', $result->get_error_code() );
		self::assertSame( 'content', $result->get_error_data()['field'] );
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

	public function test_it_counts_unicode_characters_in_normalized_plain_text(): void
	{
		$valid_content = str_repeat( 'é', 5000 );
		$valid_result  = TestimonialValidator::validate( $this->validData( [ 'content' => $valid_content ] ) );

		self::assertIsArray( $valid_result );
		self::assertSame( $valid_content, $valid_result['content'] );

		$invalid_result = TestimonialValidator::validate( $this->validData( [ 'content' => str_repeat( 'é', 5001 ) ] ) );
		self::assertInstanceOf( \WP_Error::class, $invalid_result );
		self::assertSame( 'testimonial_field_too_long', $invalid_result->get_error_code() );

		$valid_entity_text   = str_repeat( '&lt;', 1250 );
		$valid_entity_result = TestimonialValidator::validate( $this->validData( [ 'content' => $valid_entity_text ] ) );
		self::assertIsArray( $valid_entity_result );
		self::assertSame( $valid_entity_text, $valid_entity_result['content'] );

		$entity_result = TestimonialValidator::validate( $this->validData( [ 'content' => str_repeat( '&lt;', 1251 ) ] ) );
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
