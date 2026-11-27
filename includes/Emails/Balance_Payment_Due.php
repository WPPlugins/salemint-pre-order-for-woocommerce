<?php
/**
 * Customer notification email: sent when a deposit pre-order's remaining
 * balance becomes due for collection (spec 13).
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Balance_Order;

/**
 * Class Balance_Payment_Due
 */
class Balance_Payment_Due extends \WC_Email {

	/**
	 * Balance_Payment_Due constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_balance_payment_due';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order balance due', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the customer with a payment link when their pre-order deposit\'s remaining balance becomes due for collection (and when an admin re-sends the request).', 'salemint-pre-order-for-woocommerce' );
		$this->heading        = __( 'Your remaining pre-order balance is due', 'salemint-pre-order-for-woocommerce' );
		$this->subject        = __( '[{site_title}] Balance due for order {order_number}', 'salemint-pre-order-for-woocommerce' );
		$this->template_html  = 'emails/balance-payment-due.php';
		$this->template_plain = 'emails/plain/balance-payment-due.php';
		$this->template_base  = defined( 'SALEMINT_PREORDER_TEMPLATE_PATH' ) ? SALEMINT_PREORDER_TEMPLATE_PATH : '';

		add_action( 'salemint_preorder_balance_due', array( $this, 'trigger' ) );
		add_action( 'salemint_preorder_balance_payment_requested', array( $this, 'trigger' ) );

		parent::__construct();
	}

	/**
	 * Fire the notification for an order whose balance just became due (or
	 * whose payment request an admin is re-sending).
	 *
	 * @param \WC_Order $order Order whose balance is now due.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function trigger( $order ) {
		$this->object = $order;

		// WC_Email::get_recipient() only reads this property - it never falls back to get_default_recipient().
		$this->recipient = $this->get_default_recipient();

		if ( $this->object instanceof \WC_Order ) {
			$this->placeholders['{order_date}']   = wc_format_datetime( $this->object->get_date_created() );
			$this->placeholders['{order_number}'] = $this->object->get_order_number();
		}

		if ( ! $this->should_send() ) {
			return;
		}

		add_action( 'wp_mail_failed', array( $this, 'log_send_failure' ) );

		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

		remove_action( 'wp_mail_failed', array( $this, 'log_send_failure' ) );
	}

	/**
	 * Log a send failure to the plugin's internal log.
	 *
	 * @param \WP_Error $error Error captured by WordPress' wp_mail_failed hook.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function log_send_failure( $error ) {
		wc_get_logger()->warning(
			sprintf(
				'SaleMint Pre-Order: balance-payment-due notification failed to send for order #%d: %s',
				$this->object instanceof \WC_Order ? $this->object->get_id() : 0,
				$error instanceof \WP_Error ? $error->get_error_message() : ''
			),
			array( 'source' => 'salemint-pre-order' )
		);
	}

	/**
	 * Whether this notification should actually go out for the order
	 * currently loaded on $this->object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function should_send() {
		if ( ! $this->object instanceof \WC_Order ) {
			return false;
		}

		if ( 'due' !== $this->object->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return false;
		}

		if ( ! Balance_Order::get_payable( $this->object ) ) {
			// Nothing the customer could pay - a link-less "balance due" email isn't actionable.
			return false;
		}

		return $this->is_enabled() && (bool) $this->get_recipient();
	}

	/**
	 * Default recipient: the order's billing email.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_recipient() {
		return $this->object instanceof \WC_Order ? $this->object->get_billing_email() : '';
	}

	/**
	 * Build the HTML email body.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			$this->get_template_args( false ),
			'',
			$this->template_base
		);
	}

	/**
	 * Build the plain-text email body.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			$this->get_template_args( true ),
			'',
			$this->template_base
		);
	}

	/**
	 * Shared template variables for the html/plain templates.
	 *
	 * @param bool $plain_text Whether the plain-text template is being rendered.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_template_args( $plain_text ) {
		$balance_order = Balance_Order::get_payable( $this->object );

		return array(
			'order'         => $this->object,
			'email_heading' => $this->get_heading(),
			'balance_due'   => $balance_order ? $balance_order->get_total() : $this->object->get_meta( '_salemint_pre_order_balance_due' ),
			'pay_url'       => $balance_order ? $balance_order->get_checkout_payment_url() : '',
			'sent_to_admin' => false,
			'plain_text'    => $plain_text,
			'email'         => $this,
		);
	}
}
