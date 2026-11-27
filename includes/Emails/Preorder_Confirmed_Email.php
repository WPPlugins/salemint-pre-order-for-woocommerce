<?php
/**
 * "Pre-order confirmed" customer email (spec 07).
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WC_Email' ) ) {
	return;
}

/**
 * Class Preorder_Confirmed_Email
 */
class Preorder_Confirmed_Email extends \WC_Email {

	/**
	 * Constructor - sets email properties and wires the trigger hook.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_preorder_confirmed';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order confirmed', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the customer when they place an order containing a pre-order item.', 'salemint-pre-order-for-woocommerce' );

		$this->template_html  = 'emails/preorder-confirmed.php';
		$this->template_plain = 'emails/plain/preorder-confirmed.php';
		$this->template_base  = SALEMINT_PREORDER_TEMPLATE_PATH;

		$this->placeholders = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);

		add_action( 'salemint_preorder_confirmed_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	/**
	 * Trigger the sending of this email.
	 *
	 * @param int             $order_id Order ID.
	 * @param \WC_Order|false $order    Order object, when already available to the caller.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $this->object->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $this->object->get_date_created() );
			$this->placeholders['{order_number}'] = $this->object->get_order_number();
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
	}

	/**
	 * Default email subject.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Your pre-order with {site_title} is confirmed', 'salemint-pre-order-for-woocommerce' );
	}

	/**
	 * Default email heading.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your pre-order is confirmed', 'salemint-pre-order-for-woocommerce' );
	}

	/**
	 * Build the HTML email content.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => false,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Build the plain-text email content.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Default additional content shown below the main email body.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return __( 'We will email you again once your pre-order item becomes available.', 'salemint-pre-order-for-woocommerce' );
	}
}
