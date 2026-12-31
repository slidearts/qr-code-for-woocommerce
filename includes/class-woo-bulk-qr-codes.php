<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action('admin_menu', 'woo_bulk_qr_codes', 15);

/**
 * woo_bulk_qr_codes
 *
 * @return void
 */
function woo_bulk_qr_codes()
{
    add_submenu_page('wooqr', 'Bulk QR Codes', 'Bulk QR Codes', 'manage_woocommerce', 'woo_bulk_qr_codes', 'woo_bulk_qr_codes_callback');
}

add_action('wp_ajax_wooqr_fetch_designs', 'wooqr_fetch_designs');

/**
 * wooqr_fetch_designs
 *
 * @return void
 */
function wooqr_fetch_designs()
{
    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error(array('message' => 'Forbidden'), 403);
    }
    check_ajax_referer('wooqr_fetch_designs', 'nonce');

    $raw = isset($_REQUEST['data']) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['data'] ) ) : '';
    $slot = 1;
    $custom_id = '';
    if (is_string($raw) && 0 === strpos($raw, 'custom-')) {
        $custom_id = sanitize_key(substr($raw, 7));
    } elseif ('' !== $raw && null !== $raw) {
        $slot = absint($raw);
    }

    if (class_exists('WooQR_Label_Templates')) {
        wp_send_json_success(WooQR_Label_Templates::fetch_label_payload($slot, $custom_id));
    }

    $max = 12;
    if ($slot < 1 || $slot > $max) {
        $slot = 1;
    }

    $html = get_option('wooqr_label_' . $slot, '');
    $meta = get_option('wooqr_label_' . $slot . '_meta', array());
    if (!is_array($meta)) {
        $meta = array();
    }

    wp_send_json_success(
        array(
            'slot'      => $slot,
            'custom_id' => '',
            'html'      => (string) $html,
            'meta'      => $meta,
        )
    );
}

/**
 * woo_bulk_qr_codes_callback
 *
 * @return void
 */
function woo_bulk_qr_codes_callback()
{
    if (!current_user_can('manage_woocommerce')) {
        wp_die(esc_html__('You do not have permission to print QR labels.', 'woocommerce-qrc'));
    }
    global $WooQR;

// Print the entire match result

    ?>

    <div class="wrap wooqr-bulk-screen">
    <div class="wooqr-sticky-chrome hide-on-print">
    <div class="fixed-holder">
        <div class="wooqr-bulk-title">
            <p class="wooqr-bulk-kicker"><?php esc_html_e('WooCommerce QR', 'woocommerce-qrc'); ?></p>
            <h1 class="reorder-title"><?php esc_html_e('Bulk Generator', 'woocommerce-qrc'); ?></h1>
            <p class="wooqr-bulk-sub"><?php esc_html_e('Manage QR codes from a single screen.', 'woocommerce-qrc'); ?></p>
        </div>

        <div class="wooqr-intial-action">
        <!-- <input class="primary-button button" type="button" id="wooqr-fetch-cattag" value="Fetch Category/Tag">
    <input class="secondary-button button" type="button" id="wooqr-fetch-selected" value="Fetch Selected Products"> -->

    <ul class="wooqr-nav">
        <li id="wooqr-fetch-all">Fetch All Products</li>
        <li id="wooqr-design-options" data-trigger="#wooqr-print-bar" href="#/design-options"><span class="dashicons dashicons-admin-appearance" ></span></span> Design Options</li>
    </ul>

    <!-- <input class="primary-button button" type="button" id="wooqr-fetch-all" value="Fetch All Products">
    <input class="primary-button button wooqr-button-reset" type="button" id="wooqr-reset-bulk" value="Start Fresh">
    <button id="wooqr-design-options" data-trigger="#wooqr-print-bar" href="#/design-options"  class="button">Design Options </button> -->
</div>
        <div class="wooqr-switch-mode">
            <button id="wooqr-enter-pmode" class="button" type="button"><?php esc_html_e('Print Mode', 'woocommerce-qrc'); ?></button>
            <button id="wooqr-exit-pmode" style="display: none" class="button wooqr-exit" type="button">
                <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                <span class="wooqr-exit-label"><?php esc_html_e('Exit Print Mode', 'woocommerce-qrc'); ?></span>
            </button>
            <div class="wooqr-switch-mode__actions">
                <button id="wooqr-browser-print" style="display: none" class="button" type="button"><?php esc_html_e('Print', 'woocommerce-qrc'); ?></button>
                <button id="wooqr-pmode" style="display: none" class="button button-primary" type="button"><?php esc_html_e('Download PDF', 'woocommerce-qrc'); ?></button>
            </div>
        </div>
    </div>
        <div id="wpr-action-bar">
 <div class="filter-wrap">
             <span class="label"><?php esc_html_e( 'Filter by', 'woocommerce-qrc' ); ?></span>
                <span id="wpr-filter-type-wrap">
                    <select id="wpr-filter-type">
                        <option value="none">Add Product by</option>
                        <option value="category">Categories</option>
                        <option value="tag">Tags</option>
                    </select>
                </span>
                <span id="wpr-categories-wrap" style="display:none">
                <select id="wpr-categories">
                        <option value="all">Select Category</option>
                    </select>
                </span>
                <span id="wpr-tags-wrap" style="display:none">
                <select id="wpr-tags">
                        <option value="all">Select Tag</option>

                    </select>
                </span>
                <span id="wpr-search">
                 </span>
            </div>

            <div class="wooqr-bulk-generate">

            </div>
            <div id="wooqr-search-wrap" class="wooqr-search-wrap">
                <input type="text" name="find-wooqr-pro" id="search-wooqr-pro" placeholder="Add selected products"> <input type="button" value="Search" id="wooqr_search_action" class="primary-button button"/>
                <ul class="wooqr-hide-this" id="wooqr_search_result"></ul>
            </div>
            <span id="wpr-filter-reset"> <button class="button" id="wooqr-reset-bulk">RESET</button> </span>
            <div id="wooqr_loader" class="wooqr-hide-this"> <div class="wooqr-loader-text">Fetching Products...</div></div>
            <p class="wooqr-sheet-summary hide-on-print" id="wooqr-sheet-summary"></p>

        </div>
    </div>
    <div id="wooqr-api">
        <div class="screen-overlay hide-on-print" aria-hidden="true"></div>

        <div id="wooqr-pdf-loader" class="wooqr-pdf-loader wooqr-hide-this" aria-live="polite" role="dialog" aria-modal="true" aria-labelledby="wooqr-pdf-loader-title">
            <div class="wooqr-pdf-loader__box">
                <div class="wooqr-pdf-loader__spin" aria-hidden="true"></div>
                <p id="wooqr-pdf-loader-title" class="wooqr-pdf-loader__text"><?php esc_html_e('Generating PDF…', 'woocommerce-qrc'); ?></p>
                <p class="wooqr-pdf-loader__sub"><?php esc_html_e('Please wait — preparing your label sheet', 'woocommerce-qrc'); ?></p>
                <p class="wooqr-pdf-loader__error" hidden></p>
                <button type="button" class="button wooqr-pdf-loader__dismiss" hidden><?php esc_html_e('Close', 'woocommerce-qrc'); ?></button>
            </div>
        </div>

        <div class="product-grid-container" id="wooqr_pro_grid">
        <div id="wooqr-print-bar" class="hide-on-print offcanvas offcanvas-right" role="dialog" aria-modal="true" aria-labelledby="wooqr-print-bar-title" hidden>
         <button type="button" class="btn-close wooqr-offcanvas-close" aria-label="<?php esc_attr_e('Close design options', 'woocommerce-qrc'); ?>">
            <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
         </button>
         <h3 id="wooqr-print-bar-title"><?php esc_html_e('Design Options', 'woocommerce-qrc'); ?></h3>

           <div class="wooqr-poption">
             <label for="wooqr-label-select"><?php esc_html_e('Label template', 'woocommerce-qrc'); ?></label>
           <select id="wooqr-label-select">
            <?php
            $catalog = class_exists('WooQR_Label_Templates')
                ? WooQR_Label_Templates::catalog()
                : array(
                    1 => array('name' => 'Design 1'),
                    2 => array('name' => 'Design 2'),
                    3 => array('name' => 'Design 3'),
                );
            $default_val = class_exists('WooQR_Label_Templates')
                ? WooQR_Label_Templates::default_select_value()
                : '1';
            foreach ($catalog as $id => $item) {
                $val = (string) (int) $id;
                printf(
                    '<option value="%1$s" %3$s>%2$s</option>',
                    esc_attr($val),
                    esc_html(sprintf('Design %d — %s', (int) $id, isset($item['name']) ? $item['name'] : 'Label')),
                    selected($default_val === $val, true, false)
                );
            }
            if (class_exists('WooQR_Custom_Labels')) {
                $custom_labels = WooQR_Custom_Labels::list_for_select();
                if (!empty($custom_labels)) {
                    echo '<optgroup label="' . esc_attr__('My templates', 'woocommerce-qrc') . '">';
                    foreach ($custom_labels as $custom_row) {
                        $val = 'custom-' . $custom_row['id'];
                        printf(
                            '<option value="%1$s" %3$s>%2$s</option>',
                            esc_attr($val),
                            esc_html($custom_row['name']),
                            selected($default_val === $val, true, false)
                        );
                    }
                    echo '</optgroup>';
                }
            }
            ?>
            </select>
            <p class="description"><?php esc_html_e('Uses the design saved in Label Design. Set the store default under Woo QR → Label Design → Use as default.', 'woocommerce-qrc'); ?></p>
           </div>

        <div class="wooqr-poption">
            <label class="wooqr-sheet-grid-toggle" for="wooqr-expand-variations">
                <input type="checkbox" id="wooqr-expand-variations" />
                <?php esc_html_e('Print each variation as its own label', 'woocommerce-qrc'); ?>
            </label>
            <p class="description"><?php esc_html_e('Variable products stay as one parent label until this is on. Then each variation gets its own sheet cell, with that variation’s SKU, price, attributes, and QR.', 'woocommerce-qrc'); ?></p>
        </div>

        <div class="wooqr-poption">
            <label><?php esc_html_e('Units', 'woocommerce-qrc'); ?></label>
            <div class="wooqr-unit-toggle" id="wooqr-sheet-units">
                <button type="button" class="button is-on" data-unit="mm">mm</button>
                <button type="button" class="button" data-unit="cm">cm</button>
                <button type="button" class="button" data-unit="in">in</button>
            </div>
        </div>

        <div class="wooqr-poption">
            <label for="wooqr-sheet-region"><?php esc_html_e('Media', 'woocommerce-qrc'); ?></label>
            <select id="wooqr-sheet-region">
                <option value="us"><?php esc_html_e('US sheets', 'woocommerce-qrc'); ?></option>
                <option value="eu"><?php esc_html_e('Europe sheets', 'woocommerce-qrc'); ?></option>
                <option value="au"><?php esc_html_e('Australia sheets', 'woocommerce-qrc'); ?></option>
                <option value="iso"><?php esc_html_e('ISO paper', 'woocommerce-qrc'); ?></option>
                <option value="thermal"><?php esc_html_e('Thermal / roll (1-up)', 'woocommerce-qrc'); ?></option>
                <option value="custom"><?php esc_html_e('Custom', 'woocommerce-qrc'); ?></option>
            </select>
            <p class="description" id="wooqr-sheet-region-hint"><?php esc_html_e('Sheet grids for laser/inkjet, or thermal roll stickers printed one-by-one.', 'woocommerce-qrc'); ?></p>
        </div>

        <div class="wooqr-poption" id="wooqr-sheet-preset-wrap">
            <label for="wooqr-sheet-preset" id="wooqr-sheet-preset-label"><?php esc_html_e('Label sheet', 'woocommerce-qrc'); ?></label>
            <select id="wooqr-sheet-preset"></select>
            <p class="description" id="wooqr-sheet-preset-note"></p>
        </div>

        <div class="wooqr-poption wooqr-sheet-custom" id="wooqr-sheet-custom" hidden>
            <label><?php esc_html_e('Custom sheet', 'woocommerce-qrc'); ?></label>
            <div class="wooqr-sheet-custom__grid">
                <label><?php esc_html_e('Width', 'woocommerce-qrc'); ?> <input type="number" step="0.1" id="wooqr-sheet-w" /></label>
                <label><?php esc_html_e('Height', 'woocommerce-qrc'); ?> <input type="number" step="0.1" id="wooqr-sheet-h" /></label>
                <label><?php esc_html_e('Columns', 'woocommerce-qrc'); ?> <input type="number" min="1" max="12" id="wooqr-sheet-cols" value="3" /></label>
                <label><?php esc_html_e('Rows', 'woocommerce-qrc'); ?> <input type="number" min="1" max="20" id="wooqr-sheet-rows" value="10" /></label>
                <label><?php esc_html_e('Gap', 'woocommerce-qrc'); ?> <input type="number" step="0.1" min="0" id="wooqr-sheet-gap" value="0" /></label>
                <label><?php esc_html_e('Page margin', 'woocommerce-qrc'); ?> <input type="number" step="0.1" min="0" id="wooqr-sheet-page-margin" value="5" /></label>
            </div>
        </div>

        <input type="hidden" id="wooqr-grid-margin" name="wooqr-grid-margin" value="0" />
        <input type="hidden" id="wooqr-label-width" name="wooqr-label-width" value="0" />

        <div class="wooqr-poption">
            <label class="wooqr-sheet-grid-toggle">
                <input type="checkbox" id="wooqr-sheet-show-grid" checked />
                <?php esc_html_e('Show label grid in preview', 'woocommerce-qrc'); ?>
            </label>
            <p class="description"><?php esc_html_e('Dotted cells for empty slots. Hidden in Print and never included in the PDF.', 'woocommerce-qrc'); ?></p>
        </div>

        <p class="description" id="wooqr-sheet-fit"></p>
        <p>
            <button type="button" class="button button-primary" id="wooqr-apply-sheet"><?php esc_html_e('Apply sheet', 'woocommerce-qrc'); ?></button>
        </p>

        </div>
  <style>
  .print-qr{display: none !important;}
  #wooqr_pro_grid { text-align: center; }
  #wooqr-data {
    display: block;
    list-style: none;
    margin: 0 auto;
    padding: 16px 0;
    box-sizing: border-box;
  }
  #wooqr-data .pro-item {
    border: none;
    margin: 0;
    background: #fff;
    position: relative;
    font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;
    box-sizing: border-box;
    overflow: hidden;
    break-inside: avoid;
    page-break-inside: avoid;
    width: 100%;
    height: 100%;
  }
  .iqr-image img {
    max-width: 100%;
    height: auto !important;
  }
  span.iid { display: none; }
 </style>
            <div id="wooqr-status"></div>

            <div id="wooqr-data" class="wooqr-sheet-stack show-sheet-grid"></div>

</div>
        </div>
    <?php

}