<?php

declare(strict_types=1);

namespace NorthernExposure\Testimonials\Tests\Integration;

require_once dirname( __DIR__, 2 ) . '/wp-content/plugins/testimonials/vendor/autoload.php';

final class TestimonialAdminListTableTest extends \WP_UnitTestCase
{
	public function test_it_configures_the_testimonial_columns(): void
	{
		$columns = apply_filters(
			'manage_ne_testimonials_posts_columns',
			[
				'cb'    => '<input type="checkbox" />',
				'title' => 'Title',
				'date'  => 'Date',
			]
		);

		self::assertSame(
			[
				'cb'                  => '<input type="checkbox" />',
				'testimonial_author'  => __( 'Author', 'testimonials' ),
				'testimonial_excerpt' => __( 'Excerpt', 'testimonials' ),
				'testimonial_status'  => __( 'Status', 'testimonials' ),
				'date'                => 'Date',
			],
			$columns
		);
	}

	public function test_it_renders_author_excerpt_and_status_columns(): void
	{
		$post_id = self::factory()->post->create(
			[
				'post_type'    => 'ne_testimonials',
				'post_status'  => 'pending',
				'post_content' => '<p>' . implode( ' ', array_fill( 0, 60, 'word' ) ) . '</p>',
			]
		);
		update_post_meta( $post_id, '_ne_testimonial_first_name', ' Ada ' );
		update_post_meta( $post_id, '_ne_testimonial_last_name', 'Lovelace ' );

		$author = $this->renderColumn( 'testimonial_author', $post_id );
		self::assertSame( 'Ada Lovelace', $author );

		$excerpt = $this->renderColumn( 'testimonial_excerpt', $post_id );
		self::assertStringNotContainsString( '<p>', $excerpt );
		self::assertStringNotContainsString( '</p>', $excerpt );
		self::assertLessThan( 60, str_word_count( $excerpt ) );

		self::assertSame( 'Pending', $this->renderColumn( 'testimonial_status', $post_id ) );

		$published_id = self::factory()->post->create(
			[
				'post_type'   => 'ne_testimonials',
				'post_status' => 'publish',
			]
		);
		self::assertSame( 'Published', $this->renderColumn( 'testimonial_status', $published_id ) );
	}

	public function test_it_renders_the_status_filter_only_in_the_testimonial_top_toolbar(): void
	{
		$original_get = $_GET;

		try {
			$_GET['testimonial_status'] = 'unpublished';
			$output                    = $this->renderStatusFilter( 'ne_testimonials', 'top' );

			self::assertStringContainsString( '<select name="testimonial_status" id="filter-by-testimonial-status">', $output );
			self::assertStringContainsString( '<option value="">All statuses</option>', $output );
			self::assertStringContainsString( '<option value="publish" >Published</option>', $output );
			self::assertMatchesRegularExpression( '~<option value="unpublished"\s+selected=(?:\'selected\'|"selected")>Unpublished</option>~', $output );
			self::assertStringNotContainsString( '>Pending</option>', $output );

			$_GET['testimonial_status'] = 'publish';
			$published_output           = $this->renderStatusFilter( 'ne_testimonials', 'top' );
			self::assertMatchesRegularExpression( '~<option value="publish"\s+selected=(?:\'selected\'|"selected")>Published</option>~', $published_output );

			unset( $_GET['testimonial_status'] );
			$unselected_output          = $this->renderStatusFilter( 'ne_testimonials', 'top' );
			self::assertStringContainsString( '<option value="">All statuses</option>', $unselected_output );
			self::assertStringContainsString( '<option value="unpublished" >Unpublished</option>', $unselected_output );

			self::assertSame( '', $this->renderStatusFilter( 'ne_testimonials', 'bottom' ) );
			self::assertSame( '', $this->renderStatusFilter( 'post', 'top' ) );
		} finally {
			$_GET = $original_get;
		}
	}

	public function test_it_filters_the_admin_main_query_by_business_status(): void
	{
		$published_id     = $this->createTestimonial( 'Ada', 'Lovelace', 'publish' );
		$pending_id       = $this->createTestimonial( 'Grace', 'Hopper', 'pending' );
		$draft_id         = $this->createTestimonial( 'Katherine', 'Johnson', 'draft' );
		$administrator_id   = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$administrator      = get_user_by( 'id', $administrator_id );
		self::assertInstanceOf( \WP_User::class, $administrator );
		$administrator->add_cap( 'edit_testimonials' );
		$original_user_id = get_current_user_id();
		wp_set_current_user( $administrator_id );

		try {
			self::assertSame( [ $published_id ], $this->queryAdminTestimonialsByBusinessStatus( 'publish' ) );
			self::assertEqualsCanonicalizing(
				[ $pending_id, $draft_id ],
				$this->queryAdminTestimonialsByBusinessStatus( 'unpublished' )
			);
			self::assertEqualsCanonicalizing(
				[ $published_id, $pending_id, $draft_id ],
				$this->queryAdminTestimonialsByBusinessStatus( null )
			);
		} finally {
			wp_set_current_user( $original_user_id );
		}
	}

	public function test_it_registers_date_and_author_as_sortable_columns(): void
	{
		$sortable_columns = apply_filters(
			'manage_edit-ne_testimonials_sortable_columns',
			[
				'title' => 'title',
			]
		);

		self::assertSame( 'title', $sortable_columns['title'] );
		self::assertSame( 'testimonial_author', $sortable_columns['testimonial_author'] );
		self::assertSame( 'date', $sortable_columns['date'] );
	}

	public function test_it_sorts_the_admin_main_testimonial_query_by_author_name(): void
	{
		$posts = [
			$this->createTestimonial( 'Ada', 'Lovelace' ),
			$this->createTestimonial( 'Grace', 'Hopper' ),
			$this->createTestimonial( 'Ada', 'Byron' ),
		];

		$expected_ascending  = [ $posts[2], $posts[0], $posts[1] ];
		$expected_descending = [ $posts[1], $posts[0], $posts[2] ];

		self::assertSame( $expected_ascending, $this->queryMainTestimonialsByAuthor( 'ASC' ) );
		self::assertSame( $expected_descending, $this->queryMainTestimonialsByAuthor( 'DESC' ) );
	}

	public function test_it_does_not_change_an_unrelated_admin_main_query(): void
	{
		$original_screen     = $GLOBALS['current_screen'] ?? null;
		$original_main_query = $GLOBALS['wp_the_query'] ?? null;
		$query               = new \WP_Query();

		try {
			set_current_screen( 'edit-post' );
			$GLOBALS['wp_the_query'] = $query;
			$query->query_vars = [
				'post_type' => 'post',
				'orderby'   => 'testimonial_author',
				'order'     => 'ASC',
			];

			do_action( 'pre_get_posts', $query );

			self::assertSame( 'testimonial_author', $query->get( 'orderby' ) );
			self::assertArrayNotHasKey( 'testimonial_first_name', (array) $query->get( 'meta_query' ) );
			self::assertArrayNotHasKey( 'testimonial_last_name', (array) $query->get( 'meta_query' ) );
		} finally {
			$GLOBALS['wp_the_query'] = $original_main_query;
			$GLOBALS['current_screen'] = $original_screen;
		}
	}

	private function renderColumn( string $column, int $post_id ): string
	{
		ob_start();
		do_action( 'manage_ne_testimonials_posts_custom_column', $column, $post_id );
		$output = ob_get_clean();

		return is_string( $output ) ? $output : '';
	}

	private function renderStatusFilter( string $post_type, string $which ): string
	{
		ob_start();
		do_action( 'restrict_manage_posts', $post_type, $which );
		$output = ob_get_clean();

		return is_string( $output ) ? $output : '';
	}

	private function createTestimonial( string $first_name, string $last_name, string $status = 'publish' ): int
	{
		$post_id = self::factory()->post->create(
			[
				'post_type'   => 'ne_testimonials',
				'post_status' => $status,
			]
		);
		update_post_meta( $post_id, '_ne_testimonial_first_name', $first_name );
		update_post_meta( $post_id, '_ne_testimonial_last_name', $last_name );

		return $post_id;
	}

	/**
	 * Exercise the standard admin list query construction with the business filter request.
	 *
	 * @return list<int> Queried testimonial IDs.
	 */
	private function queryAdminTestimonialsByBusinessStatus( ?string $status ): array
	{
		$original_get        = $_GET;
		$original_screen     = $GLOBALS['current_screen'] ?? null;
		$original_wp_query   = $GLOBALS['wp_query'] ?? null;
		$original_main_query = $GLOBALS['wp_the_query'] ?? null;

		try {
			$_GET = [
				'post_type' => 'ne_testimonials',
				'm'         => '0',
				'paged'     => '1',
			];

			if ( null !== $status ) {
				$_GET['testimonial_status'] = $status;
			}

			set_current_screen( 'edit-ne_testimonials' );
			$GLOBALS['wp_query']     = new \WP_Query();
			$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];

			wp_edit_posts_query();

			return wp_list_pluck( $GLOBALS['wp_the_query']->posts, 'ID' );
		} finally {
			$_GET                     = $original_get;
			$GLOBALS['current_screen'] = $original_screen;
			$GLOBALS['wp_query']       = $original_wp_query;
			$GLOBALS['wp_the_query']   = $original_main_query;
		}
	}

	/**
	 * Run an actual main WP_Query in the admin context with author sorting enabled.
	 *
	 * @return list<int> Ordered post IDs.
	 */
	private function queryMainTestimonialsByAuthor( string $order ): array
	{
		$original_screen     = $GLOBALS['current_screen'] ?? null;
		$original_main_query = $GLOBALS['wp_the_query'] ?? null;
		$query               = new \WP_Query();

		try {
			set_current_screen( 'edit-ne_testimonials' );
			$GLOBALS['wp_the_query'] = $query;
			$query->query(
				[
					'post_type'      => 'ne_testimonials',
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'orderby'        => 'testimonial_author',
					'order'          => $order,
				]
			);

			return wp_list_pluck( $query->posts, 'ID' );
		} finally {
			$GLOBALS['wp_the_query'] = $original_main_query;
			$GLOBALS['current_screen'] = $original_screen;
		}
	}
}
