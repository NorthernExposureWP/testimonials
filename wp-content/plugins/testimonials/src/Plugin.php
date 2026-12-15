<?php

namespace NorthernExposure\Testimonials;

/**
 * Coordinates plugin startup.
 */
final class Plugin
{
	/**
	 * Start the plugin.
	 */
	public static function init(): void
	{
		add_action( 'admin_init', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminSaveHandler::class, 'intercept_testimonial_admin_save' ], 1 );
		add_action( 'admin_notices', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminSaveHandler::class, 'render_testimonial_validation_notice' ] );
		add_action( 'init', [ TestimonialPostType::class, 'register_testimonial_post_type' ] );
		add_filter( 'rest_pre_insert_ne_testimonials', [ self::class, 'reject_testimonial_rest_write' ], 10, 3 );
		add_filter( 'use_block_editor_for_post_type', [ self::class, 'disable_testimonial_block_editor' ], 10, 2 );
		add_action( 'add_meta_boxes_ne_testimonials', [ \NorthernExposure\Testimonials\Admin\TestimonialMetaBox::class, 'add_testimonial_meta_box' ] );
		add_action( 'save_post_ne_testimonials', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminSaveHandler::class, 'save_testimonial_meta' ], 10, 2 );
		add_filter( 'manage_ne_testimonials_posts_columns', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminListTable::class, 'filter_testimonial_admin_columns' ] );
		add_action( 'manage_ne_testimonials_posts_custom_column', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminListTable::class, 'render_testimonial_admin_column' ], 10, 2 );
		add_action( 'restrict_manage_posts', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminListTable::class, 'render_testimonial_status_filter' ], 10, 2 );
		add_filter( 'manage_edit-ne_testimonials_sortable_columns', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminListTable::class, 'filter_testimonial_sortable_columns' ] );
		add_action( 'pre_get_posts', [ \NorthernExposure\Testimonials\Admin\TestimonialAdminListTable::class, 'sort_testimonials_by_author' ] );
	}

	/**
	 * Reject testimonial creation and updates through the REST API.
	 *
	 * @param mixed            $prepared_post Prepared post data or an existing error.
	 * @param \WP_REST_Request $request       REST API request.
	 * @param bool             $creating      Whether the request creates a post.
	 * @return \WP_Error Error preventing the REST write.
	 */
	public static function reject_testimonial_rest_write( mixed $prepared_post, \WP_REST_Request $request, bool $creating ): mixed
	{
		if ( is_wp_error( $prepared_post ) ) {
			return $prepared_post;
		}

		return new \WP_Error(
			'rest_testimonial_write_forbidden',
			__( 'Testimonials cannot be created or updated through the REST API.', 'testimonials' ),
			[ 'status' => 403 ]
		);
	}

	/**
	 * Disable the block editor for testimonials while leaving other post types unchanged.
	 *
	 * @param bool   $use_block_editor Whether the block editor is enabled.
	 * @param string $post_type        Post type being checked.
	 * @return bool Whether the block editor should be enabled.
	 */
	public static function disable_testimonial_block_editor( bool $use_block_editor, string $post_type ): bool
	{
		return 'ne_testimonials' === $post_type ? false : $use_block_editor;
	}




}
