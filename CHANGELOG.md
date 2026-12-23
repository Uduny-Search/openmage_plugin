# Changelog

All notable changes to the OpenMage Uduny module are documented here.

## [1.3.3] - 2026-12-23

### Fixed
- **Add-to-cart was never delivered to Uduny.** Delivery lived only in the storefront JS, and only on the search-widget path, so a shop-side add-to-cart (a form POST followed by a redirect) queued an event that was never sent. Events are now POSTed to Uduny from PHP the moment the commerce action completes, as the WordPress integration does.
- **A widget add-to-cart was also reported as a shop-side add.** The widget endpoint bound its search session to the PHP session, so the next storefront add on that session was attributed to Uduny as well. Attribution is now a single lookup of the `(session_id, uduny_token)` mapping row, so each add produces exactly one event.
- Widget add-to-cart now dispatches `checkout_cart_add_product_complete` itself. OpenMage only dispatches it from `Mage_Checkout_CartController`, so adds through `/uduny/cart/add` were previously untracked.

### Changed
- The `Origin` header is sent explicitly on event delivery, as Uduny validates it against the shop's registered domain.
- `Udsi_Session::checkSessionExistByWPSession()` behaviour is mirrored: a session that never had a Uduny search session reports nothing.
- Storefront template `app/design/frontend/base/default/template/uduny/tracking.phtml` is back in the module (reverts "Keep storefront template outside Uduny plugin").

### Removed
- The client-side event queue in full: the `/uduny/track/event` pull/`ack` protocol, `enqueue()`/`pending()`/`acknowledge()` and the JS `flushEvents`/`pullEvents`. `/uduny/track/event` now only registers the widget's search session, and each event is POSTed to Uduny once, immediately, with no stored state in between.

## [1.3.2] - 2026-12-18

### Added
- **External URL column with Copy button** on the admin Export Lists grid: shows the public feed URL (`/uduny/export/{slug}`) for each list and copies it to the clipboard in one click.

### Changed
- Pagination is now always enforced: the feed never returns the whole catalog in a single request. `limit` is clamped to the new `MAX_LIMIT` (1000); a missing or oversized `limit` still yields a bounded page.

## [1.3.0] - 2026-12-18

### Added
- **Feed pagination** matching the PrestaShop integration contract on `GET /uduny/export/{slug}`:
  - `limit` (default `100`) — products per page
  - `offset` (default `0`) — starting offset
  - `request_total=1` — adds a `total` field with the full matching product count (ignoring pagination)
  - Products are ordered by `entity_id` ascending so consecutive pages are stable
- New `UnusualDope_Uduny_Model_ProductExporter::getTotal()` helper returning the unpaginated matching product count

### Changed
- JSON feed response is now `{ "items": [...] }` with an optional `total` field (previously `items` only)

## [1.2.0] - 2026-12-16

### Added
- Initial parallel OpenMage LTS (19.x / 20.x) & Magento 1.9.x port at full feature parity with Magento 2 `UnusualDope_Uduny` v1.2.0:
  - Product export API (`/uduny/export/{slug}` via custom router and `/uduny/export/index/slug/{slug}`) with master token (`?token=`, `X-Uduny-Token`, `Authorization: Bearer`) and IP whitelist authentication
  - Uduny JSON feed format (`{ "items": [...] }`) with Option 1 (single-currency, no `prices` array), Option 2 (1-currency/1-location `prices` array), and auto-detected multi-currency/multi-store `prices` array (`[{ location, currency, price, sale }]`)
  - Configurable product `variants` with `variant_id`, `name`, `price`, `sale`, `quantity`, `image`, `url`, `combinations`, and per-variant `prices`
  - Website-scoped indexed pricing (`catalog_product_index_price`), Magento exchange rates (`directory_currency_rate`), and date-validated `special_price` fallback
  - Storefront UdSearch widget embed (`window.UdunyStoreContext`, `window.UdunySearch`, deferred `search.js`) and zero-dependency vanilla JS session tracking (`POST /uduny/track/session`)
  - Checkout event observers (`checkout_cart_add_product_complete` and `checkout_onepage_controller_success_action`)
  - Adminhtml Export Lists CRUD (Grid + Form with expandable searchable Category Tree pickers and searchable Brand/Manufacturer multiselect)
  - Adminhtml Debug Log viewer (`var/log/uduny/YYYY-MM-DD.log`)
  - System Configuration under **UnusualDope → Uduny Settings** (General, Frontend, Export & Multi-Currency)
