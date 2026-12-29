/**
 * Opens the restaurant menu on top of the page.
 *
 * Nothing is requested from elpizzero until the visitor presses a button. Without this script, or in an old browser,
 * the button is a normal link that opens the menu in a new tab.
 */
( function () {
	'use strict';

	var texts = window.elpizzeroTexts || {};
	var WAIT = 10000; // Time to wait for the menu before offering the link.
	var dialog, closeButton, status, timer;
	var frames = {};
	var current = null;

	function build() {
		dialog = document.createElement( 'dialog' );
		dialog.className = 'elpizzero-window';

		closeButton = document.createElement( 'button' );
		closeButton.type = 'button';
		closeButton.className = 'elpizzero-close';
		closeButton.setAttribute( 'aria-label', texts.close || 'Close' );
		closeButton.textContent = '×';
		closeButton.addEventListener( 'click', close );

		status = document.createElement( 'p' );
		status.className = 'elpizzero-status';
		status.setAttribute( 'role', 'status' );

		dialog.appendChild( closeButton );
		dialog.appendChild( status );
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				close();
			}
		} );
		dialog.addEventListener( 'close', closed );
		document.body.appendChild( dialog );
	}

	function close() {
		dialog.close();
	}

	function closed() {
		window.clearTimeout( timer );
		document.documentElement.classList.remove( 'elpizzero-open' );
		// The order stays as it was; a reservation, or a menu that never answered, starts again.
		if ( current && ( 'reserve' === current.action || ! current.ready ) ) {
			current.frame.remove();
			delete frames[ current.action ];
		}
		current = null;
	}

	function ready( item ) {
		item.ready = true;
		if ( item === current ) {
			window.clearTimeout( timer );
			status.hidden = true;
		}
	}

	function offerLink( href ) {
		var link = document.createElement( 'a' );
		link.href = href;
		link.target = '_blank';
		link.rel = 'noopener';
		link.textContent = texts.fallback || 'Open the menu in a new tab';
		status.textContent = '';
		status.appendChild( link );
		status.hidden = false;
	}

	function open( button ) {
		var action = button.getAttribute( 'data-elpizzero-action' );
		var src = button.getAttribute( 'data-elpizzero-src' );
		var item, key;

		if ( ! dialog ) {
			build();
		}
		item = frames[ action ];
		if ( ! item ) {
			item = { action: action, ready: false, frame: document.createElement( 'iframe' ), origin: new URL( src ).origin };
			item.frame.title = button.textContent;
			item.frame.allow = 'payment; geolocation';
			item.frame.src = src;
			frames[ action ] = item;
			dialog.appendChild( item.frame );
		}
		for ( key in frames ) {
			frames[ key ].frame.hidden = frames[ key ] !== item;
		}

		current = item;
		closeButton.hidden = false;
		dialog.setAttribute( 'aria-label', button.textContent );
		status.textContent = texts.loading || '';
		status.hidden = item.ready;
		if ( ! item.ready ) {
			timer = window.setTimeout( offerLink, WAIT, button.href );
		}
		document.documentElement.classList.add( 'elpizzero-open' );
		dialog.showModal();
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-elpizzero-src]' ) : null;
		// Leave "open in a new tab" shortcuts alone.
		if ( ! button || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		if ( ! window.HTMLDialogElement || ! window.HTMLDialogElement.prototype.showModal ) {
			return;
		}
		event.preventDefault();
		open( button );
	} );

	// The menu says when it is ready, when to close and when it shows its own close button.
	window.addEventListener( 'message', function ( event ) {
		var data = event.data;
		var item = null;
		var key;
		for ( key in frames ) {
			if ( event.source === frames[ key ].frame.contentWindow && event.origin === frames[ key ].origin ) {
				item = frames[ key ];
			}
		}
		if ( ! item || ! data || 'object' !== typeof data || 'pide-aqui' !== data.elp ) {
			return;
		}
		ready( item );
		if ( item !== current ) {
			return;
		}
		if ( 'cerrar' === data.accion ) {
			close();
		} else if ( 'ficha' === data.accion ) {
			closeButton.hidden = true === data.abierta;
		}
	} );
}() );
