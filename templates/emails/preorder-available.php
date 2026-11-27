<?php
/**
 * Pre-order available email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/salemint-pre-order-for-woocommerce/emails/preorder-available.php.
 *
 * @package SaleMint\PreOrder\Templates\Emails
 */

defined( 'ABSPATH' ) || exit;

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<p>
<?php
if ( $order && ! empty( $order->get_billing_first_name() ) ) {
	/* translators: %s: Customer first name */
	printf( esc_html__( 'Hi %s,', 'salemint-pre-order-for-woocommerce' ), esc_html( $order->get_billing_first_name() ) );
} else {
	esc_html_e( 'Hi,', 'salemint-pre-order-for-woocommerce' );
}
?>
</p>
<p>
<?php
if ( $product ) {
	/* translators: %s: product name */
	printf( esc_html__( 'Good news - %s is now available!', 'salemint-pre-order-for-woocommerce' ), esc_html( $product->get_name() ) );
} else {
	esc_html_e( 'Good news - your pre-order item is now available!', 'salemint-pre-order-for-woocommerce' );
}
?>
</p>

<?php
/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
