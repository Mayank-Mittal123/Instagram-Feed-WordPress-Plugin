<?php
/**
 * Elementor integration loader for 9heaven-instagram feed.
 *
 * Registers a custom "9heaven Instagram" category and separate
 * Reels-only and Posts-only Elementor widgets.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Elementor {

	/**
	 * Initialize Elementor hooks if Elementor is loaded.
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register the 9heaven Instagram widget category in Elementor.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public static function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'nhif-instagram',
			array(
				'title' => __( '9heaven Instagram', '9heaven-instagram-feed' ),
				'icon'  => 'eicon-instagram-gallery',
			)
		);
	}

	/**
	 * Ensure frontend carousel assets are registered for Elementor preview/frontend.
	 */
	public static function register_assets() {
		wp_register_style(
			'nhif-frontend',
			NHIF_PLUGIN_URL . 'assets/css/nhif-frontend.css',
			array(),
			NHIF_VERSION
		);

		wp_register_script(
			'nhif-carousel',
			NHIF_PLUGIN_URL . 'assets/js/nhif-carousel.js',
			array(),
			NHIF_VERSION,
			true
		);
	}

	/**
	 * Register separate Elementor widgets for Reels Only and Posts Only.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public static function register_widgets( $widgets_manager ) {
		require_once NHIF_PLUGIN_DIR . 'includes/elementor/class-nhif-elementor-base-widget.php';
		require_once NHIF_PLUGIN_DIR . 'includes/elementor/class-nhif-elementor-reels-widget.php';
		require_once NHIF_PLUGIN_DIR . 'includes/elementor/class-nhif-elementor-posts-widget.php';

		$widgets_manager->register( new NHIF_Elementor_Reels_Widget() );
		$widgets_manager->register( new NHIF_Elementor_Posts_Widget() );
	}
}
