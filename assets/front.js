(function () {
	'use strict';
	function init() {
	var root = document.querySelector('.mivacb');
	if (!root) { return; }
	var btn = root.querySelector('.mivacb__btn');
	var panel = root.querySelector('.mivacb__panel');
	var timer;

	function open() {
		clearTimeout(timer);
		panel.hidden = false;
		// next frame so the transition runs
		requestAnimationFrame(function () {
			root.classList.add('is-open');
			btn.setAttribute('aria-expanded', 'true');
			var first = panel.querySelector('a');
			if (first) { first.focus({ preventScroll: true }); }
		});
	}
	function close(focusBtn) {
		root.classList.remove('is-open');
		btn.setAttribute('aria-expanded', 'false');
		timer = setTimeout(function () { panel.hidden = true; }, 450);
		if (focusBtn) { btn.focus({ preventScroll: true }); }
	}
	function isOpen() { return root.classList.contains('is-open'); }

	btn.addEventListener('click', function () { isOpen() ? close(false) : open(); });
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && isOpen()) { close(true); }
	});
	document.addEventListener('click', function (e) {
		if (isOpen() && !root.contains(e.target)) { close(false); }
	});
	panel.addEventListener('click', function (e) {
		if (e.target.closest('a')) { setTimeout(function () { close(false); }, 150); }
	});
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
