# UnusualDope Uduny for OpenMage LTS

Parallel OpenMage LTS (`19.x` / `20.x`) and Magento `1.9.x` module at feature parity with the Magento 2 `UnusualDope_Uduny` v1.2.0 plugin.

## Compatibility
- **OpenMage LTS:** `19.x`, `20.x` (and Magento `1.9.x`)
- **PHP:** `7.4`, `8.0`, `8.1`, `8.2`, `8.3`

## Installation

### Manual Installation
1. Copy the `app/` directory from this package into your OpenMage root directory.
2. Clear OpenMage caches (`System → Cache Management → Flush Magento Cache`).
3. Log out and back into the OpenMage Admin so the new `Uduny` menu and ACL permissions load.

### Composer Installation
With `magento-hackathon/magento-composer-installer` configured in your OpenMage project, require `unusualdope/openmage-uduny` from your repository/path and run `composer update`.

## Configuration
Go to **System → Configuration → UnusualDope → Uduny Settings** (or **Uduny → Configuration**):
- **General Settings:** Enable Module, Master Token, Server Whitelist, Production Mode (`?uduny_test=1` when off), Debug Mode.
- **Frontend Settings:** Script URL (`https://search.yourstore.com/js/search.js`), UdSearch Base URL (auto-derived if empty), Click & Typing Trigger Selectors (default `#search`), Export Image Width/Height.
- **Export & Multi-Currency Settings:**
  - `Multi-Price / Multi-Currency Export`: `auto` (Option 1 on single-currency stores, multi-price `prices` array when multi-currency/multi-store), `always` (Option 2: 1-element `prices` array), or `never` (Option 1 always).
  - `Currency to Location Overrides`: optional `CURRENCY=COUNTRY` lines (e.g. `EUR=IT`).

## Endpoints
- `GET /uduny/test` — health check
- `GET /uduny/export/{slug}` (or `/uduny/export/index/slug/{slug}`) — JSON product feed (`{ "items": [...] }`)
- `POST /uduny/track/session` — session token registration

### Feed Pagination
The export feed is paginated with the same contract as the PrestaShop integration:

| Parameter | Default | Description |
| --- | --- | --- |
| `limit` | `100` | Products per page (capped at `1000`) |
| `offset` | `0` | Starting offset |
| `request_total` | – | Set to `1` to include the full product count as `total` |

Pagination is **always enforced**: even without any querystring, or with an oversized `limit`, the feed returns at most `1000` products per request instead of the whole catalog. When `request_total=1`, the response is `{ "total": <count>, "items": [...] }`; otherwise `{ "items": [...] }`. Products are ordered by `entity_id` ascending so consecutive pages are stable.

Example: `GET /uduny/export/{slug}?limit=100&offset=0&request_total=1&token=...`

The admin **Uduny → Export Lists** grid shows each list's external URL with a **Copy** button.
