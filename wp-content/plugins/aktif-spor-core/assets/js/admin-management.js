/* AKTİF SPOR — admin dashboards: drawers, resource lists, slot conflict check. */
(function () {
	'use strict';

	var D = window.asamData || {};
	var bookingDrawer = document.getElementById('asam-booking-drawer');
	var memberDrawer = document.getElementById('asam-member-drawer');
	var bookingForm = document.getElementById('asam-booking-form');
	var typeSelect = document.getElementById('asam-type-select');
	var resourceSelect = document.getElementById('asam-resource-select');
	var slotCheck = document.getElementById('asam-slot-check');
	var timer = null;

	function resources(type) {
		return 'pt' === type ? (D.trainers || []) : (D.halls || []);
	}

	function fillResources(type, selected) {
		if (!resourceSelect) { return; }
		var list = resources(type);
		resourceSelect.innerHTML = list.map(function (item) {
			return '<option value="' + item.id + '"' + (String(item.id) === String(selected) ? ' selected' : '') + '>' + item.title + '</option>';
		}).join('');
	}

	function openDrawer(drawer) {
		if (drawer) { drawer.hidden = false; }
		document.body.style.overflow = 'hidden';
	}

	function closeDrawers() {
		if (bookingDrawer) { bookingDrawer.hidden = true; }
		if (memberDrawer) { memberDrawer.hidden = true; }
		document.body.style.overflow = '';
	}

	function checkSlot() {
		if (!slotCheck || !bookingForm) { return; }
		var bookingId = document.getElementById('asam-booking-id');
		var payload = new FormData();
		payload.append('action', 'asam_check_slot');
		payload.append('nonce', D.nonce || '');
		payload.append('booking_type', typeSelect ? typeSelect.value : 'hall');
		payload.append('resource_id', resourceSelect ? resourceSelect.value : '0');
		payload.append('booking_id', bookingId ? bookingId.value : '0');
		payload.append('date', document.getElementById('asam-date').value);
		payload.append('start_time', document.getElementById('asam-start').value);
		payload.append('end_time', document.getElementById('asam-end').value);

		slotCheck.className = 'asam-slot-check';
		slotCheck.textContent = D.checking || 'Checking…';

		fetch(D.ajaxUrl || '', { method: 'POST', body: payload, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { slotCheck.textContent = (res && res.data && res.data.message) || ''; return; }
				slotCheck.textContent = res.data.message || '';
				slotCheck.className = 'asam-slot-check ' + (res.data.available ? 'asam-free' : 'asam-conflict');
			})
			.catch(function () { slotCheck.textContent = ''; });
	}

	function scheduleCheck() {
		if (timer) { clearTimeout(timer); }
		timer = setTimeout(checkSlot, 350);
	}

	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-asam-close]')) { closeDrawers(); return; }

		var create = e.target.closest('#asam-new-booking');
		if (create && bookingForm) {
			bookingForm.reset();
			document.getElementById('asam-form-action').value = 'create';
			document.getElementById('asam-booking-id').value = '0';
			document.getElementById('asam-slot-check').textContent = '';
			Array.prototype.forEach.call(bookingForm.querySelectorAll('.asam-create-only'), function (el) { el.hidden = false; });
			fillResources(typeSelect ? typeSelect.value : 'hall', 0);
			openDrawer(bookingDrawer);
			return;
		}

		var editBooking = e.target.closest('.asam-edit-booking');
		if (editBooking && bookingForm) {
			bookingForm.reset();
			document.getElementById('asam-form-action').value = 'update';
			document.getElementById('asam-booking-id').value = editBooking.getAttribute('data-id');
			var type = editBooking.getAttribute('data-type') || 'hall';
			typeSelect.value = type;
			fillResources(type, editBooking.getAttribute('data-resource'));
			document.getElementById('asam-date').value = editBooking.getAttribute('data-date') || '';
			document.getElementById('asam-start').value = editBooking.getAttribute('data-start') || '';
			document.getElementById('asam-end').value = editBooking.getAttribute('data-end') || '';
			document.getElementById('asam-status-select').value = editBooking.getAttribute('data-status') || 'pending';
			document.getElementById('asam-credits').value = editBooking.getAttribute('data-credits') || '0';
			document.getElementById('asam-note').value = editBooking.getAttribute('data-note') || '';
			document.getElementById('asam-slot-check').textContent = '';
			Array.prototype.forEach.call(bookingForm.querySelectorAll('.asam-create-only'), function (el) { el.hidden = true; });
			openDrawer(bookingDrawer);
			scheduleCheck();
			return;
		}

		var editMember = e.target.closest('.asam-edit-member');
		if (editMember) {
			var form = document.getElementById('asam-member-form');
			if (!form) { return; }
			form.reset();
			document.getElementById('asam-member-id').value = editMember.getAttribute('data-id');
			document.getElementById('asam-member-name').value = editMember.getAttribute('data-name') || '';
			document.getElementById('asam-member-phone').value = editMember.getAttribute('data-phone') || '';
			document.getElementById('asam-member-birth').value = editMember.getAttribute('data-birth') || '';
			document.getElementById('asam-member-gender').value = editMember.getAttribute('data-gender') || '';
			document.getElementById('asam-member-emergency').value = editMember.getAttribute('data-emergency') || '';
			document.getElementById('asam-member-address').value = editMember.getAttribute('data-address') || '';
			document.getElementById('asam-member-status').value = editMember.getAttribute('data-status') || 'active';
			openDrawer(memberDrawer);
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { closeDrawers(); }
	});

	if (typeSelect) {
		typeSelect.addEventListener('change', function () { fillResources(typeSelect.value, 0); scheduleCheck(); });
	}

	['asam-date', 'asam-start', 'asam-end', 'asam-resource-select'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) { el.addEventListener('change', scheduleCheck); }
	});
}());
