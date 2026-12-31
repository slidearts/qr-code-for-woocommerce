<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WooQRAdminPanel
 */
class WooQRAdminPanel
{

    private $wooqr_options;

    public function __construct()
    {
        add_action('admin_menu', array($this, 'wooqr_add_plugin_page'));
        add_action('admin_init', array($this, 'wooqr_page_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_script'), 10);
        add_action('in_admin_header', array($this, 'hide_foreign_admin_notices'), 1000);
        add_action('admin_head', array($this, 'print_plugin_screen_notice_css'));
        add_action('wp_ajax_wooqr_save_label', array($this, 'ajax_save_label'));
        add_action('wp_ajax_wooqr_save_qr_design', array($this, 'ajax_save_qr_design'));
        add_action('wp_ajax_wooqr_delete_qr_design', array($this, 'ajax_delete_qr_design'));
        add_action('wp_ajax_wooqr_set_active_qr_design', array($this, 'ajax_set_active_qr_design'));
        add_action('wp_ajax_wooqr_get_qr_designs', array($this, 'ajax_get_qr_designs'));
        add_action('wp_ajax_wooqr_duplicate_qr_design', array($this, 'ajax_duplicate_qr_design'));
        add_action('wp_ajax_wooqr_set_default_label_slot', array($this, 'ajax_set_default_label_slot'));
        add_action('wp_ajax_wooqr_duplicate_label', array($this, 'ajax_duplicate_label'));
        add_action('wp_ajax_wooqr_delete_custom_label', array($this, 'ajax_delete_custom_label'));
        add_action('wp_ajax_wooqr_label_preview_product', array($this, 'ajax_label_preview_product'));
        add_action('wp_ajax_wooqr_label_preview_meta', array($this, 'ajax_label_preview_meta'));
        add_action('wp_ajax_wooqr_import_label', array($this, 'ajax_import_label'));
        add_action('wp_ajax_wooqr_import_qr_designs', array($this, 'ajax_import_qr_designs'));
        if (class_exists('WooQR_QR_Designs')) {
            WooQR_QR_Designs::get_store();
        }
        if (!get_option('wooqr_option_name')) {
            $default = array('render' => 'image', 'size' => '700', 'crisp' => 'true', 'fill' => '#333333', 'back' => '#ffffff', 'minVersion' => '1', 'ecLevel' => 'H', 'quiet' => '1', 'rounded' => '100', 'mode' => 'plain', 'mSize' => '20', 'mPosX' => '50', 'mPosY' => '50', 'label' => 'QR Code', 'fontname' => 'Lato', 'fontcolor' => '#ff9818');
            update_option('wooqr_option_name', $default);
        }
        if (class_exists('WooQR_Label_Templates')) {
            WooQR_Label_Templates::maybe_seed();
            WooQR_Label_Templates::ensure_design_2();
            WooQR_Label_Templates::ensure_extra_designs();
        }
    }

    /**
     * Decode a JSON request field. Non-strings are ignored so PHP 8 does not TypeError.
     *
     * @param string $key POST key.
     * @return array<string,mixed>|null
     */
    private function request_json($key)
    {
        if (!isset($_POST[$key])) {
            return null;
        }
        $raw = wp_unslash($_POST[$key]);
        if (!is_string($raw) || '' === $raw) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * AJAX: save label HTML + meta.
     */
    public function ajax_save_label()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_save_label', 'nonce');
        if (defined('WOOQR_FREE') && WOOQR_FREE) {
            wp_send_json_error(array('message' => __('Custom labels need Pro.', 'woocommerce-qrc')), 403);
        }

        $custom_id = isset($_POST['custom_id']) ? sanitize_key((string) wp_unslash($_POST['custom_id'])) : '';
        $slot = isset($_POST['slot']) ? absint($_POST['slot']) : 1;
        $max  = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::MAX_SLOTS : 12;
        if ($slot < 1 || $slot > $max) {
            $slot = 1;
        }

        $raw_meta = array();
        $html     = '';

        // Prefer JSON payload (nested HTML / style attrs survive reliably).
        $payload = $this->request_json('payload');
        if (is_array($payload)) {
                $html     = isset($payload['html']) ? (string) $payload['html'] : '';
                $raw_meta = isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : array();
                if (isset($payload['slot'])) {
                    $slot = absint($payload['slot']);
                    if ($slot < 1 || $slot > $max) {
                        $slot = 1;
                    }
                }
                if (!empty($payload['custom_id'])) {
                    $custom_id = sanitize_key((string) $payload['custom_id']);
                }
        }
        if ('' === $html && isset($_POST['html'])) {
            $html = (string) wp_unslash($_POST['html']);
        }
        if (empty($raw_meta) && isset($_POST['meta']) && is_array($_POST['meta'])) {
            $raw_meta = wp_unslash($_POST['meta']);
        }

        // Keep structure/classes; do not use wp_kses_post.
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
        $html = preg_replace('#\son\w+\s*=\s*("|\').*?\1#i', '', $html);
        if ('' === trim(wp_strip_all_tags($html)) && false === strpos($html, 'iqr-image')) {
            wp_send_json_error(array('message' => 'Empty template'));
        }

        if (!$custom_id) {
            $option_key = 'wooqr_label_' . $slot;
            update_option($option_key, $html, false);
            $stored = get_option($option_key, null);
            if (!is_string($stored) || $stored !== $html) {
                update_option($option_key, wp_slash($html), false);
                $stored = get_option($option_key, null);
                if (is_string($stored)) {
                    $stored = wp_unslash($stored);
                }
                if (!is_string($stored) || $stored !== $html) {
                    wp_send_json_error(array('message' => 'Could not persist template HTML'));
                }
            }
        }

        $meta = array();
        if (!empty($raw_meta) && is_array($raw_meta)) {
            $raw     = $raw_meta;
            $catalog = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::catalog() : array();
            $info    = isset($catalog[$slot]) ? $catalog[$slot] : array('name' => 'Brand Card', 'slug' => 'brand-f');
            $meta    = array(
                'name'  => ! empty($raw['name']) ? sanitize_text_field($raw['name']) : $info['name'],
                'slug'  => $info['slug'],
                'vars'  => array(
                    'qr_size'       => isset($raw['vars']['qr_size']) ? absint($raw['vars']['qr_size']) : 70,
                    'price_size'    => isset($raw['vars']['price_size']) ? absint($raw['vars']['price_size']) : 28,
                    'brand_size'    => isset($raw['vars']['brand_size']) ? absint($raw['vars']['brand_size']) : 11,
                    'title_size'    => isset($raw['vars']['title_size']) ? absint($raw['vars']['title_size']) : 15,
                    'label_width'   => isset($raw['vars']['label_width']) ? absint($raw['vars']['label_width']) : 420,
                    'label_height'  => isset($raw['vars']['label_height']) ? absint($raw['vars']['label_height']) : 0,
                    'label_size_unit' => (isset($raw['vars']['label_size_unit']) && in_array($raw['vars']['label_size_unit'], array('mm', 'cm', 'in', 'px'), true)) ? $raw['vars']['label_size_unit'] : 'mm',
                    'label_pad_t'     => isset($raw['vars']['label_pad_t']) ? absint($raw['vars']['label_pad_t']) : 10,
                    'label_pad_r'     => isset($raw['vars']['label_pad_r']) ? absint($raw['vars']['label_pad_r']) : 10,
                    'label_pad_b'     => isset($raw['vars']['label_pad_b']) ? absint($raw['vars']['label_pad_b']) : 10,
                    'label_pad_l'     => isset($raw['vars']['label_pad_l']) ? absint($raw['vars']['label_pad_l']) : 10,
                    'border_width'  => isset($raw['vars']['border_width']) ? absint($raw['vars']['border_width']) : 5,
                    'border_color'  => isset($raw['vars']['border_color']) ? sanitize_hex_color($raw['vars']['border_color']) : '#555555',
                    'label_bg'      => isset($raw['vars']['label_bg']) ? sanitize_hex_color($raw['vars']['label_bg']) : '#ececec',
                    'qr_bg'         => isset($raw['vars']['qr_bg']) ? sanitize_hex_color($raw['vars']['qr_bg']) : '#ffffff',
                    'price_color'   => isset($raw['vars']['price_color']) ? sanitize_hex_color($raw['vars']['price_color']) : '#9b1c1c',
                    'stock_bg'      => isset($raw['vars']['stock_in_bg']) ? sanitize_hex_color($raw['vars']['stock_in_bg']) : (isset($raw['vars']['stock_bg']) ? sanitize_hex_color($raw['vars']['stock_bg']) : '#2e7d32'),
                    'stock_in_bg'   => isset($raw['vars']['stock_in_bg']) ? sanitize_hex_color($raw['vars']['stock_in_bg']) : (isset($raw['vars']['stock_bg']) ? sanitize_hex_color($raw['vars']['stock_bg']) : '#2e7d32'),
                    'stock_out_bg'  => isset($raw['vars']['stock_out_bg']) ? sanitize_hex_color($raw['vars']['stock_out_bg']) : '#c62828',
                ),
                'zones' => array(
                    'brand' => !empty($raw['zones']['brand']),
                    'title' => !empty($raw['zones']['title']),
                    'price' => !empty($raw['zones']['price']),
                    'sku'   => !empty($raw['zones']['sku']),
                    'stock' => !empty($raw['zones']['stock']),
                    'qr'    => !empty($raw['zones']['qr']),
                ),
                'layout'         => self::sanitize_label_layout(isset($raw['layout']) ? $raw['layout'] : null),
                'layout_version' => 4,
                'user_modified'  => 1,
                'qr_design_id'   => self::sanitize_qr_design_id(isset($raw['qr_design_id']) ? $raw['qr_design_id'] : ''),
                'custom_texts'   => self::sanitize_custom_texts(isset($raw['custom_texts']) ? $raw['custom_texts'] : array()),
                'custom_metas'   => self::sanitize_custom_metas(isset($raw['custom_metas']) ? $raw['custom_metas'] : array()),
            );
            $meta['vars']['sku_size']  = isset($raw['vars']['sku_size']) ? absint($raw['vars']['sku_size']) : 9;
            $meta['vars']['attr_size'] = isset($raw['vars']['attr_size'])
                ? absint($raw['vars']['attr_size'])
                : (isset($raw['vars']['sku_size']) ? absint($raw['vars']['sku_size']) : 9);
            $meta['vars']['custom_size'] = isset($raw['vars']['custom_size'])
                ? absint($raw['vars']['custom_size'])
                : (isset($raw['vars']['attr_size']) ? absint($raw['vars']['attr_size']) : $meta['vars']['attr_size']);
            $meta['vars'] = self::sanitize_field_typography(array_merge(
                isset($raw['vars']) && is_array($raw['vars']) ? $raw['vars'] : array(),
                $meta['vars']
            ));
            // Re-assert core chrome / size keys after typography merge.
            $meta['vars']['qr_size']      = isset($raw['vars']['qr_size']) ? absint($raw['vars']['qr_size']) : 70;
            $meta['vars']['price_size']   = isset($raw['vars']['price_size']) ? absint($raw['vars']['price_size']) : 28;
            $meta['vars']['brand_size']   = isset($raw['vars']['brand_size']) ? absint($raw['vars']['brand_size']) : 11;
            $meta['vars']['title_size']   = isset($raw['vars']['title_size']) ? absint($raw['vars']['title_size']) : 15;
            $meta['vars']['sku_size']     = isset($raw['vars']['sku_size']) ? absint($raw['vars']['sku_size']) : 9;
            $meta['vars']['attr_size']    = isset($raw['vars']['attr_size'])
                ? absint($raw['vars']['attr_size'])
                : $meta['vars']['sku_size'];
            if ($meta['vars']['attr_size'] < 8) {
                $meta['vars']['attr_size'] = 8;
            }
            if ($meta['vars']['attr_size'] > 36) {
                $meta['vars']['attr_size'] = 36;
            }
            $meta['vars']['custom_size'] = isset($raw['vars']['custom_size'])
                ? absint($raw['vars']['custom_size'])
                : $meta['vars']['attr_size'];
            if ($meta['vars']['custom_size'] < 8) {
                $meta['vars']['custom_size'] = 8;
            }
            if ($meta['vars']['custom_size'] > 36) {
                $meta['vars']['custom_size'] = 36;
            }
            $meta['vars']['image_size']   = isset($raw['vars']['image_size']) ? absint($raw['vars']['image_size']) : 72;
            $stock_size = isset($raw['vars']['stock_size']) ? absint($raw['vars']['stock_size']) : 10;
            $meta['vars']['stock_size']   = max(8, min(24, $stock_size ? $stock_size : 10));
            $meta['vars']['label_width']  = isset($raw['vars']['label_width']) ? absint($raw['vars']['label_width']) : 420;
            $meta['vars']['label_height'] = isset($raw['vars']['label_height']) ? absint($raw['vars']['label_height']) : 0;
            $unit = isset($raw['vars']['label_size_unit']) ? sanitize_key($raw['vars']['label_size_unit']) : 'mm';
            $meta['vars']['label_size_unit'] = in_array($unit, array('mm', 'cm', 'in', 'px'), true) ? $unit : 'mm';
            foreach (array('t', 'r', 'b', 'l') as $pad_side) {
                $pad_key = 'label_pad_' . $pad_side;
                $pad_val = isset($raw['vars'][$pad_key]) ? absint($raw['vars'][$pad_key]) : 10;
                $meta['vars'][$pad_key] = max(0, min(200, $pad_val));
            }
            $meta['vars']['border_width'] = isset($raw['vars']['border_width']) ? absint($raw['vars']['border_width']) : 5;
            $meta['vars']['border_color'] = !empty($raw['vars']['border_color']) ? (sanitize_hex_color($raw['vars']['border_color']) ?: '#555555') : '#555555';
            $meta['vars']['label_bg']     = !empty($raw['vars']['label_bg']) ? (sanitize_hex_color($raw['vars']['label_bg']) ?: '#ececec') : '#ececec';
            $meta['vars']['qr_bg']        = !empty($raw['vars']['qr_bg']) ? (sanitize_hex_color($raw['vars']['qr_bg']) ?: '#ffffff') : '#ffffff';
            $meta['vars']['price_color']  = !empty($raw['vars']['price_color']) ? (sanitize_hex_color($raw['vars']['price_color']) ?: '#9b1c1c') : '#9b1c1c';
            $stock_in = !empty($raw['vars']['stock_in_bg']) ? sanitize_hex_color($raw['vars']['stock_in_bg']) : '';
            if (!$stock_in && !empty($raw['vars']['stock_bg'])) {
                $stock_in = sanitize_hex_color($raw['vars']['stock_bg']);
            }
            $meta['vars']['stock_in_bg']  = $stock_in ? $stock_in : '#2e7d32';
            $meta['vars']['stock_bg']     = $meta['vars']['stock_in_bg'];
            $stock_out = !empty($raw['vars']['stock_out_bg']) ? sanitize_hex_color($raw['vars']['stock_out_bg']) : '';
            $meta['vars']['stock_out_bg'] = $stock_out ? $stock_out : '#c62828';
            if (empty($meta['vars']['title_color'])) {
                $meta['vars']['title_color'] = '#111111';
            }
            if (empty($meta['vars']['sku_color'])) {
                $meta['vars']['sku_color'] = '#333333';
            }
            if (empty($meta['vars']['attr_color'])) {
                $meta['vars']['attr_color'] = '#333333';
            }
            if (empty($meta['vars']['custom_color'])) {
                $meta['vars']['custom_color'] = '#333333';
            }
            if (empty($meta['vars']['stock_color'])) {
                $meta['vars']['stock_color'] = '#ffffff';
            }
            if (empty($meta['vars']['brand_color'])) {
                $meta['vars']['brand_color'] = '#111111';
            }
            // Keep price customize-color in sync with the main price color control.
            if (!empty($meta['vars']['price_color'])) {
                // price_color is the source of truth for price text.
            }
            if ($meta['vars']['label_width'] < 80) {
                $meta['vars']['label_width'] = 80;
            }
            if ($meta['vars']['label_width'] > 1200) {
                $meta['vars']['label_width'] = 1200;
            }
            if ($meta['vars']['label_height'] > 1200) {
                $meta['vars']['label_height'] = 1200;
            }
            if ($meta['vars']['border_width'] > 24) {
                $meta['vars']['border_width'] = 24;
            }
            if (!$custom_id) {
                update_option('wooqr_label_' . $slot . '_meta', $meta, false);
            }
        }

        if ($custom_id && class_exists('WooQR_Custom_Labels')) {
            $saved = WooQR_Custom_Labels::save($custom_id, $html, $meta);
            if (is_wp_error($saved)) {
                wp_send_json_error(array('message' => $saved->get_error_message()));
            }
            wp_send_json_success(array(
                'custom_id' => $custom_id,
                'meta'      => $meta,
                'bytes'     => strlen($html),
            ));
        }

        wp_send_json_success(array(
            'slot'  => $slot,
            'meta'  => $meta,
            'bytes' => strlen($html),
        ));
    }

    /**
     * Allowed font stacks for Simple mode typography.
     *
     * @return array{system: array<string,string>, google: array<string,string>}
     */
    public static function label_font_groups()
    {
        return array(
            'system' => array(
                'inherit'   => 'Default',
                'helvetica' => 'Helvetica / Arial',
                'georgia'   => 'Georgia',
                'system'    => 'System UI',
                'mono'      => 'Monospace',
            ),
            // WordPress core has no Google Fonts picker for plugins; curated list (loaded on demand).
            'google' => array(
                'Inter'             => 'Inter',
                'Lato'              => 'Lato',
                'Roboto'            => 'Roboto',
                'Open Sans'         => 'Open Sans',
                'Montserrat'        => 'Montserrat',
                'Poppins'           => 'Poppins',
                'Nunito'            => 'Nunito',
                'Raleway'           => 'Raleway',
                'Oswald'            => 'Oswald',
                'Source Sans 3'     => 'Source Sans 3',
                'Work Sans'         => 'Work Sans',
                'Ubuntu'            => 'Ubuntu',
                'Merriweather'      => 'Merriweather',
                'Playfair Display'  => 'Playfair Display',
                'PT Sans'           => 'PT Sans',
                'Noto Sans'         => 'Noto Sans',
            ),
        );
    }

    /**
     * Flat font choices (key => label).
     *
     * @return array
     */
    private static function label_font_choices()
    {
        $groups = self::label_font_groups();
        return array_merge($groups['system'], $groups['google']);
    }

    /**
     * Whether a font key is a Google family (not a system preset).
     *
     * @param string $key Font key.
     * @return bool
     */
    private static function is_google_font_key($key)
    {
        $groups = self::label_font_groups();
        return isset($groups['google'][$key]);
    }

    /**
     * Map font key → CSS font-family.
     *
     * @param string $key Font key.
     * @return string
     */
    private static function font_family_css($key)
    {
        switch ($key) {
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
                if (self::is_google_font_key($key)) {
                    return '"' . $key . '", sans-serif';
                }
                return 'inherit';
        }
    }

    /**
     * Sanitize typography keys on label vars.
     *
     * @param array $vars Incoming vars.
     * @return array
     */
    private static function sanitize_field_typography($vars)
    {
        if (!is_array($vars)) {
            $vars = array();
        }
        $fields = array('title', 'price', 'sku', 'attr', 'custom', 'stock', 'brand');
        foreach ($fields as $field) {
            $fk = $field . '_font';
            $wk = $field . '_weight';
            $ck = $field . '_color';
            $tk = $field . '_transform';
            $lk = $field . '_tracking';
            $lh = $field . '_leading';
            $sk = $field . '_style';

            $font = isset($vars[$fk]) ? $vars[$fk] : 'inherit';
            $font = is_string($font) ? $font : 'inherit';
            // Allow system keys or curated Google family names.
            if (!isset(self::label_font_choices()[$font])) {
                $font = 'inherit';
            }
            $vars[$fk] = $font;

            $weight = isset($vars[$wk]) ? absint($vars[$wk]) : ($field === 'price' ? 800 : ($field === 'title' ? 600 : 400));
            if ($weight < 300) {
                $weight = 300;
            }
            if ($weight > 900) {
                $weight = 900;
            }
            $vars[$wk] = $weight;

            if (isset($vars[$ck]) && $vars[$ck]) {
                $color = sanitize_hex_color($vars[$ck]);
                $vars[$ck] = $color ? $color : '';
            } else {
                $vars[$ck] = '';
            }

            $transform = isset($vars[$tk]) ? sanitize_key($vars[$tk]) : 'none';
            $vars[$tk] = in_array($transform, array('none', 'uppercase', 'lowercase', 'capitalize'), true) ? $transform : 'none';

            $track = isset($vars[$lk]) ? absint($vars[$lk]) : 0;
            if ($track > 8) {
                $track = 8;
            }
            $vars[$lk] = $track;

            // Line height as percent of font size (100 = 1.0, 200 = 2.0).
            $leading = isset($vars[$lh]) ? absint($vars[$lh]) : ($field === 'price' ? 110 : 125);
            if ($leading < 80) {
                $leading = 80;
            }
            if ($leading > 220) {
                $leading = 220;
            }
            $vars[$lh] = $leading;

            $style = isset($vars[$sk]) ? sanitize_key($vars[$sk]) : 'normal';
            $vars[$sk] = in_array($style, array('normal', 'italic'), true) ? $style : 'normal';
        }
        return $vars;
    }

    /**
     * Inline Lucide-style SVG icon (stroke, no external deps).
     *
     * @param string $name Icon key.
     * @param int    $size Pixel size.
     * @return string Markup.
     */
    private function wqr_lucide_icon($name, $size = 14)
    {
        $paths = array(
            'align-left'                    => '<line x1="21" x2="3" y1="6" y2="6"/><line x1="15" x2="3" y1="12" y2="12"/><line x1="17" x2="3" y1="18" y2="18"/>',
            'align-center'                  => '<line x1="21" x2="3" y1="6" y2="6"/><line x1="17" x2="7" y1="12" y2="12"/><line x1="19" x2="5" y1="18" y2="18"/>',
            'align-right'                   => '<line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="9" y1="12" y2="12"/><line x1="21" x2="7" y1="18" y2="18"/>',
            'align-between'                 => '<line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="9" y1="12" y2="12"/><line x1="15" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/>',
            'align-vertical-justify-start'  => '<rect width="14" height="6" x="5" y="3" rx="2"/><rect width="10" height="6" x="7" y="15" rx="2"/><path d="M2 21h20"/>',
            'align-vertical-justify-center' => '<rect width="14" height="6" x="5" y="7" rx="2"/><rect width="10" height="6" x="7" y="15" rx="2"/><path d="M2 21h20"/>',
            'align-vertical-justify-end'    => '<rect width="14" height="6" x="5" y="11" rx="2"/><rect width="10" height="6" x="7" y="15" rx="2"/><path d="M2 21h20"/>',
            'arrow-up-to-line'              => '<path d="M12 17V3"/><path d="m6 11 6-6 6 6"/><path d="M19 21H5"/>',
            'arrow-down-to-line'            => '<path d="M12 7v14"/><path d="m18 13-6 6-6-6"/><path d="M5 21h14"/>',
            'move-vertical'                 => '<path d="M12 2v20"/><path d="m8 18 4 4 4-4"/><path d="m8 6 4-4 4 4"/>',
            'x'                             => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        );
        if (!isset($paths[$name])) {
            return '';
        }
        return sprintf(
            '<svg class="wqr-icon" xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
            absint($size),
            $paths[$name]
        );
    }

    /**
     * Map layout align axis/value to Lucide icon name.
     *
     * @param string $axis h|v.
     * @param string $value Alignment value.
     * @return string
     */
    private function wqr_align_icon_name($axis, $value)
    {
        if ('h' === $axis) {
            $map = array(
                'left'    => 'align-left',
                'center'  => 'align-center',
                'right'   => 'align-right',
                'between' => 'align-between',
            );
            return isset($map[$value]) ? $map[$value] : 'align-left';
        }
        $map = array(
            'top'    => 'arrow-up-to-line',
            'center' => 'move-vertical',
            'bottom' => 'arrow-down-to-line',
        );
        return isset($map[$value]) ? $map[$value] : 'align-vertical-justify-start';
    }

    /**
     * Summary row for styling field accordions (title left, enable toggle right).
     *
     * @param string $zone    Field zone key.
     * @param string $title   Visible field name.
     * @param bool   $checked Whether the zone is enabled.
     */
    private function render_zone_field_acc_summary($zone, $title, $checked)
    {
        ?>
        <span class="wooqr-field-zone-acc__title"><?php echo esc_html($title); ?></span>
        <label class="wooqr-field-zone-acc__enable" onclick="event.stopPropagation();">
            <span class="wooqr-field-zone-acc__enable-text"><?php esc_html_e('Enable', 'woocommerce-qrc'); ?></span>
            <input type="checkbox" class="wooqr-zone-toggle" data-zone="<?php echo esc_attr($zone); ?>" <?php checked($checked); ?> aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field label */ __('Enable %s', 'woocommerce-qrc'), $title)); ?>" />
        </label>
        <?php
    }

    /**
     * Compact color swatch + hex readout.
     *
     * @param string $id    Input id (color).
     * @param string $label Visible label.
     * @param string $value Hex color.
     * @param string $layout default|inline|stacked — stacked = label above, controls left.
     */
    private function render_color_swatch($id, $label, $value, $layout = 'default')
    {
        $value = $value ? $value : '#ffffff';
        $class = 'wqr-color-field';
        if ('inline' === $layout) {
            $class .= ' wqr-color-field--inline';
        } elseif ('stacked' === $layout) {
            $class .= ' wqr-color-field--stacked';
        }
        ?>
        <div class="<?php echo esc_attr($class); ?>">
            <span class="wqr-field__label"><?php echo esc_html($label); ?></span>
            <div class="wqr-color-field__row">
                <input type="color" class="wqr-color-field__swatch" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($value); ?>" aria-label="<?php echo esc_attr($label); ?>" />
                <input type="text" class="wqr-color-field__hex wqr-control" id="<?php echo esc_attr($id); ?>-hex" value="<?php echo esc_attr(strtoupper($value)); ?>" maxlength="7" spellcheck="false" autocomplete="off" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: color field label */ __('%s hex', 'woocommerce-qrc'), $label)); ?>" />
            </div>
        </div>
        <?php
    }

    /**
     * Inline px size: label · number · px · slider on one row.
     *
     * @param string $id    Base id (range input); number input gets -num suffix.
     * @param string $label Field label.
     * @param int    $value Current px value.
     * @param int    $min   Range min.
     * @param int    $max   Range max.
     */
    private function render_px_size_control($id, $label, $value, $min, $max)
    {
        $value = absint($value);
        ?>
        <div class="wqr-size-row">
            <span class="wqr-size-row__label"><?php echo esc_html($label); ?></span>
            <input type="number" class="wqr-control wqr-size-row__num" id="<?php echo esc_attr($id); ?>-num" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" value="<?php echo esc_attr($value); ?>" aria-label="<?php echo esc_attr($label); ?>" />
            <span class="wqr-size-row__unit">px</span>
            <input type="range" class="wqr-size-row__range" id="<?php echo esc_attr($id); ?>" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" value="<?php echo esc_attr($value); ?>" aria-label="<?php echo esc_attr($label); ?>" />
        </div>
        <?php
    }

    /**
     * Inline dimension using the top-bar label unit (width/height).
     *
     * @param string $display_id Display input id.
     * @param string $label      Field label.
     * @param string $value      Display value.
     * @param string $placeholder Optional placeholder.
     */
    private function render_inline_dim_control($display_id, $label, $value, $placeholder = '')
    {
        ?>
        <div class="wqr-dim-field">
            <span class="wqr-dim-field__label"><?php echo esc_html($label); ?> <span class="wqr-unit-suffix" data-unit-for="label"></span></span>
            <input type="number" class="wqr-control wqr-dim-field__input" id="<?php echo esc_attr($display_id); ?>" min="0" step="0.01" value="<?php echo esc_attr($value); ?>"<?php echo $placeholder ? ' placeholder="' . esc_attr($placeholder) . '"' : ''; ?> aria-label="<?php echo esc_attr($label); ?>" />
        </div>
        <?php
    }

    /**
     * Default inner padding for labels (px) — replaces legacy CSS padding on layout mid zone.
     *
     * @return int
     */
    private static function default_label_pad_px()
    {
        return 10;
    }

    /**
     * Ensure label padding vars exist with sane defaults.
     *
     * @param array $vars Label vars.
     * @return array
     */
    private static function normalize_label_pad_vars($vars)
    {
        if (!is_array($vars)) {
            return $vars;
        }
        $default = self::default_label_pad_px();
        foreach (array('t', 'r', 'b', 'l') as $side) {
            $key = 'label_pad_' . $side;
            if (!isset($vars[$key])) {
                $vars[$key] = $default;
            } else {
                $vars[$key] = max(0, min(200, absint($vars[$key])));
            }
        }
        return $vars;
    }

    /**
     * Convert stored px to display value for a label dimension unit.
     *
     * @param int    $px   Pixels.
     * @param string $unit mm|cm|in|px.
     * @return float|string
     */
    private function px_to_label_unit_display($px, $unit)
    {
        $px = absint($px);
        $px_per_mm = 96 / 25.4;
        if ('cm' === $unit) {
            return round($px / ($px_per_mm * 10), 2);
        }
        if ('in' === $unit) {
            return round($px / 96, 3);
        }
        if ('px' === $unit) {
            return $px;
        }
        return round($px / $px_per_mm, 2);
    }

    /**
     * Match current label dimensions to a preset option value.
     *
     * @param int    $lw_px Label width px.
     * @param int    $lh_px Label height px.
     * @return string Preset value or empty.
     */
    private function match_label_size_preset($lw_px, $lh_px)
    {
        $presets = array(
            '66.675x25.4' => array(66.675, 25.4, 'mm'),
            '101.6x50.8'  => array(101.6, 50.8, 'mm'),
            '63.5x38.1'   => array(63.5, 38.1, 'mm'),
            '70x36'       => array(70, 36, 'mm'),
            '50x30'       => array(50, 30, 'mm'),
            '40x40'       => array(40, 40, 'mm'),
        );
        $px_per_mm = 96 / 25.4;
        $w_mm      = $lw_px / $px_per_mm;
        $h_mm      = $lh_px / $px_per_mm;
        foreach ($presets as $key => $p) {
            if (abs($w_mm - $p[0]) < 0.6 && abs($h_mm - $p[1]) < 0.6) {
                return $key;
            }
        }
        return '';
    }

    /**
     * Padding grid (top/right/bottom/left) using top-bar unit.
     *
     * @param array  $vars      Label vars.
     * @param string $size_unit Active unit.
     */
    private function render_label_padding_grid($vars, $size_unit)
    {
        $sides = array(
            't' => __('Top', 'woocommerce-qrc'),
            'r' => __('Right', 'woocommerce-qrc'),
            'b' => __('Bottom', 'woocommerce-qrc'),
            'l' => __('Left', 'woocommerce-qrc'),
        );
        ?>
        <div class="wqr-inline-row-grid wqr-inline-row-grid--padding">
            <?php foreach ($sides as $side => $label) :
                $px = absint(isset($vars['label_pad_' . $side]) ? $vars['label_pad_' . $side] : self::default_label_pad_px());
                $disp = $this->px_to_label_unit_display($px, $size_unit);
                ?>
                <div class="wqr-dim-field">
                    <span class="wqr-dim-field__label"><?php echo esc_html($label); ?> <span class="wqr-unit-suffix" data-unit-for="label"></span></span>
                    <input type="number" class="wqr-control wqr-dim-field__input" id="<?php echo esc_attr('wooqr-f-label-pad-' . $side . '-display'); ?>" min="0" step="0.01" value="<?php echo esc_attr($disp); ?>" aria-label="<?php echo esc_attr($label); ?>" />
                    <input type="hidden" id="<?php echo esc_attr('wooqr-f-label-pad-' . $side); ?>" value="<?php echo esc_attr($px); ?>" />
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * QR / label size with top-bar unit: number + slider on one row.
     *
     * @param string $display_id Display input id.
     * @param string $range_id   Range input id (px).
     * @param string $hidden_id  Hidden px storage id.
     * @param string $label      Field label.
     * @param string $disp_value Display value in active unit.
     * @param int    $px_value   Stored px value.
     * @param int    $min_px     Slider min px.
     * @param int    $max_px     Slider max px.
     */
    private function render_unit_size_control($display_id, $range_id, $hidden_id, $label, $disp_value, $px_value, $min_px, $max_px)
    {
        ?>
        <div class="wqr-size-row wqr-size-row--unit">
            <span class="wqr-size-row__label"><?php echo esc_html($label); ?> <span class="wqr-unit-suffix" data-unit-for="label"></span></span>
            <input type="number" class="wqr-control wqr-size-row__num" id="<?php echo esc_attr($display_id); ?>" min="0" step="0.01" value="<?php echo esc_attr($disp_value); ?>" aria-label="<?php echo esc_attr($label); ?>" />
            <input type="range" class="wqr-size-row__range" id="<?php echo esc_attr($range_id); ?>" min="<?php echo esc_attr($min_px); ?>" max="<?php echo esc_attr($max_px); ?>" value="<?php echo esc_attr(absint($px_value)); ?>" aria-label="<?php echo esc_attr($label); ?>" />
            <input type="hidden" id="<?php echo esc_attr($hidden_id); ?>" value="<?php echo esc_attr(absint($px_value)); ?>" />
        </div>
        <?php
    }

    /**
     * Icon popover + hidden select for layout zone alignment.
     *
     * @param string $slot Zone key (header|left|right|footer).
     * @param string $axis h|v.
     * @param string $default Default selected value.
     * @param bool   $spread  Include space-between, for header and footer.
     */
    private function render_layout_align_popover($slot, $axis = 'h', $default = null, $spread = false)
    {
        $is_h = ('h' === $axis);
        $select_class = $is_h ? 'wooqr-zone-align-h' : 'wooqr-zone-align-v';
        $options = $is_h
            ? array(
                'left'   => __('Left', 'woocommerce-qrc'),
                'center' => __('Center', 'woocommerce-qrc'),
                'right'  => __('Right', 'woocommerce-qrc'),
            )
            : array(
                'top'    => __('Top', 'woocommerce-qrc'),
                'center' => __('Middle', 'woocommerce-qrc'),
                'bottom' => __('Bottom', 'woocommerce-qrc'),
            );
        if ($is_h && $spread) {
            $options['between'] = __('Space between', 'woocommerce-qrc');
        }
        $title = $is_h
            ? __('Horizontal alignment', 'woocommerce-qrc')
            : __('Vertical alignment', 'woocommerce-qrc');
        $current = $default ? $default : ($is_h ? 'left' : 'top');
        ?>
        <div class="wqr-align-menu" data-align-slot="<?php echo esc_attr($slot); ?>" data-axis="<?php echo esc_attr($axis); ?>">
            <button type="button" class="wqr-align-trigger" title="<?php echo esc_attr($title); ?>" aria-label="<?php echo esc_attr($title); ?>" aria-haspopup="true" aria-expanded="false">
                <?php echo $this->wqr_lucide_icon($this->wqr_align_icon_name($axis, $current)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
            </button>
            <div class="wqr-align-popover" role="menu" hidden>
                <?php foreach ($options as $val => $label) : ?>
                    <button type="button" class="wqr-align-option<?php echo (($default ? $default : ($is_h ? 'left' : 'top')) === $val) ? ' is-active' : ''; ?>" role="menuitemradio" data-value="<?php echo esc_attr($val); ?>" title="<?php echo esc_attr($label); ?>" aria-label="<?php echo esc_attr($label); ?>">
                        <?php echo $this->wqr_lucide_icon($this->wqr_align_icon_name($axis, $val)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <select class="<?php echo esc_attr($select_class); ?> screen-reader-text" data-align-slot="<?php echo esc_attr($slot); ?>" tabindex="-1" aria-hidden="true">
                <?php foreach ($options as $val => $label) : ?>
                    <option value="<?php echo esc_attr($val); ?>" <?php selected($default, $val); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php
    }

    /**
     * Render nested “Customize styling” controls for a text field.
     *
     * @param string $field Field key (title|price|sku|stock|brand).
     * @param array  $vars  Current vars.
     * @param array  $args  Optional: show_color, default_weight, default_color.
     */
    private function render_field_style_controls($field, $vars, $args = array())
    {
        $show_color = !isset($args['show_color']) || $args['show_color'];
        $weight     = isset($vars[$field . '_weight']) ? absint($vars[$field . '_weight']) : (isset($args['default_weight']) ? absint($args['default_weight']) : 400);
        $font       = isset($vars[$field . '_font']) ? $vars[$field . '_font'] : 'inherit';
        $transform  = isset($vars[$field . '_transform']) ? $vars[$field . '_transform'] : 'none';
        $tracking   = isset($vars[$field . '_tracking']) ? absint($vars[$field . '_tracking']) : 0;
        $leading    = isset($vars[$field . '_leading']) ? absint($vars[$field . '_leading']) : ($field === 'price' ? 110 : 125);
        $style      = !empty($vars[$field . '_style']) ? $vars[$field . '_style'] : 'normal';
        $color      = !empty($vars[$field . '_color']) ? $vars[$field . '_color'] : (isset($args['default_color']) ? $args['default_color'] : '#111111');
        $groups     = self::label_font_groups();
        ?>
        <div class="wooqr-style-more wooqr-style-more--open">
            <div class="wooqr-style-more__body">
                <p>
                    <label><?php esc_html_e('Font', 'woocommerce-qrc'); ?>
                        <select id="wooqr-f-<?php echo esc_attr($field); ?>-font" class="wooqr-style-control wooqr-font-select">
                            <optgroup label="<?php esc_attr_e('System', 'woocommerce-qrc'); ?>">
                                <?php foreach ($groups['system'] as $key => $label) : ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($font, $key); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="<?php esc_attr_e('Google Fonts', 'woocommerce-qrc'); ?>">
                                <?php foreach ($groups['google'] as $key => $label) : ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($font, $key); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </label>
                </p>
                <p>
                    <label><?php esc_html_e('Font weight', 'woocommerce-qrc'); ?>
                        <select id="wooqr-f-<?php echo esc_attr($field); ?>-weight" class="wooqr-style-control">
                            <?php
                            foreach (array(300 => 'Light', 400 => 'Regular', 500 => 'Medium', 600 => 'Semi-bold', 700 => 'Bold', 800 => 'Extra-bold') as $w => $wlabel) {
                                printf(
                                    '<option value="%1$d" %2$s>%3$s (%1$d)</option>',
                                    (int) $w,
                                    selected($weight, $w, false),
                                    esc_html($wlabel)
                                );
                            }
                            ?>
                        </select>
                    </label>
                </p>
                <?php if ($show_color) : ?>
                <p>
                    <label><?php esc_html_e('Font color', 'woocommerce-qrc'); ?>
                        <input type="color" id="wooqr-f-<?php echo esc_attr($field); ?>-color" class="wooqr-style-control" value="<?php echo esc_attr($color); ?>" />
                    </label>
                </p>
                <?php endif; ?>
                <p>
                    <label><?php esc_html_e('Text style', 'woocommerce-qrc'); ?>
                        <select id="wooqr-f-<?php echo esc_attr($field); ?>-style" class="wooqr-style-control">
                            <option value="normal" <?php selected($style, 'normal'); ?>><?php esc_html_e('Normal', 'woocommerce-qrc'); ?></option>
                            <option value="italic" <?php selected($style, 'italic'); ?>><?php esc_html_e('Italic', 'woocommerce-qrc'); ?></option>
                        </select>
                    </label>
                </p>
                <p>
                    <label><?php esc_html_e('Text transform', 'woocommerce-qrc'); ?>
                        <select id="wooqr-f-<?php echo esc_attr($field); ?>-transform" class="wooqr-style-control">
                            <option value="none" <?php selected($transform, 'none'); ?>><?php esc_html_e('None', 'woocommerce-qrc'); ?></option>
                            <option value="uppercase" <?php selected($transform, 'uppercase'); ?>><?php esc_html_e('UPPERCASE', 'woocommerce-qrc'); ?></option>
                            <option value="lowercase" <?php selected($transform, 'lowercase'); ?>><?php esc_html_e('lowercase', 'woocommerce-qrc'); ?></option>
                            <option value="capitalize" <?php selected($transform, 'capitalize'); ?>><?php esc_html_e('Capitalize', 'woocommerce-qrc'); ?></option>
                        </select>
                    </label>
                </p>
                <p>
                    <label><?php esc_html_e('Letter spacing', 'woocommerce-qrc'); ?>
                        <input type="range" id="wooqr-f-<?php echo esc_attr($field); ?>-tracking" class="wooqr-style-control" min="0" max="6" value="<?php echo esc_attr($tracking); ?>" />
                        <span id="wooqr-f-<?php echo esc_attr($field); ?>-tracking-val"><?php echo esc_html($tracking); ?>px</span>
                    </label>
                </p>
                <p>
                    <label><?php esc_html_e('Line height', 'woocommerce-qrc'); ?>
                        <input type="range" id="wooqr-f-<?php echo esc_attr($field); ?>-leading" class="wooqr-style-control" min="80" max="220" step="5" value="<?php echo esc_attr($leading); ?>" />
                        <span id="wooqr-f-<?php echo esc_attr($field); ?>-leading-val"><?php echo esc_html(number_format($leading / 100, 2)); ?></span>
                    </label>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Sanitize per-label QR design template id (empty = site-wide active).
     *
     * @param mixed $id Raw id.
     * @return string
     */
    private static function sanitize_qr_design_id($id)
    {
        $id = sanitize_key((string) $id);
        if ('' === $id || 'site' === $id || 'active' === $id) {
            return '';
        }
        if (class_exists('WooQR_QR_Designs')) {
            $store = WooQR_QR_Designs::get_store();
            if (empty($store['designs'][$id])) {
                return '';
            }
        }
        return $id;
    }

    /**
     * Token map modal — rows load from WooCommerce Store API for the preview product.
     */
    private function render_label_token_map()
    {
        ?>
        <div class="wqr-modal-root" id="wqr-modal-tokens" role="dialog" aria-modal="true" aria-labelledby="wqr-tokens-title" hidden>
            <div class="wqr-modal wqr-modal--wide">
                <div class="wqr-modal-head">
                    <div>
                        <h3 id="wqr-tokens-title"><?php esc_html_e('Token map', 'woocommerce-qrc'); ?></h3>
                        <p id="wooqr-token-map-product"><?php esc_html_e('Loading preview product…', 'woocommerce-qrc'); ?></p>
                    </div>
                    <button type="button" class="wqr-modal-x" data-wqr-close="wqr-modal-tokens" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>">×</button>
                </div>
                <div class="wqr-modal-body">
                    <p class="wooqr-token-map__status" id="wooqr-token-map-status"><?php esc_html_e('Loading product fields…', 'woocommerce-qrc'); ?></p>
                    <div class="wooqr-token-map__body">
                        <table class="wooqr-token-map__table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Field', 'woocommerce-qrc'); ?></th>
                                    <th><?php esc_html_e('Token', 'woocommerce-qrc'); ?></th>
                                    <th><?php esc_html_e('Value', 'woocommerce-qrc'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="wooqr-token-map-body"></tbody>
                        </table>
                    </div>
                </div>
                <div class="wqr-modal-foot">
                    <button type="button" class="wqr-btn" id="wooqr-token-map-refresh"><?php esc_html_e('Refresh from Store API', 'woocommerce-qrc'); ?></button>
                    <button type="button" class="wqr-btn wqr-btn-ghost" data-wqr-close="wqr-modal-tokens"><?php esc_html_e('Close', 'woocommerce-qrc'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Allowed simple layout field ids (not attr:* / text:*).
     *
     * @return string[]
     */
    private static function layout_simple_fields()
    {
        return array(
            'title',
            'price',
            'regular_price',
            'sale_price',
            'sku',
            'stock',
            'stock_qty',
            'qr',
            'brand',
            'short_description',
            'categories',
            'image',
            'variation',
            'sep',
        );
    }

    /**
     * Sanitize a layout item field id (supports attr:Label and text:key).
     *
     * @param string $field Raw field.
     * @return string Empty if invalid.
     */
    public static function sanitize_layout_field_id($field)
    {
        $field = (string) $field;
        if (preg_match('/^attr:(.+)$/u', $field, $m)) {
            $label = sanitize_text_field($m[1]);
            $label = preg_replace('/[\r\n\t]+/', '', $label);
            $label = trim($label);
            if ('' === $label || strlen($label) > 80) {
                return '';
            }
            return 'attr:' . $label;
        }
        if (preg_match('/^text:([a-z0-9_\-]{1,40})$/i', $field, $m)) {
            return 'text:' . strtolower($m[1]);
        }
        if (preg_match('/^meta:([a-zA-Z0-9_\-]{1,64})$/', $field, $m)) {
            return 'meta:' . $m[1];
        }
        $field = sanitize_key($field);
        return in_array($field, self::layout_simple_fields(), true) ? $field : '';
    }

    /**
     * Sanitize custom text blobs stored on the label meta.
     *
     * @param mixed $raw Raw map.
     * @return array<string, array{name:string,value:string}>
     */
    private static function sanitize_custom_texts($raw)
    {
        $out = array();
        if (!is_array($raw)) {
            return $out;
        }
        foreach ($raw as $key => $row) {
            $key = sanitize_key((string) $key);
            if ('' === $key || !is_array($row)) {
                continue;
            }
            $out[$key] = array(
                'name'  => isset($row['name']) ? sanitize_text_field((string) $row['name']) : $key,
                'value' => isset($row['value']) ? sanitize_textarea_field((string) $row['value']) : '',
            );
            if (count($out) >= 24) {
                break;
            }
        }
        return $out;
    }

    /**
     * Sanitize custom product-meta field definitions (display name + meta key).
     *
     * @param mixed $raw Raw map.
     * @return array<string, array{key:string,name:string}>
     */
    private static function sanitize_custom_metas($raw)
    {
        $out = array();
        if (!is_array($raw)) {
            return $out;
        }
        foreach ($raw as $key => $row) {
            $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $key);
            if ('' === $key || strlen($key) > 64 || !is_array($row)) {
                continue;
            }
            $meta_key = isset($row['key']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $row['key']) : $key;
            if ('' === $meta_key || strlen($meta_key) > 64) {
                continue;
            }
            $out[$key] = array(
                'key'  => $meta_key,
                'name' => isset($row['name']) ? sanitize_text_field((string) $row['name']) : $meta_key,
            );
            if (count($out) >= 24) {
                break;
            }
        }
        return $out;
    }

    /**
     * Resolve product meta values for label tokens.
     *
     * @param \WC_Product $product Product or variation.
     * @param array       $keys    Meta keys.
     * @return array<string,string>
     */
    public static function resolve_product_meta_map($product, $keys)
    {
        $out = array();
        if (!$product || !is_a($product, 'WC_Product') || !is_array($keys)) {
            return $out;
        }
        $ids = array($product->get_id());
        if ($product->is_type('variation') && $product->get_parent_id()) {
            $ids[] = $product->get_parent_id();
        }
        foreach ($keys as $key) {
            $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $key);
            if ('' === $key) {
                continue;
            }
            $val = '';
            foreach ($ids as $pid) {
                $raw = get_post_meta($pid, $key, true);
                if (is_array($raw) || is_object($raw)) {
                    $raw = wp_json_encode($raw);
                }
                $raw = is_scalar($raw) ? (string) $raw : '';
                if ('' !== $raw) {
                    $val = $raw;
                    break;
                }
            }
            $out[$key] = $val;
        }
        return $out;
    }

    /**
     * Global product attribute chips for the layout tray.
     *
     * @return array<int, array{field:string,label:string,slug:string}>
     */
    public static function store_attribute_chips()
    {
        $out = array();
        if (!function_exists('wc_get_attribute_taxonomies')) {
            return $out;
        }
        foreach (wc_get_attribute_taxonomies() as $tax) {
            if (empty($tax->attribute_label) || empty($tax->attribute_name)) {
                continue;
            }
            $label = (string) $tax->attribute_label;
            $out[] = array(
                'field' => 'attr:' . $label,
                'label' => $label,
                'slug'  => (string) $tax->attribute_name,
            );
        }
        return $out;
    }

    /**
     * Build preview sample map from a WC product (or variation).
     *
     * @param \WC_Product|null $product Product.
     * @return array<string, mixed>
     */
    public static function build_label_sample($product = null)
    {
        $sample = array(
            'brand'              => get_bloginfo('name'),
            'post_title'         => 'Sample Product',
            'sku'                => 'SKU-001',
            'price'              => function_exists('wc_price') ? wc_price(29.99) : '$29.99',
            'regular_price'      => function_exists('wc_price') ? wc_price(29.99) : '$29.99',
            'sale_price'         => '',
            'stock'              => __('In stock', 'woocommerce-qrc'),
            'stock_status'       => 'instock',
            'stock_qty'          => '',
            'short_description'  => '',
            'categories'         => '',
            'image'              => '',
            'permalink'          => home_url('/'),
            'attrs'              => array(),
            'product_id'         => 0,
        );

        if (!$product || !is_a($product, 'WC_Product')) {
            return $sample;
        }

        $sample['product_id'] = (int) $product->get_id();
        // Variation names are "Parent - Option"; [post_title] should be the parent product title.
        if ($product->is_type('variation') && $product->get_parent_id()) {
            $parent_for_title = wc_get_product($product->get_parent_id());
            $sample['post_title'] = ($parent_for_title && is_a($parent_for_title, 'WC_Product'))
                ? $parent_for_title->get_name()
                : $product->get_name();
            $sample['preview_parent_id'] = (int) $product->get_parent_id();
        } else {
            $sample['post_title'] = $product->get_name();
        }
        $sample['sku']        = $product->get_sku() ? $product->get_sku() : ('SKU-' . $product->get_id());
        $sample['price']      = $product->get_price_html();
        $reg                  = $product->get_regular_price();
        $sale                 = $product->get_sale_price();
        $sample['regular_price'] = ('' !== $reg && function_exists('wc_price')) ? wc_price($reg) : '';
        $sample['sale_price']    = ('' !== $sale && function_exists('wc_price')) ? wc_price($sale) : '';
        $sample['stock_status']  = $product->get_stock_status();
        if ('outofstock' === $sample['stock_status']) {
            $sample['stock'] = __('Out of stock', 'woocommerce-qrc');
        } elseif ('onbackorder' === $sample['stock_status']) {
            $sample['stock'] = __('On backorder', 'woocommerce-qrc');
        } else {
            $sample['stock'] = __('In stock', 'woocommerce-qrc');
        }
        $qty = $product->get_stock_quantity();
        $sample['stock_qty'] = (null !== $qty && '' !== $qty) ? (string) $qty : '';
        $sample['short_description'] = wp_strip_all_tags((string) $product->get_short_description());
        $sample['permalink']         = get_permalink($product->get_id());
        $sample['brand']             = get_bloginfo('name');

        $img_id = $product->get_image_id();
        if ($img_id) {
            $url = wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail');
            if ($url) {
                $sample['image'] = $url;
            }
        }

        $terms_id = $product->get_id();
        if ($product->is_type('variation') && $product->get_parent_id()) {
            $terms_id = $product->get_parent_id();
        }
        $terms = get_the_terms($terms_id, 'product_cat');
        if (is_array($terms) && !is_wp_error($terms)) {
            $names = array();
            foreach ($terms as $term) {
                $names[] = $term->name;
            }
            $sample['categories'] = implode(', ', $names);
        }

        $attrs = array();
        if ($product->is_type('variation')) {
            foreach ($product->get_attributes() as $tax => $val) {
                if ('' === $val || null === $val) {
                    continue;
                }
                $tax   = (string) $tax;
                $label = function_exists('wc_attribute_label') ? wc_attribute_label($tax, $product) : $tax;
                if (taxonomy_exists($tax)) {
                    $term = get_term_by('slug', $val, $tax);
                    if ($term && !is_wp_error($term)) {
                        $val = $term->name;
                    }
                }
                $attrs[$label] = (string) $val;
            }
            // Also surface parent product attributes that aren't variation-specific.
            $parent = $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : null;
            if ($parent) {
                foreach ($parent->get_attributes() as $attribute) {
                    if (!is_object($attribute) || !method_exists($attribute, 'get_name')) {
                        continue;
                    }
                    if (method_exists($attribute, 'get_variation') && $attribute->get_variation()) {
                        continue;
                    }
                    $label = wc_attribute_label($attribute->get_name());
                    if (isset($attrs[$label])) {
                        continue;
                    }
                    if ($attribute->is_taxonomy()) {
                        $vals = wc_get_product_terms($parent->get_id(), $attribute->get_name(), array('fields' => 'names'));
                        $attrs[$label] = is_array($vals) ? implode(', ', $vals) : '';
                    } else {
                        $attrs[$label] = implode(', ', array_map('strval', (array) $attribute->get_options()));
                    }
                }
            }
        } else {
            foreach ($product->get_attributes() as $attribute) {
                if (!is_object($attribute) || !method_exists($attribute, 'get_name')) {
                    continue;
                }
                $label = wc_attribute_label($attribute->get_name());
                if ($attribute->is_taxonomy()) {
                    $vals = wc_get_product_terms($product->get_id(), $attribute->get_name(), array('fields' => 'names'));
                    $attrs[$label] = is_array($vals) ? implode(', ', $vals) : '';
                } else {
                    $attrs[$label] = implode(', ', array_map('strval', (array) $attribute->get_options()));
                }
            }
        }
        $sample['attrs'] = $attrs;
        $parts = array();
        foreach ($attrs as $alabel => $aval) {
            if ('' === $aval) {
                continue;
            }
            $parts[] = $alabel . ': ' . $aval;
        }
        $sample['variation'] = implode(' · ', $parts);
        $sample['meta']      = array();

        return $sample;
    }

    /**
     * AJAX: sample payload for Label Design preview product picker.
     */
    public function ajax_label_preview_product()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_save_label', 'nonce');
        $id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (!$id || !function_exists('wc_get_product')) {
            wp_send_json_error(array('message' => 'Invalid product'), 400);
        }
        $product = wc_get_product($id);
        if (!$product) {
            wp_send_json_error(array('message' => 'Not found'), 404);
        }
        // Prefer first variation when previewing a variable parent (attrs populate).
        if ($product->is_type('variable')) {
            $variation = null;
            if (method_exists($product, 'get_children')) {
                $children = $product->get_children();
                if (!empty($children)) {
                    $variation = wc_get_product($children[0]);
                }
            }
            if (!$variation) {
                $var_posts = get_posts(array(
                    'post_type'      => 'product_variation',
                    'post_parent'    => $product->get_id(),
                    'posts_per_page' => 1,
                    'post_status'    => array('publish', 'private'),
                    'orderby'        => 'menu_order ID',
                    'order'          => 'ASC',
                ));
                if (!empty($var_posts)) {
                    $variation = wc_get_product($var_posts[0]->ID);
                }
            }
            if ($variation) {
                $product = $variation;
            }
        }
        wp_send_json_success(self::build_label_sample($product));
    }

    /**
     * AJAX: resolve product meta keys for Label Design preview.
     */
    public function ajax_label_preview_meta()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_save_label', 'nonce');
        $id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $keys_raw = isset($_POST['keys']) ? wp_unslash($_POST['keys']) : array();
        if (is_string($keys_raw)) {
            $decoded = json_decode($keys_raw, true);
            $keys_raw = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $keys_raw);
        }
        if (!$id || !function_exists('wc_get_product') || !is_array($keys_raw)) {
            wp_send_json_error(array('message' => 'Invalid request'), 400);
        }
        $product = wc_get_product($id);
        if (!$product) {
            wp_send_json_error(array('message' => 'Not found'), 404);
        }
        if ($product->is_type('variable') && method_exists($product, 'get_children')) {
            $children = $product->get_children();
            if (!empty($children)) {
                $variation = wc_get_product($children[0]);
                if ($variation) {
                    $product = $variation;
                }
            }
        }
        wp_send_json_success(array(
            'meta' => self::resolve_product_meta_map($product, $keys_raw),
        ));
    }

    /**
     * Sanitize layout designer JSON for option storage.
     *
     * @param mixed $layout Raw layout.
     * @return array|null
     */
    private static function sanitize_label_layout($layout)
    {
        if (!is_array($layout)) {
            return null;
        }

        $sanitize_items = static function ($items) {
            $out = array();
            if (!is_array($items)) {
                return $out;
            }
            foreach ($items as $it) {
                if (!is_array($it) || empty($it['field'])) {
                    continue;
                }
                $field = WooQRAdminPanel::sanitize_layout_field_id($it['field']);
                if ('' === $field) {
                    continue;
                }
                $row = array(
                    'field' => $field,
                    'dir'   => (isset($it['dir']) && 'row' === $it['dir']) ? 'row' : 'stack',
                    'full'  => !empty($it['full']) ? 1 : 0,
                );
                if (isset($it['row']) && is_numeric($it['row'])) {
                    $row['row'] = max(0, absint($it['row']));
                }
                if ('sep' === $field) {
                    $gap = isset($it['sepGap']) ? absint($it['sepGap']) : 12;
                    // Migrate legacy sepStyle → gap/line.
                    if (!isset($it['sepGap']) && !empty($it['sepStyle'])) {
                        $legacy = sanitize_key($it['sepStyle']);
                        $gap = ('space' === $legacy) ? 16 : 10;
                        $row['sepLine'] = ('dash' === $legacy || 'line' === $legacy) ? 1 : 0;
                    } else {
                        $row['sepLine'] = !empty($it['sepLine']) ? 1 : 0;
                    }
                    if ($gap < 2) {
                        $gap = 2;
                    }
                    if ($gap > 80) {
                        $gap = 80;
                    }
                    $row['sepGap'] = $gap;
                    $sep_color = !empty($it['sepColor']) ? sanitize_hex_color($it['sepColor']) : '';
                    if ($sep_color) {
                        $row['sepColor'] = $sep_color;
                    }
                }
                if (0 === strpos($field, 'text:')) {
                    $key = substr($field, 5);
                    $row['textKey']  = $key;
                    $row['textName'] = isset($it['textName']) ? sanitize_text_field((string) $it['textName']) : $key;
                }
                if (0 === strpos($field, 'meta:')) {
                    $key = substr($field, 5);
                    $row['metaKey']  = $key;
                    $row['metaName'] = isset($it['metaName']) ? sanitize_text_field((string) $it['metaName']) : $key;
                }
                if (0 === strpos($field, 'attr:') && isset($it['attrLabel'])) {
                    $row['attrLabel'] = sanitize_text_field((string) $it['attrLabel']);
                }
                $out[] = $row;
            }
            return $out;
        };

        $left_pct = isset($layout['leftPct']) ? absint($layout['leftPct']) : 45;
        if ($left_pct < 25) {
            $left_pct = 25;
        }
        if ($left_pct > 75) {
            $left_pct = 75;
        }

        $sanitize_align = static function ($raw, $defaults, $allow_between = false) {
            $out = $defaults;
            if (!is_array($raw)) {
                return $out;
            }
            if (isset($raw['v']) && in_array($raw['v'], array('top', 'center', 'bottom'), true)) {
                $out['v'] = $raw['v'];
            }
            $allowed_h = $allow_between ? array('left', 'center', 'right', 'between') : array('left', 'center', 'right');
            if (isset($raw['h']) && in_array($raw['h'], $allowed_h, true)) {
                $out['h'] = $raw['h'];
            }
            return $out;
        };

        $align_in = isset($layout['align']) && is_array($layout['align']) ? $layout['align'] : array();

        return array(
            'header'    => $sanitize_items(isset($layout['header']) ? $layout['header'] : array()),
            'left'      => $sanitize_items(isset($layout['left']) ? $layout['left'] : array()),
            'right'     => $sanitize_items(isset($layout['right']) ? $layout['right'] : array()),
            'footer'    => $sanitize_items(isset($layout['footer']) ? $layout['footer'] : array()),
            'hdrH'      => isset($layout['hdrH']) ? max(0, min(160, absint($layout['hdrH']))) : 36,
            'ftrH'      => isset($layout['ftrH']) ? max(0, min(160, absint($layout['ftrH']))) : 32,
            'leftPct'   => $left_pct,
            'enabled'   => !empty($layout['enabled']) ? 1 : 0,
            'vertical'  => !empty($layout['vertical']) ? 1 : 0,
            'punchHole' => !empty($layout['punchHole']) ? 1 : 0,
            'headerBg'  => !empty($layout['headerBg']) ? (sanitize_hex_color($layout['headerBg']) ?: '') : '',
            'footerBg'  => !empty($layout['footerBg']) ? (sanitize_hex_color($layout['footerBg']) ?: '') : '',
            'align'     => array(
                'header' => $sanitize_align(isset($align_in['header']) ? $align_in['header'] : null, array('h' => 'left'), true),
                'left'   => $sanitize_align(isset($align_in['left']) ? $align_in['left'] : null, array('v' => 'top', 'h' => 'left')),
                'right'  => $sanitize_align(isset($align_in['right']) ? $align_in['right'] : null, array('v' => 'top', 'h' => 'right')),
                'footer' => $sanitize_align(isset($align_in['footer']) ? $align_in['footer'] : null, array('h' => 'left'), true),
            ),
        );
    }
    
    /**
     * AJAX: set default label template slot.
     */
    public function ajax_set_default_label_slot()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_label_design', 'nonce');
        if (defined('WOOQR_FREE') && WOOQR_FREE) {
            wp_send_json_error(array('message' => __('Custom labels need Pro.', 'woocommerce-qrc')), 403);
        }

        $slot = isset($_POST['slot']) ? absint($_POST['slot']) : 1;
        $max  = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::MAX_SLOTS : 12;
        if ($slot < 1 || $slot > $max) {
            $slot = 1;
        }
        $custom_id = isset($_POST['custom_id']) ? sanitize_key((string) wp_unslash($_POST['custom_id'])) : '';
        if (!class_exists('WooQR_Label_Templates')) {
            wp_send_json_error(array('message' => 'Unavailable'));
        }
        $type = ($custom_id && class_exists('WooQR_Custom_Labels') && WooQR_Custom_Labels::get($custom_id)) ? 'custom' : 'preset';
        $ref  = WooQR_Label_Templates::set_default_ref($type, $slot, $custom_id);
        wp_send_json_success($ref);
    }

    /**
     * AJAX: duplicate preset or custom label into a new custom template.
     */
    public function ajax_duplicate_label()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_label_design', 'nonce');
        if (defined('WOOQR_FREE') && WOOQR_FREE) {
            wp_send_json_error(array('message' => __('Custom labels need Pro.', 'woocommerce-qrc')), 403);
        }

        if (!class_exists('WooQR_Custom_Labels')) {
            wp_send_json_error(array('message' => __('Custom labels unavailable.', 'woocommerce-qrc')));
        }

        $name          = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $source_slot   = isset($_POST['source_slot']) ? absint($_POST['source_slot']) : 1;
        $source_custom = isset($_POST['source_custom']) ? sanitize_key((string) wp_unslash($_POST['source_custom'])) : '';
        $html          = '';
        $meta          = array();

        $payload = $this->request_json('payload');
        if (is_array($payload)) {
            $html = isset($payload['html']) ? (string) $payload['html'] : '';
            $meta = isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : array();
        }

        $result = WooQR_Custom_Labels::duplicate($source_slot, $name, $source_custom, $html, $meta);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array(
            'custom_id' => $result['id'],
            'redirect'  => admin_url('admin.php?page=wooqr-label-design&wcustom=' . rawurlencode($result['id']) . '&edit=1'),
        ));
    }

    /**
     * AJAX: delete a custom label template.
     */
    public function ajax_delete_custom_label()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_label_design', 'nonce');
        if (defined('WOOQR_FREE') && WOOQR_FREE) {
            wp_send_json_error(array('message' => __('Custom labels need Pro.', 'woocommerce-qrc')), 403);
        }

        if (!class_exists('WooQR_Custom_Labels')) {
            wp_send_json_error(array('message' => __('Custom labels unavailable.', 'woocommerce-qrc')));
        }

        $custom_id = isset($_POST['custom_id']) ? sanitize_key((string) wp_unslash($_POST['custom_id'])) : '';
        if ('' === $custom_id) {
            wp_send_json_error(array('message' => __('Missing template id.', 'woocommerce-qrc')));
        }

        $deleted = WooQR_Custom_Labels::delete($custom_id);
        if (is_wp_error($deleted)) {
            wp_send_json_error(array('message' => $deleted->get_error_message()));
        }

        wp_send_json_success(array(
            'redirect' => admin_url('admin.php?page=wooqr-label-design'),
        ));
    }

    /**
     * AJAX: import label JSON into current slot.
     */
    public function ajax_import_label()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_label_design', 'nonce');
        if (defined('WOOQR_FREE') && WOOQR_FREE) {
            wp_send_json_error(array('message' => __('Custom labels need Pro.', 'woocommerce-qrc')), 403);
        }

        $data = $this->request_json('payload');
        if (!is_array($data)) {
            wp_send_json_error(array('message' => __('Invalid JSON.', 'woocommerce-qrc')));
        }

        $labels = isset($data['labels']) && is_array($data['labels']) ? $data['labels'] : array($data);
        if (empty($labels) || !is_array($labels[0])) {
            wp_send_json_error(array('message' => __('No labels in file.', 'woocommerce-qrc')));
        }

        $item = $labels[0];
        $slot = isset($_POST['slot']) ? absint($_POST['slot']) : (isset($item['slot']) ? absint($item['slot']) : 1);
        $max  = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::MAX_SLOTS : 12;
        if ($slot < 1 || $slot > $max) {
            $slot = 1;
        }

        // Always a new custom template. Preset slots stay locked.
        if (!class_exists('WooQR_Custom_Labels')) {
            wp_send_json_error(array('message' => __('Custom labels unavailable.', 'woocommerce-qrc')));
        }
        $html = isset($item['html']) ? (string) $item['html'] : '';
        $meta = (isset($item['meta']) && is_array($item['meta'])) ? $item['meta'] : array();
        $name = (isset($meta['name']) && '' !== (string) $meta['name']) ? sanitize_text_field((string) $meta['name']) : '';
        $created = WooQR_Custom_Labels::duplicate($slot, $name, '', $html, $meta);
        if (is_wp_error($created)) {
            wp_send_json_error(array('message' => $created->get_error_message()));
        }
        wp_send_json_success(array(
            'custom_id' => $created['id'],
            'redirect'  => admin_url('admin.php?page=wooqr-label-design&wcustom=' . rawurlencode($created['id']) . '&edit=1'),
        ));
    }
    
    /**
     * enqueue_admin_script
     *
     * @return void
     */
    public function enqueue_admin_script()
    {
        global $WooQR;
        $screen = get_current_screen();
        if (!$screen) {
            return;
        }
        $wooqr_settings = get_option( 'wooqr_option_name', array() );
        if (!is_array($wooqr_settings)) {
            $wooqr_settings = array();
        }
        $wcqrc_family = isset( $wooqr_settings['fontname'] ) ? (string) $wooqr_settings['fontname'] : '';
        if ($screen->id == 'toplevel_page_wooqr') {
            wp_enqueue_media();
            wp_enqueue_style(
                'wqr-plus-jakarta',
                'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap',
                array(),
                null
            );
            wp_enqueue_style('wooqr-qr-designs', $WooQR->plugin_url . 'assets/admin/css/wooqr-qr-designs.css', array('wqr-plus-jakarta'), $WooQR->version);
            wp_enqueue_script('wooqr-qr-code-styling', $WooQR->plugin_url . 'assets/common/js/qr-code-styling.js', array(), '1.9.2', true);
            $render_js = dirname(__DIR__) . '/assets/common/js/wooqr-qr-render.js';
            $render_ver = file_exists($render_js) ? (string) filemtime($render_js) : $WooQR->version;
            wp_enqueue_script('wooqr-qr-render', $WooQR->plugin_url . 'assets/common/js/wooqr-qr-render.js', array('wooqr-qr-code-styling'), $render_ver, true);
            $designs_js = dirname(__DIR__) . '/assets/admin/js/wooqr-qr-designs.js';
            $designs_ver = file_exists($designs_js) ? (string) filemtime($designs_js) : $WooQR->version;
            wp_enqueue_script('wooqr-qr-designs', $WooQR->plugin_url . 'assets/admin/js/wooqr-qr-designs.js', array('jquery', 'wooqr-qr-code-styling', 'wooqr-qr-render'), $designs_ver, true);
            $store = class_exists('WooQR_QR_Designs') ? WooQR_QR_Designs::get_store() : array('active_id' => 'default', 'designs' => array(), 'preset_ids' => array('default'));
            wp_localize_script(
                'wooqr-qr-designs',
                'wooqrQrDesigns',
                array(
                    'ajax'      => admin_url('admin-ajax.php'),
                    'nonce'     => wp_create_nonce('wooqr_qr_designs'),
                    'store'     => $store,
                    'defaults'  => class_exists('WooQR_QR_Designs') ? WooQR_QR_Designs::default_options() : array(),
                    'sampleUrl' => home_url('/'),
                    'i18n'      => array(
                        'saved'              => __('Saved.', 'woocommerce-qrc'),
                        'deleted'            => __('Design deleted.', 'woocommerce-qrc'),
                        'duplicated'         => __('Design duplicated.', 'woocommerce-qrc'),
                        'imported'           => __('Designs imported.', 'woocommerce-qrc'),
                        'exported'           => __('Downloaded wooqr-designs.json', 'woocommerce-qrc'),
                        'setDefault'         => __('Set as store default.', 'woocommerce-qrc'),
                        'confirmDelete'      => __('Delete this custom design?', 'woocommerce-qrc'),
                        'cannotDeletePreset' => __('Preset designs cannot be deleted.', 'woocommerce-qrc'),
                        'cannotEditPreset'   => __('Preset designs cannot be edited. Duplicate to customize.', 'woocommerce-qrc'),
                        'newName'            => __('New design', 'woocommerce-qrc'),
                        'duplicateName'      => __('A template with this name already exists. Choose a different name.', 'woocommerce-qrc'),
                        'error'              => __('Something went wrong.', 'woocommerce-qrc'),
                        'preset'             => __('Preset', 'woocommerce-qrc'),
                        'custom'             => __('Custom', 'woocommerce-qrc'),
                        'default'            => __('Default', 'woocommerce-qrc'),
                        'presetLocked'       => __('Preset · locked', 'woocommerce-qrc'),
                        'customEditable'     => __('Custom · editable', 'woocommerce-qrc'),
                        'importDesigns'      => __('Import designs', 'woocommerce-qrc'),
                        /* translators: %d: number of designs in the import file */
                        'importCount'        => __('Import %d designs', 'woocommerce-qrc'),
                        'duplicateToCustomize' => __('Duplicate to customize', 'woocommerce-qrc'),
                        'duplicate'          => __('Duplicate', 'woocommerce-qrc'),
                    ),
                )
            );
        }
        if ($screen->id === 'woo-qr_page_wooqr-label-design' && defined('WOOQR_FREE') && WOOQR_FREE) {
            WooQR_Free_Label::enqueue();
            return;
        }
        if ($screen->id === 'woo-qr_page_wooqr-label-design') {
            wp_enqueue_style(
                'wqr-plus-jakarta',
                'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap',
                array(),
                null
            );
            global $WooQR;
            $label_css = dirname(__DIR__) . '/assets/admin/css/wooqr-label-design.css';
            $label_css_ver = file_exists($label_css) ? (string) filemtime($label_css) : $WooQR->version;
            wp_enqueue_style('wooqr-label-design', $WooQR->plugin_url . 'assets/admin/css/wooqr-label-design.css', array('wqr-plus-jakarta', 'wcqrc-product'), $label_css_ver);

            $slot = isset($_GET['wlabel']) ? absint($_GET['wlabel']) : 1;
            $custom_id_get = isset($_GET['wcustom']) ? sanitize_key((string) wp_unslash($_GET['wcustom'])) : '';
            $max  = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::MAX_SLOTS : 12;
            if ($slot < 1 || $slot > $max) {
                $slot = 1;
            }
            $is_custom_page = ($custom_id_get && class_exists('WooQR_Custom_Labels') && WooQR_Custom_Labels::get($custom_id_get));
            $default_ref    = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::get_default_ref() : array('type' => 'preset', 'slot' => 1);
            $default_slot   = isset($default_ref['slot']) ? (int) $default_ref['slot'] : max(1, min($max, absint(get_option('wooqr_default_label_slot', 1))));
            $ui_js = dirname(__DIR__) . '/assets/admin/js/wooqr-label-design-ui.js';
            $ui_ver = file_exists($ui_js) ? (string) filemtime($ui_js) : $WooQR->version;
            wp_enqueue_script(
                'wooqr-label-design-ui',
                $WooQR->plugin_url . 'assets/admin/js/wooqr-label-design-ui.js',
                array('jquery', 'wooqr-label-editor'),
                $ui_ver,
                true
            );
            wp_localize_script(
                'wooqr-label-design-ui',
                'wooqrLabelDesign',
                array(
                    'ajax'         => admin_url('admin-ajax.php'),
                    'nonce'        => wp_create_nonce('wooqr_label_design'),
                    'pageUrl'      => admin_url('admin.php?page=wooqr-label-design'),
                    'slot'         => $slot,
                    'customId'     => $is_custom_page ? $custom_id_get : '',
                    'isCustom'     => (bool) $is_custom_page,
                    'defaultSlot'  => $default_slot,
                    'defaultRef'   => $default_ref,
                    'i18n'         => array(
                        'presetLocked'   => __('Preset · locked', 'woocommerce-qrc'),
                        'customEditable' => __('Custom · editable', 'woocommerce-qrc'),
                        'preset'         => __('Preset', 'woocommerce-qrc'),
                        'custom'         => __('Custom', 'woocommerce-qrc'),
                        'defaultPreset'  => __('Default preset', 'woocommerce-qrc'),
                        'defaultCustom'  => __('Default template', 'woocommerce-qrc'),
                        'defaultLabel'   => __('Store default', 'woocommerce-qrc'),
                        'setDefault'     => __('Set as store default.', 'woocommerce-qrc'),
                        'copySuffix'     => __('copy', 'woocommerce-qrc'),
                        'exported'       => __('Downloaded wooqr-labels.json', 'woocommerce-qrc'),
                        'imported'       => __('Label imported.', 'woocommerce-qrc'),
                        'importReady'    => __('File loaded — click Import to apply.', 'woocommerce-qrc'),
                        'importPick'     => __('Choose a JSON file first.', 'woocommerce-qrc'),
                        'importError'    => __('Invalid JSON file.', 'woocommerce-qrc'),
                        'error'          => __('Something went wrong.', 'woocommerce-qrc'),
                        'duplicated'     => __('Template duplicated.', 'woocommerce-qrc'),
                        'deleted'        => __('Template deleted.', 'woocommerce-qrc'),
                        'confirmDelete'  => __('Delete this custom template?', 'woocommerce-qrc'),
                    ),
                )
            );
        }
    }
    
    /**
     * Whether the current admin screen belongs to this plugin.
     *
     * @return bool
     */
    private function is_wooqr_plugin_screen()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || empty($screen->id)) {
            return false;
        }
        return ('toplevel_page_wooqr' === $screen->id) || (0 === strpos($screen->id, 'woo-qr_page_'));
    }

    /**
     * Drop admin notices from other plugins on Woo QR screens.
     *
     * @return void
     */
    public function hide_foreign_admin_notices()
    {
        if (!$this->is_wooqr_plugin_screen()) {
            return;
        }

        $keep = array('WooQRDependencies::woocommerce_not_install_notice');
        foreach (array('admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices') as $hook) {
            if (empty($GLOBALS['wp_filter'][$hook])) {
                continue;
            }
            foreach ($GLOBALS['wp_filter'][$hook]->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback) {
                    $function = $callback['function'];
                    $name = '';
                    if (is_array($function)) {
                        $class = is_object($function[0]) ? get_class($function[0]) : (string) $function[0];
                        $name = $class . '::' . $function[1];
                    } elseif (is_string($function)) {
                        $name = $function;
                    }
                    if (in_array($name, $keep, true)) {
                        continue;
                    }
                    remove_action($hook, $function, $priority);
                }
            }
        }
    }

    /**
     * Hide leftover notice markup that other plugins print outside the notice hooks.
     *
     * @return void
     */
    public function print_plugin_screen_notice_css()
    {
        if (!$this->is_wooqr_plugin_screen()) {
            return;
        }
        echo '<style id="wooqr-hide-foreign-notices">body.toplevel_page_wooqr #wpbody-content > .notice,body.toplevel_page_wooqr #wpbody-content > .updated,body.toplevel_page_wooqr #wpbody-content > .error,body.toplevel_page_wooqr #wpbody-content > .update-nag,body[class*="woo-qr_page_"] #wpbody-content > .notice,body[class*="woo-qr_page_"] #wpbody-content > .updated,body[class*="woo-qr_page_"] #wpbody-content > .error,body[class*="woo-qr_page_"] #wpbody-content > .update-nag,body.toplevel_page_wooqr .e-notice,body[class*="woo-qr_page_"] .e-notice,body.toplevel_page_wooqr #elementor-notice-bar,body[class*="woo-qr_page_"] #elementor-notice-bar{display:none!important;}</style>';
    }

    /**
     * wooqr_add_plugin_page
     *
     * @return void
     */
    public function wooqr_add_plugin_page()
    {
        $menu_icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a0a5aa" d="M2 2h7v7H2V2zm2 2v3h3V4H4zm7-2h7v7h-7V2zm2 2v3h3V4h-3zM2 11h7v7H2v-7zm2 2v3h3v-3H4zm9-2h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 2h2v3h-4v-2h2v-1zm2-2h2v2h-2v-2z"/></svg>'
        );

        add_menu_page(
            'Woo QR',
            'Woo QR',
            'manage_woocommerce',
            'wooqr',
            array($this, 'wooqr_create_admin_page'),
            $menu_icon,
            56
        );

        add_submenu_page('wooqr', 'QR Design', 'QR Design', 'manage_options', 'wooqr', array($this, 'wooqr_create_admin_page'));
        add_submenu_page('wooqr', 'Label Design', 'Label Design', 'manage_options', 'wooqr-label-design', array($this, 'wooqr_label_design_page'));

    }
    
    /**
     * populatePlaceholders
     *
     * @param  mixed $body
     * @param  mixed $vars
     * @return void
     */
    public function populatePlaceholders($body, $vars)
    {
        //var_dump($vars);
        $body = (string) $body;
        foreach ($vars as $key => $value) {
            $placeholder = sprintf('{{%s}}', $key);
            $body = str_replace($placeholder, (string) $value, $body);
        }
        return $body;
    }
    
    /**
     * wooqr_label_design_page
     *
     * @return void
     */
    public function wooqr_label_design_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (defined('WOOQR_FREE') && WOOQR_FREE && class_exists('WooQR_Free_Label')) {
            WooQR_Free_Label::render_page();
            return;
        }

        if (class_exists('WooQR_Label_Templates')) {
            WooQR_Label_Templates::maybe_seed();
            WooQR_Label_Templates::ensure_design_2();
            WooQR_Label_Templates::ensure_extra_designs();
        }

        $custom_id     = isset($_GET['wcustom']) ? sanitize_key((string) wp_unslash($_GET['wcustom'])) : '';
        $is_custom     = false;
        $custom_labels = class_exists('WooQR_Custom_Labels') ? WooQR_Custom_Labels::list_for_select() : array();
        $has_wlabel    = isset($_GET['wlabel']);
        $has_wcustom   = isset($_GET['wcustom']);
        $slot          = $has_wlabel ? absint($_GET['wlabel']) : 1;
        $max           = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::MAX_SLOTS : 12;

        // Bare Label Design URL → store default template (not always Brand Card / slot 1).
        if (!$has_wlabel && !$has_wcustom && class_exists('WooQR_Label_Templates')) {
            $default_ref = WooQR_Label_Templates::get_default_ref();
            if (!empty($default_ref['type']) && 'custom' === $default_ref['type'] && !empty($default_ref['id'])) {
                $custom_id = sanitize_key((string) $default_ref['id']);
            } elseif (!empty($default_ref['slot'])) {
                $slot = absint($default_ref['slot']);
            }
        }

        if ($custom_id && class_exists('WooQR_Custom_Labels')) {
            $custom_row = WooQR_Custom_Labels::get($custom_id);
            if ($custom_row) {
                $is_custom     = true;
                $slot          = isset($custom_row['source_slot']) ? absint($custom_row['source_slot']) : 1;
                $wooqr_label   = isset($custom_row['html']) ? (string) $custom_row['html'] : '';
                $meta          = isset($custom_row['meta']) && is_array($custom_row['meta']) ? $custom_row['meta'] : array();
            }
        }

        if (!$is_custom) {
            if ($slot < 1 || $slot > $max) {
                $slot = 1;
            }

            $wooqr_label = get_option('wooqr_label_' . $slot, '');
            if ('' === $wooqr_label && class_exists('WooQR_Label_Templates')) {
                $wooqr_label = WooQR_Label_Templates::default_html_for_slot($slot);
            }

            $meta = get_option('wooqr_label_' . $slot . '_meta', array());
            if (!is_array($meta) || empty($meta)) {
                $meta = class_exists('WooQR_Label_Templates')
                    ? WooQR_Label_Templates::default_meta_for_slot($slot)
                    : array();
            }
        } elseif ($slot < 1 || $slot > $max) {
            $slot = 1;
        }
        // Hang Tag: seed vertical layout when none saved yet (does not overwrite user layouts).
        if (
            empty($meta['layout'])
            && class_exists('WooQR_Label_Templates')
            && 10 === $slot
        ) {
            $hang_defaults = WooQR_Label_Templates::default_meta_for_slot(10);
            if (!empty($hang_defaults['layout']) && is_array($hang_defaults['layout'])) {
                $meta['layout'] = $hang_defaults['layout'];
            }
            if (empty($meta['vars']['label_width']) || absint($meta['vars']['label_width']) < 220) {
                if (!isset($meta['vars']) || !is_array($meta['vars'])) {
                    $meta['vars'] = array();
                }
                $meta['vars']['label_width'] = 280;
            }
        }
        $vars = isset($meta['vars']) && is_array($meta['vars']) ? $meta['vars'] : array();
        $vars = wp_parse_args(
            $vars,
            array(
                'qr_size'       => 70,
                'price_size'    => 28,
                'brand_size'    => 11,
                'title_size'    => 15,
                'label_width'      => 420,
                'label_height'     => 0,
                'label_size_unit'  => 'mm',
                'label_pad_t'      => 10,
                'label_pad_r'      => 10,
                'label_pad_b'      => 10,
                'label_pad_l'      => 10,
                'border_width'  => 5,
                'border_color'  => '#555555',
                'label_bg'      => '#ececec',
                'qr_bg'         => '#ffffff',
                'price_color'   => '#9b1c1c',
                'stock_bg'      => '#2e7d32',
                'stock_in_bg'   => '#2e7d32',
                'stock_out_bg'  => '#c62828',
            )
        );
        if (empty($vars['stock_in_bg']) && !empty($vars['stock_bg'])) {
            $vars['stock_in_bg'] = $vars['stock_bg'];
        }
        if (empty($vars['stock_out_bg'])) {
            $vars['stock_out_bg'] = '#c62828';
        }
        $vars = self::normalize_label_pad_vars($vars);
        $zones = isset($meta['zones']) && is_array($meta['zones']) ? $meta['zones'] : array(
            'brand' => false,
            'title' => true,
            'price' => true,
            'sku' => true,
            'stock' => true,
            'qr' => true,
        );
        if (!isset($vars['sku_size'])) {
            $vars['sku_size'] = 9;
        }
        if (!isset($vars['attr_size'])) {
            $vars['attr_size'] = absint($vars['sku_size']);
        }
        if (!isset($vars['custom_size'])) {
            $vars['custom_size'] = absint($vars['attr_size']);
        }
        if (!isset($vars['stock_size'])) {
            $vars['stock_size'] = 10;
        }

        $product = null;
        $sample  = self::build_label_sample(null);

        $products = get_posts(array(
            'post_type'      => 'product',
            'posts_per_page' => 30,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ));
        $preview_products = array();
        foreach ($products as $p) {
            if (!function_exists('wc_get_product')) {
                break;
            }
            $wc_p = wc_get_product($p->ID);
            if (!$wc_p) {
                continue;
            }
            $preview_products[] = array(
                'id'   => (int) $p->ID,
                'name' => $wc_p->get_name(),
                'type' => $wc_p->get_type(),
            );
        }
        // Prefer a variable product for richer attribute preview, else first product.
        if (!empty($products) && function_exists('wc_get_product')) {
            $chosen = null;
            foreach ($products as $p) {
                $cand = wc_get_product($p->ID);
                if ($cand && $cand->is_type('variable')) {
                    $chosen = $cand;
                    break;
                }
            }
            if (!$chosen) {
                $chosen = wc_get_product($products[0]->ID);
            }
            if ($chosen) {
                if ($chosen->is_type('variable')) {
                    $variation = null;
                    if (method_exists($chosen, 'get_children')) {
                        $children = $chosen->get_children();
                        if (!empty($children)) {
                            $variation = wc_get_product($children[0]);
                        }
                    }
                    if (!$variation) {
                        $var_posts = get_posts(array(
                            'post_type'      => 'product_variation',
                            'post_parent'    => $chosen->get_id(),
                            'posts_per_page' => 1,
                            'post_status'    => array('publish', 'private'),
                            'orderby'        => 'menu_order ID',
                            'order'          => 'ASC',
                        ));
                        if (!empty($var_posts)) {
                            $variation = wc_get_product($var_posts[0]->ID);
                        }
                    }
                    if ($variation) {
                        $product = $variation;
                        $sample  = self::build_label_sample($variation);
                        $sample['preview_parent_id'] = (int) $chosen->get_id();
                    }
                }
                if (!$product) {
                    $product = $chosen;
                    $sample  = self::build_label_sample($chosen);
                }
            }
        }

        $attr_chips    = self::store_attribute_chips();
        $custom_texts  = (isset($meta['custom_texts']) && is_array($meta['custom_texts'])) ? $meta['custom_texts'] : array();
        $custom_metas  = (isset($meta['custom_metas']) && is_array($meta['custom_metas'])) ? $meta['custom_metas'] : array();
        if ($product && !empty($custom_metas)) {
            $meta_keys = array();
            foreach ($custom_metas as $cm) {
                if (!empty($cm['key'])) {
                    $meta_keys[] = $cm['key'];
                }
            }
            $sample['meta'] = self::resolve_product_meta_map($product, $meta_keys);
        }

        // Build preview HTML by replacing known placeholders.
        $preview = $wooqr_label;
        $replacements = array(
            '[brand]' => esc_html($sample['brand']),
            '[post_title]' => esc_html($sample['post_title']),
            '[sku]' => esc_html($sample['sku']),
            '[price]' => $sample['price'], // may contain HTML from WC
            '[regular_price]' => $sample['regular_price'],
            '[sale_price]' => $sample['sale_price'],
            '[stock]' => esc_html($sample['stock']),
            '[stock_qty]' => esc_html($sample['stock_qty']),
            '[short_description]' => esc_html($sample['short_description']),
            '[categories]' => esc_html($sample['categories']),
            '[image]' => esc_url($sample['image']),
            '[variation]' => esc_html(isset($sample['variation']) ? $sample['variation'] : ''),
            '[meta._price]' => $sample['price'],
        );
        foreach ($sample['attrs'] as $attr_label => $attr_val) {
            $replacements['[attr:' . $attr_label . ']'] = esc_html($attr_val);
        }
        foreach ($custom_texts as $tkey => $trow) {
            $replacements['[text:' . $tkey . ']'] = esc_html(isset($trow['value']) ? $trow['value'] : '');
        }
        if (!empty($sample['meta']) && is_array($sample['meta'])) {
            foreach ($sample['meta'] as $mkey => $mval) {
                $replacements['[meta:' . $mkey . ']'] = esc_html((string) $mval);
            }
        }
        $preview = str_replace(array_keys($replacements), array_values($replacements), $preview);

        $style = sprintf(
            '--wooqr-qr-size:%dpx;--wooqr-price-size:%dpx;--wooqr-brand-size:%dpx;--wooqr-title-size:%dpx;--wooqr-sku-size:%dpx;--wooqr-attr-size:%dpx;--wooqr-custom-size:%dpx;--wooqr-stock-size:%dpx;--wooqr-label-width:%dpx;--wooqr-label-height:%s;--wooqr-label-pad-t:%dpx;--wooqr-label-pad-r:%dpx;--wooqr-label-pad-b:%dpx;--wooqr-label-pad-l:%dpx;--wooqr-border-width:%dpx;--wooqr-border-color:%s;--wooqr-label-bg:%s;--wooqr-qr-bg:%s;--wooqr-price-color:%s;--wooqr-stock-bg:%s;--wooqr-stock-in-bg:%s;--wooqr-stock-out-bg:%s;',
            absint($vars['qr_size']),
            absint($vars['price_size']),
            absint($vars['brand_size']),
            absint($vars['title_size']),
            absint(isset($vars['sku_size']) ? $vars['sku_size'] : 9),
            absint(isset($vars['attr_size']) ? $vars['attr_size'] : (isset($vars['sku_size']) ? $vars['sku_size'] : 9)),
            absint(isset($vars['custom_size']) ? $vars['custom_size'] : (isset($vars['attr_size']) ? $vars['attr_size'] : 9)),
            absint(isset($vars['stock_size']) ? $vars['stock_size'] : 10),
            absint($vars['label_width']),
            !empty($vars['label_height']) ? absint($vars['label_height']) . 'px' : 'auto',
            absint(isset($vars['label_pad_t']) ? $vars['label_pad_t'] : self::default_label_pad_px()),
            absint(isset($vars['label_pad_r']) ? $vars['label_pad_r'] : self::default_label_pad_px()),
            absint(isset($vars['label_pad_b']) ? $vars['label_pad_b'] : self::default_label_pad_px()),
            absint(isset($vars['label_pad_l']) ? $vars['label_pad_l'] : self::default_label_pad_px()),
            absint($vars['border_width']),
            esc_attr($vars['border_color']),
            esc_attr($vars['label_bg']),
            esc_attr($vars['qr_bg']),
            esc_attr($vars['price_color']),
            esc_attr(!empty($vars['stock_in_bg']) ? $vars['stock_in_bg'] : $vars['stock_bg']),
            esc_attr(!empty($vars['stock_in_bg']) ? $vars['stock_in_bg'] : '#2e7d32'),
            esc_attr(!empty($vars['stock_out_bg']) ? $vars['stock_out_bg'] : '#c62828')
        );

        $current_page = admin_url('admin.php?page=wooqr-label-design');
        $catalog      = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::catalog() : array();
        $catalog_item = isset($catalog[$slot]) ? $catalog[$slot] : array('name' => 'Label', 'slug' => 'label');
        $label_name   = ! empty($meta['name']) ? $meta['name'] : $catalog_item['name'];
        $default_ref  = class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::get_default_ref() : array('type' => 'preset', 'slot' => 1);
        $default_slot = isset($default_ref['slot']) ? (int) $default_ref['slot'] : max(1, min($max, absint(get_option('wooqr_default_label_slot', 1))));
        $is_default   = class_exists('WooQR_Label_Templates')
            ? WooQR_Label_Templates::is_default($slot, $is_custom ? $custom_id : '')
            : ($slot === $default_slot && !$is_custom);
        $qr_designs   = class_exists('WooQR_QR_Designs') ? WooQR_QR_Designs::list_for_select() : array();
        $cur_design   = ! empty($meta['qr_design_id']) ? (string) $meta['qr_design_id'] : '';
        $slot_descs   = array(
            1  => __('Accent header · QR right', 'woocommerce-qrc'),
            2  => __('Title left · price & QR right', 'woocommerce-qrc'),
            3  => __('Big price left · QR right', 'woocommerce-qrc'),
            4  => __('Sale ribbon header', 'woocommerce-qrc'),
            5  => __('Scan-to-buy call-out', 'woocommerce-qrc'),
            6  => __('Colored header bar', 'woocommerce-qrc'),
            7  => __('Orange promo header', 'woocommerce-qrc'),
            8  => __('Just a big QR code', 'woocommerce-qrc'),
            9  => __('Oversized price focus', 'woocommerce-qrc'),
            10 => __('Vertical · punch hole', 'woocommerce-qrc'),
            11 => __('Clean, borderless', 'woocommerce-qrc'),
            12 => __('Two prices · shelf edge', 'woocommerce-qrc'),
        );
        $slot_desc    = isset($slot_descs[ $slot ]) ? $slot_descs[ $slot ] : '';
        if ($is_custom && $custom_id && class_exists('WooQR_Custom_Labels')) {
            $custom_desc_row = WooQR_Custom_Labels::get($custom_id);
            if ($custom_desc_row && !empty($custom_desc_row['desc'])) {
                $slot_desc = (string) $custom_desc_row['desc'];
            }
        }
        $px_per_mm    = 96 / 25.4;
        $active_qr_name = __('Site-wide default', 'woocommerce-qrc');
        foreach ($qr_designs as $qd) {
            if ($cur_design === $qd['id']) {
                $active_qr_name = $qd['name'];
                break;
            }
        }
        $size_unit = isset($vars['label_size_unit']) ? $vars['label_size_unit'] : 'mm';
        if (!in_array($size_unit, array('mm', 'cm', 'in', 'px'), true)) {
            $size_unit = 'mm';
        }
        $lw_px = absint(isset($vars['label_width']) ? $vars['label_width'] : 420);
        $lh_px = absint(isset($vars['label_height']) ? $vars['label_height'] : 0);
        $qr_px = absint(isset($vars['qr_size']) ? $vars['qr_size'] : 70);
        $px_per_mm = 96 / 25.4;
        if ('cm' === $size_unit) {
            $disp_w = round($lw_px / ($px_per_mm * 10), 2);
            $disp_h = $lh_px ? round($lh_px / ($px_per_mm * 10), 2) : '';
            $qr_disp = round($qr_px / ($px_per_mm * 10), 2);
        } elseif ('in' === $size_unit) {
            $disp_w = round($lw_px / 96, 3);
            $disp_h = $lh_px ? round($lh_px / 96, 3) : '';
            $qr_disp = round($qr_px / 96, 3);
        } elseif ('px' === $size_unit) {
            $disp_w = $lw_px;
            $disp_h = $lh_px ? $lh_px : '';
            $qr_disp = $qr_px;
        } else {
            $disp_w = round($lw_px / $px_per_mm, 2);
            $disp_h = $lh_px ? round($lh_px / $px_per_mm, 2) : '';
            $qr_disp = round($qr_px / $px_per_mm, 2);
        }
        $w_mm      = round($lw_px / $px_per_mm, 1);
        $h_mm      = $lh_px ? round($lh_px / $px_per_mm, 1) : 0;
        $dims_text = $h_mm ? sprintf('%s × %s mm', $w_mm, $h_mm) : sprintf('%s mm wide', $w_mm);
        $selected_preset = $this->match_label_size_preset($lw_px, $lh_px);
        $layout_meta = isset($meta['layout']) && is_array($meta['layout']) ? $meta['layout'] : array();
        $header_bg   = !empty($layout_meta['headerBg']) ? sanitize_hex_color($layout_meta['headerBg']) : '#f5f5f5';
        $footer_bg   = !empty($layout_meta['footerBg']) ? sanitize_hex_color($layout_meta['footerBg']) : '#f5f5f5';
        if (!$header_bg) {
            $header_bg = '#f5f5f5';
        }
        if (!$footer_bg) {
            $footer_bg = '#f5f5f5';
        }
        ?>
        <div class="wrap">
            <h1 class="screen-reader-text"><?php esc_html_e('Label Design', 'woocommerce-qrc'); ?></h1>
            <div class="wqr-label-design" id="wqr-label-design-app">
            <header class="wqr-prop-header">
                <div>
                    <p class="wqr-kicker"><?php esc_html_e('WooCommerce QR', 'woocommerce-qrc'); ?></p>
                    <h1><?php esc_html_e('Label Design', 'woocommerce-qrc'); ?></h1>
                    <p class="wqr-sub"><?php esc_html_e('Pick a template from the library and a QR design at the top. Presets are fixed — duplicate one to rename and customize.', 'woocommerce-qrc'); ?></p>
                </div>
                <div class="wqr-header-tools">
                    <button type="button" class="wqr-btn wqr-btn-ghost" id="wqr-btn-import"><?php esc_html_e('Import', 'woocommerce-qrc'); ?></button>
                    <button type="button" class="wqr-btn wqr-btn-ghost" id="wqr-btn-export"><?php esc_html_e('Export', 'woocommerce-qrc'); ?></button>
                </div>
            </header>

            <div class="wqr-view" id="wqr-label-view-browse">
                <div class="wqr-studio">
                    <aside class="wqr-library">
                        <div class="wqr-library-head"><h2><?php esc_html_e('Library', 'woocommerce-qrc'); ?></h2></div>
                        <div class="wqr-library-list" id="wqr-label-library-list" role="listbox" aria-label="<?php esc_attr_e('Label templates', 'woocommerce-qrc'); ?>">
                            <p class="wqr-library-group"><?php esc_html_e('Presets', 'woocommerce-qrc'); ?></p>
                            <?php foreach ($catalog as $id => $item) :
                                $preset_selected = !$is_custom && $slot === (int) $id;
                                $preset_default  = class_exists('WooQR_Label_Templates') && WooQR_Label_Templates::is_default((int) $id);
                                ?>
                                <button type="button" class="wqr-lib-row<?php echo $preset_selected ? ' is-selected' : ''; ?>" role="option" aria-selected="<?php echo $preset_selected ? 'true' : 'false'; ?>" data-value="<?php echo esc_attr((string) (int) $id); ?>">
                                    <span class="wqr-row-meta">
                                        <span class="wqr-row-title">
                                            <span class="wqr-name"><?php echo esc_html($item['name']); ?></span>
                                            <?php if ($preset_default) : ?>
                                                <span class="wqr-chip wqr-chip-default"><?php esc_html_e('Default', 'woocommerce-qrc'); ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="wqr-row-sub"><?php esc_html_e('Preset', 'woocommerce-qrc'); ?></span>
                                    </span>
                                </button>
                            <?php endforeach; ?>
                            <?php if (!empty($custom_labels)) : ?>
                                <p class="wqr-library-group"><?php esc_html_e('My templates', 'woocommerce-qrc'); ?></p>
                                <?php foreach ($custom_labels as $custom_row) :
                                    $custom_selected = $is_custom && $custom_id === $custom_row['id'];
                                    $custom_default  = class_exists('WooQR_Label_Templates') && WooQR_Label_Templates::is_default(1, $custom_row['id']);
                                    ?>
                                    <button type="button" class="wqr-lib-row<?php echo $custom_selected ? ' is-selected' : ''; ?>" role="option" aria-selected="<?php echo $custom_selected ? 'true' : 'false'; ?>" data-value="<?php echo esc_attr('custom-' . $custom_row['id']); ?>">
                                        <span class="wqr-row-meta">
                                            <span class="wqr-row-title">
                                                <span class="wqr-name"><?php echo esc_html($custom_row['name']); ?></span>
                                                <?php if ($custom_default) : ?>
                                                    <span class="wqr-chip wqr-chip-default"><?php esc_html_e('Default', 'woocommerce-qrc'); ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="wqr-row-sub"><?php esc_html_e('Custom', 'woocommerce-qrc'); ?></span>
                                        </span>
                                    </button>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </aside>
                    <div class="wqr-browse-main">
                    <div class="wqr-pickbar">
                        <label for="wooqr-select-design" class="screen-reader-text"><?php esc_html_e('Template', 'woocommerce-qrc'); ?></label>
                        <select id="wooqr-select-design" class="screen-reader-text" tabindex="-1" aria-hidden="true">
                            <optgroup label="<?php esc_attr_e('Presets', 'woocommerce-qrc'); ?>">
                            <?php
                            foreach ($catalog as $id => $item) {
                                printf(
                                    '<option value="%1$d" data-desc="%4$s" %3$s>%2$s</option>',
                                    (int) $id,
                                    esc_html($item['name']),
                                    selected(!$is_custom && $slot === (int) $id, true, false),
                                    esc_attr(isset($slot_descs[ $id ]) ? $slot_descs[ $id ] : '')
                                );
                            }
                            ?>
                            </optgroup>
                            <?php if (!empty($custom_labels)) : ?>
                            <optgroup label="<?php esc_attr_e('My templates', 'woocommerce-qrc'); ?>">
                                <?php foreach ($custom_labels as $custom_row) : ?>
                                    <option value="<?php echo esc_attr('custom-' . $custom_row['id']); ?>" data-kind="custom" data-desc="<?php echo esc_attr($custom_row['desc']); ?>" <?php selected($is_custom && $custom_id === $custom_row['id'], true); ?>>
                                        <?php echo esc_html($custom_row['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        </select>
                        <label class="wqr-field" for="wqr-pick-qr">
                            <span><?php esc_html_e('QR code design', 'woocommerce-qrc'); ?></span>
                            <select id="wqr-pick-qr" class="wqr-control">
                                <option value="" <?php selected(empty($cur_design)); ?>><?php esc_html_e('Site-wide default', 'woocommerce-qrc'); ?></option>
                                <?php foreach ($qr_designs as $qd) : ?>
                                    <option value="<?php echo esc_attr($qd['id']); ?>" <?php selected($cur_design, $qd['id']); ?>><?php echo esc_html($qd['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <div class="wqr-status-cell">
                            <span class="wqr-chip <?php echo $is_default ? 'wqr-chip-default' : ($is_custom ? 'wqr-chip-custom' : 'wqr-chip-preset'); ?>" id="wqr-status-chip">
                                <?php
                                if ($is_default) {
                                    echo $is_custom
                                        ? esc_html__('Default template', 'woocommerce-qrc')
                                        : esc_html__('Default preset', 'woocommerce-qrc');
                                } elseif ($is_custom) {
                                    esc_html_e('Custom', 'woocommerce-qrc');
                                } else {
                                    esc_html_e('Preset', 'woocommerce-qrc');
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="wqr-stage">
                        <div class="wqr-stage-body">
                            <div class="wqr-preview-card">
                                <div id="wqr-browse-preview-host">
                                    <div id="wooqr-label-builder" class="wooqr-label-design" style="<?php echo esc_attr($style); ?>"
                                        data-permalink="<?php echo esc_url($sample['permalink']); ?>">
                                        <?php echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin template preview ?>
                                    </div>
                                </div>
                            </div>
                            <div class="wqr-stage-caption">
                                <h4 id="wqr-stage-name"><?php echo esc_html($label_name); ?></h4>
                                <p id="wqr-stage-desc"><?php echo esc_html($slot_desc); ?></p>
                                <div class="wqr-dims">
                                    <span><?php echo esc_html($dims_text); ?></span>
                                    <span>·</span>
                                    <span id="wqr-stage-qr-label"><?php echo esc_html($active_qr_name); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="wqr-lock-banner<?php echo $is_custom ? '' : ' is-on'; ?>" id="wqr-lock-banner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <span><strong><?php esc_html_e('Preset templates can\'t be edited.', 'woocommerce-qrc'); ?></strong> <?php esc_html_e('Choose the QR design above, or Duplicate to rename & customize the layout.', 'woocommerce-qrc'); ?></span>
                        </div>
                        <div class="wqr-stage-footer">
                            <div class="wqr-hint" id="wqr-stage-hint"><?php echo $is_custom ? esc_html__('Custom · editable', 'woocommerce-qrc') : esc_html__('Preset · locked', 'woocommerce-qrc'); ?></div>
                            <div class="wqr-stage-acts<?php echo $is_custom ? '' : ' mode-preset'; ?>" id="wqr-stage-acts">
                                <button type="button" class="wqr-btn wqr-btn-ghost wqr-btn-sm" id="wqr-btn-set-default"><?php esc_html_e('Use as default', 'woocommerce-qrc'); ?></button>
                                <button type="button" class="wqr-btn wqr-btn-primary wqr-btn-sm" id="wqr-btn-duplicate"><?php esc_html_e('Duplicate to customize', 'woocommerce-qrc'); ?></button>
                                <button type="button" class="wqr-btn wqr-btn-primary wqr-btn-sm" id="wqr-btn-edit-label"><?php esc_html_e('Edit', 'woocommerce-qrc'); ?></button>
                                <button type="button" class="wqr-btn wqr-btn-danger-text" id="wqr-btn-delete-label"><?php esc_html_e('Delete', 'woocommerce-qrc'); ?></button>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

            <div class="wqr-view" id="wqr-label-view-edit" hidden>
                <div class="wqr-edit-shell">
                    <div class="wqr-edit-top">
                        <button type="button" class="wqr-btn wqr-btn-ghost wqr-btn-sm" id="wqr-btn-back"><?php esc_html_e('← Templates', 'woocommerce-qrc'); ?></button>
                        <label class="wqr-field wqr-field--name" for="wqr-edit-label-name">
                            <span><?php esc_html_e('Name', 'woocommerce-qrc'); ?></span>
                            <input type="text" class="wqr-control" id="wqr-edit-label-name" value="<?php echo esc_attr($label_name); ?>" />
                        </label>
                        <div class="wqr-field wqr-field--units">
                            <span><?php esc_html_e('Unit', 'woocommerce-qrc'); ?></span>
                            <div class="wooqr-unit-toggle" id="wooqr-f-label-units" role="group" aria-label="<?php esc_attr_e('Label size units', 'woocommerce-qrc'); ?>">
                                <button type="button" class="button<?php echo 'mm' === $size_unit ? ' is-on' : ''; ?>" data-unit="mm">mm</button>
                                <button type="button" class="button<?php echo 'cm' === $size_unit ? ' is-on' : ''; ?>" data-unit="cm">cm</button>
                                <button type="button" class="button<?php echo 'in' === $size_unit ? ' is-on' : ''; ?>" data-unit="in">in</button>
                                <button type="button" class="button<?php echo 'px' === $size_unit ? ' is-on' : ''; ?>" data-unit="px">px</button>
                            </div>
                            <input type="hidden" id="wooqr-f-label-size-unit" value="<?php echo esc_attr($size_unit); ?>" />
                            <input type="hidden" id="wooqr-f-label-width" value="<?php echo esc_attr($lw_px); ?>" />
                            <input type="hidden" id="wooqr-f-label-height" value="<?php echo esc_attr($lh_px); ?>" />
                        </div>
                        <label class="wqr-field wqr-field--qr-design" for="wqr-edit-qr-design">
                            <span><?php esc_html_e('QR code design', 'woocommerce-qrc'); ?></span>
                            <span class="wqr-select-wrap">
                                <select id="wqr-edit-qr-design" class="wqr-control">
                                    <option value="" <?php selected(empty($cur_design)); ?>><?php esc_html_e('Site-wide default', 'woocommerce-qrc'); ?></option>
                                    <?php foreach ($qr_designs as $qd) : ?>
                                        <option value="<?php echo esc_attr($qd['id']); ?>" <?php selected($cur_design, $qd['id']); ?>><?php echo esc_html($qd['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </span>
                        </label>
                        <label class="wqr-field wqr-field--preview-product" for="wqr-preview-product">
                            <span><?php esc_html_e('Preview product', 'woocommerce-qrc'); ?></span>
                            <span class="wqr-select-wrap">
                                <select id="wqr-preview-product" class="wqr-control">
                                    <?php
                                    $selected_preview = !empty($sample['preview_parent_id'])
                                        ? (int) $sample['preview_parent_id']
                                        : (int) $sample['product_id'];
                                    foreach ($preview_products as $pp) :
                                        ?>
                                        <option value="<?php echo esc_attr($pp['id']); ?>" <?php selected($selected_preview, $pp['id']); ?>>
                                            <?php echo esc_html($pp['name'] . ('variable' === $pp['type'] ? ' (variable)' : '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if (empty($preview_products)) : ?>
                                        <option value="0"><?php esc_html_e('No products found', 'woocommerce-qrc'); ?></option>
                                    <?php endif; ?>
                                </select>
                            </span>
                        </label>
                        <button type="button" class="wqr-btn wqr-btn-primary wqr-btn-save" id="wooqr-save-label"><?php esc_html_e('Save label', 'woocommerce-qrc'); ?></button>
                        <span id="wooqr-save-status"></span>
                    </div>
                    <div class="wqr-body-grid">
                        <div class="wqr-cust">
                            <div class="wqr-cust-tabs" role="tablist">
                                <div class="wqr-cust-tabs__nav">
                                    <button type="button" class="wqr-tab is-active" role="tab" aria-selected="true" data-tab="layout" id="wooqr-tab-layout"><?php esc_html_e('Layout', 'woocommerce-qrc'); ?></button>
                                    <button type="button" class="wqr-tab" role="tab" aria-selected="false" data-tab="styling" id="wooqr-tab-styling"><?php esc_html_e('Styling', 'woocommerce-qrc'); ?></button>
                                    <button type="button" class="wqr-tab" role="tab" aria-selected="false" data-tab="advanced" id="wooqr-tab-advanced"><?php esc_html_e('Advanced HTML', 'woocommerce-qrc'); ?></button>
                                </div>
                                <div class="wqr-cust-tabs__actions" id="wqr-styling-acc-toolbar" hidden>
                                    <button type="button" class="wqr-btn wqr-btn-sm" id="wqr-styling-expand-all"><?php esc_html_e('Expand all', 'woocommerce-qrc'); ?></button>
                                    <button type="button" class="wqr-btn wqr-btn-sm" id="wqr-styling-collapse-all"><?php esc_html_e('Collapse all', 'woocommerce-qrc'); ?></button>
                                </div>
                            </div>
                            <div class="wqr-pane" id="wooqr-pane-layout" role="tabpanel" aria-labelledby="wooqr-tab-layout">
                    <section class="wooqr-layout-designer" aria-label="<?php esc_attr_e('Layout designer', 'woocommerce-qrc'); ?>">
                        <input type="checkbox" id="wooqr-layout-enabled" checked hidden aria-hidden="true" />
                        <div class="wooqr-layout-designer__head">
                            <div class="wooqr-layout-designer__head-text">
                                <h2><?php esc_html_e('Layout designer', 'woocommerce-qrc'); ?></h2>
                                <p class="description"><?php esc_html_e('Arrange zones first, then drag WooCommerce fields from the tray below.', 'woocommerce-qrc'); ?></p>
                            </div>
                            <button type="button" class="wqr-btn wqr-btn-sm" id="wooqr-open-token-map"><?php esc_html_e('Token map', 'woocommerce-qrc'); ?></button>
                        </div>
                        <div class="wooqr-layout-canvas" id="wooqr-layout-canvas">
                            <details class="wooqr-layout-panel" open>
                                <summary class="wooqr-layout-panel__head">
                                    <span class="wooqr-layout-panel__title"><?php esc_html_e('Header', 'woocommerce-qrc'); ?></span>
                                    <span class="wooqr-layout-panel__tools" onclick="event.stopPropagation();">
                                        <button type="button" class="wqr-btn wqr-btn-sm wooqr-layout-add-row" data-slot="header"><?php esc_html_e('+ Add row', 'woocommerce-qrc'); ?></button>
                                        <?php $this->render_layout_align_popover('header', 'h', null, true); ?>
                                    </span>
                                </summary>
                                <div class="wooqr-layout-panel__body">
                                    <div class="wooqr-layout-zone wooqr-layout-zone--header" data-slot="header" id="wooqr-layout-header">
                                        <div class="wooqr-layout-zone__band">
                                            <div class="wooqr-layout-slot-list wooqr-layout-slot-list--rows"></div>
                                        </div>
                                    </div>
                                </div>
                            </details>
                            <details class="wooqr-layout-panel wooqr-layout-panel--content" open>
                                <summary class="wooqr-layout-panel__head">
                                    <span class="wooqr-layout-panel__title"><?php esc_html_e('Content', 'woocommerce-qrc'); ?></span>
                                    <span class="wooqr-layout-panel__hint"><?php esc_html_e('Left 45% · drag the handle to resize columns', 'woocommerce-qrc'); ?></span>
                                </summary>
                                <div class="wooqr-layout-panel__body">
                                    <div class="wooqr-layout-mid" id="wooqr-layout-mid">
                                        <div class="wooqr-layout-zone wooqr-layout-zone--left" data-slot="left" id="wooqr-layout-left" style="width:45%;">
                                            <div class="wooqr-layout-zone__bar">
                                                <p class="wooqr-layout-zone__label" id="wooqr-layout-left-label"><?php esc_html_e('Left', 'woocommerce-qrc'); ?></p>
                                                <button type="button" class="wqr-btn wqr-btn-sm wooqr-layout-add-row" data-slot="left"><?php esc_html_e('+ Add row', 'woocommerce-qrc'); ?></button>
                                                <?php $this->render_layout_align_popover('left', 'v'); ?>
                                                <?php $this->render_layout_align_popover('left', 'h'); ?>
                                            </div>
                                            <div class="wooqr-layout-zone__band">
                                                <div class="wooqr-layout-slot-list wooqr-layout-slot-list--rows"></div>
                                            </div>
                                        </div>
                                        <div class="wooqr-layout-splitter" id="wooqr-layout-splitter" title="<?php esc_attr_e('Drag to resize columns', 'woocommerce-qrc'); ?>" role="separator" aria-orientation="vertical">
                                            <span class="wooqr-layout-splitter__grip" aria-hidden="true"></span>
                                        </div>
                                        <div class="wooqr-layout-zone wooqr-layout-zone--right" data-slot="right" id="wooqr-layout-right">
                                            <div class="wooqr-layout-zone__bar">
                                                <p class="wooqr-layout-zone__label"><?php esc_html_e('Right', 'woocommerce-qrc'); ?></p>
                                                <button type="button" class="wqr-btn wqr-btn-sm wooqr-layout-add-row" data-slot="right"><?php esc_html_e('+ Add row', 'woocommerce-qrc'); ?></button>
                                                <?php $this->render_layout_align_popover('right', 'v'); ?>
                                                <?php $this->render_layout_align_popover('right', 'h', 'right'); ?>
                                            </div>
                                            <div class="wooqr-layout-zone__band">
                                                <div class="wooqr-layout-slot-list wooqr-layout-slot-list--rows"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </details>
                            <details class="wooqr-layout-panel" open>
                                <summary class="wooqr-layout-panel__head">
                                    <span class="wooqr-layout-panel__title"><?php esc_html_e('Footer', 'woocommerce-qrc'); ?></span>
                                    <span class="wooqr-layout-panel__tools" onclick="event.stopPropagation();">
                                        <button type="button" class="wqr-btn wqr-btn-sm wooqr-layout-add-row" data-slot="footer"><?php esc_html_e('+ Add row', 'woocommerce-qrc'); ?></button>
                                        <?php $this->render_layout_align_popover('footer', 'h', null, true); ?>
                                    </span>
                                </summary>
                                <div class="wooqr-layout-panel__body">
                                    <div class="wooqr-layout-zone wooqr-layout-zone--footer" data-slot="footer" id="wooqr-layout-footer">
                                        <div class="wooqr-layout-zone__band">
                                            <div class="wooqr-layout-slot-list wooqr-layout-slot-list--rows"></div>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <div class="wooqr-field-library">
                            <div class="wooqr-field-library__head">
                                <h3 class="wooqr-field-library__title"><?php esc_html_e('Field library', 'woocommerce-qrc'); ?></h3>
                                <p class="description"><?php esc_html_e('Drag WooCommerce fields onto the zones above. Custom texts can be edited or removed here.', 'woocommerce-qrc'); ?></p>
                            </div>
                        <div class="wooqr-layout-chip-tray" id="wooqr-layout-chips">
                            <div class="wooqr-layout-chip-row">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Product', 'woocommerce-qrc'); ?></p>
                                <span class="wooqr-layout-chip" draggable="true" data-field="title" data-token="[post_title]"><?php esc_html_e('Title', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="sku" data-token="[sku]"><?php esc_html_e('SKU', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="brand" data-token="[brand]"><?php esc_html_e('Brand', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="short_description" data-token="[short_description]"><?php esc_html_e('Short description', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="categories" data-token="[categories]"><?php esc_html_e('Categories', 'woocommerce-qrc'); ?></span>
                            </div>
                            <div class="wooqr-layout-chip-row">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Pricing', 'woocommerce-qrc'); ?></p>
                                <span class="wooqr-layout-chip" draggable="true" data-field="price" data-token="[price]" title="<?php esc_attr_e('Effective price (sale if on sale)', 'woocommerce-qrc'); ?>"><?php esc_html_e('Price', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="regular_price" data-token="[regular_price]"><?php esc_html_e('Regular price', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="sale_price" data-token="[sale_price]"><?php esc_html_e('Sale price', 'woocommerce-qrc'); ?></span>
                            </div>
                            <div class="wooqr-layout-chip-row">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Inventory', 'woocommerce-qrc'); ?></p>
                                <span class="wooqr-layout-chip" draggable="true" data-field="stock" data-token="[stock]"><?php esc_html_e('Stock status', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="stock_qty" data-token="[stock_qty]"><?php esc_html_e('Stock qty', 'woocommerce-qrc'); ?></span>
                            </div>
                            <div class="wooqr-layout-chip-row" id="wooqr-layout-attr-chips">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Attributes', 'woocommerce-qrc'); ?> <span class="wooqr-layout-chip-label__hint"><?php esc_html_e('(variable products / variations)', 'woocommerce-qrc'); ?></span></p>
                                <span class="wooqr-layout-chip" draggable="true" data-field="variation" data-token="[variation]" title="<?php esc_attr_e('All selected variation attributes as one line', 'woocommerce-qrc'); ?>"><?php esc_html_e('Variation', 'woocommerce-qrc'); ?></span>
                                <?php foreach ($attr_chips as $ac) : ?>
                                    <span class="wooqr-layout-chip" draggable="true" data-field="<?php echo esc_attr($ac['field']); ?>" data-token="<?php echo esc_attr('[' . $ac['field'] . ']'); ?>" data-attr-label="<?php echo esc_attr($ac['label']); ?>"><?php echo esc_html($ac['label']); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="wooqr-layout-chip-row">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Media', 'woocommerce-qrc'); ?></p>
                                <span class="wooqr-layout-chip" draggable="true" data-field="image" data-token="[image]"><?php esc_html_e('Product image', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="qr" data-token="[qr]"><?php esc_html_e('QR code', 'woocommerce-qrc'); ?></span>
                            </div>
                            <div class="wooqr-layout-chip-row" id="wooqr-layout-custom-chips">
                                <p class="wooqr-layout-chip-label"><?php esc_html_e('Custom', 'woocommerce-qrc'); ?></p>
                                <?php foreach ($custom_texts as $ct_key => $ct_row) :
                                    $ct_name = isset($ct_row['name']) ? $ct_row['name'] : $ct_key;
                                    ?>
                                    <span class="wooqr-layout-chip wooqr-layout-chip--custom" draggable="true" data-field="<?php echo esc_attr('text:' . $ct_key); ?>" data-token="<?php echo esc_attr('[text:' . $ct_key . ']'); ?>" data-text-key="<?php echo esc_attr($ct_key); ?>" data-text-name="<?php echo esc_attr($ct_name); ?>">
                                        <span class="wooqr-layout-chip__label"><?php echo esc_html($ct_name); ?></span>
                                        <button type="button" class="wooqr-layout-chip__remove" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: custom text name */ __('Remove %s', 'woocommerce-qrc'), $ct_name)); ?>">×</button>
                                    </span>
                                <?php endforeach; ?>
                                <?php foreach ($custom_metas as $cm_key => $cm_row) :
                                    $cm_name = isset($cm_row['name']) ? $cm_row['name'] : $cm_key;
                                    $cm_db   = isset($cm_row['key']) ? $cm_row['key'] : $cm_key;
                                    ?>
                                    <span class="wooqr-layout-chip wooqr-layout-chip--meta" draggable="true" data-field="<?php echo esc_attr('meta:' . $cm_db); ?>" data-token="<?php echo esc_attr('[meta:' . $cm_db . ']'); ?>" data-meta-key="<?php echo esc_attr($cm_db); ?>" data-meta-name="<?php echo esc_attr($cm_name); ?>">
                                        <span class="wooqr-layout-chip__label"><?php echo esc_html($cm_name); ?></span>
                                        <button type="button" class="wooqr-layout-chip__remove" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: custom meta name */ __('Remove %s', 'woocommerce-qrc'), $cm_name)); ?>">×</button>
                                    </span>
                                <?php endforeach; ?>
                                <span class="wooqr-layout-chip" draggable="true" data-field="sep" data-sep-gap="12" data-sep-line="0" data-token=""><?php esc_html_e('Gap', 'woocommerce-qrc'); ?></span>
                                <span class="wooqr-layout-chip" draggable="true" data-field="sep" data-sep-gap="12" data-sep-line="1" data-token=""><?php esc_html_e('Gap line', 'woocommerce-qrc'); ?></span>
                                <button type="button" class="wqr-btn wqr-btn-sm" id="wooqr-add-custom-text"><?php esc_html_e('+ Add custom text', 'woocommerce-qrc'); ?></button>
                                <button type="button" class="wqr-btn wqr-btn-sm" id="wooqr-add-custom-meta"><?php esc_html_e('+ Add custom attribute', 'woocommerce-qrc'); ?></button>
                            </div>
                        </div>

                        <p class="screen-reader-text" id="wooqr-layout-hint"><?php esc_html_e('Drag fields into zones, then drag them to reorder. Preview updates live.', 'woocommerce-qrc'); ?></p>
                        <input type="hidden" id="wooqr-layout-json" value="" />
                        <input type="hidden" id="wooqr-layout-left-pct" value="45" />
                    </section>
                            </div>

                            <div class="wqr-pane" id="wooqr-pane-styling" role="tabpanel" aria-labelledby="wooqr-tab-styling" hidden>
                        <div class="wooqr-label-simple-card">
                            <details class="wooqr-field-acc wqr-layout-structure-acc" open>
                                <summary><?php esc_html_e('Layout structure', 'woocommerce-qrc'); ?> <span class="wooqr-field-acc__hint"><?php esc_html_e('vertical · punch hole · bands · columns', 'woocommerce-qrc'); ?></span></summary>
                                <div class="wooqr-field-acc__body">
                                    <div class="wqr-toggle-row">
                                        <label class="wqr-check-row" title="<?php esc_attr_e('One column — hide the right column', 'woocommerce-qrc'); ?>">
                                            <input type="checkbox" id="wooqr-layout-vertical" />
                                            <?php esc_html_e('Vertical layout (single column)', 'woocommerce-qrc'); ?>
                                        </label>
                                        <label class="wqr-check-row" title="<?php esc_attr_e('Show a hang-tag punch hole at the top', 'woocommerce-qrc'); ?>">
                                            <input type="checkbox" id="wooqr-layout-punch" />
                                            <?php esc_html_e('Punch hole (hang tag)', 'woocommerce-qrc'); ?>
                                        </label>
                                    </div>
                                    <div class="wqr-field-grid wqr-field-grid--2">
                                        <label class="wqr-field">
                                            <span class="wqr-field__label"><?php esc_html_e('Header height (px)', 'woocommerce-qrc'); ?></span>
                                            <input type="number" class="wqr-control" id="wooqr-layout-hdr-h" min="24" max="120" value="36" />
                                        </label>
                                        <label class="wqr-field">
                                            <span class="wqr-field__label"><?php esc_html_e('Footer height (px)', 'woocommerce-qrc'); ?></span>
                                            <input type="number" class="wqr-control" id="wooqr-layout-ftr-h" min="24" max="120" value="32" />
                                        </label>
                                        <?php $this->render_color_swatch('wooqr-layout-header-bg', __('Header background', 'woocommerce-qrc'), $header_bg); ?>
                                        <?php $this->render_color_swatch('wooqr-layout-footer-bg', __('Footer background', 'woocommerce-qrc'), $footer_bg); ?>
                                    </div>
                                    <p class="description"><?php esc_html_e('Band sizes and colors apply to the header and footer. Field size, color, and QR size are set on the Layout tab by selecting a field.', 'woocommerce-qrc'); ?></p>
                                </div>
                            </details>

                            <details class="wooqr-field-acc" open>
                                <summary><?php esc_html_e('Label', 'woocommerce-qrc'); ?> <span class="wooqr-field-acc__hint"><?php esc_html_e('size · padding · border · background', 'woocommerce-qrc'); ?></span></summary>
                                <div class="wooqr-field-acc__body">
                                    <div class="wqr-field-block">
                                        <span class="wqr-field-block__label"><?php esc_html_e('Quick preset', 'woocommerce-qrc'); ?></span>
                                        <span class="wqr-select-wrap wqr-select-wrap--block">
                                            <select id="wooqr-f-label-size-preset" class="wqr-control">
                                                <option value="" <?php selected($selected_preset, ''); ?>><?php esc_html_e('Custom size', 'woocommerce-qrc'); ?></option>
                                                <option value="66.675x25.4" data-unit="mm" <?php selected($selected_preset, '66.675x25.4'); ?>><?php esc_html_e('Avery 5160 — 2.625″ × 1″', 'woocommerce-qrc'); ?></option>
                                                <option value="101.6x50.8" data-unit="mm" <?php selected($selected_preset, '101.6x50.8'); ?>><?php esc_html_e('Avery 5163 — 4″ × 2″', 'woocommerce-qrc'); ?></option>
                                                <option value="63.5x38.1" data-unit="mm" <?php selected($selected_preset, '63.5x38.1'); ?>><?php esc_html_e('Avery 5164-ish — 2.5″ × 1.5″', 'woocommerce-qrc'); ?></option>
                                                <option value="70x36" data-unit="mm" <?php selected($selected_preset, '70x36'); ?>><?php esc_html_e('EU 70 × 36 mm', 'woocommerce-qrc'); ?></option>
                                                <option value="50x30" data-unit="mm" <?php selected($selected_preset, '50x30'); ?>><?php esc_html_e('Shelf 50 × 30 mm', 'woocommerce-qrc'); ?></option>
                                                <option value="40x40" data-unit="mm" <?php selected($selected_preset, '40x40'); ?>><?php esc_html_e('Square 40 × 40 mm', 'woocommerce-qrc'); ?></option>
                                            </select>
                                        </span>
                                    </div>
                                    <div class="wqr-field-block">
                                        <span class="wqr-field-block__label"><?php esc_html_e('Size', 'woocommerce-qrc'); ?></span>
                                        <div class="wqr-inline-row-grid">
                                            <?php $this->render_inline_dim_control('wooqr-f-label-w-display', __('Width', 'woocommerce-qrc'), $disp_w); ?>
                                            <?php $this->render_inline_dim_control('wooqr-f-label-h-display', __('Height', 'woocommerce-qrc'), $disp_h, __('Auto', 'woocommerce-qrc')); ?>
                                        </div>
                                    </div>
                                    <div class="wqr-field-block">
                                        <span class="wqr-field-block__label"><?php esc_html_e('Padding', 'woocommerce-qrc'); ?> <span class="wqr-unit-suffix" data-unit-for="label"></span></span>
                                        <?php $this->render_label_padding_grid($vars, $size_unit); ?>
                                    </div>
                                    <p class="description wqr-field-block__hint" id="wooqr-f-label-size-hint">
                                        <?php
                                        echo esc_html(
                                            sprintf(
                                                /* translators: 1: width px, 2: height px or Auto */
                                                __('Preview size: %1$spx × %2$s (CSS px @ 96dpi). Height is the whole label, including empty space under the content. Leave Height empty to fit the content.', 'woocommerce-qrc'),
                                                $lw_px,
                                                $lh_px ? (string) $lh_px . 'px' : __('Auto', 'woocommerce-qrc')
                                            )
                                        );
                                        ?>
                                    </p>
                                    <div class="wqr-field-block wqr-label-chrome-grid">
                                        <?php $this->render_px_size_control('wooqr-f-border-width', __('Border width', 'woocommerce-qrc'), absint($vars['border_width']), 0, 16); ?>
                                        <div class="wqr-color-row">
                                            <?php $this->render_color_swatch('wooqr-f-border-color', __('Border color', 'woocommerce-qrc'), $vars['border_color'], 'stacked'); ?>
                                            <?php $this->render_color_swatch('wooqr-f-label-bg', __('Label background', 'woocommerce-qrc'), $vars['label_bg'], 'stacked'); ?>
                                        </div>
                                    </div>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" open data-layout-fields="qr">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('qr', __('QR code', 'woocommerce-qrc'), !isset($zones['qr']) || !empty($zones['qr'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php
                                    $this->render_unit_size_control(
                                        'wooqr-f-qr-size-display',
                                        'wooqr-f-qr-size-range',
                                        'wooqr-f-qr-size',
                                        __('Size', 'woocommerce-qrc'),
                                        $qr_disp,
                                        $qr_px,
                                        24,
                                        400
                                    );
                                    ?>
                                    <?php $this->render_color_swatch('wooqr-f-qr-bg', __('QR background', 'woocommerce-qrc'), $vars['qr_bg'], 'stacked'); ?>
                                    <p class="description wqr-acc-footnote"><?php esc_html_e('QR design is chosen in the bar above. Edit templates under QR Design → Templates.', 'woocommerce-qrc'); ?></p>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" open data-layout-fields="title">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('title', __('Product title', 'woocommerce-qrc'), !empty($zones['title'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php $this->render_px_size_control('wooqr-f-title-size', __('Size', 'woocommerce-qrc'), absint($vars['title_size']), 10, 36); ?>
                                    <?php $this->render_field_style_controls('title', $vars, array('default_weight' => 600, 'default_color' => '#111111')); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" open data-layout-fields="price">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('price', __('Product price', 'woocommerce-qrc'), !isset($zones['price']) || !empty($zones['price'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php $this->render_px_size_control('wooqr-f-price-size', __('Size', 'woocommerce-qrc'), absint($vars['price_size']), 14, 56); ?>
                                    <?php $this->render_color_swatch('wooqr-f-price-color', __('Color', 'woocommerce-qrc'), $vars['price_color'], 'stacked'); ?>
                                    <?php $this->render_field_style_controls('price', $vars, array('show_color' => false, 'default_weight' => 800)); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="sku">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('sku', __('SKU', 'woocommerce-qrc'), !empty($zones['sku'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php $this->render_px_size_control('wooqr-f-sku-size', __('Size', 'woocommerce-qrc'), absint($vars['sku_size']), 7, 18); ?>
                                    <?php $this->render_field_style_controls('sku', $vars, array('default_weight' => 400, 'default_color' => '#333333')); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="attr variation short_description categories stock_qty">
                                <summary>
                                    <span class="wooqr-field-zone-acc__title"><?php esc_html_e('Attributes &amp; detail text', 'woocommerce-qrc'); ?></span>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <p class="description"><?php esc_html_e('Attributes, variation summary, categories, short description, and stock quantity.', 'woocommerce-qrc'); ?></p>
                                    <?php
                                    $attr_size = isset($vars['attr_size']) ? absint($vars['attr_size']) : absint($vars['sku_size']);
                                    $this->render_px_size_control('wooqr-f-attr-size', __('Size', 'woocommerce-qrc'), $attr_size ? $attr_size : 9, 8, 36);
                                    $this->render_field_style_controls('attr', $vars, array('default_weight' => 400, 'default_color' => '#333333'));
                                    ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="stock">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('stock', __('Stock status', 'woocommerce-qrc'), !empty($zones['stock'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php $this->render_px_size_control('wooqr-f-stock-size', __('Size', 'woocommerce-qrc'), isset($vars['stock_size']) ? absint($vars['stock_size']) : 10, 8, 24); ?>
                                    <div class="wqr-color-row">
                                        <?php $this->render_color_swatch('wooqr-f-stock-in-bg', __('In stock', 'woocommerce-qrc'), !empty($vars['stock_in_bg']) ? $vars['stock_in_bg'] : '#2e7d32', 'stacked'); ?>
                                        <?php $this->render_color_swatch('wooqr-f-stock-out-bg', __('Out of stock', 'woocommerce-qrc'), !empty($vars['stock_out_bg']) ? $vars['stock_out_bg'] : '#c62828', 'stacked'); ?>
                                    </div>
                                    <?php $this->render_field_style_controls('stock', $vars, array('default_weight' => 600, 'default_color' => '#ffffff')); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="brand">
                                <summary>
                                    <?php $this->render_zone_field_acc_summary('brand', __('Brand / site name', 'woocommerce-qrc'), !empty($zones['brand'])); ?>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <p class="description"><?php esc_html_e('Uses the site title as [brand]. Add Brand to the layout designer to show it.', 'woocommerce-qrc'); ?></p>
                                    <?php $this->render_px_size_control('wooqr-f-brand-size', __('Size', 'woocommerce-qrc'), absint($vars['brand_size']), 8, 28); ?>
                                    <?php $this->render_field_style_controls('brand', $vars, array('default_weight' => 700, 'default_color' => '#111111')); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="image">
                                <summary>
                                    <span class="wooqr-field-zone-acc__title"><?php esc_html_e('Product image', 'woocommerce-qrc'); ?></span>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <?php $this->render_px_size_control('wooqr-f-image-size', __('Size', 'woocommerce-qrc'), isset($vars['image_size']) ? absint($vars['image_size']) : 72, 24, 200); ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="text meta">
                                <summary>
                                    <span class="wooqr-field-zone-acc__title"><?php esc_html_e('Custom text &amp; meta', 'woocommerce-qrc'); ?></span>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <p class="description"><?php esc_html_e('Edit stored copy in Layout (select the pill). Typography is separate from attributes.', 'woocommerce-qrc'); ?></p>
                                    <?php
                                    $custom_size = isset($vars['custom_size']) ? absint($vars['custom_size']) : (isset($vars['attr_size']) ? absint($vars['attr_size']) : 9);
                                    $this->render_px_size_control('wooqr-f-custom-size', __('Size', 'woocommerce-qrc'), $custom_size ? $custom_size : 9, 8, 36);
                                    $this->render_field_style_controls('custom', $vars, array('default_weight' => 400, 'default_color' => '#333333'));
                                    ?>
                                </div>
                            </details>

                            <details class="wooqr-field-acc wooqr-field-acc--zone" data-layout-fields="sep">
                                <summary>
                                    <span class="wooqr-field-zone-acc__title"><?php esc_html_e('Gap', 'woocommerce-qrc'); ?></span>
                                </summary>
                                <div class="wooqr-field-acc__body">
                                    <p class="description"><?php esc_html_e('Add Gap from the layout tray. Select the pill to set the space from 0 to 48 px.', 'woocommerce-qrc'); ?></p>
                                </div>
                            </details>

                        </div>
                            </div>

                            <div class="wqr-pane" id="wooqr-pane-advanced" role="tabpanel" aria-labelledby="wooqr-tab-advanced" hidden>
                        <div class="wqr-styled-panel wooqr-label-advanced-card is-layout-driven">
                            <div class="wqr-styled-panel__head">
                                <h3><?php esc_html_e('Advanced HTML', 'woocommerce-qrc'); ?></h3>
                                <p class="description" id="wooqr-advanced-html-hint"><?php esc_html_e('This label is built from Layout. Hand-edited HTML stays hidden until you choose to edit it.', 'woocommerce-qrc'); ?></p>
                            </div>
                            <div class="wqr-styled-panel__body">
                                <div id="wooqr-advanced-layout-note" class="wooqr-advanced-layout-note">
                                    <p><?php esc_html_e('Layout is building this label, so there is no HTML to manage here.', 'woocommerce-qrc'); ?></p>
                                    <button type="button" class="wqr-btn" id="wooqr-edit-as-html"><?php esc_html_e('Edit as HTML', 'woocommerce-qrc'); ?></button>
                                </div>
                                <div id="wooqr-advanced-html-editor">
                                    <textarea id="wooqr-label-code" class="wooqr-label-template large-text code"><?php echo esc_textarea($wooqr_label); ?></textarea>
                                    <div class="wqr-advanced-actions">
                                        <button type="button" class="wqr-btn" id="wooqr-apply-label-html"><?php esc_html_e('Use this HTML', 'woocommerce-qrc'); ?></button>
                                        <button type="button" class="wqr-btn" id="wooqr-resume-layout"><?php esc_html_e('Resume layout', 'woocommerce-qrc'); ?></button>
                                        <button type="button" class="wqr-btn" id="wooqr-reset-brand-f"><?php esc_html_e('Reset to this design default', 'woocommerce-qrc'); ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                            </div>
                        </div>
                        <div class="wqr-preview-col">
                            <p class="wqr-preview-eyebrow"><?php esc_html_e('Live preview', 'woocommerce-qrc'); ?></p>
                            <div class="wqr-preview-card">
                                <div id="wqr-edit-preview-host"></div>
                            </div>
                            <div class="wooqr-layout-inspector" id="wooqr-layout-inspector" hidden>
                                <div class="wooqr-layout-inspector__head">
                                    <div class="wooqr-layout-inspector__heading">
                                        <h3 class="wooqr-layout-inspector__title" id="wooqr-layout-inspector-title"><?php esc_html_e('Selected', 'woocommerce-qrc'); ?></h3>
                                        <code class="wooqr-layout-inspector__token-inline" id="wooqr-layout-inspector-token" hidden></code>
                                    </div>
                                    <button type="button" class="wqr-btn wqr-btn-sm wooqr-layout-inspector__close" id="wooqr-layout-inspector-close" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>" title="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>"><?php echo $this->wqr_lucide_icon('x', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                                </div>
                                <div class="wooqr-layout-inspector__body" id="wooqr-layout-inspector-body"></div>
                            </div>
                            <p class="wqr-preview-note"><?php esc_html_e('Preview uses a sample product. QR follows your QR Design selection.', 'woocommerce-qrc'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php $this->render_label_token_map(); ?>

            <div class="wqr-modal-root" id="wqr-modal-export" role="dialog" aria-modal="true" aria-labelledby="wqr-export-title" hidden>
                <div class="wqr-modal">
                    <div class="wqr-modal-head">
                        <div>
                            <h3 id="wqr-export-title"><?php esc_html_e('Export labels', 'woocommerce-qrc'); ?></h3>
                            <p><?php esc_html_e('Download JSON to reuse on another store.', 'woocommerce-qrc'); ?></p>
                        </div>
                        <button type="button" class="wqr-modal-x" data-wqr-close="wqr-modal-export" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>">×</button>
                    </div>
                    <div class="wqr-modal-body">
                        <p class="wqr-note"><?php esc_html_e('Exports the current label template with layout, fields, and styling. QR designs are referenced by ID.', 'woocommerce-qrc'); ?></p>
                    </div>
                    <div class="wqr-modal-foot">
                        <button type="button" class="wqr-btn wqr-btn-ghost" data-wqr-close="wqr-modal-export"><?php esc_html_e('Cancel', 'woocommerce-qrc'); ?></button>
                        <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-export-dl"><?php esc_html_e('Download JSON', 'woocommerce-qrc'); ?></button>
                    </div>
                </div>
            </div>

            <div class="wqr-modal-root" id="wqr-modal-import" role="dialog" aria-modal="true" aria-labelledby="wqr-import-title" hidden>
                <div class="wqr-modal">
                    <div class="wqr-modal-head">
                        <div>
                            <h3 id="wqr-import-title"><?php esc_html_e('Import labels', 'woocommerce-qrc'); ?></h3>
                            <p><?php esc_html_e('Add label templates from a JSON file.', 'woocommerce-qrc'); ?></p>
                        </div>
                        <button type="button" class="wqr-modal-x" data-wqr-close="wqr-modal-import" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>">×</button>
                    </div>
                    <div class="wqr-modal-body">
                        <p class="wqr-note"><?php esc_html_e('Import adds a new custom template. Built-in presets stay locked.', 'woocommerce-qrc'); ?></p>
                        <label class="wqr-field" for="wqr-import-file">
                            <span><?php esc_html_e('JSON file', 'woocommerce-qrc'); ?></span>
                            <input type="file" id="wqr-import-file" class="wqr-control" accept="application/json,.json" />
                        </label>
                    </div>
                    <div class="wqr-modal-foot">
                        <button type="button" class="wqr-btn wqr-btn-ghost" data-wqr-close="wqr-modal-import"><?php esc_html_e('Cancel', 'woocommerce-qrc'); ?></button>
                        <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-import-run"><?php esc_html_e('Import', 'woocommerce-qrc'); ?></button>
                    </div>
                </div>
            </div>
            <div class="wqr-toast" id="wqr-label-toast" role="status" aria-live="polite"></div>
            </div>
        </div>
        <script type="text/javascript">
        window.wooqrLabelEditor = {
            slot: <?php echo (int) $slot; ?>,
            customId: <?php echo wp_json_encode($is_custom ? $custom_id : ''); ?>,
            isCustom: <?php echo $is_custom ? 'true' : 'false'; ?>,
            nonce: <?php echo wp_json_encode(wp_create_nonce('wooqr_save_label')); ?>,
            ajax: <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,
            storeUrl: <?php echo wp_json_encode(rest_url('wc/store/v1/')); ?>,
            restNonce: <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>,
            sample: <?php echo wp_json_encode(array(
                'brand' => $sample['brand'],
                'post_title' => $sample['post_title'],
                'sku' => $sample['sku'],
                'price' => $sample['price'],
                'regular_price' => isset($sample['regular_price']) ? $sample['regular_price'] : '',
                'sale_price' => isset($sample['sale_price']) ? $sample['sale_price'] : '',
                'stock' => $sample['stock'],
                'stock_status' => isset($sample['stock_status']) ? $sample['stock_status'] : 'instock',
                'stock_qty' => isset($sample['stock_qty']) ? $sample['stock_qty'] : '',
                'short_description' => isset($sample['short_description']) ? $sample['short_description'] : '',
                'categories' => isset($sample['categories']) ? $sample['categories'] : '',
                'image' => isset($sample['image']) ? $sample['image'] : '',
                'variation' => isset($sample['variation']) ? $sample['variation'] : '',
                'permalink' => $sample['permalink'],
                'attrs' => isset($sample['attrs']) && is_array($sample['attrs']) ? $sample['attrs'] : array(),
                'meta' => isset($sample['meta']) && is_array($sample['meta']) ? $sample['meta'] : array(),
                'product_id' => isset($sample['product_id']) ? (int) $sample['product_id'] : 0,
            )); ?>,
            customTexts: <?php echo wp_json_encode(empty($custom_texts) ? new \stdClass() : $custom_texts); ?>,
            customMetas: <?php echo wp_json_encode(empty($custom_metas) ? new \stdClass() : $custom_metas); ?>,
            attributeChips: <?php echo wp_json_encode($attr_chips); ?>,
            defaultHtml: <?php echo wp_json_encode(class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::default_html_for_slot($slot) : ''); ?>,
            defaultVars: <?php echo wp_json_encode(class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::default_meta_for_slot($slot)['vars'] : array()); ?>,
            defaultZones: <?php echo wp_json_encode(class_exists('WooQR_Label_Templates') ? WooQR_Label_Templates::default_meta_for_slot($slot)['zones'] : array()); ?>,
            name: <?php echo wp_json_encode(isset($meta['name']) ? $meta['name'] : 'Label'); ?>,
            slug: <?php echo wp_json_encode(isset($meta['slug']) ? $meta['slug'] : 'label'); ?>,
            layout: <?php echo wp_json_encode(isset($meta['layout']) && is_array($meta['layout']) ? $meta['layout'] : null); ?>,
            qrDesignId: <?php echo wp_json_encode(!empty($meta['qr_design_id']) ? (string) $meta['qr_design_id'] : ''); ?>,
            qrDesigns: <?php echo wp_json_encode(class_exists('WooQR_QR_Designs') ? WooQR_QR_Designs::get_store() : array()); ?>
        };
        </script>
        <?php
    }

    public function wooqr_create_admin_page()
    {
        if (!current_user_can('manage_options')) {
            if (current_user_can('manage_woocommerce')) {
                wp_safe_redirect(admin_url('admin.php?page=woo_bulk_qr_codes'));
                exit;
            }
            return;
        }
        ?>
        <div class="wrap">
            <h1 class="screen-reader-text"><?php esc_html_e('QR Design', 'woocommerce-qrc'); ?></h1>
            <div class="wqr-qr-design" id="wqr-qr-design-app">
            <header class="wqr-prop-header">
                <div class="wqr-prop-header-text">
                    <p class="wqr-kicker"><?php esc_html_e('WooCommerce QR', 'woocommerce-qrc'); ?></p>
                    <h1><?php esc_html_e('QR Design', 'woocommerce-qrc'); ?></h1>
                    <p class="wqr-sub"><?php esc_html_e('Choose a preset for your store. Duplicate when you need a custom look.', 'woocommerce-qrc'); ?></p>
                </div>
                <div class="wqr-header-tools">
                    <button type="button" class="wqr-btn" id="wqr-btn-import"><?php esc_html_e('Import', 'woocommerce-qrc'); ?></button>
                    <button type="button" class="wqr-btn" id="wqr-btn-export"><?php esc_html_e('Export', 'woocommerce-qrc'); ?></button>
                </div>
            </header>

            <?php $this->render_qr_designs_templates_panel(); ?>
            </div>
        </div>
        <?php
    }

    /**
     * QR Design studio (library + preview + editor).
     */
    private function render_qr_designs_templates_panel()
    {
        ?>
        <div class="wqr-view" id="wqr-view-browse">
            <div class="wqr-studio">
                <aside class="wqr-library">
                    <div class="wqr-library-head"><h2><?php esc_html_e('Library', 'woocommerce-qrc'); ?></h2></div>
                    <div class="wqr-library-list" id="wqr-library-list" role="listbox" aria-label="<?php esc_attr_e('QR designs', 'woocommerce-qrc'); ?>"></div>
                </aside>

                <section class="wqr-stage">
                    <div class="wqr-stage-body">
                        <div class="wqr-preview-host" id="wqr-stage-preview"></div>
                        <div class="wqr-stage-caption">
                            <h3 id="wqr-stage-name"><?php esc_html_e('Default', 'woocommerce-qrc'); ?></h3>
                            <p id="wqr-stage-desc"></p>
                        </div>
                    </div>
                    <div class="wqr-lock-banner is-on" id="wqr-lock-banner" role="status">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <span><strong><?php esc_html_e('Preset designs can’t be edited.', 'woocommerce-qrc'); ?></strong> <?php esc_html_e('Use as default, or Duplicate to make a custom copy you can change.', 'woocommerce-qrc'); ?></span>
                    </div>
                    <div class="wqr-stage-footer">
                        <div class="wqr-hint" id="wqr-stage-hint"><?php esc_html_e('Preset · locked', 'woocommerce-qrc'); ?></div>
                        <div class="wqr-acts wqr-mode-preset" id="wqr-stage-acts">
                            <button type="button" class="wqr-btn wqr-btn-ghost" id="wqr-btn-set-default"><?php esc_html_e('Use as default', 'woocommerce-qrc'); ?></button>
                            <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-duplicate"><?php esc_html_e('Duplicate to customize', 'woocommerce-qrc'); ?></button>
                            <button type="button" class="wqr-btn wqr-btn-primary wqr-btn-edit" id="wqr-btn-edit"><?php esc_html_e('Edit', 'woocommerce-qrc'); ?></button>
                            <button type="button" class="wqr-btn-danger-text wqr-btn-delete" id="wqr-btn-delete"><?php esc_html_e('Delete', 'woocommerce-qrc'); ?></button>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <div class="wqr-view" id="wqr-view-edit" hidden>
            <div class="wqr-edit-shell">
                <div class="wqr-edit-top">
                    <button type="button" class="wqr-btn wqr-btn-ghost" id="wqr-btn-back"><?php esc_html_e('← Library', 'woocommerce-qrc'); ?></button>
                    <label class="wqr-field wqr-edit-name-field">
                        <span><?php esc_html_e('Name', 'woocommerce-qrc'); ?></span>
                        <input class="wqr-control" id="wqr-edit-name" type="text" value="" />
                    </label>
                    <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-save"><?php esc_html_e('Save', 'woocommerce-qrc'); ?></button>
                </div>
                <div class="wqr-body-grid">
                    <div class="wqr-options">
                        <div class="wqr-options-toolbar">
                            <button type="button" class="wqr-btn wqr-btn-sm" id="wqr-qd-expand-all"><?php esc_html_e('Expand all', 'woocommerce-qrc'); ?></button>
                            <button type="button" class="wqr-btn wqr-btn-sm" id="wqr-qd-collapse-all"><?php esc_html_e('Collapse all', 'woocommerce-qrc'); ?></button>
                        </div>
                        <form id="wqr-qd-form" autocomplete="off" onsubmit="return false;">
                            <input type="hidden" id="wqr-qd-id" value="" />

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('Canvas', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <label class="wqr-field"><span><?php esc_html_e('Shape', 'woocommerce-qrc'); ?></span>
                                        <select class="wqr-control" id="wqr-qd-shape">
                                            <option value="square"><?php esc_html_e('Square', 'woocommerce-qrc'); ?></option>
                                            <option value="circle"><?php esc_html_e('Circle', 'woocommerce-qrc'); ?></option>
                                        </select>
                                    </label>
                                    <label class="wqr-field"><span><?php esc_html_e('Quiet margin', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-margin" min="0" max="200" value="10" /></label>
                                    <label class="wqr-field"><span><?php esc_html_e('Sample data (preview only)', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="text" id="wqr-qd-data" value="<?php echo esc_attr(home_url('/')); ?>" /></label>
                                </div>
                            </details>

                            <details class="wqr-acc" id="wqr-qd-outer-strip" hidden>
                                <summary><?php esc_html_e('Outer strip', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <p class="description"><?php esc_html_e('Text on a ring around the circle. Shown when Shape is Circle. Leave both lines blank for a plain circle.', 'woocommerce-qrc'); ?></p>
                                    <label class="wqr-field"><span><?php esc_html_e('Top text', 'woocommerce-qrc'); ?></span>
                                        <input class="wqr-control" type="text" id="wqr-qd-labelTop" maxlength="42" value="" placeholder="<?php esc_attr_e('Scan to order', 'woocommerce-qrc'); ?>" />
                                    </label>
                                    <label class="wqr-field"><span><?php esc_html_e('Bottom text', 'woocommerce-qrc'); ?></span>
                                        <input class="wqr-control" type="text" id="wqr-qd-labelBottom" maxlength="42" value="" placeholder="<?php esc_attr_e('wooqr.com', 'woocommerce-qrc'); ?>" />
                                    </label>
                                    <div class="wqr-row-2">
                                        <?php $this->render_color_swatch('wqr-qd-labelColor', __('Text color', 'woocommerce-qrc'), '#111111', 'stacked'); ?>
                                        <?php $this->render_color_swatch('wqr-qd-labelBandColor', __('Strip color', 'woocommerce-qrc'), '#ffffff', 'stacked'); ?>
                                    </div>
                                    <div class="wqr-row-2">
                                        <?php $this->render_color_swatch('wqr-qd-labelOuterColor', __('Outer border color', 'woocommerce-qrc'), '#111111', 'stacked'); ?>
                                        <?php $this->render_color_swatch('wqr-qd-labelInnerColor', __('Inner border color', 'woocommerce-qrc'), '#111111', 'stacked'); ?>
                                    </div>
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Strip width', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelBand" min="8" max="42" value="22" /></label>
                                        <label class="wqr-field"><span><?php esc_html_e('Text size', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelSize" min="35" max="100" value="68" /></label>
                                    </div>
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Text position', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelShift" min="-40" max="40" value="0" /></label>
                                        <label class="wqr-field"><span><?php esc_html_e('Letter spacing', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelTracking" min="0" max="80" value="10" /></label>
                                    </div>
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Outer border width', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelOuterWidth" min="0" max="12" value="3" /></label>
                                        <label class="wqr-field"><span><?php esc_html_e('Inner border width', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-labelInnerWidth" min="0" max="12" value="2" /></label>
                                    </div>
                                </div>
                            </details>

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('QR options', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Error correction', 'woocommerce-qrc'); ?></span>
                                            <select class="wqr-control" id="wqr-qd-ec">
                                                <option value="L">L</option><option value="M">M</option><option value="Q">Q</option><option value="H" selected>H</option>
                                            </select>
                                        </label>
                                        <label class="wqr-field"><span><?php esc_html_e('Type number (0 = auto)', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-typeNumber" min="0" max="40" value="0" /></label>
                                    </div>
                                </div>
                            </details>

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('Dots', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <div class="wqr-row-2">
                                        <?php $this->render_color_swatch('wqr-qd-dotsColor', __('Color', 'woocommerce-qrc'), '#000000', 'stacked'); ?>
                                        <label class="wqr-field"><span><?php esc_html_e('Style', 'woocommerce-qrc'); ?></span>
                                            <select class="wqr-control" id="wqr-qd-dotsType">
                                                <option value="square"><?php esc_html_e('Square', 'woocommerce-qrc'); ?></option>
                                                <option value="dots"><?php esc_html_e('Dots', 'woocommerce-qrc'); ?></option>
                                                <option value="rounded"><?php esc_html_e('Rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="extra-rounded"><?php esc_html_e('Extra-rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="classy"><?php esc_html_e('Classy', 'woocommerce-qrc'); ?></option>
                                                <option value="classy-rounded"><?php esc_html_e('Classy-rounded', 'woocommerce-qrc'); ?></option>
                                            </select>
                                        </label>
                                    </div>
                                    <label class="wqr-check-inline"><input type="checkbox" id="wqr-qd-roundSize" checked /> <?php esc_html_e('Round size', 'woocommerce-qrc'); ?></label>
                                    <label class="wqr-check-inline"><input type="checkbox" id="wqr-qd-dotsGradient" /> <?php esc_html_e('Use gradient', 'woocommerce-qrc'); ?></label>
                                    <div class="wqr-acc-sub" id="wqr-qd-dotsGradientBlock" hidden>
                                        <div class="wqr-row-2">
                                            <label class="wqr-field"><span><?php esc_html_e('Type', 'woocommerce-qrc'); ?></span>
                                                <select class="wqr-control" id="wqr-qd-dotsGradType">
                                                    <option value="linear"><?php esc_html_e('Linear', 'woocommerce-qrc'); ?></option>
                                                    <option value="radial"><?php esc_html_e('Radial', 'woocommerce-qrc'); ?></option>
                                                </select>
                                            </label>
                                            <label class="wqr-field"><span><?php esc_html_e('Rotation', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-dotsGradRot" step="0.1" value="0" /></label>
                                        </div>
                                        <div class="wqr-row-2">
                                            <?php $this->render_color_swatch('wqr-qd-dotsStop0', __('Stop 0', 'woocommerce-qrc'), '#3958e9', 'stacked'); ?>
                                            <?php $this->render_color_swatch('wqr-qd-dotsStop1', __('Stop 1', 'woocommerce-qrc'), '#00d4aa', 'stacked'); ?>
                                        </div>
                                    </div>
                                </div>
                            </details>

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('Corner squares', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <div class="wqr-row-2">
                                        <?php $this->render_color_swatch('wqr-qd-csColor', __('Color', 'woocommerce-qrc'), '#000000', 'stacked'); ?>
                                        <label class="wqr-field"><span><?php esc_html_e('Style', 'woocommerce-qrc'); ?></span>
                                            <select class="wqr-control" id="wqr-qd-csType">
                                                <option value="square"><?php esc_html_e('Square', 'woocommerce-qrc'); ?></option>
                                                <option value="dot"><?php esc_html_e('Dot', 'woocommerce-qrc'); ?></option>
                                                <option value="extra-rounded"><?php esc_html_e('Extra-rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="rounded"><?php esc_html_e('Rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="dots"><?php esc_html_e('Dots', 'woocommerce-qrc'); ?></option>
                                                <option value="classy"><?php esc_html_e('Classy', 'woocommerce-qrc'); ?></option>
                                                <option value="classy-rounded"><?php esc_html_e('Classy-rounded', 'woocommerce-qrc'); ?></option>
                                            </select>
                                        </label>
                                    </div>
                                </div>
                            </details>

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('Corner dots', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <div class="wqr-row-2">
                                        <?php $this->render_color_swatch('wqr-qd-cdColor', __('Color', 'woocommerce-qrc'), '#000000', 'stacked'); ?>
                                        <label class="wqr-field"><span><?php esc_html_e('Style', 'woocommerce-qrc'); ?></span>
                                            <select class="wqr-control" id="wqr-qd-cdType">
                                                <option value="square"><?php esc_html_e('Square', 'woocommerce-qrc'); ?></option>
                                                <option value="dot"><?php esc_html_e('Dot', 'woocommerce-qrc'); ?></option>
                                                <option value="rounded"><?php esc_html_e('Rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="dots"><?php esc_html_e('Dots', 'woocommerce-qrc'); ?></option>
                                                <option value="classy"><?php esc_html_e('Classy', 'woocommerce-qrc'); ?></option>
                                                <option value="classy-rounded"><?php esc_html_e('Classy-rounded', 'woocommerce-qrc'); ?></option>
                                                <option value="extra-rounded"><?php esc_html_e('Extra-rounded', 'woocommerce-qrc'); ?></option>
                                            </select>
                                        </label>
                                    </div>
                                </div>
                            </details>

                            <details class="wqr-acc">
                                <summary><?php esc_html_e('Background & logo', 'woocommerce-qrc'); ?></summary>
                                <div class="wqr-acc-body">
                                    <?php $this->render_color_swatch('wqr-qd-bgColor', __('Background', 'woocommerce-qrc'), '#ffffff', 'stacked'); ?>
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Logo URL', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="url" id="wqr-qd-image" placeholder="https://…" value="" /></label>
                                        <p style="align-self:end;margin:0;"><button type="button" class="wqr-btn" id="wqr-qd-image-pick"><?php esc_html_e('Media library', 'woocommerce-qrc'); ?></button></p>
                                    </div>
                                    <div class="wqr-row-2">
                                        <label class="wqr-field"><span><?php esc_html_e('Logo size (0.1–1)', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-imageSize" min="0.1" max="1" step="0.05" value="0.4" /></label>
                                        <label class="wqr-field"><span><?php esc_html_e('Logo margin', 'woocommerce-qrc'); ?></span><input class="wqr-control" type="number" id="wqr-qd-imageMargin" min="0" max="100" value="0" /></label>
                                    </div>
                                    <label class="wqr-check-inline"><input type="checkbox" id="wqr-qd-hideDots" checked /> <?php esc_html_e('Hide dots behind logo', 'woocommerce-qrc'); ?></label>
                                </div>
                            </details>
                        </form>
                    </div>
                    <aside class="wqr-preview-stack">
                        <p class="wqr-eyebrow"><?php esc_html_e('Live preview', 'woocommerce-qrc'); ?></p>
                        <div class="wqr-preview-col">
                            <div class="wqr-preview-host" id="wqr-edit-preview"></div>
                        </div>
                        <p class="wqr-preview-meta"><?php esc_html_e('Preview size 280×280 · scales automatically on labels', 'woocommerce-qrc'); ?></p>
                    </aside>
                </div>
            </div>
        </div>

        <div class="wqr-modal-root" id="wqr-modal-export" role="dialog" aria-modal="true" aria-labelledby="wqr-export-title" hidden>
            <div class="wqr-modal">
                <div class="wqr-modal-head">
                    <div>
                        <h2 id="wqr-export-title"><?php esc_html_e('Export designs', 'woocommerce-qrc'); ?></h2>
                        <p><?php esc_html_e('Download JSON you can import on another store.', 'woocommerce-qrc'); ?></p>
                    </div>
                    <button type="button" class="wqr-modal-x" data-wqr-close="wqr-modal-export" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>">×</button>
                </div>
                <div class="wqr-modal-body">
                    <div class="wqr-choice-list">
                        <label class="wqr-choice">
                            <input type="radio" name="wqr-export-scope" value="selected" checked />
                            <div><strong><?php esc_html_e('Selected design', 'woocommerce-qrc'); ?></strong><span id="wqr-export-selected-label"></span></div>
                        </label>
                        <label class="wqr-choice">
                            <input type="radio" name="wqr-export-scope" value="customs" />
                            <div><strong><?php esc_html_e('All custom designs', 'woocommerce-qrc'); ?></strong><span><?php esc_html_e('Your duplicates only — presets stay on each install.', 'woocommerce-qrc'); ?></span></div>
                        </label>
                        <label class="wqr-choice">
                            <input type="radio" name="wqr-export-scope" value="all" />
                            <div><strong><?php esc_html_e('Entire library', 'woocommerce-qrc'); ?></strong><span><?php esc_html_e('Customs + preset snapshots (import always creates customs).', 'woocommerce-qrc'); ?></span></div>
                        </label>
                    </div>
                    <pre class="wqr-json-box" id="wqr-export-json"></pre>
                    <p class="wqr-note"><?php esc_html_e('File: wooqr-designs.json · safe to share; no store secrets.', 'woocommerce-qrc'); ?></p>
                </div>
                <div class="wqr-modal-foot">
                    <button type="button" class="wqr-btn wqr-btn-ghost" data-wqr-close="wqr-modal-export"><?php esc_html_e('Cancel', 'woocommerce-qrc'); ?></button>
                    <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-export-dl"><?php esc_html_e('Download JSON', 'woocommerce-qrc'); ?></button>
                </div>
            </div>
        </div>

        <div class="wqr-modal-root" id="wqr-modal-import" role="dialog" aria-modal="true" aria-labelledby="wqr-import-title" hidden>
            <div class="wqr-modal">
                <div class="wqr-modal-head">
                    <div>
                        <h2 id="wqr-import-title"><?php esc_html_e('Import designs', 'woocommerce-qrc'); ?></h2>
                        <p><?php esc_html_e('Add designs from a JSON file. Built-in presets are never overwritten.', 'woocommerce-qrc'); ?></p>
                    </div>
                    <button type="button" class="wqr-modal-x" data-wqr-close="wqr-modal-import" aria-label="<?php esc_attr_e('Close', 'woocommerce-qrc'); ?>">×</button>
                </div>
                <div class="wqr-modal-body">
                    <div class="wqr-drop" id="wqr-import-drop">
                        <strong><?php esc_html_e('Drop wooqr-designs.json here', 'woocommerce-qrc'); ?></strong><br />
                        <?php esc_html_e('or choose a file from your computer', 'woocommerce-qrc'); ?>
                        <div><button type="button" class="wqr-btn" id="wqr-btn-pick-file"><?php esc_html_e('Choose file', 'woocommerce-qrc'); ?></button>
                        <input type="file" id="wqr-import-file" accept=".json,application/json" hidden /></div>
                    </div>
                    <div class="wqr-import-preview" id="wqr-import-preview" hidden></div>
                    <p class="wqr-note"><?php esc_html_e('Imports always land as custom designs. Name conflicts get a suffix like “ (imported)”.', 'woocommerce-qrc'); ?></p>
                </div>
                <div class="wqr-modal-foot">
                    <button type="button" class="wqr-btn wqr-btn-ghost" data-wqr-close="wqr-modal-import"><?php esc_html_e('Cancel', 'woocommerce-qrc'); ?></button>
                    <button type="button" class="wqr-btn wqr-btn-primary" id="wqr-btn-import-run" disabled><?php esc_html_e('Import designs', 'woocommerce-qrc'); ?></button>
                </div>
            </div>
        </div>

        <div class="wqr-toast" id="wqr-toast" role="status" aria-live="polite"></div>
        <?php
    }

    /**
     * AJAX: save QR design template.
     */
    public function ajax_save_qr_design()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }

        $id = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $make_active = !empty($_POST['make_active']);
        $options = array();
        $decoded = $this->request_json('options');
        if (is_array($decoded)) {
            $options = $decoded;
        }

        $result = WooQR_QR_Designs::save_design($id, $name, $options, $make_active);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        wp_send_json_success($result);
    }

    /**
     * AJAX: delete QR design template.
     */
    public function ajax_delete_qr_design()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }
        $id = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $result = WooQR_QR_Designs::delete_design($id);
        if (is_wp_error($result)) {
            // Resync client with normalized server store (clears stale mixed-case ids).
            wp_send_json_error(array(
                'message' => $result->get_error_message(),
                'store'   => WooQR_QR_Designs::get_store(),
            ));
        }
        wp_send_json_success($result);
    }

    /**
     * AJAX: fetch current QR design store (for UI resync).
     */
    public function ajax_get_qr_designs()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }
        wp_send_json_success(array('store' => WooQR_QR_Designs::get_store()));
    }

    /**
     * AJAX: set active site-wide QR design.
     */
    public function ajax_set_active_qr_design()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }
        $id = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $result = WooQR_QR_Designs::set_active($id);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        wp_send_json_success($result);
    }

    /**
     * AJAX: duplicate a preset or custom design.
     */
    public function ajax_duplicate_qr_design()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }
        $source = isset($_POST['source_id']) ? sanitize_key(wp_unslash($_POST['source_id'])) : '';
        $name   = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $result = WooQR_QR_Designs::duplicate_design($source, $name);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        wp_send_json_success($result);
    }

    /**
     * AJAX: import QR designs from JSON payload.
     */
    public function ajax_import_qr_designs()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Forbidden'), 403);
        }
        check_ajax_referer('wooqr_qr_designs', 'nonce');
        if (!class_exists('WooQR_QR_Designs')) {
            wp_send_json_error(array('message' => 'Missing designs class'));
        }
        $payload = array();
        $decoded = $this->request_json('payload');
        if (is_array($decoded)) {
            $payload = $decoded;
        }
        $result = WooQR_QR_Designs::import_payload($payload);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        wp_send_json_success($result);
    }

    /**
     * wooqr_page_init
     *
     * @return void
     */
    public function wooqr_page_init()
    {
        $legacy = get_option('wooqr_option_name');
        if (!is_array($legacy)) {
            $legacy = array();
        }
        $legacy_mode = isset($legacy['mode']) ? (string) $legacy['mode'] : 'plain';
        $hide_text_fields = ('plain' === $legacy_mode || 'image' === $legacy_mode) ? array('class' => 'hidden') : array();
        $hide_image_field = ('plain' === $legacy_mode || 'label' === $legacy_mode) ? array('class' => 'hidden') : array();

        register_setting(
            'wooqr_option_group', // option_group
            'wooqr_option_name', // option_name
            array($this, 'wooqr_sanitize') // sanitize_callback
        );

        add_settings_section(
            'wooqr_setting_section', // id
            '', // title
            array($this, 'wooqr_section_info'), // callback
            'wooqr-admin' // page
        );
        add_settings_field(
            'mode', // id
            'Mode', // title
            array($this, 'mode_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'render', // id
            array($this, 'render_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'size', // id
            array($this, 'size_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'crisp', // id
            'Crisp', // title
            array($this, 'crisp_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'fill', // id
            'Fill', // title
            array($this, 'fill_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'back', // id
            'Background', // title
            array($this, 'back_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'minVersion', // id
            'Min Version', // title
            array($this, 'minVersion_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section', // section
        );

        add_settings_field(
            'ecLevel', // id
            'Error Correction Level', // title
            array($this, 'ecLevel_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'quiet', // id
            'Quite Zone', // title
            array($this, 'quiet_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'rounded', // id
            'Rounded Corners', // title
            array($this, 'rounded_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'mSize', // id
            'Size', // title
            array($this, 'mSize_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'mPosX', // id
            'POS X', // title
            array($this, 'mPosX_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'mPosY', // id
            'POS Y', // title
            array($this, 'mPosY_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section' // section
        );

        add_settings_field(
            'label', // id
            'Label', // title
            array($this, 'label_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section', // section
            $hide_text_fields
        );

        add_settings_field(
            'fontname', // id
            'Font Name', // title
            array($this, 'fontname_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section', // section
            $hide_text_fields
        );

        add_settings_field(
            'fontcolor', // id
            'Font Color', // title
            array($this, 'fontcolor_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section', // section
            $hide_text_fields
        );

        add_settings_field(
            'image', // id
            'Image', // title
            array($this, 'wooqr_upload_image_callback'), // callback
            'wooqr-admin', // page
            'wooqr_setting_section', // section
            $hide_image_field
        );

    }
    
    /**
     * wooqr_sanitize
     *
     * @param  mixed $input
     * @return void
     */
    public function wooqr_sanitize($input)
    {
        $sanitary_values = array();
        if (isset($input['render'])) {
            $sanitary_values['render'] = sanitize_text_field($input['render']);
        }

        if (isset($input['size'])) {
            $sanitary_values['size'] = sanitize_text_field($input['size']);
        }

        if (isset($input['crisp'])) {
            $sanitary_values['crisp'] = $input['crisp'];
        }

        if (isset($input['fill'])) {
            $sanitary_values['fill'] = sanitize_text_field($input['fill']);
        }

        if (isset($input['back'])) {
            $sanitary_values['back'] = sanitize_text_field($input['back']);
        }

        if (isset($input['minVersion'])) {
            $sanitary_values['minVersion'] = sanitize_text_field($input['minVersion']);
        }

        if (isset($input['ecLevel'])) {
            $sanitary_values['ecLevel'] = $input['ecLevel'];
        }

        if (isset($input['quiet'])) {
            $sanitary_values['quiet'] = sanitize_text_field($input['quiet']);
        }
        if (isset($input['rounded'])) {
            $sanitary_values['rounded'] = sanitize_text_field($input['rounded']);
        }

        if (isset($input['mode'])) {
            $sanitary_values['mode'] = $input['mode'];
        }

        if (isset($input['mSize'])) {
            $sanitary_values['mSize'] = sanitize_text_field($input['mSize']);
        }

        if (isset($input['mPosX'])) {
            $sanitary_values['mPosX'] = sanitize_text_field($input['mPosX']);
        }

        if (isset($input['mPosY'])) {
            $sanitary_values['mPosY'] = sanitize_text_field($input['mPosY']);
        }

        if (isset($input['label'])) {
            $sanitary_values['label'] = sanitize_text_field($input['label']);
        }

        if (isset($input['fontname'])) {
            $sanitary_values['fontname'] = sanitize_text_field($input['fontname']);
        }

        if (isset($input['fontcolor'])) {
            $sanitary_values['fontcolor'] = sanitize_text_field($input['fontcolor']);
        }

        if (isset($input['image'])) {
            $sanitary_values['image'] = sanitize_text_field($input['image']);
        }

        return $sanitary_values;
    }
    
    /**
     * wooqr_section_info
     *
     * @return void
     */
    public function wooqr_section_info()
    {

    }
    
    /**
     * render_callback
     *
     * @return void
     */
    public function render_callback()
    {
        printf(
            '<input class="regular-text" type="hidden" name="wooqr_option_name[render]" id="render" value="%s">',
            isset($this->wooqr_options['render']) ? esc_attr($this->wooqr_options['render']) : 'image'
        );
    }
    
    /**
     * size_callback
     *
     * @return void
     */
    public function size_callback()
    {
        printf(
            '<input class="regular-text" type="hidden" name="wooqr_option_name[size]" id="size" value="%s">',
            isset($this->wooqr_options['size']) ? esc_attr($this->wooqr_options['size']) : '700'
        );
    }
    
    /**
     * crisp_callback
     *
     * @return void
     */
    public function crisp_callback()
    {
        $crisp = isset($this->wooqr_options['crisp']) ? (string) $this->wooqr_options['crisp'] : '';
        ?> <select name="wooqr_option_name[crisp]" id="crisp">
			<option value="true" <?php selected( strtolower( $crisp ), 'true' ); ?>>True</option>
			<option value="false" <?php selected( strtolower( $crisp ), 'false' ); ?>>False</option>
			</select> <?php
}   
 
    /**
     * fill_callback
     *
     * @return void
     */
    public function fill_callback()
    {
        printf(
            '<input class="" type="color" name="wooqr_option_name[fill]" id="fill" value="%s">',
            isset($this->wooqr_options['fill']) ? esc_attr($this->wooqr_options['fill']) : '#333333'
        );
    }
    
    
    /**
     * back_callback
     *
     * @return void
     */
    public function back_callback()
    {
        printf(
            '<input class="" type="color" name="wooqr_option_name[back]" id="back" value="%s">',
            isset($this->wooqr_options['back']) ? esc_attr($this->wooqr_options['back']) : '#ffffff'
        );
    }
    
    /**
     * minVersion_callback
     *
     * @param  mixed $args
     * @return void
     */
    public function minVersion_callback($args)
    {
        $minversion = isset($this->wooqr_options['minVersion']) ? $this->wooqr_options['minVersion'] : '1';
        printf(
            '<input class="regular-text" type="range" min="1" max="10" step="1" name="wooqr_option_name[minVersion]" id="minVersion" value="%1$s" oninput="minversionOutput.value = minVersion.value"> <output id="minversionOutput">%1$s</output>',
            esc_attr( $minversion )
        );
    }
    
    /**
     * ecLevel_callback
     *
     * @return void
     */
    public function ecLevel_callback()
    {
        ?>
		<?php $ec_level = isset($this->wooqr_options['ecLevel']) ? (string) $this->wooqr_options['ecLevel'] : 'H'; ?>
		<select name="wooqr_option_name[ecLevel]" id="ecLevel">
			<option value="H" <?php selected( $ec_level, 'H' ); ?>>H - high (30%)</option>
			<option value="Q" <?php selected( $ec_level, 'Q' ); ?>>Q - quartile (25%)</option>
			<option value="M" <?php selected( $ec_level, 'M' ); ?>>M - medium (15%)</option>
			<option value="L" <?php selected( $ec_level, 'L' ); ?>>L - low (7%)</option>
		</select>
		<?php
}
    
    /**
     * quiet_callback
     *
     * @return void
     */
    public function quiet_callback()
    {
        $quitzone = isset($this->wooqr_options['quiet']) ? $this->wooqr_options['quiet'] : '1';
        printf(
            '<input class="regular-text" type="range" min="0" max="4" step="1" name="wooqr_option_name[quiet]" id="quiet" value="%1$s" oninput="quitzoneOutput.value = quiet.value"> <output id="quitzoneOutput">%1$s</output>',
            esc_attr( $quitzone )
        );
    }
    
    /**
     * rounded_callback
     *
     * @return void
     */
    public function rounded_callback()
    {
        $rc = isset($this->wooqr_options['rounded']) ? $this->wooqr_options['rounded'] : '100';
        printf(
            '<input class="regular-text" type="range" min="0" max="100" step="10" name="wooqr_option_name[rounded]" id="rounded" value="%1$s" oninput="rcOutput.value = rounded.value"> <output id="rcOutput">%1$s</output>',
            esc_attr( $rc )
        );
    }
    
    /**
     * mode_callback
     *
     * @return void
     */
    public function mode_callback()
    {
        $mode = isset($this->wooqr_options['mode']) ? (string) $this->wooqr_options['mode'] : 'plain';
        ?> <select name="wooqr_option_name[mode]" id="mode">
			<option value="plain" <?php selected( $mode, 'plain' ); ?>>Plain</option>
			<option value="label" <?php selected( $mode, 'label' ); ?>>Label</option>
			<option value="image" <?php selected( $mode, 'image' ); ?>>Image</option>
			</select> <?php
}
    
    /**
     * mSize_callback
     *
     * @return void
     */
    public function mSize_callback()
    {
        $msize = isset($this->wooqr_options['mSize']) ? $this->wooqr_options['mSize'] : '20';
        printf(
            '<input class="regular-text" type="range" min="0" max="40" step="1" name="wooqr_option_name[mSize]" id="mSize" value="%1$s" oninput="mSizeOutput.value = mSize.value"> <output id="mSizeOutput">%1$s</output>',
            esc_attr( $msize )
        );
    }
    
    /**
     * mPosX_callback
     *
     * @return void
     */
    public function mPosX_callback()
    {
        $mposx = isset($this->wooqr_options['mPosX']) ? $this->wooqr_options['mPosX'] : '50';
        printf(
            '<input class="regular-text" type="range" min="0" max="100" step="1" name="wooqr_option_name[mPosX]" id="mPosX" value="%1$s" oninput="mposxOutput.value = mPosX.value"> <output id="mposxOutput">%1$s</output>',
            esc_attr( $mposx )
        );
    }
    
    /**
     * mPosY_callback
     *
     * @return void
     */
    public function mPosY_callback()
    {
        $mposy = isset($this->wooqr_options['mPosY']) ? $this->wooqr_options['mPosY'] : '50';
        printf(
            '<input class="regular-text" type="range" min="0" max="100" step="1" name="wooqr_option_name[mPosY]" id="mPosY" value="%1$s" oninput="mposyOutput.value = mPosY.value"> <output id="mposyOutput">%1$s</output>',
            esc_attr( $mposy )
        );
    }
    
    /**
     * label_callback
     *
     * @return void
     */
    public function label_callback()
    {
        printf(
            '<input class="regular-text" type="text" name="wooqr_option_name[label]" id="label" value="%s">',
            isset($this->wooqr_options['label']) ? esc_attr($this->wooqr_options['label']) : 'QR Code'
        );
    }
    
    /**
     * fontname_callback
     *
     * @return void
     */
    public function fontname_callback()
    {
        $font = isset( $this->wooqr_options['fontname'] ) ? $this->wooqr_options['fontname'] : 'Lato';

        // Curated list — no remote Google API call, no embedded API key.
        $family = array(
            'Lato'              => 'Lato',
            'Inter'             => 'Inter',
            'Roboto'            => 'Roboto',
            'Open Sans'         => 'Open Sans',
            'Montserrat'        => 'Montserrat',
            'Poppins'           => 'Poppins',
            'Nunito'            => 'Nunito',
            'Raleway'           => 'Raleway',
            'Oswald'            => 'Oswald',
            'Source Sans 3'     => 'Source Sans 3',
            'Work Sans'         => 'Work Sans',
            'Ubuntu'            => 'Ubuntu',
            'Merriweather'      => 'Merriweather',
            'Playfair Display'  => 'Playfair Display',
            'PT Sans'           => 'PT Sans',
            'Noto Sans'         => 'Noto Sans',
        );
        ?>
        <select name="wooqr_option_name[fontname]" id="fontname">
            <?php
            foreach ( $family as $value ) {
                printf(
                    '<option value="%1$s" %2$s>%1$s</option>',
                    esc_attr( $value ),
                    selected( $font === $value, true, false )
                );
            }
            ?>
        </select>
        <input type="hidden" value="<?php echo esc_attr( $font ); ?>" id="wooqr-fontname"/>
        <?php
    }
    
    /**
     * fontcolor_callback
     *
     * @return void
     */
    public function fontcolor_callback()
    {
        printf(
            '<input class="" type="color" name="wooqr_option_name[fontcolor]" id="fontcolor" value="%s">',
            isset($this->wooqr_options['fontcolor']) ? esc_attr($this->wooqr_options['fontcolor']) : '#ff9818'
        );
    }
    
    /**
     * wooqr_upload_image_callback
     *
     * @return void
     */
    public function wooqr_upload_image_callback()
    {
        global $WooQR;
        //var_dump($this->wooqr_options);
        $image_url = isset($this->wooqr_options['image']) ? $this->wooqr_options['image'] : $WooQR->plugin_url . 'assets/admin/images/wooqr-icon.png';
        printf(
            '<input id="wooqr_upload_image" type="text" size="36" name="wooqr_option_name[image]" value="%s" />',
            esc_url( $image_url )
        );

        printf(
            '<input id="wooqr_upload_button" class="button" type="button" value="Upload image" />'
        );
        printf(
            '<img id="wooqrimg-buffer" src="%s" alt="">',
            esc_url( $image_url )
        );

    }

}
if (is_admin()) {
    $WooQRAdminPanel = new WooQRAdminPanel();
}

/*
 * Retrieve this value with:
 * $wooqr_options = get_option( 'wooqr_option_name' ); // Array of All Options
 * $wooqr_crisp = $wooqr_options['wooqr_crisp']; // Crisp
 * $fill = $wooqr_options['fill']; // Fill
 * $back = $wooqr_options['back']; // Background
 * $minVersion = $wooqr_options['minVersion']; // Min Version
 * $ecLevel = $wooqr_options['ecLevel']; // Error Correction level
 * $quiet = $wooqr_options['quiet']; // Quite Zone
 * $rounded = $wooqr_options['rounded']; // Rounded Corners
 * $mode = $wooqr_options['mode']; // Mode
 * $mSize = $wooqr_options['mSize']; // Size
 * $mPosX = $wooqr_options['mPosX']; // POS X
 * $mPosY = $wooqr_options['mPosY']; // POS Y
 * $label = $wooqr_options['label']; // Label
 * $fontname = $wooqr_options['fontname']; // Font
 * $fontcolor = $wooqr_options['fontcolor']; // Font Color
 * $image = $wooqr_options['wooqr_upload_image']; // Image
 */