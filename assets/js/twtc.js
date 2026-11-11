/* Triad Wealth Team Cards – bio popup.
 * Event delegation, so it also works for widgets re-rendered in the Elementor editor.
 */
( function () {
	'use strict';

	var opener = null;

	function open( button ) {
		var root = button.closest( '[data-twtc]' );
		var tpl = document.getElementById( button.getAttribute( 'data-twtc-open' ) );
		if ( ! root || ! tpl ) {
			return;
		}
		var dialog = root.querySelector( '.twtc__modal' );
		var content = dialog && dialog.querySelector( '.twtc__modal-content' );
		if ( ! dialog || ! content || typeof dialog.showModal !== 'function' ) {
			return;
		}

		content.replaceChildren( tpl.content.cloneNode( true ) );
		var name = content.querySelector( '.twtc__modal-name' );
		if ( name ) {
			dialog.setAttribute( 'aria-labelledby', name.id );
		}

		opener = button;
		document.documentElement.classList.add( 'twtc-lock' );
		dialog.showModal();
		dialog.scrollTop = 0;
		var close = dialog.querySelector( '[data-twtc-close]' );
		if ( close ) {
			close.focus();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var target = e.target;
		if ( ! ( target instanceof Element ) ) {
			return;
		}

		var trigger = target.closest( '[data-twtc-open]' );
		if ( trigger ) {
			e.preventDefault();
			open( trigger );
			return;
		}

		var closer = target.closest( '[data-twtc-close]' );
		if ( closer ) {
			closer.closest( 'dialog' ).close();
			return;
		}

		// Click on the backdrop (the dialog element itself, outside its content box).
		if ( target.matches( 'dialog.twtc__modal[open]' ) ) {
			var r = target.getBoundingClientRect();
			if ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) {
				target.close();
			}
		}
	} );

	document.addEventListener(
		'close',
		function ( e ) {
			if ( ! ( e.target instanceof Element ) || ! e.target.matches( 'dialog.twtc__modal' ) ) {
				return;
			}
			document.documentElement.classList.remove( 'twtc-lock' );
			if ( opener && document.contains( opener ) ) {
				opener.focus( { preventScroll: true } );
			}
			opener = null;
		},
		true
	);
} )();
