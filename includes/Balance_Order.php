<?php
/**
 * Balance orders for deposit pre-orders (spec 15): a separate, payable WC
 * order for exactly the remaining balance of a deposit pre-order, linked to
 * the original ("parent") order and paid through WooCommerce's normal
 * "Pay for order" page.
 *
 * Static helpers only - the lifecycle hooks that decide when to create one
 * and react to it being paid live in Deposit.
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Balance_Order
 */
class Balance_Order {

	/**
	 * `created_via` value set on every balance order. Anything other than
	 * "checkout" also keeps WooCommerce's hold-stock cleanup
	 * (wc_cancel_unpaid_orders) from cancelling it.
	 *
	 * @since 1.0.0
	 */
	const CREATED_VIA = 'salemint-pre-order-balance';

	/**
	 * Parent order meta key holding the balance order's ID.
	 *
	 * @since 1.0.0
	 */
	const ORDER_ID_META = '_salemint_pre_order_balance_order_id';

	/**
	 * Balance order meta key holding the parent order's ID.
	 *
	 * @since 1.0.0
	 */
	const PARENT_ID_META = '_salemint_pre_order_balance_parent_id';

	/**
	 * Balance order statuses after which it can no longer be paid and
	 * a fresh one has to be issued to collect the balance.
	 *
	 * @since 1.0.0
	 */
	const DEAD_STATUSES = array( 'cancelled', 'refunded', 'trash' );

	/**
	 * Create a balance order for a parent deposit order - one fee line per
	 * deposit line item, for the balance snapshotted onto that item at
	 * checkout (spec 13 §5), taxed like the product so the balance is taxed
	 * the same way the deposit was.
	 *
	 * Fee lines rather than product lines, so stock is never reduced twice
	 * and product quantities aren't double counted in reports.
	 *
	 * @param \WC_Order $parent_order Parent order with an outstanding balance.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|\WP_Error
	 */
	public static function create( $parent_order ) {
		if ( ! $parent_order instanceof \WC_Order ) {
			return new \WP_Error( 'salemint_invalid_order', __( 'Invalid parent order.', 'salemint-pre-order-for-woocommerce' ) );
		}

		$lines = self::get_balance_lines( $parent_order );

		if ( ! $lines ) {
			return new \WP_Error( 'salemint_no_balance', __( 'The order has no deposit items with a remaining balance.', 'salemint-pre-order-for-woocommerce' ) );
		}

		try {
			$order = wc_create_order(
				array(
					'status'      => 'pending',
					'customer_id' => $parent_order->get_customer_id(),
					'created_via' => self::CREATED_VIA,
					'parent'      => $parent_order->get_id(),
				)
			);

			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$order->set_parent_id( $parent_order->get_id() );
			$order->set_created_via( self::CREATED_VIA );
			$order->set_customer_id( $parent_order->get_customer_id() );
			$order->set_currency( $parent_order->get_currency() );
			$order->set_address( $parent_order->get_address( 'billing' ), 'billing' );
			$order->set_address( $parent_order->get_address( 'shipping' ), 'shipping' );

			foreach ( $lines as $line ) {
				$fee = new \WC_Order_Item_Fee();
				$fee->set_name( $line['name'] );
				$fee->set_amount( $line['amount'] );
				$fee->set_total( $line['amount'] );
				$fee->set_tax_class( $line['tax_class'] );
				$fee->set_tax_status( $line['tax_status'] );

				$order->add_item( $fee );
			}

			$order->update_meta_data( self::PARENT_ID_META, $parent_order->get_id() );
			$order->calculate_totals( true );
			$order->add_order_note(
				sprintf(
					/* translators: %s: parent order number */
					__( 'Pre-order balance for order #%s.', 'salemint-pre-order-for-woocommerce' ),
					$parent_order->get_order_number()
				)
			);
			$order->save();
		} catch ( \Exception $e ) {
			return new \WP_Error( 'salemint_balance_order_failed', $e->getMessage() );
		}

		/**
		 * Fires once a balance order has been created for a deposit
		 * pre-order, before it's linked to the parent.
		 *
		 * @param \WC_Order $order        The new balance order.
		 * @param \WC_Order $parent_order The parent order.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_balance_order_created', $order, $parent_order );

		return $order;
	}

	/**
	 * Fee line definitions (name / tax-exclusive amount / tax class / tax
	 * status) for each deposit line item on the parent order.
	 *
	 * @param \WC_Order $parent_order Parent order.
	 *
	 * @since 1.0.0
	 *
	 * @return array[]
	 */
	public static function get_balance_lines( $parent_order ) {
		$lines = array();

		foreach ( $parent_order->get_items() as $item ) {
			$unit_balance = (float) $item->get_meta( '_salemint_pre_order_balance_due' );

			if ( $unit_balance <= 0 ) {
				continue;
			}

			$quantity = max( 1, (int) $item->get_quantity() );
			$product  = $item->get_product();
			$taxable  = $product instanceof \WC_Product && $product->is_taxable();

			// The snapshot is in the store's price basis (incl. or excl. tax,
			// like the deposit price it was split from) - convert to the
			// tax-exclusive amount fee lines expect, so tax isn't added twice.
			$amount = $product instanceof \WC_Product
				? wc_get_price_excluding_tax(
					$product,
					array(
						'qty'   => $quantity,
						'price' => $unit_balance,
						'order' => $parent_order,
					)
				)
				: $unit_balance * $quantity;

			$lines[] = array(
				'name'       => sprintf(
					/* translators: 1: product name, 2: quantity */
					__( 'Pre-order balance: %1$s × %2$d', 'salemint-pre-order-for-woocommerce' ),
					$item->get_name(),
					$quantity
				),
				'amount'     => wc_format_decimal( $amount ),
				'tax_class'  => $taxable ? $product->get_tax_class() : '',
				'tax_status' => $taxable ? 'taxable' : 'none',
			);
		}

		return $lines;
	}

	/**
	 * The balance order currently linked to a parent order, if any.
	 *
	 * @param \WC_Order $parent_order Parent order.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|false
	 */
	public static function get( $parent_order ) {
		if ( ! $parent_order instanceof \WC_Order ) {
			return false;
		}

		$order_id = (int) $parent_order->get_meta( self::ORDER_ID_META );
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		return $order instanceof \WC_Order ? $order : false;
	}

	/**
	 * The parent order of a balance order, or false when the order isn't a
	 * balance order.
	 *
	 * @param \WC_Order $order Order to inspect.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|false
	 */
	public static function get_parent( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		$parent_id = (int) $order->get_meta( self::PARENT_ID_META );
		$parent    = $parent_id ? wc_get_order( $parent_id ) : false;

		return $parent instanceof \WC_Order ? $parent : false;
	}

	/**
	 * The parent's balance order, when it can still be paid online
	 * (pending or failed).
	 *
	 * @param \WC_Order $parent_order Parent order.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|false
	 */
	public static function get_payable( $parent_order ) {
		$order = self::get( $parent_order );

		return $order && $order->needs_payment() ? $order : false;
	}

	/**
	 * Whether a balance order is neither paid nor dead (cancelled /
	 * refunded / trashed) - i.e. still waiting on the balance.
	 *
	 * @param \WC_Order $order Balance order.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_unpaid( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		$status = $order->get_status();

		return ! in_array( $status, wc_get_is_paid_statuses(), true ) && ! in_array( $status, self::DEAD_STATUSES, true );
	}
}
