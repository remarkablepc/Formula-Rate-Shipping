<?php
/**
 * Formula Rate Shipping GitHub Updater
 *
 * Checks GitHub releases for updates, delivers native WordPress updater hooks,
 * integrates seamlessly with WP auto-updates, and provides release notes modals.
 *
 * @package FormulaRateShipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Formula_Rate_Shipping_Updater', false ) ) {
class Formula_Rate_Shipping_Updater {

	const GITHUB_REPO   = 'remarkablepc/Formula-Rate-Shipping';
	const TRANSIENT_KEY = 'frs_github_latest_release';
	const CACHE_TTL     = 43200; // 12 hours

	/**
	 * Constructor.
	 */
	public function __construct() {
		// 1. WordPress Plugin Update Transient Injection
		add_filter( 'site_transient_update_plugins', array( $this, 'filter_update_plugins' ) );

		// 2. Plugin Information Modal (View Version Details)
		add_filter( 'plugins_api', array( $this, 'filter_plugins_api' ), 20, 3 );

		// 3. Ensure clean directory extraction upon update (prevents folder name collisions)
		add_filter( 'upgrader_post_install', array( $this, 'filter_upgrader_post_install' ), 10, 3 );

		// 4. Integrate with native WordPress Core auto-update system
		add_filter( 'auto_update_plugin', array( $this, 'filter_auto_update_plugin' ), 20, 2 );

		// 5. Manual Update Check action from Settings or Plugins page
		add_action( 'admin_post_frs_check_updates', array( $this, 'handle_manual_check' ) );
	}

	/**
	 * Check whether GitHub release updates are enabled in settings.
	 *
	 * @return bool
	 */
	public function is_check_enabled() {
		$settings = get_option( 'woocommerce_formula_rate_shipping_settings', array() );
		return ! isset( $settings['check_github_updates'] ) || 'yes' === $settings['check_github_updates'];
	}

	/**
	 * Check whether background auto-update is enabled in settings.
	 *
	 * @return bool
	 */
	public function is_auto_update_enabled() {
		$settings = get_option( 'woocommerce_formula_rate_shipping_settings', array() );
		return isset( $settings['auto_update'] ) && 'yes' === $settings['auto_update'];
	}

	/**
	 * Fetch latest release from GitHub API with transient caching.
	 *
	 * @param bool $force_refresh Skip cache if true.
	 * @return array|false Release data or false on failure.
	 */
	public function get_latest_release( $force_refresh = false ) {
		if ( ! $this->is_check_enabled() ) {
			return false;
		}

		if ( ! $force_refresh ) {
			$cached = get_site_transient( self::TRANSIENT_KEY );
			if ( false !== $cached ) {
				return ( 'no_update' === $cached || ! is_array( $cached ) || empty( $cached['version'] ) ) ? false : $cached;
			}
		}

		$url      = 'https://api.github.com/repos/' . self::GITHUB_REPO . '/releases/latest';
		$response = wp_remote_get( $url, array(
			'timeout'    => 10,
			'headers'    => array(
				'Accept'     => 'application/vnd.github.v3+json',
				'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; Formula-Rate-Shipping/' . FORMULA_RATE_SHIPPING_VERSION,
			),
		) );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			set_site_transient( self::TRANSIENT_KEY, 'no_update', 900 );
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['tag_name'] ) ) {
			set_site_transient( self::TRANSIENT_KEY, 'no_update', 900 );
			return false;
		}

		// Look for attached formula-rate-shipping.zip asset
		$download_url = '';
		if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
			foreach ( $body['assets'] as $asset ) {
				if ( isset( $asset['name'] ) && 'formula-rate-shipping.zip' === $asset['name'] && ! empty( $asset['browser_download_url'] ) ) {
					$download_url = $asset['browser_download_url'];
					break;
				}
			}
		}

		// Fallback to zipball url if asset is not specifically named
		if ( empty( $download_url ) && ! empty( $body['zipball_url'] ) ) {
			$download_url = $body['zipball_url'];
		}

		$clean_version = ltrim( $body['tag_name'], 'v' );

		$release_data = array(
			'tag_name'     => $body['tag_name'],
			'version'      => $clean_version,
			'name'         => $body['name'] ?? $body['tag_name'],
			'body'         => $body['body'] ?? '',
			'download_url' => $download_url,
			'published_at' => $body['published_at'] ?? '',
			'html_url'     => $body['html_url'] ?? 'https://github.com/' . self::GITHUB_REPO . '/releases',
		);

		set_site_transient( self::TRANSIENT_KEY, $release_data, self::CACHE_TTL );
		return $release_data;
	}

	/**
	 * Check if a new version is available compared to the currently running version.
	 *
	 * @return array|false Returns release info array if update is available, false otherwise.
	 */
	public function is_update_available() {
		$release = $this->get_latest_release();
		if ( ! $release || empty( $release['version'] ) ) {
			return false;
		}

		if ( version_compare( $release['version'], FORMULA_RATE_SHIPPING_VERSION, '>' ) ) {
			return $release;
		}

		return false;
	}

	/**
	 * Hook: site_transient_update_plugins
	 * Injects Formula Rate Shipping update object into WordPress's plugin update transient.
	 *
	 * @param object $transient
	 * @return object
	 */
	public function filter_update_plugins( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new \stdClass();
		}

		$update = $this->is_update_available();
		if ( $update && ! empty( $update['download_url'] ) ) {
			$item = (object) array(
				'id'            => 'formula-rate-shipping/' . FORMULA_RATE_SHIPPING_BASENAME,
				'slug'          => 'formula-rate-shipping',
				'plugin'        => FORMULA_RATE_SHIPPING_BASENAME,
				'new_version'   => $update['version'],
				'url'           => $update['html_url'],
				'package'       => $update['download_url'],
				'icons'         => array(
					'1x' => 'https://wp.remarkablepc.com/assets/formula-rate-shipping/icon-256x256.png',
					'2x' => 'https://wp.remarkablepc.com/assets/formula-rate-shipping/icon-256x256.png',
				),
				'banners'       => array(
					'low'  => 'https://wp.remarkablepc.com/assets/formula-rate-shipping/banner-772x250.png',
					'high' => 'https://wp.remarkablepc.com/assets/formula-rate-shipping/banner-772x250.png',
				),
				'banners_rtl'   => array(),
				'tested'        => get_bloginfo( 'version' ),
				'requires_php'  => '7.4',
				'compatibility' => new \stdClass(),
			);

			$transient->response[ FORMULA_RATE_SHIPPING_BASENAME ] = $item;
			unset( $transient->no_update[ FORMULA_RATE_SHIPPING_BASENAME ] );
		} else {
			// Signal that no update is available so WP Core knows we verified it
			$item = (object) array(
				'id'            => 'formula-rate-shipping/' . FORMULA_RATE_SHIPPING_BASENAME,
				'slug'          => 'formula-rate-shipping',
				'plugin'        => FORMULA_RATE_SHIPPING_BASENAME,
				'new_version'   => FORMULA_RATE_SHIPPING_VERSION,
				'url'           => 'https://github.com/' . self::GITHUB_REPO,
				'package'       => '',
			);
			$transient->no_update[ FORMULA_RATE_SHIPPING_BASENAME ] = $item;
			if ( isset( $transient->response[ FORMULA_RATE_SHIPPING_BASENAME ] ) ) {
				unset( $transient->response[ FORMULA_RATE_SHIPPING_BASENAME ] );
			}
		}

		return $transient;
	}

	/**
	 * Hook: plugins_api
	 * Serves rich changelog, author, and description details when an admin clicks "View version details".
	 *
	 * @param false|object|array $result
	 * @param string             $action
	 * @param object             $args
	 * @return false|object
	 */
	public function filter_plugins_api( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || 'formula-rate-shipping' !== $args->slug ) {
			return $result;
		}

		$release = $this->get_latest_release();
		$version = ( $release && ! empty( $release['version'] ) ) ? $release['version'] : FORMULA_RATE_SHIPPING_VERSION;
		$body    = ( $release && ! empty( $release['body'] ) ) ? $release['body'] : __( 'Release notes available on GitHub.', 'formula-rate-shipping' );

		$res = (object) array(
			'name'              => 'Formula Rate Shipping',
			'slug'              => 'formula-rate-shipping',
			'version'           => $version,
			'author'            => '<a href="https://github.com/remarkablepc" target="_blank" rel="noopener noreferrer">RemarkablePC / David Hewitt</a>',
			'author_profile'    => 'https://github.com/remarkablepc',
			'last_updated'      => $release['published_at'] ?? gmdate( 'Y-m-d' ),
			'homepage'          => 'https://github.com/' . self::GITHUB_REPO,
			'short_description' => 'Calculate dynamic WooCommerce shipping and handling rates using custom formulas, priority item rules, and location overrides.',
			'sections'          => array(
				'description' => '<p>' . esc_html__( 'Calculate dynamic shipping and handling rates in WooCommerce using custom math formulas, priority item rules (Categories, Tags & Attributes), location overrides, and an interactive real-time tester.', 'formula-rate-shipping' ) . '</p>',
				'changelog'   => '<div style="font-family:monospace;white-space:pre-wrap;">' . esc_html( $body ) . '</div>',
			),
			'download_link'     => $release['download_url'] ?? '',
		);

		return $res;
	}

	/**
	 * Hook: upgrader_post_install
	 * Ensures the destination directory is named `formula-rate-shipping` so updates don't create branch collisions.
	 *
	 * @param bool  $true
	 * @param array $hook_extra
	 * @param array $result
	 * @return array
	 */
	public function filter_upgrader_post_install( $true, $hook_extra, $result ) {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || FORMULA_RATE_SHIPPING_BASENAME !== $hook_extra['plugin'] ) {
			return $result;
		}

		$proper_destination = WP_PLUGIN_DIR . '/formula-rate-shipping';
		if ( isset( $result['destination'] ) && $result['destination'] !== $proper_destination ) {
			$wp_filesystem->move( $result['destination'], $proper_destination );
			$result['destination'] = $proper_destination;
		}

		// Clear cached release transient so status is refreshed immediately
		delete_site_transient( self::TRANSIENT_KEY );

		return $result;
	}

	/**
	 * Hook: auto_update_plugin
	 * Ties Formula Rate Shipping auto-update preference into WordPress's native automatic background update engine.
	 *
	 * @param bool|null $update
	 * @param object    $item
	 * @return bool|null
	 */
	public function filter_auto_update_plugin( $update, $item ) {
		if ( isset( $item->plugin ) && FORMULA_RATE_SHIPPING_BASENAME === $item->plugin ) {
			if ( $this->is_auto_update_enabled() ) {
				return true;
			}
		}
		return $update;
	}

	/**
	 * Build the nonced admin-post URL for manual "Check for updates".
	 *
	 * @return string
	 */
	public function get_check_url() {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=frs_check_updates' ),
			'frs_check_updates_action',
			'frs_check_updates_nonce'
		);
	}

	/**
	 * Handle manual "Check for Updates" button click from Settings or Plugins page.
	 */
	public function handle_manual_check() {
		check_admin_referer( 'frs_check_updates_action', 'frs_check_updates_nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'formula-rate-shipping' ) );
		}

		$this->get_latest_release( true ); // Force refresh transient

		// Refresh WordPress core plugin update transient
		wp_clean_plugins_cache();

		$redirect_url = wp_get_referer();
		if ( ! $redirect_url ) {
			$redirect_url = admin_url( 'admin.php?page=wc-settings&tab=shipping' );
		}

		wp_safe_redirect( add_query_arg( 'updates_checked', '1', $redirect_url ) );
		exit;
	}
}
}
