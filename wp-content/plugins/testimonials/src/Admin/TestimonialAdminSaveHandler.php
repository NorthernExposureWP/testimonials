<?php

namespace NorthernExposure\Testimonials\Admin;

use NorthernExposure\Testimonials\TestimonialValidator;

/**
 * Handles authorized testimonial admin saves and validation notices.
 */
final class TestimonialAdminSaveHandler
{
	/**
	 * Validation result for the current authorized testimonial admin save request.
	 *
	 * @var array{post_id: int, operation: string, result: array{first_name: string, last_name: string, email: string, company: string, content: string}|\WP_Error}|null
	 */
	private static ?array $testimonial_admin_validation = null;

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

		$validated = self::$testimonial_admin_validation['result'];

		if ( is_wp_error( $validated ) ) {
			self::redirect_after_invalid_testimonial_save( self::$testimonial_admin_validation );
			return;
		}

		$_POST['content']    = wp_slash( $validated['content'] );
		$_POST['post_title'] = wp_slash( trim( $validated['first_name'] . ' ' . $validated['last_name'] ) );

		if ( 'update' === $operation ) {
			$_POST['post_name'] = wp_slash( $post->post_name );
		} else {
			unset( $_POST['post_name'] );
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
	 * Persist validated testimonial metadata after the post has been saved.
	 *
	 * @param int     $post_id Saved post ID.
	 * @param \WP_Post $post Saved post object.
	 */
	public static function save_testimonial_meta( int $post_id, \WP_Post $post ): void
	{
		$validation = self::$testimonial_admin_validation;

		if (
			'ne_testimonials' !== $post->post_type ||
			null === $validation ||
			$post_id !== $validation['post_id']
		) {
			return;
		}

		self::$testimonial_admin_validation = null;

		if (
			! in_array( $validation['operation'], [ 'create', 'update' ], true ) ||
			is_wp_error( $validation['result'] )
		) {
			return;
		}

		$validated = $validation['result'];

		update_post_meta( $post_id, '_ne_testimonial_first_name', wp_slash( $validated['first_name'] ) );
		update_post_meta( $post_id, '_ne_testimonial_last_name', wp_slash( $validated['last_name'] ) );
		update_post_meta( $post_id, '_ne_testimonial_email', wp_slash( $validated['email'] ) );
		update_post_meta( $post_id, '_ne_testimonial_company', wp_slash( $validated['company'] ) );
	}
}
