<?php
/**
 * Plugin Name: Fix Chrome Login
 * Description: Forces the WordPress login password field (#user_pass) to be interactive and editable for Chrome password managers.
 * Version: 1.0.0
 * Author: AKTIF SPOR
 */

add_action(
	'login_footer',
	function () {
		?>
		<style id="fix-chrome-login-style">
			#user_pass {
				pointer-events: auto !important;
				user-select: text !important;
				opacity: 1 !important;
				position: relative !important;
				z-index: 99999 !important;
				background-color: #ffffff !important;
			}
		</style>
		<script id="fix-chrome-login-script">
			(function () {
				function fixPassField() {
					var el = document.getElementById('user_pass');
					if (!el) { return; }
					if (el.disabled) { el.disabled = false; }
					if (el.getAttribute('readonly')) { el.removeAttribute('readonly'); }
					el.setAttribute('autocomplete', 'current-password');
					el.style.setProperty('pointer-events', 'auto', 'important');
					el.style.setProperty('user-select', 'text', 'important');
					el.style.setProperty('opacity', '1', 'important');
					el.style.setProperty('position', 'relative', 'important');
					el.style.setProperty('z-index', '99999', 'important');
					el.style.setProperty('background-color', '#ffffff', 'important');
				}
				document.addEventListener('DOMContentLoaded', fixPassField);
				document.addEventListener('focusin', function (e) {
					if (e.target && e.target.id === 'user_pass') { fixPassField(); }
				}, true);
				document.addEventListener('click', function (e) {
					if (e.target && e.target.id === 'user_pass') { fixPassField(); }
				}, true);
				fixPassField();
			})();
		</script>
		<?php
	}
);
