/* global wcqrc_product */

document.addEventListener("DOMContentLoaded", function () {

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

    function wooqr_fetch_product(pro_page = 1, search_term = "") {

        var woo_rest_query = "";
        if (search_term != "") {
            woo_rest_query = "&search=" + search_term;

            // fetch(wooqr.wp_rest_url+"wc/v3/products?per_page=30&orderby=title&status=publish&order=asc&page="+pro_page+woo_rest_query, requestOptions)

            wooqrFeed({ page: pro_page, search: search_term })
                .then(
                    function (response) {
                        // if (response.status !== 200) {
                        // 	document.getElementById("wooqr-status").innerHTML('Looks like there was a problem. Status Code: ' +
                        // 		response.status);
                        // 	return;
                        // }

                        response.json().then(function (data) {

                            data.products.forEach(p => {
                                let productItem = document.createElement('li');
                                productItem.setAttribute("id", "result_" + p.ID);
                                productItem.setAttribute("class", "wooqr-search-result");
                                productItem.setAttribute("data-proid", p.ID);

                                if (p.type == "variable") {
                                }
                                productItem.appendChild(document.createTextNode(p.post_title));
                                wooqr_search_result.appendChild(productItem);

                            });
                            pro_page += 1;
                            //console.log(pro_page);
                            if ((pro_page <= data.total_pages)) {
                                wooqr_fetch_product(pro_page, search_term);
                            }
                            else {
                                document.getElementById("wooqr_loader").classList.add("wooqr-hide-this");
                            }

                        });
                    }

                )
                .catch(function (err) {
                    document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
                });
        }

    }



    function wooqr_add_product(pid) {

        // var pselect = [];
        // var wooqr_label_container = document.getElementById('wooqr-data'),
        //  wooqr_label_children = wooqr_label_container.getElementsByTagName('li');
        // var i, e, d;
        // for (i = 0; i < wooqr_label_children.length; ++i) {
        //     e = wooqr_label_children[i];
        //     pselect[i] = e.getAttribute('data-proid');
        // }

        // //console.log(pselect);
        // if(pselect.includes(pid)) {
        //     alert("Product already in Preview!");
        //     return false;
        // }


        if (pid != "") {
            wooqrFeed({ include: pid })
                .then(
                    function (response) {
                        // if (response.status !== 200) {
                        // 	document.getElementById("wooqr-status").innerHTML('Looks like there was a problem. Status Code: ' +
                        // 		response.status);
                        // 	return;
                        // }

                        response.json().then(function (data) {

                            //wooqr_search_result.innerHTML="";

                            var p = data.products[0];

                            var label_html = document.getElementById("wooqr-label-code").value;

                            let productItem = document.getElementById('wooqr-label-builder');
                            //  let iCat = [p.categories].map(e => e.map(f => f.slug).join(' '));
                            //    let iTag = [p.tags].map(e => e.map(f => f.slug));
                            // console.log(p);
                            if (p.wooqr_code != "" && typeof p.wooqr_code != "undefined") {
                                var wooqr_image = wooqr.wooqr_folder + p.wooqr_code;
                            }
                            else {
                                var wooqr_image = wooqr.wooqr_plugin + "assets/admin/images/no_qr.svg";

                            }

                            //  productItem.setAttribute("id", "result_"+p.ID);
                            //	productItem.setAttribute("data-tags", iTag);
                            productItem.setAttribute("data-proid", p.ID);
                            //  productItem.className = 'result pro-item product-grid-item product_qrcode_content ptype-'+p.type;
                            let iQR = "<div class='iqr-image'></div>";
                            let iId = "<span class='iid'><a href='" + document.location.origin + "/wp-admin/post.php?post=" + p.ID + "&action=edit'>#" + p.ID + "</a> - " + p.post_type + "</span>";
                            let iName = "<div class='iname bulk_product-qr-code-title'>" + p.post_title + "</div>";
                            let iPrice = "<div class='iprice bulk_product-qr-code-price'>" + p.price + "</div>";
                            let iaction = "<div class='wooqr_actions'><div class='button button-primary print-qr dashicons-before dashicons-print' data-product_id='" + p.ID + "'>Print</div></div>";


                            // content
                            wooqr['qr_options'].text = p.permalink;

                            // Build label markup from [token] placeholders without eval.
                            // URLs (image/permalink) stay raw; everything else is HTML-escaped.
                            var buildLabelHtml = function () {
                                return label_html.replace(/\[([^\]]+)\]/g, function (m, key) {
                                    var raw = p[key];
                                    if (raw === undefined || raw === null) {
                                        return m;
                                    }
                                    if (/^(image|permalink)$/.test(String(key))) {
                                        return String(raw);
                                    }
                                    return window.wooqrEsc(String(raw));
                                });
                            };
                            productItem.innerHTML = "";
                            productItem.innerHTML = buildLabelHtml();
                            //   Appending the post to the container.

                            var qrSlot = productItem.querySelector(".iqr-image");
                            if (qrSlot) {
                                if (window.WooQRRender && typeof WooQRRender.renderInto === 'function') {
                                    WooQRRender.renderInto(qrSlot, p.permalink, 120, '');
                                } else {
                                    qrSlot.appendChild(kjua(wooqr['qr_options']));
                                }
                            }

                        });
                    }

                )
                .catch(function (err) {
                    document.getElementById("wooqr-status").textContent = 'Fetch Error :-S ' + (err && err.message ? err.message : '');
                });
        }

    }

    var wooqr_search_input = document.getElementById("search-wooqr-pro");
    var wooqr_search_result = document.getElementById("wooqr_search_result");
    var wooqr_search_action = document.getElementById("wooqr_search_action");

    document.addEventListener('click', function (e) {
        if (!wooqr_search_result) {
            return;
        }

        if (e.target && e.target.classList.contains("wooqr-search-result")) {
            let pid = e.target.getAttribute('data-proid');
            wooqr_add_product(pid);
            wooqr_search_result.classList.add("wooqr-hide-this");
        }
        if (e.target === wooqr_search_input || e.target == wooqr_search_result) {
            wooqr_search_result.classList.remove("wooqr-hide-this");
        } else {
            wooqr_search_result.classList.add("wooqr-hide-this");
        }

        var tagStyle = document.getElementById("wooqr-tag-style");
        var tagList = document.getElementById("wooqr-tag-list");
        if (e.target && e.target.classList.contains("wooqr-take-back") && tagStyle && tagList) {
            tagStyle.classList.add("wooqr-hide-this");
            tagList.classList.remove("wooqr-hide-this");
        }

        if (e.target && e.target.parentNode && e.target.parentNode.id === "wooqr-tag-list" && tagStyle && tagList) {
            tagStyle.classList.remove("wooqr-hide-this");
            tagList.classList.add("wooqr-hide-this");
        }
    });

    if (wooqr_search_input && wooqr_search_result) {
        const inputHandler = function () {
            if (wooqr_search_input.value.length >= 3) {
                wooqr_search_result.innerHTML = "";
                wooqr_search_result.classList.remove("wooqr-hide-this");
                wooqr_fetch_product(1, wooqr_search_input.value);
            }
        };

        wooqr_search_input.addEventListener('input', inputHandler);
        wooqr_search_input.addEventListener('propertychange', inputHandler);
    }

});


jQuery(document).ready(function ($) {


    var root = document.querySelector(':root');
    var rootStyles = getComputedStyle(root);
    var wooqr_label_width = rootStyles.getPropertyValue('--wooqr-label-width');

    // Custom Print option - Width
    $('#wooqr-label-width').on('input', function (e) {
        let wooqr_lwidth = $("#wooqr-label-width").val();
        root.style.setProperty('--wooqr-label-width', wooqr_lwidth + "px");
    });

    $('#wooqr-grid-padding').on('input', function (e) {
        let gpadding = $("#wooqr-grid-padding").val();
        $("#wooqr-label-builder ").css("padding", gpadding + "px");
    });

    // Legacy label preview (only when old #wooqr-plink search UI exists).
    // New Label Design editor uses wooqr-label-editor.js instead.
    if ($("#wooqr-label-builder").length && $("#wooqr-plink").length && !window.wooqrLabelEditor) {
        let plink = $("#wooqr-plink").val();
        if (plink && typeof wooqr !== "undefined") {
            wooqr['qr_options'].text = plink;
            $(".iqr-image").each(function () {
                if (!this.childNodes.length) {
                    if (window.WooQRRender && typeof WooQRRender.renderInto === 'function') {
                        WooQRRender.renderInto(this, plink, 120, '');
                    } else if (typeof kjua === 'function') {
                        $(this).append(kjua(wooqr['qr_options']));
                    }
                }
            });
        }
        $("#wooqr-select-design").change(function () {
            $("#wlabel-select").submit();
        });
    }


    function toDataURL(src, callback, outputFormat) {
        var img = new Image();
        img.crossOrigin = "Anonymous";
        img.onload = function () {
            var canvas = document.createElement("CANVAS");
            var ctx = canvas.getContext("2d");
            var dataURL;
            canvas.height = this.height;
            canvas.width = this.width;
            ctx.drawImage(this, 0, 0);
            dataURL = canvas.toDataURL(outputFormat);
            callback(dataURL);
        };
        img.src = src;
        if (img.complete || img.complete === undefined) {
            img.src =
                "data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==";
            img.src = src;
        }
    }

    $(document).on("click", ".print-qr", function (event) {
        var qr_img_src = jQuery(this).closest('.product_qrcode_content').find("img").attr("src");

        console.log(qr_img_src);

        var product_id = $(this).data("product_id");
        // console.log(parent_result_id);
        var post_title = jQuery("#original_post_title").val();
        // console.log(post_title);
        if (post_title === undefined) {
            post_title = jQuery("#result_" + product_id + " .bulk_product-qr-code-title").html();
        }
        var post_type = $("#product-type option:selected").val()

        if (post_type === "variable") {
            let variable_title = $(this).closest(".woocommerce_variation").find(" h3 > select").find(":selected").text();
            //console.log(variable_title);
            if (variable_title !== "") {
                post_title = post_title + " - " + variable_title;
            }
        }

        if (!qr_img_src) {
            window.alert('QR image is not ready yet.');
            return;
        }
        var format = 'PNG';
        if (qr_img_src.indexOf('image/jpeg') !== -1 || qr_img_src.indexOf('image/jpg') !== -1) {
            format = 'JPEG';
        }
        var doc = new jsPDF();
        doc.setFontSize(25);
        doc.addImage(qr_img_src, format, 15, 15, 180, 180);
        var lines = doc.splitTextToSize(post_title, 160);
        doc.text(25, 210, lines);
        doc.save(product_id + ".pdf");
        console.log("QR Printed.");

    });

    function wooqrDownloadSize() {
        var n = 800;
        if (window.wooqr_options && wooqr_options.qr_options && wooqr_options.qr_options.size) {
            n = parseInt(wooqr_options.qr_options.size, 10) || 800;
        } else if (window.wooqr && wooqr.qr_options && wooqr.qr_options.size) {
            n = parseInt(wooqr.qr_options.size, 10) || 800;
        }
        return Math.max(256, Math.min(2000, n));
    }

    $(document).on('click', '[data-wooqr-download]', function (event) {
        event.preventDefault();
        var $box = $(this).closest('.product_qrcode_content');
        var slot = $box.find('.product_qrcode').get(0);
        var fmt = String($box.find('select').val() || 'png').toLowerCase();
        if (fmt === 'jpeg') {
            fmt = 'jpg';
        }
        var text = slot ? slot.getAttribute('data-wooqr-text') : '';
        var designId = slot ? (slot.getAttribute('data-wooqr-design') || '') : '';
        var name = slot ? (slot.getAttribute('data-wooqr-filename') || '') : '';
        if (!name) {
            name = 'qr-' + ($(this).data('wooqr-download') || 'code');
        }
        if (!text) {
            window.alert('QR image is not ready yet.');
            return;
        }
        if (!window.WooQRRender || typeof WooQRRender.download !== 'function') {
            window.alert('QR download is not available.');
            return;
        }
        WooQRRender.download(text, designId, wooqrDownloadSize(), fmt, name + '.' + fmt).then(function (ok) {
            if (!ok) {
                window.alert('Could not download the QR image.');
            }
        });
    });


    $(document).on("click", "[data-wooqr-copy]", function (event) {
        var id = $(this).data('wooqr-copy');
        var copyText = document.getElementById("qrshortcode_" + id);
        if (!copyText) {
            return;
        }
        copyText.select();
        copyText.setSelectionRange(0, 99999);
        document.execCommand("copy");
        var $btn = $(this);
        var original = $btn.text();
        $btn.text("Copied");

        setTimeout(function () {
            $btn.text(original || "Copy");
        }, 2000);
    });

    var wooqr_uploader;
    $('#wooqr_upload_button').click(function (e) {
        e.preventDefault();
        //If the uploader object has already been created, reopen the dialog
        if (wooqr_uploader) {
            wooqr_uploader.open();
            return;
        }
        //Extend the wp.media object
        wooqr_uploader = wp.media.frames.file_frame = wp.media({
            title: 'Choose Image',
            button: {
                text: 'Choose Image'
            },
            multiple: false
        });
        //When a file is selected, grab the URL and set it as the text field's value
        wooqr_uploader.on('select', function () {
            attachment = wooqr_uploader.state().get('selection').first().toJSON();
            $('#wooqr_upload_image').val(attachment.url);
            $('#wooqr_upload_image').attr("value", attachment.url);
            $('#wooqr_upload_image').trigger('change');

            //$("#wooqrimg-buffer").attr("src", attachment.url);
            toDataURL(attachment.url, function (base64Img) {
                $("#wooqrimg-buffer").attr("src", base64Img);
            });
        });
        //Open the uploader dialog
        wooqr_uploader.open();
    });


    // Label Design

    $("#wooqr-label-width").on("change input", function () {
        // Getting the current value of width input field
        var currentText = $(this).val();
        // Setting the Label
        $("#wooqr-label-builder").css("width", currentText);
    });

    $("#wooqr-label-height").on("change input", function () {
        // Getting the current value of height input field
        var currentText = $(this).val();
        // Setting the Label
        $("#wooqr-label-builder").css("height", currentText);
    });

    const isInViewport = function (ele) {
        const rect = ele.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    };

    // CodeMirror fights our Label Design editor (val() stays stale; lint noise on [placeholders]).
    if ($('#wooqr-label-code').length && !window.wooqrLabelEditor && typeof wp !== 'undefined' && wp.codeEditor) {
        wp.codeEditor.initialize($('#wooqr-label-code'), cm_settings);
    }

});