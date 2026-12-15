<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\Activator;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialRestApiTest extends \WP_UnitTestCase
{
	private const PRIVATE_META_KEYS = [
		'_ne_testimonial_first_name',
		'_ne_testimonial_last_name',
		'_ne_testimonial_email',
		'_ne_testimonial_company',
	];

	public function set_up(): void
	{
		parent::set_up();
		\NorthernExposure\Testimonials\TestimonialPostType::register_testimonial_post_type();
	}

	public function test_anonymous_collection_and_single_reads_return_public_fields_without_private_meta(): void
	{
		$post_id = self::factory()->post->create(
			[
				'post_type'   => 'ne_testimonials',
				'post_status' => 'publish',
				'post_name'   => 'rest-public-testimonial',
			]
		);
		$this->addPrivateMeta( $post_id );
		wp_set_current_user( 0 );

		$collection = $this->dispatchRequest( 'GET', '/wp/v2/ne_testimonials' );
		self::assertSame( 200, $collection->get_status() );
		$collection_data = $collection->get_data();
		self::assertIsArray( $collection_data );
		$public_item = null;
		foreach ( $collection_data as $item ) {
			if ( $post_id === $item['id'] ) {
				$public_item = $item;
				break;
			}
		}
		self::assertIsArray( $public_item );
		self::assertSame( $post_id, $public_item['id'] );
		self::assertSame( 'publish', $public_item['status'] );
		self::assertSame( 'rest-public-testimonial', $public_item['slug'] );
		$this->assertPrivateMetaAbsent( $collection_data );

		$item_response = $this->dispatchRequest( 'GET', '/wp/v2/ne_testimonials/' . $post_id );
		self::assertSame( 200, $item_response->get_status() );
		$item_data = $item_response->get_data();
		self::assertSame( $post_id, $item_data['id'] );
		self::assertSame( 'publish', $item_data['status'] );
		self::assertSame( 'rest-public-testimonial', $item_data['slug'] );
		$this->assertPrivateMetaAbsent( $item_data );
		self::assertArrayNotHasKey( 'content', $item_data, 'The CPT does not support the editor feature.' );
	}

	public function test_administrator_cannot_create_testimonials_through_rest(): void
	{
		$this->authenticateAdministrator();
		$before_ids = $this->testimonialIds();

		$response = $this->dispatchRequest( 'POST', '/wp/v2/ne_testimonials', [ 'status' => 'draft' ] );

		$this->assertForbiddenWriteResponse( $response );
		self::assertSame( $before_ids, $this->testimonialIds() );
	}

	public function test_administrator_cannot_update_testimonials_through_rest(): void
	{
		$post_id = self::factory()->post->create(
			[
				'post_type'    => 'ne_testimonials',
				'post_status'  => 'publish',
				'post_name'    => 'rest-update-before',
				'post_content' => 'Original testimonial text',
			]
		);
		$this->authenticateAdministrator();
		$before_ids = $this->testimonialIds();
		$before_post = get_post( $post_id );

		$response = $this->dispatchRequest( 'PUT', '/wp/v2/ne_testimonials/' . $post_id, [ 'slug' => 'rest-update-after' ] );

		$this->assertForbiddenWriteResponse( $response );
		self::assertSame( $before_ids, $this->testimonialIds() );
		self::assertSame( 'rest-update-before', get_post_field( 'post_name', $post_id ) );
		self::assertSame( 'Original testimonial text', get_post_field( 'post_content', $post_id ) );
		self::assertSame( $before_post->post_modified, get_post_field( 'post_modified', $post_id ) );
	}

	private function authenticateAdministrator(): void
	{
		Activator::activate();
		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );
	}

	private function addPrivateMeta( int $post_id ): void
	{
		foreach ( self::PRIVATE_META_KEYS as $meta_key ) {
			update_post_meta( $post_id, $meta_key, 'private-' . $meta_key );
		}
	}

	private function assertPrivateMetaAbsent( mixed $data ): void
	{
		$encoded_data = wp_json_encode( $data );
		self::assertIsString( $encoded_data );
		foreach ( self::PRIVATE_META_KEYS as $meta_key ) {
			self::assertStringNotContainsString( $meta_key, $encoded_data );
		}
	}

	private function assertForbiddenWriteResponse( \WP_REST_Response $response ): void
	{
		self::assertSame( 403, $response->get_status() );
		$data = $response->get_data();
		self::assertSame( 'rest_testimonial_write_forbidden', $data['code'] ?? null );
	}

	private function testimonialIds(): array
	{
		return get_posts(
			[
				'post_type'      => 'ne_testimonials',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			]
		);
	}

	private function dispatchRequest( string $method, string $route, array $body = [] ): \WP_REST_Response
	{
		$request = new \WP_REST_Request( $method, $route );
		if ( [] !== $body ) {
			$request->set_body_params( $body );
		}

		$response = rest_get_server()->dispatch( $request );
		self::assertInstanceOf( \WP_REST_Response::class, $response );
		return $response;
	}
}
