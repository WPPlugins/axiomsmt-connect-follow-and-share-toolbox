<?php
/**
 * Where each placement should (and should not) appear.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Context {

	/** Store pages where share buttons only get in the way. */
	public static function is_commerce_page() {
		return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	}

	public static function is_front_request() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		return true;
	}

	public static function rail_visible() {
		if ( ! AXCFS_Settings::get( 'rail_enabled' ) || ! self::is_front_request() ) {
			return false;
		}
		$ids = array_filter( array_map( 'absint', explode( ',', (string) AXCFS_Settings::get( 'rail_exclude_ids' ) ) ) );
		if ( $ids && is_singular() && in_array( (int) get_queried_object_id(), $ids, true ) ) {
			return false;
		}
		return (bool) apply_filters( 'axcfs_show_rail', true );
	}

	public static function footer_visible() {
		if ( ! AXCFS_Settings::get( 'footer_enabled' ) || ! self::is_front_request() || self::is_commerce_page() ) {
			return false;
		}
		return (bool) apply_filters( 'axcfs_show_footer_row', true );
	}

	public static function inline_visible() {
		if ( 'none' === AXCFS_Settings::get( 'inline_position' ) || ! self::is_front_request() || ! is_singular() || self::is_commerce_page() ) {
			return false;
		}
		$types = (array) AXCFS_Settings::get( 'inline_post_types' );
		return in_array( get_post_type(), $types, true ) && (bool) apply_filters( 'axcfs_show_inline', true, get_the_ID() );
	}

	public static function tables_active() {
		if ( ! AXCFS_Settings::get( 'tables_enabled' ) || ! self::is_front_request() || self::is_commerce_page() ) {
			return false;
		}
		if ( is_singular() ) {
			$types = (array) AXCFS_Settings::get( 'table_post_types' );
			if ( ! in_array( get_post_type( get_queried_object_id() ), $types, true ) ) {
				return false;
			}
		}
		return (bool) apply_filters( 'axcfs_show_table_share', true );
	}

	/** The URL of the page being viewed. */
	public static function current_url() {
		if ( is_singular() ) {
			return get_permalink( get_queried_object_id() );
		}
		global $wp;
		$path = isset( $wp->request ) ? $wp->request : '';
		return home_url( user_trailingslashit( $path ) );
	}

	/** A plain title for the page being viewed. */
	public static function current_title() {
		if ( is_singular() ) {
			return wp_strip_all_tags( get_the_title( get_queried_object_id() ) );
		}
		return wp_strip_all_tags( wp_get_document_title() );
	}
}
