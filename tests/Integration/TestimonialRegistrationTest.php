<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\Activator;
use NorthernExposure\Testimonials\Deactivator;
use NorthernExposure\Testimonials\Plugin;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialRegistrationTest extends \WP_UnitTestCase
{
	private const PRIMITIVE_CAPABILITIES = [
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

	private const NON_GRANTED_CAPABILITIES = [
		'edit_testimonial',
		'read_testimonial',
		'delete_testimonial',
		'read',
	];

	private array $administrator_capabilities = [];

	public function set_up(): void
	{
		parent::set_up();

		$administrator = get_role( 'administrator' );
		self::assertInstanceOf( \WP_Role::class, $administrator );

		foreach ( array_merge( self::PRIMITIVE_CAPABILITIES, self::NON_GRANTED_CAPABILITIES ) as $capability ) {
			$this->administrator_capabilities[ $capability ] = $administrator->capabilities[ $capability ] ?? null;
		}

		// The WordPress test suite resets registered metadata between test cases.
		\NorthernExposure\Testimonials\TestimonialPostType::register_testimonial_post_type();
	}

	public function tear_down(): void
	{
		$administrator = get_role( 'administrator' );

		if ( $administrator instanceof \WP_Role ) {
			foreach ( $this->administrator_capabilities as $capability => $original_value ) {
				if ( null === $original_value ) {
					$administrator->remove_cap( $capability );
				} else {
					$administrator->add_cap( $capability, (bool) $original_value );
				}
			}
		}

		parent::tear_down();
	}

	public function test_it_registers_the_testimonial_post_type_with_expected_runtime_configuration(): void
	{
		$post_type = get_post_type_object( 'ne_testimonials' );
		self::assertInstanceOf( \WP_Post_Type::class, $post_type );

		self::assertSame( 'ne_testimonials', $post_type->name );
		self::assertTrue( $post_type->public );
		self::assertTrue( $post_type->publicly_queryable );
		self::assertTrue( $post_type->show_ui );
		self::assertTrue( $post_type->show_in_rest );
		self::assertFalse( $post_type->has_archive );
		self::assertSame( [], $post_type->taxonomies );
		self::assertSame( 'testimonials', $post_type->rewrite['slug'] );
		self::assertSame( 'testimonial', $post_type->capability_type );
		self::assertTrue( $post_type->map_meta_cap );

		self::assertSame( 'Testimonials', $post_type->labels->menu_name );
		self::assertSame( 'Testimonial', $post_type->labels->singular_name );
		self::assertSame( 'Add New Testimonial', $post_type->labels->add_new_item );
		self::assertSame( 'Edit Testimonial', $post_type->labels->edit_item );

		self::assertFalse( post_type_supports( 'ne_testimonials', 'title' ) );
		self::assertFalse( post_type_supports( 'ne_testimonials', 'editor' ) );

		$capabilities = $post_type->cap;
		self::assertSame( 'edit_testimonial', $capabilities->edit_post );
		self::assertSame( 'read_testimonial', $capabilities->read_post );
		self::assertSame( 'delete_testimonial', $capabilities->delete_post );
		self::assertSame( 'edit_testimonials', $capabilities->edit_posts );
		self::assertSame( 'edit_testimonials', $capabilities->create_posts );
		self::assertSame( 'edit_others_testimonials', $capabilities->edit_others_posts );
		self::assertSame( 'publish_testimonials', $capabilities->publish_posts );
		self::assertSame( 'read_private_testimonials', $capabilities->read_private_posts );
	}

	public function test_it_disables_the_block_editor_only_for_testimonials(): void
	{
		self::assertFalse( apply_filters( 'use_block_editor_for_post_type', true, 'ne_testimonials' ) );
		self::assertTrue( apply_filters( 'use_block_editor_for_post_type', true, 'post' ) );
		self::assertFalse( apply_filters( 'use_block_editor_for_post_type', false, 'page' ) );
	}

	public function test_it_registers_all_testimonial_meta_as_single_private_strings(): void
	{
		$expected_meta_keys = [
			'_ne_testimonial_first_name',
			'_ne_testimonial_last_name',
			'_ne_testimonial_email',
			'_ne_testimonial_company',
		];
		$registered_meta    = get_registered_meta_keys( 'post', 'ne_testimonials' );

		self::assertEqualsCanonicalizing( $expected_meta_keys, array_keys( $registered_meta ) );

		foreach ( $expected_meta_keys as $meta_key ) {
			$args = $registered_meta[ $meta_key ];
			self::assertIsArray( $args, $meta_key );
			self::assertSame( 'string', $args['type'], $meta_key );
			self::assertTrue( $args['single'], $meta_key );
			self::assertFalse( $args['show_in_rest'], $meta_key );
		}
	}

	public function test_activation_grants_testimonial_primitive_capabilities_and_deactivation_retains_them(): void
	{
		$administrator = get_role( 'administrator' );
		self::assertInstanceOf( \WP_Role::class, $administrator );

		Activator::activate();

		foreach ( self::PRIMITIVE_CAPABILITIES as $capability ) {
			self::assertTrue( $administrator->has_cap( $capability ), $capability );
		}

		foreach ( self::NON_GRANTED_CAPABILITIES as $capability ) {
			self::assertSame(
				$this->administrator_capabilities[ $capability ],
				$administrator->capabilities[ $capability ] ?? null,
				$capability . ' must not be granted directly during activation'
			);
		}

		Deactivator::deactivate();

		foreach ( self::PRIMITIVE_CAPABILITIES as $capability ) {
			self::assertTrue( $administrator->has_cap( $capability ), $capability );
		}
	}

	public function test_wordpress_maps_testimonial_meta_capabilities_to_primitive_capabilities(): void
	{
		Activator::activate();
		$user    = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$post_id = self::factory()->post->create(
			[
				'post_type'   => 'ne_testimonials',
				'post_status' => 'publish',
				'post_author' => $user->ID,
			]
		);

		self::assertSame( [ 'edit_published_testimonials' ], map_meta_cap( 'edit_testimonial', $user->ID, $post_id ) );
		self::assertSame( [ 'read' ], map_meta_cap( 'read_testimonial', $user->ID, $post_id ) );
		self::assertSame( [ 'delete_published_testimonials' ], map_meta_cap( 'delete_testimonial', $user->ID, $post_id ) );
		self::assertTrue( user_can( $user, 'edit_testimonial', $post_id ) );
		self::assertTrue( user_can( $user, 'delete_testimonial', $post_id ) );
	}

	public function test_block_editor_filter_method_preserves_other_post_type_values(): void
	{
		self::assertFalse( Plugin::disable_testimonial_block_editor( true, 'ne_testimonials' ) );
		self::assertTrue( Plugin::disable_testimonial_block_editor( true, 'post' ) );
		self::assertFalse( Plugin::disable_testimonial_block_editor( false, 'post' ) );
	}
}
