import test from 'node:test';
import assert from 'node:assert/strict';
import { openPayload, sealPayload } from '../src/crypto.js';
import worker, { validateReturnUrl } from '../src/worker.js';

const TEST_ENV = {
  RELAY_SECRET: 'super-secret-relay-key-32-chars-min',
  IG_APP_ID: 'ig-app-123',
  IG_APP_SECRET: 'ig-sec-456',
  FB_APP_ID: 'fb-app-789',
  FB_APP_SECRET: 'fb-sec-012',
  FB_GRAPH_VERSION: 'v23.0',
};

test('sealPayload and openPayload roundtrip, reject tampering', async () => {
  const token = await sealPayload({ wp_state: 'abc1234567890123', exp: 9999999999 }, TEST_ENV.RELAY_SECRET);
  const decoded = await openPayload(token, TEST_ENV.RELAY_SECRET);
  assert.equal(decoded.wp_state, 'abc1234567890123');

  const tampered = token.slice(0, -4) + 'AAAA';
  await assert.rejects(() => openPayload(tampered, TEST_ENV.RELAY_SECRET));
});

test('validateReturnUrl allows wp-admin nhif-settings HTTPS and localhost, rejects open redirects', () => {
  assert.ok(validateReturnUrl('https://example.com/wp-admin/admin.php?page=nhif-settings&nhif_relay=callback'));
  assert.ok(validateReturnUrl('http://localhost:8888/shop/wp-admin/admin.php?page=nhif-settings'));

  assert.equal(validateReturnUrl('https://evil.com/phish'), null);
  assert.equal(validateReturnUrl('http://example.com/wp-admin/admin.php?page=nhif-settings'), null);
  assert.equal(validateReturnUrl('https://example.com/wp-admin/admin.php?page=other'), null);
});

test('GET /health returns ok', async () => {
  const res = await worker.fetch(new Request('https://relay.example.com/health'), TEST_ENV);
  assert.equal(res.status, 200);
  const json = await res.json();
  assert.equal(json.ok, true);
  assert.deepEqual(json.providers, ['instagram', 'facebook']);
  assert.deepEqual(json.configured, { instagram: true, facebook: true });
});

test('GET /connect redirects to Facebook and Instagram OAuth URLs with sealed state', async () => {
  const returnUrl = 'https://client-site.com/wp-admin/admin.php?page=nhif-settings&nhif_relay=callback';
  const wpState = 'state_token_with_enough_length_1234';

  const fbRes = await worker.fetch(
    new Request(`https://relay.example.com/connect?provider=facebook&return_url=${encodeURIComponent(returnUrl)}&state=${wpState}`),
    TEST_ENV
  );
  assert.equal(fbRes.status, 302);
  const fbLoc = new URL(fbRes.headers.get('location'));
  assert.equal(fbLoc.origin, 'https://www.facebook.com');
  assert.equal(fbLoc.searchParams.get('client_id'), TEST_ENV.FB_APP_ID);
  assert.equal(fbLoc.searchParams.get('redirect_uri'), 'https://relay.example.com/callback/facebook');
  const fbSealed = await openPayload(fbLoc.searchParams.get('state'), TEST_ENV.RELAY_SECRET);
  assert.equal(fbSealed.wp_state, wpState);
  assert.equal(fbSealed.provider, 'facebook');

  const igRes = await worker.fetch(
    new Request(`https://relay.example.com/connect?provider=instagram&return_url=${encodeURIComponent(returnUrl)}&state=${wpState}`),
    TEST_ENV
  );
  assert.equal(igRes.status, 302);
  const igLoc = new URL(igRes.headers.get('location'));
  assert.equal(igLoc.origin, 'https://www.instagram.com');
  assert.equal(igLoc.searchParams.get('client_id'), TEST_ENV.IG_APP_ID);
  assert.equal(igLoc.searchParams.get('redirect_uri'), 'https://relay.example.com/callback/instagram');
});

test('POST /exchange validates ticket, state match, and expiration', async () => {
  const wpState = 'state_token_with_enough_length_1234';
  const accounts = [{ ig_user_id: '100', username: '9heaven', access_token: 'tok_abc' }];
  const now = Math.floor(Date.now() / 1000);

  const validTicket = await sealPayload({ wp_state: wpState, provider: 'facebook', accounts, exp: now + 120 }, TEST_ENV.RELAY_SECRET);
  const okRes = await worker.fetch(
    new Request('https://relay.example.com/exchange', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ticket: validTicket, state: wpState }),
    }),
    TEST_ENV
  );
  assert.equal(okRes.status, 200);
  const okJson = await okRes.json();
  assert.equal(okJson.ok, true);
  assert.equal(okJson.accounts[0].username, '9heaven');

  const badStateRes = await worker.fetch(
    new Request('https://relay.example.com/exchange', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ticket: validTicket, state: 'wrong_state_token_12345' }),
    }),
    TEST_ENV
  );
  assert.equal(badStateRes.status, 403);

  const expiredTicket = await sealPayload({ wp_state: wpState, provider: 'facebook', accounts, exp: now - 10 }, TEST_ENV.RELAY_SECRET);
  const expRes = await worker.fetch(
    new Request('https://relay.example.com/exchange', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ticket: expiredTicket, state: wpState }),
    }),
    TEST_ENV
  );
  assert.equal(expRes.status, 400);
});
