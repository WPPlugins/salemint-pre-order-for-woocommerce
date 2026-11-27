<?php
/**
 * Plugin Name: SaleMint — Pre-Order for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/salemint-pre-order-for-woocommerce
 * Description: Take pre-orders in WooCommerce: release dates, special pricing, deposits, countdown timers, order splitting and customer emails.
 * Version: 1.0.2
 * Author: Istiaq Nirab
 * Author URI: https://nirab.me
 * License: GPLv2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: salemint-pre-order-for-woocommerce
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 *
 * @package SaleMint — Pre-Order for WooCommerce
 */

/**
 * Copyright (c) 2026 Istiaq Nirab (email: hello@salemint.io). All rights reserved.
 *
 * Released under the GPL license
 * http://www.opensource.org/licenses/gpl-license.php
 *
 * This is an add-on for WordPress
 * http://wordpress.org/
 *
 * **********************************************************************
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 * **********************************************************************
 */

// Don't call the file directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

/**
 * SaleMint_PreOrder class
 *
 * @class SaleMint_PreOrder The class that holds the entire SaleMint_PreOrder plugin
 */
final class SaleMint_PreOrder {
	/**
	 * Plugin version
	 *
	 * @var string
	 *
	 * @since 1.0.0
	 */
	const VERSION = '1.0.2';

	/**
	 * Holds various class instances.
	 *
	 * @var array
	 *
	 * @since 1.0.0
	 */
	private $container = array();

	/**
	 * Constructor for the SaleMint_PreOrder class.
	 *
	 * Sets up all the appropriate hooks and actions
	 * within our plugin.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->define_constants();

		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
	}

	/**
	 * Declare compatibility with WooCommerce's High-Performance Order
	 * Storage (HPOS) and the Cart and Checkout blocks. Order data is only
	 * ever read and written through WC's CRUD API, and checkout hooks cover
	 * both the classic and Store API checkouts.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function declare_wc_compatibility() {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}

	/**
	 * Initializes the SaleMint_PreOrder() class.
	 *
	 * Checks for an existing SaleMint_PreOrder() instance
	 * and if it doesn't find one, creates it.
	 *
	 * @since 1.0.0
	 *
	 * @return SaleMint_PreOrder|bool
	 */
	public static function init() {
		static $instance = false;

		if ( ! $instance ) {
			$instance = new SaleMint_PreOrder();
		}

		return $instance;
	}

	/**
	 * Magic getter to bypass referencing plugin.
	 *
	 * @param string $prop Property name.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	public function __get( $prop ) {
		if ( array_key_exists( $prop, $this->container ) ) {
			return $this->container[ $prop ];
		}

		return $this->{$prop};
	}

	/**
	 * Magic isset to bypass referencing plugin.
	 *
	 * @param string $prop Property name.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	public function __isset( $prop ) {
		return isset( $this->{$prop} ) || isset( $this->container[ $prop ] );
	}

	/**
	 * Define the constants.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function define_constants() {
		define( 'SALEMINT_PREORDER_VERSION', self::VERSION );
		define( 'SALEMINT_PREORDER_FILE', __FILE__ );
		define( 'SALEMINT_PREORDER_PATH', dirname( SALEMINT_PREORDER_FILE ) );
		define( 'SALEMINT_PREORDER_INCLUDES', SALEMINT_PREORDER_PATH . '/includes' );
		define( 'SALEMINT_PREORDER_URL', plugins_url( '', SALEMINT_PREORDER_FILE ) );
		define( 'SALEMINT_PREORDER_ASSETS', SALEMINT_PREORDER_URL . '/assets' );
		define( 'SALEMINT_PREORDER_TEMPLATE_PATH', SALEMINT_PREORDER_PATH . '/templates/' );
	}

	/**
	 * Load the plugin after all plugins are loaded.
	 *
	 * Bails out with an admin notice instead of booting when WooCommerce
	 * is not active, since every feature depends on it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_plugin() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Show an admin notice explaining that WooCommerce is required.
	 *
	 * @since 1.0.1
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'SaleMint — Pre-Order for WooCommerce requires WooCommerce to be installed and active.', 'salemint-pre-order-for-woocommerce' )
		);
	}

	/**
	 * Placeholder for activation function.
	 *
	 * Nothing being called here yet.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function activate() {
		$installer = new SaleMint\PreOrder\Installer();
		$installer->run();
	}

	/**
	 * Placeholder for deactivation function.
	 *
	 * Nothing being called here yet.
	 *
	 * @since 1.0.0
	 */
	public function deactivate() {
	}

	/**
	 * Include the required files.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function includes() {
		if ( $this->is_request( 'admin' ) ) {
			$this->container['admin'] = new SaleMint\PreOrder\Admin();
		}

		if ( $this->is_request( 'frontend' ) ) {
			$this->container['frontend'] = new SaleMint\PreOrder\Frontend();
		}
	}

	/**
	 * Initialize the hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'init_classes' ) );
	}

	/**
	 * Instantiate the required classes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_classes() {
		$this->container['api']          = new SaleMint\PreOrder\Api();
		$this->container['assets']       = new SaleMint\PreOrder\Assets();
		$this->container['cron']         = new SaleMint\PreOrder\Cron();
		$this->container['emails']       = new SaleMint\PreOrder\Emails();
		$this->container['order_status'] = new SaleMint\PreOrder\Order_Status();
		$this->container['deposit']      = new SaleMint\PreOrder\Deposit();
	}

	/**
	 * What type of request is this?
	 *
	 * @param string $type admin, ajax, cron or frontend.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private function is_request( $type ) {
		switch ( $type ) {
			case 'admin':
				return is_admin();

			case 'ajax':
				return defined( 'DOING_AJAX' );

			case 'rest':
				return defined( 'REST_REQUEST' );

			case 'cron':
				return defined( 'DOING_CRON' );

			case 'frontend':
				return ( ! is_admin() || defined( 'DOING_AJAX' ) ) && ! defined( 'DOING_CRON' );
		}
	}
} // SaleMint_PreOrder

/**
 * Initialize the main plugin.
 *
 * @since 1.0.0
 *
 * @return \SaleMint_PreOrder|bool
 */
function salemint_preorder() {
	return SaleMint_PreOrder::init();
}

/**
 * Kick-off the plugin.
 *
 * @since 1.0.0
 */
salemint_preorder();
