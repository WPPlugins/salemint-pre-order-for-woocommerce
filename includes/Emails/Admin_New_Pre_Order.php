<?php
/**
 * Admin notification email: sent when a customer places an order containing
 * a pre-order product (spec 06).
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin_New_Pre_Order
 */
class Admin_New_Pre_Order extends \WC_Email {

	/**
	 * Admin_New_Pre_Order constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_admin_new_pre_order';
		$this->customer_email = false;
		$this->title          = __( 'New pre-order', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the store admin whenever a customer places an order containing a pre-order product.', 'salemint-pre-order-for-woocommerce' );
		$this->heading        = __( 'New pre-order received', 'salemint-pre-order-for-woocommerce' );
		$this->subject        = __( '[{site_title}] New pre-order ({order_number})', 'salemint-pre-order-for-woocommerce' );
		$this->template_html  = 'emails/admin-new-pre-order.php';
		$this->template_plain = 'emails/plain/admin-new-pre-order.php';
		$this->template_base  = defined( 'SALEMINT_PREORDER_TEMPLATE_PATH' ) ? SALEMINT_PREORDER_TEMPLATE_PATH : '';

		add_action( 'woocommerce_checkout_order_processed', array( $this, 'trigger' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'trigger' ) );

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	/**
	 * Fire the notification for an order, once it's confirmed to contain
	 * at least one pre-order line item.
	 *
	 * Hooked to `woocommerce_checkout_order_processed`, which fires right
	 * after checkout creates (and saves) the order - after
	 * Frontend\Order::tag_order() has already persisted the
	 * `_salemint_has_pre_order` meta this method checks for.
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

		if ( $this->object instanceof \WC_Order ) {
			$this->placeholders['{order_date}']   = wc_format_datetime( $this->object->get_date_created() );
			$this->placeholders['{order_number}'] = $this->object->get_order_number();
		}

		if ( ! $this->should_send() ) {
			return;
		}

		// Scope the wp_mail_failed listener to this exact send() call, so a
		// failure gets attributed to (and logged against) this order/email.
		add_action( 'wp_mail_failed', array( $this, 'log_send_failure' ) );

		$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );

		remove_action( 'wp_mail_failed', array( $this, 'log_send_failure' ) );
	}

	/**
	 * Log a send failure to the plugin's internal log (WooCommerce > Status
	 * > Logs) so a silently failing `wp_mail()` is still diagnosable -
	 * failure never blocks the underlying order, which has already been
	 * created by this point.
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
				'SaleMint Pre-Order: admin new-pre-order notification failed to send for order #%d: %s',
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
			// Failure state: order was deleted/unavailable before the email could be built.
			return false;
		}

		if ( 'yes' !== $this->object->get_meta( '_salemint_has_pre_order' ) ) {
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
			'email_heading' => $this->get_heading(),
			'sent_to_admin' => true,
			'plain_text'    => $plain_text,
			'email'         => $this,
		);
	}
}
