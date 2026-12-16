# 9heaven-instagram feed (v1.1.0)

A lightweight, zero-dependency WordPress plugin to connect your Instagram Business/Creator account in **1 click** and display Instagram Reels and Instagram Posts in responsive carousels — with native Elementor widgets, Gutenberg blocks, and shortcodes.

---

## Key Features

- **1-Click Official Meta OAuth Relay (`oauth-relay/`):**
  - Users click **Continue with Facebook** or **Connect with Instagram** inside WordPress — **no Meta Developer account, no App IDs, and no manual tokens required**.
  - Powered by a lightweight, stateless Cloudflare Worker in `oauth-relay/` (keeps your Meta App Secret off WordPress sites).
  - Advanced fallback for custom Meta Developer Apps or manual Access Tokens is preserved under a collapsible panel.
- **Hardened Reliability & Security:**
  - **AES-256-CBC secret encryption at rest** in `wp_options` (`autoload = false`) and masked admin password fields.
  - **Local Thumbnail Cache (`wp-content/uploads/nhif-cache/`):** Prevents broken images when Meta's signed CDN URLs expire.
  - **Stale-While-Revalidate + Request Locking:** Serves the last cached feed if Meta's API rate-limits or hiccups, so your site never goes blank.
  - **Automatic 60-day Token Refresh** via WP-Cron (and non-expiring Page tokens via Facebook Login).
- **Separate Reels-Only and Posts-Only Controls:**
  - Native **Elementor Widgets** (`9heaven Instagram Reels Carousel` & `9heaven Instagram Posts Carousel`) with styling controls.
  - Native **Gutenberg Blocks** (`nhif/reels-carousel` & `nhif/posts-carousel`).
  - Shortcodes: `[9heaven_instagram_reels]`, `[9heaven_instagram_posts]`, `[9heaven_instagram_feed type="reels|posts|all"]`.
- **Responsive Carousel & Lightbox UX:**
  - Touch swipe, mouse drag, keyboard navigation, autoplay (pauses on hover), Reel hover video preview, and video / multi-slide album lightbox.

---

## Quick Setup for 1-Click Connect

1. Deploy the Cloudflare Worker in [`oauth-relay/`](oauth-relay/README.md) (`npx wrangler deploy`) and configure your 1 Meta App secrets.
2. Set `NHIF_DEFAULT_RELAY_URL` in `9heaven-instagram-feed.php` (or paste the Relay URL in **9heaven Instagram → Account Connection**).
3. Build the distributable WordPress plugin zip:
   ```bash
   npm run zip
   ```
   Upload `dist/9heaven-instagram-feed.zip` in **WordPress Admin → Plugins → Add New → Upload Plugin**.

---

## Directory Structure

```text
9heaven-instagram-feed.php          Main plugin bootstrap & WordPress header
uninstall.php                       Cleanup options, transients, cache files, and cron
oauth-relay/                        Stateless Cloudflare Worker for 1-click Meta OAuth
includes/
  class-nhif-plugin.php             Plugin lifecycle & hooks
  class-nhif-settings.php           Encrypted settings & sanitizers
  class-nhif-media-cache.php        Local thumbnail cache in uploads/nhif-cache/
  class-nhif-api.php                Graph API v23.0 client, relay exchange & stale cache
  class-nhif-admin.php              1-Click Connect UI, OAuth callbacks & AJAX handlers
  class-nhif-renderer.php           Carousel & Lightbox HTML renderer
  class-nhif-shortcodes.php         Reels-only, Posts-only & unified shortcodes
  class-nhif-blocks.php             Gutenberg blocks
  class-nhif-elementor.php          Elementor integration loader
  elementor/                        Elementor Reels & Posts widgets
assets/                             Vanilla JS & CSS (admin, frontend, blocks)
```

## License

GPL v2 or later.
