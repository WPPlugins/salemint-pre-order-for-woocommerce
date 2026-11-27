<?php
/**
 * Customer notification email (plain text): deposit pre-order confirmed.
 *
 * @package SaleMint\PreOrder\Templates\Emails
 *
 * @var \WC_Order $order
 * @var string    $email_heading
 * @var mixed     $deposit_amount
 * @var mixed     $balance_due
 * @var bool      $sent_to_admin
 * @var bool      $plain_text
 * @var \WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

printf(
	/* translators: 1: order number, 2: deposit amount charged today, 3: remaining balance */
	esc_html__( 'Thanks for your pre-order (order #%1$s). We\'ve charged your deposit of %2$s today. The remaining balance of %3$s will be collected once your order becomes available.', 'salemint-pre-order-for-woocommerce' ),
	esc_html( $order->get_order_number() ),
	esc_html( wp_strip_all_tags( wc_price( $deposit_amount ) ) ),
	esc_html( wp_strip_all_tags( wc_price( $balance_due ) ) )
);

echo "\n\n----------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
