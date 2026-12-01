/* Zaltyx — scroll reveal animations (styles: assets/css/animations.css) */
( function () {
	var groups = [
		[ '.card, .products .product-card, .plan-card, .widget, .tax-box, .footer-col', '' ],
		[ '.section-head, .fp-card, .why-list li, .plan-mini, .shop-filters', '' ],
		[ '.style-tile, .why-media, .plans-band-text', 'zx-from-left' ],
		[ '.why-text', 'zx-from-right' ],
		[ '.about-content .wp-block-column, .about-checklist li, .services-intro, .plan-table, .services-note', '' ],
		[ '.about-content h2, .services-content h2, .related h2, .page-title, .post-terms, .empty-state', '' ],
		[ '.stats, .calc-box, .contact-map, .error-container, .entry-thumb', 'zx-zoom' ],
		[ '.feature, .location-info, .contact-info', 'zx-from-left' ],
		[ '.location-map, .contact-form', 'zx-from-right' ]
	];

	var items = [];
	groups.forEach( function ( group ) {
		document.querySelectorAll( group[0] ).forEach( function ( el ) {
			if ( el.classList.contains( 'zx-reveal' ) ) {
				return;
			}
			el.classList.add( 'zx-reveal' );
			if ( group[1] ) {
				el.classList.add( group[1] );
			}
			// Stagger siblings: 0s, .1s, .2s, .3s …
			var index = Array.prototype.indexOf.call( el.parentNode.children, el );
			el.style.setProperty( '--zx-delay', ( index % 4 ) * 0.1 + 's' );
			items.push( el );
		} );
	} );

	if ( ! ( 'IntersectionObserver' in window ) ) {
		items.forEach( function ( el ) { el.classList.add( 'is-visible' ); } );
		return;
	}

	var observer = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				entry.target.classList.add( 'is-visible' );
				observer.unobserve( entry.target );
			}
		} );
	}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' } );

	items.forEach( function ( el ) { observer.observe( el ); } );
} )();

/* Zaltyx — mobile menu toggle */
( function () {
	var header = document.querySelector( '.site-header' );
	var toggle = header && header.querySelector( '.menu-toggle' );
	if ( ! toggle ) {
		return;
	}

	function setOpen( open ) {
		header.classList.toggle( 'menu-open', open );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	toggle.addEventListener( 'click', function () {
		setOpen( ! header.classList.contains( 'menu-open' ) );
	} );

	// Close on Escape, and when resizing back to desktop.
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			setOpen( false );
		}
	} );
	window.addEventListener( 'resize', function () {
		if ( window.innerWidth > 900 ) {
			setOpen( false );
		}
	} );
} )();
