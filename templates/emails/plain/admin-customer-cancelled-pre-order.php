<?php
/**
 * Admin notification email (plain text): customer self-cancelled a pre-order.
 *
 * @package SaleMint\PreOrder\Templates\Emails
 *
 * @var \WC_Order $order
 * @var string    $refund_status
 * @var string    $email_heading
 * @var bool      $sent_to_admin
 * @var bool      $plain_text
 * @var \WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

printf(
	/* translators: %s: order number */
	esc_html__( 'A customer just cancelled their own pre-order (order #%s) from My Account.', 'salemint-pre-order-for-woocommerce' ),
	esc_html( $order->get_order_number() )
);

echo "\n\n";

if ( 'refunded' === $refund_status ) {
	esc_html_e( 'The order had already been charged upfront and has been refunded automatically.', 'salemint-pre-order-for-woocommerce' );
} elseif ( 'failed' === $refund_status ) {
	esc_html_e( 'The order had already been charged upfront, but the automatic refund failed. Please process the refund manually.', 'salemint-pre-order-for-woocommerce' );
} elseif ( 'manual' === $refund_status ) {
	esc_html_e( 'The order had already been charged upfront, but its payment method can\'t refund automatically. Please refund the customer manually.', 'salemint-pre-order-for-woocommerce' );
}

echo "\n\n----------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
