<?php
/**
 * Frontend handler class
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend handler class
 */
class Frontend {

	/**
	 * Frontend constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		new Frontend\Product();
		new Frontend\Stock();
		new Frontend\Pricing();
		new Frontend\Availability();
		new Frontend\Countdown();
		new Frontend\Order();
		new Frontend\Cart();
		new Frontend\Order_Split();
		new Frontend\Payment();
		new Frontend\Cancellation();
		new Frontend\Deposit();
	}
}
