<?php

namespace NorthernExposure\Testimonials\Admin;

/**
 * Registers the plugin settings page and grouped settings option.
 */
final class PluginSettings
{
	private const string OPTION_NAME = 'ne_testimonials_settings';
	private const string PAGE_SLUG   = 'ne-testimonials-settings';
	private const string SECTION_ID  = 'ne_testimonials_general';

	/**
	 * Return the default values for the grouped settings option.
	 */
	public static function get_defaults(): array
	{
		return [
			'page_title'         => 'Testimonials',
			'per_page'           => 10,
			'excerpt_length'     => 150,
			'order'              => 'DESC',
			'allow_submissions'  => true,
			'captcha_enabled'    => false,
			'captcha_site_key'   => '',
			'captcha_secret_key' => '',
		];
	}

	/**
	 * Register the settings page and Settings API fields.
	 */
	public static function init(): void
	{
		add_action( 'admin_menu', [ self::class, 'add_settings_page' ] );
		add_action( 'admin_init', [ self::class, 'register_settings' ] );
	}

	/**
	 * Add the settings page under the Settings menu.
	 */
	public static function add_settings_page(): void
	{
		add_options_page(
			__( 'Testimonials Settings', 'testimonials' ),
			__( 'Testimonials', 'testimonials' ),
			'manage_options',
			self::PAGE_SLUG,
			[ self::class, 'render_settings_page' ]
		);
	}

	/**
	 * Register the grouped option, section, and fields.
	 */
	public static function register_settings(): void
	{
		register_setting(
			self::OPTION_NAME,
			self::OPTION_NAME,
			[
				'type'              => 'array',
				'default'           => self::get_defaults(),
				'show_in_rest'      => false,
				'sanitize_callback' => [ self::class, 'sanitize_settings' ],
			]
		);

		add_settings_section(
			self::SECTION_ID,
			__( 'General Settings', 'testimonials' ),
			'__return_null',
			self::PAGE_SLUG
		);

		$fields = [
			'page_title'         => __( 'Testimonials Page Title', 'testimonials' ),
			'per_page'           => __( 'Testimonials Per Page', 'testimonials' ),
			'excerpt_length'     => __( 'Excerpt Length', 'testimonials' ),
			'order'              => __( 'Sorting Order', 'testimonials' ),
			'allow_submissions'  => __( 'Allow Testimonial Submissions', 'testimonials' ),
			'captcha_enabled'    => __( 'Enable CAPTCHA', 'testimonials' ),
			'captcha_site_key'   => __( 'CAPTCHA Site Key', 'testimonials' ),
			'captcha_secret_key' => __( 'CAPTCHA Secret Key', 'testimonials' ),
		];

		foreach ( $fields as $field_id => $field_label ) {
			add_settings_field(
				$field_id,
				$field_label,
				[ self::class, 'render_field' ],
				self::PAGE_SLUG,
				self::SECTION_ID,
				[ 'label_for' => self::OPTION_NAME . '_' . $field_id, 'field_id' => $field_id ]
			);
		}
	}

	/**
	 * Render the settings page.
	 */
	public static function render_settings_page(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Testimonials Settings', 'testimonials' ) . '</h1>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::OPTION_NAME );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Render one settings control.
	 */
	public static function render_field( array $args ): void
	{
		$field_id = $args['field_id'] ?? '';
		$settings = get_option( self::OPTION_NAME, self::get_defaults() );
		$value    = is_array( $settings ) && array_key_exists( $field_id, $settings )
			? $settings[ $field_id ]
			: ( self::get_defaults()[ $field_id ] ?? '' );
		$name     = self::OPTION_NAME . '[' . $field_id . ']';
		$id       = self::OPTION_NAME . '_' . $field_id;

		switch ( $field_id ) {
			case 'page_title':
			case 'captcha_site_key':
				printf( '<input class="regular-text" type="text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'per_page':
			case 'excerpt_length':
				printf( '<input class="small-text" type="number" step="1" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			case 'order':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				printf( '<option value="DESC"%s>%s</option>', selected( $value, 'DESC', false ), esc_html__( 'Newest first', 'testimonials' ) );
				printf( '<option value="ASC"%s>%s</option>', selected( $value, 'ASC', false ), esc_html__( 'Oldest first', 'testimonials' ) );
				echo '</select>';
				break;
			case 'allow_submissions':
			case 'captcha_enabled':
				printf( '<input type="checkbox" id="%s" name="%s" value="1"%s>', esc_attr( $id ), esc_attr( $name ), checked( $value, true, false ) );
				break;
			case 'captcha_secret_key':
				printf( '<input class="regular-text" type="password" autocomplete="new-password" id="%s" name="%s" value="">', esc_attr( $id ), esc_attr( $name ) );
				printf( '<br><label for="%s">', esc_attr( self::OPTION_NAME . '_captcha_secret_key_clear' ) );
				printf( '<input type="checkbox" id="%s" name="%s" value="1"> %s</label>', esc_attr( self::OPTION_NAME . '_captcha_secret_key_clear' ), esc_attr( self::OPTION_NAME . '[captcha_secret_key_clear]' ), esc_html__( 'Clear the saved CAPTCHA secret key', 'testimonials' ) );
				break;
		}
	}

	/**
	 * Validate the complete option update or preserve the prior option atomically.
	 *
	 * @param mixed $input Submitted option data.
	 */
	public static function sanitize_settings( mixed $input ): array
	{
		$previous = get_option( self::OPTION_NAME, self::get_defaults() );
		if ( ! is_array( $previous ) ) {
			$previous = self::get_defaults();
		}

		$raw           = is_array( $input ) ? $input : [];
		$clear_raw = $raw['captcha_secret_key_clear'] ?? null;
		unset( $raw['captcha_secret_key_clear'] );
		$raw = array_intersect_key( $raw, self::get_defaults() );
		$valid          = is_array( $input );
		$invalid_fields = is_array( $input ) ? [] : array_fill_keys( array_keys( self::get_defaults() ), true );
		$result         = [];
		$mark_invalid   = static function ( string $field ) use ( &$valid, &$invalid_fields ): void {
			$valid                 = false;
			$invalid_fields[ $field ] = true;
		};

		foreach ( self::get_defaults() as $key => $_default ) {
			if ( in_array( $key, [ 'allow_submissions', 'captcha_enabled' ], true ) ) {
				$result[ $key ] = array_key_exists( $key, $raw ) && '1' === $raw[ $key ];
				continue;
			}

			if ( 'captcha_secret_key' === $key ) {
				if ( '1' === $clear_raw ) {
					$result[ $key ] = '';
				} elseif (
					! array_key_exists( $key, $raw ) ||
					( is_string( $raw[ $key ] ) && '' === trim( $raw[ $key ] ) )
				) {
					$result[ $key ] = is_string( $previous[ $key ] ?? null ) ? $previous[ $key ] : '';
				} elseif ( is_string( $raw[ $key ] ) ) {
					$result[ $key ] = trim( $raw[ $key ] );
				} else {
					$mark_invalid( $key );
				}
				continue;
			}

			if ( ! array_key_exists( $key, $raw ) ) {
				$mark_invalid( $key );
				continue;
			}

			$value = $raw[ $key ];
			if ( 'per_page' === $key || 'excerpt_length' === $key ) {
				if ( ! is_string( $value ) && ! is_int( $value ) ) {
					$mark_invalid( $key );
					continue;
				}
				$digits = (string) $value;
				if ( 1 !== preg_match( '/^[0-9]+$/', $digits ) ) {
					$mark_invalid( $key );
					continue;
				}
				$digits = ltrim( $digits, '0' );
				$digits = '' === $digits ? '0' : $digits;
				$maximum = 'per_page' === $key ? 100 : 1000;
				if (
					strlen( $digits ) > strlen( (string) $maximum ) ||
					( strlen( $digits ) === strlen( (string) $maximum ) && strcmp( $digits, (string) $maximum ) > 0 )
				) {
					$mark_invalid( $key );
					continue;
				}
				$integer = (int) $digits;
				if ( $integer < 1 ) {
					$mark_invalid( $key );
					continue;
				}
				$result[ $key ] = $integer;
				continue;
			}

			if ( ! is_string( $value ) ) {
				$mark_invalid( $key );
				continue;
			}
			$value = trim( $value );
			if ( ( 'page_title' === $key && '' === $value ) || ( 'order' === $key && ! in_array( $value, [ 'DESC', 'ASC' ], true ) ) ) {
				$mark_invalid( $key );
				continue;
			}
			$result[ $key ] = $value;
		}

		if ( ! $valid ) {
			$labels = [
				'page_title'         => __( 'Testimonials Page Title', 'testimonials' ),
				'per_page'           => __( 'Testimonials Per Page', 'testimonials' ),
				'excerpt_length'     => __( 'Excerpt Length', 'testimonials' ),
				'order'              => __( 'Sorting Order', 'testimonials' ),
				'captcha_site_key'   => __( 'CAPTCHA Site Key', 'testimonials' ),
				'captcha_secret_key' => __( 'CAPTCHA Secret Key', 'testimonials' ),
			];
			$invalid_labels = array_map(
				static fn ( string $field ): string => $labels[ $field ],
				array_keys( $invalid_fields )
			);
			$message = sprintf(
				/* translators: %s: comma-separated list of setting labels. */
				__( 'Settings were not saved. Please check these fields: %s.', 'testimonials' ),
				implode( ', ', $invalid_labels )
			);
			add_settings_error( self::OPTION_NAME, 'invalid_settings', $message, 'error' );
			return $previous;
		}

		return $result;
	}
}
