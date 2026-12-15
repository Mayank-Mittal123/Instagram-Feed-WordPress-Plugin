<?php
/**
 * Admin dashboard, OAuth callback handler, and settings UI for 9heaven-instagram feed.
 *
 * @package 9heaven-instagram-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHIF_Admin {

	/**
	 * Initialize admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_oauth_callback' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_manual_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . NHIF_PLUGIN_BASENAME, array( __CLASS__, 'plugin_action_links' ) );

		// AJAX endpoints for quick dashboard actions.
		add_action( 'wp_ajax_nhif_test_connection', array( __CLASS__, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_nhif_clear_cache', array( __CLASS__, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_nhif_refresh_token', array( __CLASS__, 'ajax_refresh_token' ) );
	}

	/**
	 * Register top-level WordPress admin menu.
	 */
	public static function register_menu() {
		add_menu_page(
			__( '9heaven-instagram feed', '9heaven-instagram-feed' ),
			__( '9heaven Instagram', '9heaven-instagram-feed' ),
			'manage_options',
			'nhif-settings',
			array( __CLASS__, 'render_page' ),
			'dashicons-instagram',
			58
		);
	}

	/**
	 * Add Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=nhif-settings' ) ),
			esc_html__( 'Settings', '9heaven-instagram-feed' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register plugin settings groups.
	 */
	public static function register_settings() {
		register_setting(
			'nhif_reels_group',
			NHIF_Settings::OPTION_REELS,
			array(
				'sanitize_callback' => array( 'NHIF_Settings', 'sanitize_reels' ),
			)
		);

		register_setting(
			'nhif_posts_group',
			NHIF_Settings::OPTION_POSTS,
			array(
				'sanitize_callback' => array( 'NHIF_Settings', 'sanitize_posts' ),
			)
		);
	}

	/**
	 * Enqueue admin CSS and JS on the plugin settings page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'toplevel_page_nhif-settings' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'nhif-admin',
			NHIF_PLUGIN_URL . 'assets/css/nhif-admin.css',
			array(),
			NHIF_VERSION
		);

		// Also enqueue frontend carousel assets for the Live Preview tab.
		wp_enqueue_style(
			'nhif-frontend',
			NHIF_PLUGIN_URL . 'assets/css/nhif-frontend.css',
			array(),
			NHIF_VERSION
		);

		wp_enqueue_script(
			'nhif-carousel',
			NHIF_PLUGIN_URL . 'assets/js/nhif-carousel.js',
			array(),
			NHIF_VERSION,
			true
		);

		wp_enqueue_script(
			'nhif-admin',
			NHIF_PLUGIN_URL . 'assets/js/nhif-admin.js',
			array(),
			NHIF_VERSION,
			true
		);

		wp_localize_script(
			'nhif-admin',
			'nhifAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'nhif_admin_ajax' ),
				'i18n'    => array(
					'copied'       => __( 'Copied!', '9heaven-instagram-feed' ),
					'copy'         => __( 'Copy', '9heaven-instagram-feed' ),
					'working'      => __( 'Working...', '9heaven-instagram-feed' ),
					'requestError' => __( 'Request failed. Please try again.', '9heaven-instagram-feed' ),
				),
			)
		);
	}

	/**
	 * Handle Instagram OAuth redirect callback.
	 */
	public static function handle_oauth_callback() {
		if ( ! isset( $_GET['page'], $_GET['nhif_oauth'] ) ) {
			return;
		}
		if ( 'nhif-settings' !== $_GET['page'] || 'callback' !== $_GET['nhif_oauth'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$redirect_base = admin_url( 'admin.php?page=nhif-settings&tab=account' );

		if ( ! empty( $_GET['error'] ) ) {
			$err_msg = isset( $_GET['error_description'] )
				? sanitize_text_field( wp_unslash( $_GET['error_description'] ) )
				: sanitize_text_field( wp_unslash( $_GET['error'] ) );
			self::redirect_with_notice( $redirect_base, 'error', $err_msg );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';

		// Instagram appends "#_" to codes occasionally; strip trailing fragment artifacts.
		$code = rtrim( $code, '#_' );

		if ( empty( $code ) || ! wp_verify_nonce( $state, 'nhif_oauth_state' ) ) {
			self::redirect_with_notice(
				$redirect_base,
				'error',
				__( 'Invalid OAuth state or missing authorization code. Please try connecting again.', '9heaven-instagram-feed' )
			);
		}

		$account = NHIF_Settings::get_account();
		if ( empty( $account['app_id'] ) || empty( $account['app_secret'] ) ) {
			self::redirect_with_notice(
				$redirect_base,
				'error',
				__( 'Please save your Instagram App ID and App Secret before connecting via OAuth.', '9heaven-instagram-feed' )
			);
		}

		$token_data = NHIF_API::exchange_code_for_token( $code, $account['app_id'], $account['app_secret'] );
		if ( is_wp_error( $token_data ) ) {
			self::redirect_with_notice( $redirect_base, 'error', $token_data->get_error_message() );
		}

		$profile = NHIF_API::get_profile( $token_data['access_token'] );
		$update  = array(
			'access_token'     => $token_data['access_token'],
			'user_id'          => $token_data['user_id'],
			'token_expires_at' => time() + absint( $token_data['expires_in'] ),
			'connected_at'     => time(),
		);

		if ( ! is_wp_error( $profile ) ) {
			$update['user_id']      = ! empty( $profile['user_id'] ) ? (string) $profile['user_id'] : ( ! empty( $profile['id'] ) ? (string) $profile['id'] : $update['user_id'] );
			$update['username']     = isset( $profile['username'] ) ? $profile['username'] : '';
			$update['account_type'] = isset( $profile['account_type'] ) ? $profile['account_type'] : '';
			$update['media_count']  = isset( $profile['media_count'] ) ? absint( $profile['media_count'] ) : 0;
		}

		NHIF_Settings::update_account( $update );
		NHIF_API::clear_cache();

		self::redirect_with_notice(
			$redirect_base,
			'success',
			__( 'Instagram account connected successfully via OAuth!', '9heaven-instagram-feed' )
		);
	}

	/**
	 * Handle manual form submissions on the Account Connection tab.
	 */
	public static function handle_manual_actions() {
		if ( empty( $_POST['nhif_action'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action        = sanitize_key( wp_unslash( $_POST['nhif_action'] ) );
		$redirect_base = admin_url( 'admin.php?page=nhif-settings&tab=account' );

		if ( 'save_token' === $action ) {
			check_admin_referer( 'nhif_save_token_nonce' );

			$token          = isset( $_POST['nhif_access_token'] ) ? sanitize_text_field( trim( wp_unslash( $_POST['nhif_access_token'] ) ) ) : '';
			$cache_duration = isset( $_POST['nhif_cache_duration'] ) ? absint( $_POST['nhif_cache_duration'] ) : 3600;

			if ( empty( $token ) ) {
				self::redirect_with_notice(
					$redirect_base,
					'error',
					__( 'Please enter a valid Instagram Access Token.', '9heaven-instagram-feed' )
				);
			}

			$profile = NHIF_API::get_profile( $token );
			if ( is_wp_error( $profile ) ) {
				self::redirect_with_notice( $redirect_base, 'error', $profile->get_error_message() );
			}

			NHIF_Settings::update_account(
				array(
					'access_token'     => $token,
					'user_id'          => ! empty( $profile['user_id'] ) ? (string) $profile['user_id'] : ( isset( $profile['id'] ) ? (string) $profile['id'] : '' ),
					'username'         => isset( $profile['username'] ) ? $profile['username'] : '',
					'account_type'     => isset( $profile['account_type'] ) ? $profile['account_type'] : '',
					'media_count'      => isset( $profile['media_count'] ) ? absint( $profile['media_count'] ) : 0,
					'cache_duration'   => $cache_duration,
					'token_expires_at' => time() + ( 60 * DAY_IN_SECONDS ),
					'connected_at'     => time(),
				)
			);
			NHIF_API::clear_cache();

			self::redirect_with_notice(
				$redirect_base,
				'success',
				sprintf(
					/* translators: %s: Instagram username */
					__( 'Connected to Instagram account @%s!', '9heaven-instagram-feed' ),
					isset( $profile['username'] ) ? $profile['username'] : ''
				)
			);
		}

		if ( 'save_oauth_app' === $action ) {
			check_admin_referer( 'nhif_save_oauth_app_nonce' );

			$app_id         = isset( $_POST['nhif_app_id'] ) ? sanitize_text_field( trim( wp_unslash( $_POST['nhif_app_id'] ) ) ) : '';
			$app_secret     = isset( $_POST['nhif_app_secret'] ) ? sanitize_text_field( trim( wp_unslash( $_POST['nhif_app_secret'] ) ) ) : '';
			$cache_duration = isset( $_POST['nhif_cache_duration'] ) ? absint( $_POST['nhif_cache_duration'] ) : 3600;

			NHIF_Settings::update_account(
				array(
					'app_id'         => $app_id,
					'app_secret'     => $app_secret,
					'cache_duration' => $cache_duration,
				)
			);

			self::redirect_with_notice(
				$redirect_base,
				'success',
				__( 'Instagram OAuth App credentials saved. You can now click "Connect with Instagram".', '9heaven-instagram-feed' )
			);
		}

		if ( 'save_cache' === $action ) {
			check_admin_referer( 'nhif_save_cache_nonce' );
			$cache_duration = isset( $_POST['nhif_cache_duration'] ) ? absint( $_POST['nhif_cache_duration'] ) : 3600;
			NHIF_Settings::update_account( array( 'cache_duration' => $cache_duration ) );
			self::redirect_with_notice(
				$redirect_base,
				'success',
				__( 'Cache duration updated.', '9heaven-instagram-feed' )
			);
		}

		if ( 'disconnect' === $action ) {
			check_admin_referer( 'nhif_disconnect_nonce' );
			NHIF_Settings::update_account(
				array(
					'access_token'     => '',
					'user_id'          => '',
					'username'         => '',
					'account_type'     => '',
					'media_count'      => 0,
					'token_expires_at' => 0,
					'connected_at'     => 0,
				)
			);
			NHIF_API::clear_cache();
			self::redirect_with_notice(
				$redirect_base,
				'success',
				__( 'Instagram account disconnected and cache cleared.', '9heaven-instagram-feed' )
			);
		}
	}

	/**
	 * Redirect with a transient flash notice.
	 *
	 * @param string $url     Target URL.
	 * @param string $type    'success' or 'error'.
	 * @param string $message Notice message.
	 */
	private static function redirect_with_notice( $url, $type, $message ) {
		set_transient(
			'nhif_admin_notice_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			60
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * AJAX: Test current Instagram API connection and update profile metadata.
	 */
	public static function ajax_test_connection() {
		check_ajax_referer( 'nhif_admin_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', '9heaven-instagram-feed' ) ), 403 );
		}

		$profile = NHIF_API::get_profile();
		if ( is_wp_error( $profile ) ) {
			wp_send_json_error( array( 'message' => $profile->get_error_message() ) );
		}

		NHIF_Settings::update_account(
			array(
				'username'     => isset( $profile['username'] ) ? $profile['username'] : '',
				'account_type' => isset( $profile['account_type'] ) ? $profile['account_type'] : '',
				'media_count'  => isset( $profile['media_count'] ) ? absint( $profile['media_count'] ) : 0,
			)
		);

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: username, 2: media count */
					__( 'Connection verified! Connected as @%1$s (%2$d media items).', '9heaven-instagram-feed' ),
					isset( $profile['username'] ) ? $profile['username'] : '',
					isset( $profile['media_count'] ) ? absint( $profile['media_count'] ) : 0
				),
			)
		);
	}

	/**
	 * AJAX: Clear cached media transients.
	 */
	public static function ajax_clear_cache() {
		check_ajax_referer( 'nhif_admin_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', '9heaven-instagram-feed' ) ), 403 );
		}

		NHIF_API::clear_cache();
		wp_send_json_success(
			array(
				'message' => __( 'Instagram media cache cleared. Fresh Reels and Posts will be fetched on the next load.', '9heaven-instagram-feed' ),
			)
		);
	}

	/**
	 * AJAX: Manually refresh the long-lived Instagram access token.
	 */
	public static function ajax_refresh_token() {
		check_ajax_referer( 'nhif_admin_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', '9heaven-instagram-feed' ) ), 403 );
		}

		$account = NHIF_Settings::get_account();
		$result  = NHIF_API::refresh_long_lived_token( $account['access_token'] );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Long-lived access token refreshed for another 60 days!', '9heaven-instagram-feed' ),
			)
		);
	}

	/**
	 * Render the main settings page with tabs.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'account';
		$valid_tabs = array( 'account', 'reels', 'posts', 'preview' );
		if ( ! in_array( $active_tab, $valid_tabs, true ) ) {
			$active_tab = 'account';
		}

		$notice_key = 'nhif_admin_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( $notice ) {
			delete_transient( $notice_key );
		}

		?>
		<div class="wrap nhif-admin-wrap">
			<div class="nhif-admin-header">
				<div class="nhif-admin-brand">
					<span class="dashicons dashicons-instagram nhif-brand-icon"></span>
					<div>
						<h1><?php esc_html_e( '9heaven-instagram feed', '9heaven-instagram-feed' ); ?></h1>
						<p class="nhif-subtitle"><?php esc_html_e( 'Connect your Instagram account and display Reels-only or Posts-only carousels anywhere on your WordPress site.', '9heaven-instagram-feed' ); ?></p>
					</div>
				</div>
				<div class="nhif-status-pill <?php echo NHIF_Settings::is_connected() ? 'is-connected' : 'is-disconnected'; ?>">
					<span class="nhif-dot"></span>
					<?php
					if ( NHIF_Settings::is_connected() ) {
						$acc = NHIF_Settings::get_account();
						printf(
							/* translators: %s: Instagram username */
							esc_html__( 'Connected: @%s', '9heaven-instagram-feed' ),
							esc_html( $acc['username'] ? $acc['username'] : __( 'Instagram', '9heaven-instagram-feed' ) )
						);
					} else {
						esc_html_e( 'Not Connected', '9heaven-instagram-feed' );
					}
					?>
				</div>
			</div>

			<?php if ( ! empty( $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo 'error' === $notice['type'] ? 'error' : 'success'; ?> is-dismissible">
					<p><?php echo esc_html( $notice['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php settings_errors(); ?>

			<div id="nhif-ajax-notice" class="notice is-dismissible" style="display:none;"><p></p></div>

			<nav class="nav-tab-wrapper nhif-nav-tabs">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=nhif-settings&tab=account' ) ); ?>" class="nav-tab <?php echo 'account' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-admin-network"></span>
					<?php esc_html_e( 'Account Connection', '9heaven-instagram-feed' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=nhif-settings&tab=reels' ) ); ?>" class="nav-tab <?php echo 'reels' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-format-video"></span>
					<?php esc_html_e( 'Reels Carousel (Reels Only)', '9heaven-instagram-feed' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=nhif-settings&tab=posts' ) ); ?>" class="nav-tab <?php echo 'posts' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-format-gallery"></span>
					<?php esc_html_e( 'Posts Carousel (Posts Only)', '9heaven-instagram-feed' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=nhif-settings&tab=preview' ) ); ?>" class="nav-tab <?php echo 'preview' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-visibility"></span>
					<?php esc_html_e( 'Shortcodes & Live Preview', '9heaven-instagram-feed' ); ?>
				</a>
			</nav>

			<div class="nhif-tab-content">
				<?php
				switch ( $active_tab ) {
					case 'reels':
						self::render_carousel_tab( 'reels' );
						break;
					case 'posts':
						self::render_carousel_tab( 'posts' );
						break;
					case 'preview':
						self::render_preview_tab();
						break;
					case 'account':
					default:
						self::render_account_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 1: Account Connection & Cache Settings.
	 */
	private static function render_account_tab() {
		$account      = NHIF_Settings::get_account();
		$is_connected = NHIF_Settings::is_connected();
		$redirect_uri = NHIF_API::get_redirect_uri();
		$oauth_state  = wp_create_nonce( 'nhif_oauth_state' );
		$oauth_url    = ! empty( $account['app_id'] ) ? NHIF_API::get_authorize_url( $account['app_id'], $oauth_state ) : '';
		?>
		<?php if ( $is_connected ) : ?>
			<div class="nhif-card nhif-connected-card">
				<div class="nhif-connected-info">
					<h2>
						<?php
						printf(
							/* translators: %s: Instagram username */
							esc_html__( 'Connected Account: @%s', '9heaven-instagram-feed' ),
							esc_html( $account['username'] ? $account['username'] : __( 'Unknown', '9heaven-instagram-feed' ) )
						);
						?>
					</h2>
					<div class="nhif-meta-row">
						<?php if ( ! empty( $account['account_type'] ) ) : ?>
							<span><strong><?php esc_html_e( 'Account Type:', '9heaven-instagram-feed' ); ?></strong> <?php echo esc_html( $account['account_type'] ); ?></span>
						<?php endif; ?>
						<span><strong><?php esc_html_e( 'Total Media:', '9heaven-instagram-feed' ); ?></strong> <?php echo esc_html( number_format_i18n( $account['media_count'] ) ); ?></span>
						<?php if ( ! empty( $account['token_expires_at'] ) ) : ?>
							<span><strong><?php esc_html_e( 'Token Expires:', '9heaven-instagram-feed' ); ?></strong> <?php echo esc_html( date_i18n( get_option( 'date_format' ), $account['token_expires_at'] ) ); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<div class="nhif-connected-actions">
					<button type="button" class="button button-secondary" id="nhif-btn-test"><?php esc_html_e( 'Test Connection', '9heaven-instagram-feed' ); ?></button>
					<button type="button" class="button button-secondary" id="nhif-btn-clear-cache"><?php esc_html_e( 'Refresh Feed Cache', '9heaven-instagram-feed' ); ?></button>
					<button type="button" class="button button-secondary" id="nhif-btn-refresh-token"><?php esc_html_e( 'Refresh Token', '9heaven-instagram-feed' ); ?></button>
					<form method="post" style="display:inline-block;">
						<?php wp_nonce_field( 'nhif_disconnect_nonce' ); ?>
						<input type="hidden" name="nhif_action" value="disconnect" />
						<button type="submit" class="button button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Disconnect this Instagram account?', '9heaven-instagram-feed' ) ); ?>');">
							<?php esc_html_e( 'Disconnect', '9heaven-instagram-feed' ); ?>
						</button>
					</form>
				</div>
			</div>
		<?php endif; ?>

		<div class="nhif-grid-2">
			<!-- Method 1: Login with Instagram Account Credentials (Official OAuth) -->
			<div class="nhif-card">
				<h2><?php esc_html_e( 'Method 1: Login with Instagram Account (Recommended)', '9heaven-instagram-feed' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Sign in securely using your Instagram account credentials on Instagram\'s official login screen via OAuth. For account safety and Meta policy compliance, passwords are entered only on instagram.com and never stored in WordPress.', '9heaven-instagram-feed' ); ?>
				</p>

				<ol class="nhif-steps-list">
					<li><?php esc_html_e( 'Create a free app at developers.facebook.com and add the Instagram product ("API setup with Instagram login").', '9heaven-instagram-feed' ); ?></li>
					<li><?php esc_html_e( 'Copy the OAuth Redirect URI below and paste it into your Meta App\'s OAuth Redirect URIs.', '9heaven-instagram-feed' ); ?></li>
					<li><?php esc_html_e( 'Enter your Instagram App ID & App Secret below and click "Save App Credentials".', '9heaven-instagram-feed' ); ?></li>
					<li><?php esc_html_e( 'Click "Login with Instagram Account" and sign in with your Instagram username & password.', '9heaven-instagram-feed' ); ?></li>
				</ol>

				<div class="nhif-copy-box">
					<label><?php esc_html_e( 'Valid OAuth Redirect URI:', '9heaven-instagram-feed' ); ?></label>
					<div class="nhif-copy-row">
						<input type="text" readonly value="<?php echo esc_attr( $redirect_uri ); ?>" class="large-text code" />
						<button type="button" class="button nhif-copy-btn" data-copy="<?php echo esc_attr( $redirect_uri ); ?>"><?php esc_html_e( 'Copy', '9heaven-instagram-feed' ); ?></button>
					</div>
				</div>

				<form method="post">
					<?php wp_nonce_field( 'nhif_save_oauth_app_nonce' ); ?>
					<input type="hidden" name="nhif_action" value="save_oauth_app" />
					<table class="form-table">
						<tr>
							<th scope="row"><label for="nhif_app_id"><?php esc_html_e( 'Instagram App ID', '9heaven-instagram-feed' ); ?></label></th>
							<td><input type="text" id="nhif_app_id" name="nhif_app_id" class="regular-text" value="<?php echo esc_attr( $account['app_id'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="nhif_app_secret"><?php esc_html_e( 'Instagram App Secret', '9heaven-instagram-feed' ); ?></label></th>
							<td><input type="password" id="nhif_app_secret" name="nhif_app_secret" class="regular-text" value="<?php echo esc_attr( $account['app_secret'] ); ?>" autocomplete="off" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="nhif_cache_duration_oauth"><?php esc_html_e( 'Cache Duration', '9heaven-instagram-feed' ); ?></label></th>
							<td><?php self::render_cache_select( 'nhif_cache_duration_oauth', $account['cache_duration'] ); ?></td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" class="button button-secondary"><?php esc_html_e( 'Save App Credentials', '9heaven-instagram-feed' ); ?></button>
						<?php if ( ! empty( $oauth_url ) && ! empty( $account['app_secret'] ) ) : ?>
							<a href="<?php echo esc_url( $oauth_url ); ?>" class="button button-primary nhif-oauth-btn">
								<span class="dashicons dashicons-instagram"></span>
								<?php esc_html_e( 'Login with Instagram Account', '9heaven-instagram-feed' ); ?>
							</a>
						<?php endif; ?>
					</p>
				</form>
			</div>

			<!-- Method 2: Quick Connect with Access Token -->
			<div class="nhif-card">
				<h2><?php esc_html_e( 'Method 2: Quick Connect with Access Token', '9heaven-instagram-feed' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Already generated an Instagram User Access Token in your Meta Developer App (Instagram -> API setup with Instagram login -> Generate token)? Paste it below to connect immediately.', '9heaven-instagram-feed' ); ?>
				</p>
				<form method="post">
					<?php wp_nonce_field( 'nhif_save_token_nonce' ); ?>
					<input type="hidden" name="nhif_action" value="save_token" />
					<table class="form-table">
						<tr>
							<th scope="row"><label for="nhif_access_token"><?php esc_html_e( 'Instagram Access Token', '9heaven-instagram-feed' ); ?></label></th>
							<td>
								<input type="password" id="nhif_access_token" name="nhif_access_token" class="large-text" value="<?php echo esc_attr( $account['access_token'] ); ?>" placeholder="IGAA..." autocomplete="off" />
								<p class="description"><?php esc_html_e( 'Your token is stored securely in WordPress options and refreshed automatically before expiry.', '9heaven-instagram-feed' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nhif_cache_duration_1"><?php esc_html_e( 'Cache Duration', '9heaven-instagram-feed' ); ?></label></th>
							<td>
								<?php self::render_cache_select( 'nhif_cache_duration_1', $account['cache_duration'] ); ?>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Verify & Connect Account', '9heaven-instagram-feed' ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render cache duration select field.
	 *
	 * @param string $id       Field ID.
	 * @param int    $selected Selected value in seconds.
	 */
	private static function render_cache_select( $id, $selected ) {
		$options = array(
			900   => __( '15 Minutes', '9heaven-instagram-feed' ),
			1800  => __( '30 Minutes', '9heaven-instagram-feed' ),
			3600  => __( '1 Hour (Recommended)', '9heaven-instagram-feed' ),
			21600 => __( '6 Hours', '9heaven-instagram-feed' ),
			43200 => __( '12 Hours', '9heaven-instagram-feed' ),
			86400 => __( '24 Hours', '9heaven-instagram-feed' ),
		);
		echo '<select id="' . esc_attr( $id ) . '" name="nhif_cache_duration">';
		foreach ( $options as $seconds => $label ) {
			printf(
				'<option value="%d" %s>%s</option>',
				esc_attr( $seconds ),
				selected( (int) $selected, (int) $seconds, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	/**
	 * Render Tab 2 (Reels Only) or Tab 3 (Posts Only) carousel settings.
	 *
	 * @param string $type 'reels' or 'posts'.
	 */
	private static function render_carousel_tab( $type ) {
		$is_reels    = ( 'reels' === $type );
		$option_name = $is_reels ? NHIF_Settings::OPTION_REELS : NHIF_Settings::OPTION_POSTS;
		$group_name  = $is_reels ? 'nhif_reels_group' : 'nhif_posts_group';
		$settings    = $is_reels ? NHIF_Settings::get_reels() : NHIF_Settings::get_posts();
		$shortcode   = $is_reels ? '[9heaven_instagram_reels]' : '[9heaven_instagram_posts]';
		$title       = $is_reels
			? __( 'Reels Only Carousel Settings', '9heaven-instagram-feed' )
			: __( 'Posts Only Carousel Settings', '9heaven-instagram-feed' );
		$description = $is_reels
			? __( 'Configure the default display and carousel behavior specifically for Instagram Reels. Only Reels from your connected account will be shown.', '9heaven-instagram-feed' )
			: __( 'Configure the default display and carousel behavior specifically for Instagram Posts (images & carousel albums). Reels are excluded.', '9heaven-instagram-feed' );
		?>
		<div class="nhif-card">
			<div class="nhif-card-header-split">
				<div>
					<h2><?php echo esc_html( $title ); ?></h2>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				</div>
				<div class="nhif-shortcode-pill">
					<code><?php echo esc_html( $shortcode ); ?></code>
					<button type="button" class="button nhif-copy-btn" data-copy="<?php echo esc_attr( $shortcode ); ?>"><?php esc_html_e( 'Copy', '9heaven-instagram-feed' ); ?></button>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( $group_name ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="nhif_header_title"><?php esc_html_e( 'Carousel Header Title', '9heaven-instagram-feed' ); ?></label></th>
						<td>
							<input type="text" id="nhif_header_title" name="<?php echo esc_attr( $option_name ); ?>[header_title]" value="<?php echo esc_attr( $settings['header_title'] ); ?>" class="regular-text" />
							<label style="margin-left:12px;">
								<input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[show_header]" value="1" <?php checked( $settings['show_header'], 1 ); ?> />
								<?php esc_html_e( 'Show header bar with Instagram username', '9heaven-instagram-feed' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nhif_limit"><?php esc_html_e( 'Number of Items to Fetch', '9heaven-instagram-feed' ); ?></label></th>
						<td>
							<input type="number" id="nhif_limit" name="<?php echo esc_attr( $option_name ); ?>[limit]" value="<?php echo esc_attr( $settings['limit'] ); ?>" min="1" max="50" class="small-text" />
							<p class="description"><?php esc_html_e( 'Maximum items to display in the carousel (1–50).', '9heaven-instagram-feed' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Slides Visible Per View', '9heaven-instagram-feed' ); ?></th>
						<td>
							<div class="nhif-inline-fields">
								<label>
									<?php esc_html_e( 'Desktop:', '9heaven-instagram-feed' ); ?>
									<input type="number" name="<?php echo esc_attr( $option_name ); ?>[slides_desktop]" value="<?php echo esc_attr( $settings['slides_desktop'] ); ?>" min="1" max="6" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Tablet:', '9heaven-instagram-feed' ); ?>
									<input type="number" name="<?php echo esc_attr( $option_name ); ?>[slides_tablet]" value="<?php echo esc_attr( $settings['slides_tablet'] ); ?>" min="1" max="4" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Mobile:', '9heaven-instagram-feed' ); ?>
									<input type="number" name="<?php echo esc_attr( $option_name ); ?>[slides_mobile]" value="<?php echo esc_attr( $settings['slides_mobile'] ); ?>" min="1" max="3" class="small-text" />
								</label>
								<label>
									<?php esc_html_e( 'Gap (px):', '9heaven-instagram-feed' ); ?>
									<input type="number" name="<?php echo esc_attr( $option_name ); ?>[gap]" value="<?php echo esc_attr( $settings['gap'] ); ?>" min="0" max="48" class="small-text" />
								</label>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nhif_aspect_ratio"><?php esc_html_e( 'Card Aspect Ratio', '9heaven-instagram-feed' ); ?></label></th>
						<td>
							<select id="nhif_aspect_ratio" name="<?php echo esc_attr( $option_name ); ?>[aspect_ratio]">
								<option value="9/16" <?php selected( $settings['aspect_ratio'], '9/16' ); ?>><?php esc_html_e( '9:16 Vertical (Best for Reels)', '9heaven-instagram-feed' ); ?></option>
								<option value="4/5" <?php selected( $settings['aspect_ratio'], '4/5' ); ?>><?php esc_html_e( '4:5 Portrait (Instagram Post)', '9heaven-instagram-feed' ); ?></option>
								<option value="1/1" <?php selected( $settings['aspect_ratio'], '1/1' ); ?>><?php esc_html_e( '1:1 Square (Classic Post)', '9heaven-instagram-feed' ); ?></option>
								<option value="16/9" <?php selected( $settings['aspect_ratio'], '16/9' ); ?>><?php esc_html_e( '16:9 Landscape', '9heaven-instagram-feed' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Carousel Controls', '9heaven-instagram-feed' ); ?></th>
						<td>
							<fieldset class="nhif-checkbox-list">
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[show_arrows]" value="1" <?php checked( $settings['show_arrows'], 1 ); ?> /> <?php esc_html_e( 'Show Previous / Next navigation arrows', '9heaven-instagram-feed' ); ?></label>
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[show_dots]" value="1" <?php checked( $settings['show_dots'], 1 ); ?> /> <?php esc_html_e( 'Show pagination dots', '9heaven-instagram-feed' ); ?></label>
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[loop]" value="1" <?php checked( $settings['loop'], 1 ); ?> /> <?php esc_html_e( 'Loop carousel back to start', '9heaven-instagram-feed' ); ?></label>
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[autoplay]" value="1" <?php checked( $settings['autoplay'], 1 ); ?> /> <?php esc_html_e( 'Enable Autoplay (pauses on hover)', '9heaven-instagram-feed' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nhif_autoplay_speed"><?php esc_html_e( 'Autoplay Interval (ms)', '9heaven-instagram-feed' ); ?></label></th>
						<td>
							<input type="number" id="nhif_autoplay_speed" name="<?php echo esc_attr( $option_name ); ?>[autoplay_speed]" value="<?php echo esc_attr( $settings['autoplay_speed'] ); ?>" min="1500" max="15000" step="500" class="small-text" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Caption & Interaction', '9heaven-instagram-feed' ); ?></th>
						<td>
							<fieldset class="nhif-checkbox-list">
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[show_caption]" value="1" <?php checked( $settings['show_caption'], 1 ); ?> /> <?php esc_html_e( 'Show caption overlay/footer', '9heaven-instagram-feed' ); ?></label>
								<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[open_in_lightbox]" value="1" <?php checked( $settings['open_in_lightbox'], 1 ); ?> /> <?php esc_html_e( 'Open item in interactive Lightbox modal (otherwise opens on Instagram)', '9heaven-instagram-feed' ); ?></label>
								<?php if ( $is_reels ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>[hover_play]" value="1" <?php checked( $settings['hover_play'], 1 ); ?> /> <?php esc_html_e( 'Auto-preview muted Reel video on hover', '9heaven-instagram-feed' ); ?></label>
								<?php endif; ?>
							</fieldset>
							<p style="margin-top:8px;">
								<label>
									<?php esc_html_e( 'Max caption characters:', '9heaven-instagram-feed' ); ?>
									<input type="number" name="<?php echo esc_attr( $option_name ); ?>[caption_length]" value="<?php echo esc_attr( $settings['caption_length'] ); ?>" min="20" max="500" class="small-text" />
								</label>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( $is_reels ? __( 'Save Reels Carousel Settings', '9heaven-instagram-feed' ) : __( 'Save Posts Carousel Settings', '9heaven-instagram-feed' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Tab 4: Shortcodes Reference & Live Preview.
	 */
	private static function render_preview_tab() {
		$shortcodes = array(
			array(
				'title'     => __( 'Reels Only Carousel', '9heaven-instagram-feed' ),
				'badge'     => __( 'Reels Only', '9heaven-instagram-feed' ),
				'shortcode' => '[9heaven_instagram_reels]',
				'example'   => '[9heaven_instagram_reels limit="8" slides_desktop="4" autoplay="1"]',
				'desc'      => __( 'Displays only Instagram Reels from your connected account in a vertical 9:16 carousel with video playback.', '9heaven-instagram-feed' ),
			),
			array(
				'title'     => __( 'Posts Only Carousel', '9heaven-instagram-feed' ),
				'badge'     => __( 'Posts Only', '9heaven-instagram-feed' ),
				'shortcode' => '[9heaven_instagram_posts]',
				'example'   => '[9heaven_instagram_posts limit="9" slides_desktop="3" aspect_ratio="1/1"]',
				'desc'      => __( 'Displays only Instagram Posts (photos and carousel albums) from your connected account, excluding Reels.', '9heaven-instagram-feed' ),
			),
			array(
				'title'     => __( 'Unified Feed Shortcode', '9heaven-instagram-feed' ),
				'badge'     => __( 'Flexible', '9heaven-instagram-feed' ),
				'shortcode' => '[9heaven_instagram_feed type="all"]',
				'example'   => '[9heaven_instagram_feed type="reels" limit="6"]',
				'desc'      => __( 'Choose type="reels", type="posts", or type="all" in a single shortcode.', '9heaven-instagram-feed' ),
			),
		);
		?>
		<div class="nhif-grid-3">
			<?php foreach ( $shortcodes as $sc ) : ?>
				<div class="nhif-card nhif-sc-card">
					<span class="nhif-badge"><?php echo esc_html( $sc['badge'] ); ?></span>
					<h3><?php echo esc_html( $sc['title'] ); ?></h3>
					<p class="description"><?php echo esc_html( $sc['desc'] ); ?></p>
					<div class="nhif-copy-row">
						<input type="text" readonly value="<?php echo esc_attr( $sc['shortcode'] ); ?>" class="code" />
						<button type="button" class="button nhif-copy-btn" data-copy="<?php echo esc_attr( $sc['shortcode'] ); ?>"><?php esc_html_e( 'Copy', '9heaven-instagram-feed' ); ?></button>
					</div>
					<p class="nhif-sc-example"><strong><?php esc_html_e( 'With attributes:', '9heaven-instagram-feed' ); ?></strong><br /><code><?php echo esc_html( $sc['example'] ); ?></code></p>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="nhif-grid-2">
			<div class="nhif-card">
				<h2><?php esc_html_e( 'Elementor Page Builder Widgets', '9heaven-instagram-feed' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Open any page in Elementor and search for "9heaven" (or open the "9heaven Instagram" widget category) to drag and drop:', '9heaven-instagram-feed' ); ?>
				</p>
				<ul class="nhif-steps-list">
					<li><strong><?php esc_html_e( '9heaven Instagram Reels Carousel', '9heaven-instagram-feed' ); ?></strong> — <?php esc_html_e( 'Displays Instagram Reels only with full responsive, autoplay, and style controls.', '9heaven-instagram-feed' ); ?></li>
					<li><strong><?php esc_html_e( '9heaven Instagram Posts Carousel', '9heaven-instagram-feed' ); ?></strong> — <?php esc_html_e( 'Displays Instagram Posts only (photos & carousel albums) with full Elementor controls.', '9heaven-instagram-feed' ); ?></li>
				</ul>
			</div>

			<div class="nhif-card">
				<h2><?php esc_html_e( 'Gutenberg Blocks (Block Editor)', '9heaven-instagram-feed' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'In the WordPress Block Editor, search for "9heaven" to insert either the dedicated "9heaven Instagram Reels Carousel" block (Reels only) or the "9heaven Instagram Posts Carousel" block (Posts only).', '9heaven-instagram-feed' ); ?>
				</p>
			</div>
		</div>

		<?php if ( NHIF_Settings::is_connected() ) : ?>
			<div class="nhif-card">
				<h2><?php esc_html_e( 'Live Preview — Reels Only Carousel', '9heaven-instagram-feed' ); ?></h2>
				<?php echo NHIF_Renderer::render_carousel( 'reels' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<div class="nhif-card">
				<h2><?php esc_html_e( 'Live Preview — Posts Only Carousel', '9heaven-instagram-feed' ); ?></h2>
				<?php echo NHIF_Renderer::render_carousel( 'posts' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php else : ?>
			<div class="nhif-card">
				<h2><?php esc_html_e( 'Live Preview', '9heaven-instagram-feed' ); ?></h2>
				<p><?php esc_html_e( 'Connect your Instagram account on the Account Connection tab to preview your live Reels and Posts carousels here.', '9heaven-instagram-feed' ); ?></p>
			</div>
		<?php endif; ?>
		<?php
	}
}
