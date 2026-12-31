<?php
/**
 * QR Design templates (qr-code-styling options library).
 *
 * Stored as a simple option — no CPT. One immutable default template always exists.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WooQR_QR_Designs {

	const OPTION = 'wooqr_qr_designs';
	const DEFAULT_ID = 'default';
	const EXPORT_FORMAT = 'wooqr-designs/v1';

	/**
	 * Default qr-code-styling options (no data / size filled at render time).
	 *
	 * @return array<string, mixed>
	 */
	public static function default_options() {
		return array(
			'type'                  => 'canvas',
			'shape'                 => 'square',
			'margin'                => 10,
			'label_top'             => 'Scan to order',
			'label_bottom'          => 'wooqr.com',
			'label_color'           => '#111111',
			'label_band_color'      => '#ffffff',
			'label_outer_color'     => '#111111',
			'label_inner_color'     => '#111111',
			'label_band'            => 22,
			'label_shift'           => 0,
			'label_tracking'        => 10,
			'label_size'            => 68,
			'label_outer_width'     => 3,
			'label_inner_width'     => 2,
			'qrOptions'             => array(
				'typeNumber'            => 0,
				'errorCorrectionLevel'  => 'H',
			),
			'imageOptions'          => array(
				'hideBackgroundDots' => true,
				'imageSize'          => 0.4,
				'margin'             => 0,
				'crossOrigin'        => 'anonymous',
			),
			'dotsOptions'           => array(
				'type'      => 'square',
				'color'     => '#000000',
				'roundSize' => true,
			),
			'cornersSquareOptions'  => array(
				'type'  => 'square',
				'color' => '#000000',
			),
			'cornersDotOptions'     => array(
				'type'  => 'square',
				'color' => '#000000',
			),
			'backgroundOptions'     => array(
				'color' => '#ffffff',
			),
			'image'                 => '',
		);
	}

	/**
	 * Built-in preset designs (immutable; not stored in the option).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function preset_catalog() {
		$presets = array(
			self::DEFAULT_ID => array(
				'id'          => self::DEFAULT_ID,
				'name'        => __( 'Default', 'woocommerce-qrc' ),
				'description' => __( 'Classic black · square dots', 'woocommerce-qrc' ),
				'skin'        => 'default',
				'is_preset'   => 1,
				'is_default'  => 0,
				'options'     => self::default_options(),
				'updated'     => 0,
			),
			'preset-teal'    => array(
				'id'          => 'preset-teal',
				'name'        => __( 'Teal Gradient', 'woocommerce-qrc' ),
				'description' => __( 'Rounded dots · teal wash', 'woocommerce-qrc' ),
				'skin'        => 'teal',
				'is_preset'   => 1,
				'is_default'  => 0,
				'options'     => self::sanitize_options(
					array(
						'dotsOptions'          => array(
							'type'      => 'rounded',
							'color'     => '#0f766e',
							'roundSize' => true,
							'gradient'  => array(
								'type'       => 'linear',
								'rotation'   => 0.785,
								'colorStops' => array(
									array( 'offset' => 0, 'color' => '#0f766e' ),
									array( 'offset' => 1, 'color' => '#5eead4' ),
								),
							),
						),
						'cornersSquareOptions' => array(
							'type'  => 'extra-rounded',
							'color' => '#0f766e',
						),
						'cornersDotOptions'    => array(
							'type'  => 'dot',
							'color' => '#115e59',
						),
					)
				),
				'updated'     => 0,
			),
			'preset-retail'  => array(
				'id'          => 'preset-retail',
				'name'        => __( 'Retail Black', 'woocommerce-qrc' ),
				'description' => __( 'High contrast · shelf labels', 'woocommerce-qrc' ),
				'skin'        => 'retail',
				'is_preset'   => 1,
				'is_default'  => 0,
				'options'     => self::sanitize_options(
					array(
						'dotsOptions'          => array(
							'type'  => 'square',
							'color' => '#111111',
						),
						'cornersSquareOptions' => array(
							'type'  => 'square',
							'color' => '#111111',
						),
						'cornersDotOptions'    => array(
							'type'  => 'square',
							'color' => '#111111',
						),
					)
				),
				'updated'     => 0,
			),
			'preset-soft'    => array(
				'id'          => 'preset-soft',
				'name'        => __( 'Soft Blue', 'woocommerce-qrc' ),
				'description' => __( 'Blue → violet gradient', 'woocommerce-qrc' ),
				'skin'        => 'soft',
				'is_preset'   => 1,
				'is_default'  => 0,
				'options'     => self::sanitize_options(
					array(
						'dotsOptions'          => array(
							'type'      => 'dots',
							'color'     => '#3b82f6',
							'roundSize' => true,
							'gradient'  => array(
								'type'       => 'linear',
								'rotation'   => 0.785,
								'colorStops' => array(
									array( 'offset' => 0, 'color' => '#3b82f6' ),
									array( 'offset' => 1, 'color' => '#a78bfa' ),
								),
							),
						),
						'cornersSquareOptions' => array(
							'type'  => 'dot',
							'color' => '#6366f1',
						),
						'cornersDotOptions'    => array(
							'type'  => 'dot',
							'color' => '#818cf8',
						),
					)
				),
				'updated'     => 0,
			),
		);

		return $presets;
	}

	/**
	 * @param string $id Design id.
	 * @return bool
	 */
	public static function is_preset( $id ) {
		$id = sanitize_key( (string) $id );
		return isset( self::preset_catalog()[ $id ] );
	}

	/**
	 * Custom designs persisted in the option (excludes built-in presets).
	 *
	 * @return array{active_id: string, designs: array<string, array>}
	 */
	private static function get_custom_store() {
		$raw = get_option( self::OPTION, null );
		if ( ! is_array( $raw ) ) {
			return array(
				'active_id' => self::DEFAULT_ID,
				'designs'   => array(),
			);
		}

		$designs = array();
		if ( ! empty( $raw['designs'] ) && is_array( $raw['designs'] ) ) {
			foreach ( $raw['designs'] as $id => $design ) {
				if ( ! is_array( $design ) ) {
					continue;
				}
				$key = sanitize_key( (string) $id );
				if ( '' === $key || self::is_preset( $key ) ) {
					continue;
				}
				$design['id']         = $key;
				$design['is_preset']  = 0;
				$design['is_default'] = 0;
				if ( empty( $design['skin'] ) ) {
					$design['skin'] = 'custom';
				}
				if ( empty( $design['description'] ) ) {
					$design['description'] = __( 'Custom design', 'woocommerce-qrc' );
				}
				$designs[ $key ] = $design;
			}
		}

		$active = isset( $raw['active_id'] ) ? sanitize_key( (string) $raw['active_id'] ) : self::DEFAULT_ID;

		return array(
			'active_id' => $active,
			'designs'   => $designs,
		);
	}

	/**
	 * Persist custom designs + active id (presets are never written).
	 *
	 * @param array $custom_store Custom store fragment.
	 */
	private static function save_custom_store( $custom_store ) {
		update_option(
			self::OPTION,
			array(
				'active_id' => isset( $custom_store['active_id'] ) ? sanitize_key( (string) $custom_store['active_id'] ) : self::DEFAULT_ID,
				'designs'   => isset( $custom_store['designs'] ) && is_array( $custom_store['designs'] ) ? $custom_store['designs'] : array(),
			),
			false
		);
	}

	/**
	 * Merge immutable presets with saved custom designs.
	 *
	 * @return array{active_id: string, designs: array<string, array>, preset_ids: string[]}
	 */
	public static function get_store() {
		self::maybe_migrate_saved_options();
		$custom  = self::get_custom_store();
		$presets = self::preset_catalog();
		$designs = array_merge( $presets, $custom['designs'] );
		foreach ( $designs as $design_id => $design ) {
			if ( isset( $design['options'] ) && is_array( $design['options'] ) ) {
				$designs[ $design_id ]['options'] = wp_parse_args( $design['options'], self::default_options() );
			}
		}
		$active  = $custom['active_id'];
		if ( empty( $designs[ $active ] ) ) {
			$active = self::DEFAULT_ID;
		}

		return array(
			'active_id'  => $active,
			'designs'    => $designs,
			'preset_ids' => array_keys( $presets ),
		);
	}

	/**
	 * Generate a unique lowercase design id.
	 *
	 * @param array $store Current merged store.
	 * @return string
	 */
	private static function new_design_id( $store ) {
		do {
			$id = sanitize_key( 'design_' . wp_generate_password( 8, false, false ) );
		} while ( '' === $id || isset( $store['designs'][ $id ] ) );
		return $id;
	}

	/**
	 * Copy a saved QR style into the design store once.
	 *
	 * Older versions kept the site QR in wooqr_option_name. Rendering now reads
	 * wooqr_qr_designs, so an upgrade must carry that saved style forward.
	 * Existing design stores are left unchanged.
	 *
	 * @return void
	 */
	public static function maybe_migrate_saved_options() {
		if ( get_option( 'wooqr_qr_designs_migrated', false ) ) {
			return;
		}

		$existing = get_option( self::OPTION, null );
		if ( is_array( $existing ) ) {
			update_option( 'wooqr_qr_designs_migrated', 1, false );
			return;
		}

		$legacy = get_option( 'wooqr_option_name', null );
		if ( ! is_array( $legacy ) || empty( $legacy ) ) {
			update_option( 'wooqr_qr_designs_migrated', 1, false );
			return;
		}

		$options = self::sanitize_options( self::options_from_saved_settings( $legacy ) );
		$id      = 'saved-qr-design';
		update_option(
			self::OPTION,
			array(
				'active_id' => $id,
				'designs'   => array(
					$id => array(
						'id'          => $id,
						'name'        => __( 'Saved QR design', 'woocommerce-qrc' ),
						'description' => __( 'Carried forward from the previous QR settings.', 'woocommerce-qrc' ),
						'skin'        => 'custom',
						'is_preset'   => 0,
						'is_default'  => 0,
						'options'     => $options,
						'updated'     => time(),
					),
				),
			),
			false
		);
		update_option( 'wooqr_qr_designs_migrated', 1, false );
	}

	/**
	 * Map stored QR settings, old or current, onto qr-code-styling options.
	 *
	 * @param array<string, mixed> $saved Saved wooqr_option_name value.
	 * @return array<string, mixed>
	 */
	public static function options_from_saved_settings( $saved ) {
		$saved = is_array( $saved ) ? $saved : array();
		if ( isset( $saved['dotsOptions'] ) && is_array( $saved['dotsOptions'] ) ) {
			return $saved;
		}

		$flat = $saved;
		if ( empty( $flat['dotsColor'] ) && ( isset( $flat['fill'] ) || isset( $flat['rounded'] ) || isset( $flat['back'] ) ) ) {
			$flat = self::flat_options_from_legacy_kjua( $flat );
		}

		$options = self::default_options();
		if ( isset( $flat['shape'] ) ) {
			$options['shape'] = sanitize_key( (string) $flat['shape'] );
		}
		if ( isset( $flat['margin'] ) ) {
			$options['margin'] = absint( $flat['margin'] );
		}
		if ( isset( $flat['typeNumber'] ) ) {
			$options['qrOptions']['typeNumber'] = absint( $flat['typeNumber'] );
		}
		if ( ! empty( $flat['errorCorrectionLevel'] ) ) {
			$options['qrOptions']['errorCorrectionLevel'] = strtoupper( sanitize_key( (string) $flat['errorCorrectionLevel'] ) );
		} elseif ( ! empty( $flat['ecLevel'] ) ) {
			$options['qrOptions']['errorCorrectionLevel'] = strtoupper( sanitize_key( (string) $flat['ecLevel'] ) );
		}
		if ( ! empty( $flat['image'] ) && is_string( $flat['image'] ) ) {
			$options['image'] = $flat['image'];
		}
		$options['imageOptions']['hideBackgroundDots'] = ! isset( $flat['hideBackgroundDots'] ) || ! empty( $flat['hideBackgroundDots'] );
		if ( isset( $flat['imageSize'] ) ) {
			$options['imageOptions']['imageSize'] = (float) $flat['imageSize'];
		}
		if ( isset( $flat['imageMargin'] ) ) {
			$options['imageOptions']['margin'] = absint( $flat['imageMargin'] );
		}

		$options['dotsOptions']           = self::style_block_from_flat( $flat, 'dots', true );
		$options['cornersSquareOptions']  = self::style_block_from_flat( $flat, 'cornersSquare', false );
		$options['cornersDotOptions']     = self::style_block_from_flat( $flat, 'cornersDot', false );
		$options['backgroundOptions']     = array(
			'color' => ! empty( $flat['backgroundColor'] ) ? (string) $flat['backgroundColor'] : '#ffffff',
		);
		$bg_gradient = self::gradient_from_flat( $flat, 'bg' );
		if ( $bg_gradient ) {
			$options['backgroundOptions']['gradient'] = $bg_gradient;
		}

		return $options;
	}

	/**
	 * @param array<string, mixed> $legacy Kjua-era settings.
	 * @return array<string, mixed>
	 */
	private static function flat_options_from_legacy_kjua( $legacy ) {
		$rounded = isset( $legacy['rounded'] ) ? absint( $legacy['rounded'] ) : 0;
		$size    = isset( $legacy['size'] ) ? absint( $legacy['size'] ) : 700;
		$quiet   = isset( $legacy['quiet'] ) ? absint( $legacy['quiet'] ) : 0;
		if ( $rounded >= 80 ) {
			$dots_type = 'dots';
			$cs_type   = 'rounded';
			$cd_type   = 'rounded';
		} elseif ( $rounded >= 40 ) {
			$dots_type = 'extra-rounded';
			$cs_type   = 'extra-rounded';
			$cd_type   = 'dot';
		} elseif ( $rounded >= 1 ) {
			$dots_type = 'rounded';
			$cs_type   = 'rounded';
			$cd_type   = 'rounded';
		} else {
			$dots_type = 'square';
			$cs_type   = 'square';
			$cd_type   = 'square';
		}

		$fill = ! empty( $legacy['fill'] ) ? (string) $legacy['fill'] : '#000000';
		$back = ! empty( $legacy['back'] ) ? (string) $legacy['back'] : '#ffffff';
		$flat = array(
			'shape'                => 'square',
			'margin'               => (string) max( 0, (int) round( $quiet * ( ( $size ? $size : 700 ) / 25 ) ) ),
			'typeNumber'           => '0',
			'errorCorrectionLevel' => ! empty( $legacy['ecLevel'] ) ? strtoupper( (string) $legacy['ecLevel'] ) : 'H',
			'dotsColor'            => $fill,
			'dotsType'             => $dots_type,
			'cornersSquareColor'   => $fill,
			'cornersSquareType'    => $cs_type,
			'cornersDotColor'      => $fill,
			'cornersDotType'       => $cd_type,
			'backgroundColor'      => $back,
			'image'                => '',
			'hideBackgroundDots'   => '1',
		);
		if ( isset( $legacy['mode'] ) && 'image' === $legacy['mode'] && ! empty( $legacy['image'] ) ) {
			$flat['image']     = (string) $legacy['image'];
			$flat['imageSize'] = (string) min( 1, max( 0.1, absint( isset( $legacy['mSize'] ) ? $legacy['mSize'] : 20 ) / 100 ) );
		}
		return $flat;
	}

	/**
	 * @param array<string, mixed> $flat   Flat design settings.
	 * @param string               $prefix dots, cornersSquare, or cornersDot.
	 * @param bool                 $round_size Whether this block stores roundSize.
	 * @return array<string, mixed>
	 */
	private static function style_block_from_flat( $flat, $prefix, $round_size ) {
		$block = array(
			'type'  => ! empty( $flat[ $prefix . 'Type' ] ) ? (string) $flat[ $prefix . 'Type' ] : 'square',
			'color' => ! empty( $flat[ $prefix . 'Color' ] ) ? (string) $flat[ $prefix . 'Color' ] : '#000000',
		);
		if ( $round_size ) {
			$block['roundSize'] = ! isset( $flat['roundSize'] ) || ! empty( $flat['roundSize'] );
		}
		$gradient_prefix = 'dots' === $prefix ? 'dots' : ( 'cornersSquare' === $prefix ? 'cs' : 'cd' );
		$gradient        = self::gradient_from_flat( $flat, $gradient_prefix );
		if ( $gradient ) {
			$block['gradient'] = $gradient;
		}
		return $block;
	}

	/**
	 * @param array<string, mixed> $flat   Flat design settings.
	 * @param string               $prefix Gradient key prefix.
	 * @return array<string, mixed>|null
	 */
	private static function gradient_from_flat( $flat, $prefix ) {
		$enable_key = 'bg' === $prefix ? 'bgGradientEnable' : $prefix . 'GradientEnable';
		if ( empty( $flat[ $enable_key ] ) ) {
			return null;
		}
		$type_key = 'bg' === $prefix ? 'bgGradientType' : $prefix . 'GradientType';
		$rot_key  = 'bg' === $prefix ? 'bgGradientRotation' : $prefix . 'GradientRotation';
		return array(
			'type'       => ! empty( $flat[ $type_key ] ) ? (string) $flat[ $type_key ] : 'linear',
			'rotation'   => isset( $flat[ $rot_key ] ) ? (float) $flat[ $rot_key ] : 0,
			'colorStops' => array(
				array(
					'offset' => 0,
					'color'  => ! empty( $flat[ $prefix . 'Stop0' ] ) ? (string) $flat[ $prefix . 'Stop0' ] : '#000000',
				),
				array(
					'offset' => 1,
					'color'  => ! empty( $flat[ $prefix . 'Stop1' ] ) ? (string) $flat[ $prefix . 'Stop1' ] : '#ffffff',
				),
			),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function default_design() {
		return self::preset_catalog()[ self::DEFAULT_ID ];
	}

	/**
	 * @param string $id Design id.
	 * @return array<string, mixed>|null
	 */
	public static function get( $id ) {
		$store = self::get_store();
		$id    = sanitize_key( $id );
		if ( $id && isset( $store['designs'][ $id ] ) ) {
			return $store['designs'][ $id ];
		}
		return isset( $store['designs'][ self::DEFAULT_ID ] ) ? $store['designs'][ self::DEFAULT_ID ] : self::default_design();
	}

	/**
	 * Active (site-wide) design id.
	 *
	 * @return string
	 */
	public static function active_id() {
		$store = self::get_store();
		return ! empty( $store['active_id'] ) ? (string) $store['active_id'] : self::DEFAULT_ID;
	}

	/**
	 * Options for active or given design (for JS).
	 *
	 * @param string|null $id Design id.
	 * @return array<string, mixed>
	 */
	public static function options_for( $id = null ) {
		$design = self::get( $id ? $id : self::active_id() );
		$opts   = isset( $design['options'] ) && is_array( $design['options'] ) ? $design['options'] : self::default_options();
		return wp_parse_args( $opts, self::default_options() );
	}

	/**
	 * Flat list for selects.
	 *
	 * @return array<int, array{id: string, name: string, is_default: int}>
	 */
	public static function list_for_select() {
		$store  = self::get_store();
		$active = $store['active_id'];
		$out    = array();
		foreach ( $store['designs'] as $id => $d ) {
			$out[] = array(
				'id'         => (string) $id,
				'name'       => isset( $d['name'] ) ? (string) $d['name'] : $id,
				'is_default' => ( (string) $id === (string) $active ) ? 1 : 0,
				'is_preset'  => ! empty( $d['is_preset'] ) ? 1 : 0,
			);
		}
		return $out;
	}

	/**
	 * Sanitize design options payload from JS.
	 *
	 * @param mixed $options Raw options.
	 * @return array<string, mixed>
	 */
	public static function sanitize_options( $options ) {
		if ( ! is_array( $options ) ) {
			return self::default_options();
		}
		$base = self::default_options();

		$type  = isset( $options['type'] ) ? sanitize_key( $options['type'] ) : 'canvas';
		$shape = isset( $options['shape'] ) ? sanitize_key( $options['shape'] ) : 'square';
		$base['type']   = in_array( $type, array( 'canvas', 'svg' ), true ) ? $type : 'canvas';
		$base['shape']  = in_array( $shape, array( 'square', 'circle' ), true ) ? $shape : 'square';
		$base['margin'] = isset( $options['margin'] ) ? max( 0, min( 200, absint( $options['margin'] ) ) ) : 10;

		$base['label_top']         = isset( $options['label_top'] ) ? self::sanitize_label_text( $options['label_top'] ) : $base['label_top'];
		$base['label_bottom']      = isset( $options['label_bottom'] ) ? self::sanitize_label_text( $options['label_bottom'] ) : $base['label_bottom'];
		$base['label_color']       = self::sanitize_hex_or( isset( $options['label_color'] ) ? $options['label_color'] : '', '#111111' );
		$base['label_band_color']  = self::sanitize_hex_or( isset( $options['label_band_color'] ) ? $options['label_band_color'] : '', '#ffffff' );
		$base['label_outer_color'] = self::sanitize_hex_or( isset( $options['label_outer_color'] ) ? $options['label_outer_color'] : '', '#111111' );
		$base['label_inner_color'] = self::sanitize_hex_or( isset( $options['label_inner_color'] ) ? $options['label_inner_color'] : '', '#111111' );
		$base['label_band']        = self::clamp_int( isset( $options['label_band'] ) ? $options['label_band'] : null, 8, 42, 22 );
		$base['label_shift']       = self::clamp_int( isset( $options['label_shift'] ) ? $options['label_shift'] : null, -40, 40, 0 );
		$base['label_tracking']    = self::clamp_int( isset( $options['label_tracking'] ) ? $options['label_tracking'] : null, 0, 80, 10 );
		$base['label_size']        = self::clamp_int( isset( $options['label_size'] ) ? $options['label_size'] : null, 35, 100, 68 );
		$base['label_outer_width'] = self::clamp_int( isset( $options['label_outer_width'] ) ? $options['label_outer_width'] : null, 0, 12, 3 );
		$base['label_inner_width'] = self::clamp_int( isset( $options['label_inner_width'] ) ? $options['label_inner_width'] : null, 0, 12, 2 );

		if ( ! empty( $options['image'] ) && is_string( $options['image'] ) ) {
			$base['image'] = esc_url_raw( $options['image'] );
		} else {
			$base['image'] = '';
		}

		if ( isset( $options['qrOptions'] ) && is_array( $options['qrOptions'] ) ) {
			$qr = $options['qrOptions'];
			$base['qrOptions']['typeNumber'] = isset( $qr['typeNumber'] ) ? max( 0, min( 40, absint( $qr['typeNumber'] ) ) ) : 0;
			$ec = isset( $qr['errorCorrectionLevel'] ) ? strtoupper( sanitize_key( $qr['errorCorrectionLevel'] ) ) : 'H';
			$base['qrOptions']['errorCorrectionLevel'] = in_array( $ec, array( 'L', 'M', 'Q', 'H' ), true ) ? $ec : 'H';
			if ( ! empty( $qr['mode'] ) ) {
				$mode = sanitize_text_field( $qr['mode'] );
				if ( in_array( $mode, array( 'Numeric', 'Alphanumeric', 'Byte', 'Kanji' ), true ) ) {
					$base['qrOptions']['mode'] = $mode;
				}
			}
		}

		$base['imageOptions'] = self::sanitize_image_options( isset( $options['imageOptions'] ) ? $options['imageOptions'] : array() );
		$base['dotsOptions']  = self::sanitize_style_block( isset( $options['dotsOptions'] ) ? $options['dotsOptions'] : array(), array( 'rounded', 'dots', 'classy', 'classy-rounded', 'square', 'extra-rounded' ), true );
		$base['cornersSquareOptions'] = self::sanitize_style_block( isset( $options['cornersSquareOptions'] ) ? $options['cornersSquareOptions'] : array(), array( 'dot', 'square', 'extra-rounded', 'rounded', 'dots', 'classy', 'classy-rounded' ), false );
		$base['cornersDotOptions']    = self::sanitize_style_block( isset( $options['cornersDotOptions'] ) ? $options['cornersDotOptions'] : array(), array( 'dot', 'square', 'rounded', 'dots', 'classy', 'classy-rounded', 'extra-rounded' ), false );
		$base['backgroundOptions']    = self::sanitize_background( isset( $options['backgroundOptions'] ) ? $options['backgroundOptions'] : array() );

		if ( 'circle' === $base['shape'] ) {
			$base['backgroundOptions']['round'] = 1;
		}

		return $base;
	}

	/**
	 * @param mixed $raw Raw imageOptions.
	 * @return array<string, mixed>
	 */
	private static function sanitize_image_options( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array(
			'hideBackgroundDots' => ! empty( $raw['hideBackgroundDots'] ),
			'imageSize'          => isset( $raw['imageSize'] ) ? max( 0.1, min( 1, (float) $raw['imageSize'] ) ) : 0.4,
			'margin'             => isset( $raw['margin'] ) ? max( 0, min( 100, absint( $raw['margin'] ) ) ) : 0,
			'crossOrigin'        => 'anonymous',
		);
		if ( ! empty( $raw['crossOrigin'] ) ) {
			$co = sanitize_key( $raw['crossOrigin'] );
			if ( in_array( $co, array( 'anonymous', 'use-credentials' ), true ) ) {
				$out['crossOrigin'] = $co;
			}
		}
		return $out;
	}

	/**
	 * @param mixed        $raw       Block.
	 * @param array        $types     Allowed type keys.
	 * @param bool         $roundSize Include roundSize.
	 * @return array<string, mixed>
	 */
	private static function sanitize_style_block( $raw, $types, $roundSize ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array(
			'color' => ! empty( $raw['color'] ) ? ( sanitize_hex_color( $raw['color'] ) ?: '#000000' ) : '#000000',
		);
		if ( ! empty( $raw['type'] ) ) {
			$t = sanitize_key( $raw['type'] );
			if ( in_array( $t, $types, true ) ) {
				$out['type'] = $t;
			}
		}
		if ( $roundSize ) {
			$out['roundSize'] = ! isset( $raw['roundSize'] ) || ! empty( $raw['roundSize'] );
		}
		if ( ! empty( $raw['gradient'] ) && is_array( $raw['gradient'] ) ) {
			$g = self::sanitize_gradient( $raw['gradient'] );
			if ( $g ) {
				$out['gradient'] = $g;
			}
		}
		return $out;
	}

	/**
	 * @param mixed $raw Background block.
	 * @return array<string, mixed>
	 */
	private static function sanitize_background( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array(
			'color' => ! empty( $raw['color'] ) ? ( sanitize_hex_color( $raw['color'] ) ?: '#ffffff' ) : '#ffffff',
		);
		if ( isset( $raw['round'] ) ) {
			$out['round'] = max( 0, min( 1, (float) $raw['round'] ) );
		}
		if ( ! empty( $raw['gradient'] ) && is_array( $raw['gradient'] ) ) {
			$g = self::sanitize_gradient( $raw['gradient'] );
			if ( $g ) {
				$out['gradient'] = $g;
			}
		}
		return $out;
	}

	/**
	 * @param array $g Gradient.
	 * @return array|null
	 */
	private static function sanitize_gradient( $g ) {
		$type = isset( $g['type'] ) ? sanitize_key( $g['type'] ) : 'linear';
		if ( ! in_array( $type, array( 'linear', 'radial' ), true ) ) {
			$type = 'linear';
		}
		$stops = array();
		if ( ! empty( $g['colorStops'] ) && is_array( $g['colorStops'] ) ) {
			foreach ( $g['colorStops'] as $stop ) {
				if ( ! is_array( $stop ) || empty( $stop['color'] ) ) {
					continue;
				}
				$color = sanitize_hex_color( $stop['color'] );
				if ( ! $color ) {
					continue;
				}
				$stops[] = array(
					'offset' => isset( $stop['offset'] ) ? max( 0, min( 1, (float) $stop['offset'] ) ) : 0,
					'color'  => $color,
				);
			}
		}
		if ( count( $stops ) < 2 ) {
			return null;
		}
		return array(
			'type'       => $type,
			'rotation'   => isset( $g['rotation'] ) ? (float) $g['rotation'] : 0,
			'colorStops' => $stops,
		);
	}

	/**
	 * Sanitize the top and bottom ring text.
	 *
	 * @param mixed $value Raw text.
	 * @return string
	 */
	private static function sanitize_label_text( $value ) {
		$value = sanitize_text_field( (string) $value );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, 42 );
		}
		return substr( $value, 0, 42 );
	}

	/**
	 * Sanitize a hex colour with a fallback.
	 *
	 * @param mixed  $value    Raw colour.
	 * @param string $fallback Fallback hex.
	 * @return string
	 */
	private static function sanitize_hex_or( $value, $fallback ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		$san   = sanitize_hex_color( $value );
		return $san ? $san : $fallback;
	}

	/**
	 * Clamp an integer value.
	 *
	 * @param mixed $value   Raw value.
	 * @param int   $min     Minimum.
	 * @param int   $max     Maximum.
	 * @param int   $default Fallback when not numeric.
	 * @return int
	 */
	private static function clamp_int( $value, $min, $max, $default ) {
		if ( ! is_numeric( $value ) ) {
			$value = $default;
		}
		return max( $min, min( $max, (int) round( (float) $value ) ) );
	}

	/**
	 * Save / create a design.
	 *
	 * @param string               $id      Design id (empty = new).
	 * @param string               $name    Name.
	 * @param array<string, mixed> $options Options.
	 * @param bool                 $make_active Set as site-wide active.
	 * @return array{store: array, id: string}|\WP_Error
	 */
	public static function save_design( $id, $name, $options, $make_active = false ) {
		$store  = self::get_store();
		$custom = self::get_custom_store();
		$name   = sanitize_text_field( $name );
		if ( '' === $name ) {
			$name = __( 'Untitled', 'woocommerce-qrc' );
		}

		$id = sanitize_key( $id );
		if ( $id && self::is_preset( $id ) ) {
			return new WP_Error( 'wooqr_protected', __( 'Preset designs cannot be edited.', 'woocommerce-qrc' ) );
		}
		if ( ! $id ) {
			$id = self::new_design_id( $store );
		}

		$needle = strtolower( $name );
		foreach ( $store['designs'] as $existing_id => $existing ) {
			if ( (string) $existing_id === (string) $id ) {
				continue;
			}
			$existing_name = isset( $existing['name'] ) ? strtolower( (string) $existing['name'] ) : '';
			if ( $existing_name === $needle ) {
				return new WP_Error(
					'wooqr_duplicate_name',
					__( 'A template with this name already exists. Choose a different name.', 'woocommerce-qrc' )
				);
			}
		}

		$custom['designs'][ $id ] = array(
			'id'          => $id,
			'name'        => $name,
			'description' => __( 'Custom design', 'woocommerce-qrc' ),
			'skin'        => 'custom',
			'is_preset'   => 0,
			'is_default'  => 0,
			'options'     => self::sanitize_options( $options ),
			'updated'     => time(),
		);

		if ( $make_active ) {
			$custom['active_id'] = $id;
		}

		self::save_custom_store( $custom );
		return array(
			'store' => self::get_store(),
			'id'    => $id,
		);
	}

	/**
	 * Duplicate a preset or custom design into a new custom design.
	 *
	 * @param string $source_id Source design id.
	 * @param string $name      New name.
	 * @return array{store: array, id: string}|\WP_Error
	 */
	public static function duplicate_design( $source_id, $name ) {
		$source = self::get( $source_id );
		if ( ! $source ) {
			return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
		}

		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			$base = isset( $source['name'] ) ? (string) $source['name'] : __( 'Design', 'woocommerce-qrc' );
			$name = $base . ' ' . __( 'copy', 'woocommerce-qrc' );
		}

		$options = isset( $source['options'] ) && is_array( $source['options'] ) ? $source['options'] : self::default_options();
		return self::save_design( '', $name, $options, false );
	}

	/**
	 * Delete a custom design.
	 *
	 * @param string $id Design id.
	 * @return array{store: array}|\WP_Error
	 */
	public static function delete_design( $id ) {
		$id = sanitize_key( $id );

		if ( self::is_preset( $id ) ) {
			return new WP_Error( 'wooqr_protected', __( 'Preset designs cannot be deleted.', 'woocommerce-qrc' ) );
		}

		$custom = self::get_custom_store();
		if ( empty( $custom['designs'][ $id ] ) ) {
			return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
		}

		unset( $custom['designs'][ $id ] );
		if ( $custom['active_id'] === $id ) {
			$custom['active_id'] = self::DEFAULT_ID;
		}

		self::save_custom_store( $custom );
		return array( 'store' => self::get_store() );
	}

	/**
	 * Set site-wide active design.
	 *
	 * @param string $id Design id.
	 * @return array{store: array}|\WP_Error
	 */
	public static function set_active( $id ) {
		$store = self::get_store();
		$id    = sanitize_key( $id );
		if ( empty( $store['designs'][ $id ] ) ) {
			return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
		}
		$custom             = self::get_custom_store();
		$custom['active_id'] = $id;
		self::save_custom_store( $custom );
		return array( 'store' => self::get_store() );
	}

	/**
	 * Export designs as portable JSON payload.
	 *
	 * @param string      $scope    selected|customs|all.
	 * @param string|null $selected Selected design id for scope=selected.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function export_payload( $scope, $selected = null ) {
		$store   = self::get_store();
		$scope   = sanitize_key( (string) $scope );
		$designs = array();

		$pack = function( $id, $design ) {
			return array(
				'id'          => (string) $id,
				'name'        => isset( $design['name'] ) ? (string) $design['name'] : (string) $id,
				'description' => isset( $design['description'] ) ? (string) $design['description'] : '',
				'kind'        => ! empty( $design['is_preset'] ) ? 'preset' : 'custom',
				'options'     => isset( $design['options'] ) && is_array( $design['options'] ) ? $design['options'] : self::default_options(),
			);
		};

		if ( 'customs' === $scope ) {
			foreach ( $store['designs'] as $id => $design ) {
				if ( empty( $design['is_preset'] ) ) {
					$designs[] = $pack( $id, $design );
				}
			}
		} elseif ( 'all' === $scope ) {
			foreach ( $store['designs'] as $id => $design ) {
				$designs[] = $pack( $id, $design );
			}
		} else {
			$selected = sanitize_key( (string) $selected );
			if ( empty( $store['designs'][ $selected ] ) ) {
				return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
			}
			$designs[] = $pack( $selected, $store['designs'][ $selected ] );
		}

		return array(
			'format'     => self::EXPORT_FORMAT,
			'exportedAt' => gmdate( 'Y-m-d' ),
			'designs'    => $designs,
		);
	}

	/**
	 * Import designs from JSON payload (always creates customs).
	 *
	 * @param mixed $payload Raw decoded JSON.
	 * @return array{store: array, imported: int}|\WP_Error
	 */
	public static function import_payload( $payload ) {
		if ( ! is_array( $payload ) || empty( $payload['designs'] ) || ! is_array( $payload['designs'] ) ) {
			return new WP_Error( 'wooqr_invalid', __( 'Invalid import file.', 'woocommerce-qrc' ) );
		}

		$imported = 0;
		foreach ( $payload['designs'] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$options = isset( $row['options'] ) && is_array( $row['options'] ) ? $row['options'] : self::default_options();
			$store   = self::get_store();
			$needle  = strtolower( $name );
			foreach ( $store['designs'] as $existing ) {
				$existing_name = isset( $existing['name'] ) ? strtolower( (string) $existing['name'] ) : '';
				if ( $existing_name === $needle ) {
					$name .= ' ' . __( '(imported)', 'woocommerce-qrc' );
					break;
				}
			}
			$result = self::save_design( '', $name, $options, false );
			if ( ! is_wp_error( $result ) ) {
				++$imported;
			}
		}

		if ( ! $imported ) {
			return new WP_Error( 'wooqr_invalid', __( 'No designs were imported.', 'woocommerce-qrc' ) );
		}

		return array(
			'store'    => self::get_store(),
			'imported' => $imported,
		);
	}
}
