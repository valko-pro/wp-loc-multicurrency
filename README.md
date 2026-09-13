# WP-LOC Multi-currency

Language-aware multi-currency for WooCommerce via [WP-LOC](https://wp-loc.com/) — a lightweight alternative to the WCML multi-currency stack.

## Requirements

- WordPress 6.5+
- [wp-loc](https://github.com/olegvalko-dev/wp-loc)
- WooCommerce

Independent of the `wp-loc-woocommerce` addon — either plugin works alone; together they cooperate (price overrides sync between product translations).

## What it does

- **Two modes**: currency follows the wp-loc language (1:1 map), or the customer picks via a switcher (cookie-based).
- **Pricing**: base price × exchange rate with per-currency rounding, or per-product price overrides (`_price_<CODE>`, WPML-compatible meta).
- **Exchange rates**: manual or auto-updated (OpenExchangeRates / Fixer / ECB) on a schedule. Note: ECB does not publish UAH — for a UAH-based shop use OpenExchangeRates/Fixer or manual rates (an NBU service can be registered via `WP_LOC_MC_Exchange_Rates::register_service()`).
- **Cart & orders**: the order is created and locked in the active currency (`_order_currency` + `_wcml_order_currency`).
- **Gateways**: each gateway declares supported currencies; unsupported gateways hide at checkout or convert before charge. Custom gateways (LiqPay, WayForPay, …) register via `WP_LOC_MC_Gateway_Registry::register( $gateway_id, $currencies, $opts )`.
- **Analytics**: order totals normalized to the base currency for WC Analytics/Reports; multi-currency CSV export; backfill for historical orders.

Multi-currency is **opt-in**: everything stays off until enabled in settings.

## Settings

`Multilingual → Settings → Multi-currency` tab in wp-admin (sections: Currencies / Language map / Exchange rates / Switcher; requires the wp-loc settings extension hooks).

Switcher on the front end: widget, `[wp_loc_currency_switcher]` shortcode, or the `wp-loc-mc/currency-switcher` block. In language mode the switcher renders nothing — currency follows the language switcher.

## Architecture

The addon never patches wp-loc or WooCommerce — it only consumes their public filters and actions. Classes are prefixed `WP_LOC_MC_`, one module per file in `includes/`. Order currency is stored in the WPML-compatible `_order_currency` / `_wcml_order_currency` order meta keys; per-product overrides live in `_price_<CODE>` meta.

## Install

Standalone plugin — clone into `web/app/plugins/wp-loc-multicurrency/` and activate. Not distributed via Composer.
