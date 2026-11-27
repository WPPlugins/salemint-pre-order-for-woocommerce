<?php
/**
 * Cart/checkout handling for deposit (partial payment) pre-orders (spec 13),
 * and the My Account balance payment link (spec 15).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Balance_Order;
use SaleMint\PreOrder\Helper;

/**
 * Class Deposit
 */
class Deposit {

	/**
	 * Cart item data key the deposit snapshot is stored under.
	 *
	 * @since 1.0.0
	 */
	const CART_ITEM_KEY = 'salemint_pre_order_deposit';

	/**
	 * Deposit constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'get_cart_item_from_session' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_deposit_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'add_item_data_display' ), 10, 2 );

		// Priority 20: after Pricing::filter_price_html() (10) has applied its label/color wrapper to the full price.
		add_filter( 'woocommerce_get_price_html', array( $this, 'add_deposit_price_html' ), 20, 2 );

		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_pay_balance_action' ), 10, 2 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_balance_notice' ), 5 );
	}

	/**
	 * Append the "due today / due later" split beneath the full price for
	 * deposit-mode products, so the storefront price doesn't read as the
	 * amount charged at checkout (spec 13 §8). Runs on single product
	 * pages, the shop loop, and each variation's price HTML (which WC
	 * swaps in when a variation is selected).
	 *
	 * @param string      $html    Price HTML WC would otherwise return.
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function add_deposit_price_html( $html, $product ) {
		$snapshot = $this->build_deposit_snapshot( $product );

		if ( null === $snapshot || '' === $html ) {
			return $html;
		}

		wp_enqueue_style( 'salemint-preorder-frontend' );

		return $html . '<span class="salemint-pre-order-deposit-price">' . sprintf(
			/* translators: 1: deposit amount due today, 2: remaining balance */
			esc_html__( 'Pay %1$s now as a deposit, %2$s due later', 'salemint-pre-order-for-woocommerce' ),
			wc_price( $snapshot['deposit_amount'] ),
			wc_price( $snapshot['balance_amount'] )
		) . '</span>';
	}

	/**
	 * Snapshot the deposit split (full price / deposit / balance) onto the
	 * cart item at add-to-cart time, so it stays locked in at the price
	 * then in effect rather than being recalculated against a later price
	 * change (spec 13 §5).
	 *
	 * @param array $cart_item_data Cart item data being built.
	 * @param int   $product_id     Product ID being added.
	 * @param int   $variation_id   Variation ID being added, or 0.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
		$product = wc_get_product( $variation_id ? $variation_id : $product_id );

		$snapshot = $this->build_deposit_snapshot( $product );

		if ( null !== $snapshot ) {
			$cart_item_data[ self::CART_ITEM_KEY ] = $snapshot;
		}

		return $cart_item_data;
	}

	/**
	 * Build the deposit snapshot (full price / deposit amount / balance
	 * due) for a product at its current effective price, or null when the
	 * product isn't in valid deposit mode.
	 *
	 * @param \WC_Product|false $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return array|null
	 */
	protected function build_deposit_snapshot( $product ) {
		if ( ! $product instanceof \WC_Product || ! Helper::is_pre_order_enabled( $product ) || ! Helper::is_deposit_mode( $product ) ) {
			return null;
		}

		$price   = $product->get_price();
		$deposit = Helper::get_pre_order_deposit_amount( $product, $price );

		if ( null === $deposit ) {
			return null;
		}

		return array(
			'full_price'     => (float) $price,
			'deposit_amount' => $deposit,
			'balance_amount' => Helper::calculate_balance_amount( $price, $deposit ),
		);
	}

	/**
	 * Restore the deposit snapshot from session data when the cart item is
	 * rebuilt on a later page load.
	 *
	 * @param array $cart_item Cart item being rebuilt.
	 * @param array $values    Raw session values for this cart item.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_cart_item_from_session( $cart_item, $values ) {
		if ( isset( $values[ self::CART_ITEM_KEY ] ) ) {
			$cart_item[ self::CART_ITEM_KEY ] = $values[ self::CART_ITEM_KEY ];
		}

		return $cart_item;
	}

	/**
	 * Set each deposit cart item's unit price to its snapshotted deposit
	 * amount, so the cart/checkout total (and the gateway charge) only
	 * reflects what's due today (spec 13 §4).
	 *
	 * Reads the deposit amount from the snapshot rather than recomputing it
	 * from the product's current price, so repeated calls within the same
	 * request (or a later page load) never compound the deposit onto an
	 * already-reduced price.
	 *
	 * @param \WC_Cart $cart Cart being totalled.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function apply_deposit_prices( $cart ) {
		foreach ( $cart->get_cart() as $cart_item ) {
			$this->apply_deposit_price_to_item( $cart_item );
		}
	}

	/**
	 * Apply a single cart item's snapshotted deposit price onto its product
	 * object. Split out from apply_deposit_prices() so it can be unit
	 * tested without a full WC_Cart.
	 *
	 * @param array $cart_item Cart item, containing a 'data' product object.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function apply_deposit_price_to_item( $cart_item ) {
		if ( ! isset( $cart_item[ self::CART_ITEM_KEY ]['deposit_amount'] ) || ! isset( $cart_item['data'] ) ) {
			return;
		}

		$cart_item['data']->set_price( $cart_item[ self::CART_ITEM_KEY ]['deposit_amount'] );
	}

	/**
	 * Add a "Due today / balance due" line to the cart/checkout item
	 * display for deposit items (spec 13 §8: totals must clearly disclose
	 * both amounts, not just an ambiguous single total).
	 *
	 * @param array $item_data Existing item data lines.
	 * @param array $cart_item Cart item being displayed.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_item_data_display( $item_data, $cart_item ) {
		if ( ! isset( $cart_item[ self::CART_ITEM_KEY ] ) ) {
			return $item_data;
		}

		$snapshot = $cart_item[ self::CART_ITEM_KEY ];

		$item_data[] = array(
			'key'   => __( 'Pre-order deposit', 'salemint-pre-order-for-woocommerce' ),
			'value' => sprintf(
				/* translators: 1: deposit amount due today, 2: full price, 3: remaining balance */
				__( 'Due today: %1$s (of %2$s - %3$s due later)', 'salemint-pre-order-for-woocommerce' ),
				wc_price( $snapshot['deposit_amount'] ),
				wc_price( $snapshot['full_price'] ),
				wc_price( $snapshot['balance_amount'] )
			),
		);

		return $item_data;
	}

	/**
	 * Add a "Pay balance" action to a parent order's row on My Account >
	 * Orders while its balance order can still be paid (spec 15 §8).
	 *
	 * @param array     $actions Existing row actions.
	 * @param \WC_Order $order   Order for this row.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_pay_balance_action( $actions, $order ) {
		$balance_order = $this->get_payable_balance_order( $order );

		if ( $balance_order ) {
			$actions['salemint_pay_balance'] = array(
				'url'  => $balance_order->get_checkout_payment_url(),
				'name' => __( 'Pay balance', 'salemint-pre-order-for-woocommerce' ),
			);
		}

		return $actions;
	}

	/**
	 * Show the deposit order's balance state on My Account > View order:
	 * the amount due with a pay link while it's due, or "paid" once
	 * collected (spec 13 §8 / spec 15 §8).
	 *
	 * @param \WC_Order $order Order being viewed.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_balance_notice( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		if ( 'collected' === $order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			printf(
				'<p class="salemint-pre-order-balance-notice">%s</p>',
				esc_html__( 'Your remaining pre-order balance has been paid.', 'salemint-pre-order-for-woocommerce' )
			);

			return;
		}

		$balance_order = $this->get_payable_balance_order( $order );

		if ( ! $balance_order ) {
			return;
		}

		printf(
			'<p class="salemint-pre-order-balance-notice">%1$s <a href="%2$s" class="button">%3$s</a></p>',
			sprintf(
				/* translators: %s: remaining balance amount */
				esc_html__( 'Your pre-order has been released. A balance of %s is due.', 'salemint-pre-order-for-woocommerce' ),
				wp_kses_post( $balance_order->get_formatted_order_total() )
			),
			esc_url( $balance_order->get_checkout_payment_url() ),
			esc_html__( 'Pay now', 'salemint-pre-order-for-woocommerce' )
		);
	}

	/**
	 * The parent order's balance order, when its balance is due and the
	 * balance order can still be paid online.
	 *
	 * @param \WC_Order $order Parent order.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|false
	 */
	protected function get_payable_balance_order( $order ) {
		if ( ! $order instanceof \WC_Order || 'due' !== $order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return false;
		}

		return Balance_Order::get_payable( $order );
	}
}
