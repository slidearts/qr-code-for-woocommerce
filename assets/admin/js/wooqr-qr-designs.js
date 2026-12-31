/**
 * QR Design — studio UI (library browse + duplicate-to-customize editor).
 */
(function ($) {
	'use strict';

	if (typeof wooqrQrDesigns === 'undefined') {
		return;
	}

	var cfg = wooqrQrDesigns;
	var i18n = cfg.i18n || {};
	var store = cfg.store || { active_id: 'default', designs: {}, preset_ids: [] };
	var currentId = store.active_id || 'default';
	var editingId = '';
	var stageQr = null;
	var editQr = null;
	var previewTimer = null;
	var pendingImport = null;

	function byId(id) {
		return document.getElementById(id);
	}

	function toast(msg) {
		var el = byId('wqr-toast');
		if (!el) {
			return;
		}
		el.textContent = msg || '';
		el.classList.add('is-on');
		window.setTimeout(function () {
			el.classList.remove('is-on');
		}, 2200);
	}

	function post(action, data) {
		data = data || {};
		data.action = action;
		data.nonce = cfg.nonce;
		return jQuery.post(cfg.ajax, data);
	}

	function applyStoreResponse(res) {
		var payload = res && res.data ? res.data : null;
		if (payload && payload.store) {
			store = payload.store;
			cfg.store = store;
			if (window.wooqr) {
				wooqr.qr_designs = store;
			}
		}
	}

	function isPreset(id) {
		id = String(id || '');
		if (store.preset_ids && store.preset_ids.indexOf(id) >= 0) {
			return true;
		}
		var d = store.designs && store.designs[id];
		return !!(d && d.is_preset);
	}

	function designMeta(id) {
		var d = (store.designs && store.designs[id]) || {};
		return {
			id: id,
			name: d.name || id,
			desc: d.description || '',
			skin: d.skin || (isPreset(id) ? 'default' : 'custom'),
			kind: isPreset(id) ? 'preset' : 'custom'
		};
	}

	function chipHtml(id) {
		if (String(store.active_id || '') === String(id || '')) {
			return '<span class="wqr-chip wqr-chip-default">' + (i18n.default || 'Default') + '</span>';
		}
		return '';
	}

	function renderLibrary() {
		var list = byId('wqr-library-list');
		if (!list) {
			return;
		}
		list.innerHTML = '';
		var ids = Object.keys(store.designs || {});
		ids.forEach(function (id) {
			var meta = designMeta(id);
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'wqr-lib-row' + (id === currentId ? ' is-selected' : '');
			btn.setAttribute('data-id', id);
			btn.setAttribute('role', 'option');
			btn.setAttribute('aria-selected', id === currentId ? 'true' : 'false');
			btn.innerHTML =
				'<div class="wqr-row-thumb"><span class="wqr-row-thumb-qr" aria-hidden="true"></span></div>' +
				'<div class="wqr-row-meta">' +
					'<div class="wqr-row-title"><span class="wqr-name">' + escapeHtml(meta.name) + '</span>' + chipHtml(id) + '</div>' +
					'<div class="wqr-row-sub">' + escapeHtml(meta.kind === 'preset' ? (i18n.preset || 'Preset') : (i18n.custom || 'Custom')) + '</div>' +
				'</div>';
			btn.addEventListener('click', function () {
				selectDesign(id);
			});
			list.appendChild(btn);
			renderThumbQr(btn.querySelector('.wqr-row-thumb-qr'), id);
		});
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function syncBrowse() {
		var meta = designMeta(currentId);
		var preset = meta.kind === 'preset';
		var stageName = byId('wqr-stage-name');
		var stageDesc = byId('wqr-stage-desc');
		var stageHint = byId('wqr-stage-hint');
		var lockBanner = byId('wqr-lock-banner');
		var stageActs = byId('wqr-stage-acts');
		var btnDup = byId('wqr-btn-duplicate');

		if (stageName) {
			stageName.textContent = meta.name;
		}
		if (stageDesc) {
			stageDesc.textContent = meta.desc;
		}
		if (stageHint) {
			stageHint.textContent = preset ? (i18n.presetLocked || 'Preset · locked') : (i18n.customEditable || 'Custom · editable');
		}
		if (lockBanner) {
			lockBanner.classList.toggle('is-on', preset);
		}
		if (stageActs) {
			stageActs.classList.toggle('wqr-mode-preset', preset);
			stageActs.classList.toggle('wqr-mode-custom', !preset);
		}
		if (btnDup) {
			btnDup.textContent = preset ? (i18n.duplicateToCustomize || 'Duplicate to customize') : (i18n.duplicate || 'Duplicate');
			btnDup.className = preset ? 'wqr-btn wqr-btn-primary' : 'wqr-btn';
		}
		var btnSetDefault = byId('wqr-btn-set-default');
		if (btnSetDefault) {
			var isActive = String(store.active_id || '') === String(currentId || '');
			btnSetDefault.hidden = isActive;
			btnSetDefault.setAttribute('aria-hidden', isActive ? 'true' : 'false');
		}
		renderLibrary();
		renderStagePreview();
		refreshExportPreview();
	}

	function selectDesign(id) {
		if (!store.designs[id]) {
			return;
		}
		currentId = id;
		syncBrowse();
	}

	function showBrowse() {
		byId('wqr-view-browse').hidden = false;
		byId('wqr-view-edit').hidden = true;
		editingId = '';
		syncBrowse();
	}

	function showEdit(id, name) {
		editingId = id || '';
		var d = id && store.designs[id] ? store.designs[id] : null;
		byId('wqr-qd-id').value = id || '';
		byId('wqr-edit-name').value = name || (d ? d.name : '');
		applyOptionsToForm(d ? d.options : cfg.defaults || {});
		setAllAccordions(false);
		byId('wqr-view-browse').hidden = true;
		byId('wqr-view-edit').hidden = false;
		window.setTimeout(recreateEdit, 0);
	}

	function setAllAccordions(open) {
		var form = byId('wqr-qd-form');
		if (!form) {
			return;
		}
		var nodes = form.querySelectorAll('details.wqr-acc');
		for (var i = 0; i < nodes.length; i++) {
			nodes[i].open = !!open;
		}
	}

	function buildGradient(enabled, typeId, rotationId, stop0Id, stop1Id) {
		if (!enabled) {
			return undefined;
		}
		return {
			type: byId(typeId).value,
			rotation: Number(byId(rotationId).value) || 0,
			colorStops: [
				{ offset: 0, color: byId(stop0Id).value },
				{ offset: 1, color: byId(stop1Id).value }
			]
		};
	}

	function collectOptions() {
		COLOR_FIELD_IDS.forEach(function (id) {
			var hexEl = byId(id + '-hex');
			if (hexEl && normalizeHex(hexEl.value)) {
				syncColorSwatchFromHex(id);
			} else {
				syncColorHexFromSwatch(id);
			}
		});
		var imageUrl = (byId('wqr-qd-image').value || '').trim();
		var options = {
			width: 280,
			height: 280,
			type: 'svg',
			shape: byId('wqr-qd-shape').value || 'square',
			data: byId('wqr-qd-data').value || cfg.sampleUrl || 'https://example.com/',
			margin: Number(byId('wqr-qd-margin').value) || 0,
			qrOptions: {
				typeNumber: Number(byId('wqr-qd-typeNumber').value) || 0,
				errorCorrectionLevel: byId('wqr-qd-ec').value || 'H'
			},
			imageOptions: {
				hideBackgroundDots: byId('wqr-qd-hideDots').checked,
				imageSize: Number(byId('wqr-qd-imageSize').value) || 0.4,
				margin: Number(byId('wqr-qd-imageMargin').value) || 0,
				crossOrigin: 'anonymous'
			},
			dotsOptions: {
				color: byId('wqr-qd-dotsColor').value,
				type: byId('wqr-qd-dotsType').value,
				roundSize: byId('wqr-qd-roundSize').checked
			},
			cornersSquareOptions: {
				color: byId('wqr-qd-csColor').value,
				type: byId('wqr-qd-csType').value
			},
			cornersDotOptions: {
				color: byId('wqr-qd-cdColor').value,
				type: byId('wqr-qd-cdType').value
			},
			backgroundOptions: {
				color: byId('wqr-qd-bgColor').value
			},
			label_top: byId('wqr-qd-labelTop') ? byId('wqr-qd-labelTop').value : '',
			label_bottom: byId('wqr-qd-labelBottom') ? byId('wqr-qd-labelBottom').value : '',
			label_color: byId('wqr-qd-labelColor') ? byId('wqr-qd-labelColor').value : '#111111',
			label_band_color: byId('wqr-qd-labelBandColor') ? byId('wqr-qd-labelBandColor').value : '#ffffff',
			label_outer_color: byId('wqr-qd-labelOuterColor') ? byId('wqr-qd-labelOuterColor').value : '#111111',
			label_inner_color: byId('wqr-qd-labelInnerColor') ? byId('wqr-qd-labelInnerColor').value : '#111111',
			label_band: byId('wqr-qd-labelBand') ? Number(byId('wqr-qd-labelBand').value) || 22 : 22,
			label_shift: byId('wqr-qd-labelShift') ? Number(byId('wqr-qd-labelShift').value) || 0 : 0,
			label_tracking: byId('wqr-qd-labelTracking') ? Number(byId('wqr-qd-labelTracking').value) || 0 : 10,
			label_size: byId('wqr-qd-labelSize') ? Number(byId('wqr-qd-labelSize').value) || 68 : 68,
			label_outer_width: byId('wqr-qd-labelOuterWidth') ? Number(byId('wqr-qd-labelOuterWidth').value) || 0 : 3,
			label_inner_width: byId('wqr-qd-labelInnerWidth') ? Number(byId('wqr-qd-labelInnerWidth').value) || 0 : 2,
			image: imageUrl || ''
		};

		if (!imageUrl) {
			delete options.image;
		}
		if (options.shape === 'circle') {
			options.backgroundOptions.round = 1;
		}

		var dotsGradient = buildGradient(
			byId('wqr-qd-dotsGradient').checked,
			'wqr-qd-dotsGradType',
			'wqr-qd-dotsGradRot',
			'wqr-qd-dotsStop0',
			'wqr-qd-dotsStop1'
		);
		if (dotsGradient) {
			options.dotsOptions.gradient = dotsGradient;
		}
		return options;
	}

	function collectPersistOptions() {
		var o = collectOptions();
		delete o.width;
		delete o.height;
		delete o.data;
		delete o.type;
		if (!o.image) {
			delete o.image;
		}
		return o;
	}

	function optionsForPreview(id) {
		var d = store.designs[id] || {};
		var opts = jQuery.extend(true, {}, cfg.defaults || {}, d.options || {});
		opts.width = 280;
		opts.height = 280;
		opts.type = 'svg';
		opts.data = cfg.sampleUrl || 'https://example.com/';
		if (!opts.image) {
			delete opts.image;
		}
		return opts;
	}

	function optionsForThumb(id) {
		var opts = optionsForPreview(id);
		opts.width = 44;
		opts.height = 44;
		opts.margin = Math.max(0, Math.round((opts.margin || 10) * 44 / 280));
		return opts;
	}

	function renderThumbQr(container, id) {
		if (!container) {
			return;
		}
		var opts = optionsForThumb(id);
		if (window.WooQRRender && typeof window.WooQRRender.hasCircleLabels === 'function' && window.WooQRRender.hasCircleLabels(opts)) {
			container.innerHTML = '';
			window.WooQRRender.stickerDataUrl(opts.data || cfg.sampleUrl || 'https://example.com/', opts, 88).then(function (url) {
				container.innerHTML = '';
				if (!url) {
					return;
				}
				var img = document.createElement('img');
				img.src = url;
				img.alt = '';
				img.style.width = '44px';
				img.style.height = '44px';
				img.style.display = 'block';
				container.appendChild(img);
			});
			return;
		}
		if (typeof QRCodeStyling !== 'function') {
			return;
		}
		container.innerHTML = '';
		try {
			var qr = new QRCodeStyling(opts);
			qr.append(container);
		} catch (err) {
			console.warn('wqr thumb preview', err);
		}
	}

	function setVal(id, val) {
		var el = byId(id);
		if (!el || val === undefined || val === null) {
			return;
		}
		if (el.type === 'checkbox') {
			el.checked = !!val;
		} else {
			el.value = val;
		}
	}

	function applyOptionsToForm(options) {
		options = options || {};
		var qr = options.qrOptions || {};
		var img = options.imageOptions || {};
		var dots = options.dotsOptions || {};
		var cs = options.cornersSquareOptions || {};
		var cd = options.cornersDotOptions || {};
		var bg = options.backgroundOptions || {};

		setVal('wqr-qd-shape', options.shape || 'square');
		setVal('wqr-qd-margin', options.margin != null ? options.margin : 10);
		setVal('wqr-qd-ec', qr.errorCorrectionLevel || 'H');
		setVal('wqr-qd-typeNumber', qr.typeNumber != null ? qr.typeNumber : 0);
		setVal('wqr-qd-dotsColor', dots.color || '#000000');
		setVal('wqr-qd-dotsType', dots.type || 'square');
		setVal('wqr-qd-roundSize', dots.roundSize !== false);
		setVal('wqr-qd-csColor', cs.color || '#000000');
		setVal('wqr-qd-csType', cs.type || 'square');
		setVal('wqr-qd-cdColor', cd.color || '#000000');
		setVal('wqr-qd-cdType', cd.type || 'square');
		setVal('wqr-qd-bgColor', bg.color || '#ffffff');
		setVal('wqr-qd-image', options.image || '');
		setVal('wqr-qd-imageSize', img.imageSize != null ? img.imageSize : 0.4);
		setVal('wqr-qd-imageMargin', img.margin != null ? img.margin : 0);
		setVal('wqr-qd-hideDots', img.hideBackgroundDots !== false);
		var defs = cfg.defaults || {};
		setVal('wqr-qd-labelTop', options.label_top != null ? options.label_top : (defs.label_top || ''));
		setVal('wqr-qd-labelBottom', options.label_bottom != null ? options.label_bottom : (defs.label_bottom || ''));
		setVal('wqr-qd-labelColor', options.label_color || defs.label_color || '#111111');
		setVal('wqr-qd-labelBandColor', options.label_band_color || defs.label_band_color || '#ffffff');
		setVal('wqr-qd-labelOuterColor', options.label_outer_color || defs.label_outer_color || '#111111');
		setVal('wqr-qd-labelInnerColor', options.label_inner_color || defs.label_inner_color || '#111111');
		setVal('wqr-qd-labelBand', options.label_band != null ? options.label_band : (defs.label_band != null ? defs.label_band : 22));
		setVal('wqr-qd-labelShift', options.label_shift != null ? options.label_shift : (defs.label_shift != null ? defs.label_shift : 0));
		setVal('wqr-qd-labelTracking', options.label_tracking != null ? options.label_tracking : (defs.label_tracking != null ? defs.label_tracking : 10));
		setVal('wqr-qd-labelSize', options.label_size != null ? options.label_size : (defs.label_size != null ? defs.label_size : 68));
		setVal('wqr-qd-labelOuterWidth', options.label_outer_width != null ? options.label_outer_width : (defs.label_outer_width != null ? defs.label_outer_width : 3));
		setVal('wqr-qd-labelInnerWidth', options.label_inner_width != null ? options.label_inner_width : (defs.label_inner_width != null ? defs.label_inner_width : 2));
		syncOuterStripVisibility();

		var hasGrad = !!(dots.gradient && dots.gradient.colorStops);
		setVal('wqr-qd-dotsGradient', hasGrad);
		if (hasGrad) {
			setVal('wqr-qd-dotsGradType', dots.gradient.type || 'linear');
			setVal('wqr-qd-dotsGradRot', dots.gradient.rotation || 0);
			if (dots.gradient.colorStops[0]) {
				setVal('wqr-qd-dotsStop0', dots.gradient.colorStops[0].color);
			}
			if (dots.gradient.colorStops[1]) {
				setVal('wqr-qd-dotsStop1', dots.gradient.colorStops[1].color);
			}
		}
		syncGradientVisibility();
		syncAllColorHex();
	}

	function normalizeHex(val) {
		var s = String(val || '').trim();
		if (!s) {
			return '';
		}
		if (s.charAt(0) !== '#') {
			s = '#' + s;
		}
		if (/^#[0-9a-fA-F]{3}$/.test(s)) {
			s = '#' + s.charAt(1) + s.charAt(1) + s.charAt(2) + s.charAt(2) + s.charAt(3) + s.charAt(3);
		}
		if (!/^#[0-9a-fA-F]{6}$/.test(s)) {
			return '';
		}
		return s.toUpperCase();
	}

	var COLOR_FIELD_IDS = [
		'wqr-qd-dotsColor',
		'wqr-qd-csColor',
		'wqr-qd-cdColor',
		'wqr-qd-bgColor',
		'wqr-qd-dotsStop0',
		'wqr-qd-dotsStop1',
		'wqr-qd-labelColor',
		'wqr-qd-labelBandColor',
		'wqr-qd-labelOuterColor',
		'wqr-qd-labelInnerColor'
	];

	function syncColorHexFromSwatch(id) {
		var sw = byId(id);
		var hex = byId(id + '-hex');
		if (!sw || !hex) {
			return;
		}
		var n = normalizeHex(sw.value);
		if (n) {
			hex.value = n;
		}
	}

	function syncColorSwatchFromHex(id) {
		var sw = byId(id);
		var hex = byId(id + '-hex');
		if (!sw || !hex) {
			return;
		}
		var n = normalizeHex(hex.value);
		if (n) {
			hex.value = n;
			sw.value = n;
		}
	}

	function syncAllColorHex() {
		COLOR_FIELD_IDS.forEach(syncColorHexFromSwatch);
	}

	function initColorHexSync() {
		COLOR_FIELD_IDS.forEach(function (id) {
			syncColorHexFromSwatch(id);
			jQuery(document).on('input change', '#' + id, function () {
				syncColorHexFromSwatch(id);
			});
			jQuery(document).on('input change blur', '#' + id + '-hex', function () {
				syncColorSwatchFromHex(id);
			});
		});
	}

	function syncGradientVisibility() {
		var block = byId('wqr-qd-dotsGradientBlock');
		if (block) {
			block.hidden = !byId('wqr-qd-dotsGradient').checked;
		}
	}

	function syncOuterStripVisibility() {
		var block = byId('wqr-qd-outer-strip');
		var shape = byId('wqr-qd-shape');
		if (block) {
			block.hidden = !shape || shape.value !== 'circle';
		}
	}

	function renderQrInto(container, options, holderKey) {
		if (!container) {
			return;
		}
		container.innerHTML = '';
		if (window.WooQRRender && typeof window.WooQRRender.hasCircleLabels === 'function' && window.WooQRRender.hasCircleLabels(options) && typeof window.WooQRRender.stickerDataUrl === 'function') {
			var size = Math.max(48, parseInt(options.width, 10) || 280);
			var ringToken = String(Date.now()) + '-' + Math.random().toString(36).slice(2, 8);
			container.setAttribute('data-ring-token', ringToken);
			window.WooQRRender.stickerDataUrl(options.data || cfg.sampleUrl || 'https://example.com/', options, size).then(function (url) {
				if (container.getAttribute('data-ring-token') !== ringToken) {
					return;
				}
				container.innerHTML = '';
				if (!url) {
					return;
				}
				var img = document.createElement('img');
				img.src = url;
				img.alt = '';
				img.style.width = size + 'px';
				img.style.height = size + 'px';
				img.style.maxWidth = 'none';
				img.style.display = 'block';
				container.appendChild(img);
			});
			if (holderKey === 'stage') {
				stageQr = null;
			} else {
				editQr = null;
			}
			return;
		}
		if (typeof QRCodeStyling !== 'function') {
			return;
		}
		try {
			var qr = new QRCodeStyling(options);
			qr.append(container);
			if (holderKey === 'stage') {
				stageQr = qr;
			} else {
				editQr = qr;
			}
		} catch (err) {
			console.warn('wqr design preview', err);
		}
	}

	function renderStagePreview() {
		renderQrInto(byId('wqr-stage-preview'), optionsForPreview(currentId), 'stage');
	}

	function recreateEdit() {
		renderQrInto(byId('wqr-edit-preview'), collectOptions(), 'edit');
	}

	function liveUpdate() {
		syncGradientVisibility();
		syncOuterStripVisibility();
		if (previewTimer) {
			window.clearTimeout(previewTimer);
		}
		previewTimer = window.setTimeout(recreateEdit, 60);
	}

	function nameExists(name, exceptId) {
		var needle = String(name || '').trim().toLowerCase();
		if (!needle) {
			return false;
		}
		exceptId = String(exceptId || '').toLowerCase();
		return Object.keys(store.designs || {}).some(function (id) {
			if (exceptId && String(id).toLowerCase() === exceptId) {
				return false;
			}
			var n = store.designs[id] && store.designs[id].name ? String(store.designs[id].name).trim().toLowerCase() : '';
			return n === needle;
		});
	}

	function saveEdit() {
		var id = byId('wqr-qd-id').value || '';
		var name = byId('wqr-edit-name').value || '';
		if (nameExists(name, id)) {
			window.alert(i18n.duplicateName || i18n.error);
			return;
		}
		post('wooqr_save_qr_design', {
			id: id,
			name: name,
			make_active: 0,
			options: JSON.stringify(collectPersistOptions())
		})
			.done(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || i18n.error);
					return;
				}
				applyStoreResponse(res);
				currentId = res.data.id;
				toast(i18n.saved);
				showBrowse();
			})
			.fail(function () {
				toast(i18n.error);
			});
	}

	function duplicateSelected() {
		var meta = designMeta(currentId);
		var name = meta.name + ' copy';
		post('wooqr_duplicate_qr_design', { source_id: currentId, name: name })
			.done(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || i18n.error);
					return;
				}
				applyStoreResponse(res);
				currentId = res.data.id;
				var d = store.designs[currentId] || {};
				showEdit(currentId, d.name || name);
				toast(i18n.duplicated);
			})
			.fail(function () {
				toast(i18n.error);
			});
	}

	function deleteSelected() {
		if (isPreset(currentId)) {
			window.alert(i18n.cannotDeletePreset || i18n.error);
			return;
		}
		if (!window.confirm(i18n.confirmDelete)) {
			return;
		}
		post('wooqr_delete_qr_design', { id: currentId })
			.done(function (res) {
				if (!res || !res.success) {
					if (res && res.data && res.data.store) {
						applyStoreResponse(res);
					}
					toast((res && res.data && res.data.message) || i18n.error);
					syncBrowse();
					return;
				}
				applyStoreResponse(res);
				currentId = store.active_id || 'default';
				toast(i18n.deleted);
				syncBrowse();
			})
			.fail(function () {
				toast(i18n.error);
			});
	}

	function setDefaultSelected() {
		post('wooqr_set_active_qr_design', { id: currentId })
			.done(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || i18n.error);
					return;
				}
				applyStoreResponse(res);
				toast(i18n.setDefault);
				syncBrowse();
			})
			.fail(function () {
				toast(i18n.error);
			});
	}

	var modalReturn = null;

	function focusableIn(el) {
		return el.querySelectorAll('button, [href], input, select, textarea');
	}

	function openModal(id) {
		var el = byId(id);
		if (!el) {
			return;
		}
		modalReturn = document.activeElement;
		el.hidden = false;
		el.classList.add('is-open');
		var nodes = focusableIn(el);
		if (nodes.length) {
			nodes[0].focus();
		}
	}

	function closeModal(id) {
		var el = byId(id);
		if (!el) {
			return;
		}
		el.classList.remove('is-open');
		el.hidden = true;
		if (modalReturn && typeof modalReturn.focus === 'function') {
			modalReturn.focus();
		}
	}

	function exportPayload(scope) {
		var designs = [];
		var pack = function (id) {
			var d = store.designs[id] || {};
			return {
				id: id,
				name: d.name || id,
				description: d.description || '',
				kind: isPreset(id) ? 'preset' : 'custom',
				options: d.options || cfg.defaults || {}
			};
		};
		if (scope === 'customs') {
			Object.keys(store.designs).forEach(function (id) {
				if (!isPreset(id)) {
					designs.push(pack(id));
				}
			});
		} else if (scope === 'all') {
			Object.keys(store.designs).forEach(function (id) {
				designs.push(pack(id));
			});
		} else {
			designs.push(pack(currentId));
		}
		return {
			format: 'wooqr-designs/v1',
			exportedAt: new Date().toISOString().slice(0, 10),
			designs: designs
		};
	}

	function refreshExportPreview() {
		var label = byId('wqr-export-selected-label');
		var jsonBox = byId('wqr-export-json');
		if (!label || !jsonBox) {
			return;
		}
		var meta = designMeta(currentId);
		label.textContent = meta.name + (meta.kind === 'preset' ? ' (preset)' : ' (custom)');
		var scopeEl = document.querySelector('input[name="wqr-export-scope"]:checked');
		var scope = scopeEl ? scopeEl.value : 'selected';
		jsonBox.textContent = JSON.stringify(exportPayload(scope), null, 2);
	}

	function runImport() {
		if (!pendingImport) {
			return;
		}
		post('wooqr_import_qr_designs', { payload: JSON.stringify(pendingImport) })
			.done(function (res) {
				if (!res || !res.success) {
					toast((res && res.data && res.data.message) || i18n.error);
					return;
				}
				applyStoreResponse(res);
				pendingImport = null;
				closeModal('wqr-modal-import');
				toast(i18n.imported);
				syncBrowse();
			})
			.fail(function () {
				toast(i18n.error);
			});
	}

	function parseImportFile(file) {
		var reader = new FileReader();
		reader.onload = function () {
			try {
				var data = JSON.parse(String(reader.result || ''));
				if (!data || !data.designs || !data.designs.length) {
					toast(i18n.error);
					return;
				}
				pendingImport = data;
				var preview = byId('wqr-import-preview');
				var runBtn = byId('wqr-btn-import-run');
				preview.innerHTML = '';
				data.designs.forEach(function (row) {
					var div = document.createElement('div');
					div.className = 'wqr-import-row';
					div.innerHTML = '<span>' + escapeHtml(row.name || 'Design') + '</span><span class="wqr-chip wqr-chip-custom">' + (i18n.custom || 'Custom') + '</span>';
					preview.appendChild(div);
				});
				preview.hidden = false;
				runBtn.disabled = false;
				runBtn.textContent = (i18n.importCount || 'Import %d designs').replace('%d', data.designs.length);
			} catch (e) {
				toast(i18n.error);
			}
		};
		reader.readAsText(file);
	}

	function syncFromServer() {
		return post('wooqr_get_qr_designs', {}).done(function (res) {
			if (res && res.success) {
				applyStoreResponse(res);
				if (!store.designs[currentId]) {
					currentId = store.active_id || 'default';
				}
				syncBrowse();
			}
		});
	}

	jQuery(function () {
		if (!byId('wqr-qr-design-app')) {
			return;
		}

		jQuery('#wqr-qd-form').on('input change', liveUpdate);

		jQuery('#wqr-btn-save').on('click', saveEdit);
		jQuery('#wqr-btn-back').on('click', showBrowse);
		jQuery('#wqr-qd-expand-all').on('click', function () {
			setAllAccordions(true);
		});
		jQuery('#wqr-qd-collapse-all').on('click', function () {
			setAllAccordions(false);
		});
		initColorHexSync();
		jQuery('#wqr-btn-duplicate').on('click', duplicateSelected);
		jQuery('#wqr-btn-edit').on('click', function () {
			if (isPreset(currentId)) {
				return;
			}
			showEdit(currentId, store.designs[currentId].name);
		});
		jQuery('#wqr-btn-delete').on('click', deleteSelected);
		jQuery('#wqr-btn-set-default').on('click', setDefaultSelected);

		jQuery('#wqr-qd-image-pick').on('click', function (e) {
			e.preventDefault();
			if (!window.wp || !wp.media) {
				return;
			}
			var frame = wp.media({
				title: 'Select logo',
				button: { text: 'Use image' },
				multiple: false
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (attachment && attachment.url) {
					byId('wqr-qd-image').value = attachment.url;
					liveUpdate();
				}
			});
			frame.open();
		});

		jQuery('#wqr-btn-export').on('click', function () {
			refreshExportPreview();
			openModal('wqr-modal-export');
		});
		jQuery('#wqr-btn-import').on('click', function () {
			pendingImport = null;
			byId('wqr-import-preview').hidden = true;
			byId('wqr-btn-import-run').disabled = true;
			byId('wqr-btn-import-run').textContent = i18n.importDesigns || 'Import designs';
			openModal('wqr-modal-import');
		});
		jQuery('[data-wqr-close]').on('click', function () {
			closeModal(this.getAttribute('data-wqr-close'));
		});
		jQuery('.wqr-qr-design .wqr-modal-root').on('click', function (e) {
			if (e.target === this) {
				closeModal(this.id);
			}
		}).on('keydown', function (e) {
			if (e.key === 'Escape') {
				e.preventDefault();
				closeModal(this.id);
				return;
			}
			if (e.key !== 'Tab') {
				return;
			}
			var nodes = focusableIn(this);
			if (!nodes.length) {
				return;
			}
			var first = nodes[0];
			var last = nodes[nodes.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		});
		jQuery('input[name="wqr-export-scope"]').on('change', refreshExportPreview);
		jQuery('#wqr-btn-export-dl').on('click', function () {
			var scopeEl = document.querySelector('input[name="wqr-export-scope"]:checked');
			var payload = exportPayload(scopeEl ? scopeEl.value : 'selected');
			var blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
			var a = document.createElement('a');
			a.href = URL.createObjectURL(blob);
			a.download = 'wooqr-designs.json';
			a.click();
			closeModal('wqr-modal-export');
			toast(i18n.exported);
		});
		jQuery('#wqr-btn-pick-file').on('click', function () {
			byId('wqr-import-file').click();
		});
		jQuery('#wqr-import-file').on('change', function () {
			if (this.files && this.files[0]) {
				parseImportFile(this.files[0]);
			}
		});
		var drop = byId('wqr-import-drop');
		if (drop) {
			drop.addEventListener('dragover', function (e) {
				e.preventDefault();
				drop.style.borderColor = '#0d9488';
			});
			drop.addEventListener('dragleave', function () {
				drop.style.borderColor = '';
			});
			drop.addEventListener('drop', function (e) {
				e.preventDefault();
				drop.style.borderColor = '';
				if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
					parseImportFile(e.dataTransfer.files[0]);
				}
			});
		}
		jQuery('#wqr-btn-import-run').on('click', runImport);

		if (!store.designs[currentId]) {
			currentId = store.active_id || 'default';
		}
		syncBrowse();
		syncFromServer();
	});
})(jQuery);
