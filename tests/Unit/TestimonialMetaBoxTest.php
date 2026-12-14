<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Unit;

use NorthernExposure\Testimonials\Plugin;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialMetaBoxTest extends TestCase
{
	public function test_it_renders_testimonial_content_in_an_escaped_textarea(): void
	{
		$post = new \WP_Post(
			(object) [
				'ID'           => 123,
				'post_content' => '<script>alert("hello")</script> & goodbye',
			]
		);

		ob_start();
		Plugin::render_testimonial_meta_box( $post );
		$output = ob_get_clean();

		self::assertIsString( $output );
		self::assertStringContainsString( '<label for="testimonial_content">Testimonial Text</label>', $output );
		self::assertStringContainsString( 'name="content"', $output );
		self::assertStringContainsString( '&lt;script&gt;alert(&quot;hello&quot;)&lt;/script&gt; &amp; goodbye', $output );
		self::assertStringNotContainsString( '<script>alert', $output );
	}
}
