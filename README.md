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
