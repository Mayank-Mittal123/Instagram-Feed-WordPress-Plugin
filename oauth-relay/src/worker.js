import { constantTimeEqual, openPayload, sealPayload } from './crypto.js';

const DEFAULT_FB_VERSION = 'v23.0';

function jsonResponse(data, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'Cache-Control': 'no-store',
    },
  });
}

/**
 * Strictly validate return_url to prevent open-redirect attacks.
 * Allows https:// URLs (or http://localhost / http://127.0.0.1 for local dev)
 * pointing to WordPress admin page=nhif-settings.
 */
export function validateReturnUrl(rawUrl) {
  let parsed;
  try {
    parsed = new URL(rawUrl);
  } catch {
    return null;
  }

  const isLocal = parsed.hostname === 'localhost' || parsed.hostname === '127.0.0.1';
  if (parsed.protocol !== 'https:' && !(parsed.protocol === 'http:' && isLocal)) {
    return null;
  }

  if (!parsed.pathname.endsWith('/wp-admin/admin.php')) {
    return null;
  }

  if (parsed.searchParams.get('page') !== 'nhif-settings') {
    return null;
  }

  return parsed.toString();
}

function redirectWithParams(baseUrl, params) {
  const url = new URL(baseUrl);
  for (const [k, v] of Object.entries(params)) {
    if (v !== undefined && v !== null && v !== '') {
      url.searchParams.set(k, String(v));
    }
  }
  return Response.redirect(url.toString(), 302);
}

async function fetchJson(url, options = {}) {
  const res = await fetch(url, {
    ...options,
    headers: { Accept: 'application/json', ...(options.headers || {}) },
  });
  const body = await res.json().catch(() => ({}));
  if (!res.ok || body.error) {
    const msg =
      body?.error?.message ||
      body?.error_message ||
      `Meta API returned HTTP ${res.status}`;
    throw new Error(msg);
  }
  return body;
}

async function handleConnect(url, env) {
  const provider = url.searchParams.get('provider') || 'facebook';
  const rawReturn = url.searchParams.get('return_url') || '';
  const wpState = url.searchParams.get('state') || '';

  if (provider !== 'instagram' && provider !== 'facebook') {
    return jsonResponse({ ok: false, error: 'Invalid provider.' }, 400);
  }

  const returnUrl = validateReturnUrl(rawReturn);
  if (!returnUrl || !wpState || wpState.length < 16) {
    return jsonResponse({ ok: false, error: 'Invalid return_url or state.' }, 400);
  }

  const sealedState = await sealPayload(
    {
      provider,
      return_url: returnUrl,
      wp_state: wpState,
      exp: Math.floor(Date.now() / 1000) + 600,
    },
    env.RELAY_SECRET
  );

  const origin = url.origin;
  const fbVersion = env.FB_GRAPH_VERSION || DEFAULT_FB_VERSION;

  if (provider === 'instagram') {
    if (!env.IG_APP_ID) {
      return jsonResponse({ ok: false, error: 'Relay Instagram App is not configured.' }, 500);
    }
    const authUrl = new URL('https://www.instagram.com/oauth/authorize');
    authUrl.searchParams.set('enable_fb_login', '0');
    authUrl.searchParams.set('force_authentication', '1');
    authUrl.searchParams.set('client_id', env.IG_APP_ID);
    authUrl.searchParams.set('redirect_uri', `${origin}/callback/instagram`);
    authUrl.searchParams.set('response_type', 'code');
    authUrl.searchParams.set('scope', 'instagram_business_basic');
    authUrl.searchParams.set('state', sealedState);
    return Response.redirect(authUrl.toString(), 302);
  }

  if (!env.FB_APP_ID) {
    return jsonResponse({ ok: false, error: 'Relay Facebook App is not configured.' }, 500);
  }
  const fbAuthUrl = new URL(`https://www.facebook.com/${fbVersion}/dialog/oauth`);
  fbAuthUrl.searchParams.set('client_id', env.FB_APP_ID);
  fbAuthUrl.searchParams.set('redirect_uri', `${origin}/callback/facebook`);
  fbAuthUrl.searchParams.set('response_type', 'code');
  fbAuthUrl.searchParams.set('scope', 'instagram_basic,pages_show_list,pages_read_engagement');
  fbAuthUrl.searchParams.set('state', sealedState);
  return Response.redirect(fbAuthUrl.toString(), 302);
}

async function exchangeInstagramCode(code, redirectUri, env) {
  const form = new URLSearchParams({
    client_id: env.IG_APP_ID,
    client_secret: env.IG_APP_SECRET,
    grant_type: 'authorization_code',
    redirect_uri: redirectUri,
    code,
  });

  const shortData = await fetchJson('https://api.instagram.com/oauth/access_token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: form.toString(),
  });

  // Instagram Login API can return either a flat object or { data: [{ access_token, user_id }] }.
  const tokenEntry = Array.isArray(shortData?.data) ? shortData.data[0] : shortData;
  if (!tokenEntry?.access_token) {
    throw new Error('Instagram did not return an access token.');
  }

  let accessToken = tokenEntry.access_token;
  let expiresIn = 3600;
  let userId = String(tokenEntry.user_id || '');

  // Upgrade to 60-day long-lived token.
  const longUrl = new URL('https://graph.instagram.com/access_token');
  longUrl.searchParams.set('grant_type', 'ig_exchange_token');
  longUrl.searchParams.set('client_secret', env.IG_APP_SECRET);
  longUrl.searchParams.set('access_token', accessToken);

  const longData = await fetchJson(longUrl.toString()).catch(() => null);
  if (longData?.access_token) {
    accessToken = longData.access_token;
    expiresIn = Number(longData.expires_in) || 5184000;
  }

  const meUrl = new URL('https://graph.instagram.com/me');
  meUrl.searchParams.set('fields', 'id,user_id,username,account_type,media_count');
  meUrl.searchParams.set('access_token', accessToken);
  const profile = await fetchJson(meUrl.toString()).catch(() => ({}));

  return [
    {
      ig_user_id: String(profile.user_id || profile.id || userId),
      username: String(profile.username || ''),
      profile_picture_url: '',
      account_type: String(profile.account_type || 'BUSINESS'),
      media_count: Number(profile.media_count) || 0,
      fb_page_name: '',
      access_token: accessToken,
      expires_in: expiresIn,
    },
  ];
}

async function exchangeFacebookCode(code, redirectUri, env) {
  const fbVersion = env.FB_GRAPH_VERSION || DEFAULT_FB_VERSION;
  const base = `https://graph.facebook.com/${fbVersion}`;

  const tokenUrl = new URL(`${base}/oauth/access_token`);
  tokenUrl.searchParams.set('client_id', env.FB_APP_ID);
  tokenUrl.searchParams.set('client_secret', env.FB_APP_SECRET);
  tokenUrl.searchParams.set('redirect_uri', redirectUri);
  tokenUrl.searchParams.set('code', code);

  const shortData = await fetchJson(tokenUrl.toString());

  // Upgrade to long-lived user token so derived Page tokens never expire.
  const longUrl = new URL(`${base}/oauth/access_token`);
  longUrl.searchParams.set('grant_type', 'fb_exchange_token');
  longUrl.searchParams.set('client_id', env.FB_APP_ID);
  longUrl.searchParams.set('client_secret', env.FB_APP_SECRET);
  longUrl.searchParams.set('fb_exchange_token', shortData.access_token);

  const longData = await fetchJson(longUrl.toString()).catch(() => null);
  const userToken = longData?.access_token || shortData.access_token;

  const accountsUrl = new URL(`${base}/me/accounts`);
  accountsUrl.searchParams.set(
    'fields',
    'id,name,access_token,instagram_business_account{id,username,profile_picture_url,media_count}'
  );
  accountsUrl.searchParams.set('limit', '100');
  accountsUrl.searchParams.set('access_token', userToken);

  const pagesRes = await fetchJson(accountsUrl.toString());
  const pages = Array.isArray(pagesRes.data) ? pagesRes.data : [];
  const accounts = [];

  for (const page of pages) {
    const ig = page?.instagram_business_account;
    if (!ig?.id) {
      continue;
    }
    accounts.push({
      ig_user_id: String(ig.id),
      username: String(ig.username || ''),
      profile_picture_url: String(ig.profile_picture_url || ''),
      account_type: 'BUSINESS (Facebook)',
      media_count: Number(ig.media_count) || 0,
      fb_page_name: String(page.name || ''),
      access_token: String(page.access_token || userToken),
      expires_in: 0,
    });
  }

  if (accounts.length === 0) {
    throw new Error(
      'No Instagram Business or Creator account found linked to your Facebook Pages.'
    );
  }

  return accounts;
}

async function handleCallback(provider, url, env) {
  const sealedState = url.searchParams.get('state') || '';
  let stateObj;
  try {
    stateObj = await openPayload(sealedState, env.RELAY_SECRET);
  } catch {
    return jsonResponse({ ok: false, error: 'Invalid or tampered OAuth state.' }, 400);
  }

  const now = Math.floor(Date.now() / 1000);
  if (!stateObj?.return_url || stateObj.provider !== provider || Number(stateObj.exp) < now) {
    return jsonResponse({ ok: false, error: 'Expired or mismatched OAuth state.' }, 400);
  }

  const errParam = url.searchParams.get('error');
  if (errParam) {
    const errDesc = url.searchParams.get('error_description') || errParam;
    return redirectWithParams(stateObj.return_url, {
      nhif_relay: 'callback',
      state: stateObj.wp_state,
      relay_error: errDesc,
    });
  }

  const rawCode = url.searchParams.get('code') || '';
  const code = rawCode.replace(/#_$/, '');
  if (!code) {
    return redirectWithParams(stateObj.return_url, {
      nhif_relay: 'callback',
      state: stateObj.wp_state,
      relay_error: 'Authorization code was not returned by Meta.',
    });
  }

  try {
    const redirectUri = `${url.origin}/callback/${provider}`;
    const accounts =
      provider === 'instagram'
        ? await exchangeInstagramCode(code, redirectUri, env)
        : await exchangeFacebookCode(code, redirectUri, env);

    const ticket = await sealPayload(
      {
        wp_state: stateObj.wp_state,
        provider,
        accounts,
        exp: Math.floor(Date.now() / 1000) + 120,
      },
      env.RELAY_SECRET
    );

    return redirectWithParams(stateObj.return_url, {
      nhif_relay: 'callback',
      state: stateObj.wp_state,
      ticket,
    });
  } catch (err) {
    return redirectWithParams(stateObj.return_url, {
      nhif_relay: 'callback',
      state: stateObj.wp_state,
      relay_error: err instanceof Error ? err.message : 'OAuth exchange failed.',
    });
  }
}

async function handleExchange(request, env) {
  const body = await request.json().catch(() => null);
  const ticket = body?.ticket;
  const state = body?.state;

  if (!ticket || !state) {
    return jsonResponse({ ok: false, error: 'Missing ticket or state.' }, 400);
  }

  let payload;
  try {
    payload = await openPayload(ticket, env.RELAY_SECRET);
  } catch {
    return jsonResponse({ ok: false, error: 'Invalid exchange ticket.' }, 400);
  }

  const now = Math.floor(Date.now() / 1000);
  if (Number(payload.exp) < now) {
    return jsonResponse({ ok: false, error: 'Exchange ticket expired. Please connect again.' }, 400);
  }

  if (!constantTimeEqual(String(payload.wp_state || ''), String(state))) {
    return jsonResponse({ ok: false, error: 'State verification failed.' }, 403);
  }

  return jsonResponse({
    ok: true,
    provider: payload.provider,
    accounts: payload.accounts,
  });
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (request.method === 'GET' && url.pathname === '/health') {
      return jsonResponse({
        ok: true,
        service: 'nhif-oauth-relay',
        providers: ['instagram', 'facebook'],
        configured: {
          instagram: Boolean(env.IG_APP_ID && env.IG_APP_SECRET),
          facebook: Boolean(env.FB_APP_ID && env.FB_APP_SECRET),
        },
      });
    }

    if (request.method === 'GET' && url.pathname === '/connect') {
      return handleConnect(url, env);
    }

    if (request.method === 'GET' && url.pathname === '/callback/instagram') {
      return handleCallback('instagram', url, env);
    }

    if (request.method === 'GET' && url.pathname === '/callback/facebook') {
      return handleCallback('facebook', url, env);
    }

    if (request.method === 'POST' && url.pathname === '/exchange') {
      return handleExchange(request, env);
    }

    return jsonResponse({ ok: false, error: 'Not found' }, 404);
  },
};
