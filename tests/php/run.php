<?php
/**
 * Isolated PHP 8.3 unit tests for 9heaven-instagram-feed executed via @php-wasm/cli.
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/../../' );
define( 'AUTH_KEY', 'test-auth-salt-9heaven-instagram-feed' );
define( 'NHIF_DEFAULT_RELAY_URL', 'https://relay.9heaven.example' );

$GLOBALS['_test_options'] = array();

function get_option( string $key, mixed $default = false ): mixed {
	return $GLOBALS['_test_options'][ $key ] ?? $default;
}
function update_option( string $key, mixed $val, mixed $autoload = null ): bool {
	$GLOBALS['_test_options'][ $key ] = $val;
	return true;
}
function wp_parse_args( mixed $args, array $defaults = array() ): array {
	return array_merge( $defaults, is_array( $args ) ? $args : array() );
}
function sanitize_text_field( string $str ): string {
	return trim( strip_tags( $str ) );
}
function esc_url_raw( string $url ): string {
	return filter_var( trim( $url ), FILTER_SANITIZE_URL ) ?: '';
}
function absint( mixed $val ): int {
	return abs( (int) $val );
}
function wp_strip_all_tags( string $text ): string {
	return trim( strip_tags( $text ) );
}
function __( string $text, string $domain = 'default' ): string {
	return $text;
}
function wp_salt( string $scheme = 'auth' ): string {
	return AUTH_KEY;
}
function admin_url( string $path = '' ): string {
	return 'https://client-site.example/wp-admin/' . ltrim( $path, '/' );
}
function add_query_arg( array $args, string $url ): string {
	$sep = str_contains( $url, '?' ) ? '&' : '?';
	$pairs = array();
	foreach ( $args as $k => $v ) {
		$pairs[] = rawurlencode( (string) $k ) . '=' . (string) $v;
	}
	return $url . $sep . implode( '&', $pairs );
}

require_once __DIR__ . '/../../includes/class-nhif-settings.php';
require_once __DIR__ . '/../../includes/class-nhif-media-cache.php';
require_once __DIR__ . '/../../includes/class-nhif-api.php';

$passed = 0;
$failed = 0;

function nhif_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

// 1. Encryption / decryption / masking / legacy plaintext support.
$secret = 'IGAA_live_token_1234567890_secret';
$enc    = NHIF_Settings::encrypt_secret( $secret );
nhif_assert( $enc !== $secret && ( str_starts_with( $enc, 'enc:' ) || str_starts_with( $enc, 'b64:' ) ), 'Secret encrypted at rest' );
nhif_assert( NHIF_Settings::decrypt_secret( $enc ) === $secret, 'Secret decrypts back to original' );
nhif_assert( NHIF_Settings::decrypt_secret( 'legacy_plaintext_tok' ) === 'legacy_plaintext_tok', 'Legacy plaintext token reads cleanly' );
nhif_assert( str_contains( NHIF_Settings::mask_secret( $secret ), '••••' ), 'Secret masks cleanly for UI placeholder' );

// 2. update_account encrypts in storage, returns decrypted via get_account(), preserves masked & connected_at.
NHIF_Settings::update_account(
	array(
		'access_token'  => $secret,
		'fb_app_secret' => 'fb_sec_98765',
		'connected_at'  => 1700000123,
	)
);
$raw_stored = $GLOBALS['_test_options'][ NHIF_Settings::OPTION_ACCOUNT ];
nhif_assert( $raw_stored['access_token'] !== $secret, 'Stored option is encrypted' );
$loaded = NHIF_Settings::get_account();
nhif_assert( $loaded['access_token'] === $secret, 'get_account() decrypts access_token' );
nhif_assert( $loaded['fb_app_secret'] === 'fb_sec_98765', 'get_account() decrypts fb_app_secret' );

// Passing masked placeholder and omitting connected_at must preserve existing values.
$sanitized = NHIF_Settings::sanitize_account(
	array(
		'access_token'  => 'IGAA••••••••cret',
		'fb_app_secret' => '',
	)
);
nhif_assert( $sanitized['access_token'] === $secret, 'Masked placeholder preserves existing access_token' );
nhif_assert( $sanitized['connected_at'] === 1700000123, 'sanitize_account preserves connected_at instead of resetting to 0' );

// 3. Relay URL & connect URL builder.
nhif_assert( NHIF_API::get_relay_url() === 'https://relay.9heaven.example', 'Default relay URL resolved' );
$connect_url = NHIF_API::get_relay_connect_url( 'facebook', 'state_xyz_123456' );
nhif_assert( str_starts_with( $connect_url, 'https://relay.9heaven.example/connect?' ), 'Relay connect URL builds properly' );
nhif_assert( str_contains( $connect_url, 'provider=facebook' ), 'Relay connect URL includes provider' );

// 4. Reel vs Post detection & Carousel Album normalization.
nhif_assert( true === NHIF_API::is_reel_item( array( 'media_type' => 'VIDEO', 'media_product_type' => 'REELS' ) ), 'Detects REELS item' );
nhif_assert( false === NHIF_API::is_reel_item( array( 'media_type' => 'VIDEO', 'media_product_type' => 'FEED' ) ), 'Excludes non-Reel FEED video from Reels' );

$album = NHIF_API::normalize_media_item(
	array(
		'id'         => '12345',
		'media_type' => 'CAROUSEL_ALBUM',
		'caption'    => '<b>Summer Drop</b>',
		'permalink'  => 'https://instagram.com/p/abc',
		'children'   => array(
			'data' => array(
				array( 'id' => 'c1', 'media_type' => 'IMAGE', 'media_url' => 'https://cdn.example.com/1.jpg' ),
				array( 'id' => 'c2', 'media_type' => 'VIDEO', 'media_url' => 'https://cdn.example.com/2.mp4', 'thumbnail_url' => 'https://cdn.example.com/2.jpg' ),
			),
		),
	)
);
nhif_assert( is_array( $album ) && count( $album['children'] ) === 2, 'Normalizes carousel album children' );
nhif_assert( $album['caption'] === 'Summer Drop', 'Strips HTML tags from caption' );
nhif_assert( $album['display_image'] === 'https://cdn.example.com/1.jpg', 'Falls back to first child thumbnail for album display_image' );

echo sprintf( "PHP Tests: %d passed, %d failed\n", $passed, $failed );
exit( $failed > 0 ? 1 : 0 );
