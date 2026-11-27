<?php
/**
 * Customer notification email: sent when a customer's order containing a
 * deposit pre-order is placed, confirming what was charged today and what
 * remains due later (spec 13).
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deposit_Confirmed
 */
class Deposit_Confirmed extends \WC_Email {

	/**
	 * Deposit_Confirmed constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_deposit_confirmed';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order deposit confirmed', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the customer when their order containing a deposit pre-order is placed.', 'salemint-pre-order-for-woocommerce' );
		$this->heading        = __( 'Your pre-order deposit is confirmed', 'salemint-pre-order-for-woocommerce' );
		$this->subject        = __( '[{site_title}] Deposit confirmed for order {order_number}', 'salemint-pre-order-for-woocommerce' );
		$this->template_html  = 'emails/deposit-confirmed.php';
		$this->template_plain = 'emails/plain/deposit-confirmed.php';
		$this->template_base  = defined( 'SALEMINT_PREORDER_TEMPLATE_PATH' ) ? SALEMINT_PREORDER_TEMPLATE_PATH : '';

		add_action( 'woocommerce_checkout_order_processed', array( $this, 'trigger' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'trigger' ) );

		parent::__construct();
	}

	/**
	 * Fire the notification for an order, once it's confirmed to contain a
	 * deposit-paid pre-order item.
	 *
	 * @param int|\WC_Order  $order_id    Order ID (classic checkout) or order object (block checkout).
	 * @param array          $posted_data Posted checkout data (unused).
	 * @param \WC_Order|null $order       Order object, when already available to the caller.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function trigger( $order_id, $posted_data = array(), $order = null ) {
		$this->object = $order instanceof \WC_Order ? $order : ( $order_id ? wc_get_order( $order_id ) : false );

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
				'SaleMint Pre-Order: deposit-confirmed notification failed to send for order #%d: %s',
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

		if ( '' === $this->object->get_meta( '_salemint_pre_order_deposit_paid' ) ) {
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
		return array(
			'order'          => $this->object,
			'email_heading'  => $this->get_heading(),
			'deposit_amount' => $this->object->get_meta( '_salemint_pre_order_deposit_paid' ),
			'balance_due'    => $this->object->get_meta( '_salemint_pre_order_balance_due' ),
			'sent_to_admin'  => false,
			'plain_text'     => $plain_text,
			'email'          => $this,
		);
	}
}
