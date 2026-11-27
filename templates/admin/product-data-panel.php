<?php
/**
 * Pre-order Product Data panel.
 *
 * @package SaleMint\PreOrder\Templates
 *
 * @var \WC_Product $product Current product being edited.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="salemint_pre_order_product_data" class="panel woocommerce_options_panel">
	<div class="options_group">
		<?php
		/**
		 * Filters whether the "Enable pre-order" checkbox renders checked.
		 * Add-ons that defer activation (e.g. a scheduled start) keep it
		 * checked while activation is pending, so saving the product again
		 * doesn't cancel it.
		 *
		 * @param bool              $checked Whether pre-order mode is enabled.
		 * @param \WC_Product|false $product Product being edited.
		 *
		 * @since 1.0.0
		 */
		$salemint_enable_checked = apply_filters( 'salemint_preorder_product_enable_checkbox_checked', $product && \SaleMint\PreOrder\Helper::is_pre_order_enabled( $product ), $product );

		woocommerce_wp_checkbox(
			array(
				'id'          => 'salemint_pre_order_enabled',
				'label'       => __( 'Enable pre-order', 'salemint-pre-order-for-woocommerce' ),
				'description' => __( 'Put this product into pre-order mode, regardless of its current stock status.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'    => true,
				'value'       => $salemint_enable_checked ? 'yes' : 'no',
			)
		);

		/**
		 * Fires after the "Enable pre-order" checkbox in the product's
		 * Pre-order panel, so add-ons can render related fields in the same
		 * options group.
		 *
		 * @param \WC_Product|false $product Product being edited.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_product_options_enable', $product );
		?>
	</div>
	<div class="options_group salemint_pre_order_customization">
		<?php
		woocommerce_wp_text_input(
			array(
				'id'          => 'salemint_pre_order_button_label',
				'label'       => __( 'Button label', 'salemint-pre-order-for-woocommerce' ),
				'description' => __( 'Overrides the global default Add to Cart button label for this product. Leave blank to use the global default.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'    => true,
				'placeholder' => \SaleMint\PreOrder\Helper::get_default_button_label(),
				'value'       => $product ? $product->get_meta( '_salemint_pre_order_button_label' ) : '',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => 'salemint_pre_order_message_template',
				'label'       => __( 'Availability message', 'salemint-pre-order-for-woocommerce' ),
				/* translators: %s: {date} placeholder token */
				'description' => sprintf( __( 'Overrides the global default availability message for this product. Use %s as a placeholder for the computed availability date. Leave blank to use the global default.', 'salemint-pre-order-for-woocommerce' ), '<code>{date}</code>' ),
				'desc_tip'    => true,
				'placeholder' => \SaleMint\PreOrder\Helper::get_default_message_template(),
				'value'       => $product ? $product->get_meta( '_salemint_pre_order_message_template' ) : '',
			)
		);
		?>
	</div>
	<div class="options_group salemint_pre_order_pricing">
		<?php
		woocommerce_wp_select(
			array(
				'id'          => 'salemint_pre_order_pricing_mode',
				'label'       => __( 'Pre-order pricing', 'salemint-pre-order-for-woocommerce' ),
				'description' => __( 'How the price should change while this product is in pre-order mode.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'    => true,
				'options'     => \SaleMint\PreOrder\Helper::get_pricing_modes(),
				'value'       => $product ? $product->get_meta( '_salemint_pre_order_pricing_mode' ) : 'default',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => 'salemint_pre_order_fixed_price',
				/* translators: %s: currency symbol */
				'label'         => sprintf( __( 'Fixed pre-order price (%s)', 'salemint-pre-order-for-woocommerce' ), get_woocommerce_currency_symbol() ),
				'description'   => __( 'The exact price to charge while this product is in pre-order mode.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'      => true,
				'data_type'     => 'price',
				'wrapper_class' => 'salemint_pre_order_field-fixed',
				'value'         => $product ? $product->get_meta( '_salemint_pre_order_fixed_price' ) : '',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => 'salemint_pre_order_discount_value',
				'label'         => __( 'Discount / increase value', 'salemint-pre-order-for-woocommerce' ),
				'description'   => __( 'Percentage (e.g. 20 for 20%) or fixed amount, depending on the pricing mode selected above.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'      => true,
				'data_type'     => 'decimal',
				'wrapper_class' => 'salemint_pre_order_field-discount',
				'value'         => $product ? $product->get_meta( '_salemint_pre_order_discount_value' ) : '',
			)
		);

		/**
		 * Fires after the pricing fields in the product's Pre-order panel,
		 * so add-ons (e.g. an extra fee) can render related fields in
		 * the same options group.
		 *
		 * @param \WC_Product|false $product Product being edited.
		 *
		 * @since 1.0.1
		 */
		do_action( 'salemint_preorder_product_options_pricing', $product );
		?>
	</div>
	<div class="options_group salemint_pre_order_payment">
		<?php
		woocommerce_wp_select(
			array(
				'id'          => 'salemint_pre_order_payment_mode',
				'label'       => __( 'Payment mode', 'salemint-pre-order-for-woocommerce' ),
				'description' => __( 'Charge the full price when the order is placed, or only a deposit now with the remaining balance collected later.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'    => true,
				'options'     => \SaleMint\PreOrder\Helper::get_payment_modes(),
				'value'       => \SaleMint\PreOrder\Helper::get_payment_mode( $product ),
			)
		);

		woocommerce_wp_select(
			array(
				'id'            => 'salemint_pre_order_deposit_type',
				'label'         => __( 'Deposit type', 'salemint-pre-order-for-woocommerce' ),
				'description'   => __( 'Whether the deposit is a percentage of the price or a fixed amount.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'      => true,
				'options'       => \SaleMint\PreOrder\Helper::get_deposit_types(),
				'value'         => \SaleMint\PreOrder\Helper::get_deposit_type( $product ),
				'wrapper_class' => 'salemint_pre_order_field-deposit',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'            => 'salemint_pre_order_deposit_value',
				'label'         => __( 'Deposit value', 'salemint-pre-order-for-woocommerce' ),
				'description'   => __( 'Percentage (e.g. 20 for 20%) or fixed amount, depending on the deposit type above. Must be less than the product\'s price.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'      => true,
				'data_type'     => 'decimal',
				'wrapper_class' => 'salemint_pre_order_field-deposit',
				'value'         => \SaleMint\PreOrder\Helper::get_deposit_value( $product ),
			)
		);

		/**
		 * Fires after the payment fields in the product's Pre-order panel,
		 * so add-ons that register their own payment mode (see
		 * `salemint_preorder_payment_modes`) can render related fields or
		 * notices in the same options group.
		 *
		 * @param \WC_Product|false $product Product being edited.
		 *
		 * @since 1.0.3
		 */
		do_action( 'salemint_preorder_product_options_payment', $product );
		?>
	</div>
	<div class="options_group salemint_pre_order_availability">
		<?php
		woocommerce_wp_select(
			array(
				'id'          => 'salemint_pre_order_availability_mode',
				'label'       => __( 'Availability / release date', 'salemint-pre-order-for-woocommerce' ),
				'description' => __( 'A fixed date drives both the customer-facing message and the automatic end of pre-order mode. Choose "No date" to end pre-order mode by hand.', 'salemint-pre-order-for-woocommerce' ),
				'desc_tip'    => true,
				'options'     => \SaleMint\PreOrder\Helper::get_availability_modes(),
				'value'       => \SaleMint\PreOrder\Helper::get_availability_mode( $product ),
			)
		);

		$salemint_available_date = \SaleMint\PreOrder\Helper::get_available_date( $product );
		?>
		<p class="form-field salemint_pre_order_field-available-date">
			<label for="salemint_pre_order_available_date"><?php esc_html_e( 'Available date', 'salemint-pre-order-for-woocommerce' ); ?></label>
			<input
				type="date"
				class="short"
				id="salemint_pre_order_available_date"
				name="salemint_pre_order_available_date"
				value="<?php echo esc_attr( $salemint_available_date ? $salemint_available_date->date( 'Y-m-d' ) : '' ); ?>"
			/>
			<input
				type="time"
				class="short"
				id="salemint_pre_order_available_time"
				name="salemint_pre_order_available_time"
				value="<?php echo esc_attr( $salemint_available_date ? $salemint_available_date->date( 'H:i' ) : '' ); ?>"
			/>
		</p>
			<?php
			/**
			 * Fires after the fixed availability date field in the product's
			 * Pre-order panel, so add-ons that register their own availability
			 * mode (see `salemint_preorder_availability_modes`) can render its
			 * fields in the same options group.
			 *
			 * @param \WC_Product|false $product Product being edited.
			 *
			 * @since 1.0.1
			 */
			do_action( 'salemint_preorder_product_options_availability', $product );

			woocommerce_wp_checkbox(
				array(
					'id'            => 'salemint_pre_order_countdown_enabled',
					'label'         => __( 'Enable countdown', 'salemint-pre-order-for-woocommerce' ),
					'description'   => __( 'Show a live countdown to the availability date via the [salemint_preorder_countdown] shortcode.', 'salemint-pre-order-for-woocommerce' ),
					'desc_tip'      => true,
					'wrapper_class' => 'salemint_pre_order_field-countdown',
					'value'         => \SaleMint\PreOrder\Helper::is_countdown_enabled( $product ) ? 'yes' : 'no',
				)
			);
			?>
		<?php
		$salemint_ended_at = $product ? $product->get_meta( '_salemint_pre_order_ended_at' ) : '';
		?>
		<?php if ( $product && \SaleMint\PreOrder\Helper::is_pre_order_enabled( $product ) ) : ?>
			<p class="form-field salemint_pre_order_field-status">
				<?php if ( $salemint_available_date ) : ?>
					<?php
					printf(
						/* translators: %s: availability date/time, site timezone */
						esc_html__( 'Pre-order active until %s.', 'salemint-pre-order-for-woocommerce' ),
						esc_html( $salemint_available_date->date_i18n( wc_date_format() . ' ' . wc_time_format() ) )
					);
					?>
				<?php else : ?>
					<?php esc_html_e( 'Pre-order active. No fixed release date is set, so it must be ended manually.', 'salemint-pre-order-for-woocommerce' ); ?>
				<?php endif; ?>
				<a
					href="
					<?php
					echo esc_url(
						wp_nonce_url(
							add_query_arg(
								array(
									'action'     => 'salemint_end_pre_order',
									'product_id' => $product->get_id(),
								),
								admin_url( 'admin.php' )
							),
							'salemint_end_pre_order_' . $product->get_id()
						)
					);
					?>
							"
					class="button salemint_pre_order_end_now"
				>
					<?php esc_html_e( 'End pre-order now', 'salemint-pre-order-for-woocommerce' ); ?>
				</a>
			</p>
		<?php elseif ( $salemint_ended_at ) : ?>
			<p class="form-field salemint_pre_order_field-status">
				<?php
				printf(
					/* translators: %s: date/time pre-order ended, site timezone */
					esc_html__( 'Pre-order ended on %s.', 'salemint-pre-order-for-woocommerce' ),
					esc_html( wc_string_to_datetime( '@' . $salemint_ended_at )->date_i18n( wc_date_format() . ' ' . wc_time_format() ) )
				);
				?>
			</p>
		<?php endif; ?>
	</div>
</div>
