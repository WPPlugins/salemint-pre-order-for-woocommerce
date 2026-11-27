<?php
/**
 * Customer self-service pre-order cancellation from My Account (spec 12).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Cancellation
 */
class Cancellation {

	/**
	 * Query var used for the "Cancel pre-order" link/button, and the nonce
	 * action it's signed with.
	 *
	 * @since 1.0.0
	 */
	const REQUEST_KEY = 'salemint_cancel_pre_order';

	/**
	 * Nonce action for the cancellation request.
	 *
	 * @since 1.0.0
	 */
	const NONCE_ACTION = 'salemint-cancel-pre-order';

	/**
	 * Cancellation constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_order_action' ), 10, 2 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_order_view_button' ) );
		add_action( 'template_redirect', array( $this, 'maybe_handle_request' ) );
	}

	/**
	 * Add a "Cancel pre-order" action/link to an eligible order row on the
	 * My Account > Orders list.
	 *
	 * @param array     $actions Existing row actions.
	 * @param \WC_Order $order   Order for this row.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_order_action( $actions, $order ) {
		if ( ! $this->is_eligible_for_current_user( $order ) ) {
			return $actions;
		}

		$actions['salemint_cancel_pre_order'] = array(
			'url'  => $this->get_cancel_url( $order ),
			'name' => __( 'Cancel pre-order', 'salemint-pre-order-for-woocommerce' ),
		);

		return $actions;
	}

	/**
	 * Render the "Cancel pre-order" button on the single order view (My
	 * Account > Orders > View), for orders not already covered by the
	 * orders-list action above.
	 *
	 * @param \WC_Order $order Order being viewed.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_order_view_button( $order ) {
		if ( ! $this->is_eligible_for_current_user( $order ) ) {
			return;
		}

		printf(
			'<a href="%1$s" class="button salemint-cancel-pre-order" onclick="return confirm(\'%2$s\');">%3$s</a>',
			esc_url( $this->get_cancel_url( $order ) ),
			esc_js( __( 'Are you sure you want to cancel your pre-order? This cannot be undone.', 'salemint-pre-order-for-woocommerce' ) ),
			esc_html__( 'Cancel pre-order', 'salemint-pre-order-for-woocommerce' )
		);
	}

	/**
	 * Whether the "Cancel pre-order" control should be shown for this order
	 * to the currently logged-in customer: setting enabled, order still
	 * cancellable, and the order belongs to them.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function is_eligible_for_current_user( $order ) {
		if ( ! Helper::is_customer_cancellation_enabled() ) {
			return false;
		}

		if ( ! $this->current_user_owns_order( $order ) ) {
			return false;
		}

		return Helper::order_is_cancellable_pre_order( $order );
	}

	/**
	 * Whether the order belongs to the currently logged-in customer.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function current_user_owns_order( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		$user_id = get_current_user_id();

		return $user_id && (int) $order->get_customer_id() === (int) $user_id;
	}

	/**
	 * Build the nonced cancellation URL for an order.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	protected function get_cancel_url( $order ) {
		return wp_nonce_url(
			add_query_arg( self::REQUEST_KEY, $order->get_id(), wc_get_endpoint_url( 'view-order', $order->get_id(), wc_get_page_permalink( 'myaccount' ) ) ),
			self::NONCE_ACTION
		);
	}

	/**
	 * Handle an incoming "Cancel pre-order" request, hooked to
	 * `template_redirect` so it runs early on any frontend page load.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_handle_request() {
		if ( empty( $_GET[ self::REQUEST_KEY ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		check_admin_referer( self::NONCE_ACTION );

		$order_id = absint( wp_unslash( $_GET[ self::REQUEST_KEY ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof \WC_Order || ! $this->current_user_owns_order( $order ) ) {
			wc_add_notice( __( 'That pre-order could not be found.', 'salemint-pre-order-for-woocommerce' ), 'error' );

			return;
		}

		if ( $this->process_cancellation( $order ) ) {
			wc_add_notice( __( 'Your pre-order has been cancelled.', 'salemint-pre-order-for-woocommerce' ) );
		} else {
			wc_add_notice( __( 'This pre-order can no longer be cancelled - it may have already been released or cancelled.', 'salemint-pre-order-for-woocommerce' ), 'error' );
		}

		wp_safe_redirect( wc_get_endpoint_url( 'view-order', $order->get_id(), wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	/**
	 * Cancel a pre-order on the customer's behalf: refunds an already-paid
	 * (upfront, spec 05) order automatically, then transitions the order to
	 * "cancelled" and notifies admin.
	 *
	 * Re-checks eligibility itself (rather than trusting a caller's earlier
	 * check) so that a race against e.g. the release-date cron (spec 04) or
	 * an admin-initiated cancellation resolves to exactly one outcome:
	 * whichever completes first wins, the second call finds the order no
	 * longer cancellable and exits without acting.
	 *
	 * @param \WC_Order $order Order to cancel.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the order was cancelled, false if it was no longer eligible.
	 */
	public function process_cancellation( $order ) {
		if ( ! Helper::order_is_cancellable_pre_order( $order ) ) {
			return false;
		}

		$refund_status = 'not_applicable';

		if ( $order->is_paid() && ! $this->gateway_can_refund( $order ) ) {
			// Spec 12 §5: the gateway can't refund programmatically (e.g. cheque,
			// bank transfer, cash on delivery) - flag the order for a manual
			// refund instead of recording a refund no money moved for.
			$refund_status = 'manual';
			$order->add_order_note(
				sprintf(
					/* translators: %s: payment method title */
					__( 'Pre-order cancelled by customer. Refund needed - manual action required: %s can\'t refund automatically.', 'salemint-pre-order-for-woocommerce' ),
					$order->get_payment_method_title() ? $order->get_payment_method_title() : __( 'the payment method', 'salemint-pre-order-for-woocommerce' )
				)
			);
		} elseif ( $order->is_paid() ) {
			// refund_payment => true sends the refund through the gateway, so the
			// money actually goes back - without it WC only records the refund.
			// If the gateway call fails, WC deletes the refund and returns a WP_Error.
			$refund = wc_create_refund(
				array(
					'order_id'       => $order->get_id(),
					'amount'         => $order->get_total(),
					'reason'         => __( 'Customer self-service pre-order cancellation', 'salemint-pre-order-for-woocommerce' ),
					'refund_payment' => true,
				)
			);

			if ( $refund instanceof \WC_Order_Refund ) {
				$refund_status = 'refunded';
				$order->add_order_note( __( 'Pre-order cancelled by customer. Refund processed automatically.', 'salemint-pre-order-for-woocommerce' ) );
			} else {
				$refund_status = 'failed';
				$order->add_order_note( __( 'Pre-order cancelled by customer, but the automatic refund failed - retry needed.', 'salemint-pre-order-for-woocommerce' ) );

				wc_get_logger()->warning(
					sprintf(
						'SaleMint Pre-Order: automatic refund failed for customer-cancelled order #%d: %s',
						$order->get_id(),
						$refund instanceof \WP_Error ? $refund->get_error_message() : 'unknown error'
					),
					array( 'source' => 'salemint-pre-order' )
				);
			}
		} else {
			$order->add_order_note( __( 'Pre-order cancelled by customer. No charge had been made, so no refund is needed.', 'salemint-pre-order-for-woocommerce' ) );
		}

		$order->update_meta_data( '_salemint_pre_order_cancelled_by', 'customer' );
		$order->update_meta_data( '_salemint_pre_order_refund_status', $refund_status );
		$order->update_status( 'cancelled' );

		/**
		 * Fires right after a customer self-cancels their pre-order.
		 *
		 * @param \WC_Order $order         The now-cancelled order.
		 * @param string    $refund_status 'refunded', 'failed', 'manual' (gateway can't refund automatically), or 'not_applicable'.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_customer_cancelled', $order, $refund_status );

		return true;
	}

	/**
	 * Whether the order's payment gateway can refund it programmatically.
	 *
	 * @param \WC_Order $order Order to refund.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function gateway_can_refund( $order ) {
		$gateway = wc_get_payment_gateway_by_order( $order );

		return $gateway && $gateway->can_refund_order( $order );
	}
}
