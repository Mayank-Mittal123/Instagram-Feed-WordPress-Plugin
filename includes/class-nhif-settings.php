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

	/**
	 * Default account & API settings.
	 *
	 * @return array
	 */
	public static function get_account_defaults() {
		return array(
			'connection_method'   => 'facebook', // 'facebook' or 'instagram'.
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
	 * Retrieve account settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_account() {
		$saved = get_option( self::OPTION_ACCOUNT, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_account_defaults() );
	}

	/**
	 * Update account settings.
	 *
	 * @param array $data Partial or full account settings.
	 * @return bool
	 */
	public static function update_account( $data ) {
		$current = self::get_account();
		$merged  = array_merge( $current, $data );
		return update_option( self::OPTION_ACCOUNT, self::sanitize_account( $merged ) );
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
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_account( $input ) {
		$defaults = self::get_account_defaults();
		$input    = is_array( $input ) ? $input : array();
		$current  = self::get_account();

		$cache_duration = isset( $input['cache_duration'] ) ? absint( $input['cache_duration'] ) : $current['cache_duration'];
		if ( $cache_duration < 300 ) {
			$cache_duration = 300; // Minimum 5 minutes.
		}

		$method = isset( $input['connection_method'] ) && in_array( $input['connection_method'], array( 'facebook', 'instagram' ), true )
			? $input['connection_method']
			: $current['connection_method'];

		return array(
			'connection_method'   => $method,
			'fb_app_id'           => isset( $input['fb_app_id'] ) ? sanitize_text_field( trim( $input['fb_app_id'] ) ) : $current['fb_app_id'],
			'fb_app_secret'       => isset( $input['fb_app_secret'] ) ? sanitize_text_field( trim( $input['fb_app_secret'] ) ) : $current['fb_app_secret'],
			'fb_page_name'        => isset( $input['fb_page_name'] ) ? sanitize_text_field( $input['fb_page_name'] ) : $current['fb_page_name'],
			'app_id'              => isset( $input['app_id'] ) ? sanitize_text_field( trim( $input['app_id'] ) ) : $current['app_id'],
			'app_secret'          => isset( $input['app_secret'] ) ? sanitize_text_field( trim( $input['app_secret'] ) ) : $current['app_secret'],
			'access_token'        => isset( $input['access_token'] ) ? sanitize_text_field( trim( $input['access_token'] ) ) : $current['access_token'],
			'user_id'             => isset( $input['user_id'] ) ? sanitize_text_field( $input['user_id'] ) : $current['user_id'],
			'username'            => isset( $input['username'] ) ? sanitize_text_field( $input['username'] ) : $current['username'],
			'profile_picture_url' => isset( $input['profile_picture_url'] ) ? esc_url_raw( $input['profile_picture_url'] ) : $current['profile_picture_url'],
			'account_type'        => isset( $input['account_type'] ) ? sanitize_text_field( $input['account_type'] ) : $current['account_type'],
			'media_count'         => isset( $input['media_count'] ) ? absint( $input['media_count'] ) : $current['media_count'],
			'token_expires_at'    => isset( $input['token_expires_at'] ) ? absint( $input['token_expires_at'] ) : $current['token_expires_at'],
			'cache_duration'      => $cache_duration,
			'connected_at'        => isset( $input['connected_at'] ) ? absint( $input['connected_at'] ) : $defaults['connected_at'],
		);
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
