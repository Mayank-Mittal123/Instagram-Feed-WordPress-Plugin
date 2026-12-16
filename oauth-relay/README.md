# 9heaven Instagram OAuth Relay (Cloudflare Worker)

Stateless, zero-KV Cloudflare Worker that enables **true 1-click "Connect Instagram" / "Connect Facebook"** in `9heaven-instagram feed` so WordPress users **never** need to create a Meta Developer App or copy API keys.

## How It Works
1. User clicks **Connect with Facebook** or **Connect with Instagram** inside WordPress.
2. WordPress generates a single-use random `state` token and redirects the user to `https://your-relay.workers.dev/connect`.
3. The relay validates `return_url` (must end with `/wp-admin/admin.php` and `page=nhif-settings`), seals `{ provider, return_url, wp_state, exp }` with AES-256-GCM, and redirects to Meta.
4. Meta redirects back to `/callback/facebook` or `/callback/instagram`. The relay exchanges the OAuth code using your **one** Meta App Secret (kept safely in Cloudflare Worker secrets), seals the account token(s) into a short-lived `ticket` (120s TTL), and redirects back to WordPress.
5. WordPress `wp-admin` redeems `{ ticket, state }` server-to-server via `POST /exchange` and encrypts the resulting token inside `wp_options`.

---

## 5-Minute Setup & Deploy

### 1. Deploy the Worker
```bash
cd oauth-relay
npx wrangler login
npx wrangler deploy
```
Note your deployed Worker URL, e.g. `https://nhif-instagram-oauth-relay.your-subdomain.workers.dev`.

### 2. Configure Your 1 Meta App (Meta for Developers)
In [developers.facebook.com/apps](https://developers.facebook.com/apps/):
- **Facebook Login → Settings → Valid OAuth Redirect URIs:**
  `https://nhif-instagram-oauth-relay.your-subdomain.workers.dev/callback/facebook`
- **Instagram → API setup with Instagram login → Valid OAuth Redirect URIs:**
  `https://nhif-instagram-oauth-relay.your-subdomain.workers.dev/callback/instagram`

### 3. Set Cloudflare Worker Secrets
```bash
npx wrangler secret put RELAY_SECRET   # Any random 32+ character string
npx wrangler secret put FB_APP_ID
npx wrangler secret put FB_APP_SECRET
npx wrangler secret put IG_APP_ID
npx wrangler secret put IG_APP_SECRET
```

### 4. Wire the Relay URL into the WordPress Plugin
Option A — Hardcode your production relay URL once before distributing the plugin ZIP in `9heaven-instagram-feed.php`:
```php
define( 'NHIF_DEFAULT_RELAY_URL', 'https://nhif-instagram-oauth-relay.your-subdomain.workers.dev' );
```
Option B — Or set `define( 'NHIF_RELAY_URL', 'https://...' );` in `wp-config.php`, or paste it in the plugin's Settings screen.

### 5. Meta App Review (Before Public Client Distribution)
Submit your 1 Meta App once for App Review with:
- Facebook Login: `instagram_basic`, `pages_show_list`, `pages_read_engagement`
- Instagram Login: `instagram_business_basic`
*(While in Development Mode, it works immediately for any Instagram account added as an App Tester.)*
