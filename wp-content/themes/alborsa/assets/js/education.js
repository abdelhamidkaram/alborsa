/**
 * Education interactivity:
 * - Local-first progress tracking (localStorage) + first-save/login DB merge via REST
 * - Track progress card (counter, progress bar, continue CTA, save-progress flow)
 * - Single lesson stage dots, bookmark toggle, completion toggle, share, TOC scroll spy
 * - Hub glossary instant search, Arabic letter filter, expand-all toggle
 * - Hub video pagination & accessible modal video player
 */
(function () {
	'use strict';

	const cfg = window.alborsaEducation || {};
	const strings = cfg.strings || {};
	const STORAGE_KEY = 'alb_education_progress_v1';
	const PENDING_SYNC_KEY = 'alb_education_pending_sync_v1';

	function readLocalState() {
		try {
			const raw = window.localStorage.getItem(STORAGE_KEY);
			if (!raw) {
				return { completed: [], saved: [], syncedOnce: false };
			}
			const parsed = JSON.parse(raw);
			return {
				completed: normalizeIds(parsed && parsed.completed),
				saved: normalizeIds(parsed && parsed.saved),
				syncedOnce: Boolean(parsed && parsed.syncedOnce),
			};
		} catch (e) {
			return { completed: [], saved: [], syncedOnce: false };
		}
	}

	function writeLocalState(state) {
		try {
			window.localStorage.setItem(
				STORAGE_KEY,
				JSON.stringify({
					completed: normalizeIds(state.completed),
					saved: normalizeIds(state.saved),
					syncedOnce: Boolean(state.syncedOnce),
				})
			);
		} catch (e) {
			// Storage may be blocked in private browsing; ignore gracefully.
		}
	}

	function normalizeIds(list) {
		if (!Array.isArray(list)) {
			return [];
		}
		const seen = new Set();
		const out = [];
		list.forEach((val) => {
			const num = parseInt(String(val), 10);
			if (Number.isFinite(num) && num > 0 && !seen.has(num)) {
				seen.add(num);
				out.push(num);
			}
		});
		return out;
	}

	function mergeIdLists(a, b) {
		return normalizeIds([].concat(a || [], b || []));
	}

	let state = readLocalState();

	async function syncLocalToDatabase() {
		if (!cfg.isLoggedIn || !cfg.restBase || !cfg.nonce) {
			return { ok: false, reason: 'logged_out' };
		}

		try {
			const response = await window.fetch(cfg.restBase + '/sync', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.nonce,
				},
				body: JSON.stringify({
					completed_ids: state.completed,
					saved_ids: state.saved,
				}),
			});

			if (!response.ok) {
				return { ok: false, reason: 'http_error' };
			}

			const payload = await response.json();
			state = {
				completed: mergeIdLists(state.completed, payload.completed_ids),
				saved: mergeIdLists(state.saved, payload.saved_ids),
				syncedOnce: true,
			};
			writeLocalState(state);
			try {
				window.localStorage.removeItem(PENDING_SYNC_KEY);
			} catch (e) {
				// ignore
			}
			refreshAllProgressUI();
			return { ok: true, payload };
		} catch (e) {
			return { ok: false, reason: 'network_error' };
		}
	}

	async function toggleLessonInDatabase(lessonId, changes) {
		if (!cfg.isLoggedIn || !cfg.restBase || !cfg.nonce || lessonId <= 0) {
			return;
		}

		// On the very first DB write while logged in, merge any existing local progress first!
		if (!state.syncedOnce) {
			await syncLocalToDatabase();
		}

		try {
			const body = Object.assign({ lesson_id: lessonId }, changes);
			const response = await window.fetch(cfg.restBase + '/toggle', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.nonce,
				},
				body: JSON.stringify(body),
			});

			if (response.ok) {
				const payload = await response.json();
				state = {
					completed: normalizeIds(payload.completed_ids),
					saved: normalizeIds(payload.saved_ids),
					syncedOnce: true,
				};
				writeLocalState(state);
				refreshAllProgressUI();
			}
		} catch (e) {
			// Local state already updated; keep working offline gracefully.
		}
	}

	function setLocalLessonFlag(lessonId, key, enabled) {
		if (lessonId <= 0) {
			return;
		}
		const set = new Set(state[key] || []);
		if (enabled) {
			set.add(lessonId);
		} else {
			set.delete(lessonId);
		}
		state[key] = Array.from(set);
		writeLocalState(state);
		refreshAllProgressUI();
	}

	function refreshAllProgressUI() {
		refreshTrackProgressUI();
		refreshLessonProgressUI();
	}

	/* ----------------------------------------------------------------------
	 * Track / Level Progress UI
	 * -------------------------------------------------------------------- */
	function refreshTrackProgressUI() {
		const root = document.querySelector('[data-alb-edu-root="track"]');
		if (!root) {
			return;
		}

		const steps = Array.from(root.querySelectorAll('[data-alb-edu-step]'));
		const total = steps.length;
		const completedSet = new Set(state.completed);

		let completedCount = 0;
		let nextIncomplete = null;

		steps.forEach((stepEl) => {
			const lessonId = parseInt(stepEl.getAttribute('data-lesson-id') || '0', 10);
			const lessonNum = parseInt(stepEl.getAttribute('data-lesson-number') || '1', 10);
			const lessonUrl = stepEl.getAttribute('data-lesson-url') || '#';
			const isDone = completedSet.has(lessonId);

			stepEl.classList.toggle('is-completed', isDone);
			stepEl.classList.remove('is-current');

			const doneBadge = stepEl.querySelector('[data-alb-edu-badge-done]');
			const curBadge = stepEl.querySelector('[data-alb-edu-badge-current]');
			if (doneBadge) {
				doneBadge.hidden = !isDone;
			}
			if (curBadge) {
				curBadge.hidden = true;
			}

			if (isDone) {
				completedCount += 1;
			} else if (!nextIncomplete) {
				nextIncomplete = { el: stepEl, number: lessonNum, url: lessonUrl };
			}
		});

		if (nextIncomplete) {
			nextIncomplete.el.classList.add('is-current');
			const curBadge = nextIncomplete.el.querySelector('[data-alb-edu-badge-current]');
			if (curBadge) {
				curBadge.hidden = false;
			}
		}

		const ratioEl = root.querySelector('[data-alb-edu-progress-ratio]');
		if (ratioEl) {
			ratioEl.textContent = completedCount + '/' + total;
		}

		const pct = total > 0 ? Math.round((completedCount / total) * 100) : 0;
		const barEl = root.querySelector('[data-alb-edu-progress-bar]');
		const fillEl = root.querySelector('[data-alb-edu-progress-fill]');
		if (barEl) {
			barEl.setAttribute('aria-valuenow', String(completedCount));
		}
		if (fillEl) {
			fillEl.style.width = pct + '%';
		}

		const continueBtn = root.querySelector('[data-alb-edu-continue-btn]');
		if (continueBtn) {
			if (completedCount === 0 && steps[0]) {
				continueBtn.textContent = strings.startLesson || 'ابدأ من الدرس 1';
				continueBtn.setAttribute('href', steps[0].getAttribute('data-lesson-url') || '#');
			} else if (nextIncomplete) {
				continueBtn.textContent = (strings.continuePrefix || 'تابع من الدرس') + ' ' + nextIncomplete.number;
				continueBtn.setAttribute('href', nextIncomplete.url);
			} else if (steps[0]) {
				continueBtn.textContent = strings.reviewTrack || 'مراجعة المسار';
				continueBtn.setAttribute('href', steps[0].getAttribute('data-lesson-url') || '#');
			}
		}
	}

	function initTrackSaveButton() {
		const root = document.querySelector('[data-alb-edu-root="track"]');
		if (!root) {
			return;
		}

		const saveBtn = root.querySelector('[data-alb-edu-save-progress]');
		const statusEl = root.querySelector('[data-alb-edu-progress-status]');
		const panelEl = root.querySelector('[data-alb-edu-sync-panel]');
		const textEl = root.querySelector('[data-alb-edu-sync-text]');
		const loginLink = root.querySelector('[data-alb-edu-login-link]');
		const dismissBtn = root.querySelector('[data-alb-edu-sync-dismiss]');

		if (loginLink) {
			loginLink.addEventListener('click', () => {
				try {
					window.localStorage.setItem(PENDING_SYNC_KEY, '1');
				} catch (e) {
					// ignore
				}
			});
		}

		if (dismissBtn && panelEl) {
			dismissBtn.addEventListener('click', () => {
				panelEl.hidden = true;
			});
		}

		if (saveBtn) {
			saveBtn.addEventListener('click', async () => {
				if (cfg.isLoggedIn) {
					if (statusEl) {
						statusEl.textContent = strings.syncPending || 'جارٍ حفظ تقدمك في حسابك…';
						statusEl.hidden = false;
					}
					const result = await syncLocalToDatabase();
					if (statusEl) {
						statusEl.textContent = result.ok
							? strings.syncedSuccess || 'تمت مزامنة تقدمك وحفظه في حسابك بنجاح.'
							: strings.syncError || 'تم الحفظ على هذا المتصفح، وتعذرت المزامنة حالياً.';
						statusEl.hidden = false;
					}
					return;
				}

				if (panelEl && textEl) {
					textEl.textContent =
						strings.localSavedPrompt ||
						'تقدمك محفوظ حالياً على هذا المتصفح. سجّل الدخول لحفظه في حسابك ومزامنته تلقائياً فور العودة.';
					panelEl.hidden = !panelEl.hidden;
				}
			});
		}
	}

	/* ----------------------------------------------------------------------
	 * Single Lesson UI (Stage Dots, Save, Complete, Share, Video, TOC Spy)
	 * -------------------------------------------------------------------- */
	function refreshLessonProgressUI() {
		const root = document.querySelector('[data-alb-edu-root="lesson"]');
		if (!root) {
			return;
		}

		const lessonId = parseInt(root.getAttribute('data-lesson-id') || '0', 10);
		const completedSet = new Set(state.completed);
		const savedSet = new Set(state.saved);

		root.querySelectorAll('[data-alb-edu-stage-dot]').forEach((dot) => {
			const dotId = parseInt(dot.getAttribute('data-lesson-id') || '0', 10);
			dot.classList.toggle('is-completed', completedSet.has(dotId));
		});

		const saveBtn = root.querySelector('[data-alb-edu-save-lesson]');
		const saveLabel = root.querySelector('[data-alb-edu-save-lesson-label]');
		if (saveBtn) {
			const isSaved = savedSet.has(lessonId);
			saveBtn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
			if (saveLabel) {
				saveLabel.textContent = isSaved ? strings.savedLesson || 'تم حفظ الدرس' : strings.saveLesson || 'احفظ الدرس';
			}
		}

		const compBtn = root.querySelector('[data-alb-edu-complete-btn]');
		const compLabel = root.querySelector('[data-alb-edu-complete-label]');
		if (compBtn) {
			const isDone = completedSet.has(lessonId);
			compBtn.setAttribute('aria-pressed', isDone ? 'true' : 'false');
			if (compLabel) {
				compLabel.textContent = isDone
					? strings.markedComplete || 'تم إتمام الدرس ✓'
					: strings.markComplete || 'أتممت هذا الدرس';
			}
		}
	}

	function initLessonControls() {
		const root = document.querySelector('[data-alb-edu-root="lesson"]');
		if (!root) {
			return;
		}

		const lessonId = parseInt(root.getAttribute('data-lesson-id') || '0', 10);
		const feedbackEl = root.querySelector('[data-alb-edu-lesson-feedback]');

		function showFeedback(message) {
			if (!feedbackEl) {
				return;
			}
			feedbackEl.textContent = message;
			feedbackEl.hidden = false;
		}

		const saveBtn = root.querySelector('[data-alb-edu-save-lesson]');
		if (saveBtn) {
			saveBtn.addEventListener('click', () => {
				const nextSaved = !state.saved.includes(lessonId);
				setLocalLessonFlag(lessonId, 'saved', nextSaved);
				toggleLessonInDatabase(lessonId, { is_saved: nextSaved });
				showFeedback(
					nextSaved
						? strings.lessonSavedMsg || 'تم حفظ الدرس في قائمتك.'
						: strings.lessonRemovedMsg || 'تمت إزالة الدرس من المحفوظات.'
				);
			});
		}

		const compBtn = root.querySelector('[data-alb-edu-complete-btn]');
		if (compBtn) {
			compBtn.addEventListener('click', () => {
				const nextDone = !state.completed.includes(lessonId);
				setLocalLessonFlag(lessonId, 'completed', nextDone);
				toggleLessonInDatabase(lessonId, { is_completed: nextDone });
			});
		}

		const shareBtn = root.querySelector('[data-alb-edu-share]');
		if (shareBtn) {
			shareBtn.addEventListener('click', async () => {
				const title = shareBtn.getAttribute('data-share-title') || document.title;
				const url = window.location.href;
				if (navigator.share) {
					try {
						await navigator.share({ title, url });
						showFeedback(strings.shared || 'تمت مشاركة الدرس.');
						return;
					} catch (e) {
						if (e && e.name === 'AbortError') {
							return;
						}
					}
				}
				try {
					await navigator.clipboard.writeText(url);
					showFeedback(strings.copied || 'تم نسخ رابط الدرس.');
				} catch (e) {
					showFeedback(strings.copyFailed || 'تعذر نسخ الرابط.');
				}
			});
		}

		// Inline lesson video embed activator
		const videoBox = root.querySelector('[data-alb-edu-video-box]');
		const playBtn = root.querySelector('[data-alb-edu-video-play]');
		if (videoBox && playBtn) {
			playBtn.addEventListener('click', () => {
				const embedUrl = videoBox.getAttribute('data-embed-url') || '';
				if (!embedUrl) {
					return;
				}
				const iframe = document.createElement('iframe');
				iframe.src = embedUrl + (embedUrl.includes('?') ? '&autoplay=1' : '?autoplay=1');
				iframe.title = document.title;
				iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
				iframe.allowFullscreen = true;
				videoBox.innerHTML = '';
				videoBox.appendChild(iframe);
			});
		}

		// Sticky TOC Scroll Spy
		const tocLinks = Array.from(root.querySelectorAll('[data-alb-edu-toc-link]'));
		if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
			const targets = tocLinks
				.map((link) => {
					const id = link.getAttribute('data-alb-edu-toc-link');
					return id ? document.getElementById(id) : null;
				})
				.filter(Boolean);

			const observer = new window.IntersectionObserver(
				(entries) => {
					entries.forEach((entry) => {
						if (entry.isIntersecting) {
							const activeId = entry.target.id;
							tocLinks.forEach((link) => {
								link.classList.toggle('is-active', link.getAttribute('data-alb-edu-toc-link') === activeId);
							});
						}
					});
				},
				{ rootMargin: '-18% 0px -68% 0px', threshold: 0 }
			);

			targets.forEach((el) => observer.observe(el));
		}
	}

	/* ----------------------------------------------------------------------
	 * Hub Glossary Search + Arabic Letter Filter + Expand All
	 * -------------------------------------------------------------------- */
	function initGlossary() {
		const focusTrigger = document.querySelector('[data-alb-edu-focus-glossary]');
		const section = document.querySelector('[data-alb-edu-glossary]');
		if (!section) {
			return;
		}

		const searchInput = section.querySelector('[data-alb-edu-glossary-search]');
		const letterBtns = Array.from(section.querySelectorAll('[data-alb-edu-letter]'));
		const items = Array.from(section.querySelectorAll('[data-alb-edu-glossary-item]'));
		const emptyMsg = section.querySelector('[data-alb-edu-glossary-empty]');
		const countEl = section.querySelector('[data-alb-edu-glossary-count]');
		const toggleBtn = section.querySelector('[data-alb-edu-glossary-toggle]');
		const initialLimit = parseInt(section.getAttribute('data-initial-limit') || '8', 10);

		let activeLetter = 'all';
		let query = '';
		let expanded = false;

		if (focusTrigger && searchInput) {
			focusTrigger.addEventListener('click', () => {
				window.setTimeout(() => searchInput.focus(), 200);
			});
		}

		function applyFilter() {
			const isFiltering = activeLetter !== 'all' || query !== '';
			let matched = 0;
			let shown = 0;

			items.forEach((item) => {
				const itemLetter = item.getAttribute('data-letter') || '';
				const haystack = (item.getAttribute('data-search') || '').toLowerCase();

				const matchesLetter = activeLetter === 'all' || itemLetter === activeLetter;
				const matchesQuery = query === '' || haystack.includes(query);

				if (matchesLetter && matchesQuery) {
					matched += 1;
					const shouldShow = isFiltering || expanded || matched <= initialLimit;
					item.hidden = !shouldShow;
					if (shouldShow) {
						shown += 1;
					}
				} else {
					item.hidden = true;
				}
			});

			if (emptyMsg) {
				emptyMsg.hidden = matched > 0;
			}

			if (countEl) {
				countEl.textContent =
					(strings.countPrefix || 'عرض') +
					' ' +
					shown +
					' ' +
					(strings.countOf || 'من') +
					' ' +
					matched +
					' ' +
					(strings.countSuffix || 'مصطلحاً');
			}

			if (toggleBtn) {
				const needsToggle = !isFiltering && matched > initialLimit;
				toggleBtn.hidden = !needsToggle;
				toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
				toggleBtn.textContent = expanded
					? strings.showLessTerms || 'اعرض أقل'
					: strings.showAllTerms || 'اعرض كل المصطلحات';
			}
		}

		if (searchInput) {
			searchInput.addEventListener('input', () => {
				query = searchInput.value.trim().toLowerCase();
				applyFilter();
			});
		}

		letterBtns.forEach((btn) => {
			btn.addEventListener('click', () => {
				activeLetter = btn.getAttribute('data-alb-edu-letter') || 'all';
				letterBtns.forEach((b) => {
					const active = b === btn;
					b.classList.toggle('is-active', active);
					b.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				applyFilter();
			});
		});

		if (toggleBtn) {
			toggleBtn.addEventListener('click', () => {
				expanded = !expanded;
				applyFilter();
			});
		}

		applyFilter();
	}

	/* ----------------------------------------------------------------------
	 * Hub Videos Pagination + Modal Player
	 * -------------------------------------------------------------------- */
	function initVideos() {
		const section = document.querySelector('[data-alb-edu-videos]');
		if (!section) {
			return;
		}

		const cards = Array.from(section.querySelectorAll('[data-alb-edu-video-card]'));
		const pager = section.querySelector('[data-alb-edu-video-pager]');
		let currentPage = 1;
		const totalPages = pager ? parseInt(pager.getAttribute('data-total-pages') || '1', 10) : 1;

		function renderPage(page) {
			currentPage = Math.max(1, Math.min(totalPages, page));
			cards.forEach((card) => {
				const cardPage = parseInt(card.getAttribute('data-page') || '1', 10);
				card.hidden = cardPage !== currentPage;
			});

			if (!pager) {
				return;
			}
			const prevBtn = pager.querySelector('[data-alb-edu-page-prev]');
			const nextBtn = pager.querySelector('[data-alb-edu-page-next]');
			if (prevBtn) {
				prevBtn.disabled = currentPage <= 1;
			}
			if (nextBtn) {
				nextBtn.disabled = currentPage >= totalPages;
			}
			pager.querySelectorAll('[data-alb-edu-page]').forEach((btn) => {
				const num = parseInt(btn.getAttribute('data-alb-edu-page') || '1', 10);
				btn.classList.toggle('is-active', num === currentPage);
				btn.setAttribute('aria-current', num === currentPage ? 'page' : 'false');
			});
		}

		if (pager) {
			const prevBtn = pager.querySelector('[data-alb-edu-page-prev]');
			const nextBtn = pager.querySelector('[data-alb-edu-page-next]');
			if (prevBtn) {
				prevBtn.addEventListener('click', () => renderPage(currentPage - 1));
			}
			if (nextBtn) {
				nextBtn.addEventListener('click', () => renderPage(currentPage + 1));
			}
			pager.querySelectorAll('[data-alb-edu-page]').forEach((btn) => {
				btn.addEventListener('click', () => {
					renderPage(parseInt(btn.getAttribute('data-alb-edu-page') || '1', 10));
				});
			});
		}

		const dialog = document.querySelector('[data-alb-edu-video-dialog]');
		if (!dialog) {
			return;
		}
		const titleEl = dialog.querySelector('[data-alb-edu-video-dialog-title]');
		const frameEl = dialog.querySelector('[data-alb-edu-video-dialog-frame]');
		const linkEl = dialog.querySelector('[data-alb-edu-video-dialog-link]');
		const closeBtn = dialog.querySelector('[data-alb-edu-video-dialog-close]');

		function closeDialog() {
			if (frameEl) {
				frameEl.innerHTML = '';
			}
			if (dialog.open) {
				dialog.close();
			}
		}

		if (closeBtn) {
			closeBtn.addEventListener('click', closeDialog);
		}
		dialog.addEventListener('close', () => {
			if (frameEl) {
				frameEl.innerHTML = '';
			}
		});

		section.querySelectorAll('[data-alb-edu-open-video]').forEach((trigger) => {
			trigger.addEventListener('click', () => {
				const embedUrl = trigger.getAttribute('data-embed-url') || '';
				const title = trigger.getAttribute('data-video-title') || '';
				const lessonUrl = trigger.getAttribute('data-lesson-url') || '#';
				if (!embedUrl || !frameEl) {
					return;
				}

				if (titleEl) {
					titleEl.textContent = title;
				}
				if (linkEl) {
					linkEl.setAttribute('href', lessonUrl);
				}

				const iframe = document.createElement('iframe');
				iframe.src = embedUrl + (embedUrl.includes('?') ? '&autoplay=1' : '?autoplay=1');
				iframe.title = title;
				iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
				iframe.allowFullscreen = true;
				frameEl.innerHTML = '';
				frameEl.appendChild(iframe);

				if (typeof dialog.showModal === 'function') {
					dialog.showModal();
				}
			});
		});
	}

	async function fetchDatabaseState() {
		if (!cfg.isLoggedIn || !cfg.restBase || !cfg.nonce) {
			return;
		}
		try {
			const response = await window.fetch(cfg.restBase, {
				method: 'GET',
				credentials: 'same-origin',
				headers: {
					'X-WP-Nonce': cfg.nonce,
				},
			});
			if (!response.ok) {
				return;
			}
			const payload = await response.json();
			state = {
				completed: mergeIdLists(state.completed, payload.completed_ids),
				saved: mergeIdLists(state.saved, payload.saved_ids),
				syncedOnce: true,
			};
			writeLocalState(state);
			refreshAllProgressUI();
		} catch (e) {
			// Ignore network errors and keep local UI responsive.
		}
	}

	/* ----------------------------------------------------------------------
	 * Boot & Automatic First-Sync on Login
	 * -------------------------------------------------------------------- */
	function boot() {
		refreshAllProgressUI();
		initTrackSaveButton();
		initLessonControls();
		initGlossary();
		initVideos();

		// When the user is logged in, merge local progress into DB on first save/login,
		// or pull existing DB progress if local storage is empty.
		if (cfg.isLoggedIn) {
			let hadPendingFlag = false;
			try {
				hadPendingFlag = window.localStorage.getItem(PENDING_SYNC_KEY) === '1';
			} catch (e) {
				hadPendingFlag = false;
			}

			const hasLocalItems = state.completed.length > 0 || state.saved.length > 0;
			if (hadPendingFlag || (!state.syncedOnce && hasLocalItems)) {
				syncLocalToDatabase().then((res) => {
					if (hadPendingFlag && res && res.ok) {
						const statusEl = document.querySelector('[data-alb-edu-progress-status]');
						if (statusEl) {
							statusEl.textContent = strings.syncedSuccess || 'تمت مزامنة تقدمك وحفظه في حسابك بنجاح.';
							statusEl.hidden = false;
						}
					}
				});
			} else {
				fetchDatabaseState();
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
