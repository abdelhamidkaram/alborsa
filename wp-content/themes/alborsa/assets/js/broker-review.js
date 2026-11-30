(function () {
	'use strict';

	var strings = window.alborsaBrokerReview || {};
	var copiedText = strings.copied || 'تم نسخ رابط مراجعة الوسيط.';
	var copyFailedText = strings.copyFailed || 'تعذر نسخ الرابط، يمكنك نسخه من شريط العنوان.';

	function initSubnav() {
		var subnav = document.querySelector('[data-alb-broker-subnav]');
		if (!subnav) {
			return;
		}
		var links = Array.prototype.slice.call(subnav.querySelectorAll('a[href^="#"]'));
		if (!links.length) {
			return;
		}

		var sections = links
			.map(function (link) {
				var id = link.getAttribute('href').slice(1);
				var target = document.getElementById(id);
				return target ? { link: link, target: target } : null;
			})
			.filter(Boolean);

		function setActive(activeLink) {
			links.forEach(function (link) {
				link.classList.toggle('is-active', link === activeLink);
			});
		}

		links.forEach(function (link) {
			link.addEventListener('click', function () {
				setActive(link);
			});
		});

		if ('IntersectionObserver' in window && sections.length) {
			var observer = new IntersectionObserver(
				function (entries) {
					entries.forEach(function (entry) {
						if (!entry.isIntersecting) {
							return;
						}
						var match = sections.find(function (item) {
							return item.target === entry.target;
						});
						if (match) {
							setActive(match.link);
						}
					});
				},
				{ rootMargin: '-18% 0px -65% 0px', threshold: 0 }
			);
			sections.forEach(function (item) {
				observer.observe(item.target);
			});
		}
	}

	function initShare() {
		var btn = document.querySelector('[data-alb-share-review]');
		var statusEl = document.querySelector('[data-alb-share-status]');
		if (!btn) {
			return;
		}
		btn.addEventListener('click', function () {
			var title = btn.getAttribute('data-share-title') || document.title;
			var url = btn.getAttribute('data-share-url') || window.location.href;

			if (navigator.share) {
				navigator.share({ title: title, url: url }).catch(function () {
					// Ignore user cancel.
				});
				return;
			}

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard
					.writeText(url)
					.then(function () {
						if (statusEl) {
							statusEl.textContent = copiedText;
						}
					})
					.catch(function () {
						if (statusEl) {
							statusEl.textContent = copyFailedText;
						}
					});
			}
		});
	}

	function initRateTrigger() {
		var trigger = document.querySelector('[data-alb-rate-trigger]');
		var notice = document.querySelector('[data-alb-rate-notice]');
		if (!trigger || !notice) {
			return;
		}
		trigger.addEventListener('click', function () {
			notice.hidden = !notice.hidden;
		});
	}

	function boot() {
		initSubnav();
		initShare();
		initRateTrigger();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
