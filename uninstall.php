<?php
/**
 * Uninstall handler for Formula Rate Shipping for WooCommerce.
 *
 * @package FormulaRateShipping
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'woocommerce_formula_rate_shipping_settings' );
delete_option( 'formula_shipping_holiday_provider' );
delete_option( 'formula_shipping_custom_ical_url' );
delete_option( 'formula_shipping_custom_ical_filter' );
delete_site_transient( 'frs_github_latest_release' );
