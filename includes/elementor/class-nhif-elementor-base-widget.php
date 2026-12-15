<?php
/**
 * Base Elementor widget for 9heaven-instagram feed carousels.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

abstract class NHIF_Elementor_Base_Widget extends Widget_Base {

	/**
	 * Return feed type: 'reels' or 'posts'.
	 *
	 * @return string
	 */
	abstract protected function get_feed_type();

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'nhif-instagram', 'general' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'nhif-frontend' );
	}

	/**
	 * Script dependencies.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'nhif-carousel' );
	}

	/**
	 * Register shared Content and Style controls for Reels/Posts carousels.
	 */
	protected function register_controls() {
		$type     = $this->get_feed_type();
		$is_reels = ( 'reels' === $type );
		$defaults = $is_reels ? NHIF_Settings::get_reels() : NHIF_Settings::get_posts();

		// Section 1: Feed & Layout.
		$this->start_controls_section(
			'nhif_section_content',
			array(
				'label' => $is_reels
					? __( 'Reels Carousel Settings', '9heaven-instagram-feed' )
					: __( 'Posts Carousel Settings', '9heaven-instagram-feed' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		if ( ! NHIF_Settings::is_connected() ) {
			$this->add_control(
				'nhif_connect_notice',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						/* translators: %s: settings URL */
						__( 'Instagram account is not connected yet. <a href="%s" target="_blank">Connect your Instagram account</a> in 9heaven Instagram settings.', '9heaven-instagram-feed' ),
						esc_url( admin_url( 'admin.php?page=nhif-settings&tab=account' ) )
					),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}

		$this->add_control(
			'show_header',
			array(
				'label'        => __( 'Show Header Bar', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', '9heaven-instagram-feed' ),
				'label_off'    => __( 'No', '9heaven-instagram-feed' ),
				'return_value' => '1',
				'default'      => ! empty( $defaults['show_header'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'header_title',
			array(
				'label'     => __( 'Header Title', '9heaven-instagram-feed' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => $defaults['header_title'],
				'condition' => array(
					'show_header' => '1',
				),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of Items', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => (int) $defaults['limit'],
			)
		);

		$this->add_control(
			'aspect_ratio',
			array(
				'label'   => __( 'Card Aspect Ratio', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $defaults['aspect_ratio'],
				'options' => array(
					'9/16' => __( '9:16 Vertical (Reels)', '9heaven-instagram-feed' ),
					'4/5'  => __( '4:5 Portrait', '9heaven-instagram-feed' ),
					'1/1'  => __( '1:1 Square', '9heaven-instagram-feed' ),
					'16/9' => __( '16:9 Landscape', '9heaven-instagram-feed' ),
				),
			)
		);

		$this->add_control(
			'slides_desktop',
			array(
				'label'   => __( 'Slides Per View (Desktop)', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 6,
				'default' => (int) $defaults['slides_desktop'],
			)
		);

		$this->add_control(
			'slides_tablet',
			array(
				'label'   => __( 'Slides Per View (Tablet)', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 4,
				'default' => (int) $defaults['slides_tablet'],
			)
		);

		$this->add_control(
			'slides_mobile',
			array(
				'label'   => __( 'Slides Per View (Mobile)', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 3,
				'default' => (int) $defaults['slides_mobile'],
			)
		);

		$this->add_control(
			'gap',
			array(
				'label'   => __( 'Gap Between Slides (px)', '9heaven-instagram-feed' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 48,
				'default' => (int) $defaults['gap'],
			)
		);

		$this->end_controls_section();

		// Section 2: Carousel Behavior.
		$this->start_controls_section(
			'nhif_section_carousel',
			array(
				'label' => __( 'Carousel & Interaction', '9heaven-instagram-feed' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Show Arrows', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['show_arrows'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Show Pagination Dots', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['show_dots'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop Carousel', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['loop'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['autoplay'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'autoplay_speed',
			array(
				'label'     => __( 'Autoplay Speed (ms)', '9heaven-instagram-feed' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1500,
				'max'       => 15000,
				'step'      => 500,
				'default'   => (int) $defaults['autoplay_speed'],
				'condition' => array(
					'autoplay' => '1',
				),
			)
		);

		$this->add_control(
			'show_caption',
			array(
				'label'        => __( 'Show Caption', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['show_caption'] ) ? '1' : '',
			)
		);

		$this->add_control(
			'caption_length',
			array(
				'label'     => __( 'Max Caption Characters', '9heaven-instagram-feed' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 20,
				'max'       => 500,
				'default'   => (int) $defaults['caption_length'],
				'condition' => array(
					'show_caption' => '1',
				),
			)
		);

		$this->add_control(
			'open_in_lightbox',
			array(
				'label'        => __( 'Open in Lightbox Modal', '9heaven-instagram-feed' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default'      => ! empty( $defaults['open_in_lightbox'] ) ? '1' : '',
			)
		);

		if ( $is_reels ) {
			$this->add_control(
				'hover_play',
				array(
					'label'        => __( 'Hover Muted Video Preview', '9heaven-instagram-feed' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => '1',
					'default'      => ! empty( $defaults['hover_play'] ) ? '1' : '',
				)
			);
		}

		$this->end_controls_section();

		// Section 3: Style Controls.
		$this->start_controls_section(
			'nhif_section_style',
			array(
				'label' => __( 'Carousel Styling', '9heaven-instagram-feed' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Header Title Color', '9heaven-instagram-feed' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .nhif-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Accent / Active Dot Color', '9heaven-instagram-feed' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .nhif-wrapper' => '--nhif-accent: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Card Border Radius (px)', '9heaven-instagram-feed' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 32,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .nhif-wrapper' => '--nhif-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the Elementor widget output on the frontend and editor preview.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$overrides = array(
			'show_header'      => '1' === ( $settings['show_header'] ?? '' ) ? 1 : 0,
			'header_title'     => $settings['header_title'] ?? '',
			'limit'            => $settings['limit'] ?? 10,
			'aspect_ratio'     => $settings['aspect_ratio'] ?? '1/1',
			'slides_desktop'   => $settings['slides_desktop'] ?? 4,
			'slides_tablet'    => $settings['slides_tablet'] ?? 2,
			'slides_mobile'    => $settings['slides_mobile'] ?? 1,
			'gap'              => $settings['gap'] ?? 16,
			'show_arrows'      => '1' === ( $settings['show_arrows'] ?? '' ) ? 1 : 0,
			'show_dots'        => '1' === ( $settings['show_dots'] ?? '' ) ? 1 : 0,
			'loop'             => '1' === ( $settings['loop'] ?? '' ) ? 1 : 0,
			'autoplay'         => '1' === ( $settings['autoplay'] ?? '' ) ? 1 : 0,
			'autoplay_speed'   => $settings['autoplay_speed'] ?? 4000,
			'show_caption'     => '1' === ( $settings['show_caption'] ?? '' ) ? 1 : 0,
			'caption_length'   => $settings['caption_length'] ?? 100,
			'open_in_lightbox' => '1' === ( $settings['open_in_lightbox'] ?? '' ) ? 1 : 0,
			'hover_play'       => '1' === ( $settings['hover_play'] ?? '' ) ? 1 : 0,
		);

		echo NHIF_Renderer::render_carousel( $this->get_feed_type(), $overrides ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
