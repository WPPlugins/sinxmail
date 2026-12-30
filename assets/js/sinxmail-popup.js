(function () {
	'use strict';

	var cfg = window.sinxmailPopupConfig || {};
	if (!cfg.ajaxUrl || !cfg.workspaceId || window.__sinxmailPopupLoaded) {
		return;
	}
	window.__sinxmailPopupLoaded = true;

	var storageKey = 'sinxmail_popup_dismissed_' + String(cfg.workspaceId);
	try {
		if (window.localStorage && window.localStorage.getItem(storageKey)) {
			return;
		}
	} catch (e) {}

	var hasShown = false;

	function markDismissed() {
		try {
			if (window.localStorage) {
				window.localStorage.setItem(storageKey, 'true');
			}
		} catch (e) {}
	}

	function isAlreadyDismissed() {
		try {
			return !!(window.localStorage && window.localStorage.getItem(storageKey));
		} catch (e) {
			return false;
		}
	}

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (typeof text === 'string') node.textContent = text;
		return node;
	}

	function showPopup() {
		if (hasShown || isAlreadyDismissed()) {
			return;
		}
		hasShown = true;

		var overlay = el('div', 'sinxmail-popup-overlay');
		if (cfg.themeColor && /^#[0-9a-fA-F]{3,6}$/.test(cfg.themeColor)) {
			overlay.style.setProperty('--sinxmail-popup-accent', cfg.themeColor);
		}

		var modal = el('div', 'sinxmail-popup-modal');
		modal.setAttribute('role', 'dialog');
		modal.setAttribute('aria-modal', 'true');

		var closeBtn = el('button', 'sinxmail-popup-close', '\u00d7');
		closeBtn.type = 'button';
		closeBtn.setAttribute('aria-label', cfg.closeLabel || 'Close');

		var contentView = el('div');
		var badge = el('div', 'sinxmail-popup-badge', cfg.badgeText || 'Newsletter');
		var titleEl = el('h3', 'sinxmail-popup-title', cfg.title || '');
		var descEl = el('p', 'sinxmail-popup-desc', cfg.description || '');

		var form = el('form', 'sinxmail-popup-form');
		var nameInput = el('input', 'sinxmail-popup-input');
		nameInput.type = 'text';
		nameInput.name = 'name';
		nameInput.placeholder = cfg.namePlaceholder || 'Your name (optional)';

		var emailInput = el('input', 'sinxmail-popup-input');
		emailInput.type = 'email';
		emailInput.name = 'email';
		emailInput.required = true;
		emailInput.placeholder = cfg.emailPlaceholder || 'Your email address';

		var consentLabel = el('label', 'sinxmail-popup-consent');
		var consentCheck = el('input');
		consentCheck.type = 'checkbox';
		consentCheck.name = 'gdpr_consent';
		consentCheck.value = '1';
		consentCheck.required = true;
		var consentSpan = el('span', '', cfg.consentText || 'I agree to receive newsletters and accept the Privacy Policy.');
		consentLabel.appendChild(consentCheck);
		consentLabel.appendChild(consentSpan);

		var submitBtn = el('button', 'sinxmail-popup-btn', cfg.buttonText || 'Subscribe');
		submitBtn.type = 'submit';

		var errBox = el('div', 'sinxmail-popup-error');
		errBox.setAttribute('aria-live', 'polite');

		form.appendChild(nameInput);
		form.appendChild(emailInput);
		form.appendChild(consentLabel);
		form.appendChild(submitBtn);
		form.appendChild(errBox);

		contentView.appendChild(badge);
		contentView.appendChild(titleEl);
		contentView.appendChild(descEl);
		contentView.appendChild(form);

		var successView = el('div', 'sinxmail-popup-success');
		successView.appendChild(el('div', 'sinxmail-popup-success-icon', '\u2713'));
		successView.appendChild(el('h3', 'sinxmail-popup-title sinxmail-popup-success-title', cfg.successTitle || 'Thank you for subscribing!'));
		successView.appendChild(el('p', 'sinxmail-popup-desc', cfg.successDesc || 'Please check your inbox for confirmation.'));

		modal.appendChild(closeBtn);
		modal.appendChild(contentView);
		modal.appendChild(successView);
		overlay.appendChild(modal);
		document.body.appendChild(overlay);

		window.setTimeout(function () {
			overlay.classList.add('sinxmail-popup-active');
		}, 15);

		function closeModal() {
			overlay.classList.remove('sinxmail-popup-active');
			window.setTimeout(function () {
				if (overlay.parentNode) {
					overlay.parentNode.removeChild(overlay);
				}
			}, 300);
			markDismissed();
		}

		closeBtn.addEventListener('click', closeModal);
		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) {
				closeModal();
			}
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var email = emailInput.value.trim();
			var name = nameInput.value.trim();
			errBox.style.display = 'none';
			errBox.textContent = '';

			if (!email) {
				return;
			}

			submitBtn.disabled = true;
			submitBtn.textContent = cfg.loadingText || 'Subscribing...';

			var formData = new FormData();
			formData.append('action', 'sinxmail_subscribe');
			formData.append('nonce', cfg.nonce || '');
			formData.append('email', email);
			formData.append('name', name);
			formData.append('list_id', String(cfg.targetListId || 0));
			if (consentCheck.checked) {
				formData.append('gdpr_consent', '1');
			}

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						contentView.style.display = 'none';
						successView.style.display = 'block';
						markDismissed();
						window.setTimeout(closeModal, 3500);
					} else {
						submitBtn.disabled = false;
						submitBtn.textContent = cfg.buttonText || 'Subscribe';
						errBox.textContent = (res && res.data && res.data.message) ? res.data.message : (cfg.errorText || 'Something went wrong. Please try again.');
						errBox.style.display = 'block';
					}
				})
				.catch(function () {
					submitBtn.disabled = false;
					submitBtn.textContent = cfg.buttonText || 'Subscribe';
					errBox.textContent = cfg.errorText || 'Network error. Please try again.';
					errBox.style.display = 'block';
				});
		});
	}

	var trigger = String(cfg.triggerType || 'EXIT_INTENT').toUpperCase();
	if (trigger === 'EXIT_INTENT') {
		document.addEventListener('mouseleave', function (e) {
			if (e.clientY <= 15) {
				showPopup();
			}
		});
	} else if (trigger === 'DELAY') {
		var delayMs = Math.max(1, Number(cfg.delaySeconds || 5)) * 1000;
		window.setTimeout(showPopup, delayMs);
	} else if (trigger === 'SCROLL') {
		var threshold = Math.min(100, Math.max(5, Number(cfg.scrollPercent || 50)));
		window.addEventListener('scroll', function () {
			var scrollTotal = document.documentElement.scrollHeight - window.innerHeight;
			if (scrollTotal > 0) {
				var pct = (window.scrollY / scrollTotal) * 100;
				if (pct >= threshold) {
					showPopup();
				}
			}
		});
	} else {
		document.addEventListener('mouseleave', function (e) {
			if (e.clientY <= 15) {
				showPopup();
			}
		});
		window.setTimeout(showPopup, 8000);
	}
})();
