<?php

declare(strict_types=1);

use NorthernExposure\Testimonials\TestimonialsShortcode;

final class TestimonialsShortcodeTest extends WP_UnitTestCase
{
	public function test_shortcode_is_registered(): void
	{
		$this->assertTrue( shortcode_exists( 'NE_TESTIMONIALS' ) );
	}

	public function test_shortcode_returns_configured_heading_in_listing_wrapper(): void
	{
		update_option( 'ne_testimonials_settings', [ 'page_title' => 'Customer stories' ] );

		$this->assertSame(
			'<div class="ne-testimonials"><h2>Customer stories</h2></div>',
			do_shortcode( '[NE_TESTIMONIALS]' )
		);
	}

	/**
	 * @dataProvider invalid_heading_settings
	 */
	public function test_shortcode_uses_default_heading_for_missing_or_invalid_title( mixed $settings ): void
	{
		if ( null === $settings ) {
			delete_option( 'ne_testimonials_settings' );
		} else {
			update_option( 'ne_testimonials_settings', $settings );
		}

		$this->assertSame(
			'<div class="ne-testimonials"><h2>Testimonials</h2></div>',
			do_shortcode( '[NE_TESTIMONIALS]' )
		);
	}

	public static function invalid_heading_settings(): array
	{
		return [
			'missing option'             => [ null ],
			'option is not an array'     => [ 'invalid' ],
			'missing page title'         => [ [] ],
			'page title is not a string' => [ [ 'page_title' => 42 ] ],
			'page title is blank'        => [ [ 'page_title' => " \t\n " ] ],
		];
	}

	public function test_no_testimonials_returns_heading_only_wrapper_without_printing(): void
	{
		delete_option( 'ne_testimonials_settings' );

		ob_start();
		$returned_markup = TestimonialsShortcode::render();
		$printed_output   = ob_get_clean();

		$this->assertSame( '', $printed_output );
		$this->assertSame( '<div class="ne-testimonials"><h2>Testimonials</h2></div>', $returned_markup );
	}

	public function test_heading_is_escaped(): void
	{
		update_option( 'ne_testimonials_settings', [ 'page_title' => '<script>alert(1)</script>' ] );

		$this->assertSame(
			'<div class="ne-testimonials"><h2>&lt;script&gt;alert(1)&lt;/script&gt;</h2></div>',
			do_shortcode( '[NE_TESTIMONIALS]' )
		);
	}
}
