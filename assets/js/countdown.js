( function () {
	'use strict';

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function initCountdown( el ) {
		var target = parseInt( el.getAttribute( 'data-target' ), 10 );
		var serverTime = parseInt( el.getAttribute( 'data-server-time' ), 10 );
		var availableNowText = el.getAttribute( 'data-available-now-text' ) || '';

		var fallback = el.querySelector( '.salemint-preorder-countdown__fallback' );
		var timer = el.querySelector( '.salemint-preorder-countdown__timer' );

		if ( ! target || ! serverTime || ! timer ) {
			return;
		}

		// Anchor to server time + client-elapsed-time rather than raw
		// Date.now(), so a skewed local clock doesn't produce a wrong countdown.
		var offset = serverTime - Date.now();

		var daysEl    = el.querySelector( '.salemint-preorder-countdown__days' );
		var hoursEl   = el.querySelector( '.salemint-preorder-countdown__hours' );
		var minutesEl = el.querySelector( '.salemint-preorder-countdown__minutes' );
		var secondsEl = el.querySelector( '.salemint-preorder-countdown__seconds' );

		var interval;

		function tick() {
			var now       = Date.now() + offset;
			var remaining = Math.round( ( target - now ) / 1000 );

			if ( remaining <= 0 ) {
				timer.textContent = availableNowText;
				clearInterval( interval );

				return;
			}

			var days = Math.floor( remaining / 86400 );
			remaining -= days * 86400;

			var hours = Math.floor( remaining / 3600 );
			remaining -= hours * 3600;

			var minutes = Math.floor( remaining / 60 );
			var seconds = remaining - minutes * 60;

			if ( daysEl ) {
				daysEl.textContent = days;
			}
			if ( hoursEl ) {
				hoursEl.textContent = pad( hours );
			}
			if ( minutesEl ) {
				minutesEl.textContent = pad( minutes );
			}
			if ( secondsEl ) {
				secondsEl.textContent = pad( seconds );
			}
		}

		if ( fallback ) {
			fallback.style.display = 'none';
		}
		timer.style.display = '';

		tick();
		interval = setInterval( tick, 1000 );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var nodes = document.querySelectorAll( '.salemint-preorder-countdown' );

		for ( var i = 0; i < nodes.length; i++ ) {
			initCountdown( nodes[ i ] );
		}
	} );
} )();
