/**
 * Interactive Markets Prices page behavior (Figma 87:2631).
 *
 * Handles market tabs, live search, sort, sector pills, row selection,
 * prev/next navigator, interactive SVG period charts, about/news sync,
 * and localStorage watchlist state without innerHTML.
 */
( function () {
	'use strict';

	const SVG_NS = 'http://www.w3.org/2000/svg';
	const WATCHLIST_KEY = 'alborsa_watchlist_v1';

	const root = document.querySelector( '[data-alb-markets-root]' );
	const dataNode = document.getElementById( 'alb-markets-data' );
	if ( ! root || ! dataNode ) {
		return;
	}

	let rawPayload = {};
	try {
		rawPayload = JSON.parse( dataNode.textContent || '{}' );
	} catch ( err ) {
		return;
	}

	const marketsMap = rawPayload && rawPayload.markets ? rawPayload.markets : rawPayload;
	const fallbackNews = Array.isArray( rawPayload && rawPayload.fallback_news ) ? rawPayload.fallback_news : [];
	const defaultNewsUrl = typeof ( rawPayload && rawPayload.news_url ) === 'string' ? rawPayload.news_url : '/news/';

	const marketKeys = Object.keys( marketsMap );
	if ( ! marketKeys.length ) {
		return;
	}

	const i18n = Object.assign(
		{
			allLabel: 'الكل',
			assetCountSuffix: 'أصلاً',
			emptyState: 'لا توجد أصول مطابقة للبحث.',
			addWatch: '+ أضف للمراقبة',
			inWatch: '✓ في المراقبة',
			aboutPrefix: 'نبذة عن',
			allNewsPrefix: 'كل أخبار',
			baselineDay: 'إغلاق أمس',
			baselineWeek: 'بداية الأسبوع',
			baselineMonth: 'قبل شهر',
			baselineYear: 'بداية العام',
			baselineCopyPrefix: 'عن',
			defaultStat4: 'الكمية',
			defaultMeta3: 'القطاع',
			defaultMeta4: 'العملة',
		},
		window.alborsaMarkets || {}
	);

	// DOM references.
	const tabButtons = Array.from( root.querySelectorAll( '[data-alb-mkt-tab]' ) );
	const searchInput = root.querySelector( '[data-alb-mkt-search]' );
	const sortSelect = root.querySelector( '[data-alb-mkt-sort]' );
	const sectorsWrap = root.querySelector( '[data-alb-mkt-sectors]' );
	const countEl = root.querySelector( '[data-alb-mkt-count]' );
	const tbody = root.querySelector( '[data-alb-mkt-tbody]' );

	const prevBtn = root.querySelector( '[data-alb-mkt-prev]' );
	const prevLabel = root.querySelector( '[data-alb-mkt-prev-label]' );
	const nextBtn = root.querySelector( '[data-alb-mkt-next]' );
	const nextLabel = root.querySelector( '[data-alb-mkt-next-label]' );
	const posEl = root.querySelector( '[data-alb-mkt-pos]' );

	const cardName = root.querySelector( '[data-alb-card-name]' );
	const cardSymbol = root.querySelector( '[data-alb-card-symbol]' );
	const cardMarket = root.querySelector( '[data-alb-card-market]' );
	const cardUnit = root.querySelector( '[data-alb-card-unit]' );
	const cardPrice = root.querySelector( '[data-alb-card-price]' );
	const cardDelta = root.querySelector( '[data-alb-card-delta]' );
	const cardChange = root.querySelector( '[data-alb-card-change]' );
	const cardPct = root.querySelector( '[data-alb-card-pct]' );
	const cardBaselineCopy = root.querySelector( '[data-alb-card-baseline-copy]' );
	const cardBaselineLegend = root.querySelector( '[data-alb-card-baseline-legend]' );
	const periodButtons = Array.from( root.querySelectorAll( '[data-alb-period]' ) );
	const chartHost = root.querySelector( '[data-alb-mkt-chart]' );

	const statPrev = root.querySelector( '[data-alb-stat-prev]' );
	const statHigh = root.querySelector( '[data-alb-stat-high]' );
	const statLow = root.querySelector( '[data-alb-stat-low]' );
	const stat4Label = root.querySelector( '[data-alb-stat4-label]' );
	const stat4Value = root.querySelector( '[data-alb-stat4-value]' );
	const watchBtn = root.querySelector( '[data-alb-watch-btn]' );

	const aboutTitle = root.querySelector( '[data-alb-about-title]' );
	const aboutDesc = root.querySelector( '[data-alb-about-desc]' );
	const metaSymbol = root.querySelector( '[data-alb-meta-symbol]' );
	const metaExchange = root.querySelector( '[data-alb-meta-exchange]' );
	const meta3Label = root.querySelector( '[data-alb-meta3-label]' );
	const meta3Value = root.querySelector( '[data-alb-meta3-value]' );
	const meta4Label = root.querySelector( '[data-alb-meta4-label]' );
	const meta4Value = root.querySelector( '[data-alb-meta4-value]' );
	const newsListEl = root.querySelector( '[data-alb-mkt-news-list]' );
	const aboutNewsLink = root.querySelector( '[data-alb-about-news-link]' );

	const state = {
		marketKey: marketKeys[ 0 ],
		sector: '',
		query: '',
		sort: 'volume',
		period: 'day',
		selectedSymbol: '',
		filteredAssets: [],
		watchlist: loadWatchlist(),
	};

	// Honor optional ?market=<key> and ?symbol=<SYM> query parameters on load.
	try {
		const params = new URLSearchParams( window.location.search );
		const requested = params.get( 'market' );
		if ( requested && Object.prototype.hasOwnProperty.call( marketsMap, requested ) ) {
			state.marketKey = requested;
		}
		const requestedSymbol = params.get( 'symbol' );
		if ( requestedSymbol ) {
			state.selectedSymbol = requestedSymbol.trim().toUpperCase();
		}
	} catch ( err ) {
		// Ignore malformed URLs.
	}

	function loadWatchlist() {
		try {
			const raw = window.localStorage.getItem( WATCHLIST_KEY );
			const parsed = JSON.parse( raw || '[]' );
			return new Set( Array.isArray( parsed ) ? parsed : [] );
		} catch ( err ) {
			return new Set();
		}
	}

	function saveWatchlist() {
		try {
			window.localStorage.setItem( WATCHLIST_KEY, JSON.stringify( Array.from( state.watchlist ) ) );
		} catch ( err ) {
			// Ignore storage quota / private mode failures.
		}
	}

	function createSvgEl( tag, attrs ) {
		const el = document.createElementNS( SVG_NS, tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				el.setAttribute( key, String( attrs[ key ] ) );
			} );
		}
		return el;
	}

	function buildSparkPoints( series ) {
		if ( ! Array.isArray( series ) || series.length < 2 ) {
			return '2,12 78,12';
		}
		const nums = series.map( Number );
		const min = Math.min.apply( null, nums );
		const max = Math.max.apply( null, nums );
		const range = Math.max( 0.0001, max - min );
		return nums
			.map( function ( val, idx ) {
				const x = ( 2 + ( 76 / ( nums.length - 1 ) ) * idx ).toFixed( 1 );
				const y = ( 21 - ( ( val - min ) / range ) * 18 ).toFixed( 1 );
				return x + ',' + y;
			} )
			.join( ' ' );
	}

	function formatAxisNumber( value, referencePrice ) {
		const absRef = Math.abs( Number( referencePrice ) || value );
		let decimals = 2;
		if ( absRef >= 1000 ) {
			decimals = 0;
		} else if ( absRef < 10 ) {
			decimals = 4;
		}
		try {
			return Number( value ).toLocaleString( 'en-US', {
				minimumFractionDigits: decimals,
				maximumFractionDigits: decimals,
			} );
		} catch ( err ) {
			return Number( value ).toFixed( decimals );
		}
	}

	function getPeriodConfig( asset, period ) {
		const price = Number( asset.price ) || 100;
		const prev = Number( asset.prev_close_num ) || price;
		const baseSpark = Array.isArray( asset.spark ) && asset.spark.length >= 2 ? asset.spark.map( Number ) : [ prev, price ];

		if ( period === 'day' ) {
			return {
				series: baseSpark,
				baseline: prev,
				baselineLabel: i18n.baselineDay,
				xLabels: [ '10:00', '11:00', '12:00', '13:00', '14:00', '15:00' ],
			};
		}

		// Deterministic multi-period curve derived from asset symbol + sparkline shape.
		const seed = String( asset.symbol || 'A' )
			.split( '' )
			.reduce( function ( acc, ch ) {
				return acc + ch.charCodeAt( 0 );
			}, 0 );
		const factor = period === 'week' ? 0.024 : period === 'month' ? 0.058 : 0.14;
		const trend = Number( asset.pct ) >= 0 ? 1 : -1;
		const pointsCount = period === 'week' ? 10 : period === 'month' ? 14 : 16;
		const startVal = price * ( 1 - trend * factor * 0.72 );
		const series = [];

		for ( let i = 0; i < pointsCount; i++ ) {
			const t = i / ( pointsCount - 1 );
			const wave = Math.sin( t * Math.PI * 2.4 + ( seed % 7 ) ) * price * factor * 0.22;
			const val = i === pointsCount - 1 ? price : startVal + ( price - startVal ) * t + wave;
			series.push( Number( val.toFixed( 4 ) ) );
		}

		if ( period === 'week' ) {
			return {
				series: series,
				baseline: startVal,
				baselineLabel: i18n.baselineWeek,
				xLabels: [ 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس' ],
			};
		}
		if ( period === 'month' ) {
			return {
				series: series,
				baseline: startVal,
				baselineLabel: i18n.baselineMonth,
				xLabels: [ 'أسبوع 1', 'أسبوع 2', 'أسبوع 3', 'أسبوع 4' ],
			};
		}
		return {
			series: series,
			baseline: startVal,
			baselineLabel: i18n.baselineYear,
			xLabels: [ 'يناير', 'أبريل', 'يوليو', 'أكتوبر', 'اليوم' ],
		};
	}

	function renderChart( asset ) {
		if ( ! chartHost || ! asset ) {
			return;
		}
		const cfg = getPeriodConfig( asset, state.period );
		const series = cfg.series;
		const baseline = cfg.baseline;

		if ( cardBaselineLegend ) {
			cardBaselineLegend.textContent = cfg.baselineLabel;
		}
		if ( cardBaselineCopy ) {
			cardBaselineCopy.textContent = i18n.baselineCopyPrefix + ' ' + cfg.baselineLabel;
		}

		const width = 412;
		const height = 148;
		const padLeft = 10;
		const padRight = 58;
		const padTop = 14;
		const padBottom = 26;
		const plotW = width - padLeft - padRight;
		const plotH = height - padTop - padBottom;

		const allValues = series.concat( [ baseline ] );
		let min = Math.min.apply( null, allValues );
		let max = Math.max.apply( null, allValues );
		const spread = Math.max( Math.abs( max - min ), Math.abs( Number( asset.price ) || 1 ) * 0.004 );
		min -= spread * 0.14;
		max += spread * 0.14;
		const range = Math.max( 0.0001, max - min );

		const toX = function ( idx ) {
			return padLeft + ( plotW / Math.max( 1, series.length - 1 ) ) * idx;
		};
		const toY = function ( val ) {
			return padTop + plotH - ( ( val - min ) / range ) * plotH;
		};

		const svg = createSvgEl( 'svg', {
			viewBox: '0 0 ' + width + ' ' + height,
			role: 'img',
			'aria-label': String( asset.name || '' ),
		} );

		// 3 horizontal guide lines + right-side numeric Y-axis labels (matching Figma layout).
		for ( let g = 0; g < 3; g++ ) {
			const ratio = g / 2;
			const yVal = max - ( max - min ) * ratio;
			const yPos = padTop + plotH * ratio;
			svg.appendChild(
				createSvgEl( 'line', {
					x1: padLeft,
					y1: yPos.toFixed( 1 ),
					x2: width - padRight,
					y2: yPos.toFixed( 1 ),
					class: 'alb-mkt-chart__grid',
				} )
			);
			const yLabel = createSvgEl( 'text', {
				x: width - padRight + 8,
				y: ( yPos + 3 ).toFixed( 1 ),
				class: 'alb-mkt-chart__label',
				'text-anchor': 'start',
			} );
			yLabel.textContent = formatAxisNumber( yVal, asset.price );
			svg.appendChild( yLabel );
		}

		// Dashed baseline.
		const baseY = toY( baseline );
		svg.appendChild(
			createSvgEl( 'line', {
				x1: padLeft,
				y1: baseY.toFixed( 1 ),
				x2: width - padRight,
				y2: baseY.toFixed( 1 ),
				class: 'alb-mkt-chart__baseline',
			} )
		);

		// Area polygon + stroke polyline.
		const coords = series.map( function ( val, idx ) {
			return [ toX( idx ), toY( val ) ];
		} );
		const linePoints = coords
			.map( function ( pt ) {
				return pt[ 0 ].toFixed( 1 ) + ',' + pt[ 1 ].toFixed( 1 );
			} )
			.join( ' ' );
		const areaPoints =
			linePoints +
			' ' +
			coords[ coords.length - 1 ][ 0 ].toFixed( 1 ) +
			',' +
			( padTop + plotH ).toFixed( 1 ) +
			' ' +
			coords[ 0 ][ 0 ].toFixed( 1 ) +
			',' +
			( padTop + plotH ).toFixed( 1 );

		svg.appendChild(
			createSvgEl( 'polygon', {
				points: areaPoints,
				class: 'alb-mkt-chart__area',
			} )
		);
		svg.appendChild(
			createSvgEl( 'polyline', {
				points: linePoints,
				class: 'alb-mkt-chart__line',
			} )
		);

		// Endpoint dot.
		const lastPt = coords[ coords.length - 1 ];
		svg.appendChild(
			createSvgEl( 'circle', {
				cx: lastPt[ 0 ].toFixed( 1 ),
				cy: lastPt[ 1 ].toFixed( 1 ),
				r: 3.5,
				class: 'alb-mkt-chart__dot',
			} )
		);

		// Bottom X-axis labels.
		const xLabels = cfg.xLabels;
		xLabels.forEach( function ( label, idx ) {
			const xPos = padLeft + ( plotW / Math.max( 1, xLabels.length - 1 ) ) * idx;
			const anchor = idx === 0 ? 'start' : idx === xLabels.length - 1 ? 'end' : 'middle';
			const xText = createSvgEl( 'text', {
				x: xPos.toFixed( 1 ),
				y: ( height - 6 ).toFixed( 1 ),
				class: 'alb-mkt-chart__label',
				'text-anchor': anchor,
			} );
			xText.textContent = label;
			svg.appendChild( xText );
		} );

		chartHost.replaceChildren( svg );
	}

	function renderSectors() {
		if ( ! sectorsWrap ) {
			return;
		}
		const market = marketsMap[ state.marketKey ];
		const sectors = Array.isArray( market && market.sectors ) ? market.sectors : [];
		const frag = document.createDocumentFragment();

		const allBtn = document.createElement( 'button' );
		allBtn.type = 'button';
		allBtn.className = 'alb-mkt-sector' + ( state.sector === '' ? ' is-active' : '' );
		allBtn.setAttribute( 'data-alb-sector', '' );
		allBtn.textContent = i18n.allLabel;
		frag.appendChild( allBtn );

		sectors.forEach( function ( sectorName ) {
			const btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'alb-mkt-sector' + ( state.sector === sectorName ? ' is-active' : '' );
			btn.setAttribute( 'data-alb-sector', sectorName );
			btn.textContent = sectorName;
			frag.appendChild( btn );
		} );

		sectorsWrap.replaceChildren( frag );
	}

	function computeFilteredAssets() {
		const market = marketsMap[ state.marketKey ];
		const list = Array.isArray( market && market.assets ) ? market.assets.slice() : [];
		const needle = state.query.trim().toLowerCase();

		const filtered = list.filter( function ( asset ) {
			if ( state.sector && asset.sector !== state.sector ) {
				return false;
			}
			if ( needle ) {
				const haystack = ( String( asset.name || '' ) + ' ' + String( asset.symbol || '' ) + ' ' + String( asset.sector || '' ) ).toLowerCase();
				if ( haystack.indexOf( needle ) === -1 ) {
					return false;
				}
			}
			return true;
		} );

		filtered.sort( function ( a, b ) {
			if ( state.sort === 'gainers' ) {
				return Number( b.pct ) - Number( a.pct );
			}
			if ( state.sort === 'losers' ) {
				return Number( a.pct ) - Number( b.pct );
			}
			if ( state.sort === 'price' ) {
				return Number( b.price ) - Number( a.price );
			}
			return Number( b.volume_num ) - Number( a.volume_num );
		} );

		state.filteredAssets = filtered;

		// Ensure selectedSymbol stays inside the current list if possible.
		const hasSelected = filtered.some( function ( item ) {
			return item.symbol === state.selectedSymbol;
		} );
		if ( ! hasSelected ) {
			state.selectedSymbol = filtered.length ? filtered[ 0 ].symbol : '';
		}
	}

	function buildRow( asset ) {
		const isDown = Number( asset.change ) < 0;
		const trendClass = isDown ? 'is-down' : 'is-up';
		const arrowGlyph = isDown ? '▼' : '▲';
		const isSelected = asset.symbol === state.selectedSymbol;

		const tr = document.createElement( 'tr' );
		tr.className = 'alb-mkt-row' + ( isSelected ? ' is-selected' : '' );
		tr.tabIndex = 0;
		tr.setAttribute( 'aria-selected', isSelected ? 'true' : 'false' );
		tr.setAttribute( 'data-alb-asset-symbol', String( asset.symbol || '' ) );

		// Col 1: Asset Name + Symbol.
		const thAsset = document.createElement( 'th' );
		thAsset.scope = 'row';
		thAsset.className = 'alb-mkt-cell-asset';
		const strongName = document.createElement( 'strong' );
		strongName.textContent = String( asset.name || '' );
		const smallSym = document.createElement( 'small' );
		smallSym.dir = 'ltr';
		smallSym.textContent = String( asset.symbol || '' );
		thAsset.appendChild( strongName );
		thAsset.appendChild( smallSym );
		tr.appendChild( thAsset );

		// Col 2: Sparkline.
		const tdSpark = document.createElement( 'td' );
		tdSpark.className = 'alb-mkt-cell-spark';
		const sparkSvg = createSvgEl( 'svg', {
			viewBox: '0 0 80 24',
			width: 80,
			height: 24,
			fill: 'none',
			class: 'alb-mkt-spark ' + trendClass,
			'aria-hidden': 'true',
		} );
		sparkSvg.appendChild(
			createSvgEl( 'polyline', {
				points: buildSparkPoints( asset.spark ),
				stroke: 'currentColor',
				'stroke-width': '1.6',
				'stroke-linecap': 'round',
				'stroke-linejoin': 'round',
			} )
		);
		tdSpark.appendChild( sparkSvg );
		tr.appendChild( tdSpark );

		// Col 3: Price.
		const tdPrice = document.createElement( 'td' );
		tdPrice.className = 'alb-mkt-cell-price';
		tdPrice.dir = 'ltr';
		tdPrice.textContent = String( asset.price_fmt || '' );
		tr.appendChild( tdPrice );

		// Col 4: Change.
		const tdChange = document.createElement( 'td' );
		tdChange.className = 'alb-mkt-cell-change ' + trendClass;
		tdChange.dir = 'ltr';
		const chVal = document.createElement( 'span' );
		chVal.textContent = String( asset.change_fmt || '' );
		const chArr = document.createElement( 'span' );
		chArr.setAttribute( 'aria-hidden', 'true' );
		chArr.textContent = arrowGlyph;
		tdChange.appendChild( chVal );
		tdChange.appendChild( chArr );
		tr.appendChild( tdChange );

		// Col 5: Percent.
		const tdPct = document.createElement( 'td' );
		tdPct.className = 'alb-mkt-cell-pct ' + trendClass;
		tdPct.dir = 'ltr';
		const pctVal = document.createElement( 'span' );
		pctVal.textContent = String( asset.pct_fmt || '' );
		const pctArr = document.createElement( 'span' );
		pctArr.setAttribute( 'aria-hidden', 'true' );
		pctArr.textContent = arrowGlyph;
		tdPct.appendChild( pctVal );
		tdPct.appendChild( pctArr );
		tr.appendChild( tdPct );

		// Col 6: Volume.
		const tdVol = document.createElement( 'td' );
		tdVol.className = 'alb-mkt-cell-vol';
		tdVol.textContent = String( asset.volume_fmt || '—' );
		tr.appendChild( tdVol );

		return tr;
	}

	function renderTable() {
		if ( ! tbody ) {
			return;
		}
		if ( countEl ) {
			countEl.textContent = state.filteredAssets.length + ' ' + i18n.assetCountSuffix;
		}

		const frag = document.createDocumentFragment();
		if ( ! state.filteredAssets.length ) {
			const tr = document.createElement( 'tr' );
			const td = document.createElement( 'td' );
			td.colSpan = 6;
			td.className = 'alb-mkt-empty-cell';
			td.textContent = i18n.emptyState;
			tr.appendChild( td );
			frag.appendChild( tr );
			tbody.replaceChildren( frag );
			return;
		}

		state.filteredAssets.forEach( function ( asset ) {
			frag.appendChild( buildRow( asset ) );
		} );
		tbody.replaceChildren( frag );
	}

	function syncWatchButton( symbol ) {
		if ( ! watchBtn ) {
			return;
		}
		const watched = Boolean( symbol ) && state.watchlist.has( symbol );
		watchBtn.classList.toggle( 'is-watched', watched );
		watchBtn.setAttribute( 'aria-pressed', watched ? 'true' : 'false' );
		watchBtn.textContent = watched ? i18n.inWatch : i18n.addWatch;
	}

	function renderDetailAndAbout() {
		const market = marketsMap[ state.marketKey ];
		const list = state.filteredAssets;
		const idx = list.findIndex( function ( item ) {
			return item.symbol === state.selectedSymbol;
		} );
		const asset = idx >= 0 ? list[ idx ] : null;

		// Prev / Next nav.
		const prevAsset = idx > 0 ? list[ idx - 1 ] : null;
		const nextAsset = idx >= 0 && idx < list.length - 1 ? list[ idx + 1 ] : null;

		if ( prevBtn ) {
			prevBtn.disabled = ! prevAsset;
		}
		if ( prevLabel ) {
			prevLabel.textContent = prevAsset ? String( prevAsset.name ) : '—';
		}
		if ( nextBtn ) {
			nextBtn.disabled = ! nextAsset;
		}
		if ( nextLabel ) {
			nextLabel.textContent = nextAsset ? String( nextAsset.name ) : '—';
		}
		if ( posEl ) {
			posEl.textContent = list.length && idx >= 0 ? idx + 1 + ' / ' + list.length : '0 / 0';
		}

		if ( ! asset ) {
			return;
		}

		const isDown = Number( asset.change ) < 0;
		const arrowGlyph = isDown ? '▼' : '▲';

		if ( cardName ) {
			cardName.textContent = String( asset.name || '' );
		}
		if ( cardSymbol ) {
			cardSymbol.textContent = String( asset.symbol || '' );
		}
		if ( cardMarket ) {
			cardMarket.textContent = String( ( market && market.label ) || '' );
		}
		if ( cardUnit ) {
			cardUnit.textContent = String( asset.unit || '' );
		}
		if ( cardPrice ) {
			cardPrice.textContent = String( asset.price_fmt || '' );
		}
		if ( cardDelta ) {
			cardDelta.classList.toggle( 'is-down', isDown );
			cardDelta.classList.toggle( 'is-up', ! isDown );
		}
		if ( cardChange ) {
			cardChange.textContent = String( asset.change_fmt || '' ) + ' ' + arrowGlyph;
		}
		if ( cardPct ) {
			cardPct.textContent = String( asset.pct_fmt || '' ) + ' ' + arrowGlyph;
		}

		if ( statPrev ) {
			statPrev.textContent = String( asset.prev_close || '—' );
		}
		if ( statHigh ) {
			statHigh.textContent = String( asset.high || '—' );
		}
		if ( statLow ) {
			statLow.textContent = String( asset.low || '—' );
		}
		if ( stat4Label ) {
			stat4Label.textContent = String( asset.stat4_label || i18n.defaultStat4 );
		}
		if ( stat4Value ) {
			stat4Value.textContent = String( asset.stat4_value || '—' );
		}

		syncWatchButton( asset.symbol );
		renderChart( asset );

		// Sync #asset-about section.
		if ( aboutTitle ) {
			aboutTitle.textContent = i18n.aboutPrefix + ' ' + String( asset.name || '' );
		}
		if ( aboutDesc ) {
			aboutDesc.textContent = String( asset.description || '' );
		}
		if ( metaSymbol ) {
			metaSymbol.textContent = String( asset.symbol || '' );
		}
		if ( metaExchange ) {
			metaExchange.textContent = String( ( market && market.exchange ) || '' );
		}
		if ( meta3Label ) {
			meta3Label.textContent = String( asset.meta3_label || i18n.defaultMeta3 );
		}
		if ( meta3Value ) {
			meta3Value.textContent = String( asset.meta3_value || '—' );
		}
		if ( meta4Label ) {
			meta4Label.textContent = String( asset.meta4_label || i18n.defaultMeta4 );
		}
		if ( meta4Value ) {
			meta4Value.textContent = String( asset.currency || '—' );
		}
		if ( aboutNewsLink ) {
			aboutNewsLink.textContent = i18n.allNewsPrefix + ' ' + String( asset.name || '' );
			aboutNewsLink.href = asset.url ? String( asset.url ) : defaultNewsUrl;
		}

		if ( newsListEl ) {
			const assetNews = Array.isArray( asset.related_news ) && asset.related_news.length ? asset.related_news : fallbackNews;
			const newsFrag = document.createDocumentFragment();
			assetNews.slice( 0, 4 ).forEach( function ( item ) {
				const li = document.createElement( 'li' );
				const link = document.createElement( 'a' );
				link.href = item && item.url ? String( item.url ) : defaultNewsUrl;
				const timeEl = document.createElement( 'small' );
				timeEl.textContent = String( ( item && item.time ) || '' );
				const titleEl = document.createElement( 'strong' );
				titleEl.textContent = String( ( item && item.title ) || '' );
				link.appendChild( timeEl );
				link.appendChild( titleEl );
				li.appendChild( link );
				newsFrag.appendChild( li );
			} );
			newsListEl.replaceChildren( newsFrag );
		}
	}

	function syncTabStates() {
		tabButtons.forEach( function ( btn ) {
			const active = btn.getAttribute( 'data-alb-mkt-tab' ) === state.marketKey;
			btn.classList.toggle( 'is-active', active );
			btn.setAttribute( 'aria-selected', active ? 'true' : 'false' );
		} );
	}

	function selectAssetBySymbol( symbol ) {
		if ( ! symbol || symbol === state.selectedSymbol ) {
			return;
		}
		state.selectedSymbol = symbol;
		if ( tbody ) {
			Array.from( tbody.querySelectorAll( 'tr[data-alb-asset-symbol]' ) ).forEach( function ( row ) {
				const matched = row.getAttribute( 'data-alb-asset-symbol' ) === symbol;
				row.classList.toggle( 'is-selected', matched );
				row.setAttribute( 'aria-selected', matched ? 'true' : 'false' );
			} );
		}
		renderDetailAndAbout();
	}

	function renderAll() {
		syncTabStates();
		renderSectors();
		computeFilteredAssets();
		renderTable();
		renderDetailAndAbout();
	}

	// Event Listeners.
	tabButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			const nextKey = btn.getAttribute( 'data-alb-mkt-tab' );
			if ( ! nextKey || nextKey === state.marketKey || ! marketsMap[ nextKey ] ) {
				return;
			}
			state.marketKey = nextKey;
			state.sector = '';
			state.query = '';
			state.selectedSymbol = '';
			if ( searchInput ) {
				searchInput.value = '';
			}
			renderAll();
		} );
	} );

	if ( sectorsWrap ) {
		sectorsWrap.addEventListener( 'click', function ( event ) {
			const target = event.target instanceof Element ? event.target.closest( '[data-alb-sector]' ) : null;
			if ( ! target ) {
				return;
			}
			state.sector = target.getAttribute( 'data-alb-sector' ) || '';
			renderSectors();
			computeFilteredAssets();
			renderTable();
			renderDetailAndAbout();
		} );
	}

	if ( searchInput ) {
		searchInput.addEventListener( 'input', function () {
			state.query = searchInput.value || '';
			computeFilteredAssets();
			renderTable();
			renderDetailAndAbout();
		} );
	}

	if ( sortSelect ) {
		sortSelect.addEventListener( 'change', function () {
			state.sort = sortSelect.value || 'volume';
			computeFilteredAssets();
			renderTable();
			renderDetailAndAbout();
		} );
	}

	if ( tbody ) {
		tbody.addEventListener( 'click', function ( event ) {
			const row = event.target instanceof Element ? event.target.closest( 'tr[data-alb-asset-symbol]' ) : null;
			if ( row ) {
				selectAssetBySymbol( row.getAttribute( 'data-alb-asset-symbol' ) || '' );
			}
		} );

		tbody.addEventListener( 'keydown', function ( event ) {
			if ( event.key !== 'Enter' && event.key !== ' ' ) {
				return;
			}
			const row = event.target instanceof Element ? event.target.closest( 'tr[data-alb-asset-symbol]' ) : null;
			if ( row ) {
				event.preventDefault();
				selectAssetBySymbol( row.getAttribute( 'data-alb-asset-symbol' ) || '' );
			}
		} );
	}

	if ( prevBtn ) {
		prevBtn.addEventListener( 'click', function () {
			const idx = state.filteredAssets.findIndex( function ( item ) {
				return item.symbol === state.selectedSymbol;
			} );
			if ( idx > 0 ) {
				selectAssetBySymbol( state.filteredAssets[ idx - 1 ].symbol );
			}
		} );
	}

	if ( nextBtn ) {
		nextBtn.addEventListener( 'click', function () {
			const idx = state.filteredAssets.findIndex( function ( item ) {
				return item.symbol === state.selectedSymbol;
			} );
			if ( idx >= 0 && idx < state.filteredAssets.length - 1 ) {
				selectAssetBySymbol( state.filteredAssets[ idx + 1 ].symbol );
			}
		} );
	}

	periodButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			const period = btn.getAttribute( 'data-alb-period' );
			if ( ! period || period === state.period ) {
				return;
			}
			state.period = period;
			periodButtons.forEach( function ( item ) {
				const active = item.getAttribute( 'data-alb-period' ) === period;
				item.classList.toggle( 'is-active', active );
				item.setAttribute( 'aria-selected', active ? 'true' : 'false' );
			} );
			const asset = state.filteredAssets.find( function ( item ) {
				return item.symbol === state.selectedSymbol;
			} );
			if ( asset ) {
				renderChart( asset );
			}
		} );
	} );

	if ( watchBtn ) {
		watchBtn.addEventListener( 'click', function () {
			if ( ! state.selectedSymbol ) {
				return;
			}
			if ( state.watchlist.has( state.selectedSymbol ) ) {
				state.watchlist.delete( state.selectedSymbol );
			} else {
				state.watchlist.add( state.selectedSymbol );
			}
			saveWatchlist();
			syncWatchButton( state.selectedSymbol );
		} );
	}

	// Initial render (hydrates SVG chart and honors any ?market=... query param).
	renderAll();
} )();
