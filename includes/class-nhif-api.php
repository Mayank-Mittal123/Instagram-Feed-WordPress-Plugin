<?php
/**
 * Instagram API client for 9heaven-instagram feed.
 *
 * Uses the Instagram API with Instagram Login (graph.instagram.com) to
 * authenticate accounts, refresh long-lived tokens, and fetch Reels and Posts.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_API {

	const OAUTH_AUTHORIZE_URL  = 'https://www.instagram.com/oauth/authorize';
	const OAUTH_TOKEN_URL      = 'https://api.instagram.com/oauth/access_token';
	const GRAPH_BASE_URL       = 'https://graph.instagram.com';
	const FB_GRAPH_VERSION     = 'v23.0';
	const FB_OAUTH_DIALOG_URL  = 'https://www.facebook.com/v23.0/dialog/oauth';
	const FB_GRAPH_BASE_URL    = 'https://graph.facebook.com/v23.0';
	const CACHE_KEY_PREFIX     = 'nhif_media_cache_';
	const STALE_KEY_PREFIX     = 'nhif_media_stale_';
	const LOCK_KEY_PREFIX      = 'nhif_media_lock_';
	const MAX_PAGINATION_PAGES = 5;

	/**
	 * Resolve configured OAuth Relay URL (wp-config constant > filter > saved setting).
	 *
	 * @return string
	 */
	public static function get_relay_url() {
		$url = '';
		if ( defined( 'NHIF_RELAY_URL' ) && is_string( NHIF_RELAY_URL ) && '' !== trim( NHIF_RELAY_URL ) ) {
			$url = trim( NHIF_RELAY_URL );
		} else {
			$account = NHIF_Settings::get_account();
			if ( ! empty( $account['relay_url'] ) ) {
				$url = (string) $account['relay_url'];
			} elseif ( defined( 'NHIF_DEFAULT_RELAY_URL' ) && is_string( NHIF_DEFAULT_RELAY_URL ) ) {
				$url = trim( NHIF_DEFAULT_RELAY_URL );
			}
		}

		if ( function_exists( 'apply_filters' ) ) {
			$url = (string) apply_filters( 'nhif_relay_url', $url );
		}

		return rtrim( $url, '/' );
	}

	/**
	 * Build the plugin admin return URL for 1-click relay callbacks.
	 *
	 * @return string
	 */
	public static function get_relay_redirect_uri() {
		return admin_url( 'admin.php?page=nhif-settings&nhif_relay=callback' );
	}

	/**
	 * Build the 1-click Relay authorization start URL.
	 *
	 * @param string $provider 'facebook' or 'instagram'.
	 * @param string $state    Single-use CSRF state token.
	 * @return string
	 */
	public static function get_relay_connect_url( $provider, $state ) {
		$relay = self::get_relay_url();
		if ( '' === $relay ) {
			return '';
		}
		$provider = ( 'instagram' === $provider ) ? 'instagram' : 'facebook';

		return add_query_arg(
			array(
				'provider'   => $provider,
				'return_url' => rawurlencode( self::get_relay_redirect_uri() ),
				'state'      => rawurlencode( (string) $state ),
			),
			$relay . '/connect'
		);
	}

	/**
	 * Exchange a one-time relay ticket server-to-server for Meta account tokens.
	 *
	 * @param string $ticket Sealed relay ticket from callback query string.
	 * @param string $state  Single-use WP state token.
	 * @return array|WP_Error
	 */
	public static function exchange_relay_ticket( $ticket, $state ) {
		$relay = self::get_relay_url();
		if ( '' === $relay ) {
			return new WP_Error( 'nhif_no_relay', __( 'OAuth Relay URL is not configured.', '9heaven-instagram-feed' ) );
		}

		$response = wp_remote_post(
			$relay . '/exchange',
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'ticket' => (string) $ticket,
						'state'  => (string) $state,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || empty( $body['ok'] ) || empty( $body['accounts'] ) ) {
			$msg = isset( $body['error'] )
				? sanitize_text_field( (string) $body['error'] )
				: __( 'Failed to verify 1-click OAuth exchange ticket.', '9heaven-instagram-feed' );
			return new WP_Error( 'nhif_relay_exchange_error', $msg );
		}

		return $body;
	}

	/**
	 * Build the Instagram OAuth redirect URI pointing to the plugin settings page.
	 *
	 * @return string
	 */
	public static function get_redirect_uri() {
		return admin_url( 'admin.php?page=nhif-settings&nhif_oauth=callback' );
	}

	/**
	 * Build the Facebook Login OAuth redirect URI pointing to the plugin settings page.
	 *
	 * @return string
	 */
	public static function get_fb_redirect_uri() {
		return admin_url( 'admin.php?page=nhif-settings&nhif_fb_oauth=callback' );
	}

	/**
	 * Build the Facebook Login OAuth authorization URL to connect an Instagram
	 * Business/Creator account linked to a Facebook Page.
	 *
	 * @param string $fb_app_id Facebook App ID.
	 * @param string $state     CSRF state nonce.
	 * @return string
	 */
	public static function get_fb_authorize_url( $fb_app_id, $state ) {
		$params = array(
			'client_id'     => $fb_app_id,
			'redirect_uri'  => self::get_fb_redirect_uri(),
			'response_type' => 'code',
			'scope'         => 'instagram_basic,pages_show_list,pages_read_engagement',
			'state'         => $state,
		);

		return add_query_arg( $params, self::FB_OAUTH_DIALOG_URL );
	}

	/**
	 * Exchange Facebook OAuth code for a short-lived user token, then upgrade
	 * it to a 60-day long-lived Facebook User Access Token.
	 *
	 * @param string $code          Authorization code from Facebook.
	 * @param string $fb_app_id     Facebook App ID.
	 * @param string $fb_app_secret Facebook App Secret.
	 * @return array|WP_Error
	 */
	public static function exchange_fb_code_for_token( $code, $fb_app_id, $fb_app_secret ) {
		$url = add_query_arg(
			array(
				'client_id'     => $fb_app_id,
				'client_secret' => $fb_app_secret,
				'redirect_uri'  => self::get_fb_redirect_uri(),
				'code'          => $code,
			),
			self::FB_GRAPH_BASE_URL . '/oauth/access_token'
		);

		$short = self::request_get( $url );
		if ( is_wp_error( $short ) ) {
			return $short;
		}
		if ( empty( $short['access_token'] ) ) {
			return new WP_Error( 'nhif_fb_oauth_error', __( 'Facebook did not return an access token.', '9heaven-instagram-feed' ) );
		}

		// Upgrade to long-lived user token so derived Page tokens never expire.
		$long_url = add_query_arg(
			array(
				'grant_type'        => 'fb_exchange_token',
				'client_id'         => $fb_app_id,
				'client_secret'     => $fb_app_secret,
				'fb_exchange_token' => $short['access_token'],
			),
			self::FB_GRAPH_BASE_URL . '/oauth/access_token'
		);

		$long = self::request_get( $long_url );
		if ( ! is_wp_error( $long ) && ! empty( $long['access_token'] ) ) {
			return array(
				'access_token' => $long['access_token'],
				'expires_in'   => isset( $long['expires_in'] ) ? absint( $long['expires_in'] ) : 5184000,
			);
		}

		return array(
			'access_token' => $short['access_token'],
			'expires_in'   => isset( $short['expires_in'] ) ? absint( $short['expires_in'] ) : 3600,
		);
	}

	/**
	 * Fetch all Instagram Business/Creator accounts linked to the user's Facebook Pages.
	 *
	 * @param string $fb_user_token Long-lived Facebook User Access Token.
	 * @return array|WP_Error List of discovered Instagram accounts.
	 */
	public static function get_fb_instagram_accounts( $fb_user_token ) {
		$url = add_query_arg(
			array(
				'fields'       => 'id,name,access_token,instagram_business_account{id,username,profile_picture_url,media_count}',
				'limit'        => 100,
				'access_token' => $fb_user_token,
			),
			self::FB_GRAPH_BASE_URL . '/me/accounts'
		);

		$response = self::request_get( $url );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$pages    = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : array();
		$accounts = array();

		foreach ( $pages as $page ) {
			if ( empty( $page['instagram_business_account']['id'] ) ) {
				continue;
			}
			$ig = $page['instagram_business_account'];
			$accounts[] = array(
				'ig_user_id'          => sanitize_text_field( (string) $ig['id'] ),
				'username'            => isset( $ig['username'] ) ? sanitize_text_field( $ig['username'] ) : '',
				'profile_picture_url' => isset( $ig['profile_picture_url'] ) ? esc_url_raw( $ig['profile_picture_url'] ) : '',
				'media_count'         => isset( $ig['media_count'] ) ? absint( $ig['media_count'] ) : 0,
				'fb_page_id'          => isset( $page['id'] ) ? sanitize_text_field( (string) $page['id'] ) : '',
				'fb_page_name'        => isset( $page['name'] ) ? sanitize_text_field( $page['name'] ) : '',
				// Page token derived from a long-lived user token does not expire.
				'access_token'        => ! empty( $page['access_token'] ) ? sanitize_text_field( $page['access_token'] ) : $fb_user_token,
			);
		}

		return $accounts;
	}

	/**
	 * Build the Instagram OAuth authorization URL.
	 *
	 * @param string $app_id Instagram App ID.
	 * @param string $state  CSRF state nonce.
	 * @return string
	 */
	public static function get_authorize_url( $app_id, $state ) {
		$params = array(
			'enable_fb_login' => '0',
			'force_authentication' => '1',
			'client_id'       => $app_id,
			'redirect_uri'    => self::get_redirect_uri(),
			'response_type'   => 'code',
			'scope'           => 'instagram_business_basic',
			'state'           => $state,
		);

		return add_query_arg( $params, self::OAUTH_AUTHORIZE_URL );
	}

	/**
	 * Exchange OAuth authorization code for a short-lived token, then upgrade
	 * it to a 60-day long-lived token.
	 *
	 * @param string $code       Authorization code from Instagram.
	 * @param string $app_id     Instagram App ID.
	 * @param string $app_secret Instagram App Secret.
	 * @return array|WP_Error    Array with access_token, user_id, expires_in on success.
	 */
	public static function exchange_code_for_token( $code, $app_id, $app_secret ) {
		$response = wp_remote_post(
			self::OAUTH_TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $app_id,
					'client_secret' => $app_secret,
					'grant_type'    => 'authorization_code',
					'redirect_uri'  => self::get_redirect_uri(),
					'code'          => $code,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['access_token'] ) ) {
			$message = isset( $body['error_message'] )
				? $body['error_message']
				: __( 'Failed to exchange authorization code for access token.', '9heaven-instagram-feed' );
			return new WP_Error( 'nhif_oauth_error', $message );
		}

		$short_token = $body['access_token'];
		$user_id     = isset( $body['user_id'] ) ? (string) $body['user_id'] : '';

		// Upgrade to long-lived token (valid for 60 days).
		$long_lived = self::exchange_for_long_lived_token( $short_token, $app_secret );
		if ( ! is_wp_error( $long_lived ) && ! empty( $long_lived['access_token'] ) ) {
			return array(
				'access_token' => $long_lived['access_token'],
				'user_id'      => $user_id,
				'expires_in'   => isset( $long_lived['expires_in'] ) ? absint( $long_lived['expires_in'] ) : 5184000,
			);
		}

		// Fallback to short-lived token if exchange fails.
		return array(
			'access_token' => $short_token,
			'user_id'      => $user_id,
			'expires_in'   => 3600,
		);
	}

	/**
	 * Exchange a short-lived Instagram token for a 60-day long-lived token.
	 *
	 * @param string $short_token Short-lived user token.
	 * @param string $app_secret  Instagram App Secret.
	 * @return array|WP_Error
	 */
	public static function exchange_for_long_lived_token( $short_token, $app_secret ) {
		$url = add_query_arg(
			array(
				'grant_type'    => 'ig_exchange_token',
				'client_secret' => $app_secret,
				'access_token'  => $short_token,
			),
			self::GRAPH_BASE_URL . '/access_token'
		);

		return self::request_get( $url );
	}

	/**
	 * Refresh an existing long-lived Instagram access token.
	 *
	 * @param string $access_token Current long-lived access token.
	 * @return array|WP_Error
	 */
	public static function refresh_long_lived_token( $access_token ) {
		$account = NHIF_Settings::get_account();
		if ( 'facebook' === $account['connection_method'] ) {
			return new WP_Error(
				'nhif_fb_no_refresh',
				__( 'Facebook Page tokens obtained via Facebook Login do not require periodic refresh.', '9heaven-instagram-feed' )
			);
		}

		if ( empty( $access_token ) ) {
			return new WP_Error( 'nhif_no_token', __( 'No Instagram access token configured.', '9heaven-instagram-feed' ) );
		}

		$url = add_query_arg(
			array(
				'grant_type'   => 'ig_refresh_token',
				'access_token' => $access_token,
			),
			self::GRAPH_BASE_URL . '/refresh_access_token'
		);

		$result = self::request_get( $url );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['access_token'] ) ) {
			$expires_in = isset( $result['expires_in'] ) ? absint( $result['expires_in'] ) : 5184000;
			NHIF_Settings::update_account(
				array(
					'access_token'     => $result['access_token'],
					'token_expires_at' => time() + $expires_in,
				)
			);
		}

		return $result;
	}

	/**
	 * Cron callback to automatically refresh the long-lived token before expiry.
	 */
	public static function maybe_refresh_token_cron() {
		$account = NHIF_Settings::get_account();
		if ( empty( $account['access_token'] ) || 'facebook' === $account['connection_method'] ) {
			return;
		}

		$expires_at = absint( $account['token_expires_at'] );
		// Refresh if expiry is unknown or within 10 days of expiring.
		if ( 0 === $expires_at || ( $expires_at - time() ) < ( 10 * DAY_IN_SECONDS ) ) {
			self::refresh_long_lived_token( $account['access_token'] );
		}
	}

	/**
	 * Fetch the connected Instagram user profile.
	 *
	 * @param string $access_token Optional token override.
	 * @param string $method       Optional connection method override ('facebook' or 'instagram').
	 * @param string $user_id      Optional Instagram Business Account ID (for Facebook method).
	 * @return array|WP_Error
	 */
	public static function get_profile( $access_token = '', $method = '', $user_id = '' ) {
		$account = NHIF_Settings::get_account();

		if ( empty( $access_token ) ) {
			$access_token = $account['access_token'];
		}
		if ( empty( $method ) ) {
			$method = $account['connection_method'];
		}
		if ( empty( $user_id ) ) {
			$user_id = $account['user_id'];
		}

		if ( empty( $access_token ) ) {
			return new WP_Error( 'nhif_no_token', __( 'Instagram account is not connected.', '9heaven-instagram-feed' ) );
		}

		if ( 'facebook' === $method && ! empty( $user_id ) ) {
			$url = add_query_arg(
				array(
					'fields'       => 'id,username,media_count,profile_picture_url',
					'access_token' => $access_token,
				),
				self::FB_GRAPH_BASE_URL . '/' . rawurlencode( $user_id )
			);
			return self::request_get( $url );
		}

		$url = add_query_arg(
			array(
				'fields'       => 'id,user_id,username,account_type,media_count',
				'access_token' => $access_token,
			),
			self::GRAPH_BASE_URL . '/me'
		);

		return self::request_get( $url );
	}

	/**
	 * Fetch media items from Instagram filtered by type ('reels', 'posts', or 'all').
	 *
	 * @param string $type          'reels', 'posts', or 'all'.
	 * @param int    $limit         Number of items to return.
	 * @param bool   $force_refresh Bypass transient cache when true.
	 * @return array|WP_Error       Array of normalized media items or WP_Error.
	 */
	public static function get_media( $type = 'all', $limit = 10, $force_refresh = false ) {
		$type  = in_array( $type, array( 'reels', 'posts', 'all' ), true ) ? $type : 'all';
		$limit = max( 1, min( 50, absint( $limit ) ) );

		$account = NHIF_Settings::get_account();
		if ( empty( $account['access_token'] ) ) {
			return new WP_Error(
				'nhif_not_connected',
				__( 'Please connect your Instagram account in 9heaven-instagram feed settings.', '9heaven-instagram-feed' )
			);
		}

		$cache_key = self::get_cache_key( $type, $limit );
		$stale_key = self::get_stale_key( $type, $limit );
		$lock_key  = self::LOCK_KEY_PREFIX . md5( $cache_key );

		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
			// If another request is already refreshing, serve stale cache instead of piling up API calls.
			if ( get_transient( $lock_key ) ) {
				$stale = get_transient( $stale_key );
				if ( false !== $stale && is_array( $stale ) ) {
					return $stale;
				}
			}
		}

		set_transient( $lock_key, 1, 30 );

		$fields = 'id,caption,media_type,media_product_type,media_url,thumbnail_url,permalink,timestamp,username,children{id,media_type,media_url,thumbnail_url}';
		// Request extra items per page when filtering so Reels-only or Posts-only fills quickly.
		$page_limit = ( 'all' === $type ) ? min( 50, $limit ) : min( 50, max( 25, $limit * 2 ) );

		if ( 'facebook' === $account['connection_method'] && ! empty( $account['user_id'] ) ) {
			$media_endpoint = self::FB_GRAPH_BASE_URL . '/' . rawurlencode( $account['user_id'] ) . '/media';
		} else {
			$media_endpoint = self::GRAPH_BASE_URL . '/me/media';
		}

		$next_url = add_query_arg(
			array(
				'fields'       => $fields,
				'limit'        => $page_limit,
				'access_token' => $account['access_token'],
			),
			$media_endpoint
		);

		$collected = array();
		$pages     = 0;

		while ( ! empty( $next_url ) && count( $collected ) < $limit && $pages < self::MAX_PAGINATION_PAGES ) {
			$pages++;
			$response = self::request_get( $next_url );

			if ( is_wp_error( $response ) ) {
				if ( ! empty( $collected ) ) {
					break;
				}
				delete_transient( $lock_key );
				// Serve stale cache on transient Meta API errors so the site never goes blank.
				$stale = get_transient( $stale_key );
				if ( false !== $stale && is_array( $stale ) ) {
					return $stale;
				}
				return $response;
			}

			$items = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : array();
			foreach ( $items as $item ) {
				$normalized = self::normalize_media_item( $item );
				if ( empty( $normalized ) ) {
					continue;
				}

				if ( 'reels' === $type && ! $normalized['is_reel'] ) {
					continue;
				}

				if ( 'posts' === $type && $normalized['is_reel'] ) {
					continue;
				}

				// Cache cover thumbnails locally so expiring Meta CDN URLs never break cards.
				if ( ! empty( $normalized['display_image'] ) ) {
					$normalized['display_image'] = NHIF_Media_Cache::cache_image( $normalized['display_image'], $normalized['id'] );
				}
				if ( ! empty( $normalized['children'] ) && is_array( $normalized['children'] ) ) {
					foreach ( $normalized['children'] as $c_idx => $child ) {
						if ( ! empty( $child['thumbnail_url'] ) ) {
							$normalized['children'][ $c_idx ]['thumbnail_url'] = NHIF_Media_Cache::cache_image( $child['thumbnail_url'], $normalized['id'] . '_' . $c_idx );
						}
						if ( 'VIDEO' !== ( $child['media_type'] ?? '' ) && ! empty( $child['media_url'] ) ) {
							$normalized['children'][ $c_idx ]['media_url'] = $normalized['children'][ $c_idx ]['thumbnail_url'];
						}
					}
				}

				$collected[] = $normalized;
				if ( count( $collected ) >= $limit ) {
					break;
				}
			}

			$next_url = isset( $response['paging']['next'] ) ? $response['paging']['next'] : '';
		}

		delete_transient( $lock_key );

		$cache_duration = max( 300, absint( $account['cache_duration'] ) );
		set_transient( $cache_key, $collected, $cache_duration );
		self::track_cache_key( $cache_key );

		if ( ! empty( $collected ) ) {
			set_transient( $stale_key, $collected, 7 * DAY_IN_SECONDS );
			self::track_cache_key( $stale_key );
		}

		return $collected;
	}

	/**
	 * Determine whether a raw Instagram media object is a Reel.
	 *
	 * @param array $item Raw media item from Instagram API.
	 * @return bool
	 */
	public static function is_reel_item( $item ) {
		if ( isset( $item['media_product_type'] ) && '' !== $item['media_product_type'] ) {
			return 'REELS' === strtoupper( $item['media_product_type'] );
		}

		// Fallback if media_product_type is unavailable.
		return isset( $item['media_type'] ) && 'VIDEO' === strtoupper( $item['media_type'] );
	}

	/**
	 * Normalize a raw Instagram API media item into a predictable structure.
	 *
	 * @param array $item Raw API item.
	 * @return array|null
	 */
	public static function normalize_media_item( $item ) {
		if ( ! is_array( $item ) || empty( $item['id'] ) ) {
			return null;
		}

		$media_type   = isset( $item['media_type'] ) ? strtoupper( sanitize_text_field( $item['media_type'] ) ) : 'IMAGE';
		$product_type = isset( $item['media_product_type'] ) ? strtoupper( sanitize_text_field( $item['media_product_type'] ) ) : '';
		$is_reel      = self::is_reel_item( $item );

		$media_url     = isset( $item['media_url'] ) ? esc_url_raw( $item['media_url'] ) : '';
		$thumbnail_url = isset( $item['thumbnail_url'] ) ? esc_url_raw( $item['thumbnail_url'] ) : '';
		$display_image = ( 'VIDEO' === $media_type && ! empty( $thumbnail_url ) ) ? $thumbnail_url : $media_url;

		$children = array();
		if ( 'CAROUSEL_ALBUM' === $media_type && ! empty( $item['children']['data'] ) && is_array( $item['children']['data'] ) ) {
			foreach ( $item['children']['data'] as $child ) {
				$c_type  = isset( $child['media_type'] ) ? strtoupper( sanitize_text_field( $child['media_type'] ) ) : 'IMAGE';
				$c_url   = isset( $child['media_url'] ) ? esc_url_raw( $child['media_url'] ) : '';
				$c_thumb = isset( $child['thumbnail_url'] ) ? esc_url_raw( $child['thumbnail_url'] ) : '';
				if ( empty( $c_url ) && empty( $c_thumb ) ) {
					continue;
				}
				$children[] = array(
					'id'            => isset( $child['id'] ) ? sanitize_text_field( $child['id'] ) : '',
					'media_type'    => $c_type,
					'media_url'     => $c_url,
					'thumbnail_url' => $c_thumb ? $c_thumb : $c_url,
				);
			}
			if ( empty( $display_image ) && ! empty( $children[0]['thumbnail_url'] ) ) {
				$display_image = $children[0]['thumbnail_url'];
			}
		}

		if ( empty( $display_image ) && empty( $media_url ) ) {
			return null;
		}

		return array(
			'id'                 => sanitize_text_field( $item['id'] ),
			'caption'            => isset( $item['caption'] ) ? wp_strip_all_tags( $item['caption'] ) : '',
			'media_type'         => $media_type,
			'media_product_type' => $product_type,
			'is_reel'            => $is_reel,
			'media_url'          => $media_url,
			'thumbnail_url'      => $thumbnail_url,
			'display_image'      => $display_image,
			'permalink'          => isset( $item['permalink'] ) ? esc_url_raw( $item['permalink'] ) : '',
			'timestamp'          => isset( $item['timestamp'] ) ? sanitize_text_field( $item['timestamp'] ) : '',
			'username'           => isset( $item['username'] ) ? sanitize_text_field( $item['username'] ) : '',
			'children'           => $children,
		);
	}

	/**
	 * Perform a GET request to the Instagram Graph API.
	 *
	 * @param string $url Request URL.
	 * @return array|WP_Error
	 */
	private static function request_get( $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code < 200 || $status_code >= 300 || isset( $body['error'] ) ) {
			$message = isset( $body['error']['message'] )
				? $body['error']['message']
				: sprintf(
					/* translators: %d: HTTP status code */
					__( 'Instagram API returned HTTP status %d.', '9heaven-instagram-feed' ),
					$status_code
				);
			return new WP_Error( 'nhif_api_error', $message );
		}

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Build deterministic transient cache key.
	 *
	 * @param string $type  Feed type.
	 * @param int    $limit Item limit.
	 * @return string
	 */
	private static function get_cache_key( $type, $limit ) {
		$account = NHIF_Settings::get_account();
		$hash    = md5( $account['user_id'] . '|' . $type . '|' . $limit );
		return self::CACHE_KEY_PREFIX . $hash;
	}

	/**
	 * Build deterministic stale backup transient cache key.
	 *
	 * @param string $type  Feed type.
	 * @param int    $limit Item limit.
	 * @return string
	 */
	private static function get_stale_key( $type, $limit ) {
		$account = NHIF_Settings::get_account();
		$hash    = md5( $account['user_id'] . '|' . $type . '|' . $limit );
		return self::STALE_KEY_PREFIX . $hash;
	}

	/**
	 * Keep track of created transient keys so they can be purged cleanly.
	 *
	 * @param string $key Transient key.
	 */
	private static function track_cache_key( $key ) {
		$keys = get_option( 'nhif_cache_keys', array() );
		if ( ! is_array( $keys ) ) {
			$keys = array();
		}
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( 'nhif_cache_keys', $keys, false );
		}
	}

	/**
	 * Clear all cached Instagram media transients and local thumbnails.
	 */
	public static function clear_cache() {
		$keys = get_option( 'nhif_cache_keys', array() );
		if ( is_array( $keys ) ) {
			foreach ( $keys as $key ) {
				delete_transient( $key );
			}
		}
		delete_option( 'nhif_cache_keys' );
		if ( class_exists( 'NHIF_Media_Cache' ) ) {
			NHIF_Media_Cache::clear_all();
		}
	}
}
