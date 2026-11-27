<?php
/**
 * Customer notification email (plain text): pre-order cancellation confirmation.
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
	esc_html__( 'This confirms that your pre-order (order #%s) has been cancelled, as you requested.', 'salemint-pre-order-for-woocommerce' ),
	esc_html( $order->get_order_number() )
);

echo "\n\n";

if ( 'refunded' === $refund_status ) {
	esc_html_e( 'Your payment has been refunded to your original payment method.', 'salemint-pre-order-for-woocommerce' );
} elseif ( 'failed' === $refund_status ) {
	esc_html_e( 'Your order is cancelled. We ran into an issue processing your refund automatically - our team has been notified and will follow up shortly.', 'salemint-pre-order-for-woocommerce' );
} elseif ( 'manual' === $refund_status ) {
	esc_html_e( 'Your order is cancelled. Your payment method can\'t be refunded automatically, so our team will process your refund manually and follow up shortly.', 'salemint-pre-order-for-woocommerce' );
}

echo "\n\n----------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
