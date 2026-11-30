(function () {
	'use strict';

	var form = document.querySelector('[data-alb-contact-form]');
	if (!form) {
		return;
	}

	var config = window.alborsaContact || {};
	var endpoint = config.endpoint || '/wp-json/alborsa/v1/contact';
	var strings = config.strings || {};

	var submitBtn = form.querySelector('[data-alb-contact-submit]');
	var feedbackBox = form.querySelector('[data-alb-contact-feedback]');
	var successCard = document.querySelector('[data-alb-contact-success]');
	var successMsg = document.querySelector('[data-alb-success-message]');
	var successRef = document.querySelector('[data-alb-success-ref]');
	var resetBtn = document.querySelector('[data-alb-contact-reset]');
	var topicCards = form.querySelectorAll('[data-alb-topic-card]');
	var turnstileEnabled = form.getAttribute('data-turnstile-enabled') === '1';

	function syncTopicCards() {
		topicCards.forEach(function (card) {
			var input = card.querySelector('input[type="radio"]');
			if (input) {
				card.classList.toggle('is-selected', input.checked);
			}
		});
	}

	topicCards.forEach(function (card) {
		var input = card.querySelector('input[type="radio"]');
		if (input) {
			input.addEventListener('change', syncTopicCards);
		}
	});
	syncTopicCards();

	function setFieldError(fieldName, message) {
		var wrapper = form.querySelector('[data-field="' + fieldName + '"]');
		var errorEl = form.querySelector('[data-field-error="' + fieldName + '"]');
		var control = wrapper ? wrapper.querySelector('input, textarea') : null;

		if (wrapper) {
			if (message) {
				wrapper.setAttribute('data-state', 'error');
			} else {
				wrapper.removeAttribute('data-state');
			}
		}
		if (control) {
			if (message) {
				control.setAttribute('aria-invalid', 'true');
			} else {
				control.removeAttribute('aria-invalid');
			}
		}
		if (errorEl) {
			errorEl.textContent = message || '';
			errorEl.hidden = !message;
		}
	}

	function clearAllErrors() {
		['name', 'email', 'message', 'verification'].forEach(function (name) {
			setFieldError(name, '');
		});
		if (feedbackBox) {
			feedbackBox.hidden = true;
			feedbackBox.textContent = '';
			feedbackBox.removeAttribute('data-tone');
		}
	}

	function showFeedback(message, tone) {
		if (!feedbackBox) {
			return;
		}
		feedbackBox.textContent = message;
		feedbackBox.setAttribute('data-tone', tone || 'error');
		feedbackBox.hidden = false;
	}

	function validateClient() {
		clearAllErrors();
		var valid = true;

		var nameInput = form.querySelector('#alb-contact-name');
		var emailInput = form.querySelector('#alb-contact-email');
		var msgInput = form.querySelector('#alb-contact-message');
		var humanInput = form.querySelector('#alb-contact-human');

		var nameVal = nameInput ? nameInput.value.trim() : '';
		var emailVal = emailInput ? emailInput.value.trim() : '';
		var msgVal = msgInput ? msgInput.value.trim() : '';

		if (nameVal.length < 2) {
			setFieldError('name', strings.invalidName || 'يرجى إدخال اسمك (حرفان على الأقل).');
			valid = false;
		}

		if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
			setFieldError('email', strings.invalidEmail || 'يرجى إدخال بريد إلكتروني صحيح.');
			valid = false;
		}

		if (msgVal.length < 10) {
			setFieldError('message', strings.invalidMessage || 'يرجى كتابة تفاصيل رسالتك (10 أحرف على الأقل).');
			valid = false;
		}

		if (turnstileEnabled) {
			var tokenInput = form.querySelector('input[name="cf-turnstile-response"]');
			if (!tokenInput || !tokenInput.value.trim()) {
				setFieldError('verification', strings.invalidTurnstile || 'يرجى إكمال التحقق الأمني قبل الإرسال.');
				valid = false;
			}
		} else if (humanInput && !humanInput.checked) {
			setFieldError('verification', strings.invalidHuman || 'يرجى تأكيد أنك لست برنامجاً آلياً.');
			valid = false;
		}

		return valid;
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();

		if (!validateClient()) {
			var firstInvalid = form.querySelector('[aria-invalid="true"]');
			if (firstInvalid && typeof firstInvalid.focus === 'function') {
				firstInvalid.focus();
			}
			return;
		}

		var topicInput = form.querySelector('input[name="topic"]:checked');
		var nameInput = form.querySelector('#alb-contact-name');
		var emailInput = form.querySelector('#alb-contact-email');
		var msgInput = form.querySelector('#alb-contact-message');
		var humanInput = form.querySelector('#alb-contact-human');
		var honeypotInput = form.querySelector('#alb-contact-website');
		var langInput = form.querySelector('input[name="language"]');
		var sourceInput = form.querySelector('input[name="source_url"]');
		var turnstileInput = form.querySelector('input[name="cf-turnstile-response"]');

		var payload = {
			topic: topicInput ? topicInput.value : 'general',
			name: nameInput ? nameInput.value.trim() : '',
			email: emailInput ? emailInput.value.trim() : '',
			message: msgInput ? msgInput.value.trim() : '',
			human_check: humanInput ? Boolean(humanInput.checked) : false,
			turnstile_token: turnstileInput ? turnstileInput.value.trim() : '',
			website: honeypotInput ? honeypotInput.value : '',
			language: langInput ? langInput.value : 'ar',
			source_url: sourceInput ? sourceInput.value : window.location.href
		};

		if (submitBtn) {
			submitBtn.disabled = true;
			submitBtn.setAttribute('aria-busy', 'true');
		}

		var headers = {
			'Content-Type': 'application/json',
			'Accept': 'application/json'
		};
		if (config.nonce) {
			headers['X-WP-Nonce'] = config.nonce;
		}

		fetch(endpoint, {
			method: 'POST',
			headers: headers,
			credentials: 'same-origin',
			body: JSON.stringify(payload)
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				if (result.ok && result.data && result.data.ok) {
					form.hidden = true;
					if (successMsg) {
						successMsg.textContent = result.data.message || strings.sentFallback || 'تم استلام رسالتك بنجاح.';
					}
					if (successRef) {
						successRef.textContent = result.data.reference_code || '';
					}
					if (successCard) {
						successCard.hidden = false;
						successCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
					}
					return;
				}

				var errMessage = (result.data && result.data.message)
					? result.data.message
					: (strings.requestError || 'تعذر إرسال الرسالة حالياً. يرجى المحاولة مرة أخرى.');
				var errField = result.data && result.data.data && result.data.data.field
					? result.data.data.field
					: '';

				if (errField) {
					setFieldError(errField, errMessage);
				} else {
					showFeedback(errMessage, 'error');
				}

				if (turnstileEnabled && window.turnstile && typeof window.turnstile.reset === 'function') {
					window.turnstile.reset();
				}
			})
			.catch(function () {
				showFeedback(
					strings.requestError || 'تعذر الاتصال بالخادم حالياً. يرجى المحاولة مرة أخرى.',
					'error'
				);
			})
			.finally(function () {
				if (submitBtn) {
					submitBtn.disabled = false;
					submitBtn.removeAttribute('aria-busy');
				}
			});
	});

	if (resetBtn) {
		resetBtn.addEventListener('click', function () {
			form.reset();
			clearAllErrors();
			syncTopicCards();
			if (turnstileEnabled && window.turnstile && typeof window.turnstile.reset === 'function') {
				window.turnstile.reset();
			}
			if (successCard) {
				successCard.hidden = true;
			}
			form.hidden = false;
		});
	}
})();
