<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

use NorthernExposure\Testimonials\TestimonialPostType;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialAdminSaveHandlerTest extends \WP_UnitTestCase
{
	public function test_it_creates_a_testimonial_through_the_classic_admin_save_flow(): void
	{
		require_once ABSPATH . 'wp-admin/includes/post.php';

		global $pagenow;
		global $wp_filter;

		$original_pagenow        = $pagenow ?? null;
		$had_pagenow             = isset( $pagenow );
		$original_request_method = $_SERVER['REQUEST_METHOD'] ?? null;
		$had_request_method      = isset( $_SERVER['REQUEST_METHOD'] );
		$original_post           = $_POST;
		$original_user_id        = get_current_user_id();
		$original_admin_init_hook = $wp_filter['admin_init'] ?? null;
		$admin_init_callbacks     = [
			[ 'wp_admin_headers', 10 ],
			[ 'send_frame_options_header', 10 ],
			[ [ 'WP_Privacy_Policy_Content', 'add_suggested_content' ], 1 ],
			[ [ 'WP_Privacy_Policy_Content', 'text_change_check' ], 100 ],
		];

		try {
			if ( $original_admin_init_hook instanceof \WP_Hook ) {
				$wp_filter['admin_init'] = clone $original_admin_init_hook;
			}

			foreach ( $admin_init_callbacks as [ $callback, $priority ] ) {
				remove_action( 'admin_init', $callback, $priority );
			}

			$user = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
			$user->add_cap( 'edit_testimonials' );
			$user->add_cap( 'publish_testimonials' );
			wp_set_current_user( $user->ID );
			$unique_suffix = str_replace( '-', '', wp_generate_uuid4() );
			$first_name    = 'Ada' . substr( $unique_suffix, 0, 13 );
			$last_name     = 'Lovelace' . substr( $unique_suffix, 13, 13 );

			$creation_started = current_time( 'mysql' );
			$post_id          = self::factory()->post->create(
				[
					'post_type'   => 'ne_testimonials',
					'post_status' => 'auto-draft',
					'post_author' => $user->ID,
				]
			);

			$_SERVER['REQUEST_METHOD'] = 'POST';
			$pagenow                   = 'post.php';
			$_POST                     = wp_slash(
				[
					'action'                      => 'editpost',
					'post_ID'                     => (string) $post_id,
					'post_type'                   => 'ne_testimonials',
					'post_status'                 => 'publish',
					'publish'                     => 'Publish',
					'_wpnonce'                    => wp_create_nonce( 'update-post_' . $post_id ),
					'_ne_testimonial_nonce'       => wp_create_nonce( 'save_testimonial_' . $post_id ),
					'_ne_testimonial_first_name'  => $first_name,
					'_ne_testimonial_last_name'   => $last_name,
					'_ne_testimonial_email'       => 'ada@example.com',
					'_ne_testimonial_company'     => 'Analytical Engines Ltd',
					'content'                     => 'A thoughtful testimonial.',
				]
			);

			do_action( 'admin_init' );
			$saved_post_id = edit_post( $_POST );
			$creation_ended = current_time( 'mysql' );

			self::assertSame( $post_id, $saved_post_id );

			$post = get_post( $post_id );
			self::assertInstanceOf( \WP_Post::class, $post );
			self::assertSame( 'ne_testimonials', $post->post_type );
			self::assertSame( 'publish', $post->post_status );
			self::assertSame( $first_name, get_post_meta( $post_id, '_ne_testimonial_first_name', true ) );
			self::assertSame( $last_name, get_post_meta( $post_id, '_ne_testimonial_last_name', true ) );
			self::assertSame( 'ada@example.com', get_post_meta( $post_id, '_ne_testimonial_email', true ) );
			self::assertSame( 'Analytical Engines Ltd', get_post_meta( $post_id, '_ne_testimonial_company', true ) );
			self::assertSame( 'A thoughtful testimonial.', $post->post_content );
			self::assertSame( $first_name . ' ' . $last_name, $post->post_title );
			self::assertSame( sanitize_title( $first_name . ' ' . $last_name ), $post->post_name );
			self::assertGreaterThanOrEqual( $creation_started, $post->post_date );
			self::assertLessThanOrEqual( $creation_ended, $post->post_date );
		} finally {
			$_POST = $original_post;

			if ( $had_request_method ) {
				$_SERVER['REQUEST_METHOD'] = $original_request_method;
			} else {
				unset( $_SERVER['REQUEST_METHOD'] );
			}

			if ( $had_pagenow ) {
				$pagenow = $original_pagenow;
			} else {
				unset( $pagenow );
			}

			wp_set_current_user( $original_user_id );

			if ( $original_admin_init_hook instanceof \WP_Hook ) {
				$wp_filter['admin_init'] = $original_admin_init_hook;
			} else {
				unset( $wp_filter['admin_init'] );
			}
		}
	}

	public function test_it_updates_an_existing_testimonial_through_the_classic_admin_save_flow(): void
	{
		require_once ABSPATH . 'wp-admin/includes/post.php';

		global $pagenow;
		global $wp_filter;

		$original_pagenow         = $pagenow ?? null;
		$had_pagenow              = isset( $pagenow );
		$original_request_method  = $_SERVER['REQUEST_METHOD'] ?? null;
		$had_request_method       = isset( $_SERVER['REQUEST_METHOD'] );
		$original_post            = $_POST;
		$original_user_id         = get_current_user_id();
		$original_admin_init_hook = $wp_filter['admin_init'] ?? null;
		$admin_init_callbacks     = [
			[ 'wp_admin_headers', 10 ],
			[ 'send_frame_options_header', 10 ],
			[ [ 'WP_Privacy_Policy_Content', 'add_suggested_content' ], 1 ],
			[ [ 'WP_Privacy_Policy_Content', 'text_change_check' ], 100 ],
		];

		try {
			if ( $original_admin_init_hook instanceof \WP_Hook ) {
				$wp_filter['admin_init'] = clone $original_admin_init_hook;
			}

			foreach ( $admin_init_callbacks as [ $callback, $priority ] ) {
				remove_action( 'admin_init', $callback, $priority );
			}

			$user = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
			$user->add_cap( 'edit_testimonials' );
			$user->add_cap( 'publish_testimonials' );
			$user->add_cap( 'edit_published_testimonials' );
			wp_set_current_user( $user->ID );

			$post_id = self::factory()->post->create(
				[
					'post_type'    => 'ne_testimonials',
					'post_status'  => 'publish',
					'post_author'  => $user->ID,
					'post_title'   => 'Initial Testimonial Title',
					'post_content' => 'Initial testimonial content.',
					'post_name'    => 'editorial-profile-' . strtolower( str_replace( '-', '', wp_generate_uuid4() ) ),
				]
			);
			$original_slug = get_post_field( 'post_name', $post_id );

			update_post_meta( $post_id, '_ne_testimonial_first_name', 'InitialFirst' );
			update_post_meta( $post_id, '_ne_testimonial_last_name', 'InitialLast' );
			update_post_meta( $post_id, '_ne_testimonial_email', 'initial@example.test' );
			update_post_meta( $post_id, '_ne_testimonial_company', 'Initial Company' );

			$updated_first_name = 'Grace';
			$updated_last_name  = 'Hopper';
			$updated_email      = 'grace.hopper@example.com';
			$updated_company    = 'Compiler Works';
			$updated_content    = 'A newly updated testimonial with meaningful detail.';

			$_SERVER['REQUEST_METHOD'] = 'POST';
			$pagenow                   = 'post.php';
			$_POST                     = wp_slash(
				[
					'action'                     => 'editpost',
					'post_ID'                    => (string) $post_id,
					'post_type'                  => 'ne_testimonials',
					'post_status'                => 'publish',
					'_wpnonce'                   => wp_create_nonce( 'update-post_' . $post_id ),
					'_ne_testimonial_nonce'      => wp_create_nonce( 'save_testimonial_' . $post_id ),
					'_ne_testimonial_first_name' => $updated_first_name,
					'_ne_testimonial_last_name'  => $updated_last_name,
					'_ne_testimonial_email'      => $updated_email,
					'_ne_testimonial_company'    => $updated_company,
					'content'                    => $updated_content,
				]
			);

			do_action( 'admin_init' );
			$saved_post_id = edit_post( $_POST );

			self::assertSame( $post_id, $saved_post_id );

			$post = get_post( $post_id );
			self::assertInstanceOf( \WP_Post::class, $post );
			self::assertSame( $post_id, $post->ID );
			self::assertSame( 'ne_testimonials', $post->post_type );
			self::assertSame( 'publish', $post->post_status );
			self::assertSame( $updated_first_name, get_post_meta( $post_id, '_ne_testimonial_first_name', true ) );
			self::assertSame( $updated_last_name, get_post_meta( $post_id, '_ne_testimonial_last_name', true ) );
			self::assertSame( $updated_email, get_post_meta( $post_id, '_ne_testimonial_email', true ) );
			self::assertSame( $updated_company, get_post_meta( $post_id, '_ne_testimonial_company', true ) );
			self::assertSame( $updated_content, $post->post_content );
			self::assertSame( $updated_first_name . ' ' . $updated_last_name, $post->post_title );
			self::assertSame( $original_slug, $post->post_name );
		} finally {
			$_POST = $original_post;

			if ( $had_request_method ) {
				$_SERVER['REQUEST_METHOD'] = $original_request_method;
			} else {
				unset( $_SERVER['REQUEST_METHOD'] );
			}

			if ( $had_pagenow ) {
				$pagenow = $original_pagenow;
			} else {
				unset( $pagenow );
			}

			wp_set_current_user( $original_user_id );

			if ( $original_admin_init_hook instanceof \WP_Hook ) {
				$wp_filter['admin_init'] = $original_admin_init_hook;
			} else {
				unset( $wp_filter['admin_init'] );
			}
		}
	}
}
