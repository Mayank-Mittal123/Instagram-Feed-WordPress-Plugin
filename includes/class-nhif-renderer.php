<?php
/**
 * Frontend Carousel & Lightbox HTML renderer for 9heaven-instagram feed.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Renderer {

	/**
	 * Counter to generate unique carousel DOM IDs on a page.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Render an Instagram carousel for 'reels', 'posts', or 'all'.
	 *
	 * @param string $type      'reels', 'posts', or 'all'.
	 * @param array  $overrides Optional shortcode/block attribute overrides.
	 * @return string HTML markup.
	 */
	public static function render_carousel( $type = 'all', $overrides = array() ) {
		$type = in_array( $type, array( 'reels', 'posts', 'all' ), true ) ? $type : 'all';

		// Enqueue frontend assets on demand.
		wp_enqueue_style( 'nhif-frontend' );
		wp_enqueue_script( 'nhif-carousel' );

		$defaults = ( 'reels' === $type ) ? NHIF_Settings::get_reels() : NHIF_Settings::get_posts();
		$config   = self::merge_config( $defaults, $overrides );

		$items = NHIF_API::get_media( $type, $config['limit'] );

		if ( is_wp_error( $items ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return sprintf(
					'<div class="nhif-notice nhif-notice-error"><strong>%s:</strong> %s</div>',
					esc_html__( '9heaven-instagram feed', '9heaven-instagram-feed' ),
					esc_html( $items->get_error_message() )
				);
			}
			return '';
		}

		if ( empty( $items ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				$empty_msg = ( 'reels' === $type )
					? __( 'No Instagram Reels found on the connected account.', '9heaven-instagram-feed' )
					: ( ( 'posts' === $type )
						? __( 'No Instagram Posts found on the connected account.', '9heaven-instagram-feed' )
						: __( 'No Instagram media found on the connected account.', '9heaven-instagram-feed' )
					);
				return sprintf(
					'<div class="nhif-notice nhif-notice-info"><strong>%s:</strong> %s</div>',
					esc_html__( '9heaven-instagram feed', '9heaven-instagram-feed' ),
					esc_html( $empty_msg )
				);
			}
			return '';
		}

		self::$instance_counter++;
		$carousel_id = 'nhif-carousel-' . self::$instance_counter;
		$account     = NHIF_Settings::get_account();
		$username    = ! empty( $account['username'] ) ? $account['username'] : ( ! empty( $items[0]['username'] ) ? $items[0]['username'] : '' );

		$ratio_css = str_replace( '/', ' / ', $config['aspect_ratio'] );

		$data_attrs = array(
			'data-nhif-carousel' => '1',
			'data-type'          => $type,
			'data-desktop'       => $config['slides_desktop'],
			'data-tablet'        => $config['slides_tablet'],
			'data-mobile'        => $config['slides_mobile'],
			'data-gap'           => $config['gap'],
			'data-autoplay'      => $config['autoplay'] ? '1' : '0',
			'data-speed'         => $config['autoplay_speed'],
			'data-loop'          => $config['loop'] ? '1' : '0',
			'data-lightbox'      => $config['open_in_lightbox'] ? '1' : '0',
			'data-hover-play'    => $config['hover_play'] ? '1' : '0',
		);

		$attr_string = '';
		foreach ( $data_attrs as $k => $v ) {
			$attr_string .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( $v ) );
		}

		$inline_vars = sprintf(
			'--nhif-slides-desktop:%d;--nhif-slides-tablet:%d;--nhif-slides-mobile:%d;--nhif-gap:%dpx;--nhif-aspect-ratio:%s;',
			absint( $config['slides_desktop'] ),
			absint( $config['slides_tablet'] ),
			absint( $config['slides_mobile'] ),
			absint( $config['gap'] ),
			esc_attr( $ratio_css )
		);

		ob_start();
		?>
		<section id="<?php echo esc_attr( $carousel_id ); ?>" class="nhif-wrapper nhif-type-<?php echo esc_attr( $type ); ?>" style="<?php echo esc_attr( $inline_vars ); ?>"<?php echo $attr_string; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( ! empty( $config['show_header'] ) ) : ?>
				<div class="nhif-header">
					<div class="nhif-header-left">
						<span class="nhif-ig-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
						</span>
						<div class="nhif-header-titles">
							<?php if ( ! empty( $config['header_title'] ) ) : ?>
								<h3 class="nhif-title"><?php echo esc_html( $config['header_title'] ); ?></h3>
							<?php endif; ?>
							<?php if ( ! empty( $username ) ) : ?>
								<a class="nhif-handle" href="<?php echo esc_url( 'https://www.instagram.com/' . rawurlencode( $username ) . '/' ); ?>" target="_blank" rel="noopener noreferrer">
									@<?php echo esc_html( $username ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( ! empty( $username ) ) : ?>
						<a class="nhif-follow-btn" href="<?php echo esc_url( 'https://www.instagram.com/' . rawurlencode( $username ) . '/' ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Follow on Instagram', '9heaven-instagram-feed' ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="nhif-carousel-stage">
				<?php if ( ! empty( $config['show_arrows'] ) ) : ?>
					<button type="button" class="nhif-nav nhif-prev" aria-label="<?php esc_attr_e( 'Previous slides', '9heaven-instagram-feed' ); ?>">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
					</button>
				<?php endif; ?>

				<div class="nhif-viewport" tabindex="0" role="region" aria-label="<?php echo esc_attr( $config['header_title'] ? $config['header_title'] : __( 'Instagram Carousel', '9heaven-instagram-feed' ) ); ?>">
					<div class="nhif-track">
						<?php foreach ( $items as $index => $item ) : ?>
							<?php echo self::render_slide( $item, $index, $config ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endforeach; ?>
					</div>
				</div>

				<?php if ( ! empty( $config['show_arrows'] ) ) : ?>
					<button type="button" class="nhif-nav nhif-next" aria-label="<?php esc_attr_e( 'Next slides', '9heaven-instagram-feed' ); ?>">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $config['show_dots'] ) ) : ?>
				<div class="nhif-dots" role="tablist" aria-label="<?php esc_attr_e( 'Carousel pagination', '9heaven-instagram-feed' ); ?>"></div>
			<?php endif; ?>
		</section>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render a single carousel slide card.
	 *
	 * @param array $item   Normalized media item.
	 * @param int   $index  Zero-based index.
	 * @param array $config Carousel configuration.
	 * @return string
	 */
	private static function render_slide( $item, $index, $config ) {
		$caption_full  = $item['caption'];
		$caption_short = self::truncate_text( $caption_full, absint( $config['caption_length'] ) );
		$is_video      = ( 'VIDEO' === $item['media_type'] );
		$is_reel       = ! empty( $item['is_reel'] );
		$is_album      = ( 'CAROUSEL_ALBUM' === $item['media_type'] );
		$date_label    = '';

		if ( ! empty( $item['timestamp'] ) ) {
			$ts = strtotime( $item['timestamp'] );
			if ( $ts ) {
				$date_label = date_i18n( get_option( 'date_format' ), $ts );
			}
		}

		$lightbox_payload = array(
			'id'            => $item['id'],
			'media_type'    => $item['media_type'],
			'is_reel'       => $is_reel,
			'media_url'     => $item['media_url'],
			'display_image' => $item['display_image'],
			'caption'       => $caption_full,
			'permalink'     => $item['permalink'],
			'username'      => $item['username'],
			'date'          => $date_label,
			'children'      => $item['children'],
		);

		$alt_text = $caption_short ? $caption_short : __( 'Instagram media', '9heaven-instagram-feed' );

		ob_start();
		?>
		<article class="nhif-slide <?php echo $is_reel ? 'nhif-is-reel' : 'nhif-is-post'; ?>" data-slide-index="<?php echo esc_attr( $index ); ?>">
			<div class="nhif-card-item">
				<a
					class="nhif-media-link"
					href="<?php echo esc_url( $item['permalink'] ? $item['permalink'] : '#' ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					data-nhif-item="<?php echo esc_attr( wp_json_encode( $lightbox_payload ) ); ?>"
					aria-label="<?php echo esc_attr( $alt_text ); ?>"
				>
					<div class="nhif-media-frame">
						<?php if ( ! empty( $item['display_image'] ) ) : ?>
							<img
								class="nhif-thumb"
								src="<?php echo esc_url( $item['display_image'] ); ?>"
								alt="<?php echo esc_attr( $alt_text ); ?>"
								loading="lazy"
								decoding="async"
							/>
						<?php endif; ?>

						<?php if ( $is_video && ! empty( $item['media_url'] ) && ! empty( $config['hover_play'] ) ) : ?>
							<video
								class="nhif-hover-video"
								src="<?php echo esc_url( $item['media_url'] ); ?>"
								muted
								loop
								playsinline
								preload="none"
							></video>
						<?php endif; ?>

						<?php if ( $is_reel ) : ?>
							<span class="nhif-type-badge nhif-badge-reel" aria-label="<?php esc_attr_e( 'Reel', '9heaven-instagram-feed' ); ?>">
								<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
								<span><?php esc_html_e( 'Reel', '9heaven-instagram-feed' ); ?></span>
							</span>
							<span class="nhif-play-center" aria-hidden="true">
								<svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor"><polygon points="7 4 20 12 7 20 7 4"></polygon></svg>
							</span>
						<?php elseif ( $is_album ) : ?>
							<span class="nhif-type-badge nhif-badge-album" aria-label="<?php esc_attr_e( 'Carousel Post', '9heaven-instagram-feed' ); ?>">
								<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="13" height="13" rx="2"></rect><path d="M8 21h11a2 2 0 0 0 2-2V8"></path></svg>
							</span>
						<?php elseif ( $is_video ) : ?>
							<span class="nhif-type-badge nhif-badge-video" aria-label="<?php esc_attr_e( 'Video', '9heaven-instagram-feed' ); ?>">
								<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
							</span>
						<?php endif; ?>

						<div class="nhif-hover-overlay">
							<span class="nhif-view-cta">
								<?php echo $is_reel ? esc_html__( 'Watch Reel', '9heaven-instagram-feed' ) : esc_html__( 'View Post', '9heaven-instagram-feed' ); ?>
							</span>
						</div>
					</div>
				</a>

				<?php if ( ! empty( $config['show_caption'] ) && ( ! empty( $caption_short ) || ! empty( $date_label ) ) ) : ?>
					<div class="nhif-card-body">
						<?php if ( ! empty( $caption_short ) ) : ?>
							<p class="nhif-caption"><?php echo esc_html( $caption_short ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $date_label ) ) : ?>
							<span class="nhif-date"><?php echo esc_html( $date_label ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * Merge shortcode/block overrides with saved defaults safely.
	 *
	 * @param array $defaults  Saved defaults.
	 * @param array $overrides Overrides from shortcode or block.
	 * @return array
	 */
	private static function merge_config( $defaults, $overrides ) {
		if ( ! is_array( $overrides ) ) {
			return $defaults;
		}

		$merged = $defaults;
		$int_keys = array( 'limit', 'slides_desktop', 'slides_tablet', 'slides_mobile', 'gap', 'autoplay_speed', 'caption_length' );
		$bool_keys = array( 'autoplay', 'loop', 'show_arrows', 'show_dots', 'show_caption', 'show_header', 'open_in_lightbox', 'hover_play' );

		foreach ( $int_keys as $key ) {
			if ( isset( $overrides[ $key ] ) && '' !== $overrides[ $key ] ) {
				$merged[ $key ] = absint( $overrides[ $key ] );
			}
		}

		foreach ( $bool_keys as $key ) {
			if ( isset( $overrides[ $key ] ) && '' !== $overrides[ $key ] ) {
				$merged[ $key ] = filter_var( $overrides[ $key ], FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;
			}
		}

		if ( isset( $overrides['aspect_ratio'] ) && in_array( $overrides['aspect_ratio'], array( '9/16', '4/5', '1/1', '16/9' ), true ) ) {
			$merged['aspect_ratio'] = $overrides['aspect_ratio'];
		}

		if ( isset( $overrides['header_title'] ) && '' !== $overrides['header_title'] ) {
			$merged['header_title'] = sanitize_text_field( $overrides['header_title'] );
		}

		$merged['limit']          = max( 1, min( 50, $merged['limit'] ) );
		$merged['slides_desktop'] = max( 1, min( 6, $merged['slides_desktop'] ) );
		$merged['slides_tablet']  = max( 1, min( 4, $merged['slides_tablet'] ) );
		$merged['slides_mobile']  = max( 1, min( 3, $merged['slides_mobile'] ) );

		return $merged;
	}

	/**
	 * Truncate text cleanly without breaking multibyte characters.
	 *
	 * @param string $text   Input text.
	 * @param int    $length Max characters.
	 * @return string
	 */
	private static function truncate_text( $text, $length = 100 ) {
		$text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
		if ( '' === $text ) {
			return '';
		}
		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $text ) <= $length ) {
				return $text;
			}
			return rtrim( mb_substr( $text, 0, $length ) ) . '…';
		}
		if ( strlen( $text ) <= $length ) {
			return $text;
		}
		return rtrim( substr( $text, 0, $length ) ) . '…';
	}
}
