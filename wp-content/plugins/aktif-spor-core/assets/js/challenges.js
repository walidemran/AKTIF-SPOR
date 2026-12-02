/* AKTİF SPOR — Monthly Challenges interactions (tabs, join, progress). */
(function () {
	'use strict';

	var D = window.asclData || {};

	function post(action, fields, done) {
		var data = new FormData();
		data.append('action', action);
		data.append('nonce', D.nonce || '');
		Object.keys(fields || {}).forEach(function (key) { data.append(key, fields[key]); });

		fetch(D.ajaxUrl || '', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(done)
			.catch(function () { done({ success: false, data: { message: D.error } }); });
	}

	function message(scope, text) {
		var el = scope && scope.querySelector('.ascl-msg');
		if (el) { el.textContent = text || ''; }
	}

	function activeChallenge() {
		var panel = document.querySelector('.ascl-panel.is-active');
		return panel ? parseInt(panel.getAttribute('data-challenge'), 10) : 0;
	}

	document.addEventListener('click', function (e) {
		var tab = e.target.closest('.ascl-tab');
		if (tab) {
			var id = tab.getAttribute('data-challenge');
			document.querySelectorAll('.ascl-tab').forEach(function (t) {
				t.classList.toggle('is-active', t === tab);
				t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
			});
			document.querySelectorAll('.ascl-panel').forEach(function (p) {
				var show = p.getAttribute('data-challenge') === id;
				p.classList.toggle('is-active', show);
				p.hidden = !show;
			});
			return;
		}

		var join = e.target.closest('.ascl-join');
		if (join) {
			var scope = join.closest('.ascl-action');
			post('ascl_join', { challenge_id: activeChallenge() }, function (res) {
				message(scope, (res && res.data && res.data.message) || D.error);
				if (res && res.success) { window.location.reload(); }
			});
		}
	});

	document.addEventListener('submit', function (e) {
		var form = e.target.closest('.ascl-progress-form');
		if (!form) { return; }

		e.preventDefault();
		var scope = form.closest('.ascl-action');
		var input = form.querySelector('[name="ascl_value"]');

		post('ascl_progress', {
			challenge_id: activeChallenge(),
			value: input ? input.value : 0
		}, function (res) {
			message(scope, (res && res.data && res.data.message) || D.error);
			if (res && res.success) { window.location.reload(); }
		});
	});
}());
