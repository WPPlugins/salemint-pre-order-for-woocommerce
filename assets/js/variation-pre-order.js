( function ( $ ) {
  'use strict';

  function getMessageElement( $form ) {
    var $message = $form.siblings( '.salemint-pre-order-availability' );

    if ( ! $message.length ) {
      $message = $( '<p class="salemint-pre-order-availability"></p>' ).insertBefore( $form );
    }

    return $message;
  }

  $( document ).on( 'found_variation', 'form.variations_form', function ( event, variation ) {
    var $form = $( this );
    var $button = $form.find( '.single_add_to_cart_button' );
    var $message = getMessageElement( $form );

    if ( undefined === $button.data( 'salemintDefaultText' ) ) {
      $button.data( 'salemintDefaultText', $button.text() );
    }

    if ( undefined === $message.data( 'salemintDefaultMessage' ) ) {
      $message.data( 'salemintDefaultMessage', $message.text() );
    }

    if ( variation.is_pre_order ) {
      $button.text( variation.salemint_button_text || salemintPreOrder.buttonText );
      $message.text( variation.salemint_availability_message || '' ).show();
    } else {
      $button.text( $button.data( 'salemintDefaultText' ) );
      $message.text( $message.data( 'salemintDefaultMessage' ) || '' );
      $message.toggle( '' !== $message.text() );
    }
  } );

  $( document ).on( 'reset_data', 'form.variations_form', function () {
    var $form = $( this );
    var $button = $form.find( '.single_add_to_cart_button' );
    var $message = getMessageElement( $form );

    if ( undefined !== $button.data( 'salemintDefaultText' ) ) {
      $button.text( $button.data( 'salemintDefaultText' ) );
    }

    if ( undefined !== $message.data( 'salemintDefaultMessage' ) ) {
      $message.text( $message.data( 'salemintDefaultMessage' ) );
      $message.toggle( '' !== $message.text() );
    }
  } );
} )( jQuery );
