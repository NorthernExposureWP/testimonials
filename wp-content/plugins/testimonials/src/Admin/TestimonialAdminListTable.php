<?php

namespace NorthernExposure\Testimonials\Admin;

/**
 * Configures the testimonial admin list table.
 */
final class TestimonialAdminListTable
{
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
			$first_name = is_string( $first_name ) ? trim( $first_name ) : '';
			$last_name  = is_string( $last_name ) ? trim( $last_name ) : '';
			$author     = trim( $first_name . ' ' . $last_name );

			echo '' !== $author ? esc_html( $author ) : '&mdash;';
		}

		if ( 'testimonial_excerpt' === $column_name ) {
			echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 55 ) );
		}

		if ( 'testimonial_status' === $column_name ) {
			if ( 'publish' === $post->post_status ) {
				echo esc_html__( 'Published', 'testimonials' );
			} elseif ( 'pending' === $post->post_status ) {
				echo esc_html__( 'Pending', 'testimonials' );
			} else {
				echo esc_html__( 'Unpublished', 'testimonials' );
			}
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

		$current_status = isset( $_GET['testimonial_status'] ) && is_string( $_GET['testimonial_status'] )
			? sanitize_key( wp_unslash( $_GET['testimonial_status'] ) )
			: '';
		?>
		<label class="screen-reader-text" for="filter-by-testimonial-status"><?php esc_html_e( 'Filter by status', 'testimonials' ); ?></label>
		<select name="testimonial_status" id="filter-by-testimonial-status">
			<option value=""><?php esc_html_e( 'All statuses', 'testimonials' ); ?></option>
			<option value="publish" <?php selected( $current_status, 'publish' ); ?>><?php esc_html_e( 'Published', 'testimonials' ); ?></option>
			<option value="unpublished" <?php selected( $current_status, 'unpublished' ); ?>><?php esc_html_e( 'Unpublished', 'testimonials' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Apply the selected business status to the testimonial admin main query.
	 *
	 * @param \WP_Query $query Main WordPress query.
	 */
	public static function filter_testimonial_admin_query_by_status( \WP_Query $query ): void
	{
		if ( ! is_admin() || ! $query->is_main_query() || 'ne_testimonials' !== $query->get( 'post_type' ) ) {
			return;
		}

		$status = isset( $_GET['testimonial_status'] ) && is_string( $_GET['testimonial_status'] )
			? sanitize_key( wp_unslash( $_GET['testimonial_status'] ) )
			: '';

		if ( 'publish' === $status ) {
			$query->set( 'post_status', 'publish' );
		} elseif ( 'unpublished' === $status ) {
			$query->set( 'post_status', [ 'pending', 'draft' ] );
		}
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
