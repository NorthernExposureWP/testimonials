<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\Admin\TestimonialMetaBox;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialMetaBoxTest extends \WP_UnitTestCase
{
	public function test_it_renders_escaped_fields_and_a_valid_nonce(): void
	{
		$metadata = [
			'_ne_testimonial_first_name' => 'Ada " <script> & O\'Neil',
			'_ne_testimonial_last_name'  => 'Lovelace " <b> & Co',
			'_ne_testimonial_email'      => 'ada+"&<x>@example.com',
			'_ne_testimonial_company'    => 'Analytical " <img> & Engines',
		];
		$content  = '<script>alert("hello")</script> & goodbye';
		$post_id  = self::factory()->post->create(
			[
				'post_type'    => 'ne_testimonials',
				'post_status'  => 'draft',
				'post_content' => $content,
			]
		);

		foreach ( $metadata as $meta_key => $value ) {
			update_post_meta( $post_id, $meta_key, $value );
		}

		$post = get_post( $post_id );
		self::assertInstanceOf( \WP_Post::class, $post );

		ob_start();
		TestimonialMetaBox::render_testimonial_meta_box( $post );
		$output = ob_get_clean();

		self::assertIsString( $output );
		if ( ! is_string( $output ) ) {
			return;
		}

		self::assertStringContainsString( '<label for="_ne_testimonial_first_name">First Name</label>', $output );
		self::assertStringContainsString( '<label for="_ne_testimonial_last_name">Last Name</label>', $output );
		self::assertStringContainsString( '<label for="_ne_testimonial_email">Email</label>', $output );
		self::assertStringContainsString( '<label for="_ne_testimonial_company">Company</label>', $output );
		self::assertStringContainsString( '<label for="testimonial_content">Testimonial Text</label>', $output );

		foreach ( $metadata as $meta_key => $value ) {
			self::assertStringContainsString( 'value="' . esc_attr( $value ) . '"', $output );
			self::assertStringNotContainsString( $value, $output );
		}

		self::assertStringContainsString( 'name="content"', $output );
		self::assertStringContainsString( esc_textarea( $post->post_content ), $output );
		self::assertStringNotContainsString( '<script>alert', $output );

		self::assertMatchesRegularExpression(
			'/<input type="hidden" id="_ne_testimonial_nonce" name="_ne_testimonial_nonce" value="([^"]+)"\s*\/>/',
			$output
		);
		preg_match(
			'/<input type="hidden" id="_ne_testimonial_nonce" name="_ne_testimonial_nonce" value="([^"]+)"\s*\/>/',
			$output,
			$nonce_matches
		);
		self::assertArrayHasKey( 1, $nonce_matches );
		self::assertNotFalse( wp_verify_nonce( $nonce_matches[1], 'save_testimonial_' . $post_id ) );
	}
}
