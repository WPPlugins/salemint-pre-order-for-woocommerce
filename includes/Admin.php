<?php
/**
 * The admin class
 *
 * @package SaleMint\PreOrder\Admin
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * The admin class
 */
class Admin {

	/**
	 * Initialize the class.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->dispatch_actions();

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SALEMINT_PREORDER_FILE ), array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Dispatch and bind actions.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function dispatch_actions() {
		new Admin\Product();
		new Admin\Order();
	}

	/**
	 * Register the "Pre-order" tab under WooCommerce > Settings.
	 *
	 * @param array $settings Existing WooCommerce settings pages.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function register_settings_page( $settings ) {
		$settings[] = new Admin\Settings();

		return $settings;
	}

	/**
	 * Add a "Settings" link to the plugin's row on the Plugins screen, right before "Deactivate".
	 *
	 * @param array $actions Plugin action links.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function plugin_action_links( $actions ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=salemint_pre_order' ) ),
			esc_html__( 'Settings', 'salemint-pre-order-for-woocommerce' )
		);

		if ( ! isset( $actions['deactivate'] ) ) {
			return array_merge( array( 'settings' => $settings_link ), $actions );
		}

		$links = array();

		foreach ( $actions as $key => $link ) {
			if ( 'deactivate' === $key ) {
				$links['settings'] = $settings_link;
			}

			$links[ $key ] = $link;
		}

		return $links;
	}
}
