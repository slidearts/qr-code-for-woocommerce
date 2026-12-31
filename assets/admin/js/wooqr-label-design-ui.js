/**
 * Label Design — browse/edit views, pickbar, import/export.
 */
(function ($) {
	'use strict';

	if (!$('#wqr-label-design-app').length) {
		return;
	}

	var cfg = window.wooqrLabelDesign || {};
	var i18n = cfg.i18n || {};

	function byId(id) {
		return document.getElementById(id);
	}

	var modalReturn = null;

	function toast(msg) {
		var el = byId('wqr-label-toast');
		if (!el) {
			return;
		}
		el.textContent = msg || '';
		el.classList.add('is-on');
		window.setTimeout(function () {
			el.classList.remove('is-on');
		}, 2200);
	}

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

	function catalogMeta() {
		var sel = byId('wooqr-select-design');
		if (!sel) {
			return { name: '', desc: '' };
		}
		var opt = sel.options[sel.selectedIndex];
		return {
			name: opt ? opt.textContent : '',
			desc: opt ? (opt.getAttribute('data-desc') || '') : ''
		};
	}

	function isCustomSelected() {
		var sel = byId('wooqr-select-design');
		if (!sel) {
			return !!cfg.customId;
		}
		var opt = sel.options[sel.selectedIndex];
		return !!(opt && opt.getAttribute('data-kind') === 'custom');
	}

	function currentCustomId() {
		if (cfg.customId) {
			return cfg.customId;
		}
		var sel = byId('wooqr-select-design');
		if (!sel) {
			return '';
		}
		var val = sel.value || '';
		if (val.indexOf('custom-') === 0) {
			return val.slice(7);
		}
		return '';
	}

	function isCurrentDefault() {
		var ref = cfg.defaultRef || {};
		var slot = parseInt(cfg.slot, 10) || 1;
		var customId = currentCustomId();
		var isCustom = isCustomSelected() || !!customId;
		if (ref.type === 'custom' && ref.id) {
			return isCustom && customId === ref.id;
		}
		return !isCustom && slot === (parseInt(ref.slot, 10) || parseInt(cfg.defaultSlot, 10) || 1);
	}

	function syncBrowseCaption() {
		var meta = catalogMeta();
		var nameEl = byId('wqr-stage-name');
		var descEl = byId('wqr-stage-desc');
		var hintEl = byId('wqr-stage-hint');
		var chipEl = byId('wqr-status-chip');
		var lockBanner = byId('wqr-lock-banner');
		var stageActs = byId('wqr-stage-acts');
		var slot = parseInt(cfg.slot, 10) || 1;
		var isCustom = isCustomSelected() || !!cfg.customId;
		var isDefault = isCurrentDefault();

		if (nameEl) {
			nameEl.textContent = meta.name;
		}
		if (descEl) {
			descEl.textContent = meta.desc;
		}
		if (hintEl) {
			hintEl.textContent = isCustom
				? (i18n.customEditable || 'Custom · editable')
				: (i18n.presetLocked || 'Preset · locked');
		}
		if (lockBanner) {
			lockBanner.classList.toggle('is-on', !isCustom);
		}
		if (stageActs) {
			stageActs.classList.toggle('mode-preset', !isCustom);
		}
		if (chipEl) {
			if (isDefault) {
				chipEl.className = 'wqr-chip wqr-chip-default';
				chipEl.textContent = isCustom
					? (i18n.defaultCustom || 'Default template')
					: (i18n.defaultPreset || 'Default preset');
			} else if (isCustom) {
				chipEl.className = 'wqr-chip wqr-chip-custom';
				chipEl.textContent = i18n.custom || 'Custom';
			} else {
				chipEl.className = 'wqr-chip wqr-chip-preset';
				chipEl.textContent = i18n.preset || 'Preset';
			}
		}
		var btnDefault = byId('wqr-btn-set-default');
		if (btnDefault) {
			btnDefault.hidden = isDefault;
			btnDefault.setAttribute('aria-hidden', isDefault ? 'true' : 'false');
		}
	}

	function syncPreviewWidth() {
		var builder = byId('wooqr-label-builder');
		if (!builder) {
			return;
		}
		var adminBar = document.getElementById('wpadminbar');
		var adminOffset = adminBar ? adminBar.offsetHeight : 32;
		document.documentElement.style.setProperty('--wqr-admin-offset', adminOffset + 'px');

		var hosts = [byId('wqr-browse-preview-host'), byId('wqr-edit-preview-host')];
		var card = document.querySelector('.wqr-label-design .wqr-preview-card');
		hosts.forEach(function (host) {
			if (!host) {
				return;
			}
			host.style.minWidth = '';
			host.style.width = '100%';
			host.style.maxWidth = '100%';
			host.style.overflow = 'visible';
		});
		if (card) {
			card.style.minWidth = '';
			card.style.maxWidth = '100%';
			card.style.width = '100%';
		}
		builder.style.maxWidth = 'none';
		builder.style.transform = '';
		builder.style.transformOrigin = 'top center';
		var host = builder.parentElement;
		if (!host) {
			return;
		}
		var available = host.clientWidth;
		var natural = builder.offsetWidth || builder.scrollWidth;
		if (available > 40 && natural > available + 1) {
			var scale = available / natural;
			builder.style.transform = 'scale(' + scale + ')';
			host.style.minHeight = Math.ceil(builder.offsetHeight * scale) + 'px';
			host.style.overflow = 'hidden';
		} else {
			host.style.minHeight = '';
			host.style.overflow = '';
		}
	}

	function initStylingAccToolbar() {
		$('#wqr-styling-expand-all').on('click', function () {
			$('#wooqr-pane-styling .wooqr-field-acc').not('.is-hidden-for-layout').prop('open', true);
		});
		$('#wqr-styling-collapse-all').on('click', function () {
			$('#wooqr-pane-styling .wooqr-field-acc').not('.is-hidden-for-layout').prop('open', false);
		});
	}

	function syncQrLabel() {
		var pick = byId('wqr-pick-qr');
		var stageQr = byId('wqr-stage-qr-label');
		if (!pick || !stageQr) {
			return;
		}
		var opt = pick.options[pick.selectedIndex];
		stageQr.textContent = opt ? opt.textContent : '';
	}

	function syncQrSelects(fromId, toIds) {
		var $from = $('#' + fromId);
		if (!$from.length) {
			return;
		}
		var val = $from.val();
		toIds.forEach(function (id) {
			var $to = $('#' + id);
			if ($to.length && $to.val() !== val) {
				$to.val(val).trigger('change');
			}
		});
	}

	function reparentPreview(targetId) {
		var builder = byId('wooqr-label-builder');
		var host = byId(targetId);
		if (!builder || !host) {
			return;
		}
		host.appendChild(builder);
	}

	function showBrowse() {
		reparentPreview('wqr-browse-preview-host');
		byId('wqr-label-view-browse').hidden = false;
		byId('wqr-label-view-edit').hidden = true;
		syncBrowseCaption();
		syncPreviewWidth();
		try {
			var url = new URL(window.location.href);
			if (url.searchParams.has('edit')) {
				url.searchParams.delete('edit');
				window.history.replaceState({}, '', url.toString());
			}
		} catch (err) { /* keep the current URL */ }
	}

	function showEdit(name) {
		var nameInput = byId('wqr-edit-label-name');
		if (nameInput && name) {
			nameInput.value = name;
		}
		reparentPreview('wqr-edit-preview-host');
		byId('wqr-label-view-browse').hidden = true;
		byId('wqr-label-view-edit').hidden = false;
		if (window.jQuery) {
			window.jQuery(document).trigger('wooqr-label-edit-shown');
		}
		syncPreviewWidth();
		window.scrollTo({ top: 0, behavior: 'smooth' });
		var advTab = byId('wooqr-pane-advanced');
		if (advTab && !advTab.hidden && window.jQuery) {
			$(document).trigger('wooqr-label-refresh-codemirror');
		}
	}

	function navigateTemplate(val) {
		val = String(val || '');
		try {
			var url = new URL(cfg.pageUrl || window.location.href, window.location.origin);
			url.searchParams.delete('wlabel');
			url.searchParams.delete('wcustom');
			url.searchParams.delete('edit');
			if (val.indexOf('custom-') === 0) {
				url.searchParams.set('wcustom', val.slice(7));
			} else {
				url.searchParams.set('wlabel', val);
			}
			window.location.href = url.toString();
		} catch (err) {
			window.location.href = (cfg.pageUrl || '') + (val.indexOf('custom-') === 0 ? '&wcustom=' + encodeURIComponent(val.slice(7)) : '&wlabel=' + encodeURIComponent(val));
		}
	}

	function exportPayload() {
		if (typeof window.wooqrCollectLabelPayload === 'function') {
			return window.wooqrCollectLabelPayload();
		}
		var ed = window.wooqrLabelEditor || {};
		return {
			slot: ed.slot || cfg.slot,
			html: $('#wooqr-label-code').val() || '',
			meta: { name: (byId('wqr-edit-label-name') || {}).value || ed.name || '' }
		};
	}

	function downloadJson(filename, data) {
		var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		a.remove();
		URL.revokeObjectURL(url);
	}

	function syncTabAccToolbar(tab) {
		var toolbar = byId('wqr-styling-acc-toolbar');
		if (toolbar) {
			toolbar.hidden = tab !== 'styling';
		}
	}

	function initTabs() {
		$('.wqr-label-design .wqr-tab').on('click', function () {
			var tab = $(this).data('tab');
			$('.wqr-label-design .wqr-tab').removeClass('is-active').attr('aria-selected', 'false');
			$(this).addClass('is-active').attr('aria-selected', 'true');
			$('#wooqr-pane-layout, #wooqr-pane-styling, #wooqr-pane-advanced').prop('hidden', true);
			$('#wooqr-pane-' + tab).prop('hidden', false);
			syncTabAccToolbar(tab);
			if (tab === 'advanced') {
				window.setTimeout(function () {
					$(document).trigger('wooqr-label-refresh-codemirror');
				}, 120);
			}
			syncPreviewWidth();
		});
		syncTabAccToolbar('layout');
	}

	$(function () {
		syncBrowseCaption();
		syncQrLabel();
		syncPreviewWidth();
		initTabs();
		initStylingAccToolbar();

		$(document).on('wooqr-label-preview-resize', syncPreviewWidth);

		$('#wqr-pick-qr').on('change', function () {
			syncQrSelects('wqr-pick-qr', ['wqr-edit-qr-design']);
			syncQrLabel();
		});

		$('#wqr-edit-qr-design').on('change', function () {
			syncQrSelects('wqr-edit-qr-design', ['wqr-pick-qr']);
			syncQrLabel();
		});

		$('#wooqr-select-design').on('change', function () {
			navigateTemplate($(this).val());
		});

		$('#wqr-label-library-list').on('click', '.wqr-lib-row', function () {
			var val = $(this).attr('data-value') || '';
			var sel = byId('wooqr-select-design');
			if (!val) {
				return;
			}
			if (sel && sel.value === val) {
				return;
			}
			if (sel) {
				sel.value = val;
			}
			navigateTemplate(val);
		});

		$('#wqr-btn-back').on('click', showBrowse);

		$('#wqr-btn-duplicate').on('click', function () {
			var name = catalogMeta().name + ' ' + (i18n.copySuffix || 'copy');
			var payload = typeof window.wooqrCollectLabelPayload === 'function' ? window.wooqrCollectLabelPayload() : null;
			$.post(cfg.ajax, {
				action: 'wooqr_duplicate_label',
				nonce: cfg.nonce,
				source_slot: cfg.slot,
				source_custom: cfg.customId || '',
				name: name,
				payload: payload ? JSON.stringify(payload) : ''
			})
				.done(function (res) {
					if (res && res.success && res.data && res.data.redirect) {
						window.location.href = res.data.redirect;
						return;
					}
					toast((res && res.data && res.data.message) || i18n.error || 'Something went wrong.');
				})
				.fail(function () {
					toast(i18n.error || 'Something went wrong.');
				});
		});

		$('#wqr-btn-edit-label').on('click', function () {
			showEdit((byId('wqr-edit-label-name') || {}).value || catalogMeta().name);
		});

		$('#wqr-btn-delete-label').on('click', function () {
			if (!cfg.customId) {
				return;
			}
			if (!window.confirm(i18n.confirmDelete || 'Delete this custom template?')) {
				return;
			}
			$.post(cfg.ajax, {
				action: 'wooqr_delete_custom_label',
				nonce: cfg.nonce,
				custom_id: cfg.customId
			})
				.done(function (res) {
					if (res && res.success && res.data && res.data.redirect) {
						window.location.href = res.data.redirect;
						return;
					}
					toast(i18n.deleted || 'Template deleted.');
				})
				.fail(function () {
					toast(i18n.error || 'Something went wrong.');
				});
		});

		$('#wqr-btn-set-default').on('click', function () {
			var slot = parseInt(cfg.slot, 10) || 1;
			var payload = {
				action: 'wooqr_set_default_label_slot',
				nonce: cfg.nonce,
				slot: slot
			};
			var customId = currentCustomId();
			if (customId) {
				payload.custom_id = customId;
			}
			$.post(cfg.ajax, payload)
				.done(function (res) {
					if (res && res.success) {
						cfg.defaultRef = res.data || { type: customId ? 'custom' : 'preset', slot: slot, id: customId || undefined };
						cfg.defaultSlot = slot;
						syncBrowseCaption();
						toast(i18n.setDefault || 'Set as store default.');
					} else {
						toast(i18n.error || 'Something went wrong.');
					}
				})
				.fail(function () {
					toast(i18n.error || 'Something went wrong.');
				});
		});

		$('#wqr-btn-import').on('click', function () {
			openModal('wqr-modal-import');
		});

		$('#wqr-btn-export').on('click', function () {
			openModal('wqr-modal-export');
		});

		$('#wooqr-open-token-map').on('click', function () {
			openModal('wqr-modal-tokens');
		});

		$('[data-wqr-close]').on('click', function () {
			closeModal($(this).attr('data-wqr-close'));
		});

		$('.wqr-label-design .wqr-modal-root').on('click', function (e) {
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

		$('#wqr-btn-export-dl').on('click', function () {
			var payload = exportPayload();
			payload.custom = true;
			payload.kind = 'custom';
			downloadJson('wooqr-labels.json', {
				version: 1,
				exported: new Date().toISOString(),
				labels: [payload]
			});
			closeModal('wqr-modal-export');
			toast(i18n.exported || 'Downloaded wooqr-labels.json');
		});

		$('#wqr-import-file').on('change', function () {
			var file = this.files && this.files[0];
			if (!file) {
				return;
			}
			var reader = new FileReader();
			reader.onload = function () {
				try {
					cfg.pendingImport = JSON.parse(String(reader.result || '{}'));
					toast(i18n.importReady || 'File loaded — click Import to apply.');
				} catch (err) {
					cfg.pendingImport = null;
					toast(i18n.importError || 'Invalid JSON file.');
				}
			};
			reader.readAsText(file);
		});

		$('#wqr-btn-import-run').on('click', function () {
			if (!cfg.pendingImport) {
				toast(i18n.importPick || 'Choose a JSON file first.');
				return;
			}
			$.post(cfg.ajax, {
				action: 'wooqr_import_label',
				nonce: cfg.nonce,
				slot: cfg.slot,
				payload: JSON.stringify(cfg.pendingImport)
			})
				.done(function (res) {
					if (res && res.success) {
						closeModal('wqr-modal-import');
						toast(i18n.imported || 'Label imported.');
						window.location.reload();
					} else {
						toast((res && res.data && res.data.message) || i18n.error || 'Import failed.');
					}
				})
				.fail(function () {
					toast(i18n.error || 'Import failed.');
				});
		});

		var params = new URLSearchParams(window.location.search);
		if (params.get('edit') === '1') {
			showEdit((byId('wqr-edit-label-name') || {}).value || catalogMeta().name);
		}
	});
})(jQuery);
