'use strict';

function genqrcode(permalink, id) {
	var el = document.getElementById('product_qrcode_' + id);
	if (!el) {
		return;
	}
	if (permalink) {
		el.setAttribute('data-wooqr-text', permalink);
	}
	paintQrSlot(el);
}

function paintQrSlot(el) {
	if (!el || el.getAttribute('data-wooqr-painted') === '1') {
		return;
	}
	var permalink = el.getAttribute('data-wooqr-text') || '';
	if (!permalink) {
		return;
	}
	var size = 200;
	var attrSize = parseInt(el.getAttribute('data-wooqr-size') || '', 10);
	if (attrSize) {
		size = Math.min(400, Math.max(80, attrSize));
	} else if (window.wooqr_options && wooqr_options.qr_options && wooqr_options.qr_options.size) {
		size = Math.min(400, Math.max(80, parseInt(wooqr_options.qr_options.size, 10) || 200));
	}
	var meta = el.closest('.product_qrcode_meta');
	if (meta) {
		var box = meta.clientWidth || (meta.parentElement && meta.parentElement.clientWidth) || 0;
		size = box > 0 ? Math.max(80, Math.min(size, box - 20, 220)) : Math.min(size, 220);
	}
	el.setAttribute('data-wooqr-painted', '1');
	if (window.WooQRRender && typeof WooQRRender.renderInto === 'function') {
		WooQRRender.renderInto(el, permalink, size, '');
		return;
	}
	if (typeof kjua !== 'function' || !window.wooqr_options) {
		el.removeAttribute('data-wooqr-painted');
		return;
	}
	wooqr_options.qr_options.text = permalink;
	if (wooqr_options.qr_options.image && typeof wooqr_options.qr_options.image === 'string') {
		var wooqr_img = document.createElement('img');
		wooqr_img.src = wooqr_options.qr_options.image;
		wooqr_options.qr_options.image = wooqr_img;
	}
	el.appendChild(kjua(wooqr_options.qr_options));
}

function paintQueuedQrs() {
	var nodes = document.querySelectorAll('.product_qrcode[data-wooqr-text]');
	Array.prototype.forEach.call(nodes, paintQrSlot);
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', paintQueuedQrs);
} else {
	paintQueuedQrs();
}
