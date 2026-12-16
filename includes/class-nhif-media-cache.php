<?php
/**
 * Local thumbnail cache for 9heaven-instagram feed.
 *
 * Downloads Instagram CDN cover images into wp-content/uploads/nhif-cache/
 * so expiring Meta signed CDN URLs never break frontend carousels.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Media_Cache {

	const SUBDIR       = 'nhif-cache';
	const MAX_BYTES    = 5242880; // 5 MB safety limit.
	const MAX_AGE_SECS = 604800;  // 7 days.

	/**
	 * Ensure cache directory exists and return ['dir' => ..., 'url' => ...].
	 *
	 * @return array{dir: string, url: string}|null
	 */
	public static function get_cache_location() {
		if ( ! function_exists( 'wp_upload_dir' ) ) {
			return null;
		}
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) || empty( $upload['basedir'] ) || empty( $upload['baseurl'] ) ) {
			return null;
		}

		$dir = trailingslashit( $upload['basedir'] ) . self::SUBDIR;
		$url = trailingslashit( $upload['baseurl'] ) . self::SUBDIR;

		if ( ! is_dir( $dir ) ) {
			if ( function_exists( 'wp_mkdir_p' ) ) {
				wp_mkdir_p( $dir );
			} else {
				mkdir( $dir, 0755, true );
			}
			if ( is_dir( $dir ) ) {
				@file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" );
			}
		}

		if ( ! is_dir( $dir ) ) {
			return null;
		}

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Cache a remote image URL locally and return the local URL (or original URL on fallback).
	 *
	 * @param string $remote_url Remote Meta CDN image URL.
	 * @param string $media_id   Instagram media ID.
	 * @return string
	 */
	public static function cache_image( $remote_url, $media_id ) {
		if ( empty( $remote_url ) || ! function_exists( 'wp_remote_get' ) ) {
			return (string) $remote_url;
		}

		$loc = self::get_cache_location();
		if ( null === $loc ) {
			return (string) $remote_url;
		}

		$hash = md5( $media_id . '|' . strtok( (string) $remote_url, '?' ) );

		// Reuse existing cached image if fresh.
		foreach ( array( 'jpg', 'jpeg', 'png', 'webp' ) as $ext ) {
			$existing = $loc['dir'] . '/' . $hash . '.' . $ext;
			if ( is_file( $existing ) && ( time() - (int) filemtime( $existing ) ) < self::MAX_AGE_SECS ) {
				return $loc['url'] . '/' . $hash . '.' . $ext;
			}
		}

		$response = wp_remote_get(
			$remote_url,
			array(
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return (string) $remote_url;
		}

		$content_type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		$ext          = self::ext_from_mime( $content_type );
		if ( '' === $ext ) {
			return (string) $remote_url;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === $body || strlen( $body ) > self::MAX_BYTES ) {
			return (string) $remote_url;
		}

		$target_file = $loc['dir'] . '/' . $hash . '.' . $ext;
		if ( false === @file_put_contents( $target_file, $body ) ) {
			return (string) $remote_url;
		}

		return $loc['url'] . '/' . $hash . '.' . $ext;
	}

	/**
	 * Remove all locally cached thumbnail files.
	 */
	public static function clear_all() {
		$loc = self::get_cache_location();
		if ( null === $loc || ! is_dir( $loc['dir'] ) ) {
			return;
		}

		$files = glob( $loc['dir'] . '/*' );
		if ( is_array( $files ) ) {
			foreach ( $files as $file ) {
				if ( is_file( $file ) && 'index.php' !== basename( $file ) ) {
					@unlink( $file );
				}
			}
		}
	}

	/**
	 * Map image Content-Type header to safe file extension.
	 *
	 * @param string $mime Content-Type value.
	 * @return string
	 */
	private static function ext_from_mime( $mime ) {
		if ( false !== strpos( $mime, 'image/jpeg' ) || false !== strpos( $mime, 'image/jpg' ) ) {
			return 'jpg';
		}
		if ( false !== strpos( $mime, 'image/png' ) ) {
			return 'png';
		}
		if ( false !== strpos( $mime, 'image/webp' ) ) {
			return 'webp';
		}
		return '';
	}
}
