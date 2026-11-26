<?php
/**
 * Front end: assets, side rail, phone drawer, footer share row, inline buttons,
 * the [axcfs_share] shortcode and the Share Buttons block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Frontend {

	private static $footer_done = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_rail' ), 5 );
		add_action( 'storefront_before_footer', array( __CLASS__, 'render_footer_row' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_row' ), 1 );
		add_filter( 'the_content', array( __CLASS__, 'inline_buttons' ), 30 );
		add_shortcode( 'axcfs_share', array( __CLASS__, 'shortcode' ) );
	}

	/** The theme class every placement carries, so presets also work inside the editor. */
	public static function theme_class() {
		return 'axcfs-theme-' . sanitize_html_class( AXCFS_Settings::get( 'theme' ) );
	}

	public static function register_assets() {
		wp_register_style( 'axcfs', AXCFS_URL . 'assets/css/frontend.css', array(), AXCFS_VERSION );
		wp_add_inline_style( 'axcfs', AXCFS_Themes::css() . AXCFS_Style::css() . self::breakpoint_css() );
		wp_register_script( 'axcfs', AXCFS_URL . 'assets/js/frontend.js', array(), AXCFS_VERSION, true );
	}

	private static function breakpoint_css() {
		$bp = (int) AXCFS_Settings::get( 'rail_breakpoint' );
		return sprintf(
			'@media (max-width:%1$dpx){.axcfs-root .axcfs-rail{display:none!important}.axcfs-root .axcfs-tab{display:flex}'
			// Phones: a horizontal bar uses the same side tab and menu as a side bar, clear of the theme's own bottom bars.
			. '.axcfs-root.axcfs-root.axcfs-layout-h .axcfs-tab{top:var(--axcfs-top);bottom:auto;flex-direction:column;width:28px;height:76px;border:1px solid var(--axcfs-bar-border)}'
			. '.axcfs-root.axcfs-root.axcfs-layout-h.axcfs-side-left .axcfs-tab{left:0;border-left:0;border-radius:0 12px 12px 0}'
			. '.axcfs-root.axcfs-root.axcfs-layout-h.axcfs-side-right .axcfs-tab{right:0;border-right:0;border-radius:12px 0 0 12px}'
			. '.axcfs-root.axcfs-layout-h .axcfs-drawer{top:max(64px,calc(var(--axcfs-top) - 30px));bottom:auto}'
			. '.axcfs-root.axcfs-layout-h.axcfs-side-left .axcfs-drawer{left:0;border-radius:0 16px 16px 0}'
			. '.axcfs-root.axcfs-layout-h.axcfs-side-right .axcfs-drawer{right:0;border-radius:16px 0 0 16px}}'
			. '@media (min-width:%2$dpx){.axcfs-drawer{display:none!important}}',
			$bp - 1,
			$bp
		);
	}

	public static function enqueue() {
		if ( ! AXCFS_Context::is_front_request() ) {
			return;
		}
		$needed = AXCFS_Context::rail_visible() || AXCFS_Context::tables_active() || AXCFS_Context::footer_visible() || AXCFS_Context::inline_visible();
		if ( ! $needed && ! has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'axcfs_share' ) ) {
			return;
		}
		wp_enqueue_style( 'axcfs' );
		wp_enqueue_script( 'axcfs' );
		wp_localize_script( 'axcfs', 'AXCFS_CONFIG', self::js_config() );
	}

	public static function js_config() {
		$s       = AXCFS_Settings::get();
		$targets = array();
		foreach ( AXCFS_Platforms::share() as $key => $t ) {
			if ( in_array( $key, AXCFS_Settings::active_targets(), true ) ) {
				$targets[] = array(
					'key'      => $key,
					'label'    => $t['label'],
					'template' => $t['template'],
					'prompt'   => isset( $t['prompt'] ) ? $t['prompt'] : '',
					'icon'     => AXCFS_Platforms::icon( 'copy' === $key ? 'copy' : $key, 17 ),
				);
			}
		}
		$exclude = array( 'axcfs-no-share', 'socn-no-share', 'shop_table', 'variations', 'wp-calendar-table', 'woocommerce-product-attributes', 'woocommerce-table' );
		if ( $s['exclude_classes'] ) {
			$exclude = array_merge( $exclude, array_map( 'trim', explode( ',', $s['exclude_classes'] ) ) );
		}
		return apply_filters(
			'axcfs_js_config',
			array(
				'breakpoint'   => (int) $s['rail_breakpoint'],
				'tables'       => AXCFS_Context::tables_active() ? 1 : 0,
				'chartClasses' => $s['chart_classes'] ? array_map( 'trim', explode( ',', $s['chart_classes'] ) ) : array(),
				'skipClasses'  => array_values( array_unique( $exclude ) ),
				'targets'      => $targets,
				'via'          => $s['x_via'],
				'utm'          => (int) $s['utm_enabled'],
				'ga'           => (int) $s['ga_events'],
				'siteName'     => get_bloginfo( 'name' ),
				'themeClass'   => self::theme_class(),
				'tableCorner'  => AXCFS_Style::get( 'table_corner' ),
				'tableOffset'  => array( 12, 12 ),
				'postId'       => is_singular() ? (int) get_queried_object_id() : 0,
				'pageTitle'    => is_singular() ? (string) apply_filters( 'axcfs_share_title', '', (int) get_queried_object_id() ) : '',
				'icons'        => array(
					'share' => AXCFS_Platforms::icon( 'share', 16 ),
					'close' => AXCFS_Platforms::icon( 'close', 16 ),
				),
				'i18n'         => array(
					'copied'     => __( 'Link copied!', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'copyTable'  => __( 'Copy link to this table', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'sharePage'  => __( 'Share this page', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'shareTable' => __( 'Share this table', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'shareChart' => __( 'Share this chart', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'close'      => __( 'Close', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			)
		);
	}

	/*
	------------------------------------------------------------------ */
	/*
	Share buttons (inline, footer row, shortcode, block)                */
	/* ------------------------------------------------------------------ */

	/**
	 * A row of share buttons. Links work without JavaScript; the script adds
	 * tracking tags and opens them in a small window.
	 */
	public static function share_buttons( $context, $url = '', $title = '', $label = '' ) {
		$targets = AXCFS_Settings::active_targets();
		if ( ! $targets ) {
			return '';
		}
		$url     = $url ? $url : AXCFS_Context::current_url();
		$title   = $title ? $title : AXCFS_Context::current_title();
		$post_id = url_to_postid( $url );
		$custom  = $post_id ? (string) apply_filters( 'axcfs_share_title', '', $post_id ) : '';
		$title   = '' !== $custom ? $custom : $title;
		$all   = AXCFS_Platforms::share();
		$aria  = __( 'Share this page', 'axiomsmt-connect-follow-and-share-toolbox' );

		$extra = AXCFS_Style::share_classes( $context );
		$html  = '<div class="axcfs-share axcfs-share--' . esc_attr( $context ) . ' ' . esc_attr( self::theme_class() ) . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '" data-axcfs-url="' . esc_url( $url ) . '" data-axcfs-title="' . esc_attr( $title ) . '">';
		if ( '' !== $label ) {
			$html .= '<span class="axcfs-share__label">' . esc_html( $label ) . '</span>';
		}
		$html .= '<ul class="axcfs-share__list" aria-label="' . esc_attr( $aria ) . '">';
		foreach ( $targets as $key ) {
			$t     = $all[ $key ];
			$cls   = 'axcfs-btn axcfs-p-' . sanitize_html_class( $key );
			$icon  = wp_kses( AXCFS_Platforms::icon( $key, 'x' === $key ? 16 : 18 ), AXCFS_Platforms::kses_svg() ) . '<span class="axcfs-btn__label">' . esc_html( $t['name'] ) . '</span>';
			$html .= '<li' . ( 'native' === $key ? ' class="axcfs-native" hidden' : '' ) . '>';
			if ( 'copy' === $key || 'native' === $key ) {
				$html .= '<button type="button" class="' . esc_attr( $cls ) . '" data-axcfs-target="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $t['label'] ) . '" title="' . esc_attr( $t['label'] ) . '">' . $icon . '</button>';
			} else {
				$href   = AXCFS_Platforms::share_url( $key, $url, $title );
				$target = 'email' === $key ? '' : ' target="_blank" rel="noopener nofollow"';
				$html  .= '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $href, array( 'https', 'http', 'mailto', 'sms' ) ) . '"' . $target . ' data-axcfs-target="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $t['label'] ) . '" title="' . esc_attr( $t['label'] ) . '">' . $icon . '</a>';
			}
			$html .= '</li>';
		}
		$html .= '</ul></div>';
		return (string) apply_filters( 'axcfs_share_buttons_html', $html, $context, $url, $title );
	}

	/** Above / below post content. */
	public static function inline_buttons( $content ) {
		if ( ! in_the_loop() || ! is_main_query() || ! AXCFS_Context::inline_visible() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$pos   = AXCFS_Settings::get( 'inline_position' );
		$url   = get_permalink();
		$title = wp_strip_all_tags( get_the_title() );
		$label = (string) AXCFS_Settings::get( 'inline_label' );
		$above = in_array( $pos, array( 'above', 'both' ), true ) ? self::share_buttons( 'inline', $url, $title, $label ) : '';
		$below = in_array( $pos, array( 'below', 'both' ), true ) ? self::share_buttons( 'inline', $url, $title, $label ) : '';
		return $above . $content . $below;
	}

	/** [axcfs_share label="Share this:"] */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'label' => AXCFS_Settings::get( 'inline_label' ),
				'url'   => '',
				'title' => '',
			),
			$atts,
			'axcfs_share'
		);
		wp_enqueue_style( 'axcfs' );
		wp_enqueue_script( 'axcfs' );
		return self::share_buttons( 'inline', esc_url_raw( $atts['url'] ), sanitize_text_field( $atts['title'] ), sanitize_text_field( $atts['label'] ) );
	}

	public static function register_block() {
		wp_register_script(
			'axcfs-block',
			AXCFS_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			AXCFS_VERSION,
			true
		);
		register_block_type(
			'axiomsoftware/share-buttons',
			array(
				'api_version'     => 3,
				'editor_script'   => 'axcfs-block',
				'style'           => 'axcfs',
				'attributes'      => array(
					'label' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
		// The block's name before the rename, so posts that already use it still show buttons.
		register_block_type(
			'axiomsocial/share-buttons',
			array(
				'api_version'     => 3,
				'style'           => 'axcfs',
				'attributes'      => array(
					'label' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array( 'inserter' => false ),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	public static function render_block( $attrs ) {
		$label = isset( $attrs['label'] ) ? sanitize_text_field( $attrs['label'] ) : '';
		if ( ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			wp_enqueue_script( 'axcfs' );
		}
		$post_id = get_the_ID();
		$url     = $post_id ? get_permalink( $post_id ) : '';
		$title   = $post_id ? wp_strip_all_tags( get_the_title( $post_id ) ) : '';
		return self::share_buttons( 'inline', $url, $title, $label );
	}

	/*
	------------------------------------------------------------------ */
	/*
	Footer share row                                                    */
	/* ------------------------------------------------------------------ */

	public static function render_footer_row() {
		if ( self::$footer_done || 'auto' !== AXCFS_Settings::get( 'footer_placement' ) || ! AXCFS_Context::footer_visible() ) {
			return;
		}
		self::$footer_done = true;
		echo '<div class="' . esc_attr( trim( 'axcfs-footer-row ' . AXCFS_Style::footer_class() ) ) . '">' . self::share_buttons( 'footer' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
	}

	/*
	------------------------------------------------------------------ */
	/*
	Side rail + phone drawer                                            */
	/* ------------------------------------------------------------------ */

	public static function render_rail() {
		if ( ! AXCFS_Context::rail_visible() ) {
			return;
		}
		$profiles = AXCFS_Settings::active_profiles();
		$site     = get_bloginfo( 'name' );
		$side     = AXCFS_Style::side();
		/* translators: %s: site name */
		$nav_label = sprintf( __( '%s on social media', 'axiomsmt-connect-follow-and-share-toolbox' ), $site );
		$closer    = 'right' === $side ? 'right' : 'left';
		$opener    = 'right' === $side ? 'left' : 'right';
		?>
		<div class="axcfs-root axcfs-side-<?php echo esc_attr( $side ); ?> <?php echo esc_attr( AXCFS_Style::rail_classes() ); ?> <?php echo esc_attr( self::theme_class() ); ?>" id="axcfs-root">
			<nav class="axcfs-rail" aria-label="<?php echo esc_attr( $nav_label ); ?>">
				<ul class="axcfs-rail__list">
					<?php foreach ( $profiles as $key => $p ) : ?>
						<?php
						/* translators: 1: Follow/Join, 2: site name, 3: platform */
						$aria = sprintf( __( '%1$s %2$s on %3$s', 'axiomsmt-connect-follow-and-share-toolbox' ), $p['verb'], $site, $p['name'] );
						?>
						<li class="axcfs-rail__item axcfs-p-<?php echo esc_attr( $key ); ?>">
							<a class="axcfs-rail__icon" href="<?php echo esc_url( $p['url'] ); ?>" target="_blank" rel="noopener me" aria-label="<?php echo esc_attr( $aria ); ?>" data-axcfs-follow="<?php echo esc_attr( $key ); ?>">
								<?php AXCFS_Platforms::the_icon( $key, 'x' === $key ? 18 : 21 ); ?>
							</a>
							<span class="axcfs-chip">
								<span class="axcfs-chip__label"><?php echo esc_html( $p['label'] ); ?></span>
								<a class="axcfs-chip__cta" href="<?php echo esc_url( $p['url'] ); ?>" target="_blank" rel="noopener me" tabindex="-1" data-axcfs-follow="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $p['verb'] ); ?></a>
							</span>
						</li>
					<?php endforeach; ?>
					<?php if ( $profiles ) : ?>
						<li class="axcfs-rail__sep" aria-hidden="true"></li>
					<?php endif; ?>
					<li class="axcfs-rail__item">
						<button type="button" class="axcfs-rail__share" data-axcfs-share-page aria-haspopup="menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'Share this page', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
							<?php AXCFS_Platforms::the_icon( 'share', 20 ); ?>
						</button>
						<?php do_action( 'axcfs_rail_after_share' ); ?>
					</li>
					<li class="axcfs-rail__item">
						<button type="button" class="axcfs-rail__hide" data-axcfs-collapse aria-label="<?php esc_attr_e( 'Hide social bar', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
							<?php AXCFS_Platforms::the_icon( $closer, 16 ); ?>
						</button>
					</li>
				</ul>
			</nav>

			<button type="button" class="axcfs-tab" id="axcfs-tab" data-axcfs-tab aria-controls="axcfs-drawer" aria-expanded="false" aria-label="<?php esc_attr_e( 'Show social links', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
				<?php AXCFS_Platforms::the_icon( 'share', 14 ); ?>
				<?php AXCFS_Platforms::the_icon( $opener, 12 ); ?>
			</button>

			<div class="axcfs-drawer" id="axcfs-drawer" role="dialog" aria-label="<?php echo esc_attr( $nav_label ); ?>" hidden>
				<div class="axcfs-drawer__head">
					<span class="axcfs-drawer__title"><?php esc_html_e( 'Follow us', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
					<button type="button" class="axcfs-drawer__close" data-axcfs-drawer-close aria-label="<?php esc_attr_e( 'Close', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
						<?php AXCFS_Platforms::the_icon( $closer, 18 ); ?>
					</button>
				</div>
				<ul class="axcfs-drawer__list">
					<?php foreach ( $profiles as $key => $p ) : ?>
						<li class="axcfs-p-<?php echo esc_attr( $key ); ?>">
							<a class="axcfs-drawer__row" href="<?php echo esc_url( $p['url'] ); ?>" target="_blank" rel="noopener me" data-axcfs-follow="<?php echo esc_attr( $key ); ?>">
								<span class="axcfs-drawer__brand"><span class="axcfs-drawer__ico"><?php AXCFS_Platforms::the_icon( $key, 17 ); ?></span><span class="axcfs-drawer__name"><?php echo esc_html( $p['name'] ); ?></span></span>
								<span class="axcfs-cta"><?php echo esc_html( $p['verb'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="axcfs-drawer__share" data-axcfs-share-page aria-haspopup="menu" aria-expanded="false">
					<?php AXCFS_Platforms::the_icon( 'share', 18 ); ?>
					<?php esc_html_e( 'Share this page', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>
				</button>
			</div>
		</div>
		<?php
	}
}
