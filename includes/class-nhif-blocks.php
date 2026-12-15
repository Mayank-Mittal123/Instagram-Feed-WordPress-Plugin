<?php
/**
 * Dedicated Gutenberg Blocks for Reels Only and Posts Only carousels.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Blocks {

	/**
	 * Register block initialization hook.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
	}

	/**
	 * Register separate Gutenberg blocks for Reels Only and Posts Only.
	 */
	public static function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'nhif-blocks-editor',
			NHIF_PLUGIN_URL . 'assets/js/nhif-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			NHIF_VERSION,
			true
		);

		$reels_defaults = NHIF_Settings::get_reels();
		$posts_defaults = NHIF_Settings::get_posts();

		$shared_schema = array(
			'limit'          => array( 'type' => 'number' ),
			'slides_desktop' => array( 'type' => 'number' ),
			'slides_tablet'  => array( 'type' => 'number' ),
			'slides_mobile'  => array( 'type' => 'number' ),
			'aspect_ratio'   => array( 'type' => 'string' ),
			'autoplay'       => array( 'type' => 'boolean' ),
			'loop'           => array( 'type' => 'boolean' ),
			'show_arrows'    => array( 'type' => 'boolean' ),
			'show_dots'      => array( 'type' => 'boolean' ),
			'show_caption'   => array( 'type' => 'boolean' ),
			'show_header'    => array( 'type' => 'boolean' ),
			'header_title'   => array( 'type' => 'string' ),
		);

		// Block 1: Reels Only Carousel.
		$reels_attrs                   = $shared_schema;
		$reels_attrs['limit']['default']          = (int) $reels_defaults['limit'];
		$reels_attrs['slides_desktop']['default'] = (int) $reels_defaults['slides_desktop'];
		$reels_attrs['slides_tablet']['default']  = (int) $reels_defaults['slides_tablet'];
		$reels_attrs['slides_mobile']['default']  = (int) $reels_defaults['slides_mobile'];
		$reels_attrs['aspect_ratio']['default']   = (string) $reels_defaults['aspect_ratio'];
		$reels_attrs['autoplay']['default']       = (bool) $reels_defaults['autoplay'];
		$reels_attrs['loop']['default']           = (bool) $reels_defaults['loop'];
		$reels_attrs['show_arrows']['default']    = (bool) $reels_defaults['show_arrows'];
		$reels_attrs['show_dots']['default']      = (bool) $reels_defaults['show_dots'];
		$reels_attrs['show_caption']['default']   = (bool) $reels_defaults['show_caption'];
		$reels_attrs['show_header']['default']    = (bool) $reels_defaults['show_header'];
		$reels_attrs['header_title']['default']   = (string) $reels_defaults['header_title'];

		register_block_type(
			'nhif/reels-carousel',
			array(
				'editor_script'   => 'nhif-blocks-editor',
				'style'           => 'nhif-frontend',
				'attributes'      => $reels_attrs,
				'render_callback' => array( __CLASS__, 'render_reels_block' ),
			)
		);

		// Block 2: Posts Only Carousel.
		$posts_attrs                   = $shared_schema;
		$posts_attrs['limit']['default']          = (int) $posts_defaults['limit'];
		$posts_attrs['slides_desktop']['default'] = (int) $posts_defaults['slides_desktop'];
		$posts_attrs['slides_tablet']['default']  = (int) $posts_defaults['slides_tablet'];
		$posts_attrs['slides_mobile']['default']  = (int) $posts_defaults['slides_mobile'];
		$posts_attrs['aspect_ratio']['default']   = (string) $posts_defaults['aspect_ratio'];
		$posts_attrs['autoplay']['default']       = (bool) $posts_defaults['autoplay'];
		$posts_attrs['loop']['default']           = (bool) $posts_defaults['loop'];
		$posts_attrs['show_arrows']['default']    = (bool) $posts_defaults['show_arrows'];
		$posts_attrs['show_dots']['default']      = (bool) $posts_defaults['show_dots'];
		$posts_attrs['show_caption']['default']   = (bool) $posts_defaults['show_caption'];
		$posts_attrs['show_header']['default']    = (bool) $posts_defaults['show_header'];
		$posts_attrs['header_title']['default']   = (string) $posts_defaults['header_title'];

		register_block_type(
			'nhif/posts-carousel',
			array(
				'editor_script'   => 'nhif-blocks-editor',
				'style'           => 'nhif-frontend',
				'attributes'      => $posts_attrs,
				'render_callback' => array( __CLASS__, 'render_posts_block' ),
			)
		);
	}

	/**
	 * Server-side render callback for the Reels Only block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_reels_block( $attributes ) {
		return NHIF_Renderer::render_carousel( 'reels', $attributes );
	}

	/**
	 * Server-side render callback for the Posts Only block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_posts_block( $attributes ) {
		return NHIF_Renderer::render_carousel( 'posts', $attributes );
	}
}
