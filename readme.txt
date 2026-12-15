=== 9heaven-instagram feed ===
Contributors: 9heaven
Tags: instagram, instagram feed, instagram reels, instagram posts, carousel
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrate your Instagram account with WordPress and display Instagram Reels and Posts in responsive carousels with separate Reels-only and Posts-only options.

== Description ==

**9heaven-instagram feed** connects your Instagram account to WordPress via the official Instagram Graph API (`graph.instagram.com`) and displays your Reels and Posts in smooth, responsive carousels.

= Key Features =
* **Easy Instagram Account Integration**: Connect through **Facebook Login** (automatically discovers your Instagram Business/Creator accounts linked to Facebook Pages with a non-expiring Page token), direct **Instagram Login OAuth**, or an **Access Token**.
* **Automatic Token Refresh**: Keeps 60-day Instagram tokens fresh automatically via WP-Cron (Facebook Page tokens do not expire).
* **Separate Reels-Only & Posts-Only Options**:
  * Dedicated **Elementor Widgets**: **9heaven Instagram Reels Carousel** and **9heaven Instagram Posts Carousel** with full Content & Style controls.
  * Dedicated **Reels Carousel** settings tab, `[9heaven_instagram_reels]` shortcode, and **9heaven Instagram Reels Carousel** Gutenberg block.
  * Dedicated **Posts Carousel** settings tab, `[9heaven_instagram_posts]` shortcode, and **9heaven Instagram Posts Carousel** Gutenberg block.
  * Unified `[9heaven_instagram_feed type="all|reels|posts"]` shortcode when you want flexible filtering.
* **Responsive Carousel & Lightbox**: Touch/swipe, mouse drag, keyboard navigation, autoplay, hover video preview for Reels, and interactive lightbox modal supporting video playback and multi-slide Carousel Albums.
* **Smart Caching**: Built-in WordPress transient caching with configurable duration and one-click cache refresh.

== Installation ==

1. Upload the `9heaven-instagram-feed` folder to `/wp-content/plugins/` (or upload the zipped plugin via **Plugins -> Add New -> Upload Plugin**).
2. Activate **9heaven-instagram feed** through the **Plugins** menu in WordPress.
3. Go to **9heaven Instagram** in the WordPress admin sidebar and connect your Instagram account.
4. Configure your Reels-only and Posts-only carousel defaults, then embed using shortcodes or Gutenberg blocks.

== Changelog ==

= 1.0.0 =
* Initial release with Instagram OAuth/Token connection, Reels-only and Posts-only carousels, Gutenberg blocks, and interactive lightbox.
