<?php
/**
 * Customer notification email (plain text): pre-order balance now due.
 *
 * @package SaleMint\PreOrder\Templates\Emails
 *
 * @var \WC_Order $order
 * @var string    $email_heading
 * @var mixed     $balance_due
 * @var string    $pay_url
 * @var bool      $sent_to_admin
 * @var bool      $plain_text
 * @var \WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

printf(
	/* translators: 1: order number, 2: remaining balance due */
	esc_html__( 'Your pre-order (order #%1$s) is now available. The remaining balance of %2$s is due - please complete your payment to proceed with fulfillment.', 'salemint-pre-order-for-woocommerce' ),
	esc_html( $order->get_order_number() ),
	esc_html( wp_strip_all_tags( wc_price( $balance_due ) ) )
);

if ( $pay_url ) {
	echo "\n\n" . esc_html__( 'Pay your remaining balance:', 'salemint-pre-order-for-woocommerce' ) . ' ' . esc_url( $pay_url );
}

echo "\n\n----------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
