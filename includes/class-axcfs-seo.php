<?php
/**
 * SEO: table structured data (merged into Yoast's graph when Yoast is active)
 * and basic preview-card tags when no SEO plugin is installed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_SEO {

	public static function init() {
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'yoast_graph' ), 20, 2 );
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'rank_math_graph' ), 99, 2 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	public static function seo_plugin_active() {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	}

	/** Tables currently in this post (from the last time it was viewed). */
	private static function current_tables( $post_id ) {
		$all     = get_post_meta( $post_id, AXCFS_META_KEY, true );
		$current = get_post_meta( $post_id, '_axcfs_current', true );
		if ( ! is_array( $all ) || ! is_array( $current ) ) {
			return array();
		}
		return array_intersect_key( $all, array_flip( $current ) );
	}

	/** Dataset nodes: names and links only, never table data. */
	private static function dataset_nodes( $post_id, $page_id = '', $creator = null ) {
		if ( ! AXCFS_Settings::get( 'schema_enabled' ) || ! AXCFS_Settings::get( 'tables_enabled' ) || ! AXCFS_Share_Links::is_public_post( $post_id ) ) {
			return array();
		}
		$permalink  = get_permalink( $post_id );
		$post_title = AXCFS_Tables::clean_text( get_the_title( $post_id ) );
		$site       = get_bloginfo( 'name' );
		$nodes      = array();

		foreach ( self::current_tables( $post_id ) as $key => $t ) {
			$node = array(
				'@type'               => 'Dataset',
				'@id'                 => $permalink . '#axcfs-dataset-' . $key,
				'name'                => $t['t'],
				/* translators: 1: table title, 2: article title, 3: site name */
				'description'         => sprintf( __( '%1$s, from the article "%2$s" on %3$s.', 'axiomsmt-connect-follow-and-share-toolbox' ), $t['t'], $post_title, $site ),
				'url'                 => $permalink . '#' . rawurlencode( $t['a'] ),
				'isAccessibleForFree' => true,
				'dateModified'        => get_post_modified_time( 'c', true, $post_id ),
			);
			if ( $page_id ) {
				$node['isPartOf'] = array( '@id' => $page_id );
			}
			$node['creator'] = $creator ? $creator : array(
				'@type' => 'Organization',
				'name'  => $site,
				'url'   => home_url( '/' ),
			);
			$nodes[]         = apply_filters( 'axcfs_dataset_node', $node, $post_id, $key );
		}
		return $nodes;
	}

	/** Yoast: add tables to the existing graph so it stays one connected picture. */
	public static function yoast_graph( $graph, $context = null ) {
		if ( ! is_singular() || ! is_array( $graph ) ) {
			return $graph;
		}
		$post_id = (int) get_queried_object_id();
		$page_id = ( is_object( $context ) && ! empty( $context->main_schema_id ) ) ? $context->main_schema_id : '';
		$creator = ( is_object( $context ) && ! empty( $context->site_represents_reference ) ) ? $context->site_represents_reference : null;
		foreach ( self::dataset_nodes( $post_id, $page_id, $creator ) as $node ) {
			$graph[] = $node;
		}
		return $graph;
	}

	/** Manual excerpt, or the first paragraph: never table contents. */
	private static function plain_description( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		if ( has_excerpt( $post ) ) {
			return AXCFS_Tables::clean_text( $post->post_excerpt );
		}
		if ( preg_match( '/<p\b[^>]*>(.*?)<\/p>/is', strip_shortcodes( $post->post_content ), $m ) ) {
			return AXCFS_Tables::clean_text( $m[1] );
		}
		return '';
	}

	/** Rank Math: add the table nodes to its structured data. */
	public static function rank_math_graph( $data, $jsonld = null ) {
		if ( ! is_singular() || ! is_array( $data ) ) {
			return $data;
		}
		$post_id = (int) get_queried_object_id();
		foreach ( self::dataset_nodes( $post_id, get_permalink( $post_id ) . '#webpage' ) as $i => $node ) {
			$data[ 'axcfsDataset' . $i ] = $node;
		}
		return $data;
	}

	public static function head() {
		if ( ! is_singular() || ! AXCFS_Context::is_front_request() ) {
			return;
		}
		$post_id = (int) get_queried_object_id();

		// Without Yoast: our own small structured-data block for tables.
		if ( ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) ) {
			$nodes = self::dataset_nodes( $post_id );
			if ( $nodes ) {
				$data = array(
					'@context' => 'https://schema.org',
					'@graph'   => $nodes,
				);
				// Structured data (JSON-LD), printed with WordPress's own script tag helper.
				wp_print_inline_script_tag(
					wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ),
					array(
						'type'  => 'application/ld+json',
						'class' => 'axcfs-schema',
					)
				);
			}
		}

		// Without any SEO plugin: basic preview card tags so shares look right.
		if ( ! self::seo_plugin_active() && apply_filters( 'axcfs_output_og_tags', true ) ) {
			$title = AXCFS_Tables::clean_text( get_the_title( $post_id ) );
			$desc  = self::plain_description( $post_id );
			$img   = AXCFS_Share_Links::card_image( $post_id );
			$via   = AXCFS_Settings::get( 'x_via' );
			printf( "<meta property=\"og:type\" content=\"article\">\n<meta property=\"og:site_name\" content=\"%s\">\n<meta property=\"og:title\" content=\"%s\">\n<meta property=\"og:url\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ), esc_attr( $title ), esc_url( get_permalink( $post_id ) ) );
			if ( $desc ) {
				printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( mb_substr( $desc, 0, 200 ) ) );
			}
			if ( $img ) {
				printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $img['url'] ) );
			}
			printf( "<meta name=\"twitter:card\" content=\"%s\">\n", $img ? 'summary_large_image' : 'summary' );
			if ( $via ) {
				printf( "<meta name=\"twitter:site\" content=\"@%s\">\n", esc_attr( $via ) );
			}
		}
	}
}
