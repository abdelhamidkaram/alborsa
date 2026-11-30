(function () {
	'use strict';

	const strings = Object.assign(
		{
			calcInvalid: 'أدخل قيماً موجبة مع اختلاف سعر الدخول عن وقف الخسارة.',
			calcStopEqual: 'يجب أن يختلف سعر وقف الخسارة عن سعر الدخول.',
			newsletterInvalid: 'أدخل بريداً إلكترونياً صحيحاً للمتابعة.',
			newsletterPreview: 'وضع المعاينة: لم يُحفظ البريد الإلكتروني. يُفعّل الاشتراك الفعلي بعد ربط مزود النشرة المعتمد.',
			fromPrefix: 'عن',
		},
		window.alborsaHome || {}
	);

	function formatNumber(value, decimals) {
		if (!Number.isFinite(value)) {
			return '—';
		}

		const fixed = value.toFixed(decimals);
		const parts = fixed.split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');

		return parts.length > 1 ? parts[0] + '.' + parts[1] : parts[0];
	}

	function parseInputNumber(raw) {
		const normalized = String(raw || '')
			.replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
			.replace(/[٬,،\s]/g, '')
			.trim();

		if (!normalized || !/^-?\d+(?:\.\d+)?$/.test(normalized)) {
			return Number.NaN;
		}

		return Number(normalized);
	}

	function initializeMarketBoard() {
		const board = document.querySelector('[data-market-board-preview]');
		const jsonScript = board ? board.querySelector('[data-market-preview-json]') : null;

		if (!board || !jsonScript) {
			return;
		}

		let markets = [];
		try {
			markets = JSON.parse(jsonScript.textContent || '[]');
		} catch (error) {
			return;
		}

		if (!Array.isArray(markets) || !markets.length) {
			return;
		}

		const titleEl = board.querySelector('[data-board-title]');
		const symbolEl = board.querySelector('[data-board-symbol]');
		const priceEl = board.querySelector('[data-board-price]');
		const absEl = board.querySelector('[data-board-abs]');
		const pctEl = board.querySelector('[data-board-pct]');
		const captionEl = board.querySelector('[data-board-baseline-caption]');
		const legendLabelEl = board.querySelector('[data-board-legend-label]');
		const prevCloseEl = board.querySelector('[data-board-prev-close]');
		const highEl = board.querySelector('[data-board-high]');
		const lowEl = board.querySelector('[data-board-low]');
		const volumeEl = board.querySelector('[data-board-volume]');
		const lineEl = board.querySelector('[data-chart-line]');
		const baselineEl = board.querySelector('[data-chart-baseline]');
		const dotEl = board.querySelector('[data-chart-dot]');
		const pricesAxisEl = board.querySelector('[data-chart-prices]');
		const timesAxisEl = board.querySelector('[data-chart-times]');
		const periodButtons = Array.from(board.querySelectorAll('[data-board-period]'));
		const marketButtons = Array.from(board.querySelectorAll('[data-board-market-index]'));

		let currentMarketIndex = 0;
		let currentPeriod = 'day';

		function updateChart(points, prevClose, times, decimals, customAxis) {
			if (!Array.isArray(points) || points.length < 2) {
				return;
			}

			let maxVal;
			let minVal;
			let axisSteps;

			if (Array.isArray(customAxis) && customAxis.length === 4) {
				axisSteps = customAxis;
				maxVal = customAxis[0];
				minVal = customAxis[3];
			} else {
				const allValues = points.concat(Number.isFinite(prevClose) ? [prevClose] : []);
				const rawMin = Math.min.apply(null, allValues);
				const rawMax = Math.max.apply(null, allValues);
				const span = rawMax - rawMin || 1;
				const pad = span * 0.12;
				maxVal = rawMax + pad;
				minVal = rawMin - pad;
				axisSteps = [0, 1, 2, 3].map((i) => maxVal - ((maxVal - minVal) * i) / 3);
			}

			const range = maxVal - minVal || 1;
			const toY = (val) => Math.max(6, Math.min(164, 10 + ((maxVal - val) / range) * 150));
			const lastIdx = points.length - 1;
			const coords = [];
			let lastX = 712;
			let lastY = 85;

			points.forEach((val, idx) => {
				const x = 4 + (708 * idx) / lastIdx;
				const y = toY(val);
				coords.push(x.toFixed(2) + ',' + y.toFixed(2));
				lastX = x;
				lastY = y;
			});

			if (lineEl) {
				lineEl.setAttribute('points', coords.join(' '));
			}

			if (baselineEl && Number.isFinite(prevClose)) {
				const baseY = Math.max(10, Math.min(160, toY(prevClose)));
				baselineEl.setAttribute('d', 'M0 ' + baseY.toFixed(2) + 'H720');
			}

			if (dotEl) {
				dotEl.style.left = ((lastX / 720) * 100).toFixed(2) + '%';
				dotEl.style.top = ((lastY / 170) * 100).toFixed(2) + '%';
			}

			if (pricesAxisEl) {
				const axisDecimals = decimals >= 4 ? 4 : 0;
				pricesAxisEl.replaceChildren();
				axisSteps.forEach((stepVal) => {
					const spanEl = document.createElement('span');
					spanEl.textContent = formatNumber(stepVal, axisDecimals);
					pricesAxisEl.append(spanEl);
				});
			}

			if (timesAxisEl && Array.isArray(times)) {
				timesAxisEl.replaceChildren();
				times.forEach((label) => {
					const spanEl = document.createElement('span');
					spanEl.textContent = String(label);
					timesAxisEl.append(spanEl);
				});
			}
		}

		function renderBoard() {
			const market = markets[currentMarketIndex];
			if (!market) {
				return;
			}

			const decimals = Number.isInteger(market.decimals) ? market.decimals : 2;
			const periodData = (market.periods && market.periods[currentPeriod]) || {
				times: ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00'],
				baseline_label: 'إغلاق أمس',
				change: market.change || '+0.00%',
				abs: market.absolute_change || '0',
				previous_close: market.previous_close,
				points: market.intraday || [],
			};

			const changeStr = String(periodData.change || market.change || '0%');
			const isDown = changeStr.startsWith('-');
			const deltaClass = isDown ? 'quote-value--down' : 'quote-value--up';
			const arrow = isDown ? ' ▼' : ' ▲';

			if (titleEl) {
				titleEl.textContent = market.full_title || market.title || '';
			}
			if (symbolEl) {
				symbolEl.textContent = market.symbol || '';
			}
			if (priceEl) {
				priceEl.textContent = market.price || '—';
			}
			if (absEl) {
				absEl.textContent = String(periodData.abs || market.absolute_change || '—') + arrow;
				absEl.classList.remove('quote-value--up', 'quote-value--down');
				absEl.classList.add(deltaClass);
			}
			if (pctEl) {
				pctEl.textContent = changeStr + arrow;
				pctEl.classList.remove('quote-value--up', 'quote-value--down');
				pctEl.classList.add(deltaClass);
			}
			if (captionEl && periodData.baseline_label) {
				captionEl.textContent = strings.fromPrefix + ' ' + periodData.baseline_label;
			}
			if (legendLabelEl && periodData.baseline_label) {
				legendLabelEl.textContent = periodData.baseline_label;
			}
			if (prevCloseEl) {
				prevCloseEl.textContent = formatNumber(Number(market.previous_close), decimals);
			}
			if (highEl) {
				highEl.textContent = formatNumber(Number(market.high), decimals);
			}
			if (lowEl) {
				lowEl.textContent = formatNumber(Number(market.low), decimals);
			}
			if (volumeEl) {
				volumeEl.textContent = market.volume || '—';
			}

			updateChart(periodData.points, Number(periodData.previous_close), periodData.times, decimals, periodData.axis);

			marketButtons.forEach((button) => {
				const isCurrent = Number(button.getAttribute('data-board-market-index')) === currentMarketIndex;
				button.classList.toggle('is-active', isCurrent);
				button.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
			});

			periodButtons.forEach((button) => {
				const isCurrent = button.getAttribute('data-board-period') === currentPeriod;
				button.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
			});
		}

		marketButtons.forEach((button) => {
			button.addEventListener('click', () => {
				const idx = Number(button.getAttribute('data-board-market-index'));
				if (Number.isInteger(idx) && idx >= 0 && idx < markets.length) {
					currentMarketIndex = idx;
					renderBoard();
				}
			});
		});

		periodButtons.forEach((button) => {
			button.addEventListener('click', () => {
				const period = button.getAttribute('data-board-period');
				if (period) {
					currentPeriod = period;
					renderBoard();
				}
			});
		});

		const countryRail = document.querySelector('[data-country-rail]');
		if (countryRail) {
			const countryButtons = Array.from(countryRail.querySelectorAll('[data-country-code]'));
			countryButtons.forEach((button) => {
				button.addEventListener('click', () => {
					countryButtons.forEach((other) => {
						const active = other === button;
						other.classList.toggle('is-current', active);
						other.setAttribute('aria-pressed', active ? 'true' : 'false');
					});

					const targetMarket = button.getAttribute('data-country-market');
					const matchedIndex = markets.findIndex((item) => item.symbol === targetMarket);
					if (matchedIndex >= 0 && matchedIndex !== currentMarketIndex) {
						currentMarketIndex = matchedIndex;
						renderBoard();
					}
				});
			});
		}
	}

	function initializePositionCalculator() {
		const card = document.querySelector('[data-home-position-calc]');
		if (!card) {
			return;
		}

		const inputs = {
			capital: card.querySelector('input[name="capital"]'),
			risk: card.querySelector('input[name="risk"]'),
			entry: card.querySelector('input[name="entry"]'),
			stop: card.querySelector('input[name="stop"]'),
		};

		const sharesEl = card.querySelector('[data-calc-shares]');
		const riskAmountEl = card.querySelector('[data-calc-risk-amount]');
		const positionValueEl = card.querySelector('[data-calc-position-value]');
		const errorEl = card.querySelector('[data-calc-error]');
		const resetBtn = card.querySelector('[data-calc-reset]');

		function showError(message) {
			if (sharesEl) {
				sharesEl.textContent = '—';
			}
			if (riskAmountEl) {
				riskAmountEl.textContent = '—';
			}
			if (positionValueEl) {
				positionValueEl.textContent = '—';
			}
			if (errorEl) {
				errorEl.textContent = message;
				errorEl.hidden = false;
			}
		}

		function recalculate() {
			const capital = parseInputNumber(inputs.capital ? inputs.capital.value : '');
			const riskPercent = parseInputNumber(inputs.risk ? inputs.risk.value : '');
			const entry = parseInputNumber(inputs.entry ? inputs.entry.value : '');
			const stop = parseInputNumber(inputs.stop ? inputs.stop.value : '');

			if (!Number.isFinite(capital) || !Number.isFinite(riskPercent) || !Number.isFinite(entry) || !Number.isFinite(stop)) {
				showError(strings.calcInvalid);
				return;
			}

			if (capital <= 0 || riskPercent <= 0 || riskPercent > 100 || entry <= 0 || stop < 0) {
				showError(strings.calcInvalid);
				return;
			}

			const riskPerShare = Math.abs(entry - stop);
			if (riskPerShare <= 0) {
				showError(strings.calcStopEqual);
				return;
			}

			const riskAmount = capital * (riskPercent / 100);
			const shares = Math.floor(riskAmount / riskPerShare);
			const positionValue = Math.round(shares * entry);

			if (errorEl) {
				errorEl.hidden = true;
				errorEl.textContent = '';
			}
			if (sharesEl) {
				sharesEl.textContent = formatNumber(shares, 0);
			}
			if (riskAmountEl) {
				riskAmountEl.textContent = formatNumber(Math.round(riskAmount), 0);
			}
			if (positionValueEl) {
				positionValueEl.textContent = formatNumber(positionValue, 0);
			}
		}

		Object.values(inputs).forEach((input) => {
			if (input) {
				input.addEventListener('input', recalculate);
			}
		});

		if (resetBtn) {
			resetBtn.addEventListener('click', () => {
				Object.values(inputs).forEach((input) => {
					if (input) {
						input.value = input.getAttribute('data-default') || '';
					}
				});
				recalculate();
			});
		}

		recalculate();
	}

	function initializeActiveStocksToggle() {
		const toggle = document.querySelector('[data-home-active-toggle]');
		const tableWrap = document.querySelector('[data-home-active-table]');

		if (!toggle || !tableWrap) {
			return;
		}

		const textEl = toggle.querySelector('[data-toggle-text]');

		toggle.addEventListener('click', () => {
			const expanded = toggle.getAttribute('aria-expanded') === 'true';
			const nextExpanded = !expanded;

			toggle.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');
			tableWrap.classList.toggle('is-expanded', nextExpanded);

			if (textEl) {
				textEl.textContent = nextExpanded
					? toggle.getAttribute('data-label-less') || 'عرض أقل'
					: toggle.getAttribute('data-label-more') || 'عرض الكل';
			}
		});
	}

	function initializeNewsletterPreview() {
		const form = document.querySelector('[data-home-newsletter-form]');
		if (!form) {
			return;
		}

		const input = form.querySelector('input[type="email"]');
		const status = form.parentElement ? form.parentElement.querySelector('[data-newsletter-status]') : null;

		form.addEventListener('submit', (event) => {
			event.preventDefault();
			if (!input || !status) {
				return;
			}

			const email = input.value.trim();
			const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

			status.hidden = false;
			status.classList.remove('is-error', 'is-info');

			if (!valid) {
				input.setAttribute('aria-invalid', 'true');
				status.classList.add('is-error');
				status.textContent = strings.newsletterInvalid;
				input.focus();
				return;
			}

			input.removeAttribute('aria-invalid');
			status.classList.add('is-info');
			status.textContent = strings.newsletterPreview;
		});
	}

	initializeMarketBoard();
	initializePositionCalculator();
	initializeActiveStocksToggle();
	initializeNewsletterPreview();
}());
