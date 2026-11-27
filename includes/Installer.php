<?php
/**
 * The Installer class.
 * Install all dependency from here while activating the plugin.
 *
 * @package SaleMint\PreOrder\Installer
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Installer
 *
 * @package SaleMint\PreOrder
 */
class Installer {

	/**
	 * Run the installer.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run() {
		$this->add_version();
	}

	/**
	 * Add time and version on DB.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_version() {
		$installed = get_option( 'salemint_pre_order_for_woocommerce_installed' );

		if ( ! $installed ) {
			update_option( 'salemint_pre_order_for_woocommerce_installed', time() );
		}

		update_option( 'salemint_pre_order_for_woocommerce_version', SALEMINT_PREORDER_VERSION );
	}
}
