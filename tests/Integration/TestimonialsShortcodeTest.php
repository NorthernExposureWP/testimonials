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
			'<div class="ne-testimonials"><h2 class="ne-testimonials__title">Customer stories</h2></div>',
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
			'<div class="ne-testimonials"><h2 class="ne-testimonials__title">Testimonials</h2></div>',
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

	public function test_no_testimonials_returns_heading_only_wrapper_without_printing_or_enqueuing_a_script(): void
	{
		delete_option( 'ne_testimonials_settings' );

		ob_start();
		$returned_markup = TestimonialsShortcode::render();
		$printed_output   = ob_get_clean();

		$this->assertSame( '', $printed_output );
		$this->assertSame( '<div class="ne-testimonials"><h2 class="ne-testimonials__title">Testimonials</h2></div>', $returned_markup );
		$this->assertFalse( wp_script_is( 'ne-testimonials-listing', 'registered' ) );
		$this->assertFalse( wp_script_is( 'ne-testimonials-listing', 'enqueued' ) );
	}

	public function test_heading_is_escaped(): void
	{
		update_option( 'ne_testimonials_settings', [ 'page_title' => '<script>alert(1)</script>' ] );

		$this->assertSame(
			'<div class="ne-testimonials"><h2 class="ne-testimonials__title">&lt;script&gt;alert(1)&lt;/script&gt;</h2></div>',
			do_shortcode( '[NE_TESTIMONIALS]' )
		);
	}

	public function test_only_published_testimonials_are_rendered_when_multiple_statuses_coexist(): void
	{
		$published_id = $this->create_testimonial( 'Published', 'Person', 'publish', '2024-01-01 10:00:00' );
		$this->create_testimonial( 'Pending', 'Person', 'pending', '2024-01-02 10:00:00' );
		$this->create_testimonial( 'Draft', 'Person', 'draft', '2024-01-03 10:00:00' );
		$this->create_testimonial( 'Private', 'Person', 'private', '2024-01-04 10:00:00' );
		$this->create_testimonial( 'Trashed', 'Person', 'trash', '2024-01-05 10:00:00' );

		$output = TestimonialsShortcode::render();

		$this->assertStringContainsString( 'Published Person', $output );
		$this->assertStringNotContainsString( 'Pending Person', $output );
		$this->assertStringNotContainsString( 'Draft Person', $output );
		$this->assertStringNotContainsString( 'Private Person', $output );
		$this->assertStringNotContainsString( 'Trashed Person', $output );
		$this->assertSame( 1, substr_count( $output, '<article ' ) );
		$this->assertSame( 'publish', get_post_status( $published_id ) );
	}

	public function test_sorting_uses_configured_order_by_creation_date(): void
	{
		$this->create_testimonial( 'Older', 'Person', 'publish', '2022-01-01 10:00:00' );
		$this->create_testimonial( 'Newer', 'Person', 'publish', '2024-01-01 10:00:00' );

		update_option( 'ne_testimonials_settings', [ 'order' => 'ASC' ] );
		$output = TestimonialsShortcode::render();
		$this->assertLessThan( strpos( $output, 'Newer Person' ), strpos( $output, 'Older Person' ) );

		update_option( 'ne_testimonials_settings', [ 'order' => 'DESC' ] );
		$output = TestimonialsShortcode::render();
		$this->assertLessThan( strpos( $output, 'Older Person' ), strpos( $output, 'Newer Person' ) );
	}

	public function test_shortcode_respects_configured_page_size(): void
	{
		update_option( 'ne_testimonials_settings', [ 'per_page' => 2 ] );
		$this->create_testimonial( 'First', 'Person', 'publish', '2024-01-01 10:00:00' );
		$this->create_testimonial( 'Second', 'Person', 'publish', '2024-01-02 10:00:00' );
		$this->create_testimonial( 'Third', 'Person', 'publish', '2024-01-03 10:00:00' );

		$output = TestimonialsShortcode::render();

		$this->assertSame( 2, substr_count( $output, '<article ' ) );
		$this->assertStringContainsString( 'Third Person', $output );
		$this->assertStringContainsString( 'Second Person', $output );
		$this->assertStringNotContainsString( 'First Person', $output );
	}

	public function test_testimonial_uses_semantic_markup_metadata_date_and_escaped_plain_text(): void
	{
		update_option( 'date_format', 'Y-m-d' );
		$post_id = $this->create_testimonial( 'Ada <script>', 'Lovelace & Co', 'publish', '2024-02-03 10:00:00' );
		update_post_meta( $post_id, '_ne_testimonial_company', 'Analytical <Engines>' );
		update_post_meta( $post_id, '_ne_testimonial_email', 'private@example.test' );
		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => "First line <b>bold</b>\nSecond line & more",
			]
		);
		$post      = get_post( $post_id );
		$timestamp = get_post_timestamp( $post );
		$output    = TestimonialsShortcode::render();

		$this->assertStringContainsString( '<article class="ne-testimonial">', $output );
		$this->assertStringContainsString( '<h3 class="ne-testimonial__author">Ada &lt;script&gt; Lovelace &amp; Co</h3>', $output );
		$this->assertStringContainsString( '<p class="ne-testimonial__company">Analytical &lt;Engines&gt;</p>', $output );
		$this->assertStringContainsString( '<time class="ne-testimonial__date" datetime="' . esc_attr( wp_date( 'c', $timestamp ) ) . '">' . wp_date( 'Y-m-d', $timestamp ) . '</time>', $output );
		$this->assertStringContainsString( "<div class=\"ne-testimonial__content\">First line &lt;b&gt;bold&lt;/b&gt;<br>\nSecond line &amp; more</div>", $output );
		$this->assertStringNotContainsString( 'private@example.test', $output );
	}

	public function test_empty_company_is_omitted(): void
	{
		$this->create_testimonial( 'No', 'Company', 'publish', '2024-01-01 10:00:00' );

		$this->assertStringNotContainsString( 'ne-testimonial__company', TestimonialsShortcode::render() );
	}

	private function create_testimonial( string $first_name, string $last_name, string $status, string $date ): int
	{
		$post_id = self::factory()->post->create(
			[
				'post_type'   => 'ne_testimonials',
				'post_status' => $status,
				'post_date'   => $date,
				'post_title'  => $first_name . ' ' . $last_name,
				'post_content' => 'A testimonial.',
			]
		);

		update_post_meta( $post_id, '_ne_testimonial_first_name', $first_name );
		update_post_meta( $post_id, '_ne_testimonial_last_name', $last_name );
		update_post_meta( $post_id, '_ne_testimonial_company', '' );
		update_post_meta( $post_id, '_ne_testimonial_email', 'private@example.test' );

		return $post_id;
	}
}
