<?php
/**
 * Pre-order available email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/salemint-pre-order-for-woocommerce/emails/plain/preorder-available.php.
 *
 * @package SaleMint\PreOrder\Templates\Emails\Plain
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

if ( $order && ! empty( $order->get_billing_first_name() ) ) {
	/* translators: %s: Customer first name */
	echo sprintf( esc_html__( 'Hi %s,', 'salemint-pre-order-for-woocommerce' ), esc_html( $order->get_billing_first_name() ) ) . "\n\n";
} else {
	echo esc_html__( 'Hi,', 'salemint-pre-order-for-woocommerce' ) . "\n\n";
}

if ( $product ) {
	/* translators: %s: product name */
	echo sprintf( esc_html__( 'Good news - %s is now available!', 'salemint-pre-order-for-woocommerce' ), esc_html( $product->get_name() ) ) . "\n\n";
} else {
	echo esc_html__( 'Good news - your pre-order item is now available!', 'salemint-pre-order-for-woocommerce' ) . "\n\n";
}

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------------------------------------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo "\n----------------------------------------\n\n";
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
}

echo "\n\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
