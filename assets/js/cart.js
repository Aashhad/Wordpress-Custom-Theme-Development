/**
 * Dotshoes cart UI on top of WooCommerce.
 *  - [data-product] cards / product page: size buttons + [data-add-to-cart]
 *    → WooCommerce AJAX "add_to_cart" (with zx_size).
 *  - Slide-out drawer: qty − / + and remove → "zx_update_qty" (inc/cart.php).
 *  - WooCommerce returns HTML "fragments" (badge, drawer) that we swap in.
 */
( function () {
	'use strict';

	var CFG = window.DotCartConfig || {};

	function $( sel, root ) { return ( root || document ).querySelector( sel ); }
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }
	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function endpoint( name ) { return ( CFG.wcAjax || '' ).replace( '%%endpoint%%', name ); }

	function post( name, fields ) {
		var body = new FormData();
		Object.keys( fields ).forEach( function ( k ) { body.append( k, fields[ k ] ); } );
		return fetch( endpoint( name ), { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } );
	}

	/* Swap in WooCommerce fragments (selector → new HTML). */
	function applyFragments( fragments ) {
		if ( ! fragments ) { return; }
		Object.keys( fragments ).forEach( function ( selector ) {
			$$( selector ).forEach( function ( el ) {
				var wrap = document.createElement( 'div' );
				wrap.innerHTML = fragments[ selector ];
				if ( wrap.firstElementChild ) { el.replaceWith( wrap.firstElementChild ); }
			} );
		} );
		// Tell WooCommerce's own scripts (cart page, checkout) to refresh too.
		if ( window.jQuery ) {
			window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
			if ( $( 'form.woocommerce-cart-form' ) ) { window.jQuery( document.body ).trigger( 'wc_update_cart' ); }
			if ( $( 'form.checkout' ) ) { window.jQuery( document.body ).trigger( 'update_checkout' ); }
		}
	}

	/* ---------------- drawer ---------------- */
	var drawer  = $( '#cart-drawer' );
	var overlay = $( '.cart-overlay' );
	var lastFocus;

	function openDrawer() {
		if ( ! drawer ) { return; }
		lastFocus = document.activeElement;
		overlay.hidden = false;
		document.documentElement.classList.add( 'cart-open' );
		drawer.setAttribute( 'aria-hidden', 'false' );
		setTimeout( function () { drawer.focus(); }, 50 );
	}
	function closeDrawer() {
		if ( ! drawer ) { return; }
		document.documentElement.classList.remove( 'cart-open' );
		drawer.setAttribute( 'aria-hidden', 'true' );
		setTimeout( function () { overlay.hidden = true; }, 300 );
		if ( lastFocus && lastFocus.focus ) { lastFocus.focus(); }
	}
	window.DotCart = { open: openDrawer, close: closeDrawer };

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && document.documentElement.classList.contains( 'cart-open' ) ) { closeDrawer(); }
	} );

	/* qty / remove inside the drawer */
	function updateQty( row, qty ) {
		row.classList.add( 'is-busy' );
		post( 'zx_update_qty', { key: row.getAttribute( 'data-key' ), qty: qty } )
			.then( function ( res ) { applyFragments( res && res.fragments ); } )
			.catch( function () { row.classList.remove( 'is-busy' ); } );
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-cart-open]' ) ) { e.preventDefault(); openDrawer(); return; }
		if ( e.target.closest( '[data-cart-close]' ) ) { e.preventDefault(); closeDrawer(); return; }

		var row = e.target.closest( '.zx-mini-cart .cart-item' );
		if ( row ) {
			var qty = parseInt( ( $( '.cart-qty span', row ) || {} ).textContent, 10 ) || 1;
			if ( e.target.closest( '[data-qty-inc]' ) ) { updateQty( row, Math.min( 20, qty + 1 ) ); }
			if ( e.target.closest( '[data-qty-dec]' ) ) { updateQty( row, qty - 1 ); }
			if ( e.target.closest( '[data-remove]' ) ) { updateQty( row, 0 ); }
		}
	} );

	/* ---------------- toast ---------------- */
	var toastTimer;
	function toast( title, size, image, isError ) {
		var t = $( '[data-cart-toast]' );
		if ( ! t ) { return; }
		t.classList.toggle( 'is-error', !! isError );
		t.innerHTML = isError
			? '<div><strong>Could not add to cart</strong><span>' + esc( title ) + '</span></div>'
			: ( image ? '<img src="' + esc( image ) + '" alt="">' : '' ) +
			  '<div><strong>Added to cart</strong><span>' + esc( title ) + ( size ? ' · Size ' + esc( size ) : '' ) + '</span></div>' +
			  '<button type="button" data-cart-open>View cart</button>';
		t.classList.add( 'is-visible' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () { t.classList.remove( 'is-visible' ); }, 4000 );
	}

	/* ---------------- size buttons + add to cart ---------------- */
	document.addEventListener( 'click', function ( e ) {
		var size = e.target.closest( '[data-product] .sizes button' );
		if ( size ) {
			$$( 'button', size.parentNode ).forEach( function ( b ) {
				b.classList.remove( 'selected' );
				b.setAttribute( 'aria-pressed', 'false' );
			} );
			size.classList.add( 'selected' );
			size.setAttribute( 'aria-pressed', 'true' );
			var msg = $( '.size-error', size.closest( '[data-product]' ) );
			if ( msg ) { msg.hidden = true; }
			return;
		}

		var btn = e.target.closest( '[data-add-to-cart]' );
		if ( ! btn || btn.disabled ) { return; }
		var p        = btn.closest( '[data-product]' );
		var sizesBox = $( '.sizes', p );
		var chosen   = $( '.sizes button.selected', p );

		if ( sizesBox && ! chosen ) {
			var err = $( '.size-error', p );
			if ( ! err ) {
				err = document.createElement( 'p' );
				err.className = 'size-error';
				err.setAttribute( 'role', 'alert' );
				sizesBox.parentNode.insertBefore( err, sizesBox.nextSibling );
			}
			err.textContent = 'Please choose a size first.';
			err.hidden = false;
			sizesBox.classList.remove( 'shake' );
			void sizesBox.offsetWidth;
			sizesBox.classList.add( 'shake' );
			return;
		}

		var qtyInput = $( '[data-qty]', p );
		var qty      = qtyInput ? Math.max( 1, Math.min( 20, parseInt( qtyInput.value, 10 ) || 1 ) ) : 1;
		var sizeVal  = chosen ? chosen.textContent.trim() : '';
		var title    = p.getAttribute( 'data-title' );
		var buyNow   = btn.hasAttribute( 'data-buy-now' );
		var label    = btn.innerHTML;

		btn.disabled = true;
		btn.classList.add( 'is-loading' );

		post( 'add_to_cart', { product_id: p.getAttribute( 'data-id' ), quantity: qty, zx_size: sizeVal } )
			.then( function ( res ) {
				if ( ! res || res.error ) {
					toast( 'Please try again, or open the product page.', '', '', true );
					return;
				}
				applyFragments( res.fragments );
				if ( buyNow && CFG.checkoutUrl ) {
					window.location.href = CFG.checkoutUrl;
					return;
				}
				toast( title, sizeVal, p.getAttribute( 'data-image' ) );
				btn.classList.add( 'is-added' );
				btn.innerHTML = '✓ Added';
				setTimeout( function () { btn.classList.remove( 'is-added' ); btn.innerHTML = label; }, 1500 );
			} )
			.catch( function () { toast( 'Network error. Please try again.', '', '', true ); } )
			.then( function () {
				btn.disabled = false;
				btn.classList.remove( 'is-loading' );
			} );
	} );
} )();
