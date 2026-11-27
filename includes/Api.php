<?php
/**
 * API Class
 *
 * @package SaleMint\PreOrder\API
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * API Class
 */
class API {

	/**
	 * Initialize the class.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_api' ) );
	}

	/**
	 * Register the API.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_api() {
	}
}
