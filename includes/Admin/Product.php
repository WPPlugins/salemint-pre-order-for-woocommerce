<?php
/**
 * Product Data panel handler.
 *
 * @package SaleMint\PreOrder\Admin
 */

namespace SaleMint\PreOrder\Admin;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Cron;
use SaleMint\PreOrder\Helper;

/**
 * Class Product
 */
class Product {

	/**
	 * Product constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );

		add_action( 'woocommerce_variation_options', array( $this, 'variation_fields' ), 10, 3 );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'variation_pricing_fields' ), 10, 3 );
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'variation_customization_fields' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_fields' ), 10, 2 );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_action_salemint_end_pre_order', array( $this, 'handle_manual_end' ) );
	}

	/**
	 * Enqueue the pricing-fields toggle script on the product edit screen.
	 *
	 * @param string $hook Current admin page hook suffix.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_scripts( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_post_type() ) {
			return;
		}

		wp_enqueue_script( 'salemint-preorder-product-admin' );
	}

	/**
	 * Add the "Pre-order" tab to the Product Data panel.
	 *
	 * Simple products only — variable products get no parent-level toggle,
	 * only the per-variation override in the Variations panel.
	 *
	 * @param array $tabs Existing product data tabs.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function product_data_tab( $tabs ) {
		$tabs['salemint_pre_order'] = array(
			'label'    => __( 'Pre-order', 'salemint-pre-order-for-woocommerce' ),
			'target'   => 'salemint_pre_order_product_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 21,
		);

		return $tabs;
	}

	/**
	 * Render the "Pre-order" data panel with the "Enable pre-order" checkbox.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function product_data_panel() {
		global $post;

		$product = wc_get_product( $post->ID );

		salemint_preorder_get_template_part( 'admin/product-data-panel', '', array( 'product' => $product ) );
	}

	/**
	 * Save the "Enable pre-order" flag for a simple/variable parent product.
	 *
	 * @param int $post_id Product ID being saved.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function save_product_meta( $post_id ) {
		$product = wc_get_product( $post_id );

		if ( ! $product || $product->is_type( 'variable' ) ) {
			return;
		}

		/*
		 * Unslash and sanitize the whole request once, up front, so neither
		 * the field savers below nor add-ons hooked to the save filter ever
		 * see raw request data. Each field is further validated where saved.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified by WC_Admin_Meta_Boxes::save_product_meta_boxes() before this action fires.
		$data = wc_clean( wp_unslash( $_POST ) );

		$enabled = isset( $data['salemint_pre_order_enabled'] ) ? 'yes' : 'no';

		if ( ! $this->save_pricing_fields( $product, $data ) ) {
			return;
		}

		if ( ! $this->save_payment_fields( $product, $data ) ) {
			return;
		}

		/**
		 * Filters the "Enable pre-order" value about to be saved on a simple
		 * product, after the pricing and payment fields passed validation.
		 * Add-ons can defer activation (e.g. a scheduled start that keeps
		 * the flag "no" until its start date) or keep the previous value
		 * when their own fields fail validation. The product object still
		 * holds the previously saved flag, and meta staged on it here is saved
		 * together with Free's fields.
		 *
		 * @param string      $enabled 'yes' or 'no', from the "Enable pre-order" checkbox.
		 * @param \WC_Product $product Product being saved.
		 * @param array       $data    Sanitized request data (unslashed $_POST, run through wc_clean()).
		 *
		 * @since 1.0.0
		 */
		$enabled = 'yes' === apply_filters( 'salemint_preorder_save_product_enabled', $enabled, $product, $data ) ? 'yes' : 'no';

		$this->save_availability_fields( $product, $data, $enabled );

		$this->save_customization_fields( $product, $data );

		$product->update_meta_data( '_salemint_pre_order_enabled', $enabled );
		$product->save();
	}

	/**
	 * Validate and persist the pre-order pricing fields onto a product or
	 * variation. Shared by the parent-product save and the per-variation
	 * save so both levels support a pricing override.
	 *
	 * @param \WC_Product $product Product or variation being saved.
	 * @param array       $data    Sanitized, unslashed request data ($_POST, or the per-variation slice of it).
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the fields were valid and staged onto the product, false if the save was blocked.
	 */
	protected function save_pricing_fields( $product, $data ) {
		$mode = isset( $data['salemint_pre_order_pricing_mode'] ) ? wc_clean( $data['salemint_pre_order_pricing_mode'] ) : 'default';

		if ( ! array_key_exists( $mode, Helper::get_pricing_modes() ) ) {
			$mode = 'default';
		}

		$discount_value = isset( $data['salemint_pre_order_discount_value'] ) ? wc_format_decimal( $data['salemint_pre_order_discount_value'] ) : '';

		// A >100% discount would produce a negative price; increases have no such ceiling.
		if ( 'percentage_discount' === $mode && '' !== $discount_value && (float) $discount_value > 100 ) {
			\WC_Admin_Meta_Boxes::add_error(
				__( 'Pre-order percentage discount can\'t be more than 100%.', 'salemint-pre-order-for-woocommerce' )
			);

			return false;
		}

		$fixed_price = isset( $data['salemint_pre_order_fixed_price'] ) ? wc_format_decimal( $data['salemint_pre_order_fixed_price'] ) : '';

		$product->update_meta_data( '_salemint_pre_order_pricing_mode', $mode );
		$product->update_meta_data( '_salemint_pre_order_fixed_price', $fixed_price );
		$product->update_meta_data( '_salemint_pre_order_discount_value', $discount_value );

		return true;
	}

	/**
	 * Validate and persist the pre-order payment mode / deposit fields onto
	 * a product (spec 13). Deposit config is product-level only - unlike
	 * pricing/customization, it has no per-variation override.
	 *
	 * The deposit is validated against the product's *effective* price
	 * (its pre-order adjusted price if one is configured, otherwise its
	 * regular price), since that's what a percentage/fixed deposit is
	 * actually a portion of.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @param array       $data    Sanitized, unslashed request data ($_POST).
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the fields were valid and staged onto the product, false if the save was blocked.
	 */
	protected function save_payment_fields( $product, $data ) {
		$mode = isset( $data['salemint_pre_order_payment_mode'] ) ? wc_clean( $data['salemint_pre_order_payment_mode'] ) : 'upfront';

		if ( ! array_key_exists( $mode, Helper::get_payment_modes() ) ) {
			$mode = 'upfront';
		}

		/**
		 * Filters the payment mode about to be saved on a product, so
		 * add-ons can refuse a mode they registered when it can't work yet
		 * (e.g. a required gateway is inactive) by returning another one,
		 * typically the product's current mode. An unknown return value
		 * falls back to "upfront".
		 *
		 * @param string      $mode    Submitted payment mode, see Helper::get_payment_modes().
		 * @param \WC_Product $product Product being saved, still holding its current mode.
		 * @param array       $data    Sanitized, unslashed request data.
		 *
		 * @since 1.0.3
		 */
		$mode = apply_filters( 'salemint_preorder_save_payment_mode', $mode, $product, $data );

		if ( ! array_key_exists( $mode, Helper::get_payment_modes() ) ) {
			$mode = 'upfront';
		}

		$type = isset( $data['salemint_pre_order_deposit_type'] ) ? wc_clean( $data['salemint_pre_order_deposit_type'] ) : 'percentage';

		if ( ! array_key_exists( $type, Helper::get_deposit_types() ) ) {
			$type = 'percentage';
		}

		$value = isset( $data['salemint_pre_order_deposit_value'] ) ? wc_format_decimal( $data['salemint_pre_order_deposit_value'] ) : '';

		if ( 'deposit' === $mode ) {
			$price = Helper::get_pre_order_adjusted_price( $product );
			$price = null !== $price ? $price : $product->get_regular_price();

			$error = Helper::validate_deposit_config( $price, $type, $value );

			if ( true !== $error ) {
				\WC_Admin_Meta_Boxes::add_error( $error );

				return false;
			}
		}

		$product->update_meta_data( '_salemint_pre_order_payment_mode', $mode );
		$product->update_meta_data( '_salemint_pre_order_deposit_type', $type );
		$product->update_meta_data( '_salemint_pre_order_deposit_value', $value );

		return true;
	}

	/**
	 * Validate and persist the pre-order availability/release-date fields
	 * onto a product. A fixed date already in the past at save time gets a
	 * non-blocking validation warning - the admin may be doing an intentional
	 * retroactive/manual correction, so the save proceeds either way.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @param array       $data    Sanitized, unslashed request data ($_POST).
	 * @param string      $enabled 'yes'/'no' - whether pre-order is enabled on this save, so the auto-end cron event is only scheduled while pre-order mode is actually on.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function save_availability_fields( $product, $data, $enabled = 'no' ) {
		$mode = isset( $data['salemint_pre_order_availability_mode'] ) ? wc_clean( $data['salemint_pre_order_availability_mode'] ) : 'no_date';

		if ( ! array_key_exists( $mode, Helper::get_availability_modes() ) ) {
			$mode = 'no_date';
		}

		$timestamp = '';

		if ( 'fixed' === $mode ) {
			$date_str = isset( $data['salemint_pre_order_available_date'] ) ? sanitize_text_field( $data['salemint_pre_order_available_date'] ) : '';
			$time_str = isset( $data['salemint_pre_order_available_time'] ) ? sanitize_text_field( $data['salemint_pre_order_available_time'] ) : '';

			if ( $date_str ) {
				$datetime = wc_string_to_datetime( trim( $date_str . ' ' . $time_str ) );

				if ( $datetime ) {
					$timestamp = $datetime->getTimestamp();

					if ( $timestamp < time() ) {
						\WC_Admin_Meta_Boxes::add_error(
							__( 'The pre-order availability date is in the past. It won\'t trigger the automatic end of pre-order mode; update it if this was a mistake.', 'salemint-pre-order-for-woocommerce' )
						);
					}
				}
			}
		}

		$product->update_meta_data( '_salemint_pre_order_availability_mode', $mode );
		$product->update_meta_data( '_salemint_pre_order_available_date', $timestamp );

		// Countdown (spec 14) only makes sense in fixed-date mode - clear the flag otherwise so it can't linger enabled against a mode that has no target date.
		$countdown_enabled = 'fixed' === $mode && isset( $data['salemint_pre_order_countdown_enabled'] ) ? 'yes' : 'no';
		$product->update_meta_data( '_salemint_pre_order_countdown_enabled', $countdown_enabled );

		if ( 'yes' === $enabled && $timestamp && $timestamp > time() ) {
			Cron::schedule( $product->get_id(), $timestamp );
		} else {
			Cron::unschedule( $product->get_id() );
		}
	}

	/**
	 * Validate and persist the pre-order button label / message template
	 * overrides onto a product or variation (spec 08). Shared by the
	 * parent-product save and the per-variation save. An empty value clears
	 * the override so the product falls back to the global default.
	 *
	 * @param \WC_Product $product Product or variation being saved.
	 * @param array       $data    Sanitized, unslashed request data ($_POST, or the per-variation slice of it).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function save_customization_fields( $product, $data ) {
		$label    = isset( $data['salemint_pre_order_button_label'] ) ? sanitize_text_field( $data['salemint_pre_order_button_label'] ) : '';
		$template = isset( $data['salemint_pre_order_message_template'] ) ? sanitize_text_field( $data['salemint_pre_order_message_template'] ) : '';

		$product->update_meta_data( '_salemint_pre_order_button_label', $label );
		$product->update_meta_data( '_salemint_pre_order_message_template', $template );
	}

	/**
	 * Manually end pre-order mode from the "End pre-order now" button in the
	 * Product Data panel - for products with no fixed date, or to override a
	 * scheduled release early. Unschedules any pending release cron event so
	 * it can't fire again later.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_manual_end() {
		$product_id = $this->end_pre_order_from_request();

		wp_safe_redirect(
			add_query_arg(
				array(
					'post'   => $product_id,
					'action' => 'edit',
				),
				admin_url( 'post.php' )
			)
		);
		exit;
	}

	/**
	 * Validate the manual-end request and end pre-order mode on the
	 * targeted product. Split out from handle_manual_end() so the
	 * request-handling logic can be unit tested without the redirect/exit
	 * that must accompany it on the real admin-action request.
	 *
	 * @since 1.0.0
	 *
	 * @return int The targeted product ID.
	 */
	protected function end_pre_order_from_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended - Verified below via check_admin_referer().
		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;

		check_admin_referer( 'salemint_end_pre_order_' . $product_id );

		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			wp_die( esc_html__( 'You are not allowed to end pre-order mode for this product.', 'salemint-pre-order-for-woocommerce' ) );
		}

		$product = wc_get_product( $product_id );

		if ( $product && Helper::is_pre_order_enabled( $product ) ) {
			Helper::end_pre_order( $product, 'manual' );
		}

		return $product_id;
	}

	/**
	 * Render the per-variation "Enable pre-order" override.
	 *
	 * Hooked to `woocommerce_variation_options` so it renders in the same
	 * checkbox row as core's Enabled/Downloadable/Virtual/Manage stock?
	 * checkboxes, immediately after "Manage stock?".
	 *
	 * @param int      $loop           Variation loop index.
	 * @param array    $variation_data Variation meta data.
	 * @param \WP_Post $variation      Variation post object.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function variation_fields( $loop, $variation_data, $variation ) {
		$variation_product = wc_get_product( $variation->ID );
		$checked           = $variation_product && Helper::is_pre_order_enabled( $variation_product );
		?>
		<label>
			<input
				type="checkbox"
				class="checkbox"
				name="variable_salemint_pre_order_enabled[<?php echo esc_attr( $loop ); ?>]"
				<?php checked( $checked, true ); ?>
			/>
			<?php esc_html_e( 'Enable pre-order', 'salemint-pre-order-for-woocommerce' ); ?>
		</label>
		<?php
	}

	/**
	 * Render the per-variation pre-order pricing override fields.
	 *
	 * Hooked to `woocommerce_variation_options_pricing` so the fields render
	 * alongside core's regular/sale price fields for the variation.
	 *
	 * @param int      $loop           Variation loop index.
	 * @param array    $variation_data Variation meta data.
	 * @param \WP_Post $variation      Variation post object.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function variation_pricing_fields( $loop, $variation_data, $variation ) {
		$variation_product = wc_get_product( $variation->ID );

		woocommerce_wp_select(
			array(
				'id'            => "variable_salemint_pre_order_pricing_mode{$loop}",
				'name'          => "variable_salemint_pre_order_pricing_mode[{$loop}]",
				'label'         => __( 'Pre-order pricing', 'salemint-pre-order-for-woocommerce' ),
				'options'       => Helper::get_pricing_modes(),
				'value'         => $variation_product ? $variation_product->get_meta( '_salemint_pre_order_pricing_mode' ) : 'default',
				'wrapper_class' => 'form-row form-row-full',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => "variable_salemint_pre_order_fixed_price{$loop}",
				'name'          => "variable_salemint_pre_order_fixed_price[{$loop}]",
				'label'         => __( 'Fixed pre-order price', 'salemint-pre-order-for-woocommerce' ),
				'data_type'     => 'price',
				'value'         => $variation_product ? $variation_product->get_meta( '_salemint_pre_order_fixed_price' ) : '',
				'wrapper_class' => 'form-row form-row-first',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => "variable_salemint_pre_order_discount_value{$loop}",
				'name'          => "variable_salemint_pre_order_discount_value[{$loop}]",
				'label'         => __( 'Discount / increase value', 'salemint-pre-order-for-woocommerce' ),
				'data_type'     => 'decimal',
				'value'         => $variation_product ? $variation_product->get_meta( '_salemint_pre_order_discount_value' ) : '',
				'wrapper_class' => 'form-row form-row-last',
			)
		);
	}

	/**
	 * Render the per-variation button label / message template overrides
	 * (spec 08 edge case: variable product message/label at per-variation
	 * level). Hooked to `woocommerce_product_after_variable_attributes` so
	 * the fields render in the variation's own fieldset.
	 *
	 * @param int      $loop           Variation loop index.
	 * @param array    $variation_data Variation meta data.
	 * @param \WP_Post $variation      Variation post object.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function variation_customization_fields( $loop, $variation_data, $variation ) {
		$variation_product = wc_get_product( $variation->ID );
		?>
		<p class="form-row form-row-full">
			<label for="variable_salemint_pre_order_button_label<?php echo esc_attr( $loop ); ?>"><?php esc_html_e( 'Pre-order button label', 'salemint-pre-order-for-woocommerce' ); ?></label>
			<input
				type="text"
				id="variable_salemint_pre_order_button_label<?php echo esc_attr( $loop ); ?>"
				name="variable_salemint_pre_order_button_label[<?php echo esc_attr( $loop ); ?>]"
				value="<?php echo esc_attr( $variation_product ? $variation_product->get_meta( '_salemint_pre_order_button_label' ) : '' ); ?>"
				placeholder="<?php echo esc_attr( Helper::get_default_button_label() ); ?>"
			/>
		</p>
		<p class="form-row form-row-full">
			<label for="variable_salemint_pre_order_message_template<?php echo esc_attr( $loop ); ?>"><?php esc_html_e( 'Pre-order availability message', 'salemint-pre-order-for-woocommerce' ); ?></label>
			<input
				type="text"
				id="variable_salemint_pre_order_message_template<?php echo esc_attr( $loop ); ?>"
				name="variable_salemint_pre_order_message_template[<?php echo esc_attr( $loop ); ?>]"
				value="<?php echo esc_attr( $variation_product ? $variation_product->get_meta( '_salemint_pre_order_message_template' ) : '' ); ?>"
				placeholder="<?php echo esc_attr( Helper::get_default_message_template() ); ?>"
			/>
		</p>
		<?php
	}

	/**
	 * Save the per-variation "Enable pre-order" override.
	 *
	 * @param int $variation_id Variation ID being saved.
	 * @param int $i            Variation loop index.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function save_variation_fields( $variation_id, $i ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified before WC_AJAX::save_variations() fires this action.
		$enabled = isset( $_POST['variable_salemint_pre_order_enabled'][ $i ] ) ? 'yes' : 'no';

		$variation = wc_get_product( $variation_id );

		if ( ! $variation ) {
			return;
		}

		$pricing_data = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified before WC_AJAX::save_variations() fires this action.
			'salemint_pre_order_pricing_mode'   => isset( $_POST['variable_salemint_pre_order_pricing_mode'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_salemint_pre_order_pricing_mode'][ $i ] ) ) : '',
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'salemint_pre_order_fixed_price'    => isset( $_POST['variable_salemint_pre_order_fixed_price'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_salemint_pre_order_fixed_price'][ $i ] ) ) : '',
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'salemint_pre_order_discount_value' => isset( $_POST['variable_salemint_pre_order_discount_value'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_salemint_pre_order_discount_value'][ $i ] ) ) : '',
		);

		if ( ! $this->save_pricing_fields( $variation, $pricing_data ) ) {
			return;
		}

		$customization_data = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified before WC_AJAX::save_variations() fires this action.
			'salemint_pre_order_button_label'     => isset( $_POST['variable_salemint_pre_order_button_label'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_salemint_pre_order_button_label'][ $i ] ) ) : '',
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			'salemint_pre_order_message_template' => isset( $_POST['variable_salemint_pre_order_message_template'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_salemint_pre_order_message_template'][ $i ] ) ) : '',
		);

		$this->save_customization_fields( $variation, $customization_data );

		/**
		 * Filters the "Enable pre-order" value about to be saved on a
		 * variation, after its pricing fields passed validation. The
		 * per-variation counterpart of `salemint_preorder_save_product_enabled`:
		 * add-ons can keep the flag off or keep the previous value when their
		 * own fields fail validation. Meta staged on the variation here is
		 * saved together with Free's fields.
		 *
		 * @param string      $enabled   'yes' or 'no', from the variation's "Enable pre-order" checkbox.
		 * @param \WC_Product $variation Variation being saved.
		 * @param int         $i         Variation loop index in the submitted form.
		 *
		 * @since 1.0.1
		 */
		$enabled = 'yes' === apply_filters( 'salemint_preorder_save_variation_enabled', $enabled, $variation, $i ) ? 'yes' : 'no';

		$variation->update_meta_data( '_salemint_pre_order_enabled', $enabled );
		$variation->save();
	}
}
