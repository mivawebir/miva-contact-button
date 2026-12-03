jQuery(function ($) {
	var $p = $('.mivacb--preview');

	function onColor(hex) {
		hex = (hex || '').replace('#', '');
		if (hex.length === 3) { hex = hex.replace(/(.)/g, '$1$1'); }
		if (hex.length !== 6) { return '#ffffff'; }
		var l = [0, 2, 4].map(function (i) {
			var c = parseInt(hex.substr(i, 2), 16) / 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		});
		return (0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2]) > 0.45 ? '#111827' : '#ffffff';
	}
	function setColor(c) {
		if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(c)) { return; }
		$p[0].style.setProperty('--mivacb-c', c);
		$p[0].style.setProperty('--mivacb-on', onColor(c));
	}

	$('.mivacb-color').wpColorPicker({
		change: function (e, ui) { setColor(ui.color.toString()); },
		clear: function () { setColor($('.mivacb-color').data('default-color')); }
	});
	$('.mivacb-color').on('input', function () { setColor(this.value); });

	$('input[name$="[position]"]').on('change', function () {
		$p.removeClass('mivacb--left mivacb--right').addClass('mivacb--' + this.value);
	});
	$('input[name$="[icon_style]"]').on('change', function () {
		$p.removeClass('mivacb--brand mivacb--theme').addClass('mivacb--' + this.value);
	});
	function bindText(sel, target) {
		$(sel).on('input', function () {
			var v = $.trim(this.value);
			$p.find(target).text(v).prop('hidden', v === '');
		});
	}
	bindText('#mivacb-title', '.mivacb__title');
	bindText('#mivacb-subtitle', '.mivacb__sub');
	bindText('#mivacb-label', '.mivacb__label');

	var fa = '۰۱۲۳۴۵۶۷۸۹', ar = '٠١٢٣٤٥٦٧٨٩';
	$('.mivacb-grid input').on('input', function () {
		var $li = $p.find('li[data-key="' + $(this).data('key') + '"]');
		var v = $.trim(this.value);
		if ($(this).data('type') === 'phone') {
			v = v.replace(/[۰-۹]/g, function (d) { return fa.indexOf(d); }).replace(/[٠-٩]/g, function (d) { return ar.indexOf(d); }).replace(/[^\d+]/g, '');
		} else {
			v = v.replace(/^https?:\/\/[^\/]+\//i, '').replace(/[?#].*$/, '').replace(/^[@\/\s]+|[\/\s]+$/g, '');
			v = v ? '@' + v : '';
		}
		$li.find('.mivacb__val').text(v);
		$li.prop('hidden', v === '');
	});

	// preview is static: links do nothing
	$p.on('click', 'a, button', function (e) { e.preventDefault(); });
});
