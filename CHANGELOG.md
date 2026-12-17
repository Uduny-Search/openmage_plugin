# Changelog

All notable changes to the OpenMage Uduny module are documented here.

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
