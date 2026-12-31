(function ($) {
	'use strict';

	function ensurePlainMap(map) {
		// PHP empty arrays json_encode as []; named keys on [] work in JS but
		// JSON.stringify drops them — so saves would send [] and lose values.
		if (!map || typeof map !== 'object') {
			return {};
		}
		if (Array.isArray(map)) {
			var out = {};
			Object.keys(map).forEach(function (k) {
				if (!/^\d+$/.test(k) && map[k] != null) {
					out[k] = map[k];
				}
			});
			return out;
		}
		return map;
	}

	function getEditor() {
		var ed = window.wooqrLabelEditor || {};
		ed.customTexts = ensurePlainMap(ed.customTexts);
		ed.customMetas = ensurePlainMap(ed.customMetas);
		window.wooqrLabelEditor = ed;
		return ed;
	}

	function fillPlaceholders(html, sample) {
		sample = sample || {};
		var attrs = sample.attrs || {};
		var texts = (getEditor().customTexts) || {};
		var out = String(html || '');
		var map = {
			brand: sample.brand || '',
			post_title: sample.post_title || '',
			sku: sample.sku || '',
			price: sample.price || '',
			regular_price: sample.regular_price || '',
			sale_price: sample.sale_price || '',
			stock: sample.stock || '',
			stock_qty: sample.stock_qty || '',
			short_description: sample.short_description || '',
			categories: sample.categories || '',
			image: sample.image || '',
			variation: sample.variation || '',
			'meta._price': sample.price || ''
		};
		Object.keys(map).forEach(function (key) {
			var re = new RegExp('\\[' + key.replace('.', '\\.') + '\\]', 'g');
			out = out.replace(re, function () { return map[key]; });
		});
		Object.keys(attrs).forEach(function (label) {
			var re = new RegExp('\\[attr:' + label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]', 'g');
			out = out.replace(re, function () { return attrs[label] || ''; });
		});
		// Unresolved attr tokens → empty (simple products).
		out = out.replace(/\[attr:[^\]]+\]/g, '');
		Object.keys(texts).forEach(function (key) {
			var row = texts[key];
			var val = (row && typeof row.value === 'string') ? row.value : ((row && row.value != null) ? String(row.value) : '');
			var re = new RegExp('\\[text:' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]', 'g');
			out = out.replace(re, function () { return val; });
		});
		out = out.replace(/\[text:[^\]]+\]/g, '');
		var metas = sample.meta || {};
		Object.keys(metas).forEach(function (key) {
			var re = new RegExp('\\[meta:' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]', 'g');
			out = out.replace(re, function () { return metas[key] || ''; });
		});
		out = out.replace(/\[meta:[^\]]+\]/g, '');
		var extra = sample.tokenMap || {};
		Object.keys(extra).sort(function (a, b) { return b.length - a.length; }).forEach(function (key) {
			if (Object.prototype.hasOwnProperty.call(map, key)) {
				return;
			}
			var re = new RegExp('\\[' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\]', 'g');
			out = out.replace(re, function () { return extra[key]; });
		});
		return out;
	}

	function stripHtmlText(html) {
		var el = document.createElement('div');
		el.innerHTML = String(html || '');
		return (el.textContent || el.innerText || '').replace(/\s+/g, ' ').trim();
	}

	function storeNames(list) {
		if (!Array.isArray(list)) {
			return '';
		}
		return list.map(function (item) {
			if (!item) return '';
			if (typeof item === 'string') return item;
			return item.name || item.slug || '';
		}).filter(Boolean).join(', ');
	}

	function formatStorePrice(prices, raw) {
		if (raw === null || typeof raw === 'undefined' || raw === '') {
			return '';
		}
		prices = prices || {};
		var n = parseInt(raw, 10);
		if (isNaN(n)) {
			return String(raw);
		}
		var minor = parseInt(prices.currency_minor_unit, 10);
		if (isNaN(minor)) {
			minor = 2;
		}
		var val = (n / Math.pow(10, minor)).toFixed(minor);
		return String(prices.currency_prefix || '') + val + String(prices.currency_suffix || '');
	}

	function storeAttrMap(product) {
		var attrs = {};
		(product.attributes || []).forEach(function (a) {
			if (!a) {
				return;
			}
			var label = a.name || a.label || a.taxonomy || a.attribute || '';
			if (!label) {
				return;
			}
			// Selected variation option only — never join parent term lists (S, M, L…).
			var val = '';
			if (typeof a.option === 'string' && a.option) {
				val = a.option;
			} else if (typeof a.value === 'string' && a.value) {
				val = a.value;
			} else if (Array.isArray(a.options) && a.options.length === 1) {
				val = String(a.options[0] || '');
			} else if (Array.isArray(a.terms) && a.terms.length === 1) {
				val = (a.terms[0] && (a.terms[0].name || a.terms[0].slug)) || '';
			}
			if (!val) {
				return;
			}
			attrs[String(label)] = String(val);
		});
		return attrs;
	}

	function formatVariationLabel(attrs) {
		attrs = attrs || {};
		return Object.keys(attrs).map(function (label) {
			return label + ': ' + attrs[label];
		}).join(' · ');
	}

	function flattenStoreFields(obj, prefix, out, depth) {
		out = out || {};
		depth = depth || 0;
		if (!obj || typeof obj !== 'object' || depth > 3) {
			return out;
		}
		var skip = {
			add_to_cart: 1,
			extensions: 1,
			_links: 1,
			variations: 1,
			grouped_products: 1
		};
		Object.keys(obj).forEach(function (key) {
			if (skip[key] || key.charAt(0) === '_') {
				return;
			}
			var path = prefix ? prefix + '.' + key : key;
			var val = obj[key];
			if (val === null || typeof val === 'undefined') {
				out[path] = '';
				return;
			}
			if (Array.isArray(val)) {
				if (!val.length) {
					out[path] = '';
					return;
				}
				if (typeof val[0] !== 'object') {
					out[path] = val.join(', ');
					return;
				}
				out[path] = storeNames(val);
				return;
			}
			if (typeof val === 'object') {
				flattenStoreFields(val, path, out, depth + 1);
				return;
			}
			if (typeof val === 'string' && val.indexOf('<') !== -1) {
				out[path] = stripHtmlText(val);
				return;
			}
			out[path] = String(val);
		});
		return out;
	}

	function sampleFromStoreProduct(p) {
		var prices = p.prices || {};
		var attrs = storeAttrMap(p);
		var stock = '';
		if (p.stock_availability && p.stock_availability.text) {
			stock = stripHtmlText(p.stock_availability.text);
		} else if (p.is_on_backorder) {
			stock = 'On backorder';
		} else if (p.is_in_stock) {
			stock = 'In stock';
		} else {
			stock = 'Out of stock';
		}
		var image = '';
		if (p.images && p.images[0] && p.images[0].src) {
			image = p.images[0].src;
		}
		var brand = storeNames(p.brands);
		var ed = getEditor();
		if (!brand) {
			brand = (ed.sample && ed.sample.brand) || '';
		}
		var parentName = p._parent_name || '';
		var title = parentName || p.name || '';
		var tokenMap = flattenStoreFields(p, '', {}, 0);
		tokenMap.post_title = title;
		tokenMap.sku = p.sku || '';
		tokenMap.price = p.price_html || formatStorePrice(prices, prices.price);
		tokenMap.regular_price = formatStorePrice(prices, prices.regular_price);
		tokenMap.sale_price = p.on_sale ? formatStorePrice(prices, prices.sale_price) : '';
		tokenMap.stock = stock;
		tokenMap.stock_qty = (p.low_stock_remaining !== null && typeof p.low_stock_remaining !== 'undefined')
			? String(p.low_stock_remaining)
			: '';
		tokenMap.short_description = stripHtmlText(p.short_description);
		tokenMap.categories = storeNames(p.categories);
		tokenMap.image = image;
		tokenMap.brand = brand;
		Object.keys(attrs).forEach(function (label) {
			tokenMap['attr:' + label] = attrs[label];
		});
		var variation = formatVariationLabel(attrs);
		tokenMap.variation = variation;
		return {
			product_id: p.id,
			preview_parent_id: p._parent_id || p.parent_id || 0,
			post_title: title,
			sku: p.sku || '',
			price: tokenMap.price,
			regular_price: tokenMap.regular_price,
			sale_price: tokenMap.sale_price,
			stock: stock,
			stock_status: p.is_on_backorder ? 'onbackorder' : (p.is_in_stock ? 'instock' : 'outofstock'),
			stock_qty: tokenMap.stock_qty,
			short_description: tokenMap.short_description,
			categories: tokenMap.categories,
			image: image,
			permalink: p.permalink || '',
			brand: brand,
			attrs: attrs,
			variation: variation,
			meta: {},
			tokenMap: tokenMap,
			store: p
		};
	}

	function tokenTableRows(sample) {
		var rows = [];
		var used = {};
		function add(field, token, value) {
			if (used[token]) {
				return;
			}
			used[token] = 1;
			rows.push({ field: field, token: token, value: value || '' });
		}
		add('Title', '[post_title]', sample.post_title);
		add('SKU', '[sku]', sample.sku);
		add('Brand', '[brand]', sample.brand);
		add('Short description', '[short_description]', sample.short_description);
		add('Categories', '[categories]', sample.categories);
		add('Price', '[price]', stripHtmlText(sample.price));
		add('Regular price', '[regular_price]', sample.regular_price);
		add('Sale price', '[sale_price]', sample.sale_price);
		add('Stock status', '[stock]', sample.stock);
		add('Stock qty', '[stock_qty]', sample.stock_qty);
		add('Product image', '[image]', sample.image);
		add('Variation', '[variation]', sample.variation || formatVariationLabel(sample.attrs));
		add('QR', '[qr]', sample.permalink);
		Object.keys(sample.attrs || {}).forEach(function (label) {
			add(label, '[attr:' + label + ']', sample.attrs[label]);
		});
		var extra = sample.tokenMap || {};
		var skip = {
			name: 1, sku: 1, permalink: 1, short_description: 1, description: 1,
			price_html: 1, 'prices.price': 1, 'prices.regular_price': 1, 'prices.sale_price': 1,
			'prices.raw_prices': 1, images: 1, categories: 1, tags: 1, brands: 1, attributes: 1
		};
		Object.keys(extra).sort().forEach(function (path) {
			if (skip[path] || path.indexOf('prices.raw') === 0) {
				return;
			}
			if (path === 'post_title' || path === 'price' || path === 'regular_price' || path === 'sale_price' ||
				path === 'stock' || path === 'stock_qty' || path === 'image' || path === 'brand' || path === 'categories') {
				return;
			}
			if (path.indexOf('attr:') === 0) {
				return;
			}
			// Skip boolean / capability flags — not useful on printed labels.
			if (/^(is_|has_|purchasable|on_sale|sold_individually|backorders|review)/.test(path) ||
				path.indexOf('.is_') !== -1 || path.indexOf('.has_') !== -1) {
				return;
			}
			var label = path.replace(/\./g, ' · ');
			add(label, '[' + path + ']', extra[path]);
		});
		var texts = getEditor().customTexts || {};
		Object.keys(texts).forEach(function (key) {
			var row = texts[key] || {};
			add(row.name || key, '[text:' + key + ']', row.value || '');
		});
		var metas = getEditor().customMetas || {};
		Object.keys(metas).forEach(function (key) {
			var row = metas[key] || {};
			var db = row.key || key;
			add(row.name || db, '[meta:' + db + ']', (sample.meta && sample.meta[db]) || '');
		});
		return rows;
	}

	function renderTokenMap(sample) {
		sample = sample || getEditor().sample || {};
		var $body = $('#wooqr-token-map-body');
		var $status = $('#wooqr-token-map-status');
		var $product = $('#wooqr-token-map-product');
		if ($product.length) {
			var name = sample.post_title || 'Sample product';
			var id = sample.product_id ? String(sample.product_id) : '—';
			var sku = sample.sku ? ' · ' + sample.sku : '';
			$product.text(name + '  ·  #' + id + sku);
		}
		if (!$body.length) {
			return;
		}
		var rows = tokenTableRows(sample);
		$body.empty();
		rows.forEach(function (row) {
			var $tr = $('<tr />');
			$tr.append($('<td />').text(row.field));
			$tr.append($('<td />').append($('<code />').text(row.token)));
			$tr.append($('<td />').text(row.value));
			$body.append($tr);
		});
		if ($status.length) {
			$status.text(rows.length ? (rows.length + ' fields from Store API') : 'No fields');
		}
	}

	function openTokenMapModal() {
		var el = document.getElementById('wqr-modal-tokens');
		if (!el) {
			return;
		}
		el.hidden = false;
		el.classList.add('is-open');
		renderTokenMap(getEditor().sample);
	}

	function storeProductUrl(id) {
		var ed = getEditor();
		var base = String(ed.storeUrl || '/wp-json/wc/store/v1/').replace(/\/?$/, '/');
		return base + 'products/' + id;
	}

	function fetchStoreProduct(id) {
		var ed = getEditor();
		return fetch(storeProductUrl(id), {
			credentials: 'same-origin',
			headers: ed.restNonce ? { 'X-WP-Nonce': ed.restNonce } : {}
		}).then(function (res) {
			if (!res.ok) {
				throw new Error('Store API ' + res.status);
			}
			return res.json();
		}).then(function (p) {
			var variationId = 0;
			if (p && p.type === 'variable' && Array.isArray(p.variations) && p.variations.length) {
				var first = p.variations[0];
				variationId = typeof first === 'object' ? (first.id || first.value) : first;
			}
			if (variationId) {
				return fetch(storeProductUrl(variationId), {
					credentials: 'same-origin',
					headers: ed.restNonce ? { 'X-WP-Nonce': ed.restNonce } : {}
				}).then(function (res) {
					if (!res.ok) {
						return p;
					}
					return res.json().then(function (variation) {
						if (variation && (!variation.categories || !variation.categories.length) && p.categories) {
							variation.categories = p.categories;
						}
						if (variation && (!variation.images || !variation.images.length) && p.images) {
							variation.images = p.images;
						}
						variation._parent_id = p.id;
						variation._parent_name = p.name || '';
						return variation;
					});
				});
			}
			return p;
		});
	}

	function loadPreviewFromStore(id, opts) {
		opts = opts || {};
		var $status = $('#wooqr-token-map-status');
		id = parseInt(id, 10) || 0;
		if (!id) {
			if ($status.length) {
				$status.text('Select a preview product.');
			}
			return;
		}
		if ($status.length) {
			$status.text('Loading product fields…');
		}
		fetchStoreProduct(id).then(function (p) {
			var sample = sampleFromStoreProduct(p);
			var edLocal = getEditor();
			// If Store API didn't give selected variation attrs, fall back to PHP sample.
			if ((!sample.attrs || !Object.keys(sample.attrs).length) && (p.type === 'variable' || p.type === 'variation' || p.parent || p._parent_id)) {
				return $.post(edLocal.ajax || edLocal.ajaxUrl || (window.ajaxurl || ''), {
					action: 'wooqr_label_preview_product',
					nonce: edLocal.nonce,
					product_id: id
				}).then(function (res) {
					if (res && res.success && res.data) {
						var php = res.data;
						sample.attrs = php.attrs || sample.attrs || {};
						sample.variation = php.variation || formatVariationLabel(sample.attrs);
						sample.categories = php.categories || sample.categories;
						sample.image = php.image || sample.image;
						sample.sku = php.sku || sample.sku;
						sample.post_title = php.post_title || sample.post_title;
						if (sample.tokenMap) {
							sample.tokenMap.post_title = sample.post_title;
						}
						sample.price = php.price || sample.price;
						sample.regular_price = php.regular_price || sample.regular_price;
						sample.sale_price = php.sale_price || sample.sale_price;
						sample.stock = php.stock || sample.stock;
						sample.stock_qty = php.stock_qty || sample.stock_qty;
						sample.product_id = php.product_id || sample.product_id;
						sample.meta = php.meta || sample.meta || {};
						Object.keys(sample.attrs).forEach(function (label) {
							sample.tokenMap = sample.tokenMap || {};
							sample.tokenMap['attr:' + label] = sample.attrs[label];
						});
						sample.tokenMap = sample.tokenMap || {};
						sample.tokenMap.variation = sample.variation;
					}
					return sample;
				}).catch(function () {
					return sample;
				});
			}
			return sample;
		}).then(function (sample) {
			getEditor().sample = sample;
			syncAttrChipsFromSample(sample);
			renderTokenMap(sample);
			return hydrateSampleMeta(sample).then(function () {
				if (!opts.silent) {
					refreshPreview();
				}
			});
		}).catch(function () {
			if ($status.length) {
				$status.text('Could not load Store API fields.');
			}
			renderTokenMap(getEditor().sample);
		});
	}

	function syncAttrChipsFromSample(sample) {
		var $row = $('#wooqr-layout-attr-chips');
		if (!$row.length) {
			return;
		}
		var ed = getEditor();
		var attrs = (sample && sample.attrs) || {};
		var labels = Object.keys(attrs);
		// Keep the section label; rebuild chips only.
		$row.children().not('.wooqr-layout-chip-label').remove();

		// Always available: summary of selected variation attributes.
		$row.append(
			$('<span class="wooqr-layout-chip" draggable="true" />')
				.attr('data-field', 'variation')
				.attr('data-token', '[variation]')
				.attr('title', sample && sample.variation ? sample.variation : 'Selected variation attributes')
				.text('Variation')
		);

		labels.forEach(function (label) {
			var field = 'attr:' + label;
			$row.append(
				$('<span class="wooqr-layout-chip" draggable="true" />')
					.attr('data-field', field)
					.attr('data-token', '[' + field + ']')
					.attr('data-attr-label', label)
					.attr('title', attrs[label] || '')
					.text(label)
			);
		});

		// Also keep global store attributes as drag targets when not already listed.
		(ed.attributeChips || []).forEach(function (ac) {
			if (!ac || !ac.label || attrs[ac.label]) {
				return;
			}
			$row.append(
				$('<span class="wooqr-layout-chip" draggable="true" />')
					.attr('data-field', ac.field || ('attr:' + ac.label))
					.attr('data-token', '[' + (ac.field || ('attr:' + ac.label)) + ']')
					.attr('data-attr-label', ac.label)
					.attr('title', 'No value on this preview product')
					.text(ac.label)
			);
		});

		if (!labels.length && !(ed.attributeChips || []).length) {
			$row.append(
				$('<span class="wooqr-layout-chip wooqr-layout-chip--hint" />')
					.attr('title', 'Select a variable product, or create attributes in WooCommerce → Products → Attributes')
					.text('No attributes on this product')
			);
		}
		syncChipUsedStateSafe();
	}

	function syncChipUsedStateSafe() {
		if (typeof window.jQuery === 'undefined') {
			return;
		}
		window.jQuery('.wooqr-layout-chip[data-field]').each(function () {
			var field = window.jQuery(this).attr('data-field');
			if (!field || field === 'sep') {
				window.jQuery(this).removeClass('is-used');
				return;
			}
			var used = window.jQuery('.wooqr-layout-slot-list [data-field="' + field.replace(/"/g, '\\"') + '"]').length > 0;
			window.jQuery(this).toggleClass('is-used', used);
		});
	}

	function collectMetaKeys() {
		var ed = getEditor();
		var keys = {};
		Object.keys(ed.customMetas || {}).forEach(function (k) {
			var row = ed.customMetas[k];
			if (row && row.key) {
				keys[row.key] = 1;
			}
		});
		$('.wooqr-layout-item[data-field^="meta:"], .wooqr-layout-chip[data-field^="meta:"]').each(function () {
			var f = $(this).attr('data-field') || '';
			if (f.indexOf('meta:') === 0) {
				keys[f.slice(5)] = 1;
			}
		});
		return Object.keys(keys);
	}

	function hydrateSampleMeta(sample) {
		var ed = getEditor();
		var keys = collectMetaKeys();
		sample = sample || ed.sample || {};
		if (!keys.length || !sample.product_id) {
			sample.meta = sample.meta || {};
			return $.Deferred().resolve(sample).promise();
		}
		return $.post(ed.ajax || ed.ajaxUrl || (window.ajaxurl || ''), {
			action: 'wooqr_label_preview_meta',
			nonce: ed.nonce,
			product_id: sample.product_id || sample.preview_parent_id || 0,
			keys: JSON.stringify(keys)
		}).then(function (res) {
			if (res && res.success && res.data && res.data.meta) {
				sample.meta = res.data.meta;
				ed.sample = sample;
			}
			return sample;
		}).catch(function () {
			return sample;
		});
	}

	function fieldToken(field, opts) {
		opts = opts || {};
		if (field === 'title') return '[post_title]';
		if (field === 'qr') return '[qr]';
		if (field === 'sep') return '';
		if (field.indexOf('attr:') === 0) return '[' + field + ']';
		if (field.indexOf('text:') === 0) return '[' + field + ']';
		if (field.indexOf('meta:') === 0) return '[' + field + ']';
		return '[' + field + ']';
	}

	function fieldLabel(field, opts) {
		opts = opts || {};
		var labels = {
			title: 'Title',
			price: 'Price',
			regular_price: 'Regular price',
			sale_price: 'Sale price',
			sku: 'SKU',
			stock: 'Stock status',
			stock_qty: 'Stock qty',
			qr: 'QR',
			brand: 'Brand',
			short_description: 'Short description',
			categories: 'Categories',
			image: 'Product image',
			variation: 'Variation',
			sep: '—'
		};
		if (field.indexOf('attr:') === 0) {
			return opts.attrLabel || field.slice(5);
		}
		if (field.indexOf('text:') === 0) {
			return opts.textName || (getEditor().customTexts && getEditor().customTexts[field.slice(5)] && getEditor().customTexts[field.slice(5)].name) || field.slice(5);
		}
		if (field.indexOf('meta:') === 0) {
			var mk = field.slice(5);
			return opts.metaName || (getEditor().customMetas && getEditor().customMetas[mk] && getEditor().customMetas[mk].name) || mk;
		}
		return labels[field] || field;
	}

	function labelEl($root) {
		var el = $root.find('[class*="wooqr-label--"]').get(0);
		return el || $root.find('.wooqr-label').get(0) || $root.get(0);
	}

	function fontFamilyCss(key) {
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
				return 'inherit';
			default:
				if (isGoogleFont(key)) {
					return '"' + key + '", sans-serif';
				}
				return 'inherit';
		}
	}

	function isGoogleFont(key) {
		var google = (window.wooqrLabelFonts && wooqrLabelFonts.google) || {};
		return Object.prototype.hasOwnProperty.call(google, key);
	}

	function ensureGoogleFontLoaded(family) {
		if (!family || !isGoogleFont(family)) {
			return;
		}
		var id = 'wooqr-gf-' + family.replace(/\s+/g, '-').toLowerCase();
		if (document.getElementById(id)) {
			return;
		}
		var link = document.createElement('link');
		link.id = id;
		link.rel = 'stylesheet';
		link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(family).replace(/%20/g, '+') + ':wght@300;400;500;600;700;800&display=swap';
		document.head.appendChild(link);
	}

	function loadFontsFromControls() {
		['title', 'price', 'sku', 'attr', 'custom', 'stock', 'brand'].forEach(function (field) {
			var val = $('#wooqr-f-' + field + '-font').val();
			ensureGoogleFontLoaded(val);
		});
	}

	function readFieldStyle(field, defaults) {
		defaults = defaults || {};
		var colorId = '#wooqr-f-' + field + '-color';
		var colorVal = $(colorId).length ? ($(colorId).val() || defaults.color || '') : (defaults.color || '');
		// Price uses shared #wooqr-f-price-color (not nested under customize).
		if (field === 'price') {
			colorVal = $('#wooqr-f-price-color').val() || defaults.color || '#9b1c1c';
		}
		var leadingDefault = field === 'price' ? 110 : 125;
		return {
			font: $('#wooqr-f-' + field + '-font').val() || 'inherit',
			weight: parseInt($('#wooqr-f-' + field + '-weight').val(), 10) || defaults.weight || 400,
			color: colorVal,
			transform: $('#wooqr-f-' + field + '-transform').val() || 'none',
			tracking: parseInt($('#wooqr-f-' + field + '-tracking').val(), 10) || 0,
			leading: parseInt($('#wooqr-f-' + field + '-leading').val(), 10) || leadingDefault,
			style: $('#wooqr-f-' + field + '-style').val() || 'normal'
		};
	}

	function readPadPx(side) {
		var v = parseInt($('#wooqr-f-label-pad-' + side).val(), 10);
		return isNaN(v) ? 10 : v;
	}

	function readControls() {
		var title = readFieldStyle('title', { weight: 600, color: '#111111' });
		var price = readFieldStyle('price', { weight: 800, color: '#9b1c1c' });
		var sku = readFieldStyle('sku', { weight: 400, color: '#333333' });
		var attr = readFieldStyle('attr', { weight: 400, color: '#333333' });
		var custom = readFieldStyle('custom', { weight: 400, color: '#333333' });
		var stock = readFieldStyle('stock', { weight: 600, color: '#ffffff' });
		var brand = readFieldStyle('brand', { weight: 700, color: '#111111' });
		return {
			qr_size: parseInt($('#wooqr-f-qr-size').val(), 10) || 70,
			price_size: parseInt($('#wooqr-f-price-size').val(), 10) || 28,
			brand_size: parseInt($('#wooqr-f-brand-size').val(), 10) || 11,
			title_size: parseInt($('#wooqr-f-title-size').val(), 10) || 15,
			sku_size: parseInt($('#wooqr-f-sku-size').val(), 10) || 9,
			stock_size: parseInt($('#wooqr-f-stock-size').val(), 10) || 10,
			attr_size: parseInt($('#wooqr-f-attr-size').val(), 10) || 9,
			custom_size: parseInt($('#wooqr-f-custom-size').val(), 10) || 9,
			image_size: parseInt($('#wooqr-f-image-size').val(), 10) || 72,
			label_width: parseInt($('#wooqr-f-label-width').val(), 10) || 420,
			label_height: parseInt($('#wooqr-f-label-height').val(), 10) || 0,
			label_size_unit: $('#wooqr-f-label-size-unit').val() || 'mm',
			label_pad_t: readPadPx('t'),
			label_pad_r: readPadPx('r'),
			label_pad_b: readPadPx('b'),
			label_pad_l: readPadPx('l'),
			border_width: parseInt($('#wooqr-f-border-width').val(), 10) || 0,
			border_color: $('#wooqr-f-border-color').val() || '#555555',
			label_bg: $('#wooqr-f-label-bg').val() || '#ececec',
			qr_bg: $('#wooqr-f-qr-bg').val() || '#ffffff',
			price_color: $('#wooqr-f-price-color').val() || '#9b1c1c',
			stock_bg: $('#wooqr-f-stock-in-bg').val() || $('#wooqr-f-stock-bg').val() || '#2e7d32',
			stock_in_bg: $('#wooqr-f-stock-in-bg').val() || '#2e7d32',
			stock_out_bg: $('#wooqr-f-stock-out-bg').val() || '#c62828',
			title_font: title.font,
			title_weight: title.weight,
			title_color: title.color,
			title_transform: title.transform,
			title_tracking: title.tracking,
			title_leading: title.leading,
			title_style: title.style,
			price_font: price.font,
			price_weight: price.weight,
			price_transform: price.transform,
			price_tracking: price.tracking,
			price_leading: price.leading,
			price_style: price.style,
			sku_font: sku.font,
			sku_weight: sku.weight,
			sku_color: sku.color,
			sku_transform: sku.transform,
			sku_tracking: sku.tracking,
			sku_leading: sku.leading,
			sku_style: sku.style,
			attr_font: attr.font,
			attr_weight: attr.weight,
			attr_color: attr.color,
			attr_transform: attr.transform,
			attr_tracking: attr.tracking,
			attr_leading: attr.leading,
			attr_style: attr.style,
			custom_font: custom.font,
			custom_weight: custom.weight,
			custom_color: custom.color,
			custom_transform: custom.transform,
			custom_tracking: custom.tracking,
			custom_leading: custom.leading,
			custom_style: custom.style,
			stock_font: stock.font,
			stock_weight: stock.weight,
			stock_color: stock.color,
			stock_transform: stock.transform,
			stock_tracking: stock.tracking,
			stock_leading: stock.leading,
			stock_style: stock.style,
			brand_font: brand.font,
			brand_weight: brand.weight,
			brand_color: brand.color,
			brand_transform: brand.transform,
			brand_tracking: brand.tracking,
			brand_leading: brand.leading,
			brand_style: brand.style
		};
	}

	function pxPerUnit(unit) {
		if (unit === 'cm') return 96 / 2.54;
		if (unit === 'in') return 96;
		if (unit === 'px') return 1;
		return 96 / 25.4; // mm
	}

	function pxToDisplay(px, unit) {
		px = parseFloat(px) || 0;
		if (!px) return '';
		var n = px / pxPerUnit(unit);
		if (unit === 'px') return String(Math.round(n));
		if (unit === 'in') return (Math.round(n * 1000) / 1000).toString();
		return (Math.round(n * 100) / 100).toString();
	}

	function displayToPx(val, unit) {
		var n = parseFloat(val);
		if (isNaN(n) || n <= 0) return 0;
		return Math.max(1, Math.round(n * pxPerUnit(unit)));
	}

	function syncLabelSizeFromDisplay() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		var wPx = displayToPx($('#wooqr-f-label-w-display').val(), unit);
		var hPx = displayToPx($('#wooqr-f-label-h-display').val(), unit);
		if (wPx < 80) wPx = 80;
		if (wPx > 1200) wPx = 1200;
		if (hPx > 1200) hPx = 1200;
		$('#wooqr-f-label-width').val(wPx);
		$('#wooqr-f-label-height').val(hPx || 0);
		updateLabelSizeHint(wPx, hPx);
	}

	function syncLabelSizeDisplayFromPx() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		var wPx = parseInt($('#wooqr-f-label-width').val(), 10) || 420;
		var hPx = parseInt($('#wooqr-f-label-height').val(), 10) || 0;
		$('#wooqr-f-label-w-display').val(pxToDisplay(wPx, unit));
		$('#wooqr-f-label-h-display').val(hPx ? pxToDisplay(hPx, unit) : '');
		updateLabelSizeHint(wPx, hPx);
	}

	function updateLabelSizeHint(wPx, hPx) {
		var hTxt = hPx ? hPx + 'px' : 'Auto';
		$('#wooqr-f-label-size-hint').text('Preview size: ' + wPx + 'px × ' + hTxt + ' (CSS px @ 96dpi). Height is the whole label, including empty space under the content. Leave Height empty to fit the content.');
	}

	var PAD_SIDES = ['t', 'r', 'b', 'l'];

	function syncPaddingFromDisplay() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		PAD_SIDES.forEach(function (side) {
			var px = displayToPx($('#wooqr-f-label-pad-' + side + '-display').val(), unit);
			if (px < 0) px = 0;
			if (px > 200) px = 200;
			$('#wooqr-f-label-pad-' + side).val(px);
		});
	}

	function syncPaddingDisplayFromPx() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		PAD_SIDES.forEach(function (side) {
			var px = parseInt($('#wooqr-f-label-pad-' + side).val(), 10) || 0;
			$('#wooqr-f-label-pad-' + side + '-display').val(pxToDisplay(px, unit));
		});
	}

	function displayValToMm(val, unit) {
		var n = parseFloat(val);
		if (isNaN(n)) return 0;
		if (unit === 'cm') return n * 10;
		if (unit === 'in') return n * 25.4;
		if (unit === 'px') return (n * 25.4) / 96;
		return n;
	}

	function syncPresetFromDims() {
		var $sel = $('#wooqr-f-label-size-preset');
		if (!$sel.length) return;
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		var wMm = displayValToMm($('#wooqr-f-label-w-display').val(), unit);
		var hMm = displayValToMm($('#wooqr-f-label-h-display').val(), unit);
		var match = '';
		$sel.find('option[value]').each(function () {
			var val = $(this).attr('value');
			if (!val) return;
			var parts = String(val).split('x');
			var pUnit = $(this).data('unit') || 'mm';
			var pwMm = displayValToMm(parts[0], pUnit);
			var phMm = displayValToMm(parts[1], pUnit);
			if (Math.abs(wMm - pwMm) < 0.6 && Math.abs(hMm - phMm) < 0.6) {
				match = val;
				return false;
			}
		});
		$sel.val(match);
	}

	function syncQrSizeFromDisplay() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		var px = displayToPx($('#wooqr-f-qr-size-display').val(), unit);
		if (px < 24) px = 24;
		if (px > 400) px = 400;
		$('#wooqr-f-qr-size').val(px);
		$('#wooqr-f-qr-size-range').val(px);
	}

	function syncQrSizeDisplayFromPx() {
		var unit = $('#wooqr-f-label-size-unit').val() || 'mm';
		var px = parseInt($('#wooqr-f-qr-size').val(), 10) || 70;
		$('#wooqr-f-qr-size-display').val(pxToDisplay(px, unit));
		$('#wooqr-f-qr-size-range').val(px);
	}

	function updateUnitSuffixes() {
		var labelUnit = $('#wooqr-f-label-size-unit').val() || 'mm';
		$('.wqr-unit-suffix[data-unit-for="label"]').text('(' + labelUnit + ')');
	}

	function bindPxSizeSync(id) {
		var $range = $('#' + id);
		var $num = $('#' + id + '-num');
		if (!$range.length || !$num.length) {
			return;
		}
		function clamp(v) {
			var min = parseInt($range.attr('min'), 10) || 0;
			var max = parseInt($range.attr('max'), 10) || 999;
			if (isNaN(v)) return min;
			return Math.max(min, Math.min(max, v));
		}
		$range.on('input change', function () {
			$num.val($range.val());
		});
		$num.on('input change', function () {
			var v = clamp(parseInt($num.val(), 10));
			$num.val(v);
			$range.val(v);
		});
	}

	function normalizeHex(val) {
		if (!val) return '';
		val = String(val).trim();
		if (val.charAt(0) !== '#') val = '#' + val;
		if (/^#[0-9a-fA-F]{3}$/.test(val)) {
			val = '#' + val.charAt(1) + val.charAt(1) + val.charAt(2) + val.charAt(2) + val.charAt(3) + val.charAt(3);
		}
		return /^#[0-9a-fA-F]{6}$/.test(val) ? val.toUpperCase() : '';
	}

	function syncColorHexFromSwatch(id) {
		var $sw = $('#' + id);
		var $hex = $('#' + id + '-hex');
		if (!$sw.length || !$hex.length) return;
		var hex = normalizeHex($sw.val());
		if (hex) $hex.val(hex);
	}

	function syncColorSwatchFromHex(id) {
		var $sw = $('#' + id);
		var $hex = $('#' + id + '-hex');
		if (!$sw.length || !$hex.length) return;
		var hex = normalizeHex($hex.val());
		if (hex) {
			$hex.val(hex);
			$sw.val(hex);
		}
	}

	function initColorHexSync() {
		[
			'wooqr-layout-header-bg',
			'wooqr-layout-footer-bg',
			'wooqr-f-border-color',
			'wooqr-f-label-bg',
			'wooqr-f-qr-bg',
			'wooqr-f-price-color',
			'wooqr-f-stock-in-bg',
			'wooqr-f-stock-out-bg'
		].forEach(function (id) {
			syncColorHexFromSwatch(id);
			$(document).on('input change', '#' + id, function () {
				syncColorHexFromSwatch(id);
			});
			$(document).on('change blur', '#' + id + '-hex', function () {
				syncColorSwatchFromHex(id);
			});
		});
	}

	function applyZones($root) {
		if ($('#wooqr-layout-enabled').length) {
			return;
		}
		$('.wooqr-zone-toggle').each(function () {
			var zone = $(this).data('zone');
			var on = $(this).is(':checked');
			$root.find('[data-zone="' + zone + '"]').css('display', on ? '' : 'none');
		});
	}

	function applyVars($root) {
		var c = readControls();
		var el = labelEl($root);
		if (!el) {
			return c;
		}
		loadFontsFromControls();
		el.style.setProperty('--wooqr-qr-size', c.qr_size + 'px');
		el.style.setProperty('--wooqr-price-size', c.price_size + 'px');
		el.style.setProperty('--wooqr-brand-size', c.brand_size + 'px');
		el.style.setProperty('--wooqr-title-size', c.title_size + 'px');
		el.style.setProperty('--wooqr-sku-size', c.sku_size + 'px');
		el.style.setProperty('--wooqr-stock-size', (c.stock_size || 10) + 'px');
		el.style.setProperty('--wooqr-attr-size', (c.attr_size || c.sku_size || 9) + 'px');
		el.style.setProperty('--wooqr-custom-size', (c.custom_size || c.attr_size || c.sku_size || 9) + 'px');
		el.style.setProperty('--wooqr-image-size', (c.image_size || 72) + 'px');
		el.style.setProperty('--wooqr-label-width', c.label_width + 'px');
		if (c.label_height > 0) {
			el.style.setProperty('--wooqr-label-height', c.label_height + 'px');
			el.style.height = c.label_height + 'px';
			el.style.minHeight = c.label_height + 'px';
			el.style.maxHeight = c.label_height + 'px';
		} else {
			el.style.setProperty('--wooqr-label-height', 'auto');
			el.style.height = '';
			el.style.minHeight = '';
			el.style.maxHeight = '';
		}
		el.style.width = c.label_width + 'px';
		el.style.setProperty('--wooqr-label-pad-t', c.label_pad_t + 'px');
		el.style.setProperty('--wooqr-label-pad-r', c.label_pad_r + 'px');
		el.style.setProperty('--wooqr-label-pad-b', c.label_pad_b + 'px');
		el.style.setProperty('--wooqr-label-pad-l', c.label_pad_l + 'px');
		el.style.paddingTop = c.label_pad_t + 'px';
		el.style.paddingRight = c.label_pad_r + 'px';
		el.style.paddingBottom = c.label_pad_b + 'px';
		el.style.paddingLeft = c.label_pad_l + 'px';
		el.style.setProperty('--wooqr-border-width', c.border_width + 'px');
		el.style.setProperty('--wooqr-border-color', c.border_color);
		el.style.setProperty('--wooqr-label-bg', c.label_bg);
		el.style.setProperty('--wooqr-qr-bg', c.qr_bg);
		el.style.setProperty('--wooqr-price-color', c.price_color);
		el.style.setProperty('--wooqr-stock-bg', c.stock_in_bg || c.stock_bg);
		el.style.setProperty('--wooqr-stock-in-bg', c.stock_in_bg || '#2e7d32');
		el.style.setProperty('--wooqr-stock-out-bg', c.stock_out_bg || '#c62828');

		el.style.setProperty('--wooqr-title-font', fontFamilyCss(c.title_font));
		el.style.setProperty('--wooqr-title-weight', String(c.title_weight));
		el.style.setProperty('--wooqr-title-color', c.title_color || '#111111');
		el.style.setProperty('--wooqr-title-transform', c.title_transform || 'none');
		el.style.setProperty('--wooqr-title-tracking', (c.title_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-title-leading', ((c.title_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-title-style', c.title_style || 'normal');

		el.style.setProperty('--wooqr-price-font', fontFamilyCss(c.price_font));
		el.style.setProperty('--wooqr-price-weight', String(c.price_weight));
		el.style.setProperty('--wooqr-price-transform', c.price_transform || 'none');
		el.style.setProperty('--wooqr-price-tracking', (c.price_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-price-leading', ((c.price_leading || 110) / 100).toFixed(2));
		el.style.setProperty('--wooqr-price-style', c.price_style || 'normal');

		el.style.setProperty('--wooqr-sku-font', fontFamilyCss(c.sku_font));
		el.style.setProperty('--wooqr-sku-weight', String(c.sku_weight));
		el.style.setProperty('--wooqr-sku-color', c.sku_color || '#333333');
		el.style.setProperty('--wooqr-sku-transform', c.sku_transform || 'none');
		el.style.setProperty('--wooqr-sku-tracking', (c.sku_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-sku-leading', ((c.sku_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-sku-style', c.sku_style || 'normal');

		el.style.setProperty('--wooqr-attr-font', fontFamilyCss(c.attr_font));
		el.style.setProperty('--wooqr-attr-weight', String(c.attr_weight));
		el.style.setProperty('--wooqr-attr-color', c.attr_color || '#333333');
		el.style.setProperty('--wooqr-attr-transform', c.attr_transform || 'none');
		el.style.setProperty('--wooqr-attr-tracking', (c.attr_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-attr-leading', ((c.attr_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-attr-style', c.attr_style || 'normal');

		el.style.setProperty('--wooqr-custom-font', fontFamilyCss(c.custom_font));
		el.style.setProperty('--wooqr-custom-weight', String(c.custom_weight));
		el.style.setProperty('--wooqr-custom-color', c.custom_color || '#333333');
		el.style.setProperty('--wooqr-custom-transform', c.custom_transform || 'none');
		el.style.setProperty('--wooqr-custom-tracking', (c.custom_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-custom-leading', ((c.custom_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-custom-style', c.custom_style || 'normal');

		el.style.setProperty('--wooqr-stock-font', fontFamilyCss(c.stock_font));
		el.style.setProperty('--wooqr-stock-weight', String(c.stock_weight));
		el.style.setProperty('--wooqr-stock-color', c.stock_color || '#ffffff');
		el.style.setProperty('--wooqr-stock-transform', c.stock_transform || 'none');
		el.style.setProperty('--wooqr-stock-tracking', (c.stock_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-stock-leading', ((c.stock_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-stock-style', c.stock_style || 'normal');

		el.style.setProperty('--wooqr-brand-font', fontFamilyCss(c.brand_font));
		el.style.setProperty('--wooqr-brand-weight', String(c.brand_weight));
		el.style.setProperty('--wooqr-brand-color', c.brand_color || '#111111');
		el.style.setProperty('--wooqr-brand-transform', c.brand_transform || 'none');
		el.style.setProperty('--wooqr-brand-tracking', (c.brand_tracking || 0) + 'px');
		el.style.setProperty('--wooqr-brand-leading', ((c.brand_leading || 125) / 100).toFixed(2));
		el.style.setProperty('--wooqr-brand-style', c.brand_style || 'normal');

		$root.find('.iqr-image').css('background-color', c.qr_bg);
		el.style.backgroundColor = c.label_bg;
		$root.find('.stock, [data-zone="stock"]').css('color', c.stock_color || '#ffffff');
		applyStockStatusAttrs($root, (getEditor().sample && getEditor().sample.stock_status) || 'instock');
		return c;
	}

	function normalizeStockStatus(status, text) {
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

	function applyStockStatusAttrs($root, status) {
		$root.find('.stock, [data-zone="stock"]').each(function () {
			var st = normalizeStockStatus(status, $(this).text());
			$(this).attr('data-stock', st);
			// Clear inline bg so CSS vars / data-stock rules win.
			$(this).css('background-color', '');
		});
	}

	function getTemplateHtml() {
		var $ta = $('#wooqr-label-code');
		if (!$ta.length) {
			return '';
		}
		if (window.wp && wp.codeEditor && $ta.data('codeEditor')) {
			try {
				var ed = $ta.data('codeEditor');
				if (ed && ed.codemirror) {
					return ed.codemirror.getValue();
				}
			} catch (e) { /* fall through */ }
		}
		var cm = $ta.next('.CodeMirror');
		if (cm.length && cm.get(0).CodeMirror) {
			return cm.get(0).CodeMirror.getValue();
		}
		return $ta.val() || '';
	}

	function setTemplateHtml(html) {
		var $ta = $('#wooqr-label-code');
		$ta.val(html);
		var cm = $ta.next('.CodeMirror');
		if (cm.length && cm.get(0).CodeMirror) {
			cm.get(0).CodeMirror.setValue(html);
		}
	}

	function renderQr($root, qrSize) {
		var ed = getEditor();
		var $slot = $root.find('.iqr-image').first();
		if (!$slot.length) {
			return;
		}

		if (ed.qrDesigns && window.wooqr) {
			wooqr.qr_designs = ed.qrDesigns;
		}

		var text = String(
			$root.attr('data-permalink') ||
			($root.data('permalink')) ||
			(ed.sample && ed.sample.permalink) ||
			window.location.href
		);
		var size = Math.max(48, parseInt(qrSize, 10) || 70);
		var designId = $('#wqr-edit-qr-design').val() || ed.qrDesignId || '';
		var qrBg = $('#wooqr-f-qr-bg').val() || '';
		if (qrBg) {
			$slot.attr('data-wooqr-bg', qrBg);
		}

		if (window.WooQRRender && typeof WooQRRender.renderInto === 'function') {
			WooQRRender.renderInto($slot.get(0), text, size, designId);
			return;
		}

		if (typeof kjua !== 'function') {
			return;
		}
		$slot.empty();

		var opts = $.extend(true, {}, (window.wooqr && wooqr.qr_options) || {});
		opts.render = opts.render || 'image';
		opts.size = size;
		opts.text = text;

		if (opts.image && typeof opts.image === 'string' && opts.image.length) {
			var img = new Image();
			img.crossOrigin = 'Anonymous';
			img.src = opts.image;
			opts.image = img;
		} else if (!opts.image || opts.mode === 'plain') {
			opts.image = undefined;
		}

		try {
			var node = kjua(opts);
			if (node) {
				node.style.width = opts.size + 'px';
				node.style.height = opts.size + 'px';
				node.setAttribute('width', opts.size);
				node.setAttribute('height', opts.size);
				$slot.append(node);
			}
		} catch (e) {
			console.warn('wooqr label qr', e);
		}
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function fieldMarkup(item) {
		var field = item.field;
		var dir = item.dir === 'row' ? 'row' : 'stack';
		var full = item.full ? ' is-full' : '';
		var wrapOpen = '<div class="wooqr-ld-item wooqr-ld-item--' + escapeHtml(String(field).replace(/[^a-z0-9_-]/gi, '-')) + ' wooqr-ld-dir-' + dir + full + '" data-field="' + escapeHtml(field) + '">';
		var wrapClose = '</div>';
		var inner = '';
		var token;

		switch (field) {
			case 'title':
				inner = '<div class="title" data-zone="title">[post_title]</div>';
				break;
			case 'price':
				inner = '<div class="price" data-zone="price">[price]</div>';
				break;
			case 'regular_price':
				inner = '<div class="price price--regular" data-zone="regular_price">[regular_price]</div>';
				break;
			case 'sale_price':
				inner = '<div class="price price--sale" data-zone="sale_price">[sale_price]</div>';
				break;
			case 'sku':
				inner = '<div class="sku" data-zone="sku">[sku]</div>';
				break;
			case 'stock':
				inner = '<div class="stock" data-zone="stock">[stock]</div>';
				break;
			case 'stock_qty':
				inner = '<div class="stock-qty" data-zone="stock_qty">[stock_qty]</div>';
				break;
			case 'brand':
				inner = '<div class="brand" data-zone="brand">[brand]</div>';
				break;
			case 'short_description':
				inner = '<div class="short-desc" data-zone="short_description">[short_description]</div>';
				break;
			case 'categories':
				inner = '<div class="categories" data-zone="categories">[categories]</div>';
				break;
			case 'variation':
				inner = '<div class="variation" data-zone="variation">[variation]</div>';
				break;
			case 'image':
				inner = '<div class="wooqr-ld-image" data-zone="image"><img class="wooqr-ld-image__img" src="[image]" alt="" /></div>';
				break;
			case 'qr':
				inner = '<div class="qr-wrap" data-zone="qr"><div class="iqr-image"></div></div>';
				break;
			case 'sep':
				(function () {
					var gap = Math.max(2, parseInt(item.sepGap, 10) || 12);
					var line = item.sepLine ? '1' : '0';
					var color = item.sepColor ? String(item.sepColor) : '';
					var style = '--wooqr-sep-gap:' + gap + 'px';
					if (color) {
						style += ';--wooqr-sep-color:' + color;
					}
					inner = '<div class="wooqr-ld-sep" style="' + style + '" data-line="' + line + '" aria-hidden="true"></div>';
				})();
				break;
			default:
				if (field.indexOf('attr:') === 0) {
					token = '[' + field + ']';
					inner = '<div class="attr" data-zone="attr" data-attr="' + escapeHtml(field.slice(5)) + '">' + escapeHtml(token) + '</div>';
				} else if (field.indexOf('text:') === 0) {
					token = '[' + field + ']';
					inner = '<div class="custom-text" data-zone="text" data-text-key="' + escapeHtml(field.slice(5)) + '">' + escapeHtml(token) + '</div>';
				} else if (field.indexOf('meta:') === 0) {
					token = '[' + field + ']';
					inner = '<div class="custom-meta" data-zone="meta" data-meta-key="' + escapeHtml(field.slice(5)) + '">' + escapeHtml(token) + '</div>';
				} else {
					inner = '';
				}
		}
		return wrapOpen + inner + wrapClose;
	}

	function groupBandItems(items) {
		var groups = [];
		var cur = null;
		(items || []).forEach(function (it) {
			if (!it || !it.field) {
				return;
			}
			if (it.field === 'sep') {
				cur = null;
				groups.push([it]);
				return;
			}
			if (!cur) {
				cur = [];
				groups.push(cur);
			}
			cur.push(it);
		});
		return groups;
	}

	function slotMarkup(items, band) {
		var list = items || [];
		if (!list.length) {
			return '';
		}
		var groups = [];
		var hasExplicitRow = list.some(function (it) {
			return it && typeof it.row === 'number';
		});
		if (hasExplicitRow) {
			var byRow = {};
			var order = [];
			list.forEach(function (it) {
				var r = typeof it.row === 'number' ? it.row : 0;
				if (!byRow[r]) {
					byRow[r] = [];
					order.push(r);
				}
				byRow[r].push(it);
			});
			order.sort(function (a, b) { return a - b; });
			order.forEach(function (r) {
				groups.push(byRow[r]);
			});
		} else if (band) {
			groups = groupBandItems(list);
		} else {
			var cur = null;
			list.forEach(function (it) {
				if (it && it.dir === 'row' && cur && cur._rowGroup) {
					cur.push(it);
				} else if (it && it.dir === 'row') {
					cur = [it];
					cur._rowGroup = true;
					groups.push(cur);
				} else {
					cur = [it];
					groups.push(cur);
				}
			});
		}
		return groups.map(function (group) {
			var inner = group.map(fieldMarkup).join('');
			var solo = group.length < 2 ? ' wooqr-ld-row--solo' : '';
			return '<div class="wooqr-ld-row' + solo + '">' + inner + '</div>';
		}).join('');
	}

	function alignAttrs(slotAlign, defaults) {
		defaults = defaults || {};
		var v = (slotAlign && slotAlign.v) || defaults.v || 'top';
		var h = (slotAlign && slotAlign.h) || defaults.h || 'left';
		if (['top', 'center', 'bottom'].indexOf(v) === -1) {
			v = 'top';
		}
		if (['left', 'center', 'right', 'between'].indexOf(h) === -1) {
			h = 'left';
		}
		return ' data-v="' + v + '" data-h="' + h + '"';
	}

	function buildHtmlFromLayout(layout) {
		if (!layout || !layout.enabled) {
			return null;
		}
		var vertical = !!layout.vertical;
		var leftPct = vertical ? 100 : Math.max(25, Math.min(75, parseInt(layout.leftPct, 10) || 45));
		var hdrH = Math.max(0, parseInt(layout.hdrH, 10) || 36);
		var ftrH = Math.max(0, parseInt(layout.ftrH, 10) || 32);
		var align = layout.align || {};
		var headerBg = layout.headerBg || 'transparent';
		var footerBg = layout.footerBg || 'transparent';
		var leftItems = (layout.left || []).slice();
		var rightItems = (layout.right || []).slice();
		if (vertical && rightItems.length) {
			leftItems = leftItems.concat(rightItems);
			rightItems = [];
		}
		var style = [
			'--wooqr-ld-left:' + leftPct + '%',
			'--wooqr-ld-hdr-h:' + hdrH + 'px',
			'--wooqr-ld-ftr-h:' + ftrH + 'px',
			'--wooqr-ld-hdr-bg:' + headerBg,
			'--wooqr-ld-ftr-bg:' + footerBg
		].join(';');
		var cls = 'wooqr-label wooqr-label--layout' + (vertical ? ' wooqr-label--layout-vertical' : '');
		var hole = layout.punchHole ? '<div class="wooqr-ld-hole" aria-hidden="true"></div>' : '';
		var midAlign = vertical
			? alignAttrs(align.left, { v: 'top', h: 'center' })
			: '';

		var mid = '<div class="wooqr-ld-mid">'
			+ '<div class="wooqr-ld-left"' + alignAttrs(align.left, { v: 'top', h: vertical ? 'center' : 'left' }) + '>' + slotMarkup(leftItems) + '</div>';
		if (!vertical) {
			mid += '<div class="wooqr-ld-right"' + alignAttrs(align.right, { v: 'top', h: 'right' }) + '>' + slotMarkup(rightItems) + '</div>';
		}
		mid += '</div>';

		return ''
			+ '<div class="' + cls + '" style="' + style + '"' + midAlign + '>'
			+ hole
			+ ((layout.header && layout.header.length)
				? '<div class="wooqr-ld-header"' + alignAttrs(align.header, { h: vertical ? 'center' : 'left' }) + '>' + slotMarkup(layout.header, true) + '</div>'
				: '')
			+ mid
			+ ((layout.footer && layout.footer.length)
				? '<div class="wooqr-ld-footer"' + alignAttrs(align.footer, { h: vertical ? 'center' : 'left' }) + '>' + slotMarkup(layout.footer, true) + '</div>'
				: '')
			+ '</div>';
	}

	function readLayoutJson() {
		try {
			return JSON.parse($('#wooqr-layout-json').val() || 'null');
		} catch (e) {
			return null;
		}
	}

	function layoutPlacedKinds() {
		var kinds = {};
		$('.wooqr-layout-slot-list .wooqr-layout-item').each(function () {
			var f = $(this).attr('data-field') || '';
			if (!f) {
				return;
			}
			if (f.indexOf('text:') === 0) {
				kinds.text = 1;
			} else if (f.indexOf('attr:') === 0) {
				kinds.attr = 1;
			} else if (f === 'regular_price' || f === 'sale_price') {
				kinds.price = 1;
			} else if (f === 'stock_qty') {
				kinds.attr = 1;
			} else {
				kinds[f] = 1;
			}
		});
		return kinds;
	}

	function syncStylingVisibility() {
		var kinds = layoutPlacedKinds();
		$('.wooqr-field-acc--zone').each(function () {
			var list = ($(this).attr('data-layout-fields') || '').split(/\s+/).filter(Boolean);
			var show = !list.length;
			var i;
			for (i = 0; i < list.length; i++) {
				if (kinds[list[i]]) {
					show = true;
					break;
				}
			}
			$(this).toggleClass('is-hidden-for-layout', !show);
		});
	}

	function layoutIsEnabled() {
		return $('#wooqr-layout-enabled').length && $('#wooqr-layout-enabled').is(':checked');
	}

	function syncLayoutPausedBanner() {
		// Layout stays editable while Advanced HTML is active; no yellow chrome.
		$('.wooqr-layout-designer').removeClass('is-paused');
	}

	function syncAdvancedHtmlMode() {
		var driven = layoutIsEnabled();
		var $card = $('.wooqr-label-advanced-card');
		$card.toggleClass('is-layout-driven', driven);
		$('#wooqr-advanced-layout-note').prop('hidden', !driven);
		$('#wooqr-advanced-html-editor').prop('hidden', driven);
		$('#wooqr-advanced-html-hint').text(
			driven
				? 'This label is built from Layout. Hand-edited HTML stays hidden until you choose to edit it.'
				: 'This HTML is the label. Resume layout to go back to the visual designer.'
		);
		if (!driven) {
			refreshCodeMirror();
		}
	}

	function refreshPreview() {
		var ed = getEditor();
		var layout = readLayoutJson();
		var html;

		if (layoutIsEnabled() && layout) {
			html = buildHtmlFromLayout(layout);
			if (html) {
				setTemplateHtml(html);
			}
		} else {
			html = getTemplateHtml();
		}

		var filled = fillPlaceholders(html || getTemplateHtml(), ed.sample || {});
		var $root = $('#wooqr-label-builder');
		$root.html(filled);
		// Drop whitespace-only header/footer bands from older saved HTML.
		$root.find('.wooqr-ld-header, .wooqr-ld-footer').each(function () {
			var text = ($(this).text() || '').replace(/\s+/g, '');
			if (!text && !$(this).find('.iqr-image, img, canvas, svg').length) {
				$(this).remove();
			}
		});
		// Hide empty product images / sale price nodes.
		$root.find('.wooqr-ld-image__img').each(function () {
			var src = $(this).attr('src') || '';
			if (!src || src.indexOf('[image]') !== -1) {
				$(this).closest('.wooqr-ld-image').hide();
			}
		});
		$root.find('[data-zone="sale_price"]').each(function () {
			if (!($.trim($(this).text()) || '')) {
				$(this).closest('.wooqr-ld-item').hide();
			}
		});
		$root.find('[data-zone="categories"]').each(function () {
			if (!($.trim($(this).text()) || '')) {
				$(this).closest('.wooqr-ld-item').hide();
			}
		});
		$root.find('[data-zone="variation"]').each(function () {
			if (!($.trim($(this).text()) || '')) {
				$(this).closest('.wooqr-ld-item').hide();
			}
		});
		var c = applyVars($root);
		applyZones($root);
		renderQr($root, c.qr_size);
		syncAdvancedHtmlMode();
		$(document).trigger('wooqr-label-preview-resize');
	}

	function collectMeta() {
		var ed = getEditor();
		var c = readControls();
		return {
			name: ($('#wqr-edit-label-name').val() || ed.name || 'Label'),
			slug: ed.slug || 'label',
			vars: c,
			zones: (function () {
				var kinds = layoutPlacedKinds();
				return {
					brand: kinds.brand ? 1 : 0,
					title: kinds.title ? 1 : 0,
					price: kinds.price ? 1 : 0,
					sku: kinds.sku ? 1 : 0,
					stock: kinds.stock ? 1 : 0,
					qr: kinds.qr ? 1 : 0
				};
			})(),
			layout: readLayoutJson(),
			qr_design_id: $('#wqr-edit-qr-design').val() || '',
			custom_texts: ensurePlainMap(ed.customTexts),
			custom_metas: ensurePlainMap(ed.customMetas)
		};
	}

	function initTabs() {
		// Tabs are handled by wooqr-label-design-ui.js (.wqr-tab).
		$(document).on('wooqr-label-refresh-codemirror', refreshCodeMirror);
	}

	function initCodeEditor() {
		var $ta = $('#wooqr-label-code');
		if (!$ta.length || !window.wp || !wp.codeEditor) {
			return;
		}
		if ($ta.data('codeEditor')) {
			return;
		}
		var settings = (typeof cm_settings !== 'undefined' && cm_settings.codeEditor)
			? $.extend(true, {}, cm_settings.codeEditor)
			: { type: 'text/html' };
		settings.codemirror = settings.codemirror || {};
		settings.codemirror.lint = false;
		settings.codemirror.gutters = [];
		settings.codemirror.lineNumbers = true;
		settings.codemirror.lineWrapping = true;
		try {
			var ed = wp.codeEditor.initialize($ta[0], settings);
			$ta.data('codeEditor', ed);
		} catch (e) {
			console.warn('wooqr code editor', e);
		}
	}

	function refreshCodeMirror() {
		var $ta = $('#wooqr-label-code');
		var ed = $ta.data('codeEditor');
		if (ed && ed.codemirror) {
			setTimeout(function () {
				ed.codemirror.refresh();
			}, 50);
		}
	}

	function initLayoutDesigner() {
		var $section = $('.wooqr-layout-designer');
		if (!$section.length) {
			return;
		}

		var selected = null;
		var selectedField = null;
		var dragPayload = null;
		var lastLeftPct = 45;
		var ed = getEditor();
		ed.customTexts = ensurePlainMap(ed.customTexts);
		ed.customMetas = ensurePlainMap(ed.customMetas);
		if (!ed.customTexts || typeof ed.customTexts !== 'object') {
			ed.customTexts = {};
		}
		if (!ed.customMetas || typeof ed.customMetas !== 'object') {
			ed.customMetas = {};
		}

		function syncChipUsedState() {
			$('.wooqr-layout-chip[data-field]').each(function () {
				var field = $(this).attr('data-field');
				if (!field || field === 'sep') {
					$(this).removeClass('is-used');
					return;
				}
				var used = $('.wooqr-layout-slot-list [data-field="' + field.replace(/"/g, '\\"') + '"]').length > 0;
				$(this).toggleClass('is-used', used);
			});
		}

		function serializeItem($el) {
			var field = $el.attr('data-field') || $el.data('field');
			var row = {
				field: field,
				dir: $el.attr('data-dir') || $el.data('dir') || 'stack',
				full: ($el.attr('data-full') === '1' || $el.data('full') === 1 || $el.data('full') === '1') ? 1 : 0
			};
			if (field === 'sep') {
				row.sepGap = parseInt($el.attr('data-sep-gap'), 10) || 12;
				row.sepLine = $el.attr('data-sep-line') === '1' ? 1 : 0;
				if ($el.attr('data-sep-color')) {
					row.sepColor = $el.attr('data-sep-color');
				}
			}
			if (field && field.indexOf('text:') === 0) {
				row.textKey = field.slice(5);
				row.textName = $el.attr('data-text-name') || fieldLabel(field, {});
			}
			if (field && field.indexOf('meta:') === 0) {
				row.metaKey = field.slice(5);
				row.metaName = $el.attr('data-meta-name') || fieldLabel(field, {});
			}
			if (field && field.indexOf('attr:') === 0) {
				row.attrLabel = $el.attr('data-attr-label') || field.slice(5);
			}
			return row;
		}

		function serializeSlot(slot) {
			var $list = $('[data-slot="' + slot + '"] .wooqr-layout-slot-list');
			if (!$list.length) {
				return [];
			}
			if ($list.hasClass('wooqr-layout-slot-list--rows') || $list.children('.wooqr-layout-row').length) {
				var out = [];
				$list.children('.wooqr-layout-row').each(function (rowIndex) {
					var $row = $(this);
					var count = $row.children('.wooqr-layout-item').length;
					$row.children('.wooqr-layout-item').each(function () {
						var item = serializeItem($(this));
						item.row = rowIndex;
						item.dir = count > 1 ? 'row' : (item.dir || 'stack');
						out.push(item);
					});
				});
				return out;
			}
			return $list.children('.wooqr-layout-item').map(function () {
				return serializeItem($(this));
			}).get();
		}

		function clearRowDropMarks() {
			$('.wooqr-layout-row').removeClass('is-dragging is-dragover is-drop-before is-drop-after');
		}

		function rowDropBefore($row, nativeEvent) {
			var rect = $row.get(0).getBoundingClientRect();
			return (nativeEvent.clientY - rect.top) < rect.height / 2;
		}

		function markRowDrop($row, before) {
			$('.wooqr-layout-row').removeClass('is-drop-before is-drop-after is-dragover');
			$row.addClass(before ? 'is-drop-before' : 'is-drop-after');
		}

		function moveRow($row, $targetRow, before) {
			if (!$row || !$row.length || !$targetRow || !$targetRow.length) {
				return false;
			}
			if ($row.get(0) === $targetRow.get(0)) {
				return false;
			}
			var $list = $row.closest('.wooqr-layout-slot-list');
			if (!$list.length || $list.get(0) !== $targetRow.closest('.wooqr-layout-slot-list').get(0)) {
				return false;
			}
			if (before) {
				$targetRow.before($row);
			} else {
				$targetRow.after($row);
			}
			refreshLayoutJson({ resumeLayout: true });
			return true;
		}

		function makeRow() {
			var $row = $('<div class="wooqr-layout-row" />');
			var $handle = $('<button type="button" class="wooqr-layout-row__handle" draggable="true" />')
				.attr('aria-label', 'Drag to reorder row')
				.attr('title', 'Drag to reorder row');
			$row.append($handle);
			$row.append(
				$('<button type="button" class="wooqr-layout-row__remove" />')
					.attr('aria-label', 'Remove row')
					.attr('title', 'Remove row')
					.text('×')
			);
			$handle.on('dragstart', function (e) {
				e.stopPropagation();
				var row = $row.get(0);
				dragPayload = { type: 'row', el: row };
				e.originalEvent.dataTransfer.setData('text/plain', 'row');
				e.originalEvent.dataTransfer.effectAllowed = 'move';
				if (e.originalEvent.dataTransfer.setDragImage) {
					e.originalEvent.dataTransfer.setDragImage(row, 18, 14);
				}
				$row.addClass('is-dragging');
			});
			$handle.on('dragend', function () {
				dragPayload = null;
				clearRowDropMarks();
				$('.wooqr-layout-item').removeClass('is-drop-before is-drop-after');
				$('.wooqr-layout-zone').removeClass('is-dragover');
			});
			$row.on('dragover', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (dragPayload && dragPayload.type === 'row') {
					markRowDrop($(this), rowDropBefore($(this), e.originalEvent));
					return;
				}
				$(this).addClass('is-dragover');
			});
			$row.on('dragleave', function (e) {
				if (!$.contains(this, e.relatedTarget)) {
					$(this).removeClass('is-dragover is-drop-before is-drop-after');
				}
			});
			$row.on('drop', function (e) {
				e.preventDefault();
				e.stopPropagation();
				$(this).removeClass('is-dragover is-drop-before is-drop-after');
				if (dragPayload && dragPayload.type === 'row' && dragPayload.el) {
					moveRow($(dragPayload.el), $(this), rowDropBefore($(this), e.originalEvent));
					return;
				}
				var $targetItem = $(e.target).closest('.wooqr-layout-item');
				var before = false;
				if ($targetItem.length) {
					var rect = $targetItem.get(0).getBoundingClientRect();
					before = (e.originalEvent.clientX - rect.left) < rect.width / 2;
				}
				var slot = $(this).closest('[data-slot]').data('slot');
				handleDrop(slot, $targetItem.length ? $targetItem : null, before, e.originalEvent, $(this));
			});
			return $row;
		}

		function ensureMinRows($list, minRows) {
			minRows = minRows || 1;
			if (!$list.hasClass('wooqr-layout-slot-list--rows')) {
				return;
			}
			while ($list.children('.wooqr-layout-row').length < minRows) {
				$list.append(makeRow());
			}
		}

		function hydrateItemsIntoList($list, items) {
			$list.empty();
			items = items || [];
			if (!$list.hasClass('wooqr-layout-slot-list--rows')) {
				items.forEach(function (it) {
					if (!it || !it.field) {
						return;
					}
					$list.append(makeItem(it.field, {
						dir: it.dir,
						full: !!it.full,
						sepGap: it.sepGap,
						sepLine: it.sepLine,
						sepColor: it.sepColor,
						sepStyle: it.sepStyle,
						textName: it.textName,
						metaName: it.metaName,
						attrLabel: it.attrLabel || (it.field.indexOf('attr:') === 0 ? it.field.slice(5) : '')
					}));
				});
				return;
			}
			var buckets = [];
			var hasExplicitRow = items.some(function (it) {
				return it && typeof it.row === 'number';
			});
			if (hasExplicitRow) {
				var byRow = {};
				var order = [];
				items.forEach(function (it) {
					if (!it || !it.field) {
						return;
					}
					var r = typeof it.row === 'number' ? it.row : 0;
					if (!byRow[r]) {
						byRow[r] = [];
						order.push(r);
					}
					byRow[r].push(it);
				});
				order.sort(function (a, b) { return a - b; });
				order.forEach(function (r) {
					buckets.push(byRow[r]);
				});
			} else {
				var cur = null;
				items.forEach(function (it) {
					if (!it || !it.field) {
						return;
					}
					if (it.dir === 'row' && cur && cur._shared) {
						cur.push(it);
					} else if (it.dir === 'row') {
						cur = [it];
						cur._shared = true;
						buckets.push(cur);
					} else {
						cur = [it];
						buckets.push(cur);
					}
				});
			}
			if (!buckets.length) {
				ensureMinRows($list, 1);
				return;
			}
			var band = $list.closest('[data-slot="header"], [data-slot="footer"]').length > 0;
			if (band && !hasExplicitRow) {
				buckets = groupBandItems(items);
			}
			buckets.forEach(function (group) {
				var $row = makeRow();
				group.forEach(function (it) {
					$row.append(makeItem(it.field, {
						dir: group.length > 1 ? 'row' : (it.dir || 'stack'),
						full: !!it.full,
						sepGap: it.sepGap,
						sepLine: it.sepLine,
						sepColor: it.sepColor,
						sepStyle: it.sepStyle,
						textName: it.textName,
						metaName: it.metaName,
						attrLabel: it.attrLabel || (it.field.indexOf('attr:') === 0 ? it.field.slice(5) : '')
					}));
				});
				$list.append($row);
			});
			ensureMinRows($list, 1);
		}

		function syncAlignMenuUi($menu, value) {
			if (!$menu || !$menu.length) {
				return;
			}
			var axis = $menu.data('axis') || 'h';
			if (!value) {
				value = axis === 'v' ? 'top' : 'left';
			}
			$menu.find('.wqr-align-option').removeClass('is-active')
				.filter('[data-value="' + value + '"]').addClass('is-active');
			var $activeIcon = $menu.find('.wqr-align-option.is-active .wqr-icon').first();
			var $trigger = $menu.find('.wqr-align-trigger');
			if ($activeIcon.length && $trigger.length) {
				$trigger.find('.wqr-icon').replaceWith($activeIcon.clone());
			}
		}

		function syncAllAlignMenus() {
			$('.wqr-align-menu').each(function () {
				var $menu = $(this);
				var slot = $menu.data('align-slot');
				var axis = $menu.data('axis') || 'h';
				var sel = axis === 'v' ? '.wooqr-zone-align-v' : '.wooqr-zone-align-h';
				var val = $menu.find(sel).val();
				syncAlignMenuUi($menu, val);
			});
		}

		function initAlignMenus() {
			// Header and footer tools sit inside <summary> and stop click bubbling,
			// so these handlers bind on the controls themselves.
			$('.wqr-align-trigger').on('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var $menu = $(this).closest('.wqr-align-menu');
				var $pop = $menu.find('.wqr-align-popover');
				var open = !$pop.prop('hidden');
				$('.wqr-align-popover').prop('hidden', true);
				$('.wqr-align-trigger').attr('aria-expanded', 'false');
				if (!open) {
					$pop.prop('hidden', false);
					$(this).attr('aria-expanded', 'true');
				}
			});
			$('.wqr-align-option').on('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var $btn = $(this);
				var $menu = $btn.closest('.wqr-align-menu');
				var val = $btn.data('value');
				var axis = $menu.data('axis') || 'h';
				var sel = axis === 'v' ? '.wooqr-zone-align-v' : '.wooqr-zone-align-h';
				$menu.find(sel).val(val).trigger('change');
				syncAlignMenuUi($menu, val);
				$menu.find('.wqr-align-popover').prop('hidden', true);
				$menu.find('.wqr-align-trigger').attr('aria-expanded', 'false');
			});
			$(document).on('click', function () {
				$('.wqr-align-popover').prop('hidden', true);
				$('.wqr-align-trigger').attr('aria-expanded', 'false');
			});
		}

		function clampLeftPct(pct) {
			var n = Math.round(parseFloat(pct));
			if (!isFinite(n) || n <= 0) {
				n = lastLeftPct || 45;
			}
			return Math.max(25, Math.min(75, n));
		}

		function syncLeftPctSlider(pct) {
			pct = clampLeftPct(pct);
			$('#wooqr-layout-left-pct').val(pct);
			$('.wooqr-layout-panel--content .wooqr-layout-panel__hint').text(
				'Left ' + pct + '% · drag the handle to resize columns'
			);
		}

		// The edit view starts hidden, so column widths cannot be measured on load.
		// Keep the saved split instead of falling back to 45%.
		function readLeftPct() {
			if ($('#wooqr-layout-vertical').is(':checked')) {
				return 100;
			}
			var leftEl = document.getElementById('wooqr-layout-left');
			var stylePct = leftEl ? parseFloat(leftEl.style.width) : NaN;
			if (isFinite(stylePct) && stylePct > 0 && stylePct < 100) {
				return clampLeftPct(stylePct);
			}
			var mid = document.getElementById('wooqr-layout-mid');
			var midW = mid ? mid.getBoundingClientRect().width : 0;
			if (leftEl && midW) {
				return clampLeftPct((leftEl.getBoundingClientRect().width / midW) * 100);
			}
			return clampLeftPct(lastLeftPct);
		}

		function applyLeftPct(pct) {
			pct = clampLeftPct(pct);
			lastLeftPct = pct;
			if (!$('#wooqr-layout-vertical').is(':checked')) {
				$('#wooqr-layout-left').css('width', pct + '%');
			}
			syncLeftPctSlider(pct);
			var split = document.getElementById('wooqr-layout-splitter');
			if (split) {
				split.setAttribute('aria-valuemin', '25');
				split.setAttribute('aria-valuemax', '75');
				split.setAttribute('aria-valuenow', String(pct));
				split.setAttribute('aria-valuetext', 'Left ' + pct + '%');
			}
			return pct;
		}

		function readAlign() {
			function one(slot, defaults) {
				var $v = $('.wooqr-zone-align-v[data-align-slot="' + slot + '"]');
				var $h = $('.wooqr-zone-align-h[data-align-slot="' + slot + '"]');
				var out = {};
				if ($v.length) {
					out.v = $v.val() || defaults.v || 'top';
				}
				if ($h.length) {
					out.h = $h.val() || defaults.h || 'left';
				}
				return out;
			}
			return {
				header: one('header', { h: 'left' }),
				left: one('left', { v: 'top', h: 'left' }),
				right: one('right', { v: 'top', h: 'right' }),
				footer: one('footer', { h: 'left' })
			};
		}

		function applyAlignToDesigner(align) {
			align = align || {};
			['header', 'left', 'right', 'footer'].forEach(function (slot) {
				var a = align[slot] || {};
				var $zone = $('[data-slot="' + slot + '"]');
				var $list = $zone.find('.wooqr-layout-slot-list');
				if (a.v) {
					$list.attr('data-v', a.v);
					$('.wooqr-zone-align-v[data-align-slot="' + slot + '"]').val(a.v);
				}
				if (a.h) {
					$list.attr('data-h', a.h);
					$('.wooqr-zone-align-h[data-align-slot="' + slot + '"]').val(a.h);
				}
			});
			syncAllAlignMenus();
		}

		function refreshLayoutJson(opts) {
			opts = opts || {};
			if (opts.resumeLayout) {
				$('#wooqr-layout-enabled').prop('checked', true);
			}
			var vertical = $('#wooqr-layout-vertical').is(':checked');
			var pct = vertical ? 100 : applyLeftPct(readLeftPct());
			var align = readAlign();
			applyAlignToDesigner(align);
			var layout = {
				header: serializeSlot('header'),
				left: serializeSlot('left'),
				right: vertical ? [] : serializeSlot('right'),
				footer: serializeSlot('footer'),
				hdrH: parseInt($('#wooqr-layout-hdr-h').val(), 10) || 36,
				ftrH: parseInt($('#wooqr-layout-ftr-h').val(), 10) || 32,
				leftPct: pct,
				enabled: $('#wooqr-layout-enabled').is(':checked') ? 1 : 0,
				vertical: vertical ? 1 : 0,
				punchHole: $('#wooqr-layout-punch').is(':checked') ? 1 : 0,
				headerBg: $('#wooqr-layout-header-bg').val() || '',
				footerBg: $('#wooqr-layout-footer-bg').val() || '',
				align: align
			};
			$('#wooqr-layout-json').val(JSON.stringify(layout));
			$('#wooqr-layout-hint').text(
				(vertical ? 'Vertical · ' : '') +
				(layout.punchHole ? 'Hole · ' : '') +
				'H:' + layout.header.length +
				' C:' + layout.left.length +
				(vertical ? '' : (' R:' + layout.right.length)) +
				' F:' + layout.footer.length +
				(vertical ? '' : (' · left ' + pct + '%'))
			);
			syncChipUsedState();
			syncStylingVisibility();
			syncLayoutPausedBanner();
			if (!opts.silent) {
				refreshPreview();
			}
			if (!vertical) {
				syncLeftPctSlider(pct);
			}
			return layout;
		}

		function applyVerticalChrome(on) {
			$section.toggleClass('is-vertical', !!on);
			$('#wooqr-layout-left-label').text(on ? 'Content' : 'Left');
			if (on) {
				$('#wooqr-layout-left').css('width', '100%');
			}
		}

		function setVerticalMode(on, opts) {
			opts = opts || {};
			on = !!on;
			var wasVertical = $section.hasClass('is-vertical');
			$('#wooqr-layout-vertical').prop('checked', on);
			applyVerticalChrome(on);
			if (on && !wasVertical) {
				var leftEl = document.getElementById('wooqr-layout-left');
				var mid = document.getElementById('wooqr-layout-mid');
				if (leftEl && mid && mid.getBoundingClientRect().width) {
					lastLeftPct = Math.round((leftEl.getBoundingClientRect().width / mid.getBoundingClientRect().width) * 100);
					lastLeftPct = Math.max(25, Math.min(75, lastLeftPct));
				}
				var $rightItems = $('#wooqr-layout-right .wooqr-layout-item').detach();
				var $leftList = $('#wooqr-layout-left .wooqr-layout-slot-list');
				var $rightList = $('#wooqr-layout-right .wooqr-layout-slot-list');
				if ($rightItems.length) {
					if ($leftList.hasClass('wooqr-layout-slot-list--rows')) {
						$rightItems.each(function () {
							var $row = makeRow();
							$row.append(this);
							$leftList.append($row);
						});
					} else {
						$leftList.append($rightItems);
					}
				}
				$rightList.empty();
				ensureMinRows($leftList, 1);
				ensureMinRows($rightList, 1);
			} else if (!on && wasVertical) {
				$('#wooqr-layout-left').css('width', lastLeftPct + '%');
				syncLeftPctSlider(lastLeftPct);
			}
			if (!opts.silent) {
				refreshLayoutJson();
			}
		}

		function applyBandHeights(opts) {
			opts = opts || {};
			var hdrH = parseInt($('#wooqr-layout-hdr-h').val(), 10) || 36;
			var ftrH = parseInt($('#wooqr-layout-ftr-h').val(), 10) || 32;
			var hdrBg = $('#wooqr-layout-header-bg').val() || '';
			var ftrBg = $('#wooqr-layout-footer-bg').val() || '';
			$('#wooqr-layout-header .wooqr-layout-zone__band').css({
				minHeight: hdrH + 'px',
				backgroundColor: hdrBg || 'transparent'
			});
			$('#wooqr-layout-footer .wooqr-layout-zone__band').css({
				minHeight: ftrH + 'px',
				backgroundColor: ftrBg || 'transparent'
			});
			if (!opts.silent) {
				refreshLayoutJson();
			}
		}

		function removeItem($item) {
			if (!$item || !$item.length) {
				return;
			}
			var field = $item.attr('data-field');
			var $list = $item.closest('.wooqr-layout-slot-list');
			var $row = $item.closest('.wooqr-layout-row');
			$item.remove();
			if ($row.length && !$row.children('.wooqr-layout-item').length && $list.children('.wooqr-layout-row').length > 1) {
				$row.remove();
			}
			ensureMinRows($list, 1);
			if (selected && selected.get(0) === $item.get(0)) {
				selected = null;
				selectedField = null;
			}
			if (field && field !== 'sep' && !$('.wooqr-layout-slot-list [data-field="' + field + '"]').length) {
				$('.wooqr-zone-toggle[data-zone="' + field + '"]').prop('checked', false);
			}
			refreshLayoutJson({ resumeLayout: true });
		}

		function clearInspector() {
			$('.wooqr-layout-item').removeClass('is-selected');
			$('.wooqr-layout-chip--custom').removeClass('is-selected');
			selected = null;
			selectedField = null;
			$('#wooqr-layout-inspector').prop('hidden', true);
			$('#wooqr-layout-inspector-body').empty();
			$('#wooqr-layout-inspector-token').text('').prop('hidden', true);
		}

		function styleKeyForField(field) {
			if (field === 'regular_price' || field === 'sale_price') {
				return 'price';
			}
			if (field.indexOf('text:') === 0 || field.indexOf('meta:') === 0) {
				return 'custom';
			}
			if (
				field.indexOf('attr:') === 0 ||
				field === 'variation' ||
				field === 'short_description' ||
				field === 'categories' ||
				field === 'stock_qty'
			) {
				return 'attr';
			}
			return field;
		}

		function appendInspRange($body, label, inputId, min, max, unit) {
			var $src = $('#' + inputId);
			if (!$src.length) {
				return;
			}
			var val = parseInt($src.val(), 10);
			if (isNaN(val)) {
				val = min;
			}
			var $row = $('<div class="wqr-field wooqr-insp-field" />');
			$row.append($('<span />').text(label));
			var $pair = $('<div class="wooqr-insp-range-row" />');
			var $range = $('<input type="range" />').attr({ min: min, max: max, value: val });
			var $num = $('<input type="number" class="wqr-control" />').attr({ min: min, max: max, value: val });
			$pair.append($range, $num);
			if (unit) {
				$pair.append($('<span />').text(unit));
			}
			$row.append($pair);
			$body.append($row);
			function syncFrom(v) {
				v = Math.max(min, Math.min(max, parseInt(v, 10) || min));
				$range.val(v);
				$num.val(v);
				$src.val(v);
				if ($('#' + inputId + '-num').length) {
					$('#' + inputId + '-num').val(v);
				}
				$src.trigger('change');
			}
			$range.on('input change', function () {
				syncFrom($(this).val());
			});
			$num.on('input change', function () {
				syncFrom($(this).val());
			});
		}

		function appendInspColor($body, label, inputId) {
			var $src = $('#' + inputId);
			if (!$src.length) {
				return;
			}
			var $row = $('<div class="wqr-field wooqr-insp-field" />');
			$row.append($('<span />').text(label));
			var $pair = $('<div class="wooqr-insp-range-row" />');
			var start = $src.val() || '#111111';
			var $color = $('<input type="color" class="wooqr-insp-swatch" />').val(start);
			var $hex = $('<input type="text" class="wqr-control wooqr-insp-hex" spellcheck="false" />').val(start);
			$pair.append($color, $hex);
			$row.append($pair);
			$body.append($row);
			function push(val) {
				if (!/^#[0-9a-fA-F]{6}$/.test(val)) {
					return;
				}
				$src.val(val).trigger('change');
				$color.val(val);
				$hex.val(val);
			}
			$color.on('input change', function () {
				push($(this).val());
			});
			$hex.on('change', function () {
				push($(this).val());
			});
		}

		function appendInspSelect($body, label, inputId) {
			var $src = $('#' + inputId);
			if (!$src.length) {
				return;
			}
			var $row = $('<div class="wqr-field wooqr-insp-field" />');
			$row.append($('<span />').text(label));
			var $sel = $('<select class="wqr-control" />');
			$sel.html($src.html());
			$sel.val($src.val());
			$row.append($sel);
			$body.append($row);
			$sel.on('change', function () {
				$src.val($(this).val()).trigger('change');
			});
		}

		function appendInspTracking($body, field) {
			var inputId = 'wooqr-f-' + field + '-tracking';
			var $src = $('#' + inputId);
			if (!$src.length) {
				return;
			}
			var val = parseInt($src.val(), 10) || 0;
			var $row = $('<div class="wqr-field wooqr-insp-field" />');
			$row.append($('<span />').text('Letter spacing'));
			var $pair = $('<div class="wooqr-insp-range-row" />');
			var $range = $('<input type="range" />').attr({ min: 0, max: 6, value: val });
			var $read = $('<span class="wooqr-insp-readout" />').text(val + 'px');
			$pair.append($range, $read);
			$row.append($pair);
			$body.append($row);
			$range.on('input change', function () {
				var v = parseInt($(this).val(), 10) || 0;
				$read.text(v + 'px');
				$src.val(v);
				$('#' + inputId + '-val').text(v + 'px');
				$src.trigger('change');
			});
		}

		function appendInspLeading($body, field) {
			var inputId = 'wooqr-f-' + field + '-leading';
			var $src = $('#' + inputId);
			if (!$src.length) {
				return;
			}
			var val = parseInt($src.val(), 10) || (field === 'price' ? 110 : 125);
			var $row = $('<div class="wqr-field wooqr-insp-field" />');
			$row.append($('<span />').text('Line height'));
			var $pair = $('<div class="wooqr-insp-range-row" />');
			var $range = $('<input type="range" />').attr({ min: 80, max: 220, step: 5, value: val });
			var $read = $('<span class="wooqr-insp-readout" />').text((val / 100).toFixed(2));
			$pair.append($range, $read);
			$row.append($pair);
			$body.append($row);
			$range.on('input change', function () {
				var v = parseInt($(this).val(), 10) || 100;
				$read.text((v / 100).toFixed(2));
				$src.val(v);
				$('#' + inputId + '-val').text((v / 100).toFixed(2));
				$src.trigger('change');
			});
		}

		function appendFieldStylePanel($body, field) {
			var key = styleKeyForField(field);
			var textKeys = { title: 1, price: 1, sku: 1, brand: 1, stock: 1, attr: 1, custom: 1 };
			if (key === 'qr') {
				appendInspRange($body, 'Size', 'wooqr-f-qr-size', 24, 400, 'px');
				appendInspColor($body, 'Background', 'wooqr-f-qr-bg');
				return;
			}
			if (key === 'image') {
				appendInspRange($body, 'Size', 'wooqr-f-image-size', 24, 200, 'px');
				return;
			}
			if (key === 'stock') {
				appendInspColor($body, 'In stock', 'wooqr-f-stock-in-bg');
				appendInspColor($body, 'Out of stock', 'wooqr-f-stock-out-bg');
			}
			if (!textKeys[key]) {
				return;
			}
			var sizeMap = {
				title: [10, 36],
				price: [14, 56],
				sku: [7, 18],
				attr: [8, 36],
				custom: [8, 36],
				brand: [8, 28],
				stock: [8, 24]
			};
			var sizeRange = sizeMap[key];
			if (sizeRange && $('#wooqr-f-' + key + '-size').length) {
				appendInspRange($body, 'Font size', 'wooqr-f-' + key + '-size', sizeRange[0], sizeRange[1], 'px');
			}
			if (key === 'price') {
				appendInspColor($body, 'Font color', 'wooqr-f-price-color');
			} else if ($('#wooqr-f-' + key + '-color').length) {
				appendInspColor($body, 'Font color', 'wooqr-f-' + key + '-color');
			}
			appendInspSelect($body, 'Font', 'wooqr-f-' + key + '-font');
			appendInspSelect($body, 'Font weight', 'wooqr-f-' + key + '-weight');
			appendInspSelect($body, 'Text style', 'wooqr-f-' + key + '-style');
			appendInspSelect($body, 'Text transform', 'wooqr-f-' + key + '-transform');
			appendInspTracking($body, key);
			appendInspLeading($body, key);
		}

		function removeCustomText(key) {
			var field = 'text:' + key;
			if (ed.customTexts && ed.customTexts[key]) {
				delete ed.customTexts[key];
			}
			$('.wooqr-layout-chip[data-field="' + field.replace(/"/g, '\\"') + '"]').remove();
			$('.wooqr-layout-slot-list [data-field="' + field.replace(/"/g, '\\"') + '"]').each(function () {
				var $el = $(this);
				$el.remove();
			});
			if (selectedField === field) {
				clearInspector();
			}
			syncChipUsedState();
			refreshLayoutJson({ resumeLayout: true });
			renderTokenMap(ed.sample);
		}

		function removeCustomMeta(key) {
			var field = 'meta:' + key;
			if (ed.customMetas && ed.customMetas[key]) {
				delete ed.customMetas[key];
			}
			$('.wooqr-layout-chip[data-field="' + field.replace(/"/g, '\\"') + '"]').remove();
			$('.wooqr-layout-slot-list [data-field="' + field.replace(/"/g, '\\"') + '"]').remove();
			if (selectedField === field) {
				clearInspector();
			}
			syncChipUsedState();
			refreshLayoutJson({ resumeLayout: true });
			renderTokenMap(ed.sample);
		}

		function applyCustomMetaKey(oldKey, newKey, newName) {
			oldKey = String(oldKey || '');
			newKey = String(newKey || '').replace(/[^a-zA-Z0-9_\-]/g, '');
			newName = String(newName || newKey).trim() || newKey;
			if (!newKey) {
				return;
			}
			var oldField = 'meta:' + oldKey;
			var newField = 'meta:' + newKey;
			if (ed.customMetas && ed.customMetas[oldKey]) {
				delete ed.customMetas[oldKey];
			}
			ed.customMetas[newKey] = { key: newKey, name: newName };

			$('.wooqr-layout-chip[data-field="' + oldField.replace(/"/g, '\\"') + '"]').each(function () {
				$(this)
					.attr('data-field', newField)
					.attr('data-token', '[' + newField + ']')
					.attr('data-meta-key', newKey)
					.attr('data-meta-name', newName)
					.find('.wooqr-layout-chip__label').text(newName);
			});
			$('.wooqr-layout-slot-list [data-field="' + oldField.replace(/"/g, '\\"') + '"]').each(function () {
				$(this)
					.attr('data-field', newField)
					.attr('data-meta-key', newKey)
					.attr('data-meta-name', newName)
					.find('.wooqr-layout-item__name').text(newName);
				$(this).find('.wooqr-layout-item__token').text('[' + newField + ']');
			});

			selectedField = newField;
			if (selected && selected.length) {
				selected = $('.wooqr-layout-slot-list [data-field="' + newField.replace(/"/g, '\\"') + '"]').first();
			}
			syncChipUsedState();
			refreshLayoutJson({ silent: true });
			hydrateSampleMeta(ed.sample).then(function () {
				refreshPreview();
				renderTokenMap(ed.sample);
				selectField(newField, { metaName: newName, metaKey: newKey, $item: selected });
			});
		}

		function renderInspector(field, opts) {
			opts = opts || {};
			var $insp = $('#wooqr-layout-inspector');
			var $body = $('#wooqr-layout-inspector-body');
			var $title = $('#wooqr-layout-inspector-title');
			var $tokenEl = $('#wooqr-layout-inspector-token');
			var name = fieldLabel(field, {
				attrLabel: opts.attrLabel || (selected && selected.attr('data-attr-label')) || '',
				textName: opts.textName || (selected && selected.attr('data-text-name')) || '',
				metaName: opts.metaName || (selected && selected.attr('data-meta-name')) || ''
			});
			$title.text(name);
			$body.empty();

			var token = fieldToken(field, opts);
			if (token) {
				$tokenEl.text(token).prop('hidden', false);
			} else {
				$tokenEl.text('').prop('hidden', true);
			}

			if (field.indexOf('text:') === 0) {
				var key = field.slice(5);
				var ct = (ed.customTexts && ed.customTexts[key]) || { name: name, value: '' };
				$body.append(
					$('<label class="wqr-field" />').append(
						$('<span />').text('Name'),
						$('<input type="text" class="wqr-control" id="wooqr-insp-text-name" />').val(ct.name || name)
					),
					$('<label class="wqr-field" />').append(
						$('<span />').text('Stored text'),
						$('<textarea class="wqr-control" id="wooqr-insp-text-value" rows="3" />').val(ct.value || '')
					),
					$('<p class="description" />').text('Saved with this label. Woo tokens still swap per product / variation.')
				);
				appendFieldStylePanel($body, field);
				$('#wooqr-insp-text-name').on('input change', function () {
					var v = $(this).val() || key;
					if (!ed.customTexts[key]) {
						ed.customTexts[key] = { name: v, value: '' };
					}
					ed.customTexts[key].name = v;
					if (selected) {
						selected.attr('data-text-name', v);
						selected.find('.wooqr-layout-item__name').text(v);
					}
					$('.wooqr-layout-chip[data-field="text:' + key + '"]').each(function () {
						$(this).attr('data-text-name', v).find('.wooqr-layout-chip__label').text(v);
					});
					$title.text(v);
					refreshLayoutJson({ silent: true });
				});
				$('#wooqr-insp-text-value').on('input change', function () {
					var v = $(this).val() || '';
					if (!ed.customTexts[key]) {
						ed.customTexts[key] = { name: name, value: v };
					}
					ed.customTexts[key].value = v;
					refreshPreview();
					renderTokenMap(ed.sample);
				});
			} else if (field.indexOf('meta:') === 0) {
				var mkey = field.slice(5);
				var cm = (ed.customMetas && ed.customMetas[mkey]) || { key: mkey, name: name };
				var storedKey = (cm.key != null && cm.key !== '') ? cm.key : '';
				$body.append(
					$('<label class="wqr-field" />').append(
						$('<span />').text('Name'),
						$('<input type="text" class="wqr-control" id="wooqr-insp-meta-name" />').val(cm.name || name)
					),
					$('<label class="wqr-field" />').append(
						$('<span />').text('Meta key'),
						$('<input type="text" class="wqr-control" id="wooqr-insp-meta-key" spellcheck="false" placeholder="_warranty" />').val(storedKey)
					),
					$('<p class="description" />').text('Enter the product meta key, then Apply. Preview loads that value for the selected product.'),
					$('<p class="wooqr-insp-meta-error" id="wooqr-insp-meta-error" hidden />'),
					$('<p class="wooqr-insp-actions" />').append(
						$('<button type="button" class="wqr-btn wqr-btn-primary wqr-btn-sm" id="wooqr-insp-meta-apply" />').text('Apply meta key')
					)
				);
				appendFieldStylePanel($body, field);
				$('#wooqr-insp-meta-apply').on('click', function () {
					var $err = $('#wooqr-insp-meta-error');
					var newName = ($('#wooqr-insp-meta-name').val() || '').trim() || mkey;
					var newKey = String($('#wooqr-insp-meta-key').val() || '').replace(/[^a-zA-Z0-9_\-]/g, '');
					if (!newKey) {
						$err.text('Enter a meta key (e.g. _warranty).').prop('hidden', false);
						$('#wooqr-insp-meta-key').trigger('focus');
						return;
					}
					$err.text('').prop('hidden', true);
					$('#wooqr-insp-meta-key').val(newKey);
					applyCustomMetaKey(mkey, newKey, newName);
				});
			} else if (field === 'sep') {
				var gapNow = selected ? (parseInt(selected.attr('data-sep-gap'), 10) || 12) : 12;
				var lineOn = selected ? selected.attr('data-sep-line') === '1' : false;
				var colorNow = selected ? (selected.attr('data-sep-color') || '#595959') : '#595959';
				$body.append($('<p class="description" />').text('Space between fields. Turn the line on for a divider.'));
				var $row = $('<div class="wqr-field wooqr-insp-field" />');
				$row.append($('<span />').text('Gap height'));
				var $pair = $('<div class="wooqr-insp-range-row" />');
				var $range = $('<input type="range" id="wooqr-insp-sep-range" />').attr({ min: 0, max: 48, value: gapNow });
				var $num = $('<input type="number" class="wqr-control" id="wooqr-insp-sep-num" />').attr({ min: 0, max: 48, value: gapNow });
				$pair.append($range, $num, $('<span />').text('px'));
				$row.append($pair);
				$body.append($row);
				var $lineRow = $('<label class="wqr-field wooqr-insp-field" />');
				$lineRow.append(
					$('<span />').text('Show line'),
					$('<input type="checkbox" id="wooqr-insp-sep-line" />').prop('checked', lineOn)
				);
				$body.append($lineRow);
				var $colorRow = $('<div class="wqr-field wooqr-insp-field" id="wooqr-insp-sep-color-row" />');
				$colorRow.append($('<span />').text('Line color'));
				var $colorPair = $('<div class="wooqr-insp-range-row" />');
				var $color = $('<input type="color" id="wooqr-insp-sep-color" />').val(colorNow);
				var $colorHex = $('<input type="text" class="wqr-control" id="wooqr-insp-sep-color-hex" maxlength="7" spellcheck="false" />').val(String(colorNow).toUpperCase());
				$colorPair.append($color, $colorHex);
				$colorRow.append($colorPair);
				$colorRow.prop('hidden', !lineOn);
				$body.append($colorRow);
				function sepName(px, line) {
					return 'Gap ' + px + 'px' + (line ? ' · line' : '');
				}
				function syncGap(px) {
					px = Math.max(0, Math.min(48, parseInt(px, 10) || 0));
					$range.val(px);
					$num.val(px);
					if (selected) {
						selected.attr('data-sep-gap', String(px));
						selected.find('.wooqr-layout-item__name').text(sepName(px, selected.attr('data-sep-line') === '1'));
					}
					refreshLayoutJson({ resumeLayout: true });
				}
				function syncLine(on) {
					if (selected) {
						selected.attr('data-sep-line', on ? '1' : '0');
						selected.find('.wooqr-layout-item__name').text(sepName(parseInt(selected.attr('data-sep-gap'), 10) || 12, on));
					}
					$colorRow.prop('hidden', !on);
					refreshLayoutJson({ resumeLayout: true });
				}
				function syncColor(value) {
					var hex = String(value || '').trim();
					if (hex.charAt(0) !== '#') {
						hex = '#' + hex;
					}
					if (!/^#[0-9a-fA-F]{6}$/.test(hex)) {
						return;
					}
					$color.val(hex);
					$colorHex.val(hex.toUpperCase());
					if (selected) {
						selected.attr('data-sep-color', hex);
					}
					refreshLayoutJson({ resumeLayout: true });
				}
				$range.on('input change', function () {
					syncGap($(this).val());
				});
				$num.on('input change', function () {
					syncGap($(this).val());
				});
				$('#wooqr-insp-sep-line').on('change', function () {
					syncLine($(this).is(':checked'));
				});
				$color.on('input change', function () {
					syncColor($(this).val());
				});
				$colorHex.on('change blur', function () {
					syncColor($(this).val());
				});
			} else {
				appendFieldStylePanel($body, field);
			}
			$insp.prop('hidden', false);
		}

		function selectField(field, opts) {
			if (!field) {
				clearInspector();
				return;
			}
			opts = opts || {};
			var $item = opts.$item;
			if (!$item || !$item.length) {
				$item = $('.wooqr-layout-slot-list [data-field="' + field.replace(/"/g, '\\"') + '"]').first();
			}
			$('.wooqr-layout-item').removeClass('is-selected');
			$('.wooqr-layout-chip--custom').removeClass('is-selected');
			selected = ($item && $item.length) ? $item : null;
			selectedField = field;
			if (selected) {
				selected.addClass('is-selected');
			}
			if (field.indexOf('text:') === 0 || field.indexOf('meta:') === 0) {
				$('.wooqr-layout-chip[data-field="' + field.replace(/"/g, '\\"') + '"]').addClass('is-selected');
			}
			renderInspector(field, {
				attrLabel: opts.attrLabel || (selected && selected.attr('data-attr-label')) || '',
				textName: opts.textName || (selected && selected.attr('data-text-name')) || '',
				metaName: opts.metaName || (selected && selected.attr('data-meta-name')) || ''
			});
		}

		function selectItem($item) {
			if (!$item || !$item.length) {
				clearInspector();
				return;
			}
			selectField($item.attr('data-field') || '', { $item: $item });
		}

		function bindItem($item) {
			$item.attr('draggable', true);
			$item.on('dragstart', function (e) {
				var field = $(this).attr('data-field');
				dragPayload = { type: 'item', field: field, el: this };
				e.originalEvent.dataTransfer.setData('text/plain', 'item:' + field);
				e.originalEvent.dataTransfer.effectAllowed = 'move';
				$(this).addClass('is-dragging');
			});
			$item.on('dragend', function () {
				$(this).removeClass('is-dragging');
				$('.wooqr-layout-item').removeClass('is-drop-before is-drop-after');
				$('.wooqr-layout-zone').removeClass('is-dragover');
				dragPayload = null;
			});
			$item.on('dragover', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (dragPayload && dragPayload.type === 'row') {
					var $row = $(this).closest('.wooqr-layout-row');
					if ($row.length) {
						markRowDrop($row, rowDropBefore($row, e.originalEvent));
					}
					return;
				}
				var rect = this.getBoundingClientRect();
				var before = (e.originalEvent.clientY - rect.top) < rect.height / 2;
				$('.wooqr-layout-item').removeClass('is-drop-before is-drop-after');
				$(this).addClass(before ? 'is-drop-before' : 'is-drop-after');
			});
			$item.on('drop', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var $target = $(this);
				if (dragPayload && dragPayload.type === 'row' && dragPayload.el) {
					var $row = $target.closest('.wooqr-layout-row');
					if ($row.length) {
						moveRow($(dragPayload.el), $row, rowDropBefore($row, e.originalEvent));
					}
					return;
				}
				var rect = this.getBoundingClientRect();
				var before = (e.originalEvent.clientY - rect.top) < rect.height / 2;
				handleDrop($target.closest('[data-slot]').data('slot'), $target, before, e.originalEvent);
			});
			$item.on('click', function (e) {
				if ($(e.target).closest('.wooqr-layout-item__remove').length) {
					return;
				}
				e.stopPropagation();
				selectItem($(this));
			});
			$item.on('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					selectItem($item);
				} else if (e.key === 'Delete' || e.key === 'Backspace') {
					e.preventDefault();
					removeItem($item);
				}
			});
			$item.find('.wooqr-layout-item__remove').on('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				removeItem($item);
			});
			return $item;
		}

		var removeIconSvg = '<svg class="wqr-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

		function makeItem(field, opts) {
			opts = opts || {};
			var sepGap = parseInt(opts.sepGap, 10) || 12;
			var sepLine = opts.sepLine ? 1 : 0;
			var sepColor = opts.sepColor ? String(opts.sepColor) : '';
			// Migrate legacy sepStyle if present.
			if (field === 'sep' && opts.sepStyle && !opts.sepGap) {
				sepGap = opts.sepStyle === 'space' ? 16 : 10;
				sepLine = (opts.sepStyle === 'dash' || opts.sepStyle === 'line') ? 1 : 0;
			}
			var name = field === 'sep'
				? ('Gap ' + sepGap + 'px' + (sepLine ? ' · line' : ''))
				: fieldLabel(field, opts);
			var token = fieldToken(field, opts);
			var $item = $('<div class="wooqr-layout-item" tabindex="0" />')
				.toggleClass('wooqr-layout-item--sep', field === 'sep')
				.attr('data-field', field)
				.attr('data-dir', opts.dir || 'stack')
				.attr('data-full', opts.full ? '1' : '0');
			$item.append($('<span class="wooqr-layout-item__name" />').text(name));
			if (token) {
				$item.append($('<span class="wooqr-layout-item__token" />').text(token));
			}
			$item.append(
				$('<button type="button" class="wooqr-layout-item__remove" />')
					.attr('aria-label', 'Remove ' + name)
					.html(removeIconSvg)
			);
			if (field === 'sep') {
				$item.attr('data-sep-gap', String(sepGap));
				$item.attr('data-sep-line', String(sepLine));
				if (sepColor) {
					$item.attr('data-sep-color', sepColor);
				}
			}
			if (field.indexOf('attr:') === 0) {
				$item.attr('data-attr-label', opts.attrLabel || field.slice(5));
			}
			if (field.indexOf('text:') === 0) {
				$item.attr('data-text-key', field.slice(5));
				$item.attr('data-text-name', opts.textName || name);
			}
			if (field.indexOf('meta:') === 0) {
				$item.attr('data-meta-key', field.slice(5));
				$item.attr('data-meta-name', opts.metaName || name);
			}
			return bindItem($item);
		}

		function placeField(slot, field, opts, $before, insertAfter, $targetRow) {
			var $list = $('[data-slot="' + slot + '"] .wooqr-layout-slot-list');
			if (!$list.length) {
				return;
			}
			opts = opts || {};
			if (field !== 'sep') {
				$('.wooqr-layout-slot-list').find('[data-field]').filter(function () {
					return $(this).attr('data-field') === field;
				}).remove();
				if (field.indexOf('attr:') !== 0 && field.indexOf('text:') !== 0 && field.indexOf('meta:') !== 0) {
					$('.wooqr-zone-toggle[data-zone="' + field + '"]').prop('checked', true);
				}
			}
			var $item = makeItem(field, opts);
			var useRows = $list.hasClass('wooqr-layout-slot-list--rows');
			if (useRows) {
				var $row = $targetRow && $targetRow.length ? $targetRow : null;
				if (!$row && $before && $before.length) {
					$row = $before.closest('.wooqr-layout-row');
				}
				if (!$row || !$row.length) {
					$row = $list.children('.wooqr-layout-row').last();
				}
				if (!$row || !$row.length) {
					$row = makeRow();
					$list.append($row);
				}
				if ($before && $before.length && $before.closest('.wooqr-layout-row').get(0) === $row.get(0)) {
					if (insertAfter) {
						$before.after($item);
					} else {
						$before.before($item);
					}
				} else {
					$row.append($item);
				}
				ensureMinRows($list, 1);
			} else if ($before && $before.length) {
				if (insertAfter) {
					$before.after($item);
				} else {
					$before.before($item);
				}
			} else {
				$list.append($item);
			}
			selectItem($item);
			refreshLayoutJson({ resumeLayout: true });
			return $item;
		}

		function handleDrop(slot, $targetItem, before, nativeEvent, $targetRow) {
			var payload = dragPayload;
			var data = '';
			try {
				if (nativeEvent && nativeEvent.dataTransfer) {
					data = nativeEvent.dataTransfer.getData('text/plain') || '';
				}
			} catch (err) { /* ignore */ }

			if (!$targetRow || !$targetRow.length) {
				if ($targetItem && $targetItem.length) {
					$targetRow = $targetItem.closest('.wooqr-layout-row');
				}
			}

			// Prefer live dragPayload (works for item reorder); fall back to chip text.
			if (!payload) {
				if (data && data.indexOf('item:') === 0) {
					return;
				}
				if (data) {
					placeField(slot, data, {}, $targetItem, $targetItem && $targetItem.length ? !before : false, $targetRow);
				}
				return;
			}

			if (payload.type === 'row') {
				return;
			}

			if (payload.type === 'chip') {
				placeField(slot, payload.field, payload.opts || {}, $targetItem, $targetItem && $targetItem.length ? !before : false, $targetRow);
				return;
			}

			if (payload.type === 'item' && payload.el) {
				var $el = $(payload.el);
				if ($targetItem && $targetItem.length && $el.get(0) === $targetItem.get(0)) {
					return;
				}
				var $list = $('[data-slot="' + slot + '"] .wooqr-layout-slot-list');
				if ($targetItem && $targetItem.length) {
					if (before) {
						$targetItem.before($el);
					} else {
						$targetItem.after($el);
					}
				} else if ($targetRow && $targetRow.length) {
					$targetRow.append($el);
				} else if ($list.hasClass('wooqr-layout-slot-list--rows')) {
					var $last = $list.children('.wooqr-layout-row').last();
					if (!$last.length) {
						$last = makeRow();
						$list.append($last);
					}
					$last.append($el);
				} else {
					$list.append($el);
				}
				// Clean empty rows in source list (keep min 2).
				$('.wooqr-layout-slot-list--rows').each(function () {
					var $rl = $(this);
					$rl.children('.wooqr-layout-row').each(function () {
						if (!$(this).children('.wooqr-layout-item').length && $rl.children('.wooqr-layout-row').length > 1) {
							$(this).remove();
						}
					});
					ensureMinRows($rl, 1);
				});
				selectItem($el);
				refreshLayoutJson({ resumeLayout: true });
			}
		}

		function hydrate(layout) {
			if (!layout || typeof layout !== 'object') {
				return false;
			}
			if (typeof layout.hdrH !== 'undefined') {
				$('#wooqr-layout-hdr-h').val(layout.hdrH);
			}
			if (typeof layout.ftrH !== 'undefined') {
				$('#wooqr-layout-ftr-h').val(layout.ftrH);
			}
			if (layout.headerBg) {
				$('#wooqr-layout-header-bg').val(layout.headerBg);
				syncColorHexFromSwatch('wooqr-layout-header-bg');
			}
			if (layout.footerBg) {
				$('#wooqr-layout-footer-bg').val(layout.footerBg);
				syncColorHexFromSwatch('wooqr-layout-footer-bg');
			}
			if (typeof layout.enabled !== 'undefined') {
				$('#wooqr-layout-enabled').prop('checked', !!layout.enabled);
			}
			$('#wooqr-layout-punch').prop('checked', !!layout.punchHole);
			if (typeof layout.leftPct !== 'undefined' && !layout.vertical) {
				applyLeftPct(layout.leftPct);
			}
			if (layout.align) {
				applyAlignToDesigner(layout.align);
			}
			['header', 'left', 'right', 'footer'].forEach(function (slot) {
				var items = layout[slot] || [];
				var $list = $('[data-slot="' + slot + '"] .wooqr-layout-slot-list');
				hydrateItemsIntoList($list, items);
			});
			setVerticalMode(!!layout.vertical, { silent: true });
			applyBandHeights({ silent: true });
			syncAllAlignMenus();
			syncLayoutPausedBanner();
			refreshLayoutJson({ silent: true });
			return true;
		}

		function chipPlaceOpts($chip) {
			return {
				attrLabel: $chip.attr('data-attr-label') || '',
				textName: $chip.attr('data-text-name') || '',
				textKey: $chip.attr('data-text-key') || '',
				metaName: $chip.attr('data-meta-name') || '',
				metaKey: $chip.attr('data-meta-key') || '',
				sepGap: parseInt($chip.attr('data-sep-gap'), 10) || 12,
				sepLine: $chip.attr('data-sep-line') === '1' ? 1 : 0,
				sepColor: $chip.attr('data-sep-color') || ''
			};
		}
		function placeLibraryChip($chip) {
			if (!$chip.length || $chip.hasClass('wooqr-layout-chip--hint') || $chip.hasClass('is-used')) {
				return;
			}
			var field = $chip.attr('data-field');
			if (!field) {
				return;
			}
			placeField('left', field, chipPlaceOpts($chip));
		}
		$('#wooqr-layout-chips .wooqr-layout-chip[data-field]').attr({ tabindex: '0', role: 'button' });
		$(document).on('click', '#wooqr-layout-chips .wooqr-layout-chip[data-field]', function (e) {
			if ($(e.target).closest('button').length) {
				return;
			}
			placeLibraryChip($(this));
		});
		$(document).on('keydown', '#wooqr-layout-chips .wooqr-layout-chip[data-field]', function (e) {
			if (e.key !== 'Enter' && e.key !== ' ') {
				return;
			}
			e.preventDefault();
			placeLibraryChip($(this));
		});

		$(document).on('dragstart', '#wooqr-layout-chips .wooqr-layout-chip[draggable="true"]', function (e) {
			var $chip = $(this);
			if ($chip.hasClass('wooqr-layout-chip--hint') || $chip.hasClass('is-used')) {
				e.preventDefault();
				return;
			}
			var field = $chip.attr('data-field');
			dragPayload = {
				type: 'chip',
				field: field,
				opts: chipPlaceOpts($chip)
			};
			e.originalEvent.dataTransfer.setData('text/plain', String(field));
			e.originalEvent.dataTransfer.effectAllowed = 'copyMove';
		});
		$(document).on('dragend', '#wooqr-layout-chips .wooqr-layout-chip', function () {
			dragPayload = null;
			$('.wooqr-layout-zone').removeClass('is-dragover');
			$('.wooqr-layout-item').removeClass('is-drop-before is-drop-after');
			$('.wooqr-layout-row').removeClass('is-drop-before is-drop-after');
		});

		$('.wooqr-layout-zone').on('dragover', function (e) {
			e.preventDefault();
			$(this).addClass('is-dragover');
		}).on('dragleave', function (e) {
			if (!$.contains(this, e.relatedTarget)) {
				$(this).removeClass('is-dragover');
			}
		}).on('drop', function (e) {
			e.preventDefault();
			$(this).removeClass('is-dragover');
			$('.wooqr-layout-item').removeClass('is-drop-before is-drop-after');
			var slot = $(this).data('slot');
			// Row / item handlers already processed the drop.
			if ($(e.target).closest('.wooqr-layout-item, .wooqr-layout-row').length) {
				return;
			}
			handleDrop(slot, null, false, e.originalEvent);
		});

		// Header and footer Add row sit in the summary tools, which stop click bubbling
		// so the panel does not collapse. Bind the buttons directly.
		$('.wooqr-layout-add-row').on('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var slot = $(this).attr('data-slot') || $(this).closest('[data-slot]').data('slot');
			var $list = $('[data-slot="' + slot + '"] .wooqr-layout-slot-list--rows');
			if (!$list.length) {
				return;
			}
			$list.append(makeRow());
			refreshLayoutJson({ silent: true });
		});

		$(document).on('click', '.wooqr-layout-row__remove', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $row = $(this).closest('.wooqr-layout-row');
			var $list = $row.closest('.wooqr-layout-slot-list');
			if (selected && $row.find(selected).length) {
				selected = null;
				selectedField = null;
				clearInspector();
			}
			$row.remove();
			ensureMinRows($list, 1);
			refreshLayoutJson({ resumeLayout: true });
		});

		$('#wooqr-layout-enabled').on('change', function () {
			syncLayoutPausedBanner();
			if ($(this).is(':checked')) {
				refreshLayoutJson();
			} else {
				refreshPreview();
			}
		});
		$('#wooqr-layout-vertical').on('change', function () {
			setVerticalMode($(this).is(':checked'));
		});
		$('#wooqr-layout-punch').on('change', function () {
			refreshLayoutJson();
		});
		$('#wooqr-layout-hdr-h, #wooqr-layout-ftr-h').on('input change', applyBandHeights);
		$('#wooqr-layout-header-bg, #wooqr-layout-footer-bg').on('input change', applyBandHeights);
		$(document).on('change', '.wooqr-zone-align-v, .wooqr-zone-align-h', function () {
			syncAllAlignMenus();
			refreshLayoutJson();
		});

		$('#wooqr-layout-canvas').on('click', function (e) {
			if (!$(e.target).closest('.wooqr-layout-item').length) {
				clearInspector();
			}
		});

		(function initSplitter() {
			var split = document.getElementById('wooqr-layout-splitter');
			var left = document.getElementById('wooqr-layout-left');
			var mid = document.getElementById('wooqr-layout-mid');
			if (!split || !left || !mid) {
				return;
			}
			var dragging = false;
			split.addEventListener('mousedown', function (e) {
				dragging = true;
				split.classList.add('is-dragging');
				e.preventDefault();
			});
			window.addEventListener('mouseup', function () {
				if (dragging) {
					dragging = false;
					split.classList.remove('is-dragging');
					applyLeftPct(readLeftPct());
					refreshLayoutJson();
				}
			});
			function setSplitPct(pct) {
				applyLeftPct(pct);
			}
			window.addEventListener('mousemove', function (e) {
				if (!dragging) {
					return;
				}
				var rect = mid.getBoundingClientRect();
				setSplitPct(((e.clientX - rect.left) / rect.width) * 100);
			});
			split.tabIndex = 0;
			split.addEventListener('keydown', function (e) {
				if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') {
					return;
				}
				e.preventDefault();
				setSplitPct(readLeftPct() + (e.key === 'ArrowRight' ? 2 : -2));
				refreshLayoutJson();
			});
		})();

		$(document).on('wooqr-label-edit-shown', function () {
			if ($('#wooqr-layout-left').length) {
				refreshLayoutJson();
			}
		});

		initAlignMenus();

		$('#wooqr-add-custom-text').on('click', function () {
			var n = Object.keys(ed.customTexts || {}).length + 1;
			var key = 'text' + n;
			while (ed.customTexts[key]) {
				n += 1;
				key = 'text' + n;
			}
			var name = 'Custom text ' + n;
			ed.customTexts[key] = { name: name, value: name };
			var field = 'text:' + key;
			var $chip = $('<span class="wooqr-layout-chip wooqr-layout-chip--custom" draggable="true" />')
				.attr('data-field', field)
				.attr('data-token', '[' + field + ']')
				.attr('data-text-key', key)
				.attr('data-text-name', name);
			$chip.append($('<span class="wooqr-layout-chip__label" />').text(name));
			$chip.append($('<button type="button" class="wooqr-layout-chip__remove" />').attr('aria-label', 'Remove ' + name).text('×'));
			$('#wooqr-add-custom-text').before($chip);
			placeField('right', field, { textName: name, textKey: key });
			selectField(field, { textName: name });
			renderTokenMap(ed.sample);
			refreshPreview();
		});

		$('#wooqr-add-custom-meta').on('click', function () {
			var n = Object.keys(ed.customMetas || {}).length + 1;
			var key = 'meta' + n;
			while (ed.customMetas[key]) {
				n += 1;
				key = 'meta' + n;
			}
			var name = 'Custom attribute ' + n;
			ed.customMetas[key] = { key: '', name: name };
			var field = 'meta:' + key;
			var $chip = $('<span class="wooqr-layout-chip wooqr-layout-chip--meta" draggable="true" />')
				.attr('data-field', field)
				.attr('data-token', '[' + field + ']')
				.attr('data-meta-key', key)
				.attr('data-meta-name', name);
			$chip.append($('<span class="wooqr-layout-chip__label" />').text(name));
			$chip.append($('<button type="button" class="wooqr-layout-chip__remove" />').attr('aria-label', 'Remove ' + name).text('×'));
			$('#wooqr-add-custom-meta').before($chip);
			placeField('right', field, { metaName: name, metaKey: key });
			selectField(field, { metaName: name, metaKey: key });
			window.setTimeout(function () {
				var $key = $('#wooqr-insp-meta-key');
				if ($key.length) {
					$key.val('').trigger('focus');
				}
			}, 0);
		});

		$('#wooqr-layout-inspector-close').on('click', function () {
			clearInspector();
		});

		$(document).on('click', '#wooqr-layout-custom-chips .wooqr-layout-chip--custom', function (e) {
			if ($(e.target).closest('.wooqr-layout-chip__remove').length) {
				return;
			}
			e.preventDefault();
			var field = $(this).attr('data-field') || '';
			if (field) {
				selectField(field, {
					textName: $(this).attr('data-text-name') || '',
					textKey: $(this).attr('data-text-key') || ''
				});
			}
		});

		$(document).on('click', '#wooqr-layout-custom-chips .wooqr-layout-chip--meta', function (e) {
			if ($(e.target).closest('.wooqr-layout-chip__remove').length) {
				return;
			}
			e.preventDefault();
			var field = $(this).attr('data-field') || '';
			if (field) {
				selectField(field, {
					metaName: $(this).attr('data-meta-name') || '',
					metaKey: $(this).attr('data-meta-key') || ''
				});
			}
		});

		$(document).on('click', '#wooqr-layout-custom-chips .wooqr-layout-chip__remove', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $chip = $(this).closest('.wooqr-layout-chip--custom, .wooqr-layout-chip--meta');
			if ($chip.hasClass('wooqr-layout-chip--meta')) {
				var mkey = $chip.attr('data-meta-key') || '';
				if (mkey) {
					removeCustomMeta(mkey);
				}
				return;
			}
			var key = $chip.attr('data-text-key') || '';
			if (key) {
				removeCustomText(key);
			}
		});

		$('#wqr-preview-product').on('change', function () {
			loadPreviewFromStore($(this).val());
		});
		$(document).on('click', '#wooqr-open-token-map', function (e) {
			e.preventDefault();
			openTokenMapModal();
		});
		$(document).on('click', '#wooqr-token-map-refresh', function (e) {
			e.preventDefault();
			loadPreviewFromStore($('#wqr-preview-product').val());
		});

		var hadLayout = hydrate(ed.layout || null);
		if (!hadLayout) {
			var $left = $('[data-slot="left"] .wooqr-layout-slot-list').empty();
			var $right = $('[data-slot="right"] .wooqr-layout-slot-list').empty();
			$('[data-slot="header"] .wooqr-layout-slot-list').empty();
			$('[data-slot="footer"] .wooqr-layout-slot-list').empty();
			ensureMinRows($('[data-slot="header"] .wooqr-layout-slot-list'), 1);
			ensureMinRows($('[data-slot="footer"] .wooqr-layout-slot-list'), 1);
			if (ed.slug === 'hang-tag') {
				hydrateItemsIntoList($left, [
					{ field: 'brand' },
					{ field: 'title' },
					{ field: 'qr' },
					{ field: 'price' },
					{ field: 'sku' },
					{ field: 'stock' }
				]);
				$('.wooqr-zone-align-h[data-align-slot="left"]').val('center');
				$('.wooqr-zone-align-v[data-align-slot="left"]').val('top');
				$('#wooqr-layout-punch').prop('checked', true);
				$('#wooqr-f-label-width').val(280);
				if (typeof syncLabelSizeDisplayFromPx === 'function') {
					syncLabelSizeDisplayFromPx();
				}
				selectItem(null);
				applyBandHeights({ silent: true });
				syncAllAlignMenus();
				setVerticalMode(true);
			} else {
				hydrateItemsIntoList($left, [
					{ field: 'qr' },
					{ field: 'sku' }
				]);
				hydrateItemsIntoList($right, [
					{ field: 'title' },
					{ field: 'price' },
					{ field: 'stock' }
				]);
				selectItem(null);
				applyBandHeights({ silent: true });
				syncAllAlignMenus();
				refreshLayoutJson();
			}
		} else {
			refreshPreview();
		}
		syncChipUsedState();
		syncStylingVisibility();
		syncLayoutPausedBanner();
		loadPreviewFromStore($('#wqr-preview-product').val());
	}

	$(function () {
		if (!$('#wooqr-label-builder').length || !window.wooqrLabelEditor) {
			return;
		}

		function syncReadouts() {
			['title', 'price', 'brand', 'sku', 'stock'].forEach(function (f) {
				var $r = $('#wooqr-f-' + f + '-size');
				var $n = $('#wooqr-f-' + f + '-size-num');
				if ($r.length && $n.length) {
					$n.val($r.val());
				}
			});
			var $bw = $('#wooqr-f-border-width');
			var $bwn = $('#wooqr-f-border-width-num');
			if ($bw.length && $bwn.length) {
				$bwn.val($bw.val());
			}
			updateLabelSizeHint(
				parseInt($('#wooqr-f-label-width').val(), 10) || 420,
				parseInt($('#wooqr-f-label-height').val(), 10) || 0
			);
			['title', 'price', 'sku', 'stock', 'brand'].forEach(function (f) {
				var $t = $('#wooqr-f-' + f + '-tracking-val');
				if ($t.length) {
					$t.text(($('#wooqr-f-' + f + '-tracking').val() || '0') + 'px');
				}
				var $l = $('#wooqr-f-' + f + '-leading-val');
				if ($l.length) {
					var lv = parseInt($('#wooqr-f-' + f + '-leading').val(), 10) || (f === 'price' ? 110 : 125);
					$l.text((lv / 100).toFixed(2));
				}
			});
		}
		syncReadouts();
		syncLabelSizeDisplayFromPx();
		syncPaddingDisplayFromPx();
		syncQrSizeDisplayFromPx();
		updateUnitSuffixes();
		syncPresetFromDims();
		initColorHexSync();
		['title', 'price', 'brand', 'sku', 'attr', 'custom', 'image'].forEach(function (f) {
			bindPxSizeSync('wooqr-f-' + f + '-size');
		});
		bindPxSizeSync('wooqr-f-border-width');
		initTabs();
		initCodeEditor();
		initLayoutDesigner();
		loadFontsFromControls();
		syncAdvancedHtmlMode();
		if (!layoutIsEnabled()) {
			refreshPreview();
		}

		$('#wooqr-f-label-units').on('click', 'button[data-unit]', function () {
			var unit = $(this).data('unit');
			$('#wooqr-f-label-units button').removeClass('is-on');
			$(this).addClass('is-on');
			$('#wooqr-f-label-size-unit').val(unit);
			syncLabelSizeDisplayFromPx();
			syncPaddingDisplayFromPx();
			syncQrSizeDisplayFromPx();
			updateUnitSuffixes();
			syncPresetFromDims();
		});

		$(document).on('input change', '#wooqr-f-qr-size-display', function () {
			syncQrSizeFromDisplay();
			var $root = $('#wooqr-label-builder');
			var c = applyVars($root);
			applyZones($root);
			renderQr($root, c.qr_size);
		});

		$(document).on('input change', '#wooqr-f-qr-size-range', function () {
			var px = parseInt($(this).val(), 10) || 70;
			$('#wooqr-f-qr-size').val(px);
			syncQrSizeDisplayFromPx();
			var $root = $('#wooqr-label-builder');
			var c = applyVars($root);
			applyZones($root);
			renderQr($root, c.qr_size);
		});

		$(document).on('input change', '#wooqr-f-label-w-display, #wooqr-f-label-h-display', function () {
			syncLabelSizeFromDisplay();
			syncPresetFromDims();
			var $root = $('#wooqr-label-builder');
			var c = applyVars($root);
			applyZones($root);
			renderQr($root, c.qr_size);
		});

		$(document).on('input change', '[id^="wooqr-f-label-pad-"][id$="-display"]', function () {
			syncPaddingFromDisplay();
			var $root = $('#wooqr-label-builder');
			var c = applyVars($root);
			applyZones($root);
			renderQr($root, c.qr_size);
		});

		$('#wooqr-f-label-size-preset').on('change', function () {
			var val = $(this).val();
			if (!val) {
				return;
			}
			var parts = String(val).split('x');
			var unit = $(this).find(':selected').data('unit') || 'mm';
			$('#wooqr-f-label-units button').removeClass('is-on');
			$('#wooqr-f-label-units button[data-unit="' + unit + '"]').addClass('is-on');
			$('#wooqr-f-label-size-unit').val(unit);
			$('#wooqr-f-label-w-display').val(parts[0]);
			$('#wooqr-f-label-h-display').val(parts[1] || '');
			syncLabelSizeFromDisplay();
			updateUnitSuffixes();
			var $root = $('#wooqr-label-builder');
			var c = applyVars($root);
			applyZones($root);
			renderQr($root, c.qr_size);
		});

		$(document).on(
			'input change',
			'#wqr-edit-qr-design, #wooqr-f-qr-size, #wooqr-f-qr-size-range, #wooqr-f-qr-size-display, #wooqr-f-title-size, #wooqr-f-title-size-num, #wooqr-f-price-size, #wooqr-f-price-size-num, #wooqr-f-brand-size, #wooqr-f-brand-size-num, #wooqr-f-sku-size, #wooqr-f-sku-size-num, #wooqr-f-stock-size, #wooqr-f-stock-size-num, #wooqr-f-attr-size, #wooqr-f-attr-size-num, #wooqr-f-custom-size, #wooqr-f-custom-size-num, #wooqr-f-image-size, #wooqr-f-image-size-num, #wooqr-f-border-width, #wooqr-f-border-width-num, #wooqr-f-label-pad-t-display, #wooqr-f-label-pad-r-display, #wooqr-f-label-pad-b-display, #wooqr-f-label-pad-l-display, #wooqr-f-border-color, #wooqr-f-label-bg, #wooqr-f-qr-bg, #wooqr-f-price-color, #wooqr-f-stock-in-bg, #wooqr-f-stock-out-bg, #wooqr-layout-header-bg, #wooqr-layout-footer-bg, #wooqr-layout-header-bg-hex, #wooqr-layout-footer-bg-hex, #wooqr-f-border-color-hex, #wooqr-f-label-bg-hex, #wooqr-f-qr-bg-hex, #wooqr-f-price-color-hex, #wooqr-f-stock-in-bg-hex, #wooqr-f-stock-out-bg-hex, .wooqr-zone-toggle, .wooqr-style-control',
			function () {
				syncReadouts();
				var $root = $('#wooqr-label-builder');
				var c = applyVars($root);
				applyZones($root);
				renderQr($root, c.qr_size);
			}
		);

		$('#wooqr-edit-as-html').on('click', function () {
			if (layoutIsEnabled()) {
				refreshPreview();
			}
			$('#wooqr-layout-enabled').prop('checked', false);
			syncLayoutPausedBanner();
			syncAdvancedHtmlMode();
			refreshPreview();
		});

		$('#wooqr-apply-label-html').on('click', function () {
			$('#wooqr-layout-enabled').prop('checked', false);
			syncLayoutPausedBanner();
			syncAdvancedHtmlMode();
			refreshPreview();
		});

		$('#wooqr-resume-layout').on('click', function () {
			$('#wooqr-layout-enabled').prop('checked', true).trigger('change');
			syncLayoutPausedBanner();
			syncAdvancedHtmlMode();
		});

		$('#wooqr-reset-brand-f').on('click', function () {
			var ed = getEditor();
			if (ed.defaultHtml) {
				$('#wooqr-layout-enabled').prop('checked', false);
				syncLayoutPausedBanner();
				setTemplateHtml(ed.defaultHtml);
				var v = ed.defaultVars || {};
				$('#wooqr-f-qr-size').val(v.qr_size || 70);
				syncQrSizeDisplayFromPx();
				updateUnitSuffixes();
				$('#wooqr-f-price-size').val(v.price_size || 28);
				$('#wooqr-f-price-size-num').val(v.price_size || 28);
				$('#wooqr-f-title-size').val(v.title_size || 15);
				$('#wooqr-f-title-size-num').val(v.title_size || 15);
				$('#wooqr-f-sku-size').val(v.sku_size || 9);
				$('#wooqr-f-sku-size-num').val(v.sku_size || 9);
				$('#wooqr-f-stock-size').val(v.stock_size || 10);
				$('#wooqr-f-stock-size-num').val(v.stock_size || 10);
				$('#wooqr-f-attr-size').val(v.attr_size || v.sku_size || 9);
				$('#wooqr-f-attr-size-num').val(v.attr_size || v.sku_size || 9);
				$('#wooqr-f-custom-size').val(v.custom_size || v.attr_size || v.sku_size || 9);
				$('#wooqr-f-custom-size-num').val(v.custom_size || v.attr_size || v.sku_size || 9);
				$('#wooqr-f-brand-size').val(v.brand_size || 11);
				$('#wooqr-f-brand-size-num').val(v.brand_size || 11);
				$('#wooqr-f-label-width').val(v.label_width || 420);
				$('#wooqr-f-label-height').val(v.label_height || 0);
				$('#wooqr-f-label-size-unit').val(v.label_size_unit || 'mm');
				$('#wooqr-f-label-units button').removeClass('is-on');
				$('#wooqr-f-label-units button[data-unit="' + ($('#wooqr-f-label-size-unit').val() || 'mm') + '"]').addClass('is-on');
				syncLabelSizeDisplayFromPx();
				updateUnitSuffixes();
				PAD_SIDES.forEach(function (side) {
					var key = 'label_pad_' + side;
					var px = typeof v[key] !== 'undefined' ? v[key] : 10;
					$('#wooqr-f-label-pad-' + side).val(px);
				});
				syncPaddingDisplayFromPx();
				syncPresetFromDims();
				$('#wooqr-f-border-width').val(typeof v.border_width !== 'undefined' ? v.border_width : 5);
				$('#wooqr-f-border-width-num').val(typeof v.border_width !== 'undefined' ? v.border_width : 5);
				$('#wooqr-f-border-color').val(v.border_color || '#555555');
				syncColorHexFromSwatch('wooqr-f-border-color');
				$('#wooqr-f-label-bg').val(v.label_bg || '#ececec');
				syncColorHexFromSwatch('wooqr-f-label-bg');
				$('#wooqr-f-qr-bg').val(v.qr_bg || '#ffffff');
				syncColorHexFromSwatch('wooqr-f-qr-bg');
				$('#wooqr-f-price-color').val(v.price_color || '#9b1c1c');
				syncColorHexFromSwatch('wooqr-f-price-color');
				$('#wooqr-f-stock-in-bg').val(v.stock_in_bg || v.stock_bg || '#2e7d32');
				syncColorHexFromSwatch('wooqr-f-stock-in-bg');
				$('#wooqr-f-stock-out-bg').val(v.stock_out_bg || '#c62828');
				syncColorHexFromSwatch('wooqr-f-stock-out-bg');
				var z = ed.defaultZones || {};
				$('.wooqr-zone-toggle').each(function () {
					var zone = $(this).data('zone');
					$(this).prop('checked', z[zone] !== false);
				});
				refreshPreview();
			}
		});

		window.wooqrCollectLabelPayload = function () {
			if (layoutIsEnabled()) {
				refreshPreview();
			}
			return {
				slot: getEditor().slot,
				html: getTemplateHtml(),
				meta: collectMeta()
			};
		};

		function labelToast(msg, isError) {
			var el = document.getElementById('wqr-label-toast');
			if (!el) {
				return;
			}
			el.textContent = msg || '';
			el.classList.toggle('is-error', !!isError);
			el.classList.add('is-on');
			window.setTimeout(function () {
				el.classList.remove('is-on');
				el.classList.remove('is-error');
			}, 2200);
		}

		$('#wooqr-save-label').on('click', function () {
			var ed = getEditor();
			var $status = $('#wooqr-save-status').text('Saving…');
			if (layoutIsEnabled()) {
				refreshPreview(); // ensure Advanced HTML matches layout before save
			}
			var meta = collectMeta();
			var html = getTemplateHtml();

			$.ajax({
				url: ed.ajax,
				method: 'POST',
				dataType: 'json',
				data: {
					action: 'wooqr_save_label',
					nonce: ed.nonce,
					slot: ed.slot,
					custom_id: ed.customId || '',
					payload: JSON.stringify({
						slot: ed.slot,
						custom_id: ed.customId || '',
						html: html,
						meta: meta
					})
				}
			})
				.done(function (res) {
					if (res && res.success) {
						$status.text('Saved.');
						labelToast('Saved.');
						if (res.data && res.data.meta && res.data.meta.name) {
							ed.name = res.data.meta.name;
						}
						if (res.data && res.data.meta && res.data.meta.layout) {
							getEditor().layout = res.data.meta.layout;
						}
					} else {
						var failMsg = (res && res.data && res.data.message) || 'Save failed';
						$status.text(failMsg);
						labelToast(failMsg, true);
					}
				})
				.fail(function (xhr) {
					var failMsg = 'Save failed' + (xhr && xhr.status ? ' (' + xhr.status + ')' : '');
					$status.text(failMsg);
					labelToast(failMsg, true);
				});
		});
	});
})(jQuery);
