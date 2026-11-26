<?php
/**
 * Table share links: /share/{post}/{key}/{slug}/
 *
 * Social preview bots (Facebook, X, Bluesky, Discord ...) get a tiny page with
 * the table's own preview card. Search engines get a 301 to the article, so
 * any link equity flows to the real page. People get a 302 straight to the
 * table on the article.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Share_Links {

	const SOCIAL_BOTS = '/facebookexternalhit|facebookcatalog|facebot|meta-externalagent|twitterbot|bluesky|cardyb|discordbot|linkedinbot|slackbot|telegrambot|whatsapp|redditbot|pinterest|embedly|iframely|skypeuripreview|vkshare|mastodon|snapchat|tumblr|bitlybot|google-inspectiontool\/.*preview/i';
	const SEARCH_BOTS = '/googlebot|bingbot|duckduckbot|yandex|baiduspider|applebot|petalbot|seznambot/i';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 1 );
	}

	public static function base() {
		$base = AXCFS_Settings::get( 'share_base' );
		return $base ? $base : 'share';
	}

	public static function add_rewrite() {
		add_rewrite_rule(
			'^' . preg_quote( self::base(), '#' ) . '/([0-9]+)/([a-f0-9]{8})(?:/[^/]*)?/?$',
			'index.php?axcfs_post=$matches[1]&axcfs_key=$matches[2]',
			'top'
		);
	}

	public static function query_vars( $vars ) {
		$vars[] = 'axcfs_post';
		$vars[] = 'axcfs_key';
		return $vars;
	}

	public static function is_public_post( $post_id ) {
		$post = get_post( $post_id );
		return $post && 'publish' === $post->post_status && '' === $post->post_password && is_post_type_viewable( $post->post_type );
	}

	public static function url( $post_id, $key, $title = '' ) {
		$slug = sanitize_title( mb_substr( (string) $title, 0, 70 ) );
		$path = self::base() . '/' . (int) $post_id . '/' . $key . '/' . ( $slug ? $slug . '/' : '' );
		return home_url( user_trailingslashit( $path ) );
	}

	/** Look up one stored table. */
	public static function get_table( $post_id, $key ) {
		$tables = get_post_meta( $post_id, AXCFS_META_KEY, true );
		if ( is_array( $tables ) && isset( $tables[ $key ] ) ) {
			return $tables[ $key ];
		}
		// Links shared while the site ran Social Connection: same keys, older storage.
		$legacy = get_post_meta( $post_id, '_socn_tables', true );
		if ( is_array( $legacy ) && isset( $legacy[ $key ] ) ) {
			$table      = $legacy[ $key ];
			$table['a'] = preg_replace( '/^socn-/', 'axcfs-', (string) $table['a'] );
			return $table;
		}
		return null;
	}

	/**
	 * Preview image for a shared table: the article's social or featured image,
	 * then the site icon. Pro swaps in a branded card through the filter.
	 *
	 * @return array{url:string,width:int,height:int}|null
	 */
	public static function card_image( $post_id, $key = '', $title = '' ) {
		$image = null;
		$yoast = (int) get_post_meta( $post_id, '_yoast_wpseo_opengraph-image-id', true );
		$att   = $yoast ? $yoast : (int) get_post_thumbnail_id( $post_id );
		if ( $att ) {
			$src = wp_get_attachment_image_src( $att, 'full' );
			if ( $src ) {
				$image = array(
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}
		if ( ! $image ) {
			$yoast_url = get_post_meta( $post_id, '_yoast_wpseo_opengraph-image', true );
			$icon      = get_site_icon_url( 512 );
			if ( $yoast_url ) {
				$image = array(
					'url'    => $yoast_url,
					'width'  => 0,
					'height' => 0,
				);
			} elseif ( $icon ) {
				$image = array(
					'url'    => $icon,
					'width'  => 512,
					'height' => 512,
				);
			}
		}
		return apply_filters( 'axcfs_card_image', $image, $post_id, $key, $title );
	}

	public static function handle() {
		$post_id = absint( get_query_var( 'axcfs_post' ) );
		$key     = (string) get_query_var( 'axcfs_key' );
		if ( ! $post_id || ! preg_match( '/^[a-f0-9]{8}$/', $key ) ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard flag read by caching plugins: bots and people get different responses.
		}
		nocache_headers();
		header( 'Vary: User-Agent' );
		header( 'X-Robots-Tag: noindex, follow' );

		if ( ! self::is_public_post( $post_id ) ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}

		$permalink = get_permalink( $post_id );
		$table     = self::get_table( $post_id, $key );
		if ( ! $table ) {
			wp_safe_redirect( $permalink, 302 );
			exit;
		}

		$target = self::target_url( $permalink, $table['a'] );
		$ua     = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		if ( preg_match( self::SOCIAL_BOTS, $ua ) ) {
			self::render_card( $post_id, $key, $table, $permalink, $target );
			exit;
		}
		if ( preg_match( self::SEARCH_BOTS, $ua ) ) {
			wp_safe_redirect( $permalink, 301 );
			exit;
		}
		wp_safe_redirect( $target, 302 );
		exit;
	}

	/** Article URL + the visitor's tracking tags + #table-anchor. */
	private static function target_url( $permalink, $anchor ) {
		$keep = array();
		foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term' ) as $p ) {
			if ( isset( $_GET[ $p ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$keep[ $p ] = sanitize_text_field( wp_unslash( $_GET[ $p ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			}
		}
		$url = $keep ? add_query_arg( array_map( 'rawurlencode', $keep ), $permalink ) : $permalink;
		return $url . '#' . rawurlencode( $anchor );
	}

	private static function render_card( $post_id, $key, $table, $permalink, $target ) {
		$site       = get_bloginfo( 'name' );
		$title      = $table['t'];
		$post_title = AXCFS_Tables::clean_text( get_the_title( $post_id ) );
		$share_url  = self::url( $post_id, $key, $title );
		/* translators: 1: article title, 2: site name */
		$desc  = sprintf( __( 'From "%1$s" on %2$s.', 'axiomsmt-connect-follow-and-share-toolbox' ), $post_title, $site );
		$desc  = apply_filters( 'axcfs_card_description', $desc, $post_id, $key );
		$image = self::card_image( $post_id, $key, $title );
		$via   = AXCFS_Settings::get( 'x_via' );

		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $title . ' | ' . $site ); ?></title>
<meta name="robots" content="noindex, follow">
<link rel="canonical" href="<?php echo esc_url( $permalink ); ?>">
<meta name="description" content="<?php echo esc_attr( $desc ); ?>">
<meta property="og:type" content="article">
<meta property="og:site_name" content="<?php echo esc_attr( $site ); ?>">
<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
<meta property="og:description" content="<?php echo esc_attr( $desc ); ?>">
<meta property="og:url" content="<?php echo esc_url( $share_url ); ?>">
		<?php if ( $image ) : ?>
<meta property="og:image" content="<?php echo esc_url( $image['url'] ); ?>">
			<?php if ( ! empty( $image['width'] ) ) : ?>
<meta property="og:image:width" content="<?php echo (int) $image['width']; ?>">
<meta property="og:image:height" content="<?php echo (int) $image['height']; ?>">
	<?php endif; ?>
<meta property="og:image:alt" content="<?php echo esc_attr( $title ); ?>">
		<?php endif; ?>
<meta name="twitter:card" content="<?php echo $image ? 'summary_large_image' : 'summary'; ?>">
<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
<meta name="twitter:description" content="<?php echo esc_attr( $desc ); ?>">
		<?php if ( $image ) : ?>
<meta name="twitter:image" content="<?php echo esc_url( $image['url'] ); ?>">
		<?php endif; ?>
		<?php if ( $via ) : ?>
<meta name="twitter:site" content="@<?php echo esc_attr( $via ); ?>">
		<?php endif; ?>
<meta http-equiv="refresh" content="0;url=<?php echo esc_url( $target ); ?>">
</head>
<body>
<p><a href="<?php echo esc_url( $target ); ?>"><?php echo esc_html( $title ); ?></a></p>
</body>
</html>
		<?php
	}
}
