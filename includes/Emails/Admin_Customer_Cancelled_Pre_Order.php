<?php
/**
 * Admin notification email: sent when a customer self-cancels their own
 * pre-order (spec 12), extending spec 06's admin notification set.
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin_Customer_Cancelled_Pre_Order
 */
class Admin_Customer_Cancelled_Pre_Order extends \WC_Email {

	/**
	 * Refund status for the order currently loaded on $this->object:
	 * 'refunded', 'failed', 'manual', or 'not_applicable'.
	 *
	 * @var string
	 *
	 * @since 1.0.0
	 */
	protected $refund_status = 'not_applicable';

	/**
	 * Admin_Customer_Cancelled_Pre_Order constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_admin_customer_cancelled_pre_order';
		$this->customer_email = false;
		$this->title          = __( 'Pre-order cancelled by customer', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the store admin whenever a customer cancels their own pending pre-order.', 'salemint-pre-order-for-woocommerce' );
		$this->heading        = __( 'Pre-order cancelled by customer', 'salemint-pre-order-for-woocommerce' );
		$this->subject        = __( '[{site_title}] Pre-order cancelled by customer ({order_number})', 'salemint-pre-order-for-woocommerce' );
		$this->template_html  = 'emails/admin-customer-cancelled-pre-order.php';
		$this->template_plain = 'emails/plain/admin-customer-cancelled-pre-order.php';
		$this->template_base  = defined( 'SALEMINT_PREORDER_TEMPLATE_PATH' ) ? SALEMINT_PREORDER_TEMPLATE_PATH : '';

		add_action( 'salemint_preorder_customer_cancelled', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	/**
	 * Fire the notification for a customer-cancelled order.
	 *
	 * @param \WC_Order $order         The now-cancelled order.
	 * @param string    $refund_status 'refunded', 'failed', 'manual', or 'not_applicable'.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function trigger( $order, $refund_status = 'not_applicable' ) {
		$this->object        = $order instanceof \WC_Order ? $order : false;
		$this->refund_status = $refund_status;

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
				'SaleMint Pre-Order: admin customer-cancellation notification failed to send for order #%d: %s',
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

		return $this->is_enabled() && (bool) $this->get_recipient();
	}

	/**
	 * Default recipient: the store's admin email, unless overridden in this
	 * email's settings.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_recipient() {
		return get_option( 'admin_email' );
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
			'order'         => $this->object,
			'refund_status' => $this->refund_status,
			'email_heading' => $this->get_heading(),
			'sent_to_admin' => true,
			'plain_text'    => $plain_text,
			'email'         => $this,
		);
	}
}
