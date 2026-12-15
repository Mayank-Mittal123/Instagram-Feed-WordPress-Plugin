<?php
/**
 * Elementor Widget: 9heaven Instagram Posts Carousel (Posts Only).
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Elementor_Posts_Widget extends NHIF_Elementor_Base_Widget {

	public function get_name() {
		return 'nhif_posts_carousel';
	}

	public function get_title() {
		return __( '9heaven Instagram Posts Carousel', '9heaven-instagram-feed' );
	}

	public function get_icon() {
		return 'eicon-media-carousel';
	}

	public function get_keywords() {
		return array( 'instagram', 'posts', 'feed', 'gallery', 'carousel', '9heaven' );
	}

	protected function get_feed_type() {
		return 'posts';
	}
}
