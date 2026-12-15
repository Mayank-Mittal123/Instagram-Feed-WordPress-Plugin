# 9heaven-instagram feed

A lightweight, zero-dependency WordPress plugin to integrate your Instagram account and display **Instagram Reels** and **Instagram Posts** in responsive carousels — with **separate options for Reels only and Posts only**.

## Features

- **Official Instagram API Integration (`graph.instagram.com`)**:
  - **Method 1 (Quick Connect)**: Paste an Instagram User Access Token generated from the Meta App Dashboard.
  - **Method 2 (OAuth Login)**: Save your Instagram App ID & App Secret and connect with one click via Instagram Login OAuth.
  - Automatic 60-day long-lived token refresh via WP-Cron, plus manual Test Connection, Refresh Token, and Clear Cache controls.
- **Separate Reels-Only and Posts-Only Controls**:
  - **Reels Carousel Settings Tab** — separate defaults for Reels (default `9:16` vertical cards, hover muted video preview, Reel play badge, video lightbox).
  - **Posts Carousel Settings Tab** — separate defaults for Posts (default `1:1` square cards, Carousel Album badge, multi-slide album lightbox, excludes Reels).
  - **Dedicated Shortcodes** for Reels only, Posts only, or combined feeds.
  - **Dedicated Gutenberg Blocks** for Reels only and Posts only.
- **Responsive Carousel UX**:
  - Configurable slides per view for Desktop, Tablet, and Mobile.
  - Touch swipe, mouse drag, keyboard Left/Right navigation, arrows, pagination dots, loop, and autoplay (pauses on hover).
  - Interactive Lightbox modal for watching Reels with controls and browsing multi-image Instagram Carousel Albums.
- **Smart Pagination & Caching**:
  - Automatically paginates Instagram media when filtering by Reels-only or Posts-only to meet your requested item count.
  - WordPress transient caching (15 min – 24 hours) for fast page loads.

## Installation

1. Clone or download this repository into your WordPress plugins directory:
   ```bash
   wp-content/plugins/9heaven-instagram-feed/
   ```
   Or zip the repository folder and upload it via **WordPress Admin → Plugins → Add New → Upload Plugin**.
2. Activate **9heaven-instagram feed** from the **Plugins** screen.
3. Open **9heaven Instagram** in the WordPress admin sidebar.

## Connecting Your Instagram Account

Instagram requires a **Professional (Business or Creator)** Instagram account connected through Meta's official **Instagram API with Instagram Login** (OAuth):

1. Create a free app at [Meta for Developers](https://developers.facebook.com/apps/) and add the **Instagram** product (**API setup with Instagram login**).
2. **Method 1 — Login with Instagram Account (Recommended)**:
   - Copy the **Valid OAuth Redirect URI** shown in **9heaven Instagram → Account Connection → Method 1** and paste it into your Meta App's OAuth Redirect URIs.
   - Enter your **Instagram App ID** and **Instagram App Secret** and click **Save App Credentials**.
   - Click **Login with Instagram Account** and sign in with your Instagram username & password on Instagram's official login screen.
3. **Method 2 — Quick Connect with Access Token**:
   - Under *Generate access tokens* in your Meta App, click **Generate token** for your Instagram account, paste it into **Method 2**, and click **Verify & Connect Account**.

> **Security Note:** Instagram does not allow third-party plugins to collect or store raw Instagram passwords directly. Using Official Instagram Login (OAuth) lets you sign in securely with your Instagram credentials on `instagram.com`, and the plugin automatically refreshes your 60-day token in the background.

## Usage

### Elementor Widgets (Native Support)

Open any page or post in **Elementor**, search for **`9heaven`** (or open the **9heaven Instagram** widget category), and drag & drop:
- **9heaven Instagram Reels Carousel** *(Reels Only)*
- **9heaven Instagram Posts Carousel** *(Posts Only)*

Both widgets include dedicated **Content** (header, item limit, aspect ratio, slides per device, autoplay, loop, arrows, dots, captions, lightbox, hover preview) and **Style** (title color, accent color, card border radius) controls with live Elementor preview.

### Separate Shortcodes

| Purpose | Shortcode |
| --- | --- |
| **Reels Only Carousel** | `[9heaven_instagram_reels]` |
| **Posts Only Carousel** | `[9heaven_instagram_posts]` |
| **Unified Feed (Reels, Posts, or All)** | `[9heaven_instagram_feed type="reels"]` / `type="posts"` / `type="all"` |

#### Optional Shortcode Attributes

Override saved defaults per carousel:

```text
[9heaven_instagram_reels limit="8" slides_desktop="4" slides_tablet="2" slides_mobile="1" aspect_ratio="9/16" autoplay="1" loop="1" show_arrows="1" show_dots="1" show_caption="1" header_title="Latest Reels"]
```

```text
[9heaven_instagram_posts limit="9" slides_desktop="3" slides_tablet="2" slides_mobile="1" aspect_ratio="1/1" autoplay="0" show_arrows="1" show_dots="1" show_caption="1" header_title="Recent Posts"]
```

### Gutenberg Blocks

In the WordPress Block Editor, search for **9heaven** to insert either:
- **9heaven Instagram Reels Carousel** *(Reels Only)*
- **9heaven Instagram Posts Carousel** *(Posts Only)*

## Directory Structure

```text
9heaven-instagram-feed.php          Main plugin file & WordPress header
uninstall.php                       Cleanup options, transients, and cron on uninstall
readme.txt                          WordPress plugin directory readme
includes/
  class-nhif-plugin.php             Plugin bootstrap & lifecycle hooks
  class-nhif-settings.php           Account, Reels, and Posts settings & sanitizers
  class-nhif-api.php                Instagram Graph API client, OAuth, pagination & caching
  class-nhif-admin.php              Tabbed WP Admin settings UI & AJAX endpoints
  class-nhif-renderer.php           Carousel & Lightbox HTML renderer
  class-nhif-shortcodes.php         Reels-only, Posts-only, and unified shortcodes
  class-nhif-blocks.php             Gutenberg blocks for Reels-only & Posts-only
assets/
  css/nhif-frontend.css             Frontend carousel & lightbox styles
  css/nhif-admin.css                WP Admin settings styles
  js/nhif-carousel.js               Vanilla JS carousel & video/album lightbox
  js/nhif-admin.js                  WP Admin AJAX & clipboard helpers
  js/nhif-blocks.js                 Gutenberg block editor scripts
```

## License

GPL v2 or later.
