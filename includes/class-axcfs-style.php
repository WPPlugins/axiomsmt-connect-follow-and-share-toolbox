<?php
/**
 * Design > Style: simple colors and layout for the floating bar, the follow logos,
 * the share logos, the footer row and the table icon.
 *
 * Everything here is stored in one option and printed as CSS custom properties
 * (--axcfs-*) plus a few layout classes, on top of the color theme. Empty colors
 * follow the theme.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Style {

	const OPTION = 'axcfs_style';

	private static $cache = null;

	public static function init() {
		add_action( 'admin_post_axcfs_style_save', array( __CLASS__, 'save' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                           */
	/* ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			// Floating bar.
			'bar_layout'    => 'vertical',
			'bar_edge'      => 'left',
			'bar_align'     => 'start',
			'bar_bg'        => '',
			'bar_border'    => '',
			'bar_accent'    => '',
			// Follow logos (in the bar).
			'follow_bg'     => '',
			'follow_fg'     => '',
			'follow_border' => '',
			// Share logos (inline, shortcode, block, footer row).
			'share_bg'      => '',
			'share_fg'      => '',
			'share_border'  => '',
			'share_hover'   => '',
			'share_layout'  => 'row',
			'share_align'   => 'left',
			'share_label'   => 'beside',
			// Footer row.
			'footer_align'  => 'center',
			'footer_bg'     => '',
			// Table and chart icon.
			'table_bg'      => '',
			'table_fg'      => '',
			'table_ring'    => '',
			'table_corner'  => 'right',
		);
	}

	/** Which fields are colors, and whether "none" (transparent) is allowed. */
	public static function color_fields() {
		return array(
			'bar_bg'        => false,
			'bar_border'    => true,
			'bar_accent'    => false,
			'follow_bg'     => true,
			'follow_fg'     => false,
			'follow_border' => true,
			'share_bg'      => true,
			'share_fg'      => false,
			'share_border'  => true,
			'share_hover'   => false,
			'footer_bg'     => true,
			'table_bg'      => false,
			'table_fg'      => false,
			'table_ring'    => true,
		);
	}

	/** Allowed values for the layout choices. */
	public static function choices() {
		return array(
			'bar_layout'   => array( 'vertical', 'horizontal' ),
			'bar_edge'     => array( 'left', 'right', 'top', 'bottom' ),
			'bar_align'    => array( 'start', 'center', 'end' ),
			'share_layout' => array( 'row', 'stack' ),
			'share_align'  => array( 'left', 'center', 'right' ),
			'share_label'  => array( 'beside', 'above', 'hidden' ),
			'footer_align' => array( 'left', 'center', 'right' ),
			'table_corner' => array( 'right', 'left' ),
		);
	}

	/** The sections of the Style tab, and the fields in each (for "Reset this section"). */
	public static function sections() {
		return array(
			'bar'    => array( 'bar_layout', 'bar_edge', 'bar_align', 'bar_bg', 'bar_border', 'bar_accent' ),
			'follow' => array( 'follow_bg', 'follow_fg', 'follow_border' ),
			'share'  => array( 'share_bg', 'share_fg', 'share_border', 'share_hover', 'share_layout', 'share_align', 'share_label' ),
			'footer' => array( 'footer_align', 'footer_bg' ),
			'table'  => array( 'table_bg', 'table_fg', 'table_ring', 'table_corner' ),
		);
	}

	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_replace( self::defaults(), is_array( $saved ) ? $saved : array() );
			// The bar's side lives in the main settings too (the phone drawer uses it).
			if ( empty( $saved['bar_edge'] ) && 'right' === AXCFS_Settings::get( 'rail_side' ) ) {
				self::$cache['bar_edge'] = 'right';
			}
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Read a color typed as #hex, hex without #, rgb(r, g, b) or "r, g, b".
	 *
	 * @param string $value      What was typed.
	 * @param bool   $allow_none Whether "transparent" / "none" is allowed.
	 * @return string #rrggbb, "transparent" or "" (follow the theme).
	 */
	public static function color( $value, $allow_none = false ) {
		$value = strtolower( trim( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( in_array( $value, array( 'transparent', 'none' ), true ) ) {
			return $allow_none ? 'transparent' : '';
		}
		if ( preg_match( '/^(?:rgba?\s*\()?\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*(?:[,\/]\s*[\d.]+%?\s*)?\)?$/', $value, $m ) ) {
			$hex = '#';
			for ( $i = 1; $i <= 3; $i++ ) {
				$hex .= str_pad( dechex( min( 255, (int) $m[ $i ] ) ), 2, '0', STR_PAD_LEFT );
			}
			return $hex;
		}
		return AXCFS_Themes::hex( $value, '' );
	}

	public static function sanitize( $in, $base = null ) {
		$in     = is_array( $in ) ? $in : array();
		$out    = is_array( $base ) ? $base : self::defaults();
		$colors = self::color_fields();
		foreach ( self::choices() as $key => $allowed ) {
			if ( isset( $in[ $key ] ) ) {
				$v           = sanitize_key( $in[ $key ] );
				$out[ $key ] = in_array( $v, $allowed, true ) ? $v : $allowed[0];
			}
		}
		foreach ( $colors as $key => $none ) {
			if ( isset( $in[ $key ] ) ) {
				$out[ $key ] = self::color( sanitize_text_field( $in[ $key ] ), $none );
			}
		}
		// Keep the edge in step with the layout.
		$vertical = 'vertical' === $out['bar_layout'];
		if ( $vertical && ! in_array( $out['bar_edge'], array( 'left', 'right' ), true ) ) {
			$out['bar_edge'] = 'left';
		} elseif ( ! $vertical && ! in_array( $out['bar_edge'], array( 'top', 'bottom' ), true ) ) {
			$out['bar_edge'] = 'bottom';
		}
		return array_intersect_key( $out, self::defaults() );
	}

	/** Which screen side the bar (and its phone drawer) uses. */
	public static function side( $s = null ) {
		$s = $s ? $s : self::get();
		if ( 'vertical' === $s['bar_layout'] ) {
			return 'right' === $s['bar_edge'] ? 'right' : 'left';
		}
		return 'end' === $s['bar_align'] ? 'right' : 'left';
	}

	/* ------------------------------------------------------------------ */
	/* Output                                                             */
	/* ------------------------------------------------------------------ */

	/** Extra classes for the floating bar's wrapper. */
	public static function rail_classes() {
		$s   = self::get();
		$cls = array();
		if ( 'horizontal' === $s['bar_layout'] ) {
			$cls[] = 'axcfs-layout-h';
			$cls[] = 'axcfs-edge-' . ( 'top' === $s['bar_edge'] ? 'top' : 'bottom' );
			$cls[] = 'axcfs-halign-' . $s['bar_align'];
		} else {
			$cls[] = 'axcfs-layout-v';
			$map   = array(
				'start'  => 'top',
				'center' => 'middle',
				'end'    => 'bottom',
			);
			$cls[] = 'axcfs-valign-' . $map[ $s['bar_align'] ];
		}
		return implode( ' ', (array) apply_filters( 'axcfs_rail_classes', $cls ) );
	}

	/** Extra classes for a row of share buttons. */
	public static function share_classes( $context ) {
		$s = self::get();
		if ( 'footer' === $context || 'mobilebar' === $context ) {
			return '';
		}
		$cls = array();
		if ( 'stack' === $s['share_layout'] ) {
			$cls[] = 'axcfs-share--stack';
		}
		if ( 'left' !== $s['share_align'] ) {
			$cls[] = 'axcfs-share--align-' . $s['share_align'];
		}
		if ( 'beside' !== $s['share_label'] ) {
			$cls[] = 'axcfs-share--label-' . $s['share_label'];
		}
		return implode( ' ', $cls );
	}

	public static function footer_class() {
		$a = self::get( 'footer_align' );
		return 'center' === $a ? '' : 'axcfs-footer-row--' . $a;
	}

	/**
	 * CSS custom properties for every color that is set.
	 *
	 * @param array|null $s Settings (defaults to the saved ones).
	 * @return array Property => value.
	 */
	public static function vars( $s = null ) {
		$s = $s ? $s : self::get();
		$v = array();

		if ( $s['bar_bg'] ) {
			$on                  = AXCFS_Themes::best_on( $s['bar_bg'] );
			$v['--axcfs-bar']    = $s['bar_bg'];
			$v['--axcfs-chip']   = $s['bar_bg'];
			$v['--axcfs-text']   = $on;
			$v['--axcfs-icon']   = $on;
			$v['--axcfs-chip-fg'] = $on;
			$v['--axcfs-raise']  = AXCFS_Themes::mix( $s['bar_bg'], $on, 0.14 );
			$v['--axcfs-line']   = AXCFS_Themes::mix( $s['bar_bg'], $on, 0.24 );
			$v['--axcfs-muted']  = AXCFS_Themes::mix( $s['bar_bg'], $on, 0.62 );
		}
		if ( $s['bar_border'] ) {
			$v['--axcfs-bar-border'] = $s['bar_border'];
		}
		if ( $s['bar_accent'] ) {
			$v['--axcfs-accent']    = $s['bar_accent'];
			$v['--axcfs-on-accent'] = AXCFS_Themes::best_on( $s['bar_accent'] );
		}

		if ( $s['follow_bg'] ) {
			$v['--axcfs-fl-bg'] = $s['follow_bg'];
			if ( ! $s['follow_fg'] && 'transparent' !== $s['follow_bg'] ) {
				$v['--axcfs-fl-fg'] = AXCFS_Themes::best_on( $s['follow_bg'] );
			}
		}
		if ( $s['follow_fg'] ) {
			$v['--axcfs-fl-fg'] = $s['follow_fg'];
		}
		if ( $s['follow_border'] ) {
			$v['--axcfs-fl-border'] = $s['follow_border'];
			$v['--axcfs-fl-bw']     = '2px';
		}

		if ( $s['share_bg'] ) {
			$v['--axcfs-sh-bg'] = $s['share_bg'];
			if ( ! $s['share_fg'] ) {
				$v['--axcfs-sh-fg'] = 'transparent' === $s['share_bg'] ? 'var(--axcfs-btn)' : AXCFS_Themes::best_on( $s['share_bg'] );
			}
		}
		if ( $s['share_fg'] ) {
			$v['--axcfs-sh-fg'] = $s['share_fg'];
		}
		if ( $s['share_border'] ) {
			$v['--axcfs-sh-border'] = $s['share_border'];
			$v['--axcfs-sh-bw']     = '2px';
		}
		if ( $s['share_hover'] ) {
			$v['--axcfs-sh-hover']    = $s['share_hover'];
			$v['--axcfs-sh-hover-fg'] = AXCFS_Themes::best_on( $s['share_hover'] );
		}

		if ( $s['footer_bg'] ) {
			$v['--axcfs-fr-bg'] = $s['footer_bg'];
		}

		if ( $s['table_bg'] ) {
			$v['--axcfs-tshare'] = $s['table_bg'];
			if ( ! $s['table_fg'] ) {
				$v['--axcfs-tshare-fg'] = AXCFS_Themes::best_on( $s['table_bg'] );
			}
		}
		if ( $s['table_fg'] ) {
			$v['--axcfs-tshare-fg'] = $s['table_fg'];
		}
		if ( $s['table_ring'] ) {
			$v['--axcfs-ts-ring'] = $s['table_ring'];
		}
		return (array) apply_filters( 'axcfs_style_vars', $v, $s );
	}

	/** The Style CSS: one rule of custom properties. */
	public static function css( $scope = ':root' ) {
		$vars = self::vars();
		if ( ! $vars ) {
			return '';
		}
		$out = '';
		foreach ( $vars as $prop => $value ) {
			$out .= $prop . ':' . $value . ';';
		}
		return $scope . '{' . $out . '}';
	}

	/* ------------------------------------------------------------------ */
	/* Saving                                                             */
	/* ------------------------------------------------------------------ */

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'axiomsmt-connect-follow-and-share-toolbox' ) );
		}
		check_admin_referer( 'axcfs_style_save' );

		$fields = array_merge( array_keys( self::defaults() ), array( 'theme', 'color_primary', 'color_accent', 'size' ) );
		$in     = array();
		foreach ( $fields as $key ) {
			if ( isset( $_POST['axcfs_style'][ $key ] ) && is_string( $_POST['axcfs_style'][ $key ] ) ) {
				$in[ $key ] = sanitize_text_field( wp_unslash( $_POST['axcfs_style'][ $key ] ) );
			}
		}
		$reset = isset( $_POST['reset_section'] ) ? sanitize_key( wp_unslash( $_POST['reset_section'] ) ) : '';
		$all   = ! empty( $_POST['reset_all'] );

		$style = self::sanitize( $in, self::get() );
		$msg   = 'saved';
		if ( $all ) {
			$style = self::defaults();
			$msg   = 'reset';
		} elseif ( $reset && isset( self::sections()[ $reset ] ) ) {
			foreach ( self::sections()[ $reset ] as $key ) {
				$style[ $key ] = self::defaults()[ $key ];
			}
			$msg = 'reset';
		}
		update_option( self::OPTION, $style, true );
		self::flush();

		// Theme, colors and size are stored with the main settings.
		$main = AXCFS_Settings::get();
		foreach ( array( 'theme', 'color_primary', 'color_accent', 'size' ) as $key ) {
			if ( isset( $in[ $key ] ) ) {
				$main[ $key ] = $in[ $key ];
			}
		}
		$main['rail_side'] = self::side( $style );
		update_option( AXCFS_Settings::OPTION, $main );
		AXCFS_Settings::flush_cache();

		$url = add_query_arg(
			array(
				'page' => AXCFS_AxioStyle::PAGE,
				'tab'  => 'style',
				'axs'  => $msg,
			),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $url . ( $reset ? '#sec-' . $reset : '' ) );
		exit;
	}
}
