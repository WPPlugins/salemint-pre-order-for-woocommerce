( function( $ ) {
	'use strict';

	function salemint_toggle_pricing_fields() {
		var mode = $( '#salemint_pre_order_pricing_mode' ).val();

		$( '.salemint_pre_order_field-fixed' ).toggle( 'fixed' === mode );
		$( '.salemint_pre_order_field-discount' ).toggle( -1 !== [ 'percentage_discount', 'fixed_discount', 'percentage_increase', 'fixed_increase' ].indexOf( mode ) );
	}

	function salemint_toggle_availability_fields() {
		var mode = $( '#salemint_pre_order_availability_mode' ).val();

		$( '.salemint_pre_order_field-available-date' ).toggle( 'fixed' === mode );
		$( '.salemint_pre_order_field-countdown' ).toggle( 'fixed' === mode );
	}

	$( document ).on( 'change', '#salemint_pre_order_pricing_mode', salemint_toggle_pricing_fields );
	$( document ).on( 'change', '#salemint_pre_order_availability_mode', salemint_toggle_availability_fields );
	$( document ).ready( function() {
		salemint_toggle_pricing_fields();
		salemint_toggle_availability_fields();
	} );
} )( jQuery );
