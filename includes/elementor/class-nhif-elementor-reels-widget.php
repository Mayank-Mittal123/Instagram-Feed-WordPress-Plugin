<?php
/**
 * Elementor Widget: 9heaven Instagram Reels Carousel (Reels Only).
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Elementor_Reels_Widget extends NHIF_Elementor_Base_Widget {

	public function get_name() {
		return 'nhif_reels_carousel';
	}

	public function get_title() {
		return __( '9heaven Instagram Reels Carousel', '9heaven-instagram-feed' );
	}

	public function get_icon() {
		return 'eicon-video-playlist';
	}

	public function get_keywords() {
		return array( 'instagram', 'reels', 'video', 'carousel', '9heaven' );
	}

	protected function get_feed_type() {
		return 'reels';
	}
}
