/**
 * Shared QR render helper (qr-code-styling) with kjua fallback.
 * Expects window.QRCodeStyling and optional window.wooqr.qr_designs store.
 */
(function (window) {
	'use strict';

	function clone(obj) {
		return obj ? JSON.parse(JSON.stringify(obj)) : {};
	}

	function getStore() {
		if (window.wooqr && wooqr.qr_designs && wooqr.qr_designs.designs) {
			return wooqr.qr_designs;
		}
		if (window.wooqrQrDesigns && wooqrQrDesigns.store) {
			return wooqrQrDesigns.store;
		}
		return { active_id: 'default', designs: {} };
	}

	function resolveDesignId(designId) {
		var store = getStore();
		var id = designId || '';
		if (id === '' || id === 'site' || id === 'active') {
			id = store.active_id || 'default';
		}
		if (!store.designs || !store.designs[id]) {
			id = store.active_id || 'default';
		}
		if (!store.designs || !store.designs[id]) {
			id = 'default';
		}
		return id;
	}

	function optionsFor(designId) {
		var store = getStore();
		var id = resolveDesignId(designId);
		var design = store.designs && store.designs[id] ? store.designs[id] : null;
		var opts = design && design.options ? clone(design.options) : {};
		if (!opts.dotsOptions) {
			opts = {
				type: 'canvas',
				shape: 'square',
				margin: 10,
				qrOptions: { typeNumber: 0, errorCorrectionLevel: 'H' },
				imageOptions: {
					hideBackgroundDots: true,
					imageSize: 0.4,
					margin: 0,
					crossOrigin: 'anonymous'
				},
				dotsOptions: { type: 'square', color: '#000000', roundSize: true },
				cornersSquareOptions: { type: 'square', color: '#000000' },
				cornersDotOptions: { type: 'square', color: '#000000' },
				backgroundOptions: { color: '#ffffff' },
				image: ''
			};
		}
		return opts;
	}

	function buildRenderOptions(text, displaySize, designId, forPng, background) {
		var opts = optionsFor(designId);
		stripLabelKeys(opts);
		var display = Math.max(24, parseInt(displaySize, 10) || 70);
		var pixel = forPng ? Math.max(display * 2, 160) : display;
		opts.width = pixel;
		opts.height = pixel;
		opts.data = String(text || '');
		// Canvas PNG export is reliable for bake/PDF; SVG is more reliable for on-screen append.
		opts.type = forPng ? 'canvas' : 'svg';

		// Quiet zone must leave room for modules — large margins on tiny cells blank the QR.
		var maxMargin = Math.max(0, Math.floor(pixel * 0.12));
		var margin = parseInt(opts.margin, 10);
		if (isNaN(margin) || margin < 0) {
			margin = 4;
		}
		opts.margin = Math.min(margin, maxMargin);

		opts.backgroundOptions = opts.backgroundOptions || {};
		if (background && /^#[0-9a-fA-F]{3,8}$/.test(String(background))) {
			opts.backgroundOptions.color = String(background);
		}
		if (opts.shape === 'circle') {
			opts.backgroundOptions.round = 1;
		}

		// Skip the logo only on tiny cells where it would cover the modules.
		// Label QRs ship at 64–120px; dropping the logo below 140px hid it on every label.
		if (!opts.image || display < 40) {
			delete opts.image;
		}

		return opts;
	}


	var LABEL_KEYS = ['label_top', 'label_bottom', 'label_color', 'label_band_color', 'label_outer_color', 'label_inner_color', 'label_band', 'label_shift', 'label_tracking', 'label_size', 'label_outer_width', 'label_inner_width'];
	var RING_MIN_SIZE = 160;

	function stripLabelKeys(opts) {
		if (!opts) {
			return opts;
		}
		for (var i = 0; i < LABEL_KEYS.length; i++) {
			delete opts[LABEL_KEYS[i]];
		}
		return opts;
	}

	function hasCircleLabels(options) {
		if (!options || options.shape !== 'circle') {
			return false;
		}
		return !!(String(options.label_top || '').trim() || String(options.label_bottom || '').trim());
	}

	function loadImage(src) {
		return new Promise(function (resolve, reject) {
			var img = new Image();
			img.onload = function () {
				resolve(img);
			};
			img.onerror = function () {
				reject(new Error('qr image'));
			};
			img.src = src;
		});
	}

	/**
	 * Letters follow the rim. Top reads left to right. Bottom reads left to right
	 * with the baseline on the outside of the circle.
	 */
	function drawArcText(ctx, text, cx, cy, radius, placement, color, fontPx, tracking) {
		text = String(text || '').trim();
		if (!text) {
			return;
		}
		var chars = Array.from(text);
		ctx.save();
		ctx.fillStyle = color || '#111111';
		ctx.font = '600 ' + fontPx + 'px Arial, Helvetica, sans-serif';
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';
		var gap = Math.max(0, fontPx * 0.08 + (tracking || 0));
		var widths = chars.map(function (ch) {
			return ctx.measureText(ch).width;
		});
		var total = widths.reduce(function (sum, w) {
			return sum + w;
		}, 0) + gap * Math.max(0, chars.length - 1);
		var span = Math.min(Math.PI * 0.95, total / Math.max(radius, 1));
		var cursor = -span / 2;
		var i;
		for (i = 0; i < chars.length; i++) {
			var half = (widths[i] / radius) / 2;
			var local = cursor + half;
			var angle = placement === 'top' ? (-Math.PI / 2 + local) : (Math.PI / 2 - local);
			var x = cx + Math.cos(angle) * radius;
			var y = cy + Math.sin(angle) * radius;
			ctx.save();
			ctx.translate(x, y);
			ctx.rotate(placement === 'top' ? angle + Math.PI / 2 : angle - Math.PI / 2);
			ctx.fillText(chars[i], 0, 0);
			ctx.restore();
			cursor += widths[i] / radius + gap / radius;
		}
		ctx.restore();
	}

	function stickerNumber(options, key, fallback, min, max) {
		var n = parseFloat(options && options[key]);
		if (isNaN(n)) {
			n = fallback;
		}
		return Math.max(min, Math.min(max, n));
	}

	function stickerMetrics(options, size) {
		var radius = size / 2 - 1;
		var outerW = radius * stickerNumber(options, 'label_outer_width', 3, 0, 12) / 100;
		var innerW = radius * stickerNumber(options, 'label_inner_width', 2, 0, 12) / 100;
		var band = radius * stickerNumber(options, 'label_band', 22, 8, 42) / 100;
		var qrR = radius - outerW - band - innerW;
		var minQr = radius * 0.4;
		if (qrR < minQr) {
			band = Math.max(radius * 0.08, radius - outerW - innerW - minQr);
			qrR = radius - outerW - band - innerW;
		}
		var bandInner = qrR + innerW;
		var bandOuter = radius - outerW;
		var fontPx = Math.max(8, (bandOuter - bandInner) * stickerNumber(options, 'label_size', 68, 35, 100) / 100 * 0.72);
		var shift = stickerNumber(options, 'label_shift', 0, -40, 40) / 100;
		var textR = bandInner + (bandOuter - bandInner) / 2 + shift * (bandOuter - bandInner) * 0.35;
		textR = Math.max(bandInner + fontPx * 0.45, Math.min(bandOuter - fontPx * 0.45, textR));
		return {
			radius: radius,
			outerW: outerW,
			innerW: innerW,
			qrR: qrR,
			textR: textR,
			fontPx: fontPx
		};
	}

	function paintSticker(qrImage, options, size) {
		var canvas = document.createElement('canvas');
		canvas.width = size;
		canvas.height = size;
		var ctx = canvas.getContext('2d');
		var bg = (options.backgroundOptions && options.backgroundOptions.color) || '#ffffff';
		var ink = options.label_color || '#111111';
		var bandColor = options.label_band_color || '#ffffff';
		var outerColor = options.label_outer_color || '#111111';
		var innerColor = options.label_inner_color || '#111111';
		var m = stickerMetrics(options, size);
		var cx = size / 2;
		var cy = size / 2;

		ctx.clearRect(0, 0, size, size);
		ctx.beginPath();
		ctx.arc(cx, cy, m.radius, 0, Math.PI * 2);
		ctx.fillStyle = outerColor;
		ctx.fill();

		ctx.beginPath();
		ctx.arc(cx, cy, Math.max(1, m.radius - m.outerW), 0, Math.PI * 2);
		ctx.fillStyle = bandColor;
		ctx.fill();

		ctx.beginPath();
		ctx.arc(cx, cy, Math.max(1, m.qrR + m.innerW), 0, Math.PI * 2);
		ctx.fillStyle = bg;
		ctx.fill();

		var drawSize = Math.round(m.qrR * 2);
		var drawX = Math.round((size - drawSize) / 2);
		var drawY = Math.round((size - drawSize) / 2);
		ctx.save();
		ctx.beginPath();
		ctx.arc(cx, cy, Math.max(1, m.qrR), 0, Math.PI * 2);
		ctx.clip();
		ctx.imageSmoothingEnabled = false;
		ctx.drawImage(qrImage, drawX, drawY, drawSize, drawSize);
		ctx.restore();

		if (m.innerW > 0.4) {
			ctx.beginPath();
			ctx.arc(cx, cy, m.qrR + m.innerW / 2, 0, Math.PI * 2);
			ctx.strokeStyle = innerColor;
			ctx.lineWidth = m.innerW;
			ctx.stroke();
		}

		var tracking = stickerNumber(options, 'label_tracking', 10, 0, 80) * (size / 400);
		drawArcText(ctx, options.label_top, cx, cy, m.textR, 'top', ink, m.fontPx, tracking);
		drawArcText(ctx, options.label_bottom, cx, cy, m.textR, 'bottom', ink, m.fontPx, tracking);
		return canvas;
	}

	/**
	 * Render the inner circle QR. qr-code-styling's circle shape throws for some
	 * size and margin pairs, so try a few margins until one draws.
	 */
	function innerQrBlob(innerOpts) {
		var margins = [];
		var baseMargin = parseInt(innerOpts.margin, 10) || 4;
		[baseMargin, 2, 4, 6, 8, 10, 12].forEach(function (m) {
			if (margins.indexOf(m) < 0) {
				margins.push(m);
			}
		});
		var baseSize = parseInt(innerOpts.width, 10) || 64;
		var offsets = [0, 1, -1, 2, -2, 3, -3, 4, -4, 5, -5, 6, -6, 7, -7, 8, -8, 9, -9, 10, -10, 11, -11, 12, -12];
		var candidates = [];
		offsets.forEach(function (off) {
			var size = baseSize + off;
			if (size < 48) {
				return;
			}
			margins.forEach(function (m) {
				candidates.push({ size: size, margin: m });
			});
		});
		var i = 0;
		function next() {
			if (i >= candidates.length) {
				return Promise.resolve(null);
			}
			var pick = candidates[i++];
			var o = clone(innerOpts);
			o.width = pick.size;
			o.height = pick.size;
			o.margin = pick.margin;
			try {
				var qr = new window.QRCodeStyling(o);
				return qr.getRawData('png').then(function (blob) {
					return blob || next();
				}).catch(function () {
					return next();
				});
			} catch (err) {
				return next();
			}
		}
		return next();
	}

	/**
	 * Paint the circle sticker (ring text + code) onto a canvas.
	 */
	function stickerCanvas(text, options, size, background) {
		if (!text || !canStyle() || !options) {
			return Promise.resolve(null);
		}
		size = Math.max(48, parseInt(size, 10) || parseInt(options.size, 10) || 280);
		var design = clone(options);
		design.shape = 'circle';
		if (background && /^#[0-9a-fA-F]{3,8}$/.test(String(background))) {
			design.backgroundOptions = design.backgroundOptions || {};
			design.backgroundOptions.color = String(background);
		}
		var m = stickerMetrics(design, size);
		var inner = Math.max(64, Math.round(m.qrR * 2));
		var innerOpts = clone(design);
		stripLabelKeys(innerOpts);
		innerOpts.width = inner;
		innerOpts.height = inner;
		innerOpts.data = String(text || '');
		innerOpts.type = 'canvas';
		innerOpts.margin = Math.max(2, Math.min(12, parseInt(design.margin, 10) || 4));
		innerOpts.backgroundOptions = innerOpts.backgroundOptions || {};
		innerOpts.backgroundOptions.round = 1;
		if (!innerOpts.image || inner < 48) {
			delete innerOpts.image;
		}
		return innerQrBlob(innerOpts).then(function (blob) {
			if (!blob) {
				return null;
			}
			return blobToDataUrl(blob);
		}).then(function (url) {
			if (!url) {
				return null;
			}
			return loadImage(url).then(function (img) {
				return paintSticker(img, design, size);
			});
		}).catch(function (err) {
			console.warn('wooqr sticker', err);
			return null;
		});
	}

	function stickerDataUrl(text, options, size, background) {
		return stickerCanvas(text, options, size, background).then(function (canvas) {
			return canvas ? canvas.toDataURL('image/png') : '';
		});
	}

	function canStyle() {
		return typeof window.QRCodeStyling === 'function';
	}

	function drawingPromise(qr) {
		if (!qr) {
			return Promise.resolve();
		}
		return qr._canvasDrawingPromise || qr._svgDrawingPromise || Promise.resolve();
	}

	function hasDrawnNode(el) {
		if (!el) {
			return false;
		}
		var node = el.querySelector('canvas, svg, img');
		if (!node) {
			return false;
		}
		if (node.tagName === 'CANVAS') {
			return node.width > 0 && node.height > 0;
		}
		if (node.tagName === 'SVG') {
			return node.childNodes && node.childNodes.length > 0;
		}
		return !!(node.getAttribute('src') || node.src);
	}

	function placeImg(el, dataUrl, size) {
		el.innerHTML = '';
		var img = document.createElement('img');
		img.src = dataUrl;
		img.alt = '';
		img.width = size;
		img.height = size;
		img.decoding = 'async';
		img.style.cssText = [
			'width:' + size + 'px',
			'height:' + size + 'px',
			'max-width:none',
			'max-height:none',
			'display:block',
			'image-rendering:pixelated'
		].join(';');
		el.appendChild(img);
		return img;
	}

	/**
	 * Append styled QR into element. Returns Promise.
	 * Bulk-friendly: prefers PNG <img> so sheet reflow cannot leave a blank canvas.
	 */
	function renderInto(el, text, size, designId) {
		if (!el || !text) {
			return Promise.resolve(null);
		}
		size = Math.max(24, parseInt(size, 10) || 70);
		el.style.width = size + 'px';
		el.style.height = size + 'px';
		el.style.padding = '0';
		el.style.boxSizing = 'border-box';
		el.setAttribute('data-wooqr-size', String(size));
		el.setAttribute('data-wooqr-text', String(text));
		el.setAttribute('data-wooqr-design', resolveDesignId(designId));
		var slotBg = el.getAttribute('data-wooqr-bg') || '';

		var token = String(Date.now()) + '-' + Math.random().toString(36).slice(2, 8);
		el.setAttribute('data-wooqr-token', token);

		if (!canStyle()) {
			el.innerHTML = '';
			return Promise.resolve(renderKjuaFallback(el, text, size));
		}

		// Stable path for labels/bulk: bake to PNG <img> (survives DOM moves / reflow).
		return pngDataUrl(text, size, designId, slotBg).then(function (dataUrl) {
			if (el.getAttribute('data-wooqr-token') !== token) {
				return null;
			}
			if (dataUrl) {
				placeImg(el, dataUrl, size);
				return dataUrl;
			}
			el.innerHTML = '';
			return renderKjuaFallback(el, text, size);
		}).catch(function (err) {
			console.warn('wooqr styled qr', err);
			if (el.getAttribute('data-wooqr-token') !== token) {
				return null;
			}
			el.innerHTML = '';
			return renderKjuaFallback(el, text, size);
		});
	}

	/**
	 * Live preview helper — append SVG/canvas directly (design editor).
	 */
	function renderPreview(el, text, size, designId) {
		if (!el || !text) {
			return Promise.resolve(null);
		}
		size = Math.max(48, parseInt(size, 10) || 280);
		el.innerHTML = '';
		el.style.width = size + 'px';
		el.style.height = size + 'px';

		if (!canStyle()) {
			return Promise.resolve(renderKjuaFallback(el, text, size));
		}

		try {
			var opts = buildRenderOptions(text, size, designId, false);
			var qr = new window.QRCodeStyling(opts);
			qr.append(el);
			return drawingPromise(qr).then(function () {
				if (!hasDrawnNode(el)) {
					el.innerHTML = '';
					return renderKjuaFallback(el, text, size);
				}
				var node = el.firstElementChild;
				if (node) {
					node.style.width = size + 'px';
					node.style.height = size + 'px';
					node.style.maxWidth = 'none';
					node.style.maxHeight = 'none';
					node.style.display = 'block';
				}
				return qr;
			}).catch(function () {
				el.innerHTML = '';
				return renderKjuaFallback(el, text, size);
			});
		} catch (err) {
			console.warn('wooqr preview qr', err);
			el.innerHTML = '';
			return Promise.resolve(renderKjuaFallback(el, text, size));
		}
	}

	function renderKjuaFallback(el, text, size) {
		if (typeof window.kjua !== 'function') {
			return null;
		}
		var base = (window.wooqr && wooqr.qr_options) ? wooqr.qr_options : {};
		var opts = Object.assign({}, base);
		opts.render = 'image';
		opts.crisp = true;
		opts.size = size * 2;
		opts.text = text;
		if (size < 120 && opts.mode === 'image') {
			opts.mode = 'plain';
			delete opts.image;
		} else if (opts.image && typeof opts.image === 'string') {
			var img = new Image();
			img.crossOrigin = 'Anonymous';
			img.src = opts.image;
			opts.image = img;
		}
		try {
			var node = window.kjua(opts);
			if (node) {
				node.style.width = size + 'px';
				node.style.height = size + 'px';
				node.style.maxWidth = 'none';
				node.style.maxHeight = 'none';
				node.style.display = 'block';
				node.style.imageRendering = 'pixelated';
				el.appendChild(node);
			}
			return node;
		} catch (e) {
			console.warn('wooqr kjua fallback', e);
			return null;
		}
	}

	function blobToDataUrl(blob) {
		return new Promise(function (resolve, reject) {
			if (!blob) {
				resolve('');
				return;
			}
			var reader = new FileReader();
			reader.onload = function () {
				resolve(reader.result || '');
			};
			reader.onerror = function () {
				reject(reader.error);
			};
			reader.readAsDataURL(blob);
		});
	}

	/**
	 * PNG data-URL for PDF / capture / bulk display.
	 */
	function pngDataUrl(text, size, designId, background) {
		size = Math.max(32, parseInt(size, 10) || 70);
		if (!text) {
			return Promise.resolve('');
		}

		var ringDesign = optionsFor(designId);
		if (size >= RING_MIN_SIZE && hasCircleLabels(ringDesign)) {
			return stickerDataUrl(text, ringDesign, size, background).then(function (url) {
				return url || kjuaPngSync(text, size);
			});
		}

		if (canStyle()) {
			try {
				var opts = buildRenderOptions(text, size, designId, true, background);
				var qr = new window.QRCodeStyling(opts);
				return qr.getRawData('png').then(blobToDataUrl).then(function (url) {
					return url || kjuaPngSync(text, size);
				}).catch(function () {
					return kjuaPngSync(text, size);
				});
			} catch (err) {
				console.warn('wooqr png styled', err);
			}
		}
		return Promise.resolve(kjuaPngSync(text, size));
	}

	function kjuaPngSync(text, size) {
		if (!text || typeof window.kjua !== 'function') {
			return '';
		}
		var displaySize = Math.max(32, parseInt(size, 10) || 70);
		var pixel = Math.max(displaySize * 2, 128);
		var base = (window.wooqr && wooqr.qr_options) ? wooqr.qr_options : {};
		try {
			var node = window.kjua({
				render: 'canvas',
				crisp: true,
				minVersion: parseInt(base.minVersion, 10) || 1,
				ecLevel: base.ecLevel || 'H',
				size: pixel,
				fill: base.fill || '#333333',
				back: base.back || '#ffffff',
				text: String(text),
				rounded: parseInt(base.rounded, 10) || 0,
				quiet: parseInt(base.quiet, 10) || 1,
				mode: 'plain'
			});
			if (node && node.tagName === 'CANVAS') {
				return node.toDataURL('image/png');
			}
			if (node && node.tagName === 'IMG' && node.src) {
				return node.src;
			}
		} catch (err) {
			console.warn('wooqr pdf kjua', err);
		}
		return '';
	}

	function downloadPixelSize(size) {
		var n = parseInt(size, 10);
		if (isNaN(n) || n < 1) {
			n = 800;
		}
		return Math.max(256, Math.min(2000, n));
	}

	function normalizeDownloadExt(extension) {
		var ext = String(extension || 'png').toLowerCase();
		if (ext === 'jpg' || ext === 'jpeg') {
			return 'jpeg';
		}
		if (ext === 'svg' || ext === 'png') {
			return ext;
		}
		return 'png';
	}

	function buildExportOptions(text, size, designId, asSvg) {
		var opts = optionsFor(designId);
		var pixel = downloadPixelSize(size);
		opts.width = pixel;
		opts.height = pixel;
		opts.data = String(text || '');
		opts.type = asSvg ? 'svg' : 'canvas';
		var maxMargin = Math.max(0, Math.floor(pixel * 0.12));
		var margin = parseInt(opts.margin, 10);
		if (isNaN(margin) || margin < 0) {
			margin = 4;
		}
		opts.margin = Math.min(margin, maxMargin);
		opts.backgroundOptions = opts.backgroundOptions || {};
		if (opts.shape === 'circle') {
			opts.backgroundOptions.round = 1;
		}
		return opts;
	}

	function pngBlobFromKjua(text, size) {
		var dataUrl = kjuaPngSync(text, size);
		if (!dataUrl) {
			return Promise.resolve(null);
		}
		if (typeof fetch === 'function') {
			return fetch(dataUrl).then(function (res) {
				return res.blob();
			}).catch(function () {
				return null;
			});
		}
		return Promise.resolve(null);
	}

	function jpegFromPngBlob(blob) {
		if (!blob) {
			return Promise.resolve(null);
		}
		return blobToDataUrl(blob).then(function (url) {
			return new Promise(function (resolve) {
				var img = new Image();
				img.onload = function () {
					var canvas = document.createElement('canvas');
					canvas.width = img.naturalWidth || img.width;
					canvas.height = img.naturalHeight || img.height;
					var ctx = canvas.getContext('2d');
					if (!ctx) {
						resolve(null);
						return;
					}
					ctx.fillStyle = '#ffffff';
					ctx.fillRect(0, 0, canvas.width, canvas.height);
					ctx.drawImage(img, 0, 0);
					if (typeof canvas.toBlob === 'function') {
						canvas.toBlob(function (jpeg) {
							resolve(jpeg || null);
						}, 'image/jpeg', 0.92);
						return;
					}
					resolve(null);
				};
				img.onerror = function () {
					resolve(null);
				};
				img.src = url;
			});
		});
	}

	function getRawData(text, size, designId, extension) {
		var ext = normalizeDownloadExt(extension);
		size = downloadPixelSize(size);
		if (!text) {
			return Promise.resolve(null);
		}
		var ringDesign = optionsFor(designId);
		if (size >= RING_MIN_SIZE && hasCircleLabels(ringDesign)) {
			var ringMime = ext === 'jpeg' ? 'image/jpeg' : 'image/png';
			return stickerCanvas(text, ringDesign, size).then(function (canvas) {
				if (!canvas) {
					return null;
				}
				return new Promise(function (resolve) {
					canvas.toBlob(function (out) {
						resolve(out);
					}, ringMime, 0.95);
				});
			});
		}
		if (!canStyle()) {
			if (ext === 'svg') {
				return Promise.resolve(null);
			}
			return pngBlobFromKjua(text, size).then(function (blob) {
				if (ext === 'jpeg') {
					return jpegFromPngBlob(blob);
				}
				return blob;
			});
		}
		try {
			var opts = buildExportOptions(text, size, designId, ext === 'svg');
			var qr = new window.QRCodeStyling(opts);
			var apiExt = ext === 'jpeg' ? 'jpeg' : ext;
			return qr.getRawData(apiExt).then(function (blob) {
				if (blob) {
					return blob;
				}
				if (ext === 'jpeg') {
					return qr.getRawData('png').then(jpegFromPngBlob);
				}
				if (ext === 'svg') {
					return qr.getRawData('png');
				}
				return pngBlobFromKjua(text, size);
			}).catch(function () {
				if (ext === 'jpeg') {
					return qr.getRawData('png').then(jpegFromPngBlob);
				}
				return pngBlobFromKjua(text, size);
			});
		} catch (err) {
			console.warn('wooqr export', err);
			if (ext === 'svg') {
				return Promise.resolve(null);
			}
			return pngBlobFromKjua(text, size).then(function (blob) {
				return ext === 'jpeg' ? jpegFromPngBlob(blob) : blob;
			});
		}
	}

	function triggerDownload(blob, filename, extension) {
		if (!blob) {
			return false;
		}
		var url;
		if (typeof blob === 'string') {
			url = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(blob);
		} else {
			url = URL.createObjectURL(blob);
		}
		var a = document.createElement('a');
		a.href = url;
		a.download = filename || ('qr-code.' + (extension === 'jpeg' ? 'jpg' : extension));
		document.body.appendChild(a);
		a.click();
		a.remove();
		if (url.indexOf('blob:') === 0) {
			setTimeout(function () {
				URL.revokeObjectURL(url);
			}, 1500);
		}
		return true;
	}

	function download(text, designId, size, extension, filename) {
		var ext = normalizeDownloadExt(extension);
		if (ext === 'svg' && hasCircleLabels(optionsFor(designId))) {
			ext = 'png';
			if (filename) {
				filename = String(filename).replace(/\.svg$/i, '.png');
			}
		}
		var fileExt = ext === 'jpeg' ? 'jpg' : ext;
		filename = filename || ('qr-code.' + fileExt);
		if (!/\.(png|jpe?g|svg)$/i.test(filename)) {
			filename = filename + '.' + fileExt;
		}
		return getRawData(text, size, designId, ext).then(function (blob) {
			return triggerDownload(blob, filename, ext);
		}).catch(function (err) {
			console.warn('wooqr download', err);
			return false;
		});
	}

	window.WooQRRender = {
		resolveDesignId: resolveDesignId,
		optionsFor: optionsFor,
		renderInto: renderInto,
		renderPreview: renderPreview,
		pngDataUrl: pngDataUrl,
		getRawData: getRawData,
		download: download,
		canStyle: canStyle,
		hasCircleLabels: hasCircleLabels,
		stickerCanvas: stickerCanvas,
		stickerDataUrl: stickerDataUrl
	};
})(window);
