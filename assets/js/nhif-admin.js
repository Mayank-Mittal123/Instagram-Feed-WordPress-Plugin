(function () {
	'use strict';

	function showNotice(type, message) {
		var box = document.getElementById('nhif-ajax-notice');
		if (!box) {
			return;
		}
		box.className = 'notice is-dismissible notice-' + (type === 'error' ? 'error' : 'success');
		box.querySelector('p').textContent = message;
		box.style.display = 'block';
	}

	function runAjaxAction(action, button) {
		if (!window.nhifAdmin) {
			return;
		}
		var originalText = button.textContent;
		button.disabled = true;
		button.textContent = nhifAdmin.i18n.working;

		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', nhifAdmin.nonce);

		fetch(nhifAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (data) {
				if (data && data.success) {
					showNotice('success', data.data.message);
				} else {
					var msg = (data && data.data && data.data.message) ? data.data.message : nhifAdmin.i18n.requestError;
					showNotice('error', msg);
				}
			})
			.catch(function () {
				showNotice('error', nhifAdmin.i18n.requestError);
			})
			.finally(function () {
				button.disabled = false;
				button.textContent = originalText;
			});
	}

	document.addEventListener('DOMContentLoaded', function () {
		// Copy buttons for shortcodes and redirect URI.
		document.querySelectorAll('.nhif-copy-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var value = btn.getAttribute('data-copy') || '';
				if (!value) {
					return;
				}
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(value).then(function () {
						btn.textContent = nhifAdmin.i18n.copied;
						setTimeout(function () {
							btn.textContent = nhifAdmin.i18n.copy;
						}, 1800);
					});
				} else {
					var tmp = document.createElement('textarea');
					tmp.value = value;
					document.body.appendChild(tmp);
					tmp.select();
					document.execCommand('copy');
					document.body.removeChild(tmp);
					btn.textContent = nhifAdmin.i18n.copied;
					setTimeout(function () {
						btn.textContent = nhifAdmin.i18n.copy;
					}, 1800);
				}
			});
		});

		var testBtn = document.getElementById('nhif-btn-test');
		if (testBtn) {
			testBtn.addEventListener('click', function () {
				runAjaxAction('nhif_test_connection', testBtn);
			});
		}

		var cacheBtn = document.getElementById('nhif-btn-clear-cache');
		if (cacheBtn) {
			cacheBtn.addEventListener('click', function () {
				runAjaxAction('nhif_clear_cache', cacheBtn);
			});
		}

		var refreshBtn = document.getElementById('nhif-btn-refresh-token');
		if (refreshBtn) {
			refreshBtn.addEventListener('click', function () {
				runAjaxAction('nhif_refresh_token', refreshBtn);
			});
		}
	});
})();
