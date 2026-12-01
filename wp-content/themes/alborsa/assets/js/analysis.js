( () => {
	'use strict';

	const config = window.alborsaAnalysis || {};
	const statusEl = document.querySelector( '[data-analysis-status]' );
	const reducedMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	const announce = ( message ) => {
		if ( statusEl instanceof HTMLElement ) {
			statusEl.textContent = message || '';
		}
	};

	/* 1. Local browser bookmarking (no user accounts or backend persistence) */
	const STORAGE_KEY = 'alborsa_saved_analyses';
	const saveBtn = document.querySelector( '[data-analysis-save]' );

	const readSavedIds = () => {
		try {
			const raw = window.localStorage.getItem( STORAGE_KEY );
			const parsed = raw ? JSON.parse( raw ) : [];
			return Array.isArray( parsed ) ? parsed.map( String ) : [];
		} catch ( err ) {
			return [];
		}
	};

	const writeSavedIds = ( ids ) => {
		try {
			window.localStorage.setItem( STORAGE_KEY, JSON.stringify( ids.slice( 0, 100 ) ) );
		} catch ( err ) {
			// Ignore storage quota / private-browsing errors cleanly.
		}
	};

	const syncSaveButton = ( btn, isSaved ) => {
		btn.setAttribute( 'aria-pressed', isSaved ? 'true' : 'false' );
		const labelEl = btn.querySelector( '[data-save-label]' );
		if ( labelEl instanceof HTMLElement ) {
			labelEl.textContent = isSaved
				? ( config.savedLabel || 'تم الحفظ' )
				: ( config.saveLabel || 'احفظ المقال' );
		}
	};

	if ( saveBtn instanceof HTMLButtonElement ) {
		const postId = String( saveBtn.dataset.postId || '' );
		if ( postId ) {
			syncSaveButton( saveBtn, readSavedIds().includes( postId ) );

			saveBtn.addEventListener( 'click', () => {
				const current = readSavedIds();
				const exists = current.includes( postId );
				const next = exists ? current.filter( ( id ) => id !== postId ) : [ ...current, postId ];
				writeSavedIds( next );
				syncSaveButton( saveBtn, ! exists );
				announce( exists ? config.removedMsg : config.savedMsg );
			} );
		}
	}

	/* 2. Native Web Share API with clipboard fallback */
	const shareBtn = document.querySelector( '[data-analysis-share]' );
	if ( shareBtn instanceof HTMLButtonElement ) {
		shareBtn.addEventListener( 'click', async () => {
			const url = shareBtn.dataset.shareUrl || window.location.href;
			const title = shareBtn.dataset.shareTitle || document.title;

			try {
				if ( 'function' === typeof navigator.share ) {
					await navigator.share( { title, url } );
					announce( config.shared );
					return;
				}

				if ( navigator.clipboard && 'function' === typeof navigator.clipboard.writeText ) {
					await navigator.clipboard.writeText( url );
					announce( config.copied );
					return;
				}

				announce( config.copyFailed );
			} catch ( error ) {
				if ( error instanceof DOMException && 'AbortError' === error.name ) {
					return;
				}
				announce( config.copyFailed );
			}
		} );
	}

	/* 3. Mobile quick-jump tab bar with IntersectionObserver */
	const jumpNav = document.querySelector( '[data-analysis-jump]' );
	if ( jumpNav instanceof HTMLElement ) {
		const links = Array.from( jumpNav.querySelectorAll( '[data-jump-target]' ) )
			.filter( ( node ) => node instanceof HTMLAnchorElement );

		const setActiveLink = ( activeId ) => {
			links.forEach( ( link ) => {
				const isMatch = link.dataset.jumpTarget === activeId;
				link.classList.toggle( 'is-active', isMatch );
				if ( isMatch ) {
					link.setAttribute( 'aria-current', 'location' );
				} else {
					link.removeAttribute( 'aria-current' );
				}
			} );
		};

		links.forEach( ( link ) => {
			link.addEventListener( 'click', ( event ) => {
				const targetId = link.dataset.jumpTarget;
				const targetEl = targetId ? document.getElementById( targetId ) : null;
				if ( ! targetEl ) {
					return;
				}

				event.preventDefault();
				setActiveLink( targetId );
				targetEl.scrollIntoView( {
					behavior: reducedMotion ? 'auto' : 'smooth',
					block: 'start',
				} );
				if ( window.history && 'function' === typeof window.history.replaceState ) {
					window.history.replaceState( null, '', '#' + targetId );
				}
			} );
		} );

		if ( 'IntersectionObserver' in window && links.length > 0 ) {
			const targets = links
				.map( ( link ) => document.getElementById( link.dataset.jumpTarget || '' ) )
				.filter( ( node ) => node instanceof HTMLElement );

			const observer = new IntersectionObserver(
				( entries ) => {
					const visible = entries
						.filter( ( entry ) => entry.isIntersecting )
						.sort( ( a, b ) => a.boundingClientRect.top - b.boundingClientRect.top );

					if ( visible.length > 0 && visible[ 0 ].target.id ) {
						setActiveLink( visible[ 0 ].target.id );
					}
				},
				{
					rootMargin: '-18% 0px -68% 0px',
					threshold: 0,
				}
			);

			targets.forEach( ( target ) => observer.observe( target ) );
		}
	}

	/* 4. Optional Breeze-safe client quote hydration from public REST endpoint */
	const restBase = typeof config.restBase === 'string' ? config.restBase : '';
	const quoteCards = Array.from( document.querySelectorAll( '[data-analysis-quote-id]' ) )
		.filter( ( node ) => node instanceof HTMLElement );

	if ( restBase && quoteCards.length > 0 && 'function' === typeof window.fetch ) {
		quoteCards.forEach( async ( card ) => {
			const assetId = Number.parseInt( card.dataset.analysisQuoteId || '', 10 );
			if ( ! Number.isFinite( assetId ) || assetId <= 0 ) {
				return;
			}

			try {
				const response = await window.fetch( `${ restBase }assets/${ assetId }/quote`, {
					headers: { Accept: 'application/json' },
				} );
				if ( ! response.ok ) {
					return;
				}

				const payload = await response.json();
				const priceNum = Number( payload && payload.price );
				if ( ! Number.isFinite( priceNum ) ) {
					return;
				}

				const decimals = priceNum > 0 && priceNum < 5 ? 4 : 2;
				const priceEl = card.querySelector( '[data-quote-price]' );
				if ( priceEl instanceof HTMLElement ) {
					priceEl.textContent = priceNum.toLocaleString( 'en-US', {
						minimumFractionDigits: decimals,
						maximumFractionDigits: decimals,
					} );
				}

				const pctRaw = payload && payload.percent_change;
				const pctNum = null !== pctRaw && '' !== pctRaw ? Number( pctRaw ) : Number.NaN;
				const changeWrap = card.querySelector( '[data-quote-change]' );
				if ( changeWrap instanceof HTMLElement && Number.isFinite( pctNum ) ) {
					const dir = pctNum > 0 ? 'up' : ( pctNum < 0 ? 'down' : 'flat' );
					const sign = pctNum > 0 ? '+' : ( pctNum < 0 ? '-' : '' );
					const arrow = 'up' === dir ? '▲' : ( 'down' === dir ? '▼' : '' );

					changeWrap.classList.remove( 'is-up', 'is-down', 'is-flat' );
					changeWrap.classList.add( `is-${ dir }` );
					changeWrap.textContent = '';

					if ( arrow ) {
						const arrowSpan = document.createElement( 'span' );
						arrowSpan.className = 'alb-an-asset-card__arrow';
						arrowSpan.setAttribute( 'aria-hidden', 'true' );
						arrowSpan.textContent = arrow;
						changeWrap.appendChild( arrowSpan );
					}

					const pctSpan = document.createElement( 'span' );
					pctSpan.dataset.quotePct = '';
					pctSpan.textContent = `${ sign }${ Math.abs( pctNum ).toFixed( 2 ) }%`;
					changeWrap.appendChild( pctSpan );
				}
			} catch ( err ) {
				// Keep server-rendered values cleanly when offline or unavailable.
			}
		} );
	}
} )();
