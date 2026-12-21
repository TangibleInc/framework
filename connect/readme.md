# Connect

Links a site to a [tangible.one](https://tangible.one) account without a license key, for free Tangible plugins.

- **One connection per site.** Every Tangible plugin on the site shares it. The token lives in a single framework option, so uninstalling one plugin doesn't drop it.
- **Free plugins only.** A plugin with a license key always uses the key; paid plugins never use Connect.
- **Admins only.** Only users with `manage_options` see or drive Connect.

## Where admins connect

- **Setup wizard:** the Connect card in the [onboarder's](../onboarding) Welcome step, shown when the server says the plugin's distribution is free. Connecting is optional; "Get started" moves on either way.
- **Tangible Hub:** the Connect band on the [Hub](../hub), which also shows the connection's status, why a site is unverified, and Disconnect.

A plugin whose wizard is registered with `'remote' => false` gets no Connect card.

## How it works

1. **Start.** The admin clicks Connect. The site stores a state value and a PKCE verifier for that user, then sends the browser to the tangible.one consent screen (`/connect/authorize`).
2. **Return.** tangible.one sends the admin back to wp-admin. The site checks the nonce, state and user, then exchanges the code and verifier for a site token, server to server (`POST /api/v1/connect/exchange`).
3. **Verify.** tangible.one proves the site's address by calling back `POST /wp-json/tangible/v1/connect/verify`. The site answers only while the connection is unverified, and only with an HMAC proof derived from the token, never the token itself.
4. **Disconnect.** The site revokes the token on tangible.one (`POST /api/v1/connect/disconnect`), then deletes it locally.

### Status

| Status | Meaning |
| --- | --- |
| `unverified` | Connected and working; tangible.one hasn't verified the site's address yet. Local and development sites stay here, since tangible.one can't reach them. |
| `active` | Connected and verified. |
| `revoked` | The token is dropped and the site falls back to not connected. |

### With the Updater

On keyless update checks, the [Updater](https://github.com/tangibleinc/updater)'s `get_metadata` request carries the token in the `X-Tangible-Site-Token` header. It's only added when the plugin's update URL is on the same host as the Connect API. The response's `connection` field keeps the stored status current, which is how a site verified in the background finds out. No cron is involved.

## Functions

Namespace `tangible\connect`.

| Function | Returns |
| --- | --- |
| `is_connected()` | Whether the site has a working connection, verified or not |
| `is_verified()` | Whether the site is connected and tangible.one has verified its address |
| `get_active_token()` | The site token while connected, else `''`. Send it only in the `X-Tangible-Site-Token` header |

## Hooks

| Hook | Type | When |
| --- | --- | --- |
| `tangible_connect_connected` | action | After the site connects |
| `tangible_connect_cleared` | action | After the local connection is deleted (disconnect or revoke) |
| `tangible_connect_is_local_site` | filter | Whether tangible.one can't reach this site, so it should never be asked to verify. Defaults to true for local or development environment types, and for local hosts and private IPs |

## Configuration

Define these in `wp-config.php` to point a site at staging or a local tangible.one.

| Constant | Default |
| --- | --- |
| `TANGIBLE_CLOUD_API` | The origin of `TANGIBLE_CLOUD_URL` if defined, else `https://api.tangible.one` |
| `TANGIBLE_CONNECT_APP_URL` | The API host without its `api.` label, e.g. `https://staging.tangible.one` for `https://api.staging.tangible.one` |

Point `TANGIBLE_CLOUD_URL` (the Updater's setting) and `TANGIBLE_CLOUD_API` at the same platform. Otherwise the token isn't sent with update checks, and approval and exchange can land on different platforms.

## Security

- Every call to tangible.one uses verified TLS. Nothing here may pass `sslverify => false`.
- The token travels only in the `X-Tangible-Site-Token` header, server to server: never in a URL, never through the browser, never logged.
- At rest, the token is readable by any admin of the site, by design. It grants nothing beyond this one site's connection.

## Storage

| Option | Holds |
| --- | --- |
| `tangible_connect_site` | The token, status and account details. Never autoloaded |
| `tangible_connect_site_id` | A per-site ID for the grant |
