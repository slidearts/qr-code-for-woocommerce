/**
 * WooQR Styling Core
 * Shared qr-code-styling option builder + renderer.
 * Same logic as QR code styling/playground.html (without border extension).
 *
		version: '0.2.0',
 */
(function (root, factory) {
	if (typeof module === 'object' && module.exports) {
		module.exports = factory();
	} else {
		root.WooQRStylingCore = factory();
	}
})(typeof self !== 'undefined' ? self : this, function () {
	'use strict';

	/**
	 * Build qr-code-styling options (playground collectOptions shape).
	 *
	 * @param {object} p Flat params from playground form or legacy mapper.
	 * @returns {object}
	 */
	function flagOn(value, fallback) {
		if (value === undefined || value === null || value === '') {
			return fallback;
		}
		if (value === false || value === 0 || value === '0' || value === 'false') {
			return false;
		}
		return true;
	}

	function makeGradient(enabled, type, rotation, stop0, stop1) {
		if (!flagOn(enabled, false)) {
			return undefined;
		}
		return {
			type: type || 'linear',
			rotation: Number(rotation) || 0,
			colorStops: [
				{ offset: 0, color: stop0 || '#000000' },
				{ offset: 1, color: stop1 || '#ffffff' },
			],
		};
	}

	function buildStylingOptions(p) {
		p = p || {};

		var options = {
			width: Number(p.width) || Number(p.size) || 300,
			height: Number(p.height) || Number(p.size) || 300,
			type: p.type || 'canvas',
			shape: p.shape || 'square',
			data: String(p.data || p.text || ''),
			margin: Number(p.margin) || 0,
			qrOptions: {
				typeNumber: Number(p.typeNumber) || 0,
				errorCorrectionLevel: String(p.errorCorrectionLevel || p.ecLevel || 'H').toUpperCase(),
			},
			imageOptions: {
				hideBackgroundDots: flagOn(p.hideBackgroundDots, true),
				imageSize: Number(p.imageSize) || 0.4,
				margin: Number(p.imageMargin) || 0,
				saveAsBlob: flagOn(p.saveAsBlob, true),
			},
			dotsOptions: {
				color: p.dotsColor || p.fill || '#333333',
				type: p.dotsType || 'rounded',
				roundSize: flagOn(p.roundSize, true),
			},
			cornersSquareOptions: {
				color: p.cornersSquareColor || p.dotsColor || '#333333',
			},
			cornersDotOptions: {
				color: p.cornersDotColor || p.dotsColor || '#333333',
			},
			backgroundOptions: {
				color: p.backgroundColor || '#ffffff',
			},
		};

		if (p.cornersSquareType) {
			options.cornersSquareOptions.type = p.cornersSquareType;
		}
		if (p.cornersDotType) {
			options.cornersDotOptions.type = p.cornersDotType;
		}
		if (p.crossOrigin) {
			options.imageOptions.crossOrigin = p.crossOrigin;
		}
		if (options.shape === 'circle') {
			options.backgroundOptions.round = 1;
		}
		if (p.image) {
			options.image = typeof p.image === 'string' ? p.image : (p.image.src || '');
		} else {
			options.image = '';
		}

		var dotsGradient = p.dotsGradient || makeGradient(
			p.dotsGradientEnable,
			p.dotsGradientType,
			p.dotsGradientRotation,
			p.dotsStop0,
			p.dotsStop1
		);
		if (dotsGradient) {
			options.dotsOptions.gradient = dotsGradient;
		}

		var csGradient = p.cornersSquareGradient || makeGradient(
			p.csGradientEnable,
			p.csGradientType,
			p.csGradientRotation,
			p.csStop0,
			p.csStop1
		);
		if (csGradient) {
			options.cornersSquareOptions.gradient = csGradient;
		}

		var cdGradient = p.cornersDotGradient || makeGradient(
			p.cdGradientEnable,
			p.cdGradientType,
			p.cdGradientRotation,
			p.cdStop0,
			p.cdStop1
		);
		if (cdGradient) {
			options.cornersDotOptions.gradient = cdGradient;
		}

		var bgGradient = p.backgroundGradient || makeGradient(
			p.bgGradientEnable,
			p.bgGradientType,
			p.bgGradientRotation,
			p.bgStop0,
			p.bgStop1
		);
		if (bgGradient) {
			options.backgroundOptions.gradient = bgGradient;
		}

		return options;
	}

	/**
	 * Map legacy wooqr_option_name fields → playground param shape.
	 *
	 * @param {object} legacy
	 * @returns {object}
	 */
	function legacyToParams(legacy) {
		var opts = legacy || {};
		var size = parseInt(opts.size, 10) || 300;
		var rounded = parseInt(opts.rounded, 10);
		if (!Number.isFinite(rounded)) {
			rounded = 0;
		}
		var quiet = parseInt(opts.quiet, 10);
		if (!Number.isFinite(quiet)) {
			quiet = 0;
		}

		var dotsType = 'square';
		var cornersSquareType = 'square';
		var cornersDotType = 'square';
		if (rounded >= 80) {
			dotsType = 'dots';
			cornersSquareType = 'rounded';
			cornersDotType = 'rounded';
		} else if (rounded >= 40) {
			dotsType = 'extra-rounded';
			cornersSquareType = 'extra-rounded';
			cornersDotType = 'dot';
		} else if (rounded >= 1) {
			dotsType = 'rounded';
			cornersSquareType = 'rounded';
			cornersDotType = 'rounded';
		}

		var params = {
			width: size,
			height: size,
			type: 'canvas',
			shape: 'square',
			data: String(opts.text || ''),
			margin: Math.max(0, Math.round(quiet * (size / 25))),
			typeNumber: parseInt(opts.minVersion, 10) || 0,
			errorCorrectionLevel: String(opts.ecLevel || 'M').toUpperCase(),
			dotsColor: opts.fill || '#333333',
			dotsType: dotsType,
			roundSize: true,
			cornersSquareColor: opts.fill || '#333333',
			cornersSquareType: cornersSquareType,
			cornersDotColor: opts.fill || '#333333',
			cornersDotType: cornersDotType,
			backgroundColor: opts.back || '#ffffff',
			hideBackgroundDots: true,
			imageSize: Math.min(1, Math.max(0.1, (parseInt(opts.mSize, 10) || 20) / 100)),
			imageMargin: 4,
			crossOrigin: 'anonymous',
			saveAsBlob: true,
		};

		if (opts.mode === 'image') {
			var imageUrl = '';
			if (typeof opts.image === 'string') {
				imageUrl = opts.image;
			} else if (opts.image && opts.image.src) {
				imageUrl = opts.image.src;
			}
			if (imageUrl) {
				params.image = imageUrl;
			}
		}

		return params;
	}

	/**
	 * Render QR into container; optional hidden print img for WP PDF flow.
	 *
	 * @param {HTMLElement} container
	 * @param {object} stylingOptions qr-code-styling options object
	 * @param {object} [meta] { label overlay from legacy label mode }
	 * @returns {object|null} { qr, stylingOptions }
	 */
	function renderToContainer(container, stylingOptions, meta) {
		if (!container || typeof QRCodeStyling !== 'function') {
			return null;
		}

		while (container.firstChild) {
			container.removeChild(container.firstChild);
		}

		var qr = new QRCodeStyling(stylingOptions);
		qr.append(container);

		var canvas = container.querySelector('canvas');
		if (canvas) {
			canvas.style.maxWidth = '100%';
			canvas.style.height = 'auto';

			var printImg = document.createElement('img');
			printImg.className = 'wooqr-print-img';
			printImg.alt = 'QR Code';
			printImg.style.display = 'none';
			container.appendChild(printImg);

			function setPrintImgFromCanvas() {
				try {
					printImg.src = canvas.toDataURL('image/png');
					printImg.width = stylingOptions.width;
					printImg.height = stylingOptions.height;
				} catch (e) {
					// Logo may taint canvas briefly.
				}
			}

			if (typeof qr.getRawData === 'function') {
				qr.getRawData('png')
					.then(function (blob) {
						if (!blob) {
							setPrintImgFromCanvas();
							return;
						}
						printImg.src = URL.createObjectURL(blob);
						printImg.width = stylingOptions.width;
						printImg.height = stylingOptions.height;
					})
					.catch(setPrintImgFromCanvas);
			} else {
				requestAnimationFrame(function () {
					requestAnimationFrame(setPrintImgFromCanvas);
				});
			}
		}

		if (meta && meta.label) {
			var labelEl = document.createElement('div');
			labelEl.className = 'wooqr-label-overlay';
			labelEl.textContent = String(meta.label);
			labelEl.style.cssText =
				'position:absolute;left:' +
				(meta.mPosX || 50) +
				'%;top:' +
				(meta.mPosY || 50) +
				'%;transform:translate(-50%,-50%);font-size:' +
				Math.round((meta.mSize || 20) * stylingOptions.width / 100) +
				'px;color:' +
				(meta.fontcolor || '#333333') +
				';font-family:' +
				(meta.fontname || 'sans-serif') +
				',sans-serif;font-weight:600;pointer-events:none;text-align:center;white-space:nowrap;';
			container.style.position = 'relative';
			container.style.display = 'inline-block';
			container.appendChild(labelEl);
		}

		return { qr: qr, stylingOptions: stylingOptions };
	}

	return {
		version: '0.2.0',
		buildStylingOptions: buildStylingOptions,
		legacyToParams: legacyToParams,
		makeGradient: makeGradient,
		renderToContainer: renderToContainer,
	};
});
