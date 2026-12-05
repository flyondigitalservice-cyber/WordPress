/**
 * Maison Aurelle — core interactions (no dependencies).
 *
 * Dialogs & drawers, mega menu, mobile submenus, announcement rotator,
 * header states, scroll reveal fallback, product rails, legal table of contents.
 */
( () => {
	'use strict';

	const doc = document;
	const root = doc.documentElement;
	const i18n = ( window.maisonAurelle && window.maisonAurelle.i18n ) || {};
	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/* ------------------------------------------------------------------
	 * Dialogs (search, mobile menu, cart drawer, filters, lightbox)
	 * ------------------------------------------------------------------ */
	const dialogIds = {
		'mobile-menu': 'ma-mobile-menu',
		search: 'ma-search',
		cart: 'ma-cart-drawer',
		filters: 'ma-filters',
	};

	const syncLock = () => {
		const anyOpen = doc.querySelector( 'dialog[open]:not([data-closing])' );
		doc.body.classList.toggle( 'ma-locked', !! anyOpen );
	};

	const setExpanded = ( dialog, value ) => {
		doc.querySelectorAll( `[aria-controls="${ dialog.id }"]` ).forEach( ( el ) => {
			if ( el.hasAttribute( 'aria-expanded' ) ) {
				el.setAttribute( 'aria-expanded', value ? 'true' : 'false' );
			}
		} );
	};

	const openDialog = ( dialog ) => {
		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return false;
		}
		if ( dialog.open ) {
			dialog.removeAttribute( 'data-closing' );
			return true;
		}
		// Close any other open modal first so only one sheet is on screen.
		doc.querySelectorAll( 'dialog[open]' ).forEach( ( other ) => other !== dialog && other.close() );
		dialog.removeAttribute( 'data-closing' );
		dialog.showModal();
		setExpanded( dialog, true );
		syncLock();
		dialog.dispatchEvent( new CustomEvent( 'ma:open' ) );
		return true;
	};

	/**
	 * Animate out, then close. The [data-closing] attribute moves the dialog back
	 * to its resting styles while it is still open, so the exit transition also
	 * plays in browsers without discrete display/overlay transitions.
	 */
	const closeDialog = ( dialog ) => {
		if ( ! dialog || ! dialog.open || dialog.hasAttribute( 'data-closing' ) ) {
			return;
		}
		dialog.setAttribute( 'data-closing', '' );
		setExpanded( dialog, false );
		syncLock();

		const finish = () => {
			if ( dialog.hasAttribute( 'data-closing' ) ) {
				dialog.close();
				dialog.removeAttribute( 'data-closing' );
				syncLock();
			}
		};
		const animations = dialog.getAnimations ? dialog.getAnimations( { subtree: true } ) : [];
		if ( ! animations.length || reducedMotion.matches ) {
			finish();
			return;
		}
		Promise.race( [
			Promise.allSettled( animations.map( ( a ) => a.finished ) ),
			new Promise( ( resolve ) => setTimeout( resolve, 700 ) ),
		] ).then( finish );
	};

	window.maisonAurelleDialogs = { open: openDialog, close: closeDialog, ids: dialogIds };

	doc.addEventListener( 'click', ( event ) => {
		const opener = event.target.closest( '[data-open]' );
		if ( opener ) {
			const dialog = doc.getElementById( dialogIds[ opener.dataset.open ] || opener.dataset.open );
			if ( dialog && openDialog( dialog ) ) {
				event.preventDefault(); // Links (e.g. the bag) still work without JS.
			}
			return;
		}

		const closer = event.target.closest( '[data-close]' );
		if ( closer ) {
			closeDialog( closer.closest( 'dialog' ) );
		}
	} );

	doc.querySelectorAll( 'dialog' ).forEach( ( dialog ) => {
		// Escape: animate out instead of the instant native close.
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			closeDialog( dialog );
		} );

		// Light dismiss: a click on the backdrop lands on the <dialog> itself.
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target !== dialog ) {
				return;
			}
			const rect = dialog.getBoundingClientRect();
			const inside = event.clientX >= rect.left && event.clientX <= rect.right && event.clientY >= rect.top && event.clientY <= rect.bottom;
			if ( ! inside || dialog.classList.contains( 'ma-lightbox' ) ) {
				closeDialog( dialog );
			}
		} );

		dialog.addEventListener( 'close', () => {
			dialog.removeAttribute( 'data-closing' );
			setExpanded( dialog, false );
			syncLock();
		} );
	} );

	// Focus the search field when the search sheet opens.
	const searchDialog = doc.getElementById( 'ma-search' );
	if ( searchDialog ) {
		searchDialog.addEventListener( 'ma:open', () => {
			const input = searchDialog.querySelector( 'input[type="search"]' );
			if ( input ) {
				input.focus();
				input.select();
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Mega menu (desktop)
	 * ------------------------------------------------------------------ */
	const megaItems = doc.querySelectorAll( '.site-nav__menu > li.menu-item-has-children' );
	const header = doc.querySelector( '[data-header]' );
	const desktop = window.matchMedia( '(min-width: 1025px) and (hover: hover)' );

	const setMega = ( item, open ) => {
		const toggle = item.querySelector( ':scope > .ma-mega-toggle' );
		item.classList.toggle( 'is-open', open );
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( header ) {
			header.classList.toggle( 'has-mega-open', !! doc.querySelector( '.site-nav__menu > li.is-open' ) );
			updateHeader();
		}
	};

	const closeAllMega = ( except ) => {
		megaItems.forEach( ( item ) => item !== except && item.classList.contains( 'is-open' ) && setMega( item, false ) );
	};

	megaItems.forEach( ( item ) => {
		let timer;
		const toggle = item.querySelector( ':scope > .ma-mega-toggle' );

		if ( toggle ) {
			toggle.addEventListener( 'click', () => {
				const open = ! item.classList.contains( 'is-open' );
				closeAllMega( item );
				setMega( item, open );
				if ( open ) {
					const first = item.querySelector( '.ma-mega a' );
					if ( first ) {
						first.focus();
					}
				}
			} );
		}

		item.addEventListener( 'mouseenter', () => {
			if ( ! desktop.matches ) {
				return;
			}
			clearTimeout( timer );
			timer = setTimeout( () => {
				closeAllMega( item );
				setMega( item, true );
			}, 90 );
		} );

		item.addEventListener( 'mouseleave', () => {
			if ( ! desktop.matches ) {
				return;
			}
			clearTimeout( timer );
			timer = setTimeout( () => setMega( item, false ), 180 );
		} );

		item.addEventListener( 'focusout', ( event ) => {
			if ( ! item.contains( event.relatedTarget ) ) {
				setMega( item, false );
			}
		} );
	} );

	doc.addEventListener( 'keydown', ( event ) => {
		if ( event.key !== 'Escape' ) {
			return;
		}
		const open = doc.querySelector( '.site-nav__menu > li.is-open' );
		if ( open ) {
			setMega( open, false );
			const toggle = open.querySelector( ':scope > .ma-mega-toggle' );
			if ( toggle ) {
				toggle.focus();
			}
		}
	} );

	/* ------------------------------------------------------------------
	 * Mobile menu: disclosure buttons for nested items
	 * ------------------------------------------------------------------ */
	doc.querySelectorAll( '.ma-mobile-nav li.menu-item-has-children' ).forEach( ( item, index ) => {
		const sub = item.querySelector( ':scope > .sub-menu' );
		const link = item.querySelector( ':scope > a' );
		if ( ! sub ) {
			return;
		}
		sub.id = sub.id || `ma-mobile-sub-${ index }`;
		const button = doc.createElement( 'button' );
		button.type = 'button';
		button.className = 'ma-icon-btn ma-submenu-toggle';
		button.setAttribute( 'aria-expanded', 'false' );
		button.setAttribute( 'aria-controls', sub.id );
		button.innerHTML = `<span class="screen-reader-text">${ ( i18n.submenu || 'Show submenu' ) }${ link ? ': ' + link.textContent.trim() : '' }</span><svg class="ma-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg>`;
		button.addEventListener( 'click', () => {
			const open = ! item.classList.contains( 'is-open' );
			item.classList.toggle( 'is-open', open );
			button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		( link || sub ).after( button );
		if ( item.classList.contains( 'current-menu-ancestor' ) ) {
			button.click();
		}
	} );

	/* ------------------------------------------------------------------
	 * Announcement rotator
	 * ------------------------------------------------------------------ */
	const rotator = doc.querySelector( '[data-rotator]' );
	if ( rotator ) {
		const items = [ ...rotator.querySelectorAll( '.ma-announcement__item' ) ];
		let current = 0;
		let paused = false;
		if ( items.length > 1 ) {
			rotator.addEventListener( 'mouseenter', () => ( paused = true ) );
			rotator.addEventListener( 'mouseleave', () => ( paused = false ) );
			rotator.addEventListener( 'focusin', () => ( paused = true ) );
			rotator.addEventListener( 'focusout', () => ( paused = false ) );
			setInterval( () => {
				if ( paused || doc.hidden ) {
					return;
				}
				items[ current ].classList.remove( 'is-active' );
				items[ current ].setAttribute( 'aria-hidden', 'true' );
				current = ( current + 1 ) % items.length;
				items[ current ].classList.add( 'is-active' );
				items[ current ].removeAttribute( 'aria-hidden' );
			}, reducedMotion.matches ? 9000 : 5500 );
		}
	}

	/* ------------------------------------------------------------------
	 * Header states: compact on scroll, solid over the hero
	 * ------------------------------------------------------------------ */
	const announcement = doc.querySelector( '.ma-announcement' );
	const transparent = doc.body.classList.contains( 'has-transparent-header' );
	let ticking = false;

	function updateHeader() {
		if ( ! header ) {
			return;
		}
		const y = window.scrollY;
		header.classList.toggle( 'is-compact', y > 60 );
		if ( transparent ) {
			const hovered = desktop.matches && header.matches( ':hover' );
			const solid = y > 10 || header.classList.contains( 'has-mega-open' ) || hovered || header.matches( ':focus-within' );
			header.classList.toggle( 'is-solid', solid );
		}
		root.style.setProperty( '--ma-sticky-top', `${ Math.round( header.getBoundingClientRect().height ) }px` );
	}

	const adminBar = doc.getElementById( 'wpadminbar' );
	const measureAnnouncement = () => {
		const barBottom = adminBar && getComputedStyle( adminBar ).position === 'fixed' ? adminBar.getBoundingClientRect().bottom : 0;
		const announceBottom = announcement ? announcement.getBoundingClientRect().bottom : 0;
		root.style.setProperty( '--ma-announce-h', `${ Math.max( 0, barBottom, announceBottom ) }px` );
	};

	if ( header ) {
		window.addEventListener(
			'scroll',
			() => {
				if ( ! ticking ) {
					ticking = true;
					requestAnimationFrame( () => {
						updateHeader();
						measureAnnouncement();
						ticking = false;
					} );
				}
			},
			{ passive: true }
		);
		window.addEventListener( 'resize', () => {
			measureAnnouncement();
			updateHeader();
		} );
		if ( transparent ) {
			header.addEventListener( 'mouseenter', updateHeader );
			header.addEventListener( 'mouseleave', updateHeader );
			header.addEventListener( 'focusin', updateHeader );
			header.addEventListener( 'focusout', () => setTimeout( updateHeader, 0 ) );
		}
		measureAnnouncement();
		updateHeader();
	}

	/* ------------------------------------------------------------------
	 * Scroll reveal fallback (native scroll-driven animations preferred)
	 * ------------------------------------------------------------------ */
	const revealTargets = doc.querySelectorAll( '[data-reveal]' );
	const nativeScrollTimeline = window.CSS && CSS.supports && CSS.supports( '(animation-timeline: view()) and (animation-range: entry)' );

	if ( revealTargets.length && ! nativeScrollTimeline && ! reducedMotion.matches && 'IntersectionObserver' in window ) {
		root.classList.add( 'ma-reveal-js' );
		const observer = new IntersectionObserver(
			( entries ) => {
				entries.forEach( ( entry ) => {
					if ( entry.isIntersecting ) {
						entry.target.classList.add( 'is-visible' );
						observer.unobserve( entry.target );
					}
				} );
			},
			{ rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
		);
		revealTargets.forEach( ( el ) => {
			// Anything already on screen shows immediately.
			if ( el.getBoundingClientRect().top < window.innerHeight ) {
				el.classList.add( 'is-visible' );
			} else {
				observer.observe( el );
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Horizontal rails
	 * ------------------------------------------------------------------ */
	doc.querySelectorAll( '[data-rail]' ).forEach( ( rail ) => {
		const track = rail.querySelector( 'ul.products' ) || rail.querySelector( 'ul' );
		const prev = rail.querySelector( '[data-rail-prev]' );
		const next = rail.querySelector( '[data-rail-next]' );
		if ( ! track ) {
			return;
		}
		const update = () => {
			const max = track.scrollWidth - track.clientWidth - 2;
			if ( prev ) {
				prev.disabled = track.scrollLeft <= 2;
			}
			if ( next ) {
				next.disabled = track.scrollLeft >= max;
			}
			const controls = rail.querySelector( '.ma-rail__controls' );
			if ( controls ) {
				controls.hidden = max <= 0;
			}
		};
		const go = ( dir ) => {
			track.scrollBy( { left: dir * track.clientWidth * 0.85, behavior: reducedMotion.matches ? 'auto' : 'smooth' } );
		};
		if ( prev ) {
			prev.addEventListener( 'click', () => go( -1 ) );
		}
		if ( next ) {
			next.addEventListener( 'click', () => go( 1 ) );
		}
		track.addEventListener( 'scroll', () => requestAnimationFrame( update ), { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );

	/* ------------------------------------------------------------------
	 * Legal pages: highlight the current section in the table of contents
	 * ------------------------------------------------------------------ */
	const toc = doc.querySelector( '.ma-legal__toc' );
	if ( toc && 'IntersectionObserver' in window ) {
		const links = new Map();
		toc.querySelectorAll( 'a[href^="#"]' ).forEach( ( a ) => {
			const target = doc.getElementById( decodeURIComponent( a.hash.slice( 1 ) ) );
			if ( target ) {
				links.set( target, a );
			}
		} );
		const spy = new IntersectionObserver(
			( entries ) => {
				entries.forEach( ( entry ) => {
					if ( entry.isIntersecting ) {
						links.forEach( ( a ) => a.classList.remove( 'is-active' ) );
						links.get( entry.target ).classList.add( 'is-active' );
					}
				} );
			},
			{ rootMargin: '-15% 0px -70% 0px' }
		);
		links.forEach( ( a, target ) => spy.observe( target ) );
	}
} )();
