(function () {
	var cfg = window.wooqrFreeLabel || {};
	var form = document.getElementById('wqr-free-label-form');
	var label = document.querySelector('.wqr-free-label-preview .wooqr-label--free-store');
	var qr = document.querySelector('.wqr-free-label-preview .iqr-image');
	var statusEl = document.getElementById('wqr-free-label-status');
	var fields = ['title', 'price', 'attr', 'brand', 'sku', 'stock'];
	var zones = ['qr', 'brand', 'title', 'price', 'variation', 'sku', 'stock'];

	function fontCss(key) {
		if (cfg.fonts && cfg.fonts[key]) {
			return cfg.fonts[key];
		}
		return 'inherit';
	}

	function ensureFont(key) {
		var system = { inherit: 1, helvetica: 1, georgia: 1, system: 1, mono: 1 };
		if (!key || system[key]) {
			return;
		}
		var id = 'wooqr-free-gf-' + String(key).replace(/\s+/g, '-').toLowerCase();
		if (document.getElementById(id)) {
			return;
		}
		var link = document.createElement('link');
		link.id = id;
		link.rel = 'stylesheet';
		link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(key).replace(/%20/g, '+') + ':wght@300;400;500;600;700;800&display=swap';
		document.head.appendChild(link);
	}

	function checked(name) {
		return form && form[name] && form[name].checked ? '1' : '0';
	}

	function values() {
		if (!form) {
			return null;
		}
		var data = {
			qr_design_id: form.qr_design_id.value,
			qr_size: form.qr_size.value,
			qr_bg: form.qr_bg.value,
			label_width: form.label_width.value,
			label_pad: form.label_pad.value,
			border_on: checked('border_on'),
			border_color: form.border_color.value,
			label_bg: form.label_bg.value,
			stock_in_bg: form.stock_in_bg.value,
			stock_out_bg: form.stock_out_bg.value
		};
		fields.forEach(function (field) {
			data[field + '_size'] = form[field + '_size'].value;
			data[field + '_font'] = form[field + '_font'].value;
			data[field + '_weight'] = form[field + '_weight'].value;
			data[field + '_color'] = form[field + '_color'].value;
		});
		zones.forEach(function (zone) {
			data['zone_' + zone] = checked('zone_' + zone);
		});
		return data;
	}

	function paintQr(data) {
		if (!qr || !window.WooQRRender || typeof WooQRRender.renderInto !== 'function') {
			return;
		}
		var text = qr.getAttribute('data-wooqr-text') || '';
		var size = parseInt(data.qr_size || '88', 10) || 88;
		if (!text) {
			return;
		}
		qr.setAttribute('data-wooqr-size', String(size));
		WooQRRender.renderInto(qr, text, size, data.qr_design_id || '');
	}

	function applyZones(data) {
		if (!label) {
			return;
		}
		zones.forEach(function (zone) {
			var on = data['zone_' + zone] === '1';
			label.querySelectorAll('[data-zone="' + zone + '"]').forEach(function (node) {
				node.style.display = on ? '' : 'none';
			});
		});
	}

	function applyPreview() {
		var data = values();
		if (!data || !label) {
			return;
		}
		label.style.setProperty('--wooqr-qr-size', data.qr_size + 'px');
		label.style.setProperty('--wooqr-qr-bg', data.qr_bg);
		label.style.setProperty('--wooqr-label-width', data.label_width + 'px');
		label.style.setProperty('--wooqr-label-pad', data.label_pad + 'px');
		label.style.setProperty('--wooqr-label-pad-t', data.label_pad + 'px');
		label.style.setProperty('--wooqr-label-pad-r', data.label_pad + 'px');
		label.style.setProperty('--wooqr-label-pad-b', data.label_pad + 'px');
		label.style.setProperty('--wooqr-label-pad-l', data.label_pad + 'px');
		label.style.setProperty('--wooqr-border-width', data.border_on === '1' ? '1px' : '0px');
		label.style.setProperty('--wooqr-border-color', data.border_color);
		label.style.setProperty('--wooqr-label-bg', data.label_bg);
		label.style.setProperty('--wooqr-stock-in-bg', data.stock_in_bg);
		label.style.setProperty('--wooqr-stock-out-bg', data.stock_out_bg);
		label.style.setProperty('--wooqr-stock-bg', data.stock_in_bg);
		fields.forEach(function (field) {
			ensureFont(data[field + '_font']);
			label.style.setProperty('--wooqr-' + field + '-size', data[field + '_size'] + 'px');
			label.style.setProperty('--wooqr-' + field + '-font', fontCss(data[field + '_font']));
			label.style.setProperty('--wooqr-' + field + '-weight', data[field + '_weight']);
			label.style.setProperty('--wooqr-' + field + '-color', data[field + '_color']);
		});
		applyZones(data);
		Array.prototype.forEach.call(form.querySelectorAll('input[type="range"]'), function (input) {
			var output = form.querySelector('output[for="' + input.id + '"]');
			if (!output) {
				return;
			}
			var px = parseInt(input.value, 10) || 0;
			if (input.getAttribute('data-physical') === '1') {
				var inches = px / 96;
				var cm = inches * 2.54;
				output.textContent = px + 'px · ' + cm.toFixed(1) + 'cm · ' + inches.toFixed(2) + 'in';
			} else {
				output.textContent = px + 'px';
			}
		});
		if (data.zone_qr === '1') {
			paintQr(data);
		}
	}

	function setStatus(text) {
		if (statusEl) {
			statusEl.textContent = text || '';
		}
	}

	if (form) {
		form.addEventListener('input', applyPreview);
		form.addEventListener('change', applyPreview);
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var data = values();
			if (!data || !cfg.ajax) {
				return;
			}
			var body = new FormData();
			body.append('action', 'wooqr_save_free_label');
			body.append('nonce', cfg.nonce || '');
			Object.keys(data).forEach(function (key) {
				body.append(key, data[key]);
			});
			setStatus('');
			fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (res) { return res.json(); })
				.then(function (json) {
					if (!json || !json.success) {
						throw new Error('save failed');
					}
					setStatus(cfg.saved || 'Label style saved.');
				})
				.catch(function () {
					setStatus(cfg.error || 'Could not save the label style.');
				});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', applyPreview);
	} else {
		applyPreview();
	}
})();
