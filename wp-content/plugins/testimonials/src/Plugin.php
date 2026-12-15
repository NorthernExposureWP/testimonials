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
		add_filter( 'manage_ne_testimonials_posts_columns', [ self::class, 'filter_testimonial_admin_columns' ] );
		add_action( 'manage_ne_testimonials_posts_custom_column', [ self::class, 'render_testimonial_admin_column' ], 10, 2 );
		add_action( 'restrict_manage_posts', [ self::class, 'render_testimonial_status_filter' ], 10, 2 );
		add_filter( 'manage_edit-ne_testimonials_sortable_columns', [ self::class, 'filter_testimonial_sortable_columns' ] );
		add_action( 'pre_get_posts', [ self::class, 'sort_testimonials_by_author' ] );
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

	/**
	 * Configure the testimonial list table columns.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string> Configured columns.
	 */
	public static function filter_testimonial_admin_columns( array $columns ): array
	{
		return [
			'cb'                   => $columns['cb'] ?? '',
			'testimonial_author'   => __( 'Author', 'testimonials' ),
			'testimonial_excerpt'  => __( 'Excerpt', 'testimonials' ),
			'testimonial_status'   => __( 'Status', 'testimonials' ),
			'date'                 => $columns['date'] ?? __( 'Date', 'testimonials' ),
		];
	}

	/**
	 * Render a custom testimonial list table column.
	 *
	 * @param string $column_name Column identifier.
	 * @param int    $post_id Post ID.
	 */
	public static function render_testimonial_admin_column( string $column_name, int $post_id ): void
	{
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		if ( 'testimonial_author' === $column_name ) {
			$first_name = get_post_meta( $post_id, '_ne_testimonial_first_name', true );
			$last_name  = get_post_meta( $post_id, '_ne_testimonial_last_name', true );
			$first_name = is_string( $first_name ) ? $first_name : '';
			$last_name  = is_string( $last_name ) ? $last_name : '';
			$author     = trim( $first_name . ' ' . $last_name );

			echo '' !== $author ? esc_html( $author ) : '&mdash;';
		}

		if ( 'testimonial_excerpt' === $column_name ) {
			echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 55 ) );
		}

		if ( 'testimonial_status' === $column_name ) {
			echo 'publish' === $post->post_status
				? esc_html__( 'Published', 'testimonials' )
				: esc_html__( 'Unpublished', 'testimonials' );
		}
	}

	/**
	 * Render the testimonial status filter in the list table toolbar.
	 *
	 * @param string $post_type Current post type.
	 * @param string $which Toolbar location.
	 */
	public static function render_testimonial_status_filter( string $post_type, string $which ): void
	{
		if ( 'ne_testimonials' !== $post_type || 'top' !== $which ) {
			return;
		}

		$current_status = isset( $_GET['post_status'] ) && is_string( $_GET['post_status'] )
			? sanitize_key( wp_unslash( $_GET['post_status'] ) )
			: '';
		?>
		<label class="screen-reader-text" for="filter-by-testimonial-status"><?php esc_html_e( 'Filter by status', 'testimonials' ); ?></label>
		<select name="post_status" id="filter-by-testimonial-status">
			<option value=""><?php esc_html_e( 'All statuses', 'testimonials' ); ?></option>
			<option value="publish" <?php selected( $current_status, 'publish' ); ?>><?php esc_html_e( 'Published', 'testimonials' ); ?></option>
			<option value="pending" <?php selected( $current_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'testimonials' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Mark the Author and Date columns as sortable.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 * @return array<string, string> Sortable columns.
	 */
	public static function filter_testimonial_sortable_columns( array $columns ): array
	{
		$columns['testimonial_author'] = 'testimonial_author';
		$columns['date']               = 'date';

		return $columns;
	}

	/**
	 * Sort the testimonial list by the saved author names when requested.
	 *
	 * @param \WP_Query $query Main WordPress query.
	 */
	public static function sort_testimonials_by_author( \WP_Query $query ): void
	{
		if ( ! is_admin() || ! $query->is_main_query() || 'ne_testimonials' !== $query->get( 'post_type' ) || 'testimonial_author' !== $query->get( 'orderby' ) ) {
			return;
		}

		$meta_query = $query->get( 'meta_query' );
		$meta_query = is_array( $meta_query ) ? $meta_query : [];
		$meta_query['testimonial_first_name'] = [
			'key'     => '_ne_testimonial_first_name',
			'compare' => 'EXISTS',
		];
		$meta_query['testimonial_last_name'] = [
			'key'     => '_ne_testimonial_last_name',
			'compare' => 'EXISTS',
		];
		$order      = 'DESC' === strtoupper( (string) $query->get( 'order' ) ) ? 'DESC' : 'ASC';

		$query->set( 'meta_query', $meta_query );
		$query->set(
			'orderby',
			[
				'testimonial_first_name' => $order,
				'testimonial_last_name'  => $order,
			]
		);
	}


}
