<?php
/**
 * Settings: storage, defaults, sanitizing and the import from Social Connection.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Settings {

	const OPTION = 'axcfs_settings';

	private static $cache = null;

	public static function init() {
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'after_save' ), 10, 2 );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	public static function defaults() {
		$profiles = array();
		foreach ( array_keys( AXCFS_Platforms::follow() ) as $key ) {
			$profiles[ $key ] = array(
				'url'   => '',
				'label' => '',
			);
		}
		return array(
			'profiles'          => $profiles,
			'profile_order'     => array_keys( $profiles ),

			// Side rail.
			'rail_enabled'      => 1,
			'rail_side'         => 'left',
			'rail_top'          => 140,
			'rail_breakpoint'   => 1100,
			'rail_exclude_ids'  => '',

			// Footer share row.
			'footer_enabled'    => 1,
			'footer_placement'  => 'auto',

			// Inline buttons.
			'inline_position'   => 'below',
			'inline_label'      => __( 'Share this:', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'inline_post_types' => array( 'post' ),

			// Tables and charts.
			'tables_enabled'    => 1,
			'table_post_types'  => array( 'post', 'page' ),
			'chart_classes'     => '',
			'exclude_classes'   => '',

			// Sharing.
			'share_targets'     => array( 'x', 'bluesky', 'facebook', 'threads', 'linkedin', 'reddit', 'whatsapp', 'email', 'copy', 'native' ),
			'x_via'             => '',
			'utm_enabled'       => 1,
			'ga_events'         => 0, // Off until the site owner turns it on.

			// Look.
			'theme'             => 'navy',
			'color_primary'     => '#03002e',
			'color_accent'      => '#1fb6ff',
			'size'              => 'm',

			// SEO.
			'schema_enabled'    => 1,
			'share_base'        => 'share',
		);
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$saved                   = get_option( self::OPTION, array() );
			$saved                   = is_array( $saved ) ? $saved : array();
			$defaults                = self::defaults();
			self::$cache             = array_replace( $defaults, $saved );
			self::$cache['profiles'] = array_replace( $defaults['profiles'], (array) self::$cache['profiles'] );
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	/** Profiles with a URL, in the saved order. */
	public static function active_profiles() {
		$platforms = AXCFS_Platforms::follow();
		$profiles  = self::get( 'profiles' );
		$order     = array_unique( array_merge( (array) self::get( 'profile_order' ), array_keys( $platforms ) ) );
		$out       = array();
		foreach ( $order as $key ) {
			if ( ! isset( $platforms[ $key ] ) || empty( $profiles[ $key ]['url'] ) ) {
				continue;
			}
			$url         = $profiles[ $key ]['url'];
			$label       = ! empty( $profiles[ $key ]['label'] ) ? $profiles[ $key ]['label'] : self::label_from_url( $key, $url, $platforms[ $key ]['name'] );
			$out[ $key ] = array(
				'url'   => $url,
				'name'  => $platforms[ $key ]['name'],
				'verb'  => $platforms[ $key ]['verb'],
				'label' => $label,
			);
		}
		return apply_filters( 'axcfs_profiles', $out );
	}

	/** Enabled share targets that exist, in registry order. */
	public static function active_targets() {
		$all     = AXCFS_Platforms::share();
		$enabled = (array) self::get( 'share_targets' );
		return array_values(
			array_filter(
				array_keys( $all ),
				function ( $k ) use ( $enabled ) {
					return in_array( $k, $enabled, true );
				}
			)
		);
	}

	/** "@handle on X" style label built from a profile URL. */
	public static function label_from_url( $key, $url, $name ) {
		$site = get_bloginfo( 'name' );
		if ( in_array( $key, array( 'discord', 'rss', 'newsletter', 'telegram', 'whatsapp' ), true ) ) {
			/* translators: 1: site name, 2: platform name */
			return sprintf( __( '%1$s on %2$s', 'axiomsmt-connect-follow-and-share-toolbox' ), $site, $name );
		}
		$path   = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		$path   = preg_replace( '#^(profile|pages|company|add|r|in)/#', '', $path );
		$handle = $path ? strtok( $path, '/' ) : '';
		if ( '' === $handle ) {
			/* translators: 1: site name, 2: platform name */
			return sprintf( __( '%1$s on %2$s', 'axiomsmt-connect-follow-and-share-toolbox' ), $site, $name );
		}
		/* translators: 1: @handle, 2: platform name */
		return sprintf( __( '%1$s on %2$s', 'axiomsmt-connect-follow-and-share-toolbox' ), '@' . ltrim( $handle, '@' ), $name );
	}

	/** Re-register the share route when its base changes. */
	public static function after_save( $old, $new ) {
		self::$cache = null;
		$old_base    = isset( $old['share_base'] ) ? $old['share_base'] : 'share';
		if ( ! isset( $new['share_base'] ) || $old_base !== $new['share_base'] ) {
			AXCFS_Share_Links::add_rewrite();
			flush_rewrite_rules();
		}
	}

	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		$out['profiles'] = array();
		foreach ( array_keys( AXCFS_Platforms::follow() ) as $key ) {
			$p                       = isset( $in['profiles'][ $key ] ) ? (array) $in['profiles'][ $key ] : array();
			$out['profiles'][ $key ] = array(
				'url'   => isset( $p['url'] ) ? esc_url_raw( trim( $p['url'] ), array( 'https', 'http' ) ) : '',
				'label' => isset( $p['label'] ) ? sanitize_text_field( $p['label'] ) : '',
			);
		}
		$order                = isset( $in['profile_order'] ) ? $in['profile_order'] : array();
		$order                = is_array( $order ) ? $order : explode( ',', (string) $order );
		$order                = array_map( 'sanitize_key', $order );
		$out['profile_order'] = array_values( array_intersect( $order, array_keys( $out['profiles'] ) ) );

		foreach ( array( 'rail_enabled', 'footer_enabled', 'tables_enabled', 'utm_enabled', 'ga_events', 'schema_enabled' ) as $flag ) {
			$out[ $flag ] = empty( $in[ $flag ] ) ? 0 : 1;
		}

		$out['rail_side']        = isset( $in['rail_side'] ) ? self::pick( $in, 'rail_side', array( 'left', 'right' ), 'left' ) : self::get( 'rail_side' );
		$out['rail_top']         = isset( $in['rail_top'] ) ? min( 2000, absint( $in['rail_top'] ) ) : $d['rail_top'];
		$out['rail_breakpoint']  = isset( $in['rail_breakpoint'] ) ? max( 320, min( 4000, absint( $in['rail_breakpoint'] ) ) ) : $d['rail_breakpoint'];
		$out['rail_exclude_ids'] = isset( $in['rail_exclude_ids'] ) ? implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $in['rail_exclude_ids'] ) ) ) ) : '';
		$out['footer_placement'] = self::pick( $in, 'footer_placement', array( 'auto', 'manual' ), 'auto' );
		$out['inline_position']  = self::pick( $in, 'inline_position', array( 'none', 'above', 'below', 'both' ), 'below' );
		$out['inline_label']     = isset( $in['inline_label'] ) ? sanitize_text_field( $in['inline_label'] ) : '';

		$types                    = array_keys( get_post_types( array( 'public' => true ) ) );
		$out['inline_post_types'] = array_values( array_intersect( isset( $in['inline_post_types'] ) ? (array) $in['inline_post_types'] : array(), $types ) );
		$out['table_post_types']  = array_values( array_intersect( isset( $in['table_post_types'] ) ? (array) $in['table_post_types'] : array(), $types ) );

		$out['chart_classes']   = isset( $in['chart_classes'] ) ? self::clean_classes( $in['chart_classes'] ) : '';
		$out['exclude_classes'] = isset( $in['exclude_classes'] ) ? self::clean_classes( $in['exclude_classes'] ) : '';

		$targets              = isset( $in['share_targets'] ) ? (array) $in['share_targets'] : array();
		$out['share_targets'] = array_values( array_intersect( array_keys( AXCFS_Platforms::share() ), $targets ) );

		$out['x_via'] = isset( $in['x_via'] ) ? preg_replace( '/[^A-Za-z0-9_]/', '', (string) $in['x_via'] ) : '';
		// The look is set on the Design page, so keep it when the settings form doesn't send it.
		$now          = self::get();
		$out['theme'] = isset( $in['theme'] ) ? self::pick( $in, 'theme', array_keys( AXCFS_Themes::presets() ), 'navy' ) : $now['theme'];
		$out['size']  = isset( $in['size'] ) ? self::pick( $in, 'size', array( 's', 'm', 'l' ), 'm' ) : $now['size'];
		foreach ( array( 'color_primary', 'color_accent' ) as $c ) {
			if ( ! isset( $in[ $c ] ) ) {
				$out[ $c ] = $now[ $c ];
				continue;
			}
			$hex       = sanitize_hex_color( AXCFS_Style::color( $in[ $c ] ) );
			$out[ $c ] = $hex ? $hex : $d[ $c ];
		}

		$base              = isset( $in['share_base'] ) ? sanitize_title( $in['share_base'] ) : '';
		$out['share_base'] = $base ? $base : 'share';

		return apply_filters( 'axcfs_sanitize_settings', $out, $in );
	}

	private static function pick( $in, $key, $allowed, $fallback ) {
		return ( isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ) ? $in[ $key ] : $fallback;
	}

	/** Keep only valid CSS class names, comma separated. */
	private static function clean_classes( $raw ) {
		$parts = preg_split( '/[\s,]+/', (string) $raw );
		$parts = array_filter( array_map( 'sanitize_html_class', array_map( 'trim', $parts ) ) );
		return implode( ', ', array_unique( $parts ) );
	}

	/**
	 * First activation on a site that ran Social Connection: carry its settings over
	 * so the site looks the same. Its share links keep working too (same keys, same route).
	 */
	public static function maybe_import_legacy() {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}
		$old = get_option( 'socn_settings', false );
		if ( ! is_array( $old ) ) {
			return;
		}
		$new = self::defaults();
		foreach ( (array) ( isset( $old['profiles'] ) ? $old['profiles'] : array() ) as $key => $p ) {
			if ( isset( $new['profiles'][ $key ] ) && is_array( $p ) ) {
				$new['profiles'][ $key ] = array(
					'url'   => isset( $p['url'] ) ? $p['url'] : '',
					'label' => isset( $p['label'] ) ? $p['label'] : '',
				);
			}
		}
		foreach ( array( 'rail_enabled', 'rail_top', 'rail_breakpoint', 'rail_exclude_ids', 'tables_enabled', 'chart_classes', 'exclude_classes', 'x_via', 'utm_enabled', 'schema_enabled', 'share_base', 'color_primary', 'color_accent' ) as $k ) {
			if ( isset( $old[ $k ] ) ) {
				$new[ $k ] = $old[ $k ];
			}
		}
		if ( ! empty( $old['share_targets'] ) ) {
			$new['share_targets'] = array_values( array_unique( array_merge( (array) $old['share_targets'], array( 'native' ) ) ) );
		}
		$is_default   = ( '#03002e' === strtolower( $new['color_primary'] ) && '#1fb6ff' === strtolower( $new['color_accent'] ) );
		$new['theme'] = $is_default ? 'navy' : 'custom';

		// Keep the site looking exactly as it did: Social Connection had no inline buttons or footer row.
		$new['inline_position'] = 'none';
		$new['footer_enabled']  = 0;

		add_option( self::OPTION, self::sanitize( $new ) );
		update_option( 'axcfs_imported_legacy', 1, false );
	}
}
