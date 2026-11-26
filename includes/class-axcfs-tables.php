<?php
/**
 * Finds every table and chart in post content (after shortcodes run), gives
 * each one a stable key, a title and a share link, and remembers them so
 * old share links keep working after the article is edited.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Tables {

	const MAX_STORED = 300;

	public static function init() {
		// Priority 99: after blocks, wpautop (10) and shortcodes (11).
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 99 );
	}

	public static function filter_content( $html ) {
		// Skip excerpts and anything rendered inside <head> (SEO plugins build descriptions this way).
		if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'wp_trim_excerpt' ) || doing_action( 'wp_head' ) ) {
			return $html;
		}
		if ( ! AXCFS_Context::tables_active() || false === stripos( $html, '<' ) ) {
			return $html;
		}
		$post_id = (int) get_the_ID();
		$result  = self::annotate( $html, $post_id );

		if ( $post_id && ( $result['found'] || get_post_meta( $post_id, '_axcfs_current', true ) ) && self::should_register( $post_id ) ) {
			self::register( $post_id, $result['found'] );
		}
		return $result['html'];
	}

	private static function should_register( $post_id ) {
		if ( is_preview() || ! is_singular() || ! in_the_loop() || (int) get_queried_object_id() !== $post_id ) {
			return false;
		}
		return AXCFS_Share_Links::is_public_post( $post_id );
	}

	/**
	 * Add data-axcfs-* attributes to tables and chart containers.
	 *
	 * @return array{html:string,found:array}
	 */
	public static function annotate( $html, $post_id = 0, $post_title = null ) {
		$found = array();

		$chart_classes   = self::class_list( AXCFS_Settings::get( 'chart_classes' ) );
		$exclude_classes = array_merge(
			array( 'axcfs-no-share', 'socn-no-share', 'shop_table', 'variations', 'wp-calendar-table', 'woocommerce-product-attributes', 'woocommerce-table' ),
			self::class_list( AXCFS_Settings::get( 'exclude_classes' ) )
		);

		// Headings, so a table can borrow the nearest heading above it as its title.
		$headings = array();
		if ( preg_match_all( '/<h([2-4])\b[^>]*>(.*?)<\/h\1>/is', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[2] as $i => $text ) {
				$headings[] = array( $m[0][ $i ][1], self::clean_text( $text[0] ) );
			}
		}

		// Closing </table> offsets, to skip tables nested inside tables.
		$closes = array();
		if ( preg_match_all( '/<\/table\s*>/i', $html, $cm, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $cm[0] as $c ) {
				$closes[] = $c[1];
			}
		}

		$opens        = 0;
		$seen_sig     = array();
		$seen_title   = array();
		$used_heading = array();
		$count        = array(
			'table' => 0,
			'chart' => 0,
		);
		if ( null === $post_title ) {
			$post_title = $post_id ? get_the_title( $post_id ) : '';
		}
		$post_title = self::clean_text( $post_title );

		$callback = function ( $match ) use ( $html, $post_id, $post_title, $chart_classes, $exclude_classes, $headings, $closes, &$opens, &$seen_sig, &$seen_title, &$used_heading, &$count, &$found ) {
			$full   = $match[0][0];
			$offset = $match[0][1];
			$tag    = strtolower( $match[1][0] );
			$attrs  = isset( $match[2][0] ) ? $match[2][0] : '';

			$is_table = ( 'table' === $tag );
			if ( $is_table ) {
				$closed_before = 0;
				foreach ( $closes as $c ) {
					if ( $c < $offset ) {
						++$closed_before;
					}
				}
				$depth = $opens - $closed_before;
				++$opens;
				if ( $depth > 0 ) {
					return $full; // Nested table.
				}
			}

			$classes   = self::class_list( self::attr( $attrs, 'class' ) );
			$share_att = self::attr2( $attrs, 'share' );
			$is_chart  = ! $is_table && ( null !== $share_att || array_intersect( $chart_classes, $classes ) );

			if ( ! $is_table && ! $is_chart ) {
				return $full;
			}
			if ( array_intersect( $exclude_classes, $classes ) || in_array( strtolower( (string) $share_att ), array( 'false', 'off', 'no', '0' ), true ) || 'presentation' === strtolower( (string) self::attr( $attrs, 'role' ) ) ) {
				return $full;
			}
			if ( false !== stripos( $attrs, 'data-axcfs-key' ) ) {
				return $full; // Already done (content filtered twice).
			}

			$kind = $is_table ? 'table' : 'chart';
			++$count[ $kind ];

			// Stable key.
			$custom_id = self::attr2( $attrs, 'id' );
			$id_attr   = self::attr( $attrs, 'id' );
			if ( $custom_id ) {
				$sig = 'id:' . $custom_id;
			} elseif ( $id_attr ) {
				$sig = 'id:' . $id_attr;
			} elseif ( $is_table ) {
				$sig = 'th:' . self::header_signature( substr( $html, $offset, 6000 ) );
			} else {
				$sig = 'el:' . $tag . '|' . implode( ' ', $classes );
			}
			$seen_sig[ $sig ] = isset( $seen_sig[ $sig ] ) ? $seen_sig[ $sig ] + 1 : 1;
			$key              = substr( md5( $sig . '#' . $seen_sig[ $sig ] ), 0, 8 );

			// Title.
			$own_title = self::attr2( $attrs, 'title' );
			$title     = self::clean_text( (string) $own_title );
			if ( '' === $title && $is_table && preg_match( '/^<table\b[^>]*>\s*<caption\b[^>]*>(.*?)<\/caption>/is', substr( $html, $offset, 2000 ), $cap ) ) {
				$title = self::clean_text( $cap[1] );
			}
			if ( '' === $title ) {
				// Nearest heading above, unless an earlier table already used it.
				$near = null;
				foreach ( $headings as $h ) {
					if ( $h[0] < $offset ) {
						$near = $h;
					}
				}
				if ( $near && ! isset( $used_heading[ $near[0] ] ) && '' !== $near[1] ) {
					$title                    = $near[1];
					$used_heading[ $near[0] ] = true;
				}
			}
			if ( '' === $title ) {
				/* translators: 1: article title, 2: table/chart number */
				$title = $is_table ? sprintf( __( '%1$s – Table %2$d', 'axiomsmt-connect-follow-and-share-toolbox' ), $post_title, $count[ $kind ] ) : sprintf( __( '%1$s – Chart %2$d', 'axiomsmt-connect-follow-and-share-toolbox' ), $post_title, $count[ $kind ] );
				$title = trim( $title, ' –' );
			}
			$seen_title[ $title ] = isset( $seen_title[ $title ] ) ? $seen_title[ $title ] + 1 : 1;
			if ( $seen_title[ $title ] > 1 ) {
				$title .= ' (' . $seen_title[ $title ] . ')';
			}
			$title = apply_filters( 'axcfs_table_title', mb_substr( $title, 0, 110 ), $key, $post_id );

			$anchor = $id_attr ? $id_attr : 'axcfs-' . $key;

			$add = ' data-axcfs-key="' . esc_attr( $key ) . '" data-axcfs-kind="' . esc_attr( $kind ) . '"';
			if ( null === $own_title ) {
				$add .= ' data-axcfs-title="' . esc_attr( $title ) . '"';
			}
			if ( ! $id_attr ) {
				$add .= ' id="' . esc_attr( $anchor ) . '"';
			}
			if ( $post_id && AXCFS_Share_Links::is_public_post( $post_id ) ) {
				$add .= ' data-axcfs-share-url="' . esc_url( AXCFS_Share_Links::url( $post_id, $key, $title ) ) . '"';
			}

			$found[ $key ] = array(
				't' => $title,
				'a' => $anchor,
				'k' => $kind,
			);

			// Insert before the closing ">" (or "/>").
			if ( '/>' === substr( $full, -2 ) ) {
				return substr( $full, 0, -2 ) . $add . ' />';
			}
			return substr( $full, 0, -1 ) . $add . '>';
		};

		$out = preg_replace_callback( '/<([a-zA-Z][a-zA-Z0-9-]*)(\s[^<>]*)?>/', $callback, $html, -1, $n, PREG_OFFSET_CAPTURE );

		return array(
			'html'  => null === $out ? $html : $out,
			'found' => $found,
		);
	}

	/** Remember keys for this post. Old keys are kept so old links never break. */
	private static function register( $post_id, $found ) {
		$current_keys = array_map( 'strval', array_keys( $found ) );
		if ( get_post_meta( $post_id, '_axcfs_current', true ) !== $current_keys ) {
			update_post_meta( $post_id, '_axcfs_current', $current_keys );
		}

		$stored = get_post_meta( $post_id, AXCFS_META_KEY, true );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = $stored;
		$now    = time();
		foreach ( $found as $key => $info ) {
			$info['u']      = isset( $stored[ $key ]['u'] ) && self::same( $stored[ $key ], $info ) ? $stored[ $key ]['u'] : $now;
			$merged[ $key ] = $info;
		}
		if ( $merged === $stored ) {
			return;
		}
		if ( count( $merged ) > self::MAX_STORED ) {
			uasort(
				$merged,
				function ( $a, $b ) {
					return ( isset( $b['u'] ) ? $b['u'] : 0 ) - ( isset( $a['u'] ) ? $a['u'] : 0 );
				}
			);
			$merged = array_slice( $merged, 0, self::MAX_STORED, true );
		}
		update_post_meta( $post_id, AXCFS_META_KEY, $merged );
	}

	private static function same( $a, $b ) {
		return $a['t'] === $b['t'] && $a['a'] === $b['a'] && $a['k'] === $b['k'];
	}

	/** Text of the first row (the header row), used to identify a table. */
	private static function header_signature( $chunk ) {
		$end = stripos( $chunk, '</table' );
		if ( false !== $end ) {
			$chunk = substr( $chunk, 0, $end );
		}
		if ( preg_match( '/<tr\b[^>]*>(.*?)<\/tr>/is', $chunk, $row ) ) {
			return strtolower( self::clean_text( $row[1] ) );
		}
		return '';
	}

	public static function clean_text( $html ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	private static function attr( $attrs, $name ) {
		$pattern = '/(?:^|\s)' . preg_quote( $name, '/' ) . '(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?(?=\s|$|\/)/i';
		if ( preg_match( $pattern, $attrs, $m ) ) {
			foreach ( array( 1, 2, 3 ) as $i ) {
				if ( isset( $m[ $i ] ) && '' !== $m[ $i ] ) {
					return html_entity_decode( $m[ $i ], ENT_QUOTES, 'UTF-8' );
				}
			}
			return '';
		}
		return null;
	}

	/** data-axcfs-* attribute, falling back to the older data-socn-* name. */
	private static function attr2( $attrs, $name ) {
		$v = self::attr( $attrs, 'data-axcfs-' . $name );
		return null !== $v ? $v : self::attr( $attrs, 'data-socn-' . $name );
	}

	private static function class_list( $raw ) {
		if ( ! $raw ) {
			return array();
		}
		return array_values( array_filter( preg_split( '/[\s,]+/', trim( (string) $raw ) ) ) );
	}
}
