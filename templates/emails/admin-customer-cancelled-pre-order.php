<?php
/**
 * Admin notification email (HTML): customer self-cancelled a pre-order.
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

do_action( 'woocommerce_email_header', $email_heading, $email );

?>
<p>
	<?php
	printf(
		/* translators: %s: order number */
		esc_html__( 'A customer just cancelled their own pre-order (order #%s) from My Account.', 'salemint-pre-order-for-woocommerce' ),
		esc_html( $order->get_order_number() )
	);
	?>
</p>

<?php if ( 'refunded' === $refund_status ) : ?>
	<p><?php esc_html_e( 'The order had already been charged upfront and has been refunded automatically.', 'salemint-pre-order-for-woocommerce' ); ?></p>
<?php elseif ( 'failed' === $refund_status ) : ?>
	<p><strong><?php esc_html_e( 'The order had already been charged upfront, but the automatic refund failed. Please process the refund manually.', 'salemint-pre-order-for-woocommerce' ); ?></strong></p>
<?php elseif ( 'manual' === $refund_status ) : ?>
	<p><strong><?php esc_html_e( 'The order had already been charged upfront, but its payment method can\'t refund automatically. Please refund the customer manually.', 'salemint-pre-order-for-woocommerce' ); ?></strong></p>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

do_action( 'woocommerce_email_footer', $email );
