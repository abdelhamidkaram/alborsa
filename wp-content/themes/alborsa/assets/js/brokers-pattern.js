(function () {
	'use strict';

	var config = window.alborsaBrokersPattern || {};
	var labels = {
		resetFilters: config.resetFilters || 'مسح الفلاتر',
		emptyState: config.emptyState || 'لا يوجد وسطاء يطابقون معايير التصفية الحالية.',
		addCompare: config.addCompare || '+ قارن',
		inCompare: config.inCompare || 'مُختار',
		compareNow: config.compareNow || 'قارن الآن',
		clearCompare: config.clearCompare || 'مسح',
		removeItem: config.removeItem || 'إزالة من المقارنة',
		selectMore: config.selectMore || 'اختر وسيطين على الأقل للمقارنة.',
		maxCompare: config.maxCompare || 'يمكن مقارنة 3 وسطاء كحد أقصى.',
		compareTitle: config.compareTitle || 'مقارنة الوسطاء المختارين',
		close: config.close || 'إغلاق',
		sortLabel: config.sortLabel || 'ترتيب الوسطاء',
		sortRating: config.sortRating || 'الأعلى تقييماً',
		sortCommission: config.sortCommission || 'أقل عمولة',
		sortDeposit: config.sortDeposit || 'أقل إيداع',
		colField: config.colField || 'المعيار',
		colType: config.colType || 'نوع الوسيط',
		colScore: config.colScore || 'التقييم',
		colDeposit: config.colDeposit || 'الحد الأدنى',
		colCommission: config.colCommission || 'العمولة',
		colPlatforms: config.colPlatforms || 'المنصات',
		colFeatures: config.colFeatures || 'المزايا'
	};

	var MAX_COMPARE = 3;

	function normalizeText(value) {
		return String(value || '')
			.trim()
			.toLowerCase()
			.replace(/[أإآ]/g, 'ا')
			.replace(/ة/g, 'ه')
			.replace(/ى/g, 'ي')
			.replace(/\s+/g, ' ');
	}

	function toWesternDigits(value) {
		var arabicDigits = '٠١٢٣٤٥٦٧٨٩';
		return String(value || '').replace(/[٠-٩]/g, function (char) {
			return String(arabicDigits.indexOf(char));
		});
	}

	function parseNumber(value, fallback) {
		var clean = toWesternDigits(value).replace(/,/g, '');
		var match = clean.match(/-?\d+(?:\.\d+)?/);
		if (!match) {
			return fallback;
		}
		var parsed = parseFloat(match[0]);
		return Number.isNaN(parsed) ? fallback : parsed;
	}

	function parseDepositSar(value) {
		var normalized = normalizeText(value);
		if (normalized.indexOf('بلا حد') !== -1 || normalized.indexOf('بدون حد') !== -1) {
			return 0;
		}
		var amount = parseNumber(value, Number.POSITIVE_INFINITY);
		if (!Number.isFinite(amount)) {
			return amount;
		}
		if (
			normalized.indexOf('دولار') !== -1 ||
			normalized.indexOf('$') !== -1 ||
			normalized.indexOf('usd') !== -1
		) {
			return amount * 3.75;
		}
		return amount;
	}

	function getDirectLabelText(element) {
		var clone = element.cloneNode(true);
		var smalls = clone.querySelectorAll('small');
		smalls.forEach(function (node) {
			node.remove();
		});
		return clone.textContent.trim();
	}

	function extractRowModel(row, index) {
		var nameEl = row.querySelector('.alb-bp-row__name');
		var typeEl = row.querySelector('.alb-bp-row__type');
		var scoreStrong = row.querySelector('.alb-bp-score-pill strong');
		var scorePill = row.querySelector('.alb-bp-score-pill');
		var metricValues = row.querySelectorAll('.alb-bp-row__metric-value');
		var tagNodes = row.querySelectorAll('.alb-bp-row__tags li');
		var tags = [];

		tagNodes.forEach(function (li) {
			var text = li.textContent.trim();
			if (text) {
				tags.push(text);
			}
		});

		var name = nameEl ? nameEl.textContent.trim() : '';
		var type = typeEl ? typeEl.textContent.trim() : '';
		var scoreText = scorePill ? scorePill.textContent.replace(/\s+/g, ' ').trim() : '';
		var scoreValue = parseNumber(scoreStrong ? scoreStrong.textContent : scoreText, 0);
		var deposit = metricValues[0] ? metricValues[0].textContent.trim() : '—';
		var commission = metricValues[1] ? metricValues[1].textContent.trim() : '—';
		var platforms = metricValues[2] ? metricValues[2].textContent.trim() : '—';
		var extraTerms = row.dataset.filterTerms || '';

		return {
			id: 'broker-' + index,
			index: index,
			el: row,
			name: name,
			type: type,
			typeNorm: normalizeText(type),
			tags: tags,
			score: scoreValue,
			scoreText: scoreText,
			deposit: deposit,
			depositSort: parseDepositSar(deposit),
			commission: commission,
			commissionSort: parseNumber(commission, Number.POSITIVE_INFINITY),
			platforms: platforms,
			searchText: normalizeText([name, type, platforms, tags.join(' '), extraTerms].join(' ')),
			compareBtn: null
		};
	}

	function initDirectory(root) {
		var listEl = root.querySelector('.alb-bp-list');
		if (!listEl) {
			return;
		}

		var rowNodes = Array.prototype.slice.call(listEl.querySelectorAll('.alb-bp-row'));
		if (!rowNodes.length) {
			return;
		}

		var rows = rowNodes.map(extractRowModel);
		var paginationEl = root.querySelector('.alb-bp-pagination');
		var heroCountEl = root.querySelector('.alb-bp-hero__subtitle strong:not([data-alb-broker-count])');
		if (heroCountEl) {
			heroCountEl.textContent = String(rows.length);
		}
		var state = {
			activeTab: '',
			sortBy: 'rating',
			selectedIds: []
		};

		// Empty state node inside list.
		var emptyEl = document.createElement('p');
		emptyEl.className = 'alb-bp-empty';
		emptyEl.setAttribute('role', 'status');
		emptyEl.hidden = true;
		emptyEl.textContent = labels.emptyState;
		listEl.appendChild(emptyEl);

		// 1. Enhance Category Tabs.
		var tabsContainer = root.querySelector('.alb-bp-tabs');
		var tabButtons = [];
		if (tabsContainer) {
			tabsContainer.setAttribute('role', 'tablist');
			var rawTabs = Array.prototype.slice.call(tabsContainer.querySelectorAll('.alb-bp-tab'));
			rawTabs.forEach(function (tabEl, idx) {
				var labelText = getDirectLabelText(tabEl);
				var normLabel = normalizeText(labelText);
				var isAll = idx === 0 || normLabel === normalizeText('الكل');
				var count = isAll
					? rows.length
					: rows.filter(function (row) {
							return row.typeNorm.indexOf(normLabel) !== -1;
						}).length;

				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'alb-bp-tab';
				btn.setAttribute('role', 'tab');
				btn.dataset.category = isAll ? '' : normLabel;

				var isActive = isAll;
				btn.classList.toggle('is-active', isActive);
				btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
				btn.tabIndex = isActive ? 0 : -1;

				btn.appendChild(document.createTextNode(labelText + ' '));
				var countEl = document.createElement('small');
				countEl.textContent = String(count);
				btn.appendChild(countEl);

				btn.addEventListener('click', function () {
					setActiveTab(btn);
				});

				btn.addEventListener('keydown', function (event) {
					var currentIndex = tabButtons.indexOf(btn);
					if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
						event.preventDefault();
						var delta = event.key === 'ArrowLeft' ? 1 : -1;
						var nextIndex = (currentIndex + delta + tabButtons.length) % tabButtons.length;
						tabButtons[nextIndex].focus();
						setActiveTab(tabButtons[nextIndex]);
					}
				});

				tabEl.replaceWith(btn);
				tabButtons.push(btn);
			});
		}

		function setActiveTab(selectedBtn) {
			state.activeTab = selectedBtn.dataset.category || '';
			tabButtons.forEach(function (btn) {
				var active = btn === selectedBtn;
				btn.classList.toggle('is-active', active);
				btn.setAttribute('aria-selected', active ? 'true' : 'false');
				btn.tabIndex = active ? 0 : -1;
			});
			applyFiltersAndSort();
		}

		// 2. Enhance Sort Select.
		var sortWrap = root.querySelector('.alb-bp-sort');
		if (sortWrap) {
			var sortValueEl = sortWrap.querySelector('.alb-bp-sort__value');
			if (sortValueEl) {
				var selectEl = document.createElement('select');
				selectEl.className = 'alb-bp-sort__select';
				selectEl.setAttribute('aria-label', labels.sortLabel);

				var options = [
					{ value: 'rating', text: labels.sortRating },
					{ value: 'commission', text: labels.sortCommission },
					{ value: 'deposit', text: labels.sortDeposit }
				];

				options.forEach(function (opt) {
					var optionEl = document.createElement('option');
					optionEl.value = opt.value;
					optionEl.textContent = opt.text;
					selectEl.appendChild(optionEl);
				});

				selectEl.addEventListener('change', function () {
					state.sortBy = selectEl.value;
					applyFiltersAndSort();
				});

				sortValueEl.replaceWith(selectEl);
			}
		}

		// 3. Enhance Filter Sidebar Checkboxes & Reset Button.
		var filtersAside = root.querySelector('.alb-bp-filters');
		var filterGroups = [];
		var resetBtn = null;

		if (filtersAside) {
			var filterTitle = filtersAside.querySelector('.alb-bp-filters__title');
			if (filterTitle) {
				var head = document.createElement('div');
				head.className = 'alb-bp-filters__head';
				filterTitle.parentNode.insertBefore(head, filterTitle);
				head.appendChild(filterTitle);

				resetBtn = document.createElement('button');
				resetBtn.type = 'button';
				resetBtn.className = 'alb-bp-filters__reset';
				resetBtn.hidden = true;
				resetBtn.textContent = labels.resetFilters;
				resetBtn.addEventListener('click', function () {
					filterGroups.forEach(function (group) {
						group.checkboxes.forEach(function (box) {
							box.checked = false;
						});
					});
					if (tabButtons.length) {
						setActiveTab(tabButtons[0]);
					} else {
						state.activeTab = '';
						applyFiltersAndSort();
					}
				});
				head.appendChild(resetBtn);
			}

			var groupNodes = Array.prototype.slice.call(
				filtersAside.querySelectorAll('.alb-bp-filter-group')
			);
			groupNodes.forEach(function (groupNode) {
				var checkboxes = [];
				var items = Array.prototype.slice.call(
					groupNode.querySelectorAll('.alb-bp-filter-list li')
				);

				items.forEach(function (li) {
					var text = li.textContent.trim();
					if (!text) {
						return;
					}
					li.classList.add('is-enhanced');
					while (li.firstChild) {
						li.removeChild(li.firstChild);
					}

					var label = document.createElement('label');
					label.className = 'alb-bp-filter-label';

					var input = document.createElement('input');
					input.type = 'checkbox';
					input.value = normalizeText(text);
					input.addEventListener('change', applyFiltersAndSort);

					var span = document.createElement('span');
					span.textContent = text;

					label.appendChild(input);
					label.appendChild(span);
					li.appendChild(label);
					checkboxes.push(input);
				});

				if (checkboxes.length) {
					filterGroups.push({ checkboxes: checkboxes });
				}
			});
		}

		// 4. Enhance Compare Buttons, Floating Tray & Dialog.
		var trayEl = document.createElement('div');
		trayEl.className = 'alb-bp-compare-tray';
		trayEl.setAttribute('role', 'region');
		trayEl.setAttribute('aria-label', labels.compareTitle);
		trayEl.hidden = true;

		var trayItemsEl = document.createElement('div');
		trayItemsEl.className = 'alb-bp-compare-tray__items';

		var trayNoteEl = document.createElement('span');
		trayNoteEl.className = 'alb-bp-compare-tray__note';
		trayNoteEl.setAttribute('role', 'status');
		trayNoteEl.setAttribute('aria-live', 'polite');

		var trayActionsEl = document.createElement('div');
		trayActionsEl.className = 'alb-bp-compare-tray__actions';

		var compareOpenBtn = document.createElement('button');
		compareOpenBtn.type = 'button';
		compareOpenBtn.className = 'alb-bp-compare-tray__btn';
		compareOpenBtn.textContent = labels.compareNow;
		compareOpenBtn.addEventListener('click', openCompareDialog);

		var compareClearBtn = document.createElement('button');
		compareClearBtn.type = 'button';
		compareClearBtn.className = 'alb-bp-compare-tray__clear';
		compareClearBtn.textContent = labels.clearCompare;
		compareClearBtn.addEventListener('click', function () {
			state.selectedIds = [];
			trayNoteEl.textContent = '';
			syncCompareUi();
		});

		trayActionsEl.appendChild(compareOpenBtn);
		trayActionsEl.appendChild(compareClearBtn);
		trayEl.appendChild(trayItemsEl);
		trayEl.appendChild(trayNoteEl);
		trayEl.appendChild(trayActionsEl);
		root.appendChild(trayEl);

		var dialogEl = document.createElement('dialog');
		dialogEl.className = 'alb-bp-compare-dialog';

		var dialogHead = document.createElement('div');
		dialogHead.className = 'alb-bp-compare-dialog__head';

		var dialogTitle = document.createElement('h2');
		dialogTitle.textContent = labels.compareTitle;

		var dialogCloseBtn = document.createElement('button');
		dialogCloseBtn.type = 'button';
		dialogCloseBtn.className = 'alb-bp-compare-dialog__close';
		dialogCloseBtn.textContent = labels.close;
		dialogCloseBtn.addEventListener('click', function () {
			if (typeof dialogEl.close === 'function') {
				dialogEl.close();
			} else {
				dialogEl.removeAttribute('open');
			}
		});

		dialogHead.appendChild(dialogTitle);
		dialogHead.appendChild(dialogCloseBtn);

		var dialogTableWrap = document.createElement('div');
		dialogTableWrap.className = 'alb-bp-compare-dialog__table-wrap';

		dialogEl.appendChild(dialogHead);
		dialogEl.appendChild(dialogTableWrap);
		dialogEl.addEventListener('click', function (event) {
			if (event.target === dialogEl && typeof dialogEl.close === 'function') {
				dialogEl.close();
			}
		});
		root.appendChild(dialogEl);

		rows.forEach(function (row) {
			var secondaryLink = row.el.querySelector('.alb-bp-btn--secondary a');
			if (!secondaryLink) {
				return;
			}
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.textContent = labels.addCompare;
			btn.setAttribute('aria-pressed', 'false');
			btn.addEventListener('click', function () {
				toggleCompare(row.id);
			});
			secondaryLink.replaceWith(btn);
			row.compareBtn = btn;
		});

		function toggleCompare(rowId) {
			var existingIdx = state.selectedIds.indexOf(rowId);
			if (existingIdx !== -1) {
				state.selectedIds.splice(existingIdx, 1);
				trayNoteEl.textContent = '';
			} else if (state.selectedIds.length >= MAX_COMPARE) {
				trayNoteEl.textContent = labels.maxCompare;
			} else {
				state.selectedIds.push(rowId);
				trayNoteEl.textContent =
					state.selectedIds.length < 2 ? labels.selectMore : '';
			}
			syncCompareUi();
		}

		function renderCompareButtonContent(button, selected) {
			while (button.firstChild) {
				button.removeChild(button.firstChild);
			}
			if (selected) {
				var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
				svg.setAttribute('viewBox', '0 0 16 16');
				svg.setAttribute('width', '16');
				svg.setAttribute('height', '16');
				svg.setAttribute('aria-hidden', 'true');
				svg.setAttribute('fill', 'none');
				var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
				path.setAttribute('d', 'M3.25 8.5L6.5 11.75L12.75 4.75');
				path.setAttribute('stroke', 'currentColor');
				path.setAttribute('stroke-width', '2');
				path.setAttribute('stroke-linecap', 'round');
				path.setAttribute('stroke-linejoin', 'round');
				svg.appendChild(path);
				button.appendChild(svg);
			}
			var span = document.createElement('span');
			span.textContent = selected ? labels.inCompare : labels.addCompare;
			button.appendChild(span);
		}

		function syncCompareUi() {
			rows.forEach(function (row) {
				if (!row.compareBtn) {
					return;
				}
				var selected = state.selectedIds.indexOf(row.id) !== -1;
				row.compareBtn.classList.toggle('is-selected', selected);
				row.compareBtn.setAttribute('aria-pressed', selected ? 'true' : 'false');
				renderCompareButtonContent(row.compareBtn, selected);
			});

			while (trayItemsEl.firstChild) {
				trayItemsEl.removeChild(trayItemsEl.firstChild);
			}

			state.selectedIds.forEach(function (id) {
				var match = rows.find(function (row) {
					return row.id === id;
				});
				if (!match) {
					return;
				}
				var chip = document.createElement('span');
				chip.className = 'alb-bp-compare-chip';

				var chipName = document.createElement('span');
				chipName.textContent = match.name;

				var removeBtn = document.createElement('button');
				removeBtn.type = 'button';
				removeBtn.setAttribute('aria-label', labels.removeItem + ': ' + match.name);
				removeBtn.textContent = '×';
				removeBtn.addEventListener('click', function () {
					toggleCompare(id);
				});

				chip.appendChild(chipName);
				chip.appendChild(removeBtn);
				trayItemsEl.appendChild(chip);
			});

			trayEl.hidden = state.selectedIds.length === 0;
			compareOpenBtn.disabled = state.selectedIds.length < 2;
		}

		function openCompareDialog() {
			if (state.selectedIds.length < 2) {
				trayNoteEl.textContent = labels.selectMore;
				return;
			}

			var selectedRows = state.selectedIds
				.map(function (id) {
					return rows.find(function (row) {
						return row.id === id;
					});
				})
				.filter(Boolean);

			while (dialogTableWrap.firstChild) {
				dialogTableWrap.removeChild(dialogTableWrap.firstChild);
			}

			var table = document.createElement('table');
			var thead = document.createElement('thead');
			var headRow = document.createElement('tr');

			var cornerTh = document.createElement('th');
			cornerTh.scope = 'col';
			cornerTh.textContent = labels.colField;
			headRow.appendChild(cornerTh);

			selectedRows.forEach(function (broker) {
				var th = document.createElement('th');
				th.scope = 'col';
				th.textContent = broker.name;
				headRow.appendChild(th);
			});
			thead.appendChild(headRow);
			table.appendChild(thead);

			var tbody = document.createElement('tbody');
			var specs = [
				{
					label: labels.colType,
					value: function (b) {
						return b.type;
					}
				},
				{
					label: labels.colScore,
					value: function (b) {
						return b.scoreText;
					}
				},
				{
					label: labels.colDeposit,
					value: function (b) {
						return b.deposit;
					}
				},
				{
					label: labels.colCommission,
					value: function (b) {
						return b.commission;
					}
				},
				{
					label: labels.colPlatforms,
					value: function (b) {
						return b.platforms;
					}
				},
				{
					label: labels.colFeatures,
					value: function (b) {
						return b.tags.join(' · ');
					}
				}
			];

			specs.forEach(function (spec) {
				var tr = document.createElement('tr');
				var th = document.createElement('th');
				th.scope = 'row';
				th.textContent = spec.label;
				tr.appendChild(th);

				selectedRows.forEach(function (broker) {
					var td = document.createElement('td');
					td.textContent = spec.value(broker) || '—';
					tr.appendChild(td);
				});
				tbody.appendChild(tr);
			});

			table.appendChild(tbody);
			dialogTableWrap.appendChild(table);

			if (typeof dialogEl.showModal === 'function') {
				dialogEl.showModal();
			} else {
				dialogEl.setAttribute('open', 'open');
			}
		}

		// 5. Filter + Sort Engine.
		function applyFiltersAndSort() {
			var activeGroups = filterGroups
				.map(function (group) {
					return group.checkboxes
						.filter(function (box) {
							return box.checked;
						})
						.map(function (box) {
							return box.value;
						});
				})
				.filter(function (values) {
					return values.length > 0;
				});

			var hasActiveFilters = state.activeTab !== '' || activeGroups.length > 0;
			if (resetBtn) {
				resetBtn.hidden = !hasActiveFilters;
			}

			var sorted = rows.slice().sort(function (a, b) {
				if (state.sortBy === 'commission') {
					if (a.commissionSort !== b.commissionSort) {
						return a.commissionSort - b.commissionSort;
					}
				} else if (state.sortBy === 'deposit') {
					if (a.depositSort !== b.depositSort) {
						return a.depositSort - b.depositSort;
					}
				} else if (a.score !== b.score) {
					return b.score - a.score;
				}
				return a.index - b.index;
			});

			var visibleCount = 0;
			sorted.forEach(function (row) {
				var matchesTab = !state.activeTab || row.typeNorm.indexOf(state.activeTab) !== -1;
				var matchesSidebar = activeGroups.every(function (groupValues) {
					return groupValues.some(function (needle) {
						if (row.searchText.indexOf(needle) !== -1) {
							return true;
						}
						// Match parenthetical code e.g. "(cma)" or "(dfsa)" inside tags like "مرخص (cma)".
						var codeMatch = needle.match(/\(([^)]+)\)/);
						return Boolean(codeMatch && row.searchText.indexOf(codeMatch[1]) !== -1);
					});
				});

				var visible = matchesTab && matchesSidebar;
				row.el.hidden = !visible;
				listEl.insertBefore(row.el, emptyEl);

				if (visible) {
					visibleCount += 1;
					var rankEl = row.el.querySelector('.alb-bp-row__rank');
					if (rankEl) {
						rankEl.textContent = String(visibleCount);
					}
				}
			});

			emptyEl.hidden = visibleCount > 0;
			if (paginationEl) {
				paginationEl.hidden = hasActiveFilters || visibleCount === 0;
			}
		}

		applyFiltersAndSort();
	}

	function boot() {
		var directories = document.querySelectorAll('.alb-bp-page');
		directories.forEach(initDirectory);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
