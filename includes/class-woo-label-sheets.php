<?php
/**
 * Label sheet presets for Bulk Generator (sizes in mm).
 *
 * Avery US specs use labelW/H + marginT/R/B/L + gapX/gapY so spacing
 * matches physical sticker sheets (e.g. 5163 has a column gutter, no row gap).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WooQR_Label_Sheets {

	/**
	 * Presets grouped by region. Dimensions in millimetres.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function presets() {
		return array(
			'us'  => array(
				array(
					'id'      => 'avery-5160',
					'name'    => 'Avery 5160',
					'note'    => 'Letter · 3×10 · 2.625×1 in',
					'w'       => 215.9,
					'h'       => 279.4,
					'cols'    => 3,
					'rows'    => 10,
					'labelW'  => 66.675,
					'labelH'  => 25.4,
					'marginT' => 12.7,
					'marginR' => 4.76,
					'marginB' => 12.7,
					'marginL' => 4.76,
					'gapX'    => 3.175,
					'gapY'    => 0,
				),
				array(
					'id'      => 'avery-5163',
					'name'    => 'Avery 5163',
					'note'    => 'Letter · 2×5 · 4×2 in',
					'w'       => 215.9,
					'h'       => 279.4,
					'cols'    => 2,
					'rows'    => 5,
					'labelW'  => 101.6,
					'labelH'  => 50.8,
					'marginT' => 12.7,
					'marginR' => 3.81,
					'marginB' => 12.7,
					'marginL' => 4.13,
					'gapX'    => 4.76,
					'gapY'    => 0,
				),
				array(
					'id'      => 'avery-5167',
					'name'    => 'Avery 5167',
					'note'    => 'Letter · 4×20 · 1.75×0.5 in',
					'w'       => 215.9,
					'h'       => 279.4,
					'cols'    => 4,
					'rows'    => 20,
					'labelW'  => 44.45,
					'labelH'  => 12.7,
					'marginT' => 12.7,
					'marginR' => 9.525,
					'marginB' => 12.7,
					'marginL' => 9.525,
					'gapX'    => 6.35,
					'gapY'    => 0,
				),
			),
			'eu'  => array(
				array(
					'id'      => 'a4-21',
					'name'    => 'A4 · 21-up',
					'note'    => '3×7',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 3,
					'rows'    => 7,
					'labelW'  => 63.5,
					'labelH'  => 38.1,
					'marginT' => 15.1,
					'marginR' => 7.2,
					'marginB' => 15.1,
					'marginL' => 7.2,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
				array(
					'id'      => 'a4-24',
					'name'    => 'A4 · 24-up',
					'note'    => '3×8',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 3,
					'rows'    => 8,
					'labelW'  => 64,
					'labelH'  => 34,
					'marginT' => 12.5,
					'marginR' => 6.5,
					'marginB' => 12.5,
					'marginL' => 6.5,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
				array(
					'id'      => 'a4-40',
					'name'    => 'A4 · 40-up',
					'note'    => '4×10',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 4,
					'rows'    => 10,
					'labelW'  => 48.5,
					'labelH'  => 25.4,
					'marginT' => 13,
					'marginR' => 4.25,
					'marginB' => 13,
					'marginL' => 4.25,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
				array(
					'id'      => 'l7163',
					'name'    => 'Avery L7163',
					'note'    => 'A4 · 2×7',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 2,
					'rows'    => 7,
					'labelW'  => 99.1,
					'labelH'  => 38.1,
					'marginT' => 15.1,
					'marginR' => 4.6,
					'marginB' => 15.1,
					'marginL' => 4.7,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
			),
			'au'  => array(
				array(
					'id'      => 'a4-au-21',
					'name'    => 'A4 · 21-up (AU)',
					'note'    => '3×7',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 3,
					'rows'    => 7,
					'labelW'  => 63.5,
					'labelH'  => 38.1,
					'marginT' => 15.1,
					'marginR' => 7.2,
					'marginB' => 15.1,
					'marginL' => 7.2,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
				array(
					'id'      => 'a4-au-24',
					'name'    => 'A4 · 24-up (AU)',
					'note'    => '3×8',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 3,
					'rows'    => 8,
					'labelW'  => 64,
					'labelH'  => 34,
					'marginT' => 12.5,
					'marginR' => 6.5,
					'marginB' => 12.5,
					'marginL' => 6.5,
					'gapX'    => 2.5,
					'gapY'    => 0,
				),
			),
			'iso' => array(
				array(
					'id'      => 'a5',
					'name'    => 'A5',
					'note'    => '148 × 210',
					'w'       => 148,
					'h'       => 210,
					'cols'    => 2,
					'rows'    => 4,
					'labelW'  => 64,
					'labelH'  => 45,
					'marginT' => 8,
					'marginR' => 8,
					'marginB' => 8,
					'marginL' => 8,
					'gapX'    => 4,
					'gapY'    => 4,
				),
				array(
					'id'      => 'a4',
					'name'    => 'A4',
					'note'    => '210 × 297',
					'w'       => 210,
					'h'       => 297,
					'cols'    => 3,
					'rows'    => 6,
					'labelW'  => 60,
					'labelH'  => 42,
					'marginT' => 12,
					'marginR' => 12,
					'marginB' => 12,
					'marginL' => 12,
					'gapX'    => 3,
					'gapY'    => 3,
				),
				array(
					'id'      => 'a3',
					'name'    => 'A3',
					'note'    => '297 × 420',
					'w'       => 297,
					'h'       => 420,
					'cols'    => 4,
					'rows'    => 6,
					'labelW'  => 65,
					'labelH'  => 58,
					'marginT' => 15,
					'marginR' => 12.5,
					'marginB' => 15,
					'marginL' => 12.5,
					'gapX'    => 4,
					'gapY'    => 4,
				),
				array(
					'id'      => 'a2',
					'name'    => 'A2',
					'note'    => '420 × 594',
					'w'       => 420,
					'h'       => 594,
					'cols'    => 5,
					'rows'    => 7,
					'labelW'  => 72,
					'labelH'  => 72,
					'marginT' => 18,
					'marginR' => 18,
					'marginB' => 18,
					'marginL' => 18,
					'gapX'    => 5,
					'gapY'    => 5,
				),
				array(
					'id'      => 'a1',
					'name'    => 'A1',
					'note'    => '594 × 841',
					'w'       => 594,
					'h'       => 841,
					'cols'    => 6,
					'rows'    => 8,
					'labelW'  => 85,
					'labelH'  => 90,
					'marginT' => 20,
					'marginR' => 20,
					'marginB' => 20,
					'marginL' => 20,
					'gapX'    => 6,
					'gapY'    => 6,
				),
			),
			/*
			 * Thermal / roll — one sticker per page (cols×rows = 1×1).
			 * Global sizes used by Zebra/Brother/TSC-style printers; not country-locked.
			 */
			'thermal' => array(
				self::thermal( 'thermal-40x30', '40 × 30 mm', 'Retail · Europe / Asia', 40, 30 ),
				self::thermal( 'thermal-50x30', '50 × 30 mm', 'Shelf / barcode · common', 50, 30 ),
				self::thermal( 'thermal-58x40', '58 × 40 mm', 'Retail · 58 mm class', 58, 40 ),
				self::thermal( 'thermal-60x40', '60 × 40 mm', 'Warehouse / shelf', 60, 40 ),
				self::thermal( 'thermal-70x50', '70 × 50 mm', 'Product / carton', 70, 50 ),
				self::thermal( 'thermal-100x50', '100 × 50 mm', 'Wide shelf strip', 100, 50 ),
				self::thermal( 'thermal-100x70', '100 × 70 mm', 'Large product', 100, 70 ),
				self::thermal( 'thermal-2x1', '2 × 1 in', 'US · 50.8 × 25.4 mm', 50.8, 25.4 ),
				self::thermal( 'thermal-225x125', '2.25 × 1.25 in', 'US · address / barcode', 57.15, 31.75 ),
				self::thermal( 'thermal-4x2', '4 × 2 in', 'US · 101.6 × 50.8 mm', 101.6, 50.8 ),
				self::thermal( 'thermal-4x3', '4 × 3 in', 'US · 101.6 × 76.2 mm', 101.6, 76.2 ),
				self::thermal( 'thermal-4x6', '4 × 6 in', 'Shipping · UPS/FedEx/Amazon style', 101.6, 152.4 ),
			),
		);
	}

	/**
	 * Build a 1×1 thermal roll preset (page size = sticker size).
	 *
	 * @param string $id   Preset id.
	 * @param string $name Display name.
	 * @param string $note Short note.
	 * @param float  $w    Width mm.
	 * @param float  $h    Height mm.
	 * @return array<string, mixed>
	 */
	private static function thermal( $id, $name, $note, $w, $h ) {
		$w = (float) $w;
		$h = (float) $h;
		return array(
			'id'      => $id,
			'name'    => $name,
			'note'    => $note,
			'mode'    => 'thermal',
			'w'       => $w,
			'h'       => $h,
			'cols'    => 1,
			'rows'    => 1,
			'labelW'  => $w,
			'labelH'  => $h,
			'marginT' => 0,
			'marginR' => 0,
			'marginB' => 0,
			'marginL' => 0,
			'gapX'    => 0,
			'gapY'    => 0,
		);
	}

	/**
	 * Default preset id (US Avery 5160).
	 *
	 * @return string
	 */
	public static function default_id() {
		return 'avery-5160';
	}

	/**
	 * Find a preset by id.
	 *
	 * @param string $id Preset id.
	 * @return array|null
	 */
	public static function get( $id ) {
		foreach ( self::presets() as $group ) {
			foreach ( $group as $preset ) {
				if ( isset( $preset['id'] ) && $preset['id'] === $id ) {
					return $preset;
				}
			}
		}
		return null;
	}

	/**
	 * Flat list for JS.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function flat() {
		$out = array();
		foreach ( self::presets() as $region => $group ) {
			foreach ( $group as $preset ) {
				$preset['region'] = $region;
				$out[]            = $preset;
			}
		}
		return $out;
	}
}
