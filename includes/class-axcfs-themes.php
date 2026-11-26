<?php
/**
 * Color themes: each theme is a set of CSS custom properties used by every placement.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Themes {

	/** Theme names for the settings screen. */
	public static function presets() {
		return apply_filters(
			'axcfs_theme_presets',
			array(
				'navy'     => __( 'Navy', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'brand'    => __( 'Brand colors', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'light'    => __( 'Light', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'dark'     => __( 'Dark', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'graphite' => __( 'Graphite', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'match'    => __( 'Match my theme', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'custom'   => __( 'Custom colors', 'axiomsmt-connect-follow-and-share-toolbox' ),
			)
		);
	}

	/** Token values for every theme (used by the live preview too). */
	public static function all_tokens() {
		$out = array();
		foreach ( array_keys( self::presets() ) as $key ) {
			$out[ $key ] = self::tokens( $key );
		}
		return $out;
	}

	public static function tokens( $theme ) {
		$fixed = array(
			'navy'     => array(
				'bar'        => '#03002e',
				'bar_border' => 'transparent',
				'text'       => '#ffffff',
				'icon'       => '#ffffff',
				'raise'      => '#15136a',
				'line'       => '#2a2878',
				'muted'      => '#9db0e0',
				'accent'     => '#1fb6ff',
				'on_accent'  => '#03002e',
				'btn'        => '#03002e',
				'btn_fg'     => '#ffffff',
				'btn_border' => 'transparent',
				'chip'       => '#03002e',
				'chip_fg'    => '#ffffff',
				'tshare'     => '#03002e',
				'tshare_fg'  => '#1fb6ff',
			),
			'brand'    => array(
				'bar'        => '#ffffff',
				'bar_border' => '#d5dceb',
				'text'       => '#1f2a44',
				'icon'       => '#1f2a44',
				'raise'      => '#eef2f8',
				'line'       => '#e3e8f2',
				'muted'      => '#5b6785',
				'accent'     => '#03002e',
				'on_accent'  => '#ffffff',
				'btn'        => '#374151',
				'btn_fg'     => '#ffffff',
				'btn_border' => 'transparent',
				'chip'       => '#ffffff',
				'chip_fg'    => '#1f2a44',
				'tshare'     => '#03002e',
				'tshare_fg'  => '#ffffff',
			),
			'light'    => array(
				'bar'        => '#ffffff',
				'bar_border' => '#d5dceb',
				'text'       => '#1f2a44',
				'icon'       => '#1f2a44',
				'raise'      => '#eef2f8',
				'line'       => '#e3e8f2',
				'muted'      => '#5b6785',
				'accent'     => '#03002e',
				'on_accent'  => '#ffffff',
				'btn'        => '#f1f4f9',
				'btn_fg'     => '#1f2a44',
				'btn_border' => '#d5dceb',
				'chip'       => '#ffffff',
				'chip_fg'    => '#1f2a44',
				'tshare'     => '#ffffff',
				'tshare_fg'  => '#03002e',
			),
			'dark'     => array(
				'bar'        => '#15171c',
				'bar_border' => 'transparent',
				'text'       => '#ffffff',
				'icon'       => '#ffffff',
				'raise'      => '#2b2f38',
				'line'       => '#353a45',
				'muted'      => '#a3a9b6',
				'accent'     => '#ffffff',
				'on_accent'  => '#15171c',
				'btn'        => '#15171c',
				'btn_fg'     => '#ffffff',
				'btn_border' => 'transparent',
				'chip'       => '#15171c',
				'chip_fg'    => '#ffffff',
				'tshare'     => '#15171c',
				'tshare_fg'  => '#ffffff',
			),
			'graphite' => array(
				'bar'        => '#4b5563',
				'bar_border' => 'transparent',
				'text'       => '#ffffff',
				'icon'       => '#ffffff',
				'raise'      => '#5d6776',
				'line'       => '#6b7480',
				'muted'      => '#d1d5db',
				'accent'     => '#e5e7eb',
				'on_accent'  => '#1f2937',
				'btn'        => '#4b5563',
				'btn_fg'     => '#ffffff',
				'btn_border' => 'transparent',
				'chip'       => '#4b5563',
				'chip_fg'    => '#ffffff',
				'tshare'     => '#4b5563',
				'tshare_fg'  => '#ffffff',
			),
		);
		if ( isset( $fixed[ $theme ] ) ) {
			return $fixed[ $theme ];
		}
		if ( 'match' === $theme ) {
			list( $primary, $accent ) = self::theme_palette();
			return self::from_colors( $primary, $accent );
		}
		$custom = apply_filters( 'axcfs_theme_tokens', null, $theme );
		if ( is_array( $custom ) ) {
			return $custom;
		}
		return self::from_colors( AXCFS_Settings::get( 'color_primary' ), AXCFS_Settings::get( 'color_accent' ) );
	}

	/** Build a full token set from a main color and an accent color. */
	public static function from_colors( $primary, $accent ) {
		$primary = self::hex( $primary, '#03002e' );
		$accent  = self::hex( $accent, '#1fb6ff' );
		$on      = self::best_on( $primary );
		$tshare  = self::contrast( $accent, $primary ) >= 3 ? $accent : $on;
		return array(
			'bar'        => $primary,
			'bar_border' => self::contrast( $primary, '#ffffff' ) < 1.3 ? '#d5dceb' : 'transparent',
			'text'       => $on,
			'icon'       => $on,
			'raise'      => self::mix( $primary, $on, 0.14 ),
			'line'       => self::mix( $primary, $on, 0.24 ),
			'muted'      => self::mix( $primary, $on, 0.62 ),
			'accent'     => $accent,
			'on_accent'  => self::best_on( $accent ),
			'btn'        => $primary,
			'btn_fg'     => $on,
			'btn_border' => self::contrast( $primary, '#ffffff' ) < 1.3 ? '#d5dceb' : 'transparent',
			'chip'       => $primary,
			'chip_fg'    => $on,
			'tshare'     => $primary,
			'tshare_fg'  => $tshare,
		);
	}

	/** Main and accent colors from a block theme's palette, if it has one. */
	public static function theme_palette() {
		$primary = '';
		$accent  = '';
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
			if ( is_array( $palette ) && $palette ) {
				$by_slug = array();
				foreach ( $palette as $c ) {
					if ( ! empty( $c['slug'] ) && ! empty( $c['color'] ) && self::hex( $c['color'], '' ) ) {
						$by_slug[ $c['slug'] ] = self::hex( $c['color'], '' );
					}
				}
				foreach ( array( 'primary', 'contrast', 'foreground', 'accent', 'accent-1' ) as $slug ) {
					if ( isset( $by_slug[ $slug ] ) ) {
						$primary = $by_slug[ $slug ];
						break;
					}
				}
				foreach ( array( 'secondary', 'accent', 'accent-1', 'accent-2', 'tertiary' ) as $slug ) {
					if ( isset( $by_slug[ $slug ] ) && $by_slug[ $slug ] !== $primary ) {
						$accent = $by_slug[ $slug ];
						break;
					}
				}
				if ( ! $primary && $by_slug ) {
					$primary = reset( $by_slug );
				}
			}
		}
		$primary = $primary ? $primary : '#03002e';
		$accent  = $accent ? $accent : self::mix( $primary, '#ffffff', 0.55 );
		return array( $primary, $accent );
	}

	/** CSS custom properties for the active theme. */
	public static function css() {
		$s     = AXCFS_Settings::get();
		$t     = self::tokens( $s['theme'] );
		$sizes = array(
			's' => array( 36, 32 ),
			'm' => array( 44, 40 ),
			'l' => array( 52, 48 ),
		);
		$size  = isset( $sizes[ $s['size'] ] ) ? $sizes[ $s['size'] ] : $sizes['m'];
		$vars  = '';
		foreach ( $t as $k => $v ) {
			$vars .= '--axcfs-' . str_replace( '_', '-', $k ) . ':' . $v . ';';
		}
		$vars .= '--axcfs-rail-size:' . $size[0] . 'px;--axcfs-btn-size:' . $size[1] . 'px;--axcfs-top:' . (int) $s['rail_top'] . 'px;';
		return ':root{' . $vars . '}' . self::brand_css();
	}

	/** Per-platform colors, used by the Brand colors theme. */
	public static function brand_css() {
		$css  = '';
		$seen = array();
		foreach ( array( AXCFS_Platforms::follow(), AXCFS_Platforms::share() ) as $list ) {
			foreach ( $list as $key => $p ) {
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				$css         .= '.axcfs-theme-brand .axcfs-p-' . sanitize_html_class( $key ) . '{--axcfs-item:' . self::hex( $p['color'], '#374151' ) . ';--axcfs-item-fg:' . self::hex( $p['fg'], '#ffffff' ) . '}';
			}
		}
		return $css;
	}

	/* ---------------- color helpers ---------------- */

	public static function hex( $hex, $fallback ) {
		$hex = ltrim( trim( (string) $hex ), '#' );
		if ( preg_match( '/^[0-9a-f]{3}$/i', $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return preg_match( '/^[0-9a-f]{6}$/i', $hex ) ? '#' . strtolower( $hex ) : $fallback;
	}

	private static function rgb( $hex ) {
		$hex = ltrim( self::hex( $hex, '#000000' ), '#' );
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	public static function mix( $a, $b, $t ) {
		$x = self::rgb( $a );
		$y = self::rgb( $b );
		$o = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$o .= str_pad( dechex( (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ) ), 2, '0', STR_PAD_LEFT );
		}
		return $o;
	}

	private static function luminance( $hex ) {
		$c = array_map(
			function ( $v ) {
				$v /= 255;
				return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			},
			self::rgb( $hex )
		);
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	public static function contrast( $a, $b ) {
		$l1 = self::luminance( $a );
		$l2 = self::luminance( $b );
		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}

	/** White or near-black, whichever reads better on this color. */
	public static function best_on( $hex ) {
		return self::contrast( $hex, '#ffffff' ) >= self::contrast( $hex, '#111827' ) ? '#ffffff' : '#111827';
	}
}
