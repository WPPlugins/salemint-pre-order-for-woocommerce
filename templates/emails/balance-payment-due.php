<?php
/**
 * Customer notification email (HTML): pre-order balance now due.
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

do_action( 'woocommerce_email_header', $email_heading, $email );

?>
<p>
	<?php
	printf(
		/* translators: 1: order number, 2: remaining balance due */
		esc_html__( 'Your pre-order (order #%1$s) is now available. The remaining balance of %2$s is due - please complete your payment to proceed with fulfillment.', 'salemint-pre-order-for-woocommerce' ),
		esc_html( $order->get_order_number() ),
		wp_kses_post( wc_price( $balance_due ) )
	);
	?>
</p>

<?php if ( $pay_url ) : ?>
<p>
	<a class="button" href="<?php echo esc_url( $pay_url ); ?>"><?php esc_html_e( 'Pay your remaining balance', 'salemint-pre-order-for-woocommerce' ); ?></a>
</p>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

do_action( 'woocommerce_email_footer', $email );
