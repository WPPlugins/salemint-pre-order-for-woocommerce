<?php
/**
 * "Pre-order available" customer email (spec 07).
 *
 * @package SaleMint\PreOrder\Emails
 */

namespace SaleMint\PreOrder\Emails;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WC_Email' ) ) {
	return;
}

/**
 * Class Preorder_Available_Email
 */
class Preorder_Available_Email extends \WC_Email {

	/**
	 * Released product/variation being announced by the current trigger().
	 *
	 * @var \WC_Product|false|null
	 */
	public $product;

	/**
	 * Constructor - sets email properties and wires the trigger hook.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id             = 'salemint_preorder_available';
		$this->customer_email = true;
		$this->title          = __( 'Pre-order available', 'salemint-pre-order-for-woocommerce' );
		$this->description    = __( 'Sent to the customer when a product they pre-ordered becomes available.', 'salemint-pre-order-for-woocommerce' );

		$this->template_html  = 'emails/preorder-available.php';
		$this->template_plain = 'emails/plain/preorder-available.php';
		$this->template_base  = SALEMINT_PREORDER_TEMPLATE_PATH;

		$this->placeholders = array(
			'{order_date}'   => '',
			'{order_number}' => '',
			'{product_name}' => '',
		);

		add_action( 'salemint_preorder_available_notification', array( $this, 'trigger' ), 10, 3 );

		parent::__construct();
	}

	/**
	 * Trigger the sending of this email.
	 *
	 * @param int             $order_id   Order ID.
	 * @param \WC_Order|false $order      Order object, when already available to the caller.
	 * @param \WC_Product|int $product    Released product (or its ID).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function trigger( $order_id, $order = false, $product = null ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! is_a( $product, 'WC_Product' ) ) {
			$product = $product ? wc_get_product( $product ) : false;
		}

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $this->object->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $this->object->get_date_created() );
			$this->placeholders['{order_number}'] = $this->object->get_order_number();
			$this->placeholders['{product_name}'] = $product ? $product->get_name() : '';
		}

		$this->product = $product;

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
		return __( 'Your pre-order from {site_title} is now available', 'salemint-pre-order-for-woocommerce' );
	}

	/**
	 * Default email heading.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Your pre-order is now available', 'salemint-pre-order-for-woocommerce' );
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
				'product'            => $this->product,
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
				'product'            => $this->product,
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
		return __( 'Thanks again for your patience!', 'salemint-pre-order-for-woocommerce' );
	}
}
