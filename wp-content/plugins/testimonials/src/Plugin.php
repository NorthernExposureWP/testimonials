<?php

namespace NorthernExposure\Testimonials;

/**
 * Coordinates plugin startup.
 */
final class Plugin
{
	/**
	 * Validation error from the current testimonial editor submission, if any.
	 */
	private static ?\WP_Error $testimonial_save_error = null;

	/**
	 * Validation result for the current authorized testimonial admin save request.
	 *
	 * @var array{post_id: int, operation: 'create'|'update', result: array{first_name: string, last_name: string, email: string, company: string, content: string}|\WP_Error}|null
	 */
	private static ?array $testimonial_admin_validation = null;

	/**
	 * Start the plugin.
	 */
	public static function init(): void
	{
		add_action( 'admin_init', [ self::class, 'intercept_testimonial_admin_save' ], 1 );
		add_action( 'admin_notices', [ self::class, 'render_testimonial_validation_notice' ] );
		add_action( 'init', [ self::class, 'register_testimonial_post_type' ] );
		add_filter( 'rest_pre_insert_ne_testimonials', [ self::class, 'reject_testimonial_rest_write' ], 10, 3 );
		add_filter( 'use_block_editor_for_post_type', [ self::class, 'disable_testimonial_block_editor' ], 10, 2 );
		add_action( 'add_meta_boxes_ne_testimonials', [ self::class, 'add_testimonial_meta_box' ] );
		add_filter( 'wp_insert_post_data', [ self::class, 'filter_testimonial_post_data' ], 10, 4 );
		add_action( 'save_post_ne_testimonials', [ self::class, 'save_testimonial_meta' ], 10, 2 );
		add_filter( 'manage_ne_testimonials_posts_columns', [ self::class, 'filter_testimonial_admin_columns' ] );
		add_action( 'manage_ne_testimonials_posts_custom_column', [ self::class, 'render_testimonial_admin_column' ], 10, 2 );
		add_action( 'restrict_manage_posts', [ self::class, 'render_testimonial_status_filter' ], 10, 2 );
		add_filter( 'manage_edit-ne_testimonials_sortable_columns', [ self::class, 'filter_testimonial_sortable_columns' ] );
		add_action( 'pre_get_posts', [ self::class, 'sort_testimonials_by_author' ] );
	}

	/**
	 * Validate an authorized classic testimonial edit request before core dispatches it.
	 */
	public static function intercept_testimonial_admin_save(): void
	{
		global $pagenow;

		$request_method = $_SERVER['REQUEST_METHOD'] ?? '';
		$request_action = isset( $_POST['action'] ) && is_string( $_POST['action'] )
			? wp_unslash( $_POST['action'] )
			: '';

		if (
			! isset( $pagenow ) || 'post.php' !== $pagenow ||
			'POST' !== $request_method ||
			'editpost' !== $request_action
		) {
			return;
		}

		if ( ! isset( $_POST['post_ID'] ) || ! is_scalar( $_POST['post_ID'] ) ) {
			return;
		}

		$post_id = absint( wp_unslash( $_POST['post_ID'] ) );
		$post    = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || 'ne_testimonials' !== $post->post_type ) {
			return;
		}

		$operation = 'auto-draft' === $post->post_status ? 'create' : 'update';
		$nonce     = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] )
			? wp_unslash( $_POST['_wpnonce'] )
			: '';
		$meta_nonce = isset( $_POST['_ne_testimonial_nonce'] ) && is_string( $_POST['_ne_testimonial_nonce'] )
			? wp_unslash( $_POST['_ne_testimonial_nonce'] )
			: '';

		if (
			! wp_verify_nonce( $nonce, 'update-post_' . $post_id ) ||
			! wp_verify_nonce( $meta_nonce, 'save_testimonial_' . $post_id )
		) {
			return;
		}

		$can_manage = 'create' === $operation
			? current_user_can( 'edit_testimonials' )
			: current_user_can( 'edit_post', $post_id );

		if ( ! $can_manage ) {
			return;
		}

		$request_fields = [
			'first_name' => '_ne_testimonial_first_name',
			'last_name'  => '_ne_testimonial_last_name',
			'email'      => '_ne_testimonial_email',
			'company'    => '_ne_testimonial_company',
			'content'    => 'content',
		];
		$data           = [];

		foreach ( $request_fields as $field => $request_key ) {
			$data[ $field ] = isset( $_POST[ $request_key ] )
				? wp_unslash( $_POST[ $request_key ] )
				: '';
		}

		self::$testimonial_admin_validation = [
			'post_id'   => $post_id,
			'operation' => $operation,
			'result'    => TestimonialValidator::validate( $data ),
		];

		if ( is_wp_error( self::$testimonial_admin_validation['result'] ) ) {
			self::redirect_after_invalid_testimonial_save( self::$testimonial_admin_validation );
		}
	}

	/**
	 * Store a safe validation identifier and redirect before WordPress processes the save.
	 *
	 * @param array{post_id: int, operation: 'create'|'update', result: array{first_name: string, last_name: string, email: string, company: string, content: string}|\WP_Error} $validation Current request validation state.
	 */
	private static function redirect_after_invalid_testimonial_save( array $validation ): void
	{
		$error = $validation['result'];
		$data  = is_wp_error( $error ) ? $error->get_error_data() : [];
		$field = is_array( $data ) && isset( $data['field'] ) && is_string( $data['field'] ) ? $data['field'] : '';
		$code  = is_wp_error( $error ) ? $error->get_error_code() : '';
		$token = '';

		if ( null !== self::get_testimonial_validation_notice_message( $field, $code ) ) {
			$token = wp_generate_password( 32, false, false );
			set_transient(
				'ne_testimonial_validation_' . $token,
				[
					'user_id' => get_current_user_id(),
					'post_id' => $validation['post_id'],
					'field'   => $field,
					'error'   => $code,
				],
				5 * MINUTE_IN_SECONDS
			);
		}

		$redirect_args = [
			'post'   => $validation['post_id'],
			'action' => 'edit',
		];

		if ( '' !== $token ) {
			$redirect_args['ne_testimonial_validation_token'] = $token;
		}

		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'post.php' ) ) );
		exit;
	}

	/**
	 * Render and consume a validation notice on the matching authorized testimonial edit screen.
	 */
	public static function render_testimonial_validation_notice(): void
	{
		global $pagenow;

		if (
			! isset( $pagenow ) || 'post.php' !== $pagenow ||
			! isset( $_GET['action'] ) || ! is_string( $_GET['action'] ) || 'edit' !== wp_unslash( $_GET['action'] ) ||
			! isset( $_GET['post'] ) || ! is_scalar( $_GET['post'] )
		) {
			return;
		}

		$screen  = get_current_screen();
		$post_id = absint( wp_unslash( $_GET['post'] ) );
		$post    = get_post( $post_id );

		if (
			! $screen instanceof \WP_Screen ||
			'ne_testimonials' !== $screen->post_type ||
			! $post instanceof \WP_Post || 'ne_testimonials' !== $post->post_type
		) {
			return;
		}

		$can_edit = 'auto-draft' === $post->post_status
			? current_user_can( 'edit_testimonials' )
			: current_user_can( 'edit_post', $post_id );

		if ( ! $can_edit || ! isset( $_GET['ne_testimonial_validation_token'] ) || ! is_string( $_GET['ne_testimonial_validation_token'] ) ) {
			return;
		}

		$token = wp_unslash( $_GET['ne_testimonial_validation_token'] );

		if ( 1 !== preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
			return;
		}

		$transient_key = 'ne_testimonial_validation_' . $token;
		$notice        = get_transient( $transient_key );

		if (
			! is_array( $notice ) ||
			! isset( $notice['user_id'], $notice['post_id'], $notice['field'], $notice['error'] ) ||
			! is_int( $notice['user_id'] ) || ! is_int( $notice['post_id'] ) ||
			! is_string( $notice['field'] ) || ! is_string( $notice['error'] ) ||
			get_current_user_id() !== $notice['user_id'] ||
			$post_id !== $notice['post_id']
		) {
			return;
		}

		delete_transient( $transient_key );
		$message = self::get_testimonial_validation_notice_message( $notice['field'], $notice['error'] );

		if ( null === $message ) {
			return;
		}

		?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	/**
	 * Get the translated notice for an explicitly allowed field and validation error pair.
	 *
	 * @param string $field Field identifier.
	 * @param string $code Validation error identifier.
	 * @return string|null Mapped notice message, or null for an unrecognized pair.
	 */
	private static function get_testimonial_validation_notice_message( string $field, string $code ): ?string
	{
		$messages = [
			'first_name' => [
				'invalid_testimonial_field'   => __( 'First Name must be text.', 'testimonials' ),
				'missing_testimonial_field'   => __( 'First Name is required.', 'testimonials' ),
				'testimonial_field_too_long' => __( 'First Name must not exceed 30 characters.', 'testimonials' ),
			],
			'last_name'  => [
				'invalid_testimonial_field'   => __( 'Last Name must be text.', 'testimonials' ),
				'missing_testimonial_field'   => __( 'Last Name is required.', 'testimonials' ),
				'testimonial_field_too_long' => __( 'Last Name must not exceed 30 characters.', 'testimonials' ),
			],
			'email'      => [
				'invalid_testimonial_field'   => __( 'Email must be text.', 'testimonials' ),
				'invalid_testimonial_email'   => __( 'Please enter a valid email address.', 'testimonials' ),
				'missing_testimonial_field'   => __( 'Email is required.', 'testimonials' ),
				'testimonial_field_too_long' => __( 'Email must not exceed 50 characters.', 'testimonials' ),
			],
			'company'    => [
				'invalid_testimonial_field'   => __( 'Company must be text.', 'testimonials' ),
				'testimonial_field_too_long' => __( 'Company must not exceed 100 characters.', 'testimonials' ),
			],
			'content'    => [
				'invalid_testimonial_field'   => __( 'Testimonial Text must be text.', 'testimonials' ),
				'invalid_testimonial_markup'  => __( 'Testimonial Text must not contain HTML markup.', 'testimonials' ),
				'missing_testimonial_field'   => __( 'Testimonial Text is required.', 'testimonials' ),
				'testimonial_field_too_long' => __( 'Testimonial Text must not exceed 5000 characters.', 'testimonials' ),
			],
		];

		return $messages[ $field ][ $code ] ?? null;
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

	/**
	 * Add the testimonial author details meta box.
	 */
	public static function add_testimonial_meta_box(): void
	{
		add_meta_box(
			'testimonial_author_details',
			__( 'Author Details', 'testimonials' ),
			[ self::class, 'render_testimonial_meta_box' ],
			'ne_testimonials',
			'normal'
		);
	}

	/**
	 * Render the testimonial author details fields.
	 *
	 * @param \WP_Post $post Current testimonial post.
	 */
	public static function render_testimonial_meta_box( \WP_Post $post ): void
	{
		wp_nonce_field( 'save_testimonial_' . $post->ID, '_ne_testimonial_nonce' );

		$fields = [
			'_ne_testimonial_first_name' => __( 'First Name', 'testimonials' ),
			'_ne_testimonial_last_name'  => __( 'Last Name', 'testimonials' ),
			'_ne_testimonial_email'      => __( 'Email', 'testimonials' ),
			'_ne_testimonial_company'    => __( 'Company', 'testimonials' ),
		];

		foreach ( $fields as $meta_key => $label ) {
			$value = get_post_meta( $post->ID, $meta_key, true );
			?>
			<p>
				<label for="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_html( $label ); ?></label>
				<input class="widefat" type="text" id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $value ); ?>">
			</p>
			<?php
		}

		?>
		<p>
			<label for="testimonial_content"><?php esc_html_e( 'Testimonial Text', 'testimonials' ); ?></label>
			<textarea class="widefat" id="testimonial_content" name="content" rows="10"><?php echo esc_textarea( $post->post_content ); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Validate testimonial editor data and sanitize post content before persistence.
	 *
	 * @param array<string, mixed> $data Slashed and sanitized post data.
	 * @param array<string, mixed> $postarr Sanitized post data.
	 * @param array<string, mixed> $unsanitized_postarr Original post data.
	 * @param bool                 $update Whether an existing post is being updated.
	 * @return array<string, mixed> Post data ready for persistence.
	 */
	public static function filter_testimonial_post_data( array $data, array $postarr, array $unsanitized_postarr, bool $update ): array
	{
		if ( 'ne_testimonials' !== ( $data['post_type'] ?? '' ) || ! self::is_valid_testimonial_editor_request( $postarr ) ) {
			return $data;
		}

		self::$testimonial_save_error = null;
		$content                        = isset( $data['post_content'] ) && is_string( $data['post_content'] ) ? wp_unslash( $data['post_content'] ) : '';
		$validated                      = TestimonialValidator::validate( self::get_testimonial_editor_fields( $content ) );
		$post_id                        = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$existing_post                  = $post_id > 0 ? get_post( $post_id ) : null;

		if ( is_wp_error( $validated ) ) {
			self::$testimonial_save_error = $validated;
			$data['post_content']         = wp_slash( $existing_post instanceof \WP_Post ? $existing_post->post_content : '' );
			$data['post_title']           = wp_slash( $existing_post instanceof \WP_Post ? $existing_post->post_title : '' );

			return $data;
		}

		$data['post_content'] = wp_slash( $validated['content'] );
		$data['post_title']   = wp_slash( trim( $validated['first_name'] . ' ' . $validated['last_name'] ) );

		$previous_first_name = $post_id > 0 ? get_post_meta( $post_id, '_ne_testimonial_first_name', true ) : '';
		$previous_last_name  = $post_id > 0 ? get_post_meta( $post_id, '_ne_testimonial_last_name', true ) : '';
		$names_changed       = $previous_first_name !== $validated['first_name'] || $previous_last_name !== $validated['last_name'];
		$is_initial_save     = ! $update || ( '' === $previous_first_name && '' === $previous_last_name );

		if ( $is_initial_save ) {
			$data['post_name'] = wp_slash(
				wp_unique_post_slug(
					sanitize_title( trim( $validated['first_name'] . ' ' . $validated['last_name'] ) ),
					$post_id,
					isset( $data['post_status'] ) ? (string) wp_unslash( $data['post_status'] ) : 'draft',
					(string) wp_unslash( $data['post_type'] ),
					isset( $data['post_parent'] ) ? (int) wp_unslash( $data['post_parent'] ) : 0
				)
			);
		} elseif ( $names_changed && $existing_post instanceof \WP_Post ) {
			$data['post_name'] = wp_slash( $existing_post->post_name );
		}

		return $data;
	}

	/**
	 * Persist validated testimonial metadata after the post has been saved.
	 *
	 * @param int     $post_id Saved post ID.
	 * @param \WP_Post $post Saved post object.
	 */
	public static function save_testimonial_meta( int $post_id, \WP_Post $post ): void
	{
		if ( 'ne_testimonials' !== $post->post_type || ! self::is_valid_testimonial_editor_request( [ 'ID' => $post_id ] ) ) {
			return;
		}

		if ( self::$testimonial_save_error instanceof \WP_Error ) {
			self::$testimonial_save_error = null;

			return;
		}

		$validated = TestimonialValidator::validate( self::get_testimonial_editor_fields( $post->post_content ) );

		if ( is_wp_error( $validated ) ) {
			return;
		}

		update_post_meta( $post_id, '_ne_testimonial_first_name', $validated['first_name'] );
		update_post_meta( $post_id, '_ne_testimonial_last_name', $validated['last_name'] );
		update_post_meta( $post_id, '_ne_testimonial_email', $validated['email'] );
		update_post_meta( $post_id, '_ne_testimonial_company', $validated['company'] );
	}

	/**
	 * Check that an editor request is authorized and is not an autosave or revision.
	 *
	 * @param array<string, mixed> $postarr Post data, optionally including an ID.
	 */
	private static function is_valid_testimonial_editor_request( array $postarr ): bool
	{
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0 ) ) {
			return false;
		}

		$nonce = isset( $_POST['_ne_testimonial_nonce'] ) && is_string( $_POST['_ne_testimonial_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['_ne_testimonial_nonce'] ) )
			: '';

		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;

		if ( ! wp_verify_nonce( $nonce, 'save_testimonial_' . $post_id ) ) {
			return false;
		}

		return $post_id > 0
			? current_user_can( 'edit_post', $post_id )
			: current_user_can( 'edit_testimonials' );
	}

	/**
	 * Get the unslashed fields submitted by the testimonial editor.
	 *
	 * @param string $content Testimonial content from the post data.
	 * @return array<string, mixed> Testimonial fields for validation.
	 */
	private static function get_testimonial_editor_fields( string $content ): array
	{
		$fields = [
			'first_name' => '_ne_testimonial_first_name',
			'last_name'  => '_ne_testimonial_last_name',
			'email'      => '_ne_testimonial_email',
			'company'    => '_ne_testimonial_company',
		];
		$data   = [ 'content' => $content ];

		foreach ( $fields as $key => $request_key ) {
			$data[ $key ] = isset( $_POST[ $request_key ] ) && is_string( $_POST[ $request_key ] )
				? wp_unslash( $_POST[ $request_key ] )
				: '';
		}

		return $data;
	}

	/**
	 * Register the testimonial custom post type.
	 */
	public static function register_testimonial_post_type(): void
	{
		register_post_type(
			'ne_testimonials',
			[
				'labels'             => [
					'name'               => __( 'Testimonials', 'testimonials' ),
					'singular_name'      => __( 'Testimonial', 'testimonials' ),
					'menu_name'          => __( 'Testimonials', 'testimonials' ),
					'add_new'            => __( 'Add New', 'testimonials' ),
					'add_new_item'       => __( 'Add New Testimonial', 'testimonials' ),
					'edit_item'          => __( 'Edit Testimonial', 'testimonials' ),
					'new_item'           => __( 'New Testimonial', 'testimonials' ),
					'view_item'          => __( 'View Testimonial', 'testimonials' ),
					'search_items'       => __( 'Search Testimonials', 'testimonials' ),
					'not_found'          => __( 'No testimonials found', 'testimonials' ),
					'not_found_in_trash' => __( 'No testimonials found in Trash', 'testimonials' ),
				],
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'has_archive'        => false,
				'taxonomies'         => [],
				'rewrite'            => [ 'slug' => 'testimonials' ],
				'capability_type'    => [ 'testimonial', 'testimonials' ],
				'map_meta_cap'       => true,
			]
		);
		remove_post_type_support( 'ne_testimonials', 'title' );
		remove_post_type_support( 'ne_testimonials', 'editor' );

		foreach (
			[
				'_ne_testimonial_first_name',
				'_ne_testimonial_last_name',
				'_ne_testimonial_email',
				'_ne_testimonial_company',
			] as $meta_key
		) {
			register_post_meta(
				'ne_testimonials',
				$meta_key,
				[
					'type'         => 'string',
					'single'       => true,
					'show_in_rest' => false,
				]
			);
		}
	}
}
