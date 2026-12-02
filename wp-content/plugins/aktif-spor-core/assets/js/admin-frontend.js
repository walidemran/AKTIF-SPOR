/* AKTİF SPOR — front-end admin panel: AJAX form submissions + notices. */
(function () {
	'use strict';

	var D = window.asamData || {};

	function noticeUrl(notice) {
		var url = new URL(window.location.href);
		url.searchParams.delete('asam_notice');
		url.searchParams.set('asam_notice', notice);
		return url.toString();
	}

	function toast(message, ok) {
		var el = document.getElementById('asam-front-toast');
		if (!el) {
			el = document.createElement('div');
			el.id = 'asam-front-toast';
			el.setAttribute('role', 'status');
			el.setAttribute('aria-live', 'polite');
			el.style.cssText = 'position:fixed;inset-inline-end:22px;bottom:22px;z-index:100002;padding:12px 18px;border-radius:12px;color:#fff;font-weight:700;box-shadow:0 10px 30px rgba(2,6,23,.25)';
			document.body.appendChild(el);
		}
		el.textContent = message || '';
		el.style.background = ok ? '#0f766e' : '#b91c1c';
		el.hidden = false;
		setTimeout(function () { el.hidden = true; }, 4000);
	}

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || !form.classList || !form.classList.contains('asam-front-ajax')) { return; }
		if (e.defaultPrevented) { return; } // inline confirm() was declined

		e.preventDefault();

		var action = form.querySelector('[name="asam_action"]');
		var scope = form.querySelector('[name="asam_scope"]');
		if (!action || !scope) { return; }

		var map = {
			'booking:update': 'booking_update',
			'booking:cancel': 'booking_cancel',
			'booking:delete': 'booking_delete',
			'booking:create': 'booking_create',
			'member:update': 'member_update',
			'member:delete': 'member_delete'
		};
		var key = scope.value + ':' + action.value;
		var ajaxAction = map[key];
		if (!ajaxAction) { return; }

		var data = new FormData(form);
		data.append('action', 'asam_run_action');
		data.append('nonce', D.nonce || '');
		data.append('asam_ajax_action', ajaxAction);

		fetch(D.ajaxUrl || '', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || 'Error', false);
					return;
				}
				window.location.href = noticeUrl(res.data.notice || 'saved');
			})
			.catch(function () { toast('Error', false); });
	});
}());
