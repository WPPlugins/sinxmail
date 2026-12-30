(function () {
	'use strict';

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form || !form.classList || !form.classList.contains('sinxmail-subscribe-form')) {
			return;
		}
		event.preventDefault();

		var btn = form.querySelector('.sinxmail-submit-btn');
		var feedback = form.querySelector('.sinxmail-form-feedback');
		var cfg = window.sinxmailFormConfig || {};
		if (!cfg.ajaxUrl) return;

		var formData = new FormData(form);
		formData.append('action', 'sinxmail_subscribe');
		formData.append('nonce', cfg.nonce || '');

		if (btn) {
			btn.disabled = true;
			btn.dataset.origText = btn.textContent;
			btn.textContent = cfg.loading || 'Subscribing...';
		}
		if (feedback) {
			feedback.textContent = '';
			feedback.className = 'sinxmail-form-feedback';
		}

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		})
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (feedback) {
					feedback.textContent = (res.data && res.data.message) ? res.data.message : (cfg.error || 'Error');
					feedback.className = 'sinxmail-form-feedback ' + (res.success ? 'is-success' : 'is-error');
				}
				if (res.success) {
					form.reset();
				}
			})
			.catch(function () {
				if (feedback) {
					feedback.textContent = cfg.error || 'Network error';
					feedback.className = 'sinxmail-form-feedback is-error';
				}
			})
			.finally(function () {
				if (btn) {
					btn.disabled = false;
					btn.textContent = btn.dataset.origText || 'Subscribe';
				}
			});
	});
})();
