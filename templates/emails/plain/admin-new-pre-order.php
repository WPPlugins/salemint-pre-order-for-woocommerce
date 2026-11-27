<?php
/**
 * Admin notification email (plain text): new pre-order purchase.
 *
 * @package SaleMint\PreOrder\Templates\Emails
 *
 * @var \WC_Order $order
 * @var string    $email_heading
 * @var bool      $sent_to_admin
 * @var bool      $plain_text
 * @var \WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

printf(
	/* translators: %s: order number */
	esc_html__( 'A customer just placed a pre-order (order #%s). One or more items on this order won\'t ship until they become available.', 'salemint-pre-order-for-woocommerce' ),
	esc_html( $order->get_order_number() )
);

echo "\n\n----------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------\n\n";

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
