document.documentElement.classList.add( 'has-js' );

const navigationText = window.alborsaNavigation;
const menuToggle = document.querySelector( '[data-menu-toggle]' );
const primaryNavigation = document.querySelector( '[data-primary-navigation]' );
const menuToggleLabel = document.querySelector( '[data-menu-toggle-label]' );

if ( menuToggle instanceof HTMLButtonElement && primaryNavigation instanceof HTMLElement ) {
	const closeMenu = ( restoreFocus = false ) => {
		menuToggle.setAttribute( 'aria-expanded', 'false' );
		primaryNavigation.classList.remove( 'is-open' );
		document.body.classList.remove( 'has-open-menu' );

		if ( menuToggleLabel instanceof HTMLElement ) {
			menuToggleLabel.textContent = navigationText.openMenu;
		}

		if ( restoreFocus ) {
			menuToggle.focus();
		}
	};

	const openMenu = () => {
		menuToggle.setAttribute( 'aria-expanded', 'true' );
		primaryNavigation.classList.add( 'is-open' );
		document.body.classList.add( 'has-open-menu' );

		if ( menuToggleLabel instanceof HTMLElement ) {
			menuToggleLabel.textContent = navigationText.closeMenu;
		}

		const firstLink = primaryNavigation.querySelector( 'a' );

		if ( firstLink instanceof HTMLAnchorElement ) {
			firstLink.focus();
		}
	};

	menuToggle.addEventListener( 'click', () => {
		if ( 'true' === menuToggle.getAttribute( 'aria-expanded' ) ) {
			closeMenu();
			return;
		}

		openMenu();
	} );

	primaryNavigation.addEventListener( 'click', ( event ) => {
		if ( event.target instanceof HTMLAnchorElement ) {
			closeMenu();
		}
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key && 'true' === menuToggle.getAttribute( 'aria-expanded' ) ) {
			closeMenu( true );
		}
	} );

	window.addEventListener( 'resize', () => {
		if (
			window.matchMedia( '(min-width: 64rem)' ).matches ||
			window.matchMedia( '(max-width: 48rem)' ).matches
		) {
			closeMenu();
		}
	} );
}

const marketTicker = document.querySelector( '[data-market-ticker]' );

function copyTickerList( tickerList ) {
	const copy = tickerList.cloneNode( true );
	copy.setAttribute( 'aria-hidden', 'true' );
	copy.inert = true;

	// The REST client hydrates the original list. Copies mirror its rendered values.
	copy.querySelectorAll( '[data-alborsa-quote]' ).forEach( ( quote ) => {
		quote.removeAttribute( 'data-alborsa-quote' );
	} );

	return copy;
}

function setUpTickerLoop( ticker ) {
	const viewport = ticker.querySelector( '.market-ticker__viewport' );
	const track = ticker.querySelector( '.market-ticker__track' );
	const tickerList = ticker.querySelector( '.market-ticker__group' );
	const toggle = ticker.querySelector( '[data-ticker-toggle]' );

	if ( ! tickerList || ! toggle ) {
		return;
	}

	const pixelsPerSecond = 36;
	let renderedWidth = 0;
	let renderedCopies = 0;

	const refreshLoop = ( contentChanged ) => {
		const listWidth = tickerList.getBoundingClientRect().width;
		const viewportWidth = viewport.clientWidth;
		if ( ! listWidth || ! viewportWidth ) {
			return;
		}

		// After the original group scrolls out, the copies must still fill the viewport.
		const copyCount = Math.ceil( viewportWidth / listWidth );
		if ( ! contentChanged && listWidth === renderedWidth && copyCount === renderedCopies ) {
			return;
		}

		const copies = document.createDocumentFragment();
		for ( let index = 0; index < copyCount; index++ ) {
			copies.append( copyTickerList( tickerList ) );
		}

		while ( tickerList.nextElementSibling ) {
			tickerList.nextElementSibling.remove();
		}
		track.append( copies );
		track.style.setProperty( '--ticker-loop-width', listWidth + 'px' );
		track.style.setProperty( '--ticker-loop-duration', listWidth / pixelsPerSecond + 's' );
		renderedWidth = listWidth;
		renderedCopies = copyCount;
		ticker.setAttribute( 'data-ticker-loop', '' );
	};

	refreshLoop( false );

	const resizeObserver = new ResizeObserver( () => refreshLoop( false ) );
	resizeObserver.observe( viewport );
	resizeObserver.observe( tickerList );
	const quoteObserver = new MutationObserver( () => refreshLoop( true ) );
	quoteObserver.observe( tickerList, { childList: true, characterData: true, subtree: true } );

	toggle.addEventListener( 'click', () => {
		const paused = 'paused' !== ticker.dataset.tickerState;
		ticker.dataset.tickerState = paused ? 'paused' : 'running';
		toggle.setAttribute( 'aria-pressed', String( paused ) );
		toggle.setAttribute( 'aria-label', paused ? navigationText.playTicker : navigationText.pauseTicker );
	} );
}

if ( marketTicker instanceof HTMLElement ) {
	setUpTickerLoop( marketTicker );
}
