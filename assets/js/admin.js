/**
 * Tucursillo Academic System — upload portal (preview → edit → publish).
 */
(function () {
	'use strict';

	var state = {
		previewId: null,
	};

	function qs(sel, root) {
		return (root || document).querySelector(sel);
	}

	function show(el, visible) {
		if (!el) {
			return;
		}
		if (visible) {
			el.removeAttribute('hidden');
		} else {
			el.setAttribute('hidden', 'hidden');
		}
	}

	function setText(el, text) {
		if (!el) {
			return;
		}
		el.textContent = text || '';
		show(el, Boolean(text));
	}

	function showGlobalError(message) {
		var el = qs('#tas-global-notice');
		if (!el) {
			return;
		}
		el.textContent = message || '';
		el.classList.remove('tas-notice--success');
		el.classList.add('tas-notice--error');
		show(el, Boolean(message));
		if (message) {
			el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function clearGlobalNotice() {
		show(qs('#tas-global-notice'), false);
	}

	function extractErrorMessage(data) {
		if (!data) {
			return '';
		}
		if (typeof data === 'string') {
			return data;
		}
		if (data.message) {
			return data.message;
		}
		if (data.data && data.data.message) {
			return data.data.message;
		}
		if (data.code) {
			return data.code;
		}
		return '';
	}

	function getAjaxErrorMessage(result) {
		if (result.data) {
			return extractErrorMessage(result.data);
		}
		return tasAdmin.i18n.uploadError;
	}

	function parseResponse(response) {
		return response.text().then(function (text) {
			var data = null;
			try {
				data = text ? JSON.parse(text) : null;
			} catch (e) {
				data = null;
			}
			return {
				ok: response.ok,
				status: response.status,
				data: data,
				raw: text,
			};
		});
	}

	function fetchHealth() {
		if (typeof tasAdmin === 'undefined' || !qs('#tas-health-checking')) {
			return;
		}

		var statusEl = qs('#tas-health-status');

		fetch(tasAdmin.restUrl + '/health', {
			method: 'GET',
			headers: { 'X-WP-Nonce': tasAdmin.restNonce },
			credentials: 'same-origin',
		})
			.then(parseResponse)
			.then(function (result) {
				show(qs('#tas-health-checking'), false);

				if (result.ok && result.data && result.data.success && result.data.data) {
					setText(
						statusEl,
						'Plugin v' +
							result.data.data.version +
							(result.data.data.learndash ? ' · LearnDash activo' : ' · LearnDash inactivo')
					);
					return;
				}

				setText(statusEl, extractErrorMessage(result.data) || 'Error de API.');
			})
			.catch(function () {
				show(qs('#tas-health-checking'), false);
				setText(statusEl, 'No se pudo conectar con la API.');
			});
	}

	function setLoading(submitting) {
		show(qs('#tas-submit-loading'), submitting);
		show(qs('#tas-submit-label'), !submitting);
		if (qs('#tas-submit')) {
			qs('#tas-submit').disabled = submitting;
		}
	}

	function setPublishLoading(publishing) {
		show(qs('#tas-publish-loading'), publishing);
		show(qs('#tas-publish-label'), !publishing);
		if (qs('#tas-publish')) {
			qs('#tas-publish').disabled = publishing;
		}
	}

	function setAiLoading(loading) {
		show(qs('#tas-ai-loading'), loading);
		var improve = qs('#tas-ai-improve');
		var complete = qs('#tas-ai-complete');
		if (improve) {
			improve.disabled = loading;
		}
		if (complete) {
			complete.disabled = loading;
		}
	}

	function setAiError(message) {
		var el = qs('#tas-notice-ai-error');
		if (!el) {
			return;
		}
		el.textContent = message || '';
		show(el, Boolean(message));
	}

	function setStepIndicator(step) {
		document.querySelectorAll('.tas-steps-indicator__item').forEach(function (item) {
			var n = item.getAttribute('data-step');
			item.classList.toggle('is-active', n === String(step));
		});
	}

	function stripHtml(html) {
		var tmp = document.createElement('div');
		tmp.innerHTML = html || '';
		return tmp.textContent || tmp.innerText || '';
	}

	function showPreviewStep(content, previewId) {
		state.previewId = previewId;
		var textarea = qs('#tas-lesson-content');
		var text = content || '';

		if (textarea) {
			textarea.value = stripHtml(text);
		}

		clearGlobalNotice();
		show(qs('#tas-step-upload'), false);
		show(qs('#tas-step-preview'), true);
		setStepIndicator(2);
		setText(qs('#tas-notice-publish-error'), '');
		setText(qs('#tas-notice-success'), '');
		setAiError('');

		var previewEl = qs('#tas-step-preview');
		if (previewEl) {
			previewEl.classList.add('is-visible');
			window.setTimeout(function () {
				previewEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}, 50);
		}
	}

	function showUploadStep() {
		state.previewId = null;
		show(qs('#tas-step-preview'), false);
		show(qs('#tas-step-upload'), true);
		setStepIndicator(1);
	}

	function bindFileLabel() {
		var input = qs('#tas-file');
		var label = qs('#tas-file-label');
		if (!input || !label) {
			return;
		}
		input.addEventListener('change', function () {
			if (input.files && input.files.length) {
				label.textContent = input.files[0].name;
			}
		});
	}

	function requestPreview(form) {
		if (typeof tasAdmin === 'undefined' || !tasAdmin.ajaxUrl) {
			showGlobalError('Error de configuración del plugin.');
			return;
		}

		var fileInput = qs('#tas-file', form);
		var videoUrlEl = qs('#tas-video-url', form);
		var videoUrl = videoUrlEl ? videoUrlEl.value.trim() : '';
		var hasFile = fileInput && fileInput.files && fileInput.files.length;

		if (!hasFile && !videoUrl) {
			showGlobalError(
				(tasAdmin.i18n && tasAdmin.i18n.missingMaterial) ||
					'Subí un archivo o pegá un enlace de video (Vimeo o Google Drive).'
			);
			return;
		}

		var courseId = qs('#tas-course-id', form);
		if (!courseId || !courseId.value) {
			showGlobalError('Seleccioná un curso.');
			return;
		}

		clearGlobalNotice();
		setLoading(true);

		var formData = new FormData();
		formData.append('course_id', courseId.value);
		formData.append('lesson_title', qs('#tas-lesson-title', form).value);
		formData.append('section_name', qs('#tas-section-name', form).value);
		formData.append('video_url', videoUrl);

		if (hasFile) {
			formData.append('file', fileInput.files[0]);
		}

		formData.append('action', 'tas_lesson_preview');
		formData.append('nonce', tasAdmin.ajaxNonce);

		fetch(tasAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		})
			.then(parseResponse)
			.then(function (result) {
				setLoading(false);

				if (result.raw === '0' || result.raw === '-1') {
					showGlobalError('Error del servidor. Recargá la página e intentá de nuevo.');
					return;
				}

				var payload = result.data;

				if (result.ok && payload && payload.success && payload.data) {
					showPreviewStep(payload.data.content, payload.data.preview_id);
					return;
				}

				showGlobalError(getAjaxErrorMessage({ data: payload }));
			})
			.catch(function () {
				setLoading(false);
				showGlobalError(tasAdmin.i18n.uploadError);
			});
	}

	function requestAiContent(mode) {
		if (typeof tasAdmin === 'undefined' || !tasAdmin.ajaxUrl) {
			return;
		}

		if (tasAdmin.aiConfigured === false) {
			setAiError(
				(tasAdmin.i18n && tasAdmin.i18n.aiNotConfigured) ||
					'La API de OpenAI no está configurada.'
			);
			show(qs('#tas-ai-config-hint'), true);
			return;
		}

		var textarea = qs('#tas-lesson-content');
		var content = textarea ? textarea.value.trim() : '';

		if (!content) {
			setAiError(
				(tasAdmin.i18n && tasAdmin.i18n.aiEmpty) ||
					'Escribí o generá primero una descripción.'
			);
			return;
		}

		setAiError('');
		setAiLoading(true);

		var formData = new FormData();
		formData.append('action', 'tas_lesson_improve_content');
		formData.append('nonce', tasAdmin.ajaxNonce);
		formData.append('content', content);
		formData.append('mode', mode);
		formData.append('lesson_title', (qs('#tas-lesson-title') || {}).value || '');
		formData.append('course_id', (qs('#tas-course-id') || {}).value || '');

		fetch(tasAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		})
			.then(parseResponse)
			.then(function (result) {
				setAiLoading(false);

				var payload = result.data;

				if (result.ok && payload && payload.success && payload.data && payload.data.content) {
					if (textarea) {
						textarea.value = payload.data.content;
						textarea.focus();
					}
					return;
				}

				setAiError(getAjaxErrorMessage({ data: payload }));
			})
			.catch(function () {
				setAiLoading(false);
				setAiError(
					(tasAdmin.i18n && tasAdmin.i18n.aiError) ||
						'No se pudo conectar con el asistente de IA.'
				);
			});
	}

	function publishLesson() {
		if (typeof tasAdmin === 'undefined' || !state.previewId) {
			return;
		}

		var content = qs('#tas-lesson-content').value;
		setPublishLoading(true);
		setText(qs('#tas-notice-publish-error'), '');
		setText(qs('#tas-notice-success'), '');
		clearGlobalNotice();

		var formData = new FormData();
		formData.append('action', 'tas_lesson_publish');
		formData.append('nonce', tasAdmin.ajaxNonce);
		formData.append('preview_id', state.previewId);
		formData.append('content', content);

		fetch(tasAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		})
			.then(parseResponse)
			.then(function (result) {
				setPublishLoading(false);

				var payload = result.data;

				if (result.ok && payload && payload.success) {
					var data = payload.data || {};
					var msg = data.message || tasAdmin.i18n.published;
					if (data.view_link) {
						msg +=
							' <a href="' +
							data.view_link +
							'" target="_blank" rel="noopener">Ver lección</a>';
					}
					var successEl = qs('#tas-notice-success');
					if (successEl) {
						successEl.innerHTML = msg;
						show(successEl, true);
						successEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
					}
					return;
				}

				setText(qs('#tas-notice-publish-error'), getAjaxErrorMessage({ data: payload }));
			})
			.catch(function () {
				setPublishLoading(false);
				setText(qs('#tas-notice-publish-error'), tasAdmin.i18n.uploadError);
			});
	}

	function bindForm() {
		var form = qs('#tas-upload-form');
		if (form) {
			form.addEventListener('submit', function (event) {
				event.preventDefault();
				requestPreview(form);
			});
		}

		var back = qs('#tas-back');
		if (back) {
			back.addEventListener('click', showUploadStep);
		}

		var publish = qs('#tas-publish');
		if (publish) {
			publish.addEventListener('click', publishLesson);
		}

		var aiImprove = qs('#tas-ai-improve');
		if (aiImprove) {
			aiImprove.addEventListener('click', function () {
				requestAiContent('improve');
			});
		}

		var aiComplete = qs('#tas-ai-complete');
		if (aiComplete) {
			aiComplete.addEventListener('click', function () {
				requestAiContent('complete');
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		bindForm();
		bindFileLabel();
		setStepIndicator(1);
		fetchHealth();
	});
})();
