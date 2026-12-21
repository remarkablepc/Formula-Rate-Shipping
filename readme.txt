=== Formula Rate Shipping for WooCommerce ===
Contributors: remarkablepc
Tags: woocommerce, shipping, formula, shipping rates, handling
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Calculate dynamic WooCommerce shipping and handling rates using custom formulas, priority item rules, location overrides, and a live tester.

== Description ==

**Formula Rate Shipping for WooCommerce** is a flexible WooCommerce shipping method plugin that lets you construct custom dynamic shipping and handling formulas, set priority rules by product category, tag, attribute, or variation, apply location and regional overrides, and test everything in real time with an interactive simulator.

= Standout Features =

* **Folded Incremental Mixed-Cart Resolution** — The primary item sets the base package rate and max handling fee, while secondary items contribute only their marginal additional-item rate.
* **Tokenized Shunting-Yard Formula Parser** — Evaluates arithmetic, comparisons, logic, `IN`, `BETWEEN`, `CONTAINS`, conditionals, ternaries, and math functions safely without `eval()`.
* **User-Role & Account-Aware Pricing** — Adjust rates by user role, login state, or email directly inside formulas.
* **Priority Item Rules** — Target categories, tags, attributes, or variations with exclusive matching to prevent overlap.
* **Interactive Live Tester** — Simulate real carts and inspect formula evaluation directly inside WooCommerce settings.

== Installation ==

1. Upload the `formula-rate-shipping` folder to `/wp-content/plugins/` (or install the release ZIP from **Plugins → Add New → Upload Plugin**).
2. Activate **Formula Rate Shipping for WooCommerce** via the **Plugins** menu.
3. Configure your shipping method under **WooCommerce → Settings → Shipping**.

== Changelog ==

= 1.1.0 =
* Folded incremental mixed-cart resolution, tokenized Shunting-Yard parser, priority item rules, location overrides, and interactive live tester.
