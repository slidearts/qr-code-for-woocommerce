<?php
/**
 * Custom label templates (duplicated from presets).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WooQR_Custom_Labels {

	const OPTION_KEY = 'wooqr_custom_labels';

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public static function all() {
		$stored = get_option( self::OPTION_KEY, array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * @param string $id Label id.
	 * @return array<string, mixed>|null
	 */
	public static function get( $id ) {
		$id   = sanitize_key( (string) $id );
		$all  = self::all();
		$item = isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? $all[ $id ] : null;
		if ( ! $item ) {
			return null;
		}
		$item['id'] = $id;
		return $item;
	}

	/**
	 * @return array<int, array{id:string,name:string,source_slot:int,desc:string}>
	 */
	public static function list_for_select() {
		$out = array();
		foreach ( self::all() as $id => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$out[] = array(
				'id'          => (string) $id,
				'name'        => isset( $item['name'] ) ? (string) $item['name'] : (string) $id,
				'source_slot' => isset( $item['source_slot'] ) ? absint( $item['source_slot'] ) : 1,
				'desc'        => isset( $item['desc'] ) ? (string) $item['desc'] : __( 'Custom template', 'woocommerce-qrc' ),
			);
		}
		usort(
			$out,
			function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $out;
	}

	/**
	 * @return string
	 */
	private static function new_id() {
		return 'lbl_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 12 );
	}

	/**
	 * Duplicate preset slot or existing custom into a new custom label.
	 *
	 * @param int         $source_slot Preset slot (when duplicating preset).
	 * @param string      $name        Display name.
	 * @param string|null $custom_id   Source custom id (optional).
	 * @param string      $html        HTML override.
	 * @param array       $meta        Meta override.
	 * @return array{id:string,label:array<string,mixed>}|\WP_Error
	 */
	public static function duplicate( $source_slot, $name, $custom_id = '', $html = '', $meta = array() ) {
		$source_slot = absint( $source_slot );
		$custom_id   = sanitize_key( (string) $custom_id );
		$name        = sanitize_text_field( $name );

		if ( '' === $html || empty( $meta ) ) {
			if ( $custom_id ) {
				$source = self::get( $custom_id );
				if ( ! $source ) {
					return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
				}
				if ( '' === $html ) {
					$html = isset( $source['html'] ) ? (string) $source['html'] : '';
				}
				if ( empty( $meta ) ) {
					$meta = isset( $source['meta'] ) && is_array( $source['meta'] ) ? $source['meta'] : array();
				}
				if ( ! $source_slot && ! empty( $source['source_slot'] ) ) {
					$source_slot = absint( $source['source_slot'] );
				}
			} else {
				$max = class_exists( 'WooQR_Label_Templates' ) ? WooQR_Label_Templates::MAX_SLOTS : 12;
				if ( $source_slot < 1 || $source_slot > $max ) {
					$source_slot = 1;
				}
				if ( '' === $html ) {
					$html = get_option( 'wooqr_label_' . $source_slot, '' );
					if ( '' === $html && class_exists( 'WooQR_Label_Templates' ) ) {
						$html = WooQR_Label_Templates::default_html_for_slot( $source_slot );
					}
				}
				if ( empty( $meta ) ) {
					$meta = get_option( 'wooqr_label_' . $source_slot . '_meta', array() );
					if ( ! is_array( $meta ) || empty( $meta ) ) {
						$meta = class_exists( 'WooQR_Label_Templates' )
							? WooQR_Label_Templates::default_meta_for_slot( $source_slot )
							: array();
					}
				}
			}
		}

		if ( '' === $name ) {
			$base = ! empty( $meta['name'] ) ? (string) $meta['name'] : __( 'Label', 'woocommerce-qrc' );
			$name = $base . ' ' . __( 'copy', 'woocommerce-qrc' );
		}

		$catalog = class_exists( 'WooQR_Label_Templates' ) ? WooQR_Label_Templates::catalog() : array();
		$info    = isset( $catalog[ $source_slot ] ) ? $catalog[ $source_slot ] : array( 'name' => 'Label', 'slug' => 'label' );

		$meta['name']         = $name;
		$meta['slug']         = isset( $meta['slug'] ) ? sanitize_title( (string) $meta['slug'] ) : sanitize_title( $info['slug'] . '-custom' );
		$meta['user_modified'] = 1;

		$id   = self::new_id();
		$all  = self::all();
		$all[ $id ] = array(
			'name'        => $name,
			'source_slot' => $source_slot,
			'desc'        => sprintf(
				/* translators: %s: preset name */
				__( 'Duplicated from %s', 'woocommerce-qrc' ),
				$info['name']
			),
			'html'        => $html,
			'meta'        => $meta,
			'created'     => time(),
		);
		update_option( self::OPTION_KEY, $all, false );

		return array(
			'id'    => $id,
			'label' => $all[ $id ],
		);
	}

	/**
	 * Save custom label HTML + meta.
	 *
	 * @param string $id   Custom id.
	 * @param string $html Label HTML.
	 * @param array  $meta Label meta.
	 * @return array{id:string,meta:array<string,mixed>}|\WP_Error
	 */
	public static function save( $id, $html, $meta ) {
		$id  = sanitize_key( (string) $id );
		$all = self::all();
		if ( empty( $all[ $id ] ) || ! is_array( $all[ $id ] ) ) {
			return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
		}

		if ( ! empty( $meta['name'] ) ) {
			$all[ $id ]['name'] = sanitize_text_field( (string) $meta['name'] );
		}
		$all[ $id ]['html'] = $html;
		$all[ $id ]['meta'] = $meta;
		$all[ $id ]['updated'] = time();

		update_option( self::OPTION_KEY, $all, false );

		return array(
			'id'   => $id,
			'meta' => $meta,
		);
	}

	/**
	 * @param string $id Custom id.
	 * @return true|\WP_Error
	 */
	public static function delete( $id ) {
		$id  = sanitize_key( (string) $id );
		$all = self::all();
		if ( empty( $all[ $id ] ) ) {
			return new WP_Error( 'wooqr_missing', __( 'Template not found.', 'woocommerce-qrc' ) );
		}
		unset( $all[ $id ] );
		update_option( self::OPTION_KEY, $all, false );

		$default = get_option( 'wooqr_default_label_ref', array() );
		if ( is_array( $default ) && isset( $default['type'], $default['id'] ) && 'custom' === $default['type'] && $default['id'] === $id ) {
			delete_option( 'wooqr_default_label_ref' );
		}

		return true;
	}
}
