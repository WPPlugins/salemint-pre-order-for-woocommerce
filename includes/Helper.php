<?php
/**
 * Shared helper functions.
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Shared helper functions
 */
class Helper {

	/**
	 * Check whether pre-order mode is enabled on a product or variation.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_pre_order_enabled( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		return 'yes' === $product->get_meta( '_salemint_pre_order_enabled' );
	}

	/**
	 * Valid pre-order pricing modes.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_pricing_modes() {
		return array(
			'default'             => __( 'Use default (regular price, no change)', 'salemint-pre-order-for-woocommerce' ),
			'fixed'               => __( 'Fixed price', 'salemint-pre-order-for-woocommerce' ),
			'percentage_discount' => __( 'Percentage discount', 'salemint-pre-order-for-woocommerce' ),
			'fixed_discount'      => __( 'Fixed discount', 'salemint-pre-order-for-woocommerce' ),
			'percentage_increase' => __( 'Percentage increase', 'salemint-pre-order-for-woocommerce' ),
			'fixed_increase'      => __( 'Fixed increase', 'salemint-pre-order-for-woocommerce' ),
		);
	}

	/**
	 * Resolve the pricing mode that applies to a product/variation, falling
	 * back to the global default when the product has no override (or its
	 * override is explicitly "default").
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_effective_pricing_mode( $product ) {
		$mode = $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_pricing_mode' ) : '';
		$mode = $mode ? $mode : 'default';

		if ( 'default' === $mode ) {
			$mode = get_option( 'salemint_preorder_default_pricing_mode', 'default' );
			$mode = $mode ? $mode : 'default';
		}

		return $mode;
	}

	/**
	 * Compute the pre-order adjusted price for a product/variation.
	 *
	 * Returns null when no adjustment applies (mode is "default"), when the
	 * fixed price override is unset, or when a percentage/fixed adjustment
	 * can't be computed because the product has no valid regular price -
	 * in all of these cases the caller should fall back to WC's normal price.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return float|null
	 */
	public static function get_pre_order_adjusted_price( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}

		$own_mode = $product->get_meta( '_salemint_pre_order_pricing_mode' );
		$own_mode = $own_mode ? $own_mode : 'default';

		if ( 'default' === $own_mode ) {
			$mode           = get_option( 'salemint_preorder_default_pricing_mode', 'default' );
			$fixed_price    = get_option( 'salemint_preorder_default_fixed_price', '' );
			$discount_value = get_option( 'salemint_preorder_default_discount_value', '' );
		} else {
			$mode           = $own_mode;
			$fixed_price    = $product->get_meta( '_salemint_pre_order_fixed_price' );
			$discount_value = $product->get_meta( '_salemint_pre_order_discount_value' );
		}

		$mode = $mode ? $mode : 'default';

		if ( 'default' === $mode ) {
			return null;
		}

		if ( 'fixed' === $mode ) {
			return ( '' === $fixed_price || null === $fixed_price ) ? null : max( 0, (float) $fixed_price );
		}

		$regular_price = $product->get_regular_price();

		if ( ! is_numeric( $regular_price ) || (float) $regular_price <= 0 ) {
			// Failure state: percentage/fixed adjustments need a valid regular price to work from.
			wc_get_logger()->warning(
				sprintf(
					'SaleMint Pre-Order: product #%d has pricing mode "%s" but no valid regular price; falling back to default pricing.',
					$product->get_id(),
					$mode
				),
				array( 'source' => 'salemint-pre-order' )
			);

			return null;
		}

		$regular_price  = (float) $regular_price;
		$discount_value = (float) $discount_value;

		switch ( $mode ) {
			case 'percentage_discount':
				return max( 0, $regular_price - ( $regular_price * $discount_value / 100 ) );
			case 'fixed_discount':
				return max( 0, $regular_price - $discount_value );
			case 'percentage_increase':
				return $regular_price + ( $regular_price * $discount_value / 100 );
			case 'fixed_increase':
				return $regular_price + $discount_value;
		}

		return null;
	}

	/**
	 * Get the payment mode configured on a product, falling back to
	 * "upfront" when unset or invalid. See get_payment_modes() for the
	 * full set of valid modes (spec 13 adds "deposit" alongside the
	 * upfront-only flow spec 11 originally scoped this around).
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_payment_mode( $product ) {
		$mode = $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_payment_mode' ) : '';

		return array_key_exists( $mode, self::get_payment_modes() ) ? $mode : 'upfront';
	}

	/**
	 * Whether a product is configured for deposit (partial payment) mode.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_deposit_mode( $product ) {
		return 'deposit' === self::get_payment_mode( $product );
	}

	/**
	 * Valid deposit amount types.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_deposit_types() {
		return array(
			'percentage' => __( 'Percentage of price', 'salemint-pre-order-for-woocommerce' ),
			'fixed'      => __( 'Fixed amount', 'salemint-pre-order-for-woocommerce' ),
		);
	}

	/**
	 * Get the deposit type configured on a product, falling back to
	 * "percentage" when unset or invalid.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_deposit_type( $product ) {
		$type = $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_deposit_type' ) : '';

		return array_key_exists( $type, self::get_deposit_types() ) ? $type : 'percentage';
	}

	/**
	 * Get the raw deposit value configured on a product (a percentage
	 * number or a fixed currency amount, depending on get_deposit_type()).
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_deposit_value( $product ) {
		return $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_deposit_value' ) : '';
	}

	/**
	 * Compute a deposit amount from a price and a deposit type/value, without
	 * needing a product object - kept pure so it's easy to unit test and can
	 * be reused for both product-save validation and cart/checkout pricing.
	 *
	 * A misconfigured deposit (zero/negative value, a percentage at or above
	 * 100%, or a fixed amount at or above the price) has no valid amount to
	 * compute, per spec 13 §6: "a 'deposit' that's 100%+ of price isn't a
	 * deposit... should use [upfront mode] instead."
	 *
	 * @param float|string $price Price the deposit is a portion of.
	 * @param string       $type  'percentage' or 'fixed'.
	 * @param float|string $value Percentage number or fixed currency amount.
	 *
	 * @since 1.0.0
	 *
	 * @return float|null
	 */
	public static function calculate_deposit_amount( $price, $type, $value ) {
		$price = is_numeric( $price ) ? (float) $price : 0.0;

		if ( $price <= 0 || ! is_numeric( $value ) || (float) $value <= 0 ) {
			return null;
		}

		$value = (float) $value;

		if ( 'percentage' === $type ) {
			return $value >= 100 ? null : round( $price * $value / 100, 2 );
		}

		if ( 'fixed' === $type ) {
			return $value >= $price ? null : round( $value, 2 );
		}

		return null;
	}

	/**
	 * Compute the remaining balance for a price/deposit-amount pair.
	 *
	 * @param float|string $price          Full price.
	 * @param float|null   $deposit_amount Deposit amount already computed via calculate_deposit_amount(), or null.
	 *
	 * @since 1.0.0
	 *
	 * @return float|null Null when $deposit_amount is null (no valid deposit to base a balance on).
	 */
	public static function calculate_balance_amount( $price, $deposit_amount ) {
		if ( null === $deposit_amount ) {
			return null;
		}

		return max( 0, round( ( is_numeric( $price ) ? (float) $price : 0.0 ) - (float) $deposit_amount, 2 ) );
	}

	/**
	 * Resolve the deposit amount due today for a product at a given price,
	 * using its configured deposit type/value. Returns null when the
	 * product isn't in deposit mode or its deposit config is invalid.
	 *
	 * @param \WC_Product  $product Product or variation object.
	 * @param float|string $price   Price the deposit is a portion of (the product's effective/adjusted price).
	 *
	 * @since 1.0.0
	 *
	 * @return float|null
	 */
	public static function get_pre_order_deposit_amount( $product, $price ) {
		if ( ! self::is_deposit_mode( $product ) ) {
			return null;
		}

		return self::calculate_deposit_amount( $price, self::get_deposit_type( $product ), self::get_deposit_value( $product ) );
	}

	/**
	 * Resolve the remaining balance for a product at a given price - the
	 * counterpart to get_pre_order_deposit_amount().
	 *
	 * @param \WC_Product  $product Product or variation object.
	 * @param float|string $price   Full price the deposit/balance is split from.
	 *
	 * @since 1.0.0
	 *
	 * @return float|null
	 */
	public static function get_pre_order_balance_amount( $product, $price ) {
		return self::calculate_balance_amount( $price, self::get_pre_order_deposit_amount( $product, $price ) );
	}

	/**
	 * Validate a proposed deposit configuration against a price, returning
	 * either true (valid) or a translated error message describing why it's
	 * not - used to block an invalid deposit config at product-save time
	 * (spec 13 §6 failure state).
	 *
	 * @param float|string $price Price the deposit would be a portion of.
	 * @param string       $type  'percentage' or 'fixed'.
	 * @param float|string $value Percentage number or fixed currency amount.
	 *
	 * @since 1.0.0
	 *
	 * @return true|string
	 */
	public static function validate_deposit_config( $price, $type, $value ) {
		$price = is_numeric( $price ) ? (float) $price : 0.0;

		if ( $price <= 0 ) {
			return __( 'A deposit payment mode needs a valid product price to calculate the deposit from.', 'salemint-pre-order-for-woocommerce' );
		}

		if ( ! is_numeric( $value ) || (float) $value <= 0 ) {
			return __( 'Enter a deposit amount greater than zero.', 'salemint-pre-order-for-woocommerce' );
		}

		$value = (float) $value;

		if ( 'percentage' === $type && $value >= 100 ) {
			return __( 'A percentage deposit must be less than 100%. Use the standard upfront payment mode to charge the full price.', 'salemint-pre-order-for-woocommerce' );
		}

		if ( 'fixed' === $type && $value >= $price ) {
			return __( 'A fixed deposit amount must be less than the product price. Use the standard upfront payment mode to charge the full price.', 'salemint-pre-order-for-woocommerce' );
		}

		return true;
	}

	/**
	 * End pre-order mode on a product - clears the `_salemint_pre_order_enabled`
	 * flag, records when/why it ended, clears any pending release cron event,
	 * and fires `salemint_preorder_ended` for other features (e.g. email
	 * notifications) to hook into.
	 *
	 * @param \WC_Product $product Product or variation ending pre-order mode.
	 * @param string      $reason  'scheduled' (fixed-date cron trigger) or 'manual' (admin override).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function end_pre_order( $product, $reason = 'scheduled' ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		Cron::unschedule( $product->get_id() );

		$product->update_meta_data( '_salemint_pre_order_enabled', 'no' );
		$product->update_meta_data( '_salemint_pre_order_ended_at', time() );
		$product->save();

		wc_get_logger()->info(
			sprintf(
				'SaleMint Pre-Order: pre-order ended (%s) for product #%d.',
				$reason,
				$product->get_id()
			),
			array( 'source' => 'salemint-pre-order' )
		);

		/**
		 * Fires right after a product's pre-order mode ends, whether via the
		 * scheduled release-date cron or an admin's manual override.
		 *
		 * @param \WC_Product $product Product that just exited pre-order mode.
		 * @param string      $reason  'scheduled' or 'manual'.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_ended', $product, $reason );
	}

	/**
	 * Valid pre-order availability modes.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_availability_modes() {
		$modes = array(
			'no_date' => __( 'No date (end pre-order manually)', 'salemint-pre-order-for-woocommerce' ),
			'fixed'   => __( 'Fixed date', 'salemint-pre-order-for-woocommerce' ),
		);

		/**
		 * Filters the selectable availability modes. Add-ons can register
		 * their own; the plugin treats any mode other than "fixed" as having no shared
		 * release date, so it neither shows a date or countdown nor
		 * schedules the automatic end of pre-order mode for it.
		 *
		 * @param array $modes Mode labels keyed by mode slug.
		 *
		 * @since 1.0.1
		 */
		return apply_filters( 'salemint_preorder_availability_modes', $modes );
	}

	/**
	 * Get the availability mode configured on a product/variation, falling
	 * back to "no_date" when unset or invalid.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_availability_mode( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return 'no_date';
		}

		$mode = $product->get_meta( '_salemint_pre_order_availability_mode' );

		return array_key_exists( $mode, self::get_availability_modes() ) ? $mode : 'no_date';
	}

	/**
	 * Get the configured fixed availability date/time as a site-timezone
	 * WC_DateTime, or null when the product isn't in fixed-date mode or has
	 * no date stored.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_DateTime|null
	 */
	public static function get_available_date( $product ) {
		if ( 'fixed' !== self::get_availability_mode( $product ) ) {
			return null;
		}

		$timestamp = $product->get_meta( '_salemint_pre_order_available_date' );

		if ( ! $timestamp ) {
			return null;
		}

		$date = new \WC_DateTime( '@' . $timestamp );
		$date->setTimezone( new \DateTimeZone( wc_timezone_string() ) );

		return $date;
	}

	/**
	 * The configured fixed availability date as a raw Unix timestamp (0
	 * when unset or not in fixed-date mode) - a convenience wrapper around
	 * self::get_available_date() for callers that just need the int.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function get_available_timestamp( $product ) {
		$date = self::get_available_date( $product );

		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * Get the global default pre-order button label, used when a product has
	 * no per-product override.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_default_button_label() {
		$label = get_option( 'salemint_preorder_default_button_label', '' );

		return '' !== $label ? $label : __( 'Pre-order Now', 'salemint-pre-order-for-woocommerce' );
	}

	/**
	 * Resolve the Add to Cart button label for a product/variation: its own
	 * override if set, otherwise the global default.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_button_label( $product ) {
		$label = $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_button_label' ) : '';
		$label = $label ? $label : self::get_default_button_label();

		/**
		 * Filters the resolved pre-order button label - the extension point
		 * for e.g. an Elementor dynamic tag or custom widget that renders
		 * its own Add to Cart button outside the plugin's own template hooks.
		 *
		 * @param string      $label   Resolved button label.
		 * @param \WC_Product $product Product or variation object.
		 *
		 * @since 1.0.0
		 */
		return apply_filters( 'salemint_preorder_button_label', $label, $product );
	}

	/**
	 * Get the global default pre-order availability message template, used
	 * when a product has no per-product override. Supports a `{date}`
	 * placeholder for the computed availability date.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_default_message_template() {
		$template = get_option( 'salemint_preorder_default_message_template', '' );

		return '' !== $template ? $template : __( 'Available on {date}', 'salemint-pre-order-for-woocommerce' );
	}

	/**
	 * Resolve the message template for a product/variation: its own override
	 * if set, otherwise the global default.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_message_template( $product ) {
		$template = $product instanceof \WC_Product ? $product->get_meta( '_salemint_pre_order_message_template' ) : '';

		return $template ? $template : self::get_default_message_template();
	}

	/**
	 * Valid price display style options.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_price_styles() {
		return array(
			'none'  => __( 'None (default price display)', 'salemint-pre-order-for-woocommerce' ),
			'label' => __( '"Pre-order price:" label', 'salemint-pre-order-for-woocommerce' ),
			'color' => __( 'Distinct color', 'salemint-pre-order-for-woocommerce' ),
		);
	}

	/**
	 * Get the configured global price display style, falling back to "none"
	 * when unset or invalid.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_price_style() {
		$style = get_option( 'salemint_preorder_price_style', 'none' );

		return array_key_exists( $style, self::get_price_styles() ) ? $style : 'none';
	}

	/**
	 * Build the customer-facing availability message for a product/variation,
	 * applying its resolved message template (see get_message_template())
	 * with the `{date}` placeholder replaced by the computed availability
	 * date. Unrecognized placeholder tokens are left untouched in the
	 * output rather than silently stripped, so an admin notices the mistake
	 * (spec 08 failure state) instead of seeing a confusing blank gap.
	 *
	 * When no availability date is configured, the template is bypassed
	 * entirely in favor of a generic fallback phrase - a template like
	 * "Available on {date}" has no sensible substitution otherwise.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_availability_message( $product ) {
		$date = self::get_available_date( $product );

		if ( ! $date ) {
			$message = __( 'Availability to be announced.', 'salemint-pre-order-for-woocommerce' );
		} else {
			$message = str_replace(
				'{date}',
				$date->date_i18n( wc_date_format() . ' ' . wc_time_format() ),
				self::get_message_template( $product )
			);
		}

		/**
		 * Filters the resolved pre-order availability message - the
		 * extension point for e.g. an Elementor dynamic tag or custom
		 * widget that renders its own availability message outside the
		 * plugin's own template hooks.
		 *
		 * @param string      $message Resolved availability message.
		 * @param \WC_Product $product Product or variation object.
		 *
		 * @since 1.0.0
		 */
		return apply_filters( 'salemint_preorder_availability_message', $message, $product );
	}

	/**
	 * Valid mixed-cart order-splitting strategies (spec 10).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_mixed_cart_strategies() {
		return array(
			'block'             => __( 'Block - do not allow pre-order and in-stock items in the same cart', 'salemint-pre-order-for-woocommerce' ),
			'consolidate'       => __( 'Consolidate - one order, shipped on the latest pre-order date', 'salemint-pre-order-for-woocommerce' ),
			'split_in_two'      => __( 'Split in two - one order for in-stock items, one for all pre-order items', 'salemint-pre-order-for-woocommerce' ),
			'split_per_product' => __( 'Split per pre-order product - one in-stock order plus one order per distinct pre-order product/date', 'salemint-pre-order-for-woocommerce' ),
		);
	}

	/**
	 * The store's configured mixed-cart strategy, falling back to "block"
	 * when unset, per spec 10 §3.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_mixed_cart_strategy() {
		$strategy = get_option( 'salemint_preorder_mixed_cart_strategy', 'block' );

		return array_key_exists( $strategy, self::get_mixed_cart_strategies() ) ? $strategy : 'block';
	}

	/**
	 * Split a normalized list of cart/order items into fulfillment groups
	 * per the configured mixed-cart strategy (spec 10 §4).
	 *
	 * Each input item is an associative array with keys:
	 *   - key            string   Unique identifier for the item (cart item key or order item ID).
	 *   - is_pre_order   bool     Whether the item is a pre-order item.
	 *   - product_id     int      Product (or variation) ID.
	 *   - available_date int      Unix timestamp, or 0/empty when unannounced.
	 *
	 * Returns an array of groups, each shaped as:
	 *   - type            string 'standard'|'pre_order'
	 *   - keys            array  Item keys belonging to this group.
	 *   - available_date  int    0 for standard groups, the consolidated/group date for pre-order groups.
	 *
	 * When the cart isn't actually mixed (all standard or all pre-order),
	 * a single group containing everything is returned regardless of
	 * strategy, since there is nothing to split.
	 *
	 * @param array  $items    Normalized cart/order items.
	 * @param string $strategy One of self::get_mixed_cart_strategies(), defaults to the configured strategy.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function split_cart_items( array $items, $strategy = null ) {
		$strategy = $strategy ? $strategy : self::get_mixed_cart_strategy();

		$standard_keys   = array();
		$pre_order_items = array();

		foreach ( $items as $item ) {
			if ( ! empty( $item['is_pre_order'] ) ) {
				$pre_order_items[] = $item;
			} else {
				$standard_keys[] = $item['key'];
			}
		}

		if ( ! $standard_keys || ! $pre_order_items ) {
			// Not actually mixed - everything ships together regardless of strategy.
			return array(
				array(
					'type'           => $pre_order_items ? 'pre_order' : 'standard',
					'keys'           => wp_list_pluck( $items, 'key' ),
					'available_date' => $pre_order_items ? self::get_consolidated_date( $pre_order_items ) : 0,
				),
			);
		}

		if ( 'consolidate' === $strategy ) {
			return array(
				array(
					'type'           => 'standard',
					'keys'           => array_merge( $standard_keys, wp_list_pluck( $pre_order_items, 'key' ) ),
					'available_date' => self::get_consolidated_date( $pre_order_items ),
				),
			);
		}

		if ( 'split_in_two' === $strategy ) {
			return array(
				array(
					'type'           => 'standard',
					'keys'           => $standard_keys,
					'available_date' => 0,
				),
				array(
					'type'           => 'pre_order',
					'keys'           => wp_list_pluck( $pre_order_items, 'key' ),
					'available_date' => self::get_consolidated_date( $pre_order_items ),
				),
			);
		}

		if ( 'split_per_product' === $strategy ) {
			$groups = array(
				array(
					'type'           => 'standard',
					'keys'           => $standard_keys,
					'available_date' => 0,
				),
			);

			$buckets = array();

			foreach ( $pre_order_items as $item ) {
				$bucket_id = $item['product_id'] . '|' . (int) $item['available_date'];

				if ( ! isset( $buckets[ $bucket_id ] ) ) {
					$buckets[ $bucket_id ] = array(
						'type'           => 'pre_order',
						'keys'           => array(),
						'available_date' => (int) $item['available_date'],
					);
				}

				$buckets[ $bucket_id ]['keys'][] = $item['key'];
			}

			return array_merge( $groups, array_values( $buckets ) );
		}

		// Strategy is "block" (or unrecognized): the cart shouldn't have
		// reached this point mixed, but if it did, treat it as one group.
		return array(
			array(
				'type'           => 'standard',
				'keys'           => wp_list_pluck( $items, 'key' ),
				'available_date' => self::get_consolidated_date( $pre_order_items ),
			),
		);
	}

	/**
	 * The consolidated ship date for a set of pre-order items - the
	 * *latest* availability date among them (spec 10 §4a), or 0 when any
	 * item has no announced date yet (nothing to consolidate around).
	 *
	 * @param array $pre_order_items Normalized pre-order items (see self::split_cart_items()).
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function get_consolidated_date( array $pre_order_items ) {
		$dates = wp_list_pluck( $pre_order_items, 'available_date' );
		$dates = array_map( 'intval', $dates );

		if ( ! $dates || in_array( 0, $dates, true ) ) {
			return 0;
		}

		return max( $dates );
	}

	/**
	 * Valid pre-order payment modes: "upfront" (spec 05) and "deposit"
	 * (spec 13). Add-ons can register more through the
	 * `salemint_preorder_payment_modes` filter. The gateway-restriction
	 * option keys (spec 11) are namespaced per mode so other modes can have
	 * their own restriction lists without touching this one.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_payment_modes() {
		$modes = array(
			'upfront' => __( 'Upfront (charge in full at checkout)', 'salemint-pre-order-for-woocommerce' ),
			'deposit' => __( 'Deposit (partial payment now, balance later)', 'salemint-pre-order-for-woocommerce' ),
		);

		/**
		 * Filters the selectable pre-order payment modes, so add-ons can
		 * register their own.
		 *
		 * @param array $modes Labels keyed by mode.
		 *
		 * @since 1.0.1
		 */
		return apply_filters( 'salemint_preorder_payment_modes', $modes );
	}

	/**
	 * Get the payment mode of the pre-order item(s) in a cart, or an empty
	 * string when the cart has no pre-order item. Resolves each item's own
	 * mode via get_payment_mode() (spec 13), so a deposit-mode cart item is
	 * correctly distinguished from an upfront one for gateway-restriction
	 * purposes (spec 11).
	 *
	 * @param \WC_Cart|null $cart WooCommerce cart instance.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_cart_pre_order_mode( $cart ) {
		if ( ! $cart || ! method_exists( $cart, 'get_cart' ) ) {
			return '';
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;

			if ( self::is_pre_order_enabled( $product ) ) {
				return self::get_payment_mode( $product );
			}
		}

		return '';
	}

	/**
	 * Get the admin-configured allow-list of payment gateway IDs for a
	 * pre-order payment mode (spec 11). An empty return means "not
	 * configured" - callers should treat that as "all gateways allowed",
	 * not as "no gateways allowed".
	 *
	 * @param string $mode Payment mode, see get_payment_modes().
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function get_allowed_gateways( $mode = 'upfront' ) {
		$allowed = get_option( 'salemint_preorder_allowed_gateways_' . $mode, array() );

		if ( ! is_array( $allowed ) ) {
			return array();
		}

		return array_values( array_filter( $allowed ) );
	}

	/**
	 * Get the store's currently enabled payment gateways as id => title,
	 * for use as the settings screen's multiselect options (spec 11). Not
	 * exercised in unit tests (no WooCommerce install), hence the
	 * function/method existence guards.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_available_gateway_options() {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}

		$options = array();

		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
			$options[ $id ] = $gateway->get_method_title();
		}

		return $options;
	}

	/**
	 * Check whether the countdown timer (spec 14) is enabled on a
	 * product/variation. This is only meaningful in fixed-date availability
	 * mode - see is_countdown_eligible() for the full eligibility check.
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_countdown_enabled( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		return 'yes' === $product->get_meta( '_salemint_pre_order_countdown_enabled' );
	}

	/**
	 * Check whether a product/variation is eligible to render the countdown
	 * shortcode: in pre-order mode, countdown enabled, fixed-date
	 * availability mode, and an actual future-or-past target date stored
	 * (spec 14 §3, §5 - relative-interval/no-date modes are not supported).
	 *
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_countdown_eligible( $product ) {
		if ( ! $product instanceof \WC_Product || ! self::is_pre_order_enabled( $product ) || ! self::is_countdown_enabled( $product ) ) {
			return false;
		}

		return null !== self::get_available_date( $product );
	}

	/**
	 * Build an availability message from a raw (site-timezone-agnostic, UTC)
	 * timestamp, e.g. one snapshotted onto an order line item at checkout,
	 * without needing the originating product still available/unchanged.
	 *
	 * @param int $timestamp Unix timestamp, or 0/empty when no date is known.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function format_availability_message( $timestamp ) {
		if ( ! $timestamp ) {
			return __( 'Availability to be announced.', 'salemint-pre-order-for-woocommerce' );
		}

		$date = new \WC_DateTime( '@' . $timestamp );
		$date->setTimezone( new \DateTimeZone( wc_timezone_string() ) );

		return sprintf(
			/* translators: %s: availability date/time, site timezone */
			__( 'Available on %s', 'salemint-pre-order-for-woocommerce' ),
			$date->date_i18n( wc_date_format() . ' ' . wc_time_format() )
		);
	}

	/**
	 * Whether the store-wide "allow customers to cancel their own pending
	 * pre-orders" setting (spec 12) is turned on. Opt-in, off by default.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_customer_cancellation_enabled() {
		return 'yes' === get_option( 'salemint_preorder_allow_customer_cancellation', 'no' );
	}

	/**
	 * WC order statuses that a pre-order can no longer be self-cancelled
	 * from, because it's already reached a terminal or past-release state.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get_terminal_order_statuses() {
		return array( 'cancelled', 'refunded', 'completed', 'failed', 'trash' );
	}

	/**
	 * Pre-order line items on an order (those tagged by Frontend\Order at
	 * checkout - spec 05).
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order_Item_Product[]
	 */
	public static function get_order_pre_order_items( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return array();
		}

		return array_values(
			array_filter(
				$order->get_items(),
				function ( $item ) {
					return 'yes' === $item->get_meta( '_salemint_pre_order' );
				}
			)
		);
	}

	/**
	 * Whether a pre-order line item has already been released - i.e. the
	 * fixed availability date snapshotted at checkout has passed, or (for
	 * "no date" products) the product itself has already exited pre-order
	 * mode via Helper::end_pre_order().
	 *
	 * @param \WC_Order_Item_Product $item Order line item.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_order_item_released( $item ) {
		$timestamp = $item->get_meta( '_salemint_pre_order_available_date' );

		if ( $timestamp ) {
			return (int) $timestamp <= time();
		}

		$product = $item->get_product();

		return $product instanceof \WC_Product && ! self::is_pre_order_enabled( $product );
	}

	/**
	 * Whether an order is still eligible for customer self-service
	 * cancellation (spec 12): it contains a pre-order item, hasn't already
	 * reached a terminal status, and none of its pre-order items have been
	 * released yet.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function order_is_cancellable_pre_order( $order ) {
		if ( ! $order instanceof \WC_Order || 'yes' !== $order->get_meta( '_salemint_has_pre_order' ) ) {
			return false;
		}

		if ( in_array( $order->get_status(), self::get_terminal_order_statuses(), true ) ) {
			return false;
		}

		$items = self::get_order_pre_order_items( $order );

		if ( ! $items ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( self::is_order_item_released( $item ) ) {
				return false;
			}
		}

		return true;
	}
}
