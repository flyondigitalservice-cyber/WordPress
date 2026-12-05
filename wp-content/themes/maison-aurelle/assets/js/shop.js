/**
 * Maison Aurelle — store interactions.
 *
 * Built on native WooCommerce: cart fragments, WC_Form_Handler (through the
 * theme's wc-ajax endpoint), variation events and the Store API.
 */
( () => {
	'use strict';

	const doc = document;
	const settings = window.maisonAurelleShop || {};
	const i18n = settings.i18n || {};
	const $ = window.jQuery || null;
	const dialogs = window.maisonAurelleDialogs || null;
	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	const endpoint = ( name ) => ( settings.ajaxUrl || '' ).replace( '%%endpoint%%', name );

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */
	const liveRegion = ( () => {
		const el = doc.createElement( 'div' );
		el.className = 'screen-reader-text';
		el.setAttribute( 'role', 'status' );
		el.setAttribute( 'aria-live', 'polite' );
		doc.body.appendChild( el );
		return el;
	} )();

	const announce = ( message ) => {
		liveRegion.textContent = '';
		window.setTimeout( () => ( liveRegion.textContent = message ), 60 );
	};

	const decode = ( html ) => new DOMParser().parseFromString( String( html || '' ), 'text/html' ).body.textContent || '';

	const post = async ( url, data ) => {
		const response = await fetch( url, {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
			headers: { 'X-Requested-With': 'XMLHttpRequest' },
		} );
		if ( ! response.ok ) {
			throw new Error( String( response.status ) );
		}
		return response.json();
	};

	/** Replace each fragment, as wc-cart-fragments does. */
	const applyFragments = ( fragments ) => {
		if ( ! fragments ) {
			return;
		}
		Object.keys( fragments ).forEach( ( selector ) => {
			doc.querySelectorAll( selector ).forEach( ( el ) => {
				el.outerHTML = fragments[ selector ];
			} );
		} );
	};

	/** Let WooCommerce (and its session storage of fragments) know the cart changed. */
	const notifyWoo = ( event, response ) => {
		if ( $ ) {
			$( doc.body ).trigger( event, [ response.fragments, response.cart_hash, null ] );
		} else {
			doc.body.dispatchEvent( new CustomEvent( `ma:${ event }`, { detail: response } ) );
		}
	};

	const cartDrawer = () => doc.getElementById( 'ma-cart-drawer' );

	const setNotice = ( message, isError = false ) => {
		const notice = doc.querySelector( '[data-cart-notice]' );
		if ( ! notice ) {
			return;
		}
		notice.classList.toggle( 'is-error', isError );
		notice.textContent = message;
	};

	const openCart = ( message ) => {
		const drawer = cartDrawer();
		if ( drawer && dialogs ) {
			setNotice( message || '' );
			dialogs.open( drawer );
		}
		if ( message ) {
			announce( message );
		}
	};

	/* ------------------------------------------------------------------
	 * Drawer opens after every add to cart (loop buttons use WooCommerce's
	 * own add-to-cart.js, single products use the form handler below).
	 * ------------------------------------------------------------------ */
	if ( $ ) {
		$( doc.body ).on( 'added_to_cart', () => openCart( i18n.added ) );
	} else {
		doc.body.addEventListener( 'ma:added_to_cart', () => openCart( i18n.added ) );
	}

	/* ------------------------------------------------------------------
	 * Single product: AJAX add to bag through WC_Form_Handler
	 * ------------------------------------------------------------------ */
	doc.addEventListener( 'submit', async ( event ) => {
		const form = event.target;
		if ( ! form.matches || ! form.matches( 'form.cart' ) || ! form.closest( '.ma-product' ) ) {
			return;
		}
		const submitter = event.submitter || form.querySelector( '.single_add_to_cart_button' );

		// "Buy now" and grouped/external products keep the native, non-AJAX flow.
		if ( ( submitter && submitter.name === 'ma_buy_now' ) || form.classList.contains( 'grouped_form' ) || ! settings.ajaxUrl ) {
			return;
		}

		const variationInput = form.querySelector( 'input[name="variation_id"]' );
		if ( variationInput && ! Number( variationInput.value ) ) {
			event.preventDefault();
			setNotice( '' );
			announce( i18n.chooseOpt || '' );
			return;
		}

		event.preventDefault();
		const button = form.querySelector( '.single_add_to_cart_button' );
		const data = new FormData( form );
		if ( ! data.has( 'add-to-cart' ) ) {
			const id = ( submitter && submitter.value ) || ( button && button.value ) || form.dataset.product_id;
			if ( id ) {
				data.set( 'add-to-cart', id );
			}
		}

		if ( button ) {
			button.classList.add( 'loading' );
			button.setAttribute( 'aria-busy', 'true' );
		}

		try {
			const response = await post( endpoint( 'ma_add_to_cart' ), data );
			if ( ! response || response.error ) {
				const message = ( response && response.messages && response.messages.join( ' ' ) ) || i18n.error;
				if ( response && response.product_url ) {
					window.location.href = response.product_url;
					return;
				}
				openCart();
				setNotice( message, true );
				announce( message );
				return;
			}
			applyFragments( response.fragments );
			notifyWoo( 'added_to_cart', response );
		} catch ( error ) {
			// Fall back to a normal form post so the purchase is never lost.
			form.submit();
		} finally {
			if ( button ) {
				button.classList.remove( 'loading' );
				button.removeAttribute( 'aria-busy' );
			}
		}
	} );

	/* ------------------------------------------------------------------
	 * Drawer: quantity and remove
	 * ------------------------------------------------------------------ */
	doc.addEventListener( 'click', async ( event ) => {
		const control = event.target.closest( '.ma-drawer-cart [data-step], .ma-drawer-cart [data-remove]' );
		if ( ! control ) {
			return;
		}
		const wrap = control.closest( '.ma-drawer-cart' );
		const item = control.closest( '[data-key]' );
		if ( ! wrap || ! item ) {
			return;
		}
		const valueEl = item.querySelector( '.ma-qty__value' );
		const current = valueEl ? parseInt( valueEl.textContent, 10 ) || 1 : 1;
		const qty = control.hasAttribute( 'data-remove' ) ? 0 : Math.max( 0, current + Number( control.dataset.step ) );

		const data = new FormData();
		data.set( 'key', item.dataset.key );
		data.set( 'qty', String( qty ) );
		data.set( 'nonce', wrap.dataset.nonce || settings.cartNonce || '' );

		wrap.classList.add( 'is-updating' );
		try {
			const response = await post( endpoint( 'ma_update_qty' ), data );
			applyFragments( response.fragments );
			notifyWoo( 'removed_from_cart', response );
			const fresh = doc.querySelector( '.ma-drawer-cart' );
			if ( fresh ) {
				const focusTarget = fresh.querySelector( `[data-key="${ CSS.escape( item.dataset.key ) }"] [data-step="${ control.dataset.step || '' }"]` ) || fresh.querySelector( 'a, button' );
				if ( focusTarget ) {
					focusTarget.focus();
				}
			}
		} catch ( error ) {
			setNotice( i18n.error || '', true );
		} finally {
			const still = doc.querySelector( '.ma-drawer-cart.is-updating' );
			if ( still ) {
				still.classList.remove( 'is-updating' );
			}
		}
	} );

	/* ------------------------------------------------------------------
	 * Wishlist
	 * ------------------------------------------------------------------ */
	const readCookie = ( name ) => {
		const match = doc.cookie.split( '; ' ).find( ( row ) => row.startsWith( `${ name }=` ) );
		return match ? decodeURIComponent( match.split( '=' )[ 1 ] ) : '';
	};

	const wishIds = () => readCookie( 'ma_wishlist' ).split( /[,|]/ ).map( Number ).filter( Boolean );

	const renderWishState = ( ids ) => {
		const set = new Set( ids.map( Number ) );
		doc.querySelectorAll( '[data-wishlist]' ).forEach( ( btn ) => {
			btn.setAttribute( 'aria-pressed', set.has( Number( btn.dataset.wishlist ) ) ? 'true' : 'false' );
		} );
		doc.querySelectorAll( '[data-wish-count]' ).forEach( ( el ) => {
			el.textContent = String( set.size );
			el.hidden = set.size === 0;
		} );
	};

	renderWishState( wishIds() );

	doc.addEventListener( 'click', async ( event ) => {
		const btn = event.target.closest( '[data-wishlist]' );
		if ( ! btn ) {
			return;
		}
		event.preventDefault();
		const id = Number( btn.dataset.wishlist );
		const wasPressed = btn.getAttribute( 'aria-pressed' ) === 'true';

		// Optimistic UI.
		doc.querySelectorAll( `[data-wishlist="${ id }"]` ).forEach( ( b ) => b.setAttribute( 'aria-pressed', wasPressed ? 'false' : 'true' ) );
		if ( ! reducedMotion.matches ) {
			btn.classList.add( 'is-pulsing' );
			window.setTimeout( () => btn.classList.remove( 'is-pulsing' ), 300 );
		}

		const data = new FormData();
		data.set( 'action', 'maison_aurelle_wishlist' );
		data.set( 'nonce', settings.wishNonce || '' );
		data.set( 'product_id', String( id ) );

		try {
			const response = await post( settings.adminAjax, data );
			if ( ! response || ! response.success ) {
				throw new Error( 'wishlist' );
			}
			renderWishState( response.data.ids || [] );
			announce( response.data.added ? i18n.wishAdded : i18n.wishRemoved );

			const page = btn.closest( '[data-wishlist-page]' );
			if ( page && ! response.data.added ) {
				const card = btn.closest( '.ma-card' );
				if ( card ) {
					card.classList.add( 'is-removing' );
					window.setTimeout( () => {
						card.remove();
						if ( ! page.querySelector( '.ma-card' ) ) {
							window.location.reload();
						}
					}, 320 );
				}
			}
		} catch ( error ) {
			doc.querySelectorAll( `[data-wishlist="${ id }"]` ).forEach( ( b ) => b.setAttribute( 'aria-pressed', wasPressed ? 'true' : 'false' ) );
			announce( i18n.error || '' );
		}
	} );

	/* ------------------------------------------------------------------
	 * Live search (Store API)
	 * ------------------------------------------------------------------ */
	const searchInput = doc.querySelector( '[data-live-search]' );
	const searchResults = doc.querySelector( '[data-live-results]' );

	const formatPrice = ( prices ) => {
		if ( ! prices ) {
			return '';
		}
		const minor = Number( prices.currency_minor_unit || 0 );
		const raw = Number( prices.price || 0 ) / Math.pow( 10, minor );
		const [ whole, fraction ] = raw.toFixed( minor ).split( '.' );
		const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, prices.currency_thousand_separator || ',' );
		const amount = fraction && Number( fraction ) !== 0 ? grouped + ( prices.currency_decimal_separator || '.' ) + fraction : grouped;
		return `${ prices.currency_prefix || '' }${ amount }${ prices.currency_suffix || '' }`;
	};

	if ( searchInput && searchResults && settings.storeApi ) {
		let timer;
		let controller;

		const render = ( products, term ) => {
			searchResults.textContent = '';
			if ( ! products.length ) {
				const p = doc.createElement( 'p' );
				p.textContent = i18n.noResults || '';
				searchResults.appendChild( p );
				return;
			}
			const list = doc.createElement( 'ul' );
			list.className = 'ma-search__grid';
			products.forEach( ( product ) => {
				const li = doc.createElement( 'li' );
				li.className = 'ma-search__item';
				const a = doc.createElement( 'a' );
				a.href = product.permalink;
				const image = product.images && product.images[ 0 ];
				if ( image ) {
					const img = doc.createElement( 'img' );
					img.src = image.thumbnail || image.src;
					img.alt = '';
					img.loading = 'lazy';
					img.width = 300;
					img.height = 375;
					a.appendChild( img );
				}
				const name = doc.createElement( 'span' );
				name.className = 'ma-search__item-name';
				name.textContent = decode( product.name );
				const price = doc.createElement( 'span' );
				price.className = 'ma-search__item-price';
				price.textContent = formatPrice( product.prices );
				a.append( name, price );
				li.appendChild( a );
				list.appendChild( li );
			} );
			searchResults.appendChild( list );

			const form = searchInput.form;
			const all = doc.createElement( 'a' );
			all.className = 'ma-link-arrow';
			const url = new URL( form ? form.action : window.location.origin );
			url.searchParams.set( 's', term );
			url.searchParams.set( 'post_type', 'product' );
			all.href = url.toString();
			all.textContent = i18n.viewAll || '';
			searchResults.appendChild( all );
		};

		searchInput.addEventListener( 'input', () => {
			const term = searchInput.value.trim();
			window.clearTimeout( timer );
			if ( term.length < 2 ) {
				searchResults.textContent = '';
				return;
			}
			timer = window.setTimeout( async () => {
				if ( controller ) {
					controller.abort();
				}
				controller = new AbortController();
				try {
					const url = new URL( settings.storeApi, window.location.origin );
					url.searchParams.set( 'search', term );
					url.searchParams.set( 'per_page', '6' );
					const response = await fetch( url, { signal: controller.signal, credentials: 'same-origin' } );
					if ( ! response.ok ) {
						throw new Error( String( response.status ) );
					}
					render( await response.json(), term );
				} catch ( error ) {
					if ( error.name !== 'AbortError' ) {
						searchResults.textContent = '';
					}
				}
			}, 250 );
		} );
	}

	/* ------------------------------------------------------------------
	 * Product gallery: thumbnails, swipe, hover zoom, lightbox
	 * ------------------------------------------------------------------ */
	doc.querySelectorAll( '[data-gallery]' ).forEach( ( gallery ) => {
		const stage = gallery.querySelector( '[data-gallery-stage]' );
		const slides = [ ...gallery.querySelectorAll( '[data-slide]' ) ];
		const thumbs = [ ...gallery.querySelectorAll( '[data-goto]' ) ];
		const dots = [ ...gallery.querySelectorAll( '.ma-gallery-product__dots span' ) ];
		const lightbox = gallery.parentElement.querySelector( '[data-lightbox]' ) || doc.querySelector( '[data-lightbox]' );
		const fineHover = window.matchMedia( '(hover: hover) and (pointer: fine)' );
		let index = 0;
		let lightboxIndex = 0;

		if ( ! stage || ! slides.length ) {
			return;
		}

		const setActive = ( i ) => {
			index = i;
			thumbs.forEach( ( t, n ) => {
				t.classList.toggle( 'is-active', n === i );
				t.setAttribute( 'aria-selected', n === i ? 'true' : 'false' );
			} );
			dots.forEach( ( d, n ) => d.classList.toggle( 'is-active', n === i ) );
		};

		const goTo = ( i, smooth = true ) => {
			const target = slides[ Math.max( 0, Math.min( slides.length - 1, i ) ) ];
			stage.scrollTo( { left: target.offsetLeft - stage.offsetLeft, behavior: smooth && ! reducedMotion.matches ? 'smooth' : 'auto' } );
			setActive( slides.indexOf( target ) );
		};

		thumbs.forEach( ( thumb ) => thumb.addEventListener( 'click', () => goTo( Number( thumb.dataset.goto ) ) ) );

		stage.addEventListener(
			'scroll',
			() => {
				window.requestAnimationFrame( () => {
					const i = Math.round( stage.scrollLeft / Math.max( 1, stage.clientWidth ) );
					if ( i !== index ) {
						setActive( i );
					}
				} );
			},
			{ passive: true }
		);

		stage.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'ArrowRight' ) {
				event.preventDefault();
				goTo( index + 1 );
			} else if ( event.key === 'ArrowLeft' ) {
				event.preventDefault();
				goTo( index - 1 );
			}
		} );

		// Hover zoom on desktop.
		slides.forEach( ( slide ) => {
			slide.addEventListener( 'mousemove', ( event ) => {
				if ( ! fineHover.matches || reducedMotion.matches ) {
					return;
				}
				const rect = slide.getBoundingClientRect();
				slide.style.setProperty( '--zx', `${ ( ( event.clientX - rect.left ) / rect.width ) * 100 }%` );
				slide.style.setProperty( '--zy', `${ ( ( event.clientY - rect.top ) / rect.height ) * 100 }%` );
				slide.classList.add( 'is-zooming' );
			} );
			slide.addEventListener( 'mouseleave', () => slide.classList.remove( 'is-zooming' ) );
		} );

		// Lightbox.
		const largeSrc = ( i ) => {
			const slide = slides[ i ];
			const img = slide && slide.querySelector( 'img' );
			const link = slide && slide.querySelector( '[data-zoom]' );
			return ( img && img.dataset.large_image ) || ( link && link.href ) || ( img && img.currentSrc ) || '';
		};

		const showInLightbox = ( i ) => {
			if ( ! lightbox ) {
				return;
			}
			lightboxIndex = ( i + slides.length ) % slides.length;
			const img = lightbox.querySelector( '.ma-lightbox__img' );
			const source = slides[ lightboxIndex ].querySelector( 'img' );
			img.src = largeSrc( lightboxIndex );
			img.alt = source ? source.alt : '';
			const multiple = slides.length > 1;
			lightbox.querySelectorAll( '[data-lightbox-prev], [data-lightbox-next]' ).forEach( ( b ) => ( b.hidden = ! multiple ) );
		};

		const openLightbox = ( i ) => {
			if ( ! lightbox || ! dialogs ) {
				return false;
			}
			showInLightbox( i );
			dialogs.open( lightbox );
			return true;
		};

		gallery.addEventListener( 'click', ( event ) => {
			const zoom = event.target.closest( '[data-zoom]' );
			if ( zoom ) {
				const slide = zoom.closest( '[data-slide]' );
				if ( openLightbox( slides.indexOf( slide ) ) ) {
					event.preventDefault();
				}
				return;
			}
			if ( event.target.closest( '[data-lightbox-open]' ) ) {
				openLightbox( index );
			}
		} );

		if ( lightbox ) {
			lightbox.addEventListener( 'click', ( event ) => {
				if ( event.target.closest( '[data-lightbox-prev]' ) ) {
					showInLightbox( lightboxIndex - 1 );
				} else if ( event.target.closest( '[data-lightbox-next]' ) ) {
					showInLightbox( lightboxIndex + 1 );
				}
			} );
			lightbox.addEventListener( 'keydown', ( event ) => {
				if ( event.key === 'ArrowRight' ) {
					showInLightbox( lightboxIndex + 1 );
				} else if ( event.key === 'ArrowLeft' ) {
					showInLightbox( lightboxIndex - 1 );
				}
			} );
		}

		// Variation images: WooCommerce swaps the first slide's image; bring it into view.
		const form = doc.querySelector( '.ma-product form.variations_form' );
		const firstThumbImg = thumbs[ 0 ] && thumbs[ 0 ].querySelector( 'img' );
		const originalThumb = firstThumbImg ? { src: firstThumbImg.src, srcset: firstThumbImg.getAttribute( 'srcset' ) } : null;
		if ( form && $ ) {
			$( form ).on( 'found_variation', ( e, variation ) => {
				if ( variation && variation.image && variation.image.src ) {
					goTo( 0 );
					if ( firstThumbImg && variation.image.gallery_thumbnail_src ) {
						firstThumbImg.src = variation.image.gallery_thumbnail_src;
						firstThumbImg.removeAttribute( 'srcset' );
					}
				}
			} );
			$( form ).on( 'reset_image', () => {
				if ( firstThumbImg && originalThumb ) {
					firstThumbImg.src = originalThumb.src;
					if ( originalThumb.srcset ) {
						firstThumbImg.setAttribute( 'srcset', originalThumb.srcset );
					}
				}
			} );
		}
	} );

	/* ------------------------------------------------------------------
	 * Variation swatches (progressive enhancement of the native selects)
	 * ------------------------------------------------------------------ */
	doc.querySelectorAll( '.ma-swatches' ).forEach( ( wrap ) => {
		const select = wrap.querySelector( 'select' );
		if ( ! select ) {
			return;
		}
		const type = wrap.dataset.swatchType || 'text';
		const list = doc.createElement( 'ul' );
		list.className = 'ma-swatch-list';
		list.setAttribute( 'role', 'list' );

		const row = wrap.closest( 'tr' );
		const label = row ? row.querySelector( 'th label' ) : null;
		let current = null;
		if ( label ) {
			current = doc.createElement( 'span' );
			current.className = 'ma-swatch-current';
			label.appendChild( current );
		}

		const build = () => {
			list.textContent = '';
			[ ...select.options ].forEach( ( option ) => {
				if ( ! option.value ) {
					return;
				}
				const li = doc.createElement( 'li' );
				const button = doc.createElement( 'button' );
				button.type = 'button';
				button.className = `ma-swatch ma-swatch--${ type }`;
				button.dataset.value = option.value;
				button.setAttribute( 'aria-pressed', option.value === select.value ? 'true' : 'false' );
				button.disabled = option.disabled;
				if ( type === 'metal' ) {
					const dot = doc.createElement( 'span' );
					dot.className = `ma-metal-dot ma-metal-dot--${ option.value }`;
					dot.setAttribute( 'aria-hidden', 'true' );
					button.appendChild( dot );
				}
				const text = doc.createElement( 'span' );
				text.textContent = option.textContent.trim();
				button.appendChild( text );
				li.appendChild( button );
				list.appendChild( li );
			} );
			sync();
		};

		const sync = () => {
			list.querySelectorAll( '.ma-swatch' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', b.dataset.value === select.value ? 'true' : 'false' ) );
			if ( current ) {
				const chosen = select.options[ select.selectedIndex ];
				current.textContent = select.value && chosen ? `— ${ chosen.textContent.trim() }` : '';
			}
		};

		list.addEventListener( 'click', ( event ) => {
			const button = event.target.closest( '.ma-swatch' );
			if ( ! button || button.disabled ) {
				return;
			}
			if ( select.value === button.dataset.value ) {
				return; // Already chosen; "Clear" resets the selection.
			}
			select.value = button.dataset.value;
			if ( $ ) {
				$( select ).trigger( 'change' );
			} else {
				select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			sync();
		} );

		wrap.classList.add( 'is-enhanced' );
		select.setAttribute( 'tabindex', '-1' );
		select.setAttribute( 'aria-hidden', 'true' );
		wrap.appendChild( list );
		build();

		const form = wrap.closest( 'form' );
		if ( form && $ ) {
			// WooCommerce rewrites the available options and resets values via jQuery events.
			$( form ).on( 'woocommerce_update_variation_values reset_data', () => window.setTimeout( build, 0 ) );
			$( select ).on( 'change', sync );
		} else {
			select.addEventListener( 'change', sync );
		}
	} );

	/* ------------------------------------------------------------------
	 * Quantity steppers (single product & classic cart)
	 * ------------------------------------------------------------------ */
	const minusIcon = '<svg class="ma-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14" stroke="currentColor" stroke-width="1.3"/></svg>';
	const plusIcon = '<svg class="ma-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.3"/></svg>';

	const enhanceQuantity = ( scope ) => {
		scope.querySelectorAll( '.quantity:not(.is-enhanced)' ).forEach( ( wrap ) => {
			const input = wrap.querySelector( 'input.qty' );
			if ( ! input || input.type === 'hidden' || wrap.classList.contains( 'hidden' ) ) {
				return;
			}
			wrap.classList.add( 'is-enhanced' );
			const make = ( dir ) => {
				const button = doc.createElement( 'button' );
				button.type = 'button';
				button.className = 'ma-qty-step';
				button.innerHTML = dir < 0 ? minusIcon : plusIcon;
				button.setAttribute( 'aria-label', dir < 0 ? 'Decrease quantity' : 'Increase quantity' );
				button.addEventListener( 'click', () => {
					const step = parseFloat( input.step ) || 1;
					const min = input.min !== '' ? parseFloat( input.min ) : 0;
					const max = input.max !== '' ? parseFloat( input.max ) : Infinity;
					const value = ( parseFloat( input.value ) || 0 ) + dir * step;
					input.value = String( Math.min( max, Math.max( min, value ) ) );
					input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
					input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} );
				return button;
			};
			input.before( make( -1 ) );
			input.after( make( 1 ) );
		} );
	};

	enhanceQuantity( doc );
	if ( $ ) {
		// The classic cart re-renders its table after updates.
		$( doc.body ).on( 'updated_cart_totals updated_wc_div', () => enhanceQuantity( doc ) );
	}

	/* ------------------------------------------------------------------
	 * Sticky add to bag (phones)
	 * ------------------------------------------------------------------ */
	const sticky = doc.querySelector( '.ma-sticky-atc' );
	const realButton = doc.querySelector( '.ma-product .single_add_to_cart_button' );
	if ( sticky && realButton && 'IntersectionObserver' in window ) {
		sticky.hidden = false;
		const observer = new IntersectionObserver( ( [ entry ] ) => {
			const below = entry.boundingClientRect.top < 0 && ! entry.isIntersecting;
			sticky.classList.toggle( 'is-visible', below );
			sticky.setAttribute( 'aria-hidden', below ? 'false' : 'true' );
			sticky.inert = ! below;
		} );
		observer.observe( realButton );

		sticky.querySelector( '.ma-sticky-atc__btn' ).addEventListener( 'click', () => {
			const form = realButton.closest( 'form' );
			const variation = form && form.querySelector( 'input[name="variation_id"]' );
			if ( variation && ! Number( variation.value ) ) {
				form.scrollIntoView( { behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'center' } );
				const first = form.querySelector( '.ma-swatch, select' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
				return;
			}
			realButton.click();
		} );

		const form = realButton.closest( 'form.variations_form' );
		const price = sticky.querySelector( '.ma-sticky-atc__price' );
		if ( form && price && $ ) {
			const original = price.innerHTML;
			$( form ).on( 'found_variation', ( e, variation ) => {
				if ( variation && variation.price_html ) {
					price.innerHTML = variation.price_html;
				}
			} );
			$( form ).on( 'reset_data', () => ( price.innerHTML = original ) );
		}
	}

	/* ------------------------------------------------------------------
	 * Filters: serialise to WooCommerce's layered-nav query format
	 * (filter_metal=yellow-gold,rose-gold&query_type_metal=or&min_price=…)
	 * ------------------------------------------------------------------ */
	const filtersForm = doc.querySelector( '[data-filters-form]' );
	if ( filtersForm ) {
		filtersForm.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			const data = new FormData( filtersForm );
			const url = new URL( filtersForm.action, window.location.origin );
			const groups = {};

			for ( const [ key, value ] of data.entries() ) {
				if ( key.endsWith( '[]' ) ) {
					const name = key.slice( 0, -2 );
					( groups[ name ] = groups[ name ] || [] ).push( value );
				} else if ( key === 'price_band' ) {
					const [ min, max ] = String( value ).split( '-' );
					if ( min !== undefined && value ) {
						url.searchParams.set( 'min_price', min );
						if ( max ) {
							url.searchParams.set( 'max_price', max );
						}
					}
				} else if ( ! key.startsWith( 'query_type_' ) && value !== '' ) {
					url.searchParams.set( key, value );
				}
			}

			Object.keys( groups ).forEach( ( name ) => {
				url.searchParams.set( name, groups[ name ].join( ',' ) );
				const type = filtersForm.querySelector( `[name="query_type_${ name.replace( /^filter_/, '' ) }"]` );
				if ( type ) {
					url.searchParams.set( type.name, type.value );
				}
			} );

			window.location.assign( url.toString() );
		} );
	}
} )();
