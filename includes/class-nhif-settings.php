<?php
/**
 * Settings management for 9heaven-instagram feed.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Settings {

	const OPTION_ACCOUNT = 'nhif_account_settings';
	const OPTION_REELS   = 'nhif_reels_settings';
	const OPTION_POSTS   = 'nhif_posts_settings';
	const SECRET_KEYS    = array( 'fb_app_secret', 'app_secret', 'access_token' );

	/**
	 * Default account & API settings.
	 *
	 * @return array
	 */
	public static function get_account_defaults() {
		return array(
			'connection_method'   => 'facebook', // 'facebook' or 'instagram'.
			'relay_url'           => '',
			'fb_app_id'           => '',
			'fb_app_secret'       => '',
			'fb_page_name'        => '',
			'app_id'              => '',
			'app_secret'          => '',
			'access_token'        => '',
			'user_id'             => '',
			'username'            => '',
			'profile_picture_url' => '',
			'account_type'        => '',
			'media_count'         => 0,
			'token_expires_at'    => 0,
			'cache_duration'      => 3600, // 1 hour in seconds.
			'connected_at'        => 0,
		);
	}

	/**
	 * Default Reels carousel settings.
	 *
	 * @return array
	 */
	public static function get_reels_defaults() {
		return array(
			'limit'            => 10,
			'slides_desktop'   => 4,
			'slides_tablet'    => 2,
			'slides_mobile'    => 1,
			'gap'              => 16,
			'aspect_ratio'     => '9/16',
			'autoplay'         => 0,
			'autoplay_speed'   => 4000,
			'loop'             => 1,
			'show_arrows'      => 1,
			'show_dots'        => 1,
			'show_caption'     => 1,
			'caption_length'   => 80,
			'show_header'      => 1,
			'header_title'     => __( 'Instagram Reels', '9heaven-instagram-feed' ),
			'open_in_lightbox' => 1,
			'hover_play'       => 1,
		);
	}

	/**
	 * Default Posts carousel settings.
	 *
	 * @return array
	 */
	public static function get_posts_defaults() {
		return array(
			'limit'            => 10,
			'slides_desktop'   => 3,
			'slides_tablet'    => 2,
			'slides_mobile'    => 1,
			'gap'              => 16,
			'aspect_ratio'     => '1/1',
			'autoplay'         => 0,
			'autoplay_speed'   => 4500,
			'loop'             => 1,
			'show_arrows'      => 1,
			'show_dots'        => 1,
			'show_caption'     => 1,
			'caption_length'   => 100,
			'show_header'      => 1,
			'header_title'     => __( 'Instagram Posts', '9heaven-instagram-feed' ),
			'open_in_lightbox' => 1,
			'hover_play'       => 0,
		);
	}

	/**
	 * Retrieve account settings merged with defaults (decrypting secrets transparently).
	 *
	 * @return array
	 */
	public static function get_account() {
		$saved = get_option( self::OPTION_ACCOUNT, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$parsed = wp_parse_args( $saved, self::get_account_defaults() );

		foreach ( self::SECRET_KEYS as $key ) {
			if ( ! empty( $parsed[ $key ] ) ) {
				$parsed[ $key ] = self::decrypt_secret( (string) $parsed[ $key ] );
			}
		}

		return $parsed;
	}

	/**
	 * Update account settings (encrypting secrets at rest and disabling autoload).
	 *
	 * @param array $data Partial or full account settings.
	 * @return bool
	 */
	public static function update_account( $data ) {
		$current   = self::get_account();
		$merged    = array_merge( $current, is_array( $data ) ? $data : array() );
		$sanitized = self::sanitize_account( $merged, $current );

		foreach ( self::SECRET_KEYS as $key ) {
			if ( ! empty( $sanitized[ $key ] ) ) {
				$sanitized[ $key ] = self::encrypt_secret( (string) $sanitized[ $key ] );
			}
		}

		// Store with autoload = false so tokens/secrets are not loaded on every frontend request.
		return update_option( self::OPTION_ACCOUNT, $sanitized, false );
	}

	/**
	 * Retrieve Reels carousel settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_reels() {
		$saved = get_option( self::OPTION_REELS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_reels_defaults() );
	}

	/**
	 * Retrieve Posts carousel settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_posts() {
		$saved = get_option( self::OPTION_POSTS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_posts_defaults() );
	}

	/**
	 * Sanitize account settings.
	 *
	 * @param array      $input   Raw input.
	 * @param array|null $current Optional decrypted current account values.
	 * @return array
	 */
	public static function sanitize_account( $input, $current = null ) {
		$input = is_array( $input ) ? $input : array();
		if ( null === $current ) {
			$current = self::get_account();
		}

		$cache_duration = isset( $input['cache_duration'] ) ? absint( $input['cache_duration'] ) : $current['cache_duration'];
		if ( $cache_duration < 300 ) {
			$cache_duration = 300; // Minimum 5 minutes.
		}

		$method = isset( $input['connection_method'] ) && in_array( $input['connection_method'], array( 'facebook', 'instagram' ), true )
			? $input['connection_method']
			: $current['connection_method'];

		$relay_url = isset( $input['relay_url'] ) ? esc_url_raw( trim( (string) $input['relay_url'] ) ) : $current['relay_url'];
		$relay_url = rtrim( $relay_url, '/' );

		return array(
			'connection_method'   => $method,
			'relay_url'           => $relay_url,
			'fb_app_id'           => isset( $input['fb_app_id'] ) ? sanitize_text_field( trim( (string) $input['fb_app_id'] ) ) : $current['fb_app_id'],
			'fb_app_secret'       => self::resolve_secret_input( $input, 'fb_app_secret', $current ),
			'fb_page_name'        => isset( $input['fb_page_name'] ) ? sanitize_text_field( (string) $input['fb_page_name'] ) : $current['fb_page_name'],
			'app_id'              => isset( $input['app_id'] ) ? sanitize_text_field( trim( (string) $input['app_id'] ) ) : $current['app_id'],
			'app_secret'          => self::resolve_secret_input( $input, 'app_secret', $current ),
			'access_token'        => self::resolve_secret_input( $input, 'access_token', $current ),
			'user_id'             => isset( $input['user_id'] ) ? sanitize_text_field( (string) $input['user_id'] ) : $current['user_id'],
			'username'            => isset( $input['username'] ) ? sanitize_text_field( (string) $input['username'] ) : $current['username'],
			'profile_picture_url' => isset( $input['profile_picture_url'] ) ? esc_url_raw( (string) $input['profile_picture_url'] ) : $current['profile_picture_url'],
			'account_type'        => isset( $input['account_type'] ) ? sanitize_text_field( (string) $input['account_type'] ) : $current['account_type'],
			'media_count'         => isset( $input['media_count'] ) ? absint( $input['media_count'] ) : $current['media_count'],
			'token_expires_at'    => isset( $input['token_expires_at'] ) ? absint( $input['token_expires_at'] ) : $current['token_expires_at'],
			'cache_duration'      => $cache_duration,
			'connected_at'        => isset( $input['connected_at'] ) ? absint( $input['connected_at'] ) : $current['connected_at'],
		);
	}

	/**
	 * Preserve existing secret when incoming form input is masked (••••), otherwise sanitize.
	 *
	 * @param array  $input   Incoming payload.
	 * @param string $key     Secret key name.
	 * @param array  $current Decrypted current settings.
	 * @return string
	 */
	private static function resolve_secret_input( $input, $key, $current ) {
		if ( ! array_key_exists( $key, $input ) ) {
			return (string) ( $current[ $key ] ?? '' );
		}
		$val = sanitize_text_field( trim( (string) $input[ $key ] ) );
		if ( '' !== $val && false !== strpos( $val, '••••' ) ) {
			return (string) ( $current[ $key ] ?? '' );
		}
		return $val;
	}

	/**
	 * Encrypt a secret using AES-256-CBC keyed by wp_salt('auth').
	 *
	 * @param string $plain Plaintext secret.
	 * @return string
	 */
	public static function encrypt_secret( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		if ( 0 === strpos( $plain, 'enc:' ) || 0 === strpos( $plain, 'b64:' ) ) {
			return $plain;
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'b64:' . base64_encode( $plain );
		}
		$key = hash( 'sha256', self::secret_salt(), true );
		$iv  = random_bytes( 16 );
		$enc = openssl_encrypt( $plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $enc ) {
			return 'b64:' . base64_encode( $plain );
		}
		return 'enc:' . base64_encode( $iv . $enc );
	}

	/**
	 * Decrypt a stored secret (transparently returns legacy plaintext values).
	 *
	 * @param string $stored Stored secret value.
	 * @return string
	 */
	public static function decrypt_secret( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			$dec = base64_decode( substr( $stored, 4 ), true );
			return false === $dec ? '' : $dec;
		}
		if ( 0 === strpos( $stored, 'enc:' ) && function_exists( 'openssl_decrypt' ) ) {
			$raw = base64_decode( substr( $stored, 4 ), true );
			if ( false === $raw || strlen( $raw ) <= 16 ) {
				return '';
			}
			$iv  = substr( $raw, 0, 16 );
			$enc = substr( $raw, 16 );
			$key = hash( 'sha256', self::secret_salt(), true );
			$dec = openssl_decrypt( $enc, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
			return false === $dec ? '' : $dec;
		}
		// Legacy v1.0.0 unencrypted value.
		return $stored;
	}

	/**
	 * Mask a secret for safe admin placeholder display.
	 *
	 * @param string $secret Plaintext secret.
	 * @return string
	 */
	public static function mask_secret( $secret ) {
		$secret = (string) $secret;
		$len    = strlen( $secret );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 8 ) {
			return str_repeat( '•', $len );
		}
		return substr( $secret, 0, 4 ) . '••••••••' . substr( $secret, -4 );
	}

	/**
	 * Resolve site-specific encryption salt.
	 *
	 * @return string
	 */
	private static function secret_salt() {
		if ( function_exists( 'wp_salt' ) ) {
			return (string) wp_salt( 'auth' );
		}
		return defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : 'nhif-fallback-auth-salt';
	}

	/**
	 * Sanitize carousel settings (used for both Reels and Posts).
	 *
	 * @param array  $input Raw input.
	 * @param string $type  'reels' or 'posts'.
	 * @return array
	 */
	public static function sanitize_carousel( $input, $type = 'reels' ) {
		$defaults = ( 'posts' === $type ) ? self::get_posts_defaults() : self::get_reels_defaults();
		$input    = is_array( $input ) ? $input : array();

		$allowed_ratios = array( '9/16', '4/5', '1/1', '16/9' );
		$aspect_ratio   = isset( $input['aspect_ratio'] ) && in_array( $input['aspect_ratio'], $allowed_ratios, true )
			? $input['aspect_ratio']
			: $defaults['aspect_ratio'];

		$limit = isset( $input['limit'] ) ? absint( $input['limit'] ) : $defaults['limit'];
		$limit = max( 1, min( 50, $limit ) );

		$slides_desktop = isset( $input['slides_desktop'] ) ? absint( $input['slides_desktop'] ) : $defaults['slides_desktop'];
		$slides_desktop = max( 1, min( 6, $slides_desktop ) );

		$slides_tablet = isset( $input['slides_tablet'] ) ? absint( $input['slides_tablet'] ) : $defaults['slides_tablet'];
		$slides_tablet = max( 1, min( 4, $slides_tablet ) );

		$slides_mobile = isset( $input['slides_mobile'] ) ? absint( $input['slides_mobile'] ) : $defaults['slides_mobile'];
		$slides_mobile = max( 1, min( 3, $slides_mobile ) );

		$gap = isset( $input['gap'] ) ? absint( $input['gap'] ) : $defaults['gap'];
		$gap = max( 0, min( 48, $gap ) );

		$autoplay_speed = isset( $input['autoplay_speed'] ) ? absint( $input['autoplay_speed'] ) : $defaults['autoplay_speed'];
		$autoplay_speed = max( 1500, min( 15000, $autoplay_speed ) );

		$caption_length = isset( $input['caption_length'] ) ? absint( $input['caption_length'] ) : $defaults['caption_length'];
		$caption_length = max( 20, min( 500, $caption_length ) );

		return array(
			'limit'            => $limit,
			'slides_desktop'   => $slides_desktop,
			'slides_tablet'    => $slides_tablet,
			'slides_mobile'    => $slides_mobile,
			'gap'              => $gap,
			'aspect_ratio'     => $aspect_ratio,
			'autoplay'         => ! empty( $input['autoplay'] ) ? 1 : 0,
			'autoplay_speed'   => $autoplay_speed,
			'loop'             => ! empty( $input['loop'] ) ? 1 : 0,
			'show_arrows'      => ! empty( $input['show_arrows'] ) ? 1 : 0,
			'show_dots'        => ! empty( $input['show_dots'] ) ? 1 : 0,
			'show_caption'     => ! empty( $input['show_caption'] ) ? 1 : 0,
			'caption_length'   => $caption_length,
			'show_header'      => ! empty( $input['show_header'] ) ? 1 : 0,
			'header_title'     => isset( $input['header_title'] ) ? sanitize_text_field( $input['header_title'] ) : $defaults['header_title'],
			'open_in_lightbox' => ! empty( $input['open_in_lightbox'] ) ? 1 : 0,
			'hover_play'       => ! empty( $input['hover_play'] ) ? 1 : 0,
		);
	}

	/**
	 * Sanitize Reels settings callback for register_setting.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_reels( $input ) {
		return self::sanitize_carousel( $input, 'reels' );
	}

	/**
	 * Sanitize Posts settings callback for register_setting.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_posts( $input ) {
		return self::sanitize_carousel( $input, 'posts' );
	}

	/**
	 * Check whether an Instagram account is currently connected.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$account = self::get_account();
		return ! empty( $account['access_token'] );
	}
}
