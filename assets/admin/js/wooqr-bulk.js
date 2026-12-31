document.addEventListener("DOMContentLoaded", function() {
    // Shared product-feed fetcher — backend REST wrapper (replaces custom-load.php).
    // Returns a thenable that resolves to a .json()-compatible object, so legacy call
    // sites keep working:  wooqrFeed(params).then(function (response) { response.json().then(...) })
    window.wooqrFeed = window.wooqrFeed || function (params) {
        params = params || {};
        var body = new URLSearchParams();
        Object.keys(params).forEach(function (key) {
            body.append(key, params[key]);
        });
        body.append('action', (window.wooqr && wooqr.feed_action) || 'wooqr_product_feed');
        body.append('nonce', (window.wooqr && wooqr.feed_nonce) || '');
        var ajaxUrl = (window.wooqr && wooqr.ajax) || window.ajaxurl || '';
        var dataPromise = fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        }).then(function (res) {
            return res.json();
        }).then(function (json) {
            if (json && json.success && json.data) {
                return json.data;
            }
            var err = new Error((json && json.data && json.data.message) || 'Product feed failed');
            err.payload = json;
            throw err;
        });
        return dataPromise.then(function (data) {
            return {
                json: function () {
                    return Promise.resolve(data);
                }
            };
        });
    };
    // Tiny HTML escaper for product/category data (stored-XSS hardening).
    window.wooqrEsc = window.wooqrEsc || function (v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };


    window.search_wooqr_list = function() {
        var input, filter, ul, li, a, i, txtValue;
        input = document.getElementById("search-wooqr-pro");
        filter = input.value.toUpperCase();
        ul = document.getElementById("wooqr_pro_grid");
        li = ul.getElementsByClassName("product-grid-item");
        for (i = 0; i < li.length; i++) {
            a = li[i].getElementsByClassName("wooqr_product_title")[0];
            txtValue = a.textContent || a.innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                li[i].style.display = "";
            } else {
                li[i].style.display = "none";
            }
        }
        return true
    }

    window.search_wooqr_cat_list = function(cat) {
    var input, filter, ul, li, a, i, txtValue;
    input = cat.value;
	

	ul = document.getElementById("wooqr_pro_grid");
	li = ul.getElementsByClassName("product-grid-item");
		for (i = 0; i < li.length; i++) {
		a = li[i].classList.contains(input);
		// console.log(a);

		if (a || input=="all") {
			li[i].style.display = "";
		} else {
			li[i].style.display = "none";
		}
		}
		return true
  }

    window.search_wooqr_tag_list = function(tag) {
		var input, filter, ul, li, a, i, txtValue;
		input = tag.value;
		

		ul = document.getElementById("wooqr_pro_grid");
		li = ul.getElementsByClassName("product-grid-item");
		for (i = 0; i < li.length; i++) {

			a = li[i].getAttribute('data-tags');
			a = a.split(',');
		
			if (a.includes(input) || input=="all") {
				li[i].style.display = "";
				} else {
				li[i].style.display = "none";
			}
		}
		return true
}


	// document.getElementById("wooqr-pmode").addEventListener("click", function(e) {
  		
	// });

	// document.getElementById("wpr-search").addEventListener("click", function(e) {
  	// 	document.getElementsByClassName("wooqr-search-wrap")[0].classList.toggle("wooqr-hide-this")
	// });
	

	if (window.wooqr && wooqr.qr_options && wooqr.qr_options.image && typeof wooqr.qr_options.image === 'string') {
		var wooqr_img = document.createElement('img');
		wooqr_img.src = wooqr.qr_options.image;
		wooqr.qr_options.image = wooqr_img;
	}

	window.label_html = window.label_html || '';
	window.label_meta = window.label_meta || null;
	window.wooqrBulkDesignId = window.wooqrBulkDesignId || '';

	function syncBulkQrDesign(meta) {
		window.wooqrBulkDesignId = (meta && meta.qr_design_id) ? String(meta.qr_design_id) : '';
	}
	window.wooqrSyncBulkDesign = syncBulkQrDesign;

	function wooqrBulkWidth() {
		var el = document.getElementById('wooqr-label-width');
		var raw = el ? parseInt(el.value, 10) : 0;
		if (!isNaN(raw) && raw > 0) {
			return raw;
		}
		// 0 / empty → auto-fit to current sheet cell width (px).
		if (window.wooqrSheet && window.wooqrSheet.cellWpx) {
			return Math.max(40, Math.floor(window.wooqrSheet.cellWpx));
		}
		return 300;
	}

	function wooqrScaleFromMeta(meta) {
		var vars = (meta && meta.vars) ? meta.vars : {};
		var designW = parseInt(vars.label_width, 10) || 420;
		var designH = parseInt(vars.label_height, 10) || 0;
		if (designW < 1) designW = 420;
		if (designH < 0) designH = 0;

		var sheet = window.wooqrSheet;
		var cellW = (sheet && sheet.cellWpx) ? sheet.cellWpx : wooqrBulkWidth();
		var cellH = (sheet && sheet.cellHpx) ? sheet.cellHpx : 0;
		var scale = cellW / designW;
		// Fit the saved card inside the sheet cell. Width-only scale plus a
		// stretched height changes the Label Design composition.
		if (designH > 0 && cellH > 0) {
			scale = Math.min(scale, cellH / designH);
		}
		if (!isFinite(scale) || scale <= 0) {
			scale = 1;
		}

		return {
			vars: vars,
			bulkW: Math.max(1, Math.round(designW * scale)),
			bulkH: designH > 0 ? Math.max(1, Math.round(designH * scale)) : 0,
			designW: designW,
			designH: designH,
			cellW: cellW,
			cellH: cellH,
			scale: scale
		};
	}

	function scaledPx(value, scale, fallback, min) {
		var n = parseInt(value, 10);
		if (isNaN(n)) n = fallback;
		var out = Math.round(n * scale);
		if (typeof min === 'number' && out < min) out = min;
		return out;
	}

	function scaledTrack(value, scale) {
		var n = parseInt(value, 10) || 0;
		return (Math.round(n * scale * 10) / 10) + 'px';
	}

	/** Saved HTML stores gap sizes in design pixels; keep the design value across refreshes. */
	function scaleLayoutGaps(el, scale) {
		if (!el) return;
		el.querySelectorAll('.wooqr-ld-sep').forEach(function (sep) {
			var design = parseFloat(sep.getAttribute('data-wooqr-design-gap'));
			if (isNaN(design)) {
				design = parseFloat(sep.style.getPropertyValue('--wooqr-sep-gap')) || 12;
				sep.setAttribute('data-wooqr-design-gap', String(design));
			}
			sep.style.setProperty('--wooqr-sep-gap', Math.max(1, Math.round(design * scale)) + 'px');
		});
	}

	/** Render QR — prefers styled PNG <img> so sheet reflow keeps it visible. */
	function paintBulkQr(slot, text, displaySize, designId) {
		if (!slot || !text) return;
		displaySize = Math.max(8, parseInt(displaySize, 10) || 70);
		designId = designId || (window.wooqrBulkDesignId || '');
		slot.style.width = displaySize + 'px';
		slot.style.height = displaySize + 'px';
		slot.style.padding = '0';
		slot.style.boxSizing = 'border-box';
		slot.setAttribute('data-wooqr-size', String(displaySize));
		slot.setAttribute('data-wooqr-text', text);
		var qrBg = (window.label_meta && window.label_meta.vars && window.label_meta.vars.qr_bg) ? window.label_meta.vars.qr_bg : '';
		if (qrBg) {
			slot.setAttribute('data-wooqr-bg', qrBg);
		}
		if (window.WooQRRender && typeof WooQRRender.renderInto === 'function') {
			WooQRRender.renderInto(slot, text, displaySize, designId);
			return;
		}
		if (typeof kjua !== 'function') return;
		var opts = Object.assign({}, (window.wooqr && wooqr.qr_options) || {});
		opts.render = 'image';
		opts.crisp = true;
		opts.size = displaySize * 2;
		opts.text = text;
		if (displaySize < 120 && opts.mode === 'image') {
			opts.mode = 'plain';
			delete opts.image;
		} else if (opts.image && typeof opts.image === 'string') {
			var img = new Image();
			img.crossOrigin = 'Anonymous';
			img.src = opts.image;
			opts.image = img;
		} else if (window.wooqr && wooqr.qr_options && wooqr.qr_options.image && wooqr.qr_options.image.tagName) {
			opts.image = wooqr.qr_options.image;
		}
		slot.innerHTML = '';
		try {
			var node = kjua(opts);
			if (node) {
				node.style.width = displaySize + 'px';
				node.style.height = displaySize + 'px';
				node.style.maxWidth = 'none';
				node.style.maxHeight = 'none';
				node.style.display = 'block';
				node.style.imageRendering = 'pixelated';
				node.setAttribute('width', displaySize);
				node.setAttribute('height', displaySize);
				slot.appendChild(node);
			}
		} catch (e) {
			console.warn('wooqr bulk qr', e);
		}
	}

	/**
	 * Design-tab CSS vars must be set ON the label node.
	 * Stylesheet defaults on .wooqr-label override :root otherwise.
	 */
	function fontFamilyCssBulk(key) {
		switch (key) {
			case 'helvetica':
				return 'Helvetica, Arial, sans-serif';
			case 'georgia':
				return 'Georgia, "Times New Roman", serif';
			case 'system':
				return 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
			case 'mono':
				return '"Courier New", Courier, monospace';
			case 'inherit':
			case '':
			case undefined:
			case null:
				return 'inherit';
			default:
				return '"' + key + '", sans-serif';
		}
	}

	function ensureBulkGoogleFont(family) {
		var system = { inherit: 1, helvetica: 1, georgia: 1, system: 1, mono: 1 };
		if (!family || system[family]) return;
		var id = 'wooqr-bulk-gf-' + String(family).replace(/\s+/g, '-').toLowerCase();
		if (document.getElementById(id)) return;
		var link = document.createElement('link');
		link.id = id;
		link.rel = 'stylesheet';
		link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(family).replace(/%20/g, '+') + ':wght@300;400;500;600;700;800&display=swap';
		document.head.appendChild(link);
	}

	function applyScaledLabelVars(el, meta, ctx) {
		var vars = ctx.vars;
		var scale = ctx.scale;
		var layout = (meta && meta.layout) ? meta.layout : {};
		var qrSize = scaledPx(vars.qr_size, scale, 70, 8);
		var borderW = (vars.border_width !== undefined && vars.border_width !== null && vars.border_width !== '')
			? scaledPx(vars.border_width, scale, 0, 0)
			: scaledPx(5, scale, 5, 0);

		['title_font', 'price_font', 'sku_font', 'attr_font', 'custom_font', 'stock_font', 'brand_font'].forEach(function (k) {
			ensureBulkGoogleFont(vars[k]);
		});

		el.style.setProperty('--wooqr-ld-scale', String(scale));
		el.style.setProperty('--wooqr-label-width', ctx.bulkW + 'px');
		el.style.setProperty('--wooqr-qr-size', qrSize + 'px');
		el.style.setProperty('--wooqr-image-size', scaledPx(vars.image_size, scale, 72, 8) + 'px');
		el.style.setProperty('--wooqr-price-size', scaledPx(vars.price_size, scale, 28, 1) + 'px');
		el.style.setProperty('--wooqr-brand-size', scaledPx(vars.brand_size, scale, 11, 1) + 'px');
		el.style.setProperty('--wooqr-title-size', scaledPx(vars.title_size, scale, 15, 1) + 'px');
		el.style.setProperty('--wooqr-sku-size', scaledPx(vars.sku_size, scale, 9, 1) + 'px');
		el.style.setProperty('--wooqr-stock-size', scaledPx(vars.stock_size, scale, 10, 1) + 'px');
		el.style.setProperty('--wooqr-attr-size', scaledPx(vars.attr_size || vars.sku_size, scale, 9, 1) + 'px');
		el.style.setProperty('--wooqr-custom-size', scaledPx(vars.custom_size || vars.attr_size || vars.sku_size, scale, 9, 1) + 'px');
		el.style.setProperty('--wooqr-border-width', borderW + 'px');
		el.style.setProperty('--wooqr-border-color', vars.border_color || '#555555');
		el.style.setProperty('--wooqr-label-bg', vars.label_bg || '#ececec');
		var padDefault = 10;
		var padT = scaledPx(typeof vars.label_pad_t !== 'undefined' ? vars.label_pad_t : padDefault, scale, padDefault, 0);
		var padR = scaledPx(typeof vars.label_pad_r !== 'undefined' ? vars.label_pad_r : padDefault, scale, padDefault, 0);
		var padB = scaledPx(typeof vars.label_pad_b !== 'undefined' ? vars.label_pad_b : padDefault, scale, padDefault, 0);
		var padL = scaledPx(typeof vars.label_pad_l !== 'undefined' ? vars.label_pad_l : padDefault, scale, padDefault, 0);
		el.style.setProperty('--wooqr-label-pad-t', padT + 'px');
		el.style.setProperty('--wooqr-label-pad-r', padR + 'px');
		el.style.setProperty('--wooqr-label-pad-b', padB + 'px');
		el.style.setProperty('--wooqr-label-pad-l', padL + 'px');
		el.style.paddingTop = padT + 'px';
		el.style.paddingRight = padR + 'px';
		el.style.paddingBottom = padB + 'px';
		el.style.paddingLeft = padL + 'px';
		el.style.setProperty('--wooqr-qr-bg', vars.qr_bg || '#ffffff');
		el.style.setProperty('--wooqr-price-color', vars.price_color || '#9b1c1c');
		el.style.setProperty('--wooqr-stock-bg', vars.stock_in_bg || vars.stock_bg || '#2e7d32');
		el.style.setProperty('--wooqr-stock-in-bg', vars.stock_in_bg || vars.stock_bg || '#2e7d32');
		el.style.setProperty('--wooqr-stock-out-bg', vars.stock_out_bg || '#c62828');

		el.style.setProperty('--wooqr-title-font', fontFamilyCssBulk(vars.title_font));
		el.style.setProperty('--wooqr-title-weight', String(vars.title_weight || 600));
		el.style.setProperty('--wooqr-title-color', vars.title_color || '#111111');
		el.style.setProperty('--wooqr-title-transform', vars.title_transform || 'none');
		el.style.setProperty('--wooqr-title-tracking', scaledTrack(vars.title_tracking, scale));
		el.style.setProperty('--wooqr-title-leading', ((parseInt(vars.title_leading, 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-title-style', vars.title_style || 'normal');

		el.style.setProperty('--wooqr-price-font', fontFamilyCssBulk(vars.price_font));
		el.style.setProperty('--wooqr-price-weight', String(vars.price_weight || 800));
		el.style.setProperty('--wooqr-price-transform', vars.price_transform || 'none');
		el.style.setProperty('--wooqr-price-tracking', scaledTrack(vars.price_tracking, scale));
		el.style.setProperty('--wooqr-price-leading', ((parseInt(vars.price_leading, 10) || 110) / 100).toFixed(2));
		el.style.setProperty('--wooqr-price-style', vars.price_style || 'normal');

		el.style.setProperty('--wooqr-sku-font', fontFamilyCssBulk(vars.sku_font));
		el.style.setProperty('--wooqr-sku-weight', String(vars.sku_weight || 400));
		el.style.setProperty('--wooqr-sku-color', vars.sku_color || '#333333');
		el.style.setProperty('--wooqr-sku-transform', vars.sku_transform || 'none');
		el.style.setProperty('--wooqr-sku-tracking', scaledTrack(vars.sku_tracking, scale));
		el.style.setProperty('--wooqr-sku-leading', ((parseInt(vars.sku_leading, 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-sku-style', vars.sku_style || 'normal');

		el.style.setProperty('--wooqr-attr-font', fontFamilyCssBulk(vars.attr_font || vars.sku_font));
		el.style.setProperty('--wooqr-attr-weight', String(vars.attr_weight || vars.sku_weight || 400));
		el.style.setProperty('--wooqr-attr-color', vars.attr_color || vars.sku_color || '#333333');
		el.style.setProperty('--wooqr-attr-transform', vars.attr_transform || vars.sku_transform || 'none');
		el.style.setProperty('--wooqr-attr-tracking', scaledTrack(vars.attr_tracking != null ? vars.attr_tracking : vars.sku_tracking, scale));
		el.style.setProperty('--wooqr-attr-leading', ((parseInt(vars.attr_leading != null ? vars.attr_leading : vars.sku_leading, 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-attr-style', vars.attr_style || vars.sku_style || 'normal');

		el.style.setProperty('--wooqr-custom-font', fontFamilyCssBulk(vars.custom_font || vars.attr_font || vars.sku_font));
		el.style.setProperty('--wooqr-custom-weight', String(vars.custom_weight || vars.attr_weight || vars.sku_weight || 400));
		el.style.setProperty('--wooqr-custom-color', vars.custom_color || vars.attr_color || vars.sku_color || '#333333');
		el.style.setProperty('--wooqr-custom-transform', vars.custom_transform || vars.attr_transform || vars.sku_transform || 'none');
		el.style.setProperty('--wooqr-custom-tracking', scaledTrack(vars.custom_tracking != null ? vars.custom_tracking : (vars.attr_tracking != null ? vars.attr_tracking : vars.sku_tracking), scale));
		el.style.setProperty('--wooqr-custom-leading', ((parseInt(vars.custom_leading != null ? vars.custom_leading : (vars.attr_leading != null ? vars.attr_leading : vars.sku_leading), 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-custom-style', vars.custom_style || vars.attr_style || vars.sku_style || 'normal');

		el.style.setProperty('--wooqr-stock-font', fontFamilyCssBulk(vars.stock_font));
		el.style.setProperty('--wooqr-stock-weight', String(vars.stock_weight || 600));
		el.style.setProperty('--wooqr-stock-color', vars.stock_color || '#ffffff');
		el.style.setProperty('--wooqr-stock-transform', vars.stock_transform || 'none');
		el.style.setProperty('--wooqr-stock-tracking', scaledTrack(vars.stock_tracking, scale));
		el.style.setProperty('--wooqr-stock-leading', ((parseInt(vars.stock_leading, 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-stock-style', vars.stock_style || 'normal');

		el.style.setProperty('--wooqr-brand-font', fontFamilyCssBulk(vars.brand_font));
		el.style.setProperty('--wooqr-brand-weight', String(vars.brand_weight || 700));
		el.style.setProperty('--wooqr-brand-color', vars.brand_color || '#111111');
		el.style.setProperty('--wooqr-brand-transform', vars.brand_transform || 'none');
		el.style.setProperty('--wooqr-brand-tracking', scaledTrack(vars.brand_tracking, scale));
		el.style.setProperty('--wooqr-brand-leading', ((parseInt(vars.brand_leading, 10) || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-brand-style', vars.brand_style || 'normal');

		if (layout.headerBg) {
			el.style.setProperty('--wooqr-ld-hdr-bg', layout.headerBg);
		}
		if (layout.footerBg) {
			el.style.setProperty('--wooqr-ld-ftr-bg', layout.footerBg);
		}
		if (layout.hdrH) {
			el.style.setProperty('--wooqr-ld-hdr-h', scaledPx(layout.hdrH, scale, 36, 1) + 'px');
		}
		if (layout.ftrH) {
			el.style.setProperty('--wooqr-ld-ftr-h', scaledPx(layout.ftrH, scale, 32, 1) + 'px');
		}
		if (layout.leftPct) {
			el.style.setProperty('--wooqr-ld-left', Math.max(25, Math.min(75, parseInt(layout.leftPct, 10) || 45)) + '%');
		}
		if (layout.vertical) {
			el.style.setProperty('--wooqr-ld-left', '100%');
			el.classList.add('wooqr-label--layout-vertical');
		} else {
			el.classList.remove('wooqr-label--layout-vertical');
		}

		el.style.width = ctx.bulkW + 'px';
		el.style.maxWidth = '100%';
		el.style.boxSizing = 'border-box';
		el.style.backgroundColor = vars.label_bg || '#ececec';
		el.style.borderWidth = borderW + 'px';
		el.style.borderStyle = borderW > 0 ? 'solid' : 'none';
		el.style.borderColor = vars.border_color || '#555555';
		el.style.margin = '0';
		scaleLayoutGaps(el, scale);

		if (ctx.bulkH > 0) {
			el.style.setProperty('--wooqr-label-height', ctx.bulkH + 'px');
			el.style.height = ctx.bulkH + 'px';
			el.style.minHeight = ctx.bulkH + 'px';
			el.style.maxHeight = ctx.bulkH + 'px';
		} else {
			el.style.setProperty('--wooqr-label-height', 'auto');
			el.style.height = '';
			el.style.minHeight = '0';
			el.style.maxHeight = ctx.cellH > 0 ? ctx.cellH + 'px' : '';
		}
		return qrSize;
	}

	function applyLabelVarsToElement(el, meta) {
		if (!el) return 70;
		var ctx = wooqrScaleFromMeta(meta);
		var qrSize = applyScaledLabelVars(el, meta, ctx);
		// Labels with no saved height still need to fit the cell without stretching.
		if (!ctx.designH && ctx.cellH > 0 && el.scrollHeight > ctx.cellH + 1) {
			var shrink = ctx.cellH / el.scrollHeight;
			ctx.scale = ctx.scale * shrink;
			ctx.bulkW = Math.max(1, Math.round(ctx.designW * ctx.scale));
			qrSize = applyScaledLabelVars(el, meta, ctx);
		}
		return qrSize;
	}

	/** Remove empty header/footer bands (whitespace-only counts as empty). */
	function pruneEmptyLayoutBands(root) {
		if (!root) return;
		['.wooqr-ld-header', '.wooqr-ld-footer'].forEach(function (sel) {
			root.querySelectorAll(sel).forEach(function (band) {
				if (!band.textContent.replace(/\s+/g, '') && !band.querySelector('.iqr-image, img, canvas, svg')) {
					band.remove();
				}
			});
		});
	}

	function applyLabelMetaToRoot(meta) {
		syncBulkQrDesign(meta);
		var ctx = wooqrScaleFromMeta(meta);
		var root = document.documentElement;
		root.style.setProperty('--wooqr-label-width', ctx.bulkW + 'px');
		root.style.setProperty('--wooqr-ld-scale', String(ctx.scale));
		var qrSize = scaledPx(ctx.vars.qr_size, ctx.scale, 70, 8);
		root.style.setProperty('--wooqr-qr-size', qrSize + 'px');
		return qrSize;
	}
	window.applyLabelMetaToRoot = applyLabelMetaToRoot;

	function applyZonesToLabel(root, meta) {
		var zones = (meta && meta.zones) ? meta.zones : null;
		if (!zones || !root) return;
		['brand', 'title', 'sku', 'stock', 'qr', 'price', 'variation'].forEach(function (zone) {
			if (typeof zones[zone] === 'undefined') return;
			var on = !!zones[zone];
			root.querySelectorAll('[data-zone="' + zone + '"]').forEach(function (node) {
				node.style.display = on ? '' : 'none';
			});
		});
	}

	function normalizeStockStatusBulk(status, text) {
		var s = String(status || '').toLowerCase();
		if (s === 'outofstock' || s === 'out' || s === 'out-of-stock') {
			return 'outofstock';
		}
		if (s === 'onbackorder' || s === 'backorder') {
			return 'onbackorder';
		}
		if (s === 'instock' || s === 'in' || s === 'in-stock') {
			return 'instock';
		}
		var t = String(text || '').toLowerCase();
		if (t.indexOf('out') !== -1) {
			return 'outofstock';
		}
		if (t.indexOf('backorder') !== -1) {
			return 'onbackorder';
		}
		return 'instock';
	}

	function applyStockStatusToLabel(root, status) {
		if (!root) return;
		root.querySelectorAll('.stock, [data-zone="stock"]').forEach(function (node) {
			var st = normalizeStockStatusBulk(status, node.textContent || '');
			node.setAttribute('data-stock', st);
			node.style.backgroundColor = '';
		});
	}

	function refreshBulkLabelStyles() {
		var qrSize = applyLabelMetaToRoot(window.label_meta);
		document.querySelectorAll('#wooqr-data .has-wooqr-label').forEach(function (item) {
			var el = item.querySelector('[class*="wooqr-label"]');
			if (!el) return;
			pruneEmptyLayoutBands(el);
			var size = applyLabelVarsToElement(el, window.label_meta);
			applyZonesToLabel(el, window.label_meta);
			var slot = item.querySelector('.iqr-image');
			var text = item.getAttribute('data-qr-text');
			if (slot && text) {
				var existing = slot.querySelector('img, canvas, svg');
				var prevSize = parseInt(slot.getAttribute('data-wooqr-size') || '0', 10);
				var prevText = slot.getAttribute('data-wooqr-text') || '';
				var designId = window.wooqrBulkDesignId || '';
				var resolved = (window.WooQRRender && WooQRRender.resolveDesignId)
					? WooQRRender.resolveDesignId(designId)
					: (designId || 'default');
				var prevDesign = slot.getAttribute('data-wooqr-design') || '';
				if (existing && prevSize === size && prevText === text && prevDesign === resolved) {
					existing.style.width = size + 'px';
					existing.style.height = size + 'px';
					existing.setAttribute('width', size);
					existing.setAttribute('height', size);
					return;
				}
				paintBulkQr(slot, text, size, designId);
			} else {
				item.querySelectorAll('.iqr-image img, .iqr-image canvas, .iqr-image svg').forEach(function (node) {
					node.style.width = size + 'px';
					node.style.height = size + 'px';
					node.setAttribute('width', size);
					node.setAttribute('height', size);
				});
			}
		});
		return qrSize;
	}
	window.refreshBulkLabelStyles = refreshBulkLabelStyles;

	function enrichProductForLabel(p) {
		var meta = p.meta || {};
		var currency = (window.wooqr && wooqr.woo_currency) ? wooqr.woo_currency : '';
		function money(raw) {
			if (raw === '' || raw === null || typeof raw === 'undefined') return '';
			return '<span class="woocommerce-Price-amount amount"><bdi>' + currency + raw + '</bdi></span>';
		}
		p.brand = (window.wooqr && wooqr.site_name) ? wooqr.site_name : '';
		p.sku = meta._sku || meta.sku || p.sku || ('SKU-' + p.ID);
		var rawPrice = meta._price || meta.price || '';
		if (p.price_html) {
			p.price = String(p.price_html).replace(/<span class="screen-reader-text">[\s\S]*?<\/span>/gi, '');
		} else if (rawPrice !== '') {
			p.price = money(rawPrice);
		} else {
			p.price = '';
		}
		var reg = meta._regular_price || meta.regular_price || p.regular_price || '';
		var sale = meta._sale_price || meta.sale_price || p.sale_price || '';
		p.regular_price = (typeof reg === 'string' && reg.indexOf('<') !== -1) ? reg : money(reg);
		p.sale_price = (typeof sale === 'string' && sale.indexOf('<') !== -1) ? sale : money(sale);
		var st = meta._stock_status || '';
		if (st === 'instock') p.stock = 'In stock';
		else if (st === 'outofstock') p.stock = 'Out of stock';
		else if (st === 'onbackorder') p.stock = 'On backorder';
		else p.stock = st || '';
		var qty = meta._stock;
		if (typeof qty === 'undefined' || qty === null || qty === '') {
			qty = p.stock_quantity;
		}
		p.stock_qty = (qty === null || typeof qty === 'undefined') ? '' : String(qty);
		p.short_description = p.short_description || p.short_description_html || meta._short_description || '';
		if (typeof p.short_description === 'string') {
			p.short_description = p.short_description.replace(/<[^>]+>/g, '');
		}
		if (Array.isArray(p.categories)) {
			p.categories = p.categories.map(function (c) { return c.name || c; }).join(', ');
		} else {
			p.categories = p.categories || '';
		}
		if (!p.image) {
			if (p.images && p.images[0] && p.images[0].src) {
				p.image = p.images[0].src;
			} else if (p.image_url) {
				p.image = p.image_url;
			} else {
				p.image = '';
			}
		}
		if (!p.attrs || typeof p.attrs !== 'object') {
			p.attrs = {};
			if (Array.isArray(p.attributes)) {
				p.attributes.forEach(function (a) {
					if (!a) return;
					var label = a.name || a.slug || '';
					var val = '';
					if (typeof a.option === 'string' && a.option) val = a.option;
					else if (typeof a.value === 'string' && a.value) val = a.value;
					else if (Array.isArray(a.options) && a.options.length) {
						val = a.options.map(function (opt) { return String(opt || ''); }).filter(Boolean).join(', ');
					} else if (Array.isArray(a.terms) && a.terms.length) {
						val = a.terms.map(function (term) {
							return String((term && (term.name || term.slug)) || term || '');
						}).filter(Boolean).join(', ');
					}
					if (label && val) p.attrs[label] = val;
				});
			}
		}
		if (!p.variation) {
			p.variation = Object.keys(p.attrs || {}).map(function (label) {
				return label + ': ' + p.attrs[label];
			}).join(' · ');
		}
		if (!p.permalink) {
			p.permalink = ((window.wooqr && wooqr.site_url) ? wooqr.site_url : '') + '/?p=' + p.ID;
		}
		if (!p.meta) p.meta = meta;
		return p;
	}

	function fillLabelTemplate(html, p) {
		enrichProductForLabel(p);
		var tpl = String(html || '');
		var map = {
			'brand': window.wooqrEsc(p.brand || ''),
			'post_title': window.wooqrEsc(p.post_title || ''),
			'sku': window.wooqrEsc(p.sku || ''),
			'price': p.price || '',
			'regular_price': p.regular_price || '',
			'sale_price': p.sale_price || '',
			'stock': window.wooqrEsc(p.stock || ''),
			'stock_qty': window.wooqrEsc(p.stock_qty || ''),
			'short_description': window.wooqrEsc(p.short_description || ''),
			'categories': window.wooqrEsc(p.categories || ''),
			'image': p.image || '',
			'variation': window.wooqrEsc(p.variation || ''),
			'meta._price': (p.meta && p.meta._price) ? window.wooqrEsc(String(p.meta._price)) : ''
		};
		Object.keys(map).forEach(function (key) {
			var re = new RegExp('\\[' + key.replace('.', '\\.') + '\\]', 'g');
			tpl = tpl.replace(re, function () { return map[key]; });
		});
		var attrs = p.attrs || {};
		tpl = tpl.replace(/\[attr:([^\]]+)\]/gi, function (match, name) {
			var want = String(name || '');
			if (Object.prototype.hasOwnProperty.call(attrs, want)) {
				return window.wooqrEsc(attrs[want] || '');
			}
			var lower = want.toLowerCase();
			var keys = Object.keys(attrs);
			for (var i = 0; i < keys.length; i++) {
				if (String(keys[i]).toLowerCase() === lower) {
					return window.wooqrEsc(attrs[keys[i]] || '');
				}
			}
			return '';
		});
		var texts = (window.label_meta && window.label_meta.custom_texts) || {};
		Object.keys(texts).forEach(function (key) {
			var val = (texts[key] && texts[key].value) ? texts[key].value : '';
			var re = new RegExp('\\[text:' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]', 'g');
			tpl = tpl.replace(re, function () { return window.wooqrEsc(val); });
		});
		tpl = tpl.replace(/\[text:[^\]]+\]/g, '');
		tpl = tpl.replace(/\[meta:([^\]]+)\]/g, function (_, key) {
			return (p.meta && p.meta[key] != null) ? window.wooqrEsc(String(p.meta[key])) : '';
		});
		if (/\[[^\]]+\]/.test(tpl)) {
			tpl = tpl.replace(/\[([^\]]+)\]/g, function (m, key) {
				var raw = p[key];
				if (raw === undefined || raw === null) { return m; }
				if (/^(price|regular_price|sale_price|image|permalink)$/.test(String(key))) { return String(raw); }
				return window.wooqrEsc(String(raw));
			});
		}
		return tpl;
	}

	var wooqrBulkLastLoad = { type: 'all', category: 0, tag: 0, ids: [] };

	function wooqrExpandVariationsOn() {
		var box = document.getElementById('wooqr-expand-variations');
		return !!(box && box.checked);
	}

	function wooqrBulkFeedParams(params) {
		params = params || {};
		if (wooqrExpandVariationsOn()) {
			params.expand_variations = 1;
		}
		return params;
	}

	function wooqrBulkParentId(node) {
		if (!node) return '';
		return String(node.getAttribute('data-parent-id') || node.getAttribute('data-proid') || '');
	}

	function appendProductLabel(p, targetContainer) {
		var html = window.label_html || '';
		if (!html) {
			html = '<div class="wooqr-label wooqr-label--minimal-white"><div class="left"><div class="title" data-zone="title">[post_title]</div><div class="price" data-zone="price">[price]</div></div><div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div></div>';
		}
		applyLabelMetaToRoot(window.label_meta);
		var productItem = document.createElement('div');
		productItem.setAttribute('id', 'result_' + p.ID);
		productItem.setAttribute('data-proid', p.ID);
		productItem.setAttribute('data-parent-id', p.parent_id || p.ID);
		productItem.className = 'result pro-item product-grid-item product_qrcode_content has-wooqr-label ptype-' + (p.post_type || p.type || 'simple');
		productItem.innerHTML = fillLabelTemplate(html, p) + '<span class="wooqr-remove dashicons dashicons-no-alt hide-on-print"></span>';

		var labelEl = productItem.querySelector('[class*="wooqr-label"]');
		if (labelEl) {
			labelEl.querySelectorAll('[data-zone="variation"]').forEach(function (node) {
				if (!(node.textContent || '').replace(/\s+/g, '')) {
					var item = node.closest('.wooqr-ld-item');
					if (item) item.style.display = 'none';
				}
			});
		}
		pruneEmptyLayoutBands(labelEl);
		var qrSize = applyLabelVarsToElement(labelEl, window.label_meta);
		applyZonesToLabel(labelEl, window.label_meta);
		applyStockStatusToLabel(labelEl, (p.meta && p.meta._stock_status) || '');

		var opts = Object.assign({}, (window.wooqr && wooqr.qr_options) || {});
		opts.text = String(p.permalink || ((wooqr && wooqr.site_url) + '/?p=' + p.ID));
		productItem.setAttribute('data-qr-text', opts.text);
		var slot = productItem.querySelector('.iqr-image');
		if (slot) {
			paintBulkQr(slot, opts.text, qrSize, window.wooqrBulkDesignId || '');
		}
		targetContainer.appendChild(productItem);
	}

	var myHeaders = new Headers();
	myHeaders.append("X-WP-Nonce", wooqr.wp_rest);

	var requestOptions = {
		method: 'GET',
		headers: myHeaders,
		redirect: 'follow'
	};



	// Selecting The Container.
	const container = document.querySelector('#wooqr-data');
	const wooqr_search_result = document.querySelector("#wooqr_search_result");
	(function restoreExpandVariations() {
		var box = document.getElementById('wooqr-expand-variations');
		if (!box) return;
		try {
			box.checked = window.localStorage.getItem('wooqr_expand_variations') === '1';
		} catch (err) {}
	})();

	function wooqrReloadBulkForVariations() {
		if (!container || !container.querySelector('.pro-item')) {
			return;
		}
		var last = wooqrBulkLastLoad || { type: 'all', category: 0, tag: 0, ids: [] };
		var includeIds = (last.ids || []).slice();
		container.innerHTML = '';
		if (last.type === 'include' && includeIds.length) {
			wooqrBulkLastLoad = { type: 'include', category: 0, tag: 0, ids: [] };
			includeIds.forEach(function (id) {
				wooqr_add_product(id);
			});
			return;
		}
		createProductItem(1, last.category || '', last.tag || '');
	}
	
	// Load products on scroll
	window.addEventListener('scroll',()=>{
		const {scrollHeight,scrollTop,clientHeight} = document.documentElement;
		if(scrollTop + clientHeight > scrollHeight - 5){
			//setTimeout(createProductItem(),100);
		}
	});


	function wooqrBulkParentIdsOnSheet() {
		var ids = [];
		if (!container) {
			return ids;
		}
		container.querySelectorAll('.pro-item').forEach(function (node) {
			var id = node.getAttribute('data-parent-id') || node.getAttribute('data-proid');
			if (id && ids.indexOf(String(id)) === -1) {
				ids.push(String(id));
			}
		});
		return ids;
	}

	function wooqrRefillSheetFromIds(ids) {
		if (!ids || !ids.length) {
			if (typeof scheduleSheetLayout === 'function') {
				scheduleSheetLayout();
			}
			return;
		}
		wooqrBulkLastLoad = { type: 'include', category: 0, tag: 0, ids: ids.slice() };
		function page(p) {
			wooqrFeed(wooqrBulkFeedParams({ include: ids.join(','), page: p, per_page: 100 }))
				.then(function (response) {
					return response.json();
				})
				.then(function (data) {
					((data && data.products) || []).forEach(function (prod) {
						if (prod && !document.getElementById('result_' + prod.ID)) {
							appendProductLabel(prod, container);
						}
					});
					if (p < (data && data.total_pages ? data.total_pages : 1)) {
						page(p + 1);
					} else if (typeof scheduleSheetLayout === 'function') {
						scheduleSheetLayout();
					}
				})
				.catch(function (err) {
					var status = document.getElementById('wooqr-status');
					if (status) {
						status.textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
					}
				});
		}
		page(1);
	}

	function updateLabelDesign(pro_page, label) {
		if (typeof pro_page === 'string' && label === undefined) {
			label = pro_page;
			pro_page = 0;
		}
		if (pro_page !== 0 && pro_page !== '0') {
			return;
		}
		var keepIds = wooqrBulkParentIdsOnSheet();
		jQuery.post(
			wooqr.ajax,
			{
				action: 'wooqr_fetch_designs',
				nonce: (window.wooqr && wooqr.designs_nonce) || '',
				data: label
			},
			function (response) {
				var payload = response;
				if (payload && payload.success && payload.data) {
					window.label_html = payload.data.html || '';
					window.label_meta = payload.data.meta || null;
					syncBulkQrDesign(window.label_meta);
				} else if (typeof payload === 'string') {
					window.label_html = payload;
				} else if (payload && payload.html) {
					window.label_html = payload.html;
					window.label_meta = payload.meta || null;
					syncBulkQrDesign(window.label_meta);
				}
				applyLabelMetaToRoot(window.label_meta);
				if (container) {
					container.innerHTML = '';
				}
				wooqrRefillSheetFromIds(keepIds);
			}
		);
	}

	function wooqr_fetch_product(pro_page=1, search_term="") {
	
		var woo_rest_query ="";
		if(search_term != "") {
		woo_rest_query = "&search="+search_term;
		
		// fetch(wooqr.wp_rest_url+"wc/v3/products?per_page=30&orderby=title&status=publish&order=asc&page="+pro_page+woo_rest_query, requestOptions)
		
		wooqrFeed({ page: pro_page, search: search_term })
		.then(
			function(response) {
				// if (response.status !== 200) {
				// 	document.getElementById("wooqr-status").textContent = 'Looks like there was a problem. Status Code: ' +
				// 		response.status);
				// 	return;
				// }

				response.json().then(function(data) {

					data.products.forEach(p => {						
						let productItem = document.createElement('li');					
						productItem.setAttribute("id", "wooqr-search-result_" + p.ID);
						productItem.setAttribute("class", "wooqr-search-result");
						productItem.setAttribute("data-proid", p.ID);
						
						if(p.type == "variable") {
						}
						productItem.appendChild(document.createTextNode(p.post_title));
						wooqr_search_result.appendChild(productItem);

					});
					pro_page += 1;
					//console.log(pro_page);
					if( (pro_page <= data.total_pages)) {
						wooqr_fetch_product(pro_page, search_term);
					}
					else {
						document.getElementById("wooqr_loader").classList.add("wooqr-hide-this");
					}

				});
			}
			
		)
		.catch(function(err) {
			document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
		});
		}

	}

	function wooqr_add_product(pid) {
		var woo_rest_query ="";
		var pselect = [];
		var wooqr_label_container = document.getElementById('wooqr-data'),
		 wooqr_label_children = wooqr_label_container.querySelectorAll('.pro-item');
		var i, e;
		for (i = 0; i < wooqr_label_children.length; ++i) {
			e = wooqr_label_children[i];
			pselect[i] = e.getAttribute('data-proid');
		}

		var already = false;
		Array.prototype.forEach.call(wooqr_label_children, function (node) {
			if (String(node.getAttribute('data-proid')) === String(pid) || wooqrBulkParentId(node) === String(pid)) {
				already = true;
			}
		});
		if (already || pselect.includes(pid) || pselect.includes(String(pid))) {
			alert("Product already exists!");
			return false;
		}
		

		if(pid != "") {
		if (!wooqr_label_children.length) {
			wooqrBulkLastLoad = { type: 'include', category: 0, tag: 0, ids: [String(pid)] };
		} else if (wooqrBulkLastLoad.type === 'include' && wooqrBulkLastLoad.ids.indexOf(String(pid)) === -1) {
			wooqrBulkLastLoad.ids.push(String(pid));
		}
		wooqrFeed(wooqrBulkFeedParams({ include: pid }))
		.then(
			function(response) {
				response.json().then(function(data) {
					var rows = (data && data.products) ? data.products : [];
					if (!rows.length) return;
					function go() {
						rows.forEach(function (p) {
							if (!p) return;
							if (document.getElementById('result_' + p.ID)) return;
							appendProductLabel(p, container);
						});
						if (typeof scheduleSheetLayout === 'function') {
							scheduleSheetLayout();
						}
					}
					if (!window.label_html) {
						jQuery.post(wooqr.ajax, { action: 'wooqr_fetch_designs', nonce: (window.wooqr && wooqr.designs_nonce) || '', data: jQuery('#wooqr-label-select').val() || 1 }, function(response) {
							if (response && response.success && response.data) {
								window.label_html = response.data.html || '';
								window.label_meta = response.data.meta || null;
								syncBulkQrDesign(window.label_meta);
							}
							applyLabelMetaToRoot(window.label_meta);
							go();
						});
					} else {
						go();
					}
				});
			}
			
		)
		.catch(function(err) {
			document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
		});
		}

	}

	function createProductItem(pro_page = 1, cat_id="", tag_id="", pid,type=""){
		if (pro_page === 1) {
			wooqrBulkLastLoad = {
				type: cat_id ? 'category' : (tag_id ? 'tag' : 'all'),
				category: cat_id || 0,
				tag: tag_id || 0,
				ids: []
			};
		}
		if (!window.label_html && pro_page === 1) {
			var slot = (document.getElementById('wooqr-label-select') || {}).value || 1;
			jQuery.post(wooqr.ajax, { action: 'wooqr_fetch_designs', nonce: (window.wooqr && wooqr.designs_nonce) || '', data: slot }, function(response) {
				if (response && response.success && response.data) {
					window.label_html = response.data.html || '';
					window.label_meta = response.data.meta || null;
					syncBulkQrDesign(window.label_meta);
					applyLabelMetaToRoot(window.label_meta);
				}
				createProductItem(pro_page, cat_id, tag_id, pid, type);
			});
			return;
		}
		document.getElementById("wooqr_loader").classList.remove("wooqr-hide-this");
		
		var woo_rest_query ="";
		
		if(cat_id !== "") { woo_rest_query = "&category="+cat_id }
		if(tag_id !== "") { woo_rest_query = "&tag="+tag_id }
	//	console.log(wooqr.wp_rest_url+"wc/v3/products?per_page=30&orderby=id&status=publish&order=asc&page="+pro_page+woo_rest_query);
	
	// fetch(wooqr.wp_rest_url+"wc/v3/products?per_page=6&orderby=title&status=publish&order=asc&page="+pro_page+woo_rest_query, requestOptions)

	wooqrFeed(wooqrBulkFeedParams({ page: pro_page, category: cat_id || 0, tag: tag_id || 0 }))
		.then(
				function(response) {
					// if (response.status !== 200) {
					// 	document.getElementById("wooqr-status").textContent = 'Looks like there was a problem. Status Code: ' +
					// 		response.status);
					// 	return;
					// }

					response.json().then(function(data) {

						// console.log(response.headers.get('X-WC-Webhook-ID'));
						//  console.log(response.headers.get('X-WP-Total'));
						// console.log(response.headers.get('X-WP-TotalPages'));
						// console.log(response.headers.get('Content-Type'));
						// console.log(response.headers.get('Date'));
						// console.log(response.status);
						// console.log(response.statusText);
						// console.log(response.type);
						// console.log(response.url);
						data.products.forEach(p => {
							appendProductLabel(p, container);
						});
						pro_page += 1;
						//console.log(pro_page);
						if( (pro_page <= data.total_pages )) {
							createProductItem(pro_page, cat_id, tag_id);
						}
						else {
							document.getElementById("wooqr_loader").classList.add("wooqr-hide-this");
							if (typeof scheduleSheetLayout === 'function') {
								scheduleSheetLayout();
							}
						}

					});
				}
				
			)
			.catch(function(err) {
				document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
			});

			
	}

// Fetch Categories
  const cat_container = document.querySelector('#wpr-categories');
  wpr_fetch_categories();
  function wpr_fetch_categories(cat_page=1) {
    fetch(wooqr.wp_rest_url+"wc/v3/products/categories?per_page=6&orderby=name&order=asc&page="+cat_page, requestOptions)
        .then(
            function(response) {
              if (response.status !== 200) {
                document.getElementById("wpr-status").textContent = 'Looks like there was a problem. Status Code: ' +
                    response.status;
                return;
              }

              response.json().then(function(data) {
                //console.log(data);

                data.forEach(p => {
                  if(p.count > 0) {
                  let catItem = document.createElement('option');
                 
                  catItem.value = p.slug;
                  catItem.textContent = p.name + " (" + p.count + ")";
                  catItem.setAttribute("data-pid", p.id);
                 
                  //   Appending the post to the container.
                  cat_container.appendChild(catItem);
                  }
                });
                cat_page += 1;

                if( cat_page <= response.headers.get('X-WP-TotalPages')) {
                  setTimeout(function () { wpr_fetch_categories(cat_page); }, 100);
                }
                else {
                  //document.getElementById("wpr-loader").style.display = "none";
                }


              });
            }
        )
        .catch(function(err) {
          document.getElementById("wpr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
        });
  }


  // Fetch tags

  const tag_container = document.querySelector('#wpr-tags');
  wpr_fetch_tags();
  function wpr_fetch_tags(tag_page=1) {
    fetch(wooqr.wp_rest_url+"wc/v3/products/tags?per_page=6&orderby=name&order=asc&page="+tag_page, requestOptions)
        .then(
            function(response) {
              if (response.status !== 200) {
                document.getElementById("wpr-status").textContent = 'Looks like there was a problem. Status Code: ' +
                    response.status;
                return;
              }

              response.json().then(function(data) {
                //console.log(data);

                data.forEach(p => {
                  if(p.count > 0) {
                  let tagItem = document.createElement('option');
                 
                  tagItem.value = p.slug;
                  tagItem.textContent = p.name + " (" + p.count + ")";
                  tagItem.setAttribute("data-pid", p.id);
                 
                  //   Appending the post to the container.
                  tag_container.appendChild(tagItem);
                  }
                  
                });
                tag_page += 1;

                if( tag_page <= response.headers.get('X-WP-TotalPages')) {
                  setTimeout(function () { wpr_fetch_tags(tag_page); }, 100);
                }
                else {
                  //document.getElementById("wpr-loader").style.display = "none";
                }


              });
            }
        )
        .catch(function(err) {
          document.getElementById("wpr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
        });
  }

	document.addEventListener('change',function(e){
		if(e.target && e.target.id ==="wpr-categories"){
			//console.log(e.target.options[e.target.selectedIndex].getAttribute('data-pid'));
			container.innerHTML = "";
			let cat_id = e.target.options[e.target.selectedIndex].getAttribute('data-pid');
			createProductItem(1, cat_id);
		}

		if(e.target && e.target.id ==="wpr-tags"){
			//console.log(e.target.options[e.target.selectedIndex].getAttribute('data-pid'));
			container.innerHTML = "";
			let tag_id = e.target.options[e.target.selectedIndex].getAttribute('data-pid');
			createProductItem(1, "", tag_id);
		}

		if(e.target && e.target.id ==="wooqr-label-select"){
			updateLabelDesign(0, e.target.value);
		}

		if (e.target && e.target.id === 'wooqr-expand-variations') {
			try {
				window.localStorage.setItem('wooqr_expand_variations', e.target.checked ? '1' : '0');
			} catch (err) {}
			wooqrReloadBulkForVariations();
		}

		
	});

	// function hasClass(elem, className) {
	// 	return elem.className.split(' ').indexOf(className) > -1;
	// }
	// if (hasClass(e.target, 'wooqr-search-result')) {
			
	// }

	var wooqr_search_input = document.getElementById("search-wooqr-pro");
	var wooqr_search_action = document.getElementById("wooqr_search_action");	

	document.addEventListener('click',function(e){

		// Clear Screen
		if(e.target && e.target.id ==="wooqr-reset-bulk"){
			if(confirm("This will remove all products on screen. Please confirm?")){
				jQuery('#wpr-filter-type').val("none").change();
				container.innerHTML = "";
			}
		}

		// Remove Product from list — reflow sheet so cells pack with no hole.
		if (e.target && (e.target.classList.contains('wooqr-remove') || (e.target.closest && e.target.closest('.wooqr-remove')))) {
			var item = e.target.closest ? e.target.closest('.pro-item') : e.target.parentElement;
			if (item) {
				item.remove();
			}
			if (typeof scheduleSheetLayout === 'function') {
				scheduleSheetLayout();
			} else if (typeof window.applySheetLayout === 'function') {
				window.applySheetLayout();
			}
		}

		// Fetch All products
		if(e.target && e.target.id ==="wooqr-fetch-all"){
			//document.getElementById("wooqr_loader").classList.add("start-fetching");
			container.innerHTML = "";
			createProductItem();
		}
		// Fetch Selected products
		if(e.target && e.target.id ==="wooqr-fetch-selected"){
			document.getElementById("wpr-action-bar").classList.remove("wooqr-hide-this");
			
		}

		if(e.target && e.target.classList.contains("wooqr-search-result")){
			let pid = e.target.getAttribute('data-proid');
			wooqr_add_product(pid)
		}
		//console.log(e.target);
		if(e.target === wooqr_search_input || e.target == wooqr_search_result || e.target == wooqr_search_action ) {
			
			wooqr_search_result.classList.remove("wooqr-hide-this");
		}
		else {
			
			wooqr_search_result.classList.add("wooqr-hide-this");
		}
	

		 // Fetch variation of a product
		if(e.target && e.target.classList.contains("show-qr-variations")){


			/* document.querySelectorAll('.qr-variations').forEach(function(a) {
				a.remove()
			}) */
			var pid = e.target.getAttribute('data-product_id');
			var pname = e.target.getAttribute('data-product_title');
			e.target.classList.remove('show-qr-variations');
			// console.log(pid);
			let vpro_page = 1;
			wooqr_fetch_variations(pid, pname, vpro_page);

			function wooqr_fetch_variations(pid, pname, vpro_page = 1) {
				fetch(wooqr.wp_rest_url+"wc/v3/products/"+pid+"/variations/?per_page=6&orderby=id&order=asc&page="+vpro_page, requestOptions)
					.then(
						function(response) {
							if (response.status !== 200) {
								document.getElementById("wooqr-status").textContent = 'Looks like there was a problem. Status Code: ' +
									response.status;
								return;
							}

							response.json().then(function(data) {

								// console.log(data);
								// console.log(response.headers.get('X-WC-Webhook-ID'));
								//  console.log(response.headers.get('X-WP-Total'));
								// console.log(response.headers.get('X-WP-TotalPages'));
								// console.log(response.headers.get('Content-Type'));
								// console.log(response.headers.get('Date'));
								// console.log(response.status);
								// console.log(response.statusText);
								// console.log(response.type);
								// console.log(response.url);
								data.forEach(p => {
									let productItem = document.createElement('li');

									// console.log(p);
									let text = "";
									for (let i in p.attributes) {
										text += p.attributes[i].name + ": " + p.attributes[i].option + "<br> ";
									}

									if(p.wooqr_code != "" && typeof p.wooqr_code != "undefined") {
										var wooqr_image = wooqr.wooqr_folder+p.wooqr_code;

									}
									else {
										var wooqr_image = wooqr.wooqr_plugin+"assets/admin/images/no_qr.svg";

									}
									if(p.price){
										var vprice = wooqr.woo_currency + "" + p.price;
									} else {
										var vprice = "price not set";
									}
									productItem.setAttribute("id", "result_"+p.id);
									productItem.setAttribute("data-proid", p.id);
									productItem.className = 'result pro-item product-grid-item product_qrcode_content qr-variations';
									let iQR = "<div class='iqr-image'></div>";
									let iId = "<span class='iid'><a href='"+ document.location.origin +"/wp-admin/post.php?post="+pid+"&action=edit'>#" +p.id+ "</a> - variation</span>";
									let iName = "<div class='iname bulk_product-qr-code-title'>" + window.wooqrEsc(pname) + "<div class='vproduct-attrs'>"+text+"</div></div>";
									let iPrice = "<div class='iprice bulk_product-qr-code-price'>" + window.wooqrEsc(vprice) + "</div>";
									let iaction = "<div class='wooqr_actions'><div class='button button-primary print-qr dashicons-before dashicons-print' data-product_id='"+p.id+"'>Print</div></div>";

									wooqr['qr_options'].text = p.permalink;

									productItem.innerHTML = "<div class='pro-item-inner'>" + iQR + iId + iName + iPrice + iaction + "</div>";
									//   Appending the post to the container.

									productItem.querySelector(".iqr-image").appendChild(kjua(wooqr['qr_options']));

									function insertAfter(referenceNode, newNode) {
										referenceNode.parentNode.insertBefore(newNode, referenceNode.nextSibling);
									}

									let currentli = document.getElementById("result_"+pid);
									insertAfter(currentli, productItem);

									// container.appendChild(productItem);

								});
								vpro_page += 1;
								//console.log(pro_page);
								if( (vpro_page <= response.headers.get('X-WP-TotalPages') )) {
									setTimeout(function () { wooqr_fetch_variations(pid, vpro_page); }, 100);
								}
								else {
									document.getElementById("wooqr_loader").style.display = "none";
								}
								e.target.parentElement.removeChild(e.target);
							});
						}
					)
					.catch(function(err) {
						document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
					});

			}

		}
	});

	const inputHandler = function(e) {
	
	  if(wooqr_search_input.value.length >= 3) {
		wooqr_search_result.innerHTML="";
		wooqr_search_result.classList.remove("wooqr-hide-this");
		wooqr_fetch_product(1, wooqr_search_input.value);
	  }
	  else {
		//wooqr_search_result.classList.add("wooqr-hide-this");
	  }
		
	  }

	  
	  wooqr_search_action.addEventListener('click', inputHandler);
	// wooqr_search_input.addEventListener('input', inputHandler);
	// wooqr_search_input.addEventListener('propertychange', inputHandler);

	
});

jQuery(document).ready(function($) {

	// Get CSS variable root element

	var root = document.querySelector(':root');
	var rootStyles = getComputedStyle(root);
	var wooqr_label_width = rootStyles.getPropertyValue('--wooqr-label-width');

// Enter Print Mode

	$("#wooqr-enter-pmode").on("click", function () {
		$(this).hide();
		$("#wooqr-pmode").show();
		$("#wooqr-browser-print").show();
		$("#wooqr-exit-pmode").show();
		$("body").addClass("print-mode");
		$(" #wpadminbar, div#adminmenumain, #wpfooter").hide();
		$("#wpcontent").css("margin-left", 0);
		$("html.wp-toolbar").css("padding-top", 0);
		/* Close design options if open — print mode is fullscreen. */
		$(".screen-overlay").removeClass("show");
		$(".offcanvas").removeClass("show").attr("hidden", true);
		$("body").removeClass("offcanvas-active");
	});

// Exit Print Mode

	$("#wooqr-exit-pmode").on("click", function () {
		$(this).hide();
		$("#wooqr-pmode").hide();
		$("#wooqr-browser-print").hide();
		$("#wooqr-enter-pmode").show();
		$("body").removeClass("print-mode");
		$(" #wpadminbar, div#adminmenumain, #wpfooter").show();
		$("#wpcontent").css("margin-left", "");
		$("html.wp-toolbar").css("padding-top", "");
	});


// Reset Filters

  $("#wpr-reset-filters").on("click", function () {
    $('#wpr-filter-type').val("none").change();
  });

  // Custom Print option - Margin

  $("#wooqr-add-margin").on("change", function () {
  	if($(this).val() == "add_margin") {
  		$(".wooqr-margin-option").show();
  		let gmargin = $("#wooqr-grid-margin").val();
  		//console.log(gmargin);
  		$("ul#wooqr-data > .pro-item").css("margin", gmargin+"px");
  	}
  	else {
  		$(".wooqr-margin-option").hide();
  		$("ul#wooqr-data > .pro-item").css("margin", "");
  	}
  });

  $('#wooqr-grid-margin').on('input',function(e){
    applySheetLayout();
	});

// Custom Print option - Width
	$('#wooqr-label-width').on('input',function(e){
		applySheetLayout();
		});

	// Preload selected (or Design 1) template for Fetch All / add product.
	(function preloadBulkLabel() {
		var slot = $('#wooqr-label-select').val() || 1;
		jQuery.post(wooqr.ajax, { action: 'wooqr_fetch_designs', nonce: (window.wooqr && wooqr.designs_nonce) || '', data: slot }, function(response) {
			if (response && response.success && response.data) {
				window.label_html = response.data.html || '';
				window.label_meta = response.data.meta || null;
				var applyWooqrDesign = (typeof syncBulkQrDesign === 'function') ? syncBulkQrDesign : (window.wooqrSyncBulkDesign || null);
				if (applyWooqrDesign) {
					applyWooqrDesign(window.label_meta);
				} else {
					// Should never happen (same-scope hoisted declaration) — diagnostic if it does.
					console.warn('[wooqr] syncBulkQrDesign missing at preload — design id will not sync', new Error().stack);
				}
				if (typeof window.applyLabelMetaToRoot === 'function') {
					window.applyLabelMetaToRoot(window.label_meta);
				}
			}
		});
	})();

// Category Filter		

  $("#wpr-filter-type").on("change", function(){
    $('#wpr-tags').val("all").change();
    $("#wpr-categories").val("all").change();

      if($(this).val() == "category") {
        
        $("#wpr-tags-wrap").hide();
        $("#wpr-categories-wrap").show();
      }
      else if($(this).val() == "tag") {
        $("#wpr-categories-wrap").hide();
        $("#wpr-tags-wrap").show();
      }
      else {
        $("#wpr-tags-wrap").hide();
        $("#wpr-categories-wrap").hide();
      }
  });

 
    // Trigger Off Canvas panels Settings, Template, Style, Embed

    function wooqrSyncChromeBottom() {
        var chrome = document.querySelector('.wooqr-sticky-chrome');
        var root = document.querySelector('.wooqr-bulk-screen');
        if (!chrome || !root) {
            return;
        }
        var bottom = Math.ceil(chrome.getBoundingClientRect().bottom);
        root.style.setProperty('--wooqr-chrome-bottom', bottom + 'px');
    }

    function wooqrCloseOffcanvas() {
        $(".screen-overlay").removeClass("show");
        $(".offcanvas").removeClass("show").attr("hidden", true);
        $("body").removeClass("offcanvas-active");
    }

    function wooqrOpenOffcanvas(selector) {
        wooqrSyncChromeBottom();
        $(".offcanvas").removeClass("show").attr("hidden", true);
        $(selector).addClass("show").removeAttr("hidden");
        $("body").addClass("offcanvas-active");
        /* No dimmer — keep the sheet / QR preview fully visible. */
    }

    wooqrSyncChromeBottom();
    $(window).on("resize", wooqrSyncChromeBottom);

    $("[data-trigger]").on("click", function(e) {
        e.preventDefault();
        e.stopPropagation();
        var offcanvas_id = $(this).attr('data-trigger');
        var $panel = $(offcanvas_id);
        if ($panel.hasClass("show")) {
            wooqrCloseOffcanvas();
            return;
        }
        wooqrOpenOffcanvas(offcanvas_id);
    });

    $(document).on("click", ".btn-close, .screen-overlay", function(e) {
        e.preventDefault();
        wooqrCloseOffcanvas();
    });

    $(document).on("keydown", function(e) {
        if (e.key === "Escape" && $("body").hasClass("offcanvas-active")) {
            wooqrCloseOffcanvas();
        }
    });





});
/* ---- Label sheet layout + clean PDF export ---- */
(function ($) {
	var MM = { mm: 1, cm: 10, in: 25.4 };
	var unit = 'mm';
	var sheet = {
		id: 'avery-5160',
		name: 'Avery 5160',
		w: 215.9,
		h: 279.4,
		cols: 3,
		rows: 10,
		labelW: 66.675,
		labelH: 25.4,
		marginT: 12.7,
		marginR: 4.76,
		marginB: 12.7,
		marginL: 4.76,
		gapX: 3.175,
		gapY: 0
	};
	window.wooqrSheet = { cellWpx: 0, cellHpx: 0, sheet: sheet };

	function groups() {
		return (window.wooqr && wooqr.sheets && wooqr.sheets.groups) ? wooqr.sheets.groups : {};
	}

	function toUnit(mm) {
		return +(mm / MM[unit]).toFixed(unit === 'in' ? 3 : 1);
	}

	function fromUnit(v) {
		return Number(v) * MM[unit];
	}

	function fmt(mm) {
		return toUnit(mm) + ' ' + unit;
	}

	function normalizeSheet(raw) {
		var s = Object.assign({}, raw || {});
		s.cols = Math.max(1, parseInt(s.cols, 10) || 1);
		s.rows = Math.max(1, parseInt(s.rows, 10) || 1);
		s.w = Number(s.w) || 215.9;
		s.h = Number(s.h) || 279.4;
		if (typeof s.gapX === 'undefined') {
			s.gapX = typeof s.gap !== 'undefined' ? Number(s.gap) : 0;
		}
		if (typeof s.gapY === 'undefined') {
			s.gapY = typeof s.gap !== 'undefined' ? Number(s.gap) : 0;
		}
		var m = typeof s.margin !== 'undefined' ? Number(s.margin) : 0;
		if (typeof s.marginT === 'undefined') s.marginT = m;
		if (typeof s.marginR === 'undefined') s.marginR = m;
		if (typeof s.marginB === 'undefined') s.marginB = m;
		if (typeof s.marginL === 'undefined') s.marginL = m;
		if (!s.labelW) {
			s.labelW = (s.w - s.marginL - s.marginR - (s.cols - 1) * s.gapX) / s.cols;
		}
		if (!s.labelH) {
			s.labelH = (s.h - s.marginT - s.marginB - (s.rows - 1) * s.gapY) / s.rows;
		}
		return s;
	}

	function mmToPx(mm) {
		return mm * (96 / 25.4);
	}

	function isThermalSheet() {
		return !!(sheet && (sheet.mode === 'thermal' || (sheet.cols === 1 && sheet.rows === 1 && sheet.region === 'thermal')));
	}

	function syncRegionChrome() {
		var r = $('#wooqr-sheet-region').val();
		var thermal = r === 'thermal';
		$('#wooqr-sheet-preset-label').text(thermal ? 'Sticker size' : 'Label sheet');
		$('#wooqr-sheet-region-hint').text(
			thermal
				? 'One sticker per page — vertical roll feed for thermal printers (Zebra, Brother, TSC, etc.).'
				: 'Sheet grids for laser/inkjet, or thermal roll stickers printed one-by-one.'
		);
		$('#wooqr-data').toggleClass('is-thermal-roll', thermal || isThermalSheet());
	}

	function fillPresetSelect(region) {
		var $sel = $('#wooqr-sheet-preset');
		var list = groups()[region] || [];
		$sel.empty();
		list.forEach(function (p) {
			$sel.append($('<option/>').val(p.id).text(p.name + (p.note ? ' — ' + p.note : '')));
		});
		syncRegionChrome();
		if (list.length) {
			var match = list.filter(function (p) { return p.id === sheet.id; })[0] || list[0];
			$sel.val(match.id);
			applyPreset(match.id, true);
		}
	}

	function findPreset(id) {
		var flat = (wooqr.sheets && wooqr.sheets.presets) ? wooqr.sheets.presets : [];
		for (var i = 0; i < flat.length; i++) {
			if (flat[i].id === id) return flat[i];
		}
		return null;
	}

	function applyPreset(id, silent) {
		var p = findPreset(id);
		if (!p) return;
		sheet = normalizeSheet(p);
		if (p.region) sheet.region = p.region;
		if (p.mode) sheet.mode = p.mode;
		syncCustomFields();
		$('#wooqr-sheet-preset-note').text(p.note || '');
		syncRegionChrome();
		if (!silent) {
			applySheetLayout();
		}
	}

	function syncCustomFields() {
		var s = normalizeSheet(sheet);
		$('#wooqr-sheet-w').val(toUnit(s.w));
		$('#wooqr-sheet-h').val(toUnit(s.h));
		$('#wooqr-sheet-cols').val(s.cols);
		$('#wooqr-sheet-rows').val(s.rows);
		$('#wooqr-sheet-gap').val(toUnit(s.gapX));
		$('#wooqr-sheet-page-margin').val(toUnit(s.marginT));
	}

	function readCustomSheet() {
		var gap = Math.max(0, fromUnit($('#wooqr-sheet-gap').val()));
		var margin = Math.max(0, fromUnit($('#wooqr-sheet-page-margin').val()));
		sheet = normalizeSheet({
			id: 'custom',
			name: 'Custom',
			note: '',
			w: fromUnit($('#wooqr-sheet-w').val()),
			h: fromUnit($('#wooqr-sheet-h').val()),
			cols: Math.max(1, parseInt($('#wooqr-sheet-cols').val(), 10) || 1),
			rows: Math.max(1, parseInt($('#wooqr-sheet-rows').val(), 10) || 1),
			gapX: gap,
			gapY: gap,
			marginT: margin,
			marginR: margin,
			marginB: margin,
			marginL: margin
		});
	}

	function isCustomSheet() {
		return $('#wooqr-sheet-region').val() === 'custom';
	}

	function syncSheetLockedControls() {
		var custom = isCustomSheet();
		var $margin = $('#wooqr-grid-margin');
		var $width = $('#wooqr-label-width');
		if (!custom) {
			$margin.val(0);
			$width.val(0);
		}
	}

	function syncSheetGridClass() {
		var on = $('#wooqr-sheet-show-grid').is(':checked');
		$('#wooqr-data').toggleClass('show-sheet-grid', on);
	}

	/** Disconnect sheet observer while rebuilding so QR/DOM updates cannot re-trigger layout. */
	var sheetListObserver = null;
	var sheetLayoutScheduled = null;

	function scheduleSheetLayout() {
		clearTimeout(sheetLayoutScheduled);
		sheetLayoutScheduled = setTimeout(function () {
			sheetLayoutScheduled = null;
			applySheetLayout();
		}, 80);
	}

	/**
	 * Rebuild sheet pages with fixed cell geometry; empty cells keep dotted slots.
	 */
	function applySheetLayout() {
		if (sheetListObserver) {
			sheetListObserver.disconnect();
		}

		try {
			var custom = isCustomSheet();
			if (custom) {
				readCustomSheet();
			}
			sheet = normalizeSheet(sheet);
			syncSheetLockedControls();
			syncSheetGridClass();

			if (!custom) {
				$('#wooqr-grid-margin').val(0);
				$('#wooqr-label-width').val(0);
			}

			var cellWpx = mmToPx(sheet.labelW);
			var cellHpx = mmToPx(sheet.labelH);
			window.wooqrSheet = {
				cellWpx: cellWpx,
				cellHpx: cellHpx,
				sheet: sheet,
				perPage: sheet.cols * sheet.rows,
				locked: !custom
			};

			var $stack = $('#wooqr-data');
			var $items = $stack.find('.pro-item').detach();
			$stack.empty();

			var per = sheet.cols * sheet.rows;
			var count = $items.length;
			var pages = count ? Math.ceil(count / per) : 1;
			var pageW = mmToPx(sheet.w);
			var pageH = mmToPx(sheet.h);

			for (var p = 0; p < pages; p++) {
				var $page = $('<div class="wooqr-sheet-page" />');
				$page.css({
					width: pageW + 'px',
					height: pageH + 'px',
					paddingTop: mmToPx(sheet.marginT) + 'px',
					paddingRight: mmToPx(sheet.marginR) + 'px',
					paddingBottom: mmToPx(sheet.marginB) + 'px',
					paddingLeft: mmToPx(sheet.marginL) + 'px',
					gridTemplateColumns: 'repeat(' + sheet.cols + ', ' + cellWpx + 'px)',
					gridTemplateRows: 'repeat(' + sheet.rows + ', ' + cellHpx + 'px)',
					columnGap: mmToPx(sheet.gapX) + 'px',
					rowGap: mmToPx(sheet.gapY) + 'px'
				});

				for (var i = 0; i < per; i++) {
					var idx = p * per + i;
					var $cell = $('<div class="wooqr-sheet-cell" />');
					$cell.css({ width: cellWpx + 'px', height: cellHpx + 'px' });
					if (idx < count) {
						var $item = $items.eq(idx);
						$item.css({
							width: '100%',
							height: '100%',
							margin: '0',
							padding: '0',
							overflow: 'hidden',
							display: 'flex',
							alignItems: 'center',
							justifyContent: 'center',
							border: 'none'
						});
						var label = $item[0].querySelector('[class*="wooqr-label"]');
						if (label) {
							label.style.maxWidth = '100%';
						}
						$cell.append($item);
						$cell.addClass('has-label');
					} else {
						$cell.addClass('is-empty');
					}
					$page.append($cell);
				}
				$stack.append($page);
			}

			if (typeof refreshBulkLabelStyles === 'function') {
				refreshBulkLabelStyles();
			}

			var thermal = isThermalSheet();
			$stack.toggleClass('is-thermal-roll', thermal);
			var summary;
			if (thermal) {
				summary = (sheet.name || 'Thermal') + ' · 1 sticker/page · ' +
					fmt(sheet.labelW) + ' × ' + fmt(sheet.labelH) +
					(count ? (' · ' + count + ' sticker' + (count > 1 ? 's' : '')) : ' · empty');
			} else {
				summary = sheet.name + ' · ' + sheet.cols + '×' + sheet.rows + ' = ' + per + '/page · cell ' +
					fmt(sheet.labelW) + ' × ' + fmt(sheet.labelH) +
					' · gap ' + fmt(sheet.gapX) + ' / ' + fmt(sheet.gapY) +
					(count ? (' · ' + count + ' labels · ' + pages + ' page' + (pages > 1 ? 's' : '')) : ' · empty sheet');
			}
			$('#wooqr-sheet-summary').text(summary);
			$('#wooqr-sheet-fit').text(summary);
		} finally {
			if (sheetListObserver) {
				var listEl = document.getElementById('wooqr-data');
				if (listEl) {
					// Direct children only — ignore QR/innerHTML churn inside cells.
					sheetListObserver.observe(listEl, { childList: true, subtree: false });
				}
			}
		}
	}
	window.applySheetLayout = applySheetLayout;

	function showPdfLoader(on, opts) {
		var $loader = $('#wooqr-pdf-loader');
		if (!$loader.length) return;
		opts = opts || {};

		if (!on) {
			$loader.addClass('wooqr-hide-this').removeClass('is-error is-done is-busy');
			$('body').removeClass('wooqr-pdf-busy');
			$('#wooqr-pmode, #wooqr-browser-print').prop('disabled', false);
			return;
		}

		var title = opts.title || 'Generating PDF…';
		var sub = opts.sub || 'Please wait — preparing your label sheet';
		$loader
			.removeClass('wooqr-hide-this is-error is-done')
			.addClass('is-busy')
			.find('.wooqr-pdf-loader__text').text(title).end()
			.find('.wooqr-pdf-loader__sub').text(sub).prop('hidden', false).end()
			.find('.wooqr-pdf-loader__error').text('').prop('hidden', true).end()
			.find('.wooqr-pdf-loader__dismiss').prop('hidden', true);
		$('body').addClass('wooqr-pdf-busy');
		$('#wooqr-pmode, #wooqr-browser-print').prop('disabled', true);
	}

	function setPdfLoaderProgress(page, total) {
		var $loader = $('#wooqr-pdf-loader');
		if (!$loader.length || $loader.hasClass('wooqr-hide-this')) return;
		page = Math.max(1, parseInt(page, 10) || 1);
		total = Math.max(1, parseInt(total, 10) || 1);
		$loader.find('.wooqr-pdf-loader__text').text('Generating PDF…');
		$loader.find('.wooqr-pdf-loader__sub').text('Page ' + page + ' of ' + total);
	}

	function showPdfLoaderError(message) {
		var $loader = $('#wooqr-pdf-loader');
		if (!$loader.length) {
			window.alert(message);
			return;
		}
		$loader
			.removeClass('wooqr-hide-this is-busy is-done')
			.addClass('is-error')
			.find('.wooqr-pdf-loader__text').text('PDF generation failed').end()
			.find('.wooqr-pdf-loader__sub').prop('hidden', true).end()
			.find('.wooqr-pdf-loader__error').text(String(message || 'Unknown error')).prop('hidden', false).end()
			.find('.wooqr-pdf-loader__dismiss').prop('hidden', false);
		$('body').removeClass('wooqr-pdf-busy');
		$('#wooqr-pmode, #wooqr-browser-print').prop('disabled', false);
	}

	function finishPdfLoader() {
		var $loader = $('#wooqr-pdf-loader');
		if (!$loader.length) return;
		$loader
			.removeClass('is-busy is-error')
			.addClass('is-done')
			.find('.wooqr-pdf-loader__text').text('Download started').end()
			.find('.wooqr-pdf-loader__sub').text('Your PDF should begin downloading now.').prop('hidden', false).end()
			.find('.wooqr-pdf-loader__error').prop('hidden', true).end()
			.find('.wooqr-pdf-loader__dismiss').prop('hidden', true);
		setTimeout(function () {
			showPdfLoader(false);
		}, 900);
	}

	$(document).on('click', '#wooqr-pdf-loader .wooqr-pdf-loader__dismiss', function () {
		showPdfLoader(false);
	});

	function getJsPdfCtor() {
		if (typeof jsPDF !== 'undefined') return jsPDF;
		if (window.jspdf && typeof window.jspdf.jsPDF === 'function') return window.jspdf.jsPDF;
		if (typeof jspdf === 'function') return jspdf;
		return null;
	}

	/**
	 * Build a QR as PNG data-URL for reliable PDF capture.
	 * Returns a Promise<string>.
	 */
	function qrPngDataUrl(text, displaySize, designId) {
		designId = designId !== undefined ? designId : (window.wooqrBulkDesignId || '');
		if (window.WooQRRender && typeof WooQRRender.pngDataUrl === 'function') {
			return WooQRRender.pngDataUrl(text, displaySize, designId);
		}
		displaySize = Math.max(32, parseInt(displaySize, 10) || 70);
		if (!text || typeof kjua !== 'function') {
			return Promise.resolve('');
		}
		var pixel = Math.max(displaySize * 2, 128);
		var base = (window.wooqr && wooqr.qr_options) ? wooqr.qr_options : {};
		try {
			var node = kjua({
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
				return Promise.resolve(node.toDataURL('image/png'));
			}
			if (node && node.tagName === 'IMG' && node.src) {
				return Promise.resolve(node.src);
			}
		} catch (err) {
			console.warn('wooqr pdf qr', err);
		}
		return Promise.resolve('');
	}

	function cellTextBits(el) {
		function txt(sel) {
			var node = el.querySelector(sel);
			return node ? (node.textContent || '').replace(/\s+/g, ' ').trim() : '';
		}
		var stockNode = el.querySelector('.stock, [data-zone="stock"]');
		var stockStatus = stockNode ? (stockNode.getAttribute('data-stock') || '') : '';
		return {
			title: txt('.title, [data-zone="title"]'),
			price: txt('.price, [data-zone="price"]'),
			sku: txt('.sku, [data-zone="sku"]'),
			stock: txt('.stock, [data-zone="stock"]'),
			stockStatus: stockStatus,
			brand: txt('.brand, [data-zone="brand"]')
		};
	}

	function truncatePdfText(pdf, text, maxMm, fontSizePt) {
		text = String(text || '');
		if (!text) return '';
		pdf.setFontSize(fontSizePt);
		if (typeof pdf.getTextWidth === 'function') {
			while (text.length > 1 && pdf.getTextWidth(text) > maxMm) {
				text = text.slice(0, -2) + '\u2026';
			}
			return text;
		}
		if (typeof pdf.getStringUnitWidth === 'function' && pdf.internal && pdf.internal.scaleFactor) {
			var sf = pdf.internal.scaleFactor;
			while (text.length > 1 && (pdf.getStringUnitWidth(text) * fontSizePt) / sf > maxMm) {
				text = text.slice(0, -2) + '\u2026';
			}
			return text;
		}
		var maxChars = Math.max(4, Math.floor(maxMm / (fontSizePt * 0.18)));
		if (text.length > maxChars) {
			return text.slice(0, Math.max(1, maxChars - 1)) + '\u2026';
		}
		return text;
	}

	function runHtml2Canvas(el, opts) {
		return new Promise(function (resolve, reject) {
			var fn = window.html2canvas;
			if (typeof fn !== 'function') {
				reject(new Error('html2canvas is not available'));
				return;
			}
			var settled = false;
			var finish = function (canvas) {
				if (settled) return;
				settled = true;
				if (canvas) resolve(canvas);
				else reject(new Error('html2canvas returned empty canvas'));
			};
			var fail = function (err) {
				if (settled) return;
				settled = true;
				reject(err || new Error('html2canvas failed'));
			};
			try {
				var result = fn(el, Object.assign({}, opts || {}, {
					onrendered: function (canvas) { finish(canvas); }
				}));
				if (result && typeof result.then === 'function') {
					result.then(finish, fail);
				} else if (result && result.tagName === 'CANVAS') {
					finish(result);
				}
				setTimeout(function () {
					if (!settled) fail(new Error('html2canvas timed out'));
				}, 15000);
			} catch (err) {
				fail(err);
			}
		});
	}

	function bakeQrIntoSlot(slot, text, size, designId) {
		size = Math.max(32, parseInt(size, 10) || 70);
		return qrPngDataUrl(text, size, designId).then(function (dataUrl) {
			if (!dataUrl || !slot) {
				return { ok: false, dataUrl: '' };
			}
			var img = document.createElement('img');
			img.src = dataUrl;
			img.alt = '';
			img.width = size;
			img.height = size;
			img.setAttribute('crossorigin', 'anonymous');
			img.style.cssText = [
				'width:' + size + 'px',
				'height:' + size + 'px',
				'max-width:none',
				'max-height:none',
				'display:block',
				'visibility:visible',
				'opacity:1',
				'image-rendering:pixelated'
			].join(';');
			slot.innerHTML = '';
			slot.style.width = size + 'px';
			slot.style.height = size + 'px';
			slot.style.minWidth = size + 'px';
			slot.style.minHeight = size + 'px';
			slot.style.maxWidth = size + 'px';
			slot.style.maxHeight = size + 'px';
			slot.style.padding = '0';
			slot.style.overflow = 'hidden';
			slot.style.lineHeight = '0';
			slot.style.flexShrink = '0';
			slot.style.background = '#ffffff';
			slot.appendChild(img);
			return { ok: true, dataUrl: dataUrl };
		});
	}

	function waitForImages(root) {
		var imgs = root ? Array.prototype.slice.call(root.querySelectorAll('img')) : [];
		if (!imgs.length) {
			return Promise.resolve();
		}
		return Promise.all(imgs.map(function (img) {
			if (img.complete && img.naturalWidth) {
				return Promise.resolve();
			}
			return new Promise(function (resolve) {
				var done = function () { resolve(); };
				img.addEventListener('load', done, { once: true });
				img.addEventListener('error', done, { once: true });
				setTimeout(done, 4000);
			});
		}));
	}

	/**
	 * Measure QR slot as fractions of the label host (for PDF overlay).
	 */
	function measureQrPlacement(host, slot, cellWpx, cellHpx) {
		if (!host || !slot) return null;
		var hr = host.getBoundingClientRect();
		var sr = slot.getBoundingClientRect();
		if (!hr.width || !hr.height) return null;

		var fw = sr.width / hr.width;
		var fh = sr.height / hr.height;
		var usable = sr.width >= 8 && sr.height >= 8 && fw >= 0.05 && fh >= 0.05;

		if (usable) {
			return {
				fx: Math.max(0, (sr.left - hr.left) / hr.width),
				fy: Math.max(0, (sr.top - hr.top) / hr.height),
				fw: Math.min(1, fw),
				fh: Math.min(1, fh)
			};
		}

		// Slot collapsed in capture clone — place a square on the left/center.
		var sidePx = Math.max(24, Math.min(cellWpx, cellHpx) * 0.42);
		return {
			fx: 0.04,
			fy: Math.max(0, (cellHpx - sidePx) / (2 * cellHpx)),
			fw: sidePx / cellWpx,
			fh: sidePx / cellHpx
		};
	}

	/**
	 * Rasterize one designed label (CSS layout) + return baked QR for PDF overlay.
	 * html2canvas often drops QR images; we always stamp the PNG on the PDF separately.
	 */
	function rasterizeDesignedLabel(sourceItem, cellWpx, cellHpx) {
		var label = sourceItem.querySelector('[class*="wooqr-label"]');
		if (!label) {
			return Promise.resolve(null);
		}

		var clone = label.cloneNode(true);
		clone.querySelectorAll('.wooqr-remove, .hide-on-print').forEach(function (n) {
			if (n.parentNode) n.parentNode.removeChild(n);
		});

		clone.style.margin = '0';
		clone.style.boxSizing = 'border-box';
		clone.style.overflow = 'hidden';
		clone.style.flexShrink = '0';

		var text = sourceItem.getAttribute('data-qr-text') || '';
		var sourceSlot = sourceItem.querySelector('.iqr-image');
		var slot = clone.querySelector('.iqr-image');
		var designId = (sourceSlot && sourceSlot.getAttribute('data-wooqr-design')) ||
			(slot && slot.getAttribute('data-wooqr-design')) ||
			window.wooqrBulkDesignId || '';
		var qrSize = 70;
		if (sourceSlot) {
			qrSize = parseInt(sourceSlot.getAttribute('data-wooqr-size') || '0', 10) || 0;
		}
		if (!qrSize && slot) {
			qrSize = parseInt(slot.getAttribute('data-wooqr-size') || '0', 10) || 0;
		}
		if (!qrSize) {
			var cs = window.getComputedStyle(label).getPropertyValue('--wooqr-qr-size');
			qrSize = parseInt(cs, 10) || 70;
		}
		qrSize = Math.max(8, qrSize);
		clone.style.setProperty('--wooqr-qr-size', qrSize + 'px');

		// Fractions are of the sheet cell so a letterboxed label still lines up in the PDF.
		var cellHost = sourceItem.closest('.wooqr-sheet-cell') || sourceItem;
		var qrPlace = measureQrPlacement(cellHost, sourceSlot, cellWpx, cellHpx);

		var host = document.createElement('div');
		host.className = 'wooqr-pdf-label-host';
		// Keep in viewport (not far off-screen) so html2canvas paints reliably.
		host.style.cssText = [
			'position:fixed',
			'left:0',
			'top:0',
			'width:' + cellWpx + 'px',
			'height:' + cellHpx + 'px',
			'overflow:hidden',
			'background:#ffffff',
			'box-sizing:border-box',
			'display:flex',
			'align-items:center',
			'justify-content:center',
			'z-index:1',
			'pointer-events:none',
			'opacity:1'
		].join(';');

		host.appendChild(clone);
		document.body.appendChild(host);

		var bits = cellTextBits(sourceItem);
		var qrDataUrl = '';

		function cleanup() {
			if (host.parentNode) {
				host.parentNode.removeChild(host);
			}
		}

		var bake = slot ? bakeQrIntoSlot(slot, text, qrSize, designId) : Promise.resolve({ ok: false, dataUrl: '' });

		return bake
			.then(function (baked) {
				qrDataUrl = (baked && baked.dataUrl) || '';
				return waitForImages(host);
			})
			.then(function () {
				// If live measure failed, fall back to clone geometry after bake.
				if (!qrPlace) {
					qrPlace = measureQrPlacement(host, slot, cellWpx, cellHpx);
				}
				// Hide QR img during capture — we stamp it via jsPDF (avoids blank/double).
				if (slot) {
					var hideImg = slot.querySelector('img');
					if (hideImg) {
						hideImg.style.visibility = 'hidden';
					}
				}
				return new Promise(function (r) { setTimeout(r, 40); });
			})
			.then(function () {
				return runHtml2Canvas(host, {
					backgroundColor: '#ffffff',
					scale: 2,
					useCORS: true,
					allowTaint: true,
					logging: false,
					imageTimeout: 8000,
					foreignObjectRendering: false,
					width: cellWpx,
					height: cellHpx,
					windowWidth: cellWpx,
					windowHeight: cellHpx,
					x: 0,
					y: 0,
					scrollX: 0,
					scrollY: 0
				});
			})
			.then(function (canvas) {
				cleanup();
				if (!canvas) return null;
				var dataUrl = '';
				try {
					dataUrl = canvas.toDataURL('image/png');
				} catch (err) {
					try {
						dataUrl = canvas.toDataURL('image/jpeg', 0.92);
					} catch (err2) {
						dataUrl = '';
					}
				}
				if (!dataUrl) return null;
				return {
					dataUrl: dataUrl,
					bits: bits,
					format: dataUrl.indexOf('image/jpeg') !== -1 ? 'JPEG' : 'PNG',
					qrDataUrl: qrDataUrl,
					qrPlace: qrPlace
				};
			})
			.catch(function (err) {
				console.warn('wooqr label raster', err);
				cleanup();
				return null;
			});
	}

	function drawQrOverlay(pdf, cell) {
		if (!cell || !cell.qrDataUrl || !cell.qrPlace) return;
		var p = cell.qrPlace;
		var qw = Math.max(4, cell.labelW * p.fw);
		var qh = Math.max(4, cell.labelH * p.fh);
		var side = Math.min(qw, qh);
		var qx = cell.x + cell.labelW * p.fx + Math.max(0, (qw - side) / 2);
		var qy = cell.y + cell.labelH * p.fy + Math.max(0, (qh - side) / 2);
		try {
			pdf.addImage(cell.qrDataUrl, 'PNG', qx, qy, side, side);
		} catch (err) {
			console.warn('wooqr pdf qr overlay', err);
		}
	}

	function drawTextFallbackCell(pdf, cell) {
		var qrX = cell.x + cell.pad;
		var qrY = cell.y + (cell.labelH - cell.qrMm) / 2;
		if (cell.qrDataUrl) {
			try {
				pdf.addImage(cell.qrDataUrl, 'PNG', qrX, qrY, cell.qrMm, cell.qrMm);
			} catch (err) {
				console.warn('wooqr pdf addImage', err);
			}
		}
		var tx = qrX + cell.qrMm + cell.pad;
		var maxTextW = Math.max(6, cell.x + cell.labelW - cell.pad - tx);
		var ty = cell.y + cell.pad + Math.max(2.5, cell.labelH * 0.12);
		var line = Math.max(3.2, cell.labelH * 0.18);
		var bits = cell.bits || {};

		if (typeof pdf.setTextColor === 'function') pdf.setTextColor(17, 17, 17);
		if (typeof pdf.setFont === 'function') {
			try { pdf.setFont('helvetica', 'bold'); } catch (e1) { /* ignore */ }
		}
		var titleSize = Math.max(7, Math.min(11, cell.labelH * 0.22));
		if (bits.title) {
			pdf.text(truncatePdfText(pdf, bits.title, maxTextW, titleSize), tx, ty);
			ty += line;
		}
		if (bits.price) {
			if (typeof pdf.setTextColor === 'function') pdf.setTextColor(155, 28, 28);
			pdf.text(truncatePdfText(pdf, bits.price, maxTextW, Math.max(8, Math.min(14, cell.labelH * 0.28))), tx, ty);
			ty += line * 1.15;
		}
		if (bits.sku) {
			if (typeof pdf.setTextColor === 'function') pdf.setTextColor(51, 51, 51);
			if (typeof pdf.setFont === 'function') {
				try { pdf.setFont('helvetica', 'normal'); } catch (e2) { /* ignore */ }
			}
			pdf.text(truncatePdfText(pdf, bits.sku, maxTextW, Math.max(6, Math.min(9, cell.labelH * 0.16))), tx, ty);
			ty += line * 0.9;
		}
		if (bits.stock) {
			var out = String(bits.stockStatus || '').toLowerCase().indexOf('out') !== -1 ||
				String(bits.stock).toLowerCase().indexOf('out') !== -1;
			if (typeof pdf.setTextColor === 'function') {
				pdf.setTextColor(out ? 198 : 46, out ? 40 : 125, out ? 40 : 50);
			}
			if (typeof pdf.setFont === 'function') {
				try { pdf.setFont('helvetica', 'bold'); } catch (e3) { /* ignore */ }
			}
			pdf.text(truncatePdfText(pdf, bits.stock, maxTextW, Math.max(6, Math.min(9, cell.labelH * 0.15))), tx, ty);
		}
	}

	/**
	 * One PDF page: rasterize each designed label (QR baked as PNG), place at sheet mm coords.
	 * Falls back to QR+text if a label capture fails.
	 */
	function composePdfPage(pdf, slice, sheetObj, isFirstPage) {
		var cols = sheetObj.cols;
		var labelW = sheetObj.labelW;
		var labelH = sheetObj.labelH;
		var gapX = sheetObj.gapX;
		var gapY = sheetObj.gapY;
		var mL = sheetObj.marginL;
		var mT = sheetObj.marginT;
		var cellWpx = Math.max(40, Math.round(mmToPx(labelW)));
		var cellHpx = Math.max(40, Math.round(mmToPx(labelH)));
		var chain = Promise.resolve();
		var cells = [];
		var items = [];

		slice.each(function (i) {
			items.push({ index: i, el: this });
		});

		items.forEach(function (item) {
			chain = chain.then(function () {
				var el = item.el;
				var i = item.index;
				var col = i % cols;
				var row = Math.floor(i / cols);
				var x = mL + col * (labelW + gapX);
				var y = mT + row * (labelH + gapY);
				var pad = Math.min(2.5, Math.max(1.2, labelH * 0.06));
				var qrMm = Math.max(8, Math.min(labelH - pad * 2, labelW * 0.42));
				if (cols === 1 && sheetObj.rows === 1) {
					qrMm = Math.max(12, Math.min(labelH - pad * 2, labelW - pad * 2, labelW * 0.55));
				}
				var text = el.getAttribute('data-qr-text') || '';
				var slot = el.querySelector('.iqr-image');
				var designId = (slot && slot.getAttribute('data-wooqr-design')) || window.wooqrBulkDesignId || '';
				var bits = cellTextBits(el);
				var qrPx = Math.max(160, Math.round(qrMm * 12));

				return rasterizeDesignedLabel(el, cellWpx, cellHpx).then(function (shot) {
					if (shot && shot.dataUrl) {
						cells.push({
							mode: 'label',
							x: x,
							y: y,
							labelW: labelW,
							labelH: labelH,
							dataUrl: shot.dataUrl,
							format: shot.format || 'PNG',
							qrDataUrl: shot.qrDataUrl || '',
							qrPlace: shot.qrPlace || null,
							bits: bits
						});
						return;
					}
					return qrPngDataUrl(text, qrPx, designId).then(function (qrDataUrl) {
						cells.push({
							mode: 'fallback',
							x: x,
							y: y,
							pad: pad,
							qrMm: qrMm,
							labelW: labelW,
							labelH: labelH,
							qrDataUrl: qrDataUrl || '',
							bits: bits
						});
					});
				});
			});
		});

		return chain.then(function () {
			if (!isFirstPage) {
				var orient = sheetObj.w >= sheetObj.h ? 'landscape' : 'portrait';
				if (typeof pdf.addPage === 'function') {
					try {
						pdf.addPage([sheetObj.w, sheetObj.h], orient);
					} catch (err1) {
						try {
							pdf.addPage(sheetObj.w, sheetObj.h);
						} catch (err2) {
							pdf.addPage();
						}
					}
				}
			}

			if (typeof pdf.setFillColor === 'function') {
				pdf.setFillColor(255, 255, 255);
				if (typeof pdf.rect === 'function') {
					pdf.rect(0, 0, sheetObj.w, sheetObj.h, 'F');
				}
			}

			cells.forEach(function (cell) {
				if (cell.mode === 'label' && cell.dataUrl) {
					try {
						pdf.addImage(cell.dataUrl, cell.format || 'PNG', cell.x, cell.y, cell.labelW, cell.labelH);
						drawQrOverlay(pdf, cell);
					} catch (err) {
						console.warn('wooqr pdf label image', err);
						drawTextFallbackCell(pdf, Object.assign({}, cell, {
							mode: 'fallback',
							pad: 1.5,
							qrMm: Math.min(cell.labelH, cell.labelW) * 0.4,
							qrDataUrl: cell.qrDataUrl || ''
						}));
					}
				} else {
					drawTextFallbackCell(pdf, cell);
				}
			});
		});
	}

	function exportSheetPdf() {
		if ($('body').hasClass('wooqr-pdf-busy')) {
			return;
		}
		var Ctor = getJsPdfCtor();
		if (!Ctor) {
			showPdfLoader(true);
			showPdfLoaderError('jsPDF library not loaded. Refresh the page and try again.');
			return;
		}
		var $items = $('#wooqr-data .pro-item');
		if (!$items.length) {
			showPdfLoader(true);
			showPdfLoaderError('Fetch products first.');
			return;
		}

		showPdfLoader(true, {
			title: 'Generating PDF…',
			sub: 'Preparing labels for download'
		});
		sheet = normalizeSheet(sheet);
		var per = Math.max(1, sheet.cols * sheet.rows);
		var pages = Math.ceil($items.length / per);
		var orient = sheet.w >= sheet.h ? 'landscape' : 'portrait';
		var pdf;
		try {
			pdf = new Ctor({
				orientation: orient,
				unit: 'mm',
				format: [sheet.w, sheet.h]
			});
		} catch (errObj) {
			// Legacy jsPDF(orientation, unit, format)
			pdf = new Ctor(orient, 'mm', [sheet.w, sheet.h]);
		}

		var pageIndex = 0;
		setPdfLoaderProgress(1, pages);

		function nextPage() {
			if (pageIndex >= pages) {
				try {
					pdf.save('wooqr-labels.pdf');
				} catch (errSave) {
					showPdfLoaderError('PDF save failed: ' + (errSave && errSave.message ? errSave.message : 'unknown error'));
					return;
				}
				finishPdfLoader();
				return;
			}

			setPdfLoaderProgress(pageIndex + 1, pages);
			var start = pageIndex * per;
			var slice = $items.slice(start, start + per);

			composePdfPage(pdf, slice, sheet, pageIndex === 0)
				.then(function () {
					pageIndex += 1;
					setTimeout(nextPage, 20);
				})
				.catch(function (err) {
					console.error(err);
					showPdfLoaderError('PDF generation failed: ' + (err && err.message ? err.message : 'unknown error'));
				});
		}

		// Let the loader paint before heavy capture work starts.
		setTimeout(nextPage, 40);
	}

	function printSheetBrowser() {
		var $items = $('#wooqr-data .pro-item');
		if (!$items.length) {
			window.alert('Fetch products first.');
			return;
		}
		$('#wooqr-data').removeClass('show-sheet-grid');
		window.print();
		syncSheetGridClass();
	}

	$(function () {
		if (!$('#wooqr-sheet-preset').length) return;

		var def = (wooqr.sheets && wooqr.sheets.default) ? wooqr.sheets.default : 'avery-5160';
		$('#wooqr-sheet-region').val('us');
		fillPresetSelect('us');
		applyPreset(def, true);
		$('#wooqr-sheet-preset').val(def);
		applySheetLayout();

		$('#wooqr-sheet-units').on('click', 'button[data-unit]', function () {
			unit = $(this).data('unit');
			$('#wooqr-sheet-units button').removeClass('is-on');
			$(this).addClass('is-on');
			syncCustomFields();
			applySheetLayout();
		});

		$('#wooqr-sheet-region').on('change', function () {
			var r = $(this).val();
			var custom = r === 'custom';
			$('#wooqr-sheet-preset-wrap').prop('hidden', custom);
			$('#wooqr-sheet-custom').prop('hidden', !custom);
			if (r === 'thermal' && unit !== 'mm') {
				unit = 'mm';
				$('#wooqr-sheet-units button').removeClass('is-on');
				$('#wooqr-sheet-units button[data-unit="mm"]').addClass('is-on');
			}
			if (!custom) {
				fillPresetSelect(r);
			} else {
				syncCustomFields();
				syncRegionChrome();
			}
			syncSheetLockedControls();
			applySheetLayout();
		});

		$('#wooqr-sheet-preset').on('change', function () {
			applyPreset($(this).val(), false);
			syncSheetLockedControls();
		});

		$('#wooqr-apply-sheet').on('click', function () {
			applySheetLayout();
			$('.offcanvas').removeClass('show').attr('hidden', true);
			$('body').removeClass('offcanvas-active');
			$('.screen-overlay').removeClass('show');
		});

		$('#wooqr-sheet-show-grid').on('change', function () {
			syncSheetGridClass();
		});

		$('#wooqr-sheet-w, #wooqr-sheet-h, #wooqr-sheet-cols, #wooqr-sheet-rows, #wooqr-sheet-gap, #wooqr-sheet-page-margin')
			.on('change', function () {
				if ($('#wooqr-sheet-region').val() === 'custom') {
					applySheetLayout();
				}
			});

		$('#wooqr-pmode').off('click').on('click', function (e) {
			e.preventDefault();
			exportSheetPdf();
		});

		$('#wooqr-browser-print').off('click').on('click', function (e) {
			e.preventDefault();
			printSheetBrowser();
		});

		var list = document.getElementById('wooqr-data');
		if (list && window.MutationObserver) {
			sheetListObserver = new MutationObserver(function (mutations) {
				var addedProduct = mutations.some(function (m) {
					return Array.prototype.some.call(m.addedNodes || [], function (n) {
						return n.nodeType === 1 && n.classList && n.classList.contains('pro-item');
					});
				});
				if (!addedProduct) return;
				scheduleSheetLayout();
			});
			sheetListObserver.observe(list, { childList: true, subtree: false });
		}
	});
})(jQuery);
