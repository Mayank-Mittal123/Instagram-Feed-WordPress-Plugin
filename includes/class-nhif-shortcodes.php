<?php
/**
 * Shortcodes for 9heaven-instagram feed.
 *
 * Provides separate shortcodes for Reels-only and Posts-only carousels,
 * plus a unified shortcode with a `type` parameter.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Shortcodes {

	/**
	 * Register plugin shortcodes.
	 */
	public static function init() {
		add_shortcode( '9heaven_instagram_reels', array( __CLASS__, 'render_reels' ) );
		add_shortcode( '9heaven_instagram_posts', array( __CLASS__, 'render_posts' ) );
		add_shortcode( '9heaven_instagram_feed', array( __CLASS__, 'render_feed' ) );
	}

	/**
	 * Shortcode: [9heaven_instagram_reels]
	 * Renders a Reels-only carousel.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_reels( $atts = array() ) {
		$atts = is_array( $atts ) ? $atts : array();
		return NHIF_Renderer::render_carousel( 'reels', $atts );
	}

	/**
	 * Shortcode: [9heaven_instagram_posts]
	 * Renders a Posts-only carousel.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_posts( $atts = array() ) {
		$atts = is_array( $atts ) ? $atts : array();
		return NHIF_Renderer::render_carousel( 'posts', $atts );
	}

	/**
	 * Shortcode: [9heaven_instagram_feed type="all|reels|posts"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_feed( $atts = array() ) {
		$atts = is_array( $atts ) ? $atts : array();
		$type = isset( $atts['type'] ) ? sanitize_key( $atts['type'] ) : 'all';
		if ( ! in_array( $type, array( 'reels', 'posts', 'all' ), true ) ) {
			$type = 'all';
		}
		return NHIF_Renderer::render_carousel( $type, $atts );
	}
}
