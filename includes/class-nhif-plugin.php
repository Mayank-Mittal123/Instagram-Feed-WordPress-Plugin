<?php
/**
 * Main plugin orchestrator for 9heaven-instagram feed.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Plugin {

	const CRON_HOOK = 'nhif_refresh_token_event';

	/**
	 * Singleton instance.
	 *
	 * @var NHIF_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return NHIF_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: register hooks and initialize modules.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_action( self::CRON_HOOK, array( 'NHIF_API', 'maybe_refresh_token_cron' ) );

		NHIF_Shortcodes::init();
		NHIF_Blocks::init();
		NHIF_Elementor::init();

		if ( is_admin() ) {
			NHIF_Admin::init();
		}
	}

	/**
	 * Plugin activation routine.
	 */
	public static function activate() {
		if ( false === get_option( NHIF_Settings::OPTION_ACCOUNT ) ) {
			add_option( NHIF_Settings::OPTION_ACCOUNT, NHIF_Settings::get_account_defaults(), '', false );
		}
		if ( false === get_option( NHIF_Settings::OPTION_REELS ) ) {
			add_option( NHIF_Settings::OPTION_REELS, NHIF_Settings::get_reels_defaults() );
		}
		if ( false === get_option( NHIF_Settings::OPTION_POSTS ) ) {
			add_option( NHIF_Settings::OPTION_POSTS, NHIF_Settings::get_posts_defaults() );
		}

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Plugin deactivation routine.
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
		NHIF_API::clear_cache();
	}

	/**
	 * Load plugin translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'9heaven-instagram-feed',
			false,
			dirname( NHIF_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register frontend CSS and JS (enqueued on demand when a carousel renders).
	 */
	public function register_frontend_assets() {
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
}
