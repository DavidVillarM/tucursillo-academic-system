/**
 * Tucursillo Academic — settings page (OpenAI test).
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var btn = document.getElementById('tas-test-openai');
		var result = document.getElementById('tas-test-openai-result');

		if (!btn || typeof tasSettings === 'undefined') {
			return;
		}

		btn.addEventListener('click', function () {
			btn.disabled = true;
			result.textContent = tasSettings.i18n.testing || 'Probando…';
			result.className = 'tas-settings__test-result';

			var formData = new FormData();
			formData.append('action', 'tas_test_openai');
			formData.append('nonce', tasSettings.nonce);

			fetch(tasSettings.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
				.then(function (response) {
					return response.json().then(function (data) {
						return { ok: response.ok, data: data };
					});
				})
				.then(function (res) {
					btn.disabled = false;

					if (res.ok && res.data && res.data.success) {
						result.textContent = res.data.data.message || 'OK';
						result.className = 'tas-settings__test-result is-success';
						return;
					}

					var msg =
						(res.data && res.data.data && res.data.data.message) ||
						(res.data && res.data.message) ||
						tasSettings.i18n.error;
					result.textContent = msg;
					result.className = 'tas-settings__test-result is-error';
				})
				.catch(function () {
					btn.disabled = false;
					result.textContent = tasSettings.i18n.error;
					result.className = 'tas-settings__test-result is-error';
				});
		});
	});
})();
