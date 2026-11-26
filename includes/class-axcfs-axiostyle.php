<?php
/**
 * AxioStyle: the Design page (Settings > AxiomSMT Design).
 *
 * Tabs:
 * - Style (free): color theme, colors (picker, hex or RGB) and layout for the floating bar,
 *   follow logos, share logos, footer row and table icon, with a live preview.
 * - Fine-tune (Pro): exact numbers for padding, gaps, sizes, offsets and more.
 * - CSS (Pro): the plugin's CSS in small labeled blocks you can edit one at a time.
 * - Selectors (free): every class name the plugin uses and what it styles.
 *
 * The stylesheet is split into blocks with "@axiostyle id" comments. No editing code for
 * Fine-tune or CSS ships in this plugin; Pro hooks in through the axcfs_axiostyle_* filters
 * and actions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_AxioStyle {

	const PAGE = 'axcfs-design';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'AxiomSMT Design', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'AxiomSMT Design', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/** True when an add-on (Pro) supplies the CSS editor. */
	public static function has_editor() {
		return (bool) apply_filters( 'axcfs_axiostyle_editor', false );
	}

	/** True when an add-on (Pro) supplies the Fine-tune tab. */
	public static function has_finetune() {
		return (bool) apply_filters( 'axcfs_axiostyle_finetune', false );
	}

	public static function url( $tab = '' ) {
		return add_query_arg( array_filter( array( 'page' => self::PAGE, 'tab' => $tab ) ), admin_url( 'options-general.php' ) );
	}

	/**
	 * The stylesheets split into blocks.
	 * Each: id, handles (wp_enqueue_style handles that load it), path, label.
	 *
	 * @return array[]
	 */
	public static function files() {
		$files = array(
			array(
				'id'      => 'frontend',
				'handles' => array( 'axcfs', 'axcfs-preview' ),
				'path'    => AXCFS_DIR . 'assets/css/frontend.css',
				'label'   => __( 'Bar, buttons and icons on your site', 'axiomsmt-connect-follow-and-share-toolbox' ),
			),
		);
		return (array) apply_filters( 'axcfs_axiostyle_files', $files );
	}

	/**
	 * Split a stylesheet into its blocks: block id => CSS text.
	 *
	 * @param string $path Full path to a .css file inside a plugin folder.
	 * @return array
	 */
	public static function parse( $path ) {
		static $cache = array();
		if ( isset( $cache[ $path ] ) ) {
			return $cache[ $path ];
		}
		$out   = array();
		$css   = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading our own stylesheet from disk.
		$css   = str_replace( "\r\n", "\n", $css );
		$parts = preg_split( '#/\*@axiostyle\s+([a-z0-9-]+)\s*\*/#', $css, -1, PREG_SPLIT_DELIM_CAPTURE );
		for ( $i = 1, $n = count( $parts ); $i < $n; $i += 2 ) {
			if ( ! isset( $out[ $parts[ $i ] ] ) ) {
				$out[ $parts[ $i ] ] = trim( $parts[ $i + 1 ] );
			}
		}
		$cache[ $path ] = $out;
		return $out;
	}

	/**
	 * Every selector in a block of CSS, in order, without repeats.
	 *
	 * @param string $css Block CSS.
	 * @return string[]
	 */
	public static function selectors( $css ) {
		$css  = preg_replace( '#/\*.*?\*/#s', '', (string) $css );
		$css  = preg_replace( '#@keyframes[^{]+\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}#', '', $css );
		$list = array();
		if ( preg_match_all( '#([^{}@]+)\{[^{}]*\}#', $css, $m ) ) {
			foreach ( $m[1] as $group ) {
				foreach ( explode( ',', $group ) as $sel ) {
					$sel = trim( preg_replace( '/\s+/', ' ', $sel ) );
					if ( '' !== $sel && false === strpos( $sel, '(max-width' ) && false === strpos( $sel, '(prefers' ) ) {
						$list[ $sel ] = true;
					}
				}
			}
		}
		return array_keys( $list );
	}

	/**
	 * All blocks, ready to show: each has id, file, file_label, title, where, desc, hints,
	 * notes (selector => what it styles), css (the plugin's own CSS).
	 *
	 * @return array[]
	 */
	public static function blocks() {
		$texts = (array) apply_filters( 'axcfs_axiostyle_blocks', self::texts() );
		$out   = array();
		foreach ( self::files() as $file ) {
			foreach ( self::parse( $file['path'] ) as $id => $css ) {
				$t     = isset( $texts[ $id ] ) ? $texts[ $id ] : array();
				$out[] = array(
					'id'         => $id,
					'file'       => $file['id'],
					'file_label' => $file['label'],
					'title'      => isset( $t['title'] ) ? $t['title'] : $id,
					'where'      => isset( $t['where'] ) ? $t['where'] : '',
					'desc'       => isset( $t['desc'] ) ? $t['desc'] : '',
					'hints'      => isset( $t['hints'] ) ? (array) $t['hints'] : array(),
					'notes'      => isset( $t['sel'] ) ? (array) $t['sel'] : array(),
					'css'        => $css,
				);
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Assets                                                             */
	/* ------------------------------------------------------------------ */

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'axcfs-preview', AXCFS_URL . 'assets/css/frontend.css', array(), AXCFS_VERSION );
		wp_add_inline_style( 'axcfs-preview', AXCFS_Themes::brand_css() );
		wp_enqueue_style( 'axcfs-axiostyle', AXCFS_URL . 'assets/css/axiostyle.css', array(), AXCFS_VERSION );
		wp_enqueue_style( 'axcfs-design', AXCFS_URL . 'assets/css/design.css', array( 'axcfs-preview', 'axcfs-axiostyle', 'wp-color-picker' ), AXCFS_VERSION );
		wp_enqueue_script( 'axcfs-axiostyle', AXCFS_URL . 'assets/js/axiostyle.js', array(), AXCFS_VERSION, true );
		wp_enqueue_script( 'axcfs-design', AXCFS_URL . 'assets/js/design.js', array( 'jquery', 'iris' ), AXCFS_VERSION, true );
		wp_localize_script(
			'axcfs-axiostyle',
			'axcfsAxioStyle',
			array(
				'copied' => __( 'Copied', 'axiomsmt-connect-follow-and-share-toolbox' ),
				/* translators: %d: number of matching selectors */
				'found'  => __( '%d found', 'axiomsmt-connect-follow-and-share-toolbox' ),
			)
		);
		wp_localize_script(
			'axcfs-design',
			'AXCFS_DESIGN',
			array(
				'tokens'   => AXCFS_Themes::all_tokens(),
				'sizes'    => array(
					's' => array( 36, 32 ),
					'm' => array( 44, 40 ),
					'l' => array( 52, 48 ),
				),
				'settings' => array(
					'theme'         => AXCFS_Settings::get( 'theme' ),
					'size'          => AXCFS_Settings::get( 'size' ),
					'color_primary' => AXCFS_Settings::get( 'color_primary' ),
					'color_accent'  => AXCFS_Settings::get( 'color_accent' ),
				),
				'style'    => AXCFS_Style::get(),
				// Saved add-on (Pro) values for the preview on the Style tab. "selector|--var" keys apply to one element.
				'extra'        => (object) apply_filters( 'axcfs_design_preview_vars', array() ),
				'extraClasses' => array_values( (array) apply_filters( 'axcfs_design_preview_class_list', array() ) ),
				'i18n'     => array(
					'top'     => __( 'Top', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'middle'  => __( 'Middle', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'bottom'  => __( 'Bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'left'    => __( 'Left', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'center'  => __( 'Center', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'right'   => __( 'Right', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'bad'     => __( 'Use a hex code like #03002e or RGB like 3, 0, 46', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'leave'   => __( 'You have changes that aren\'t saved yet.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'unsaved' => __( 'Unsaved changes', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Page                                                               */
	/* ------------------------------------------------------------------ */

	public static function tabs() {
		return array(
			'style'     => array( __( 'Style', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Colors and layout, with a live preview', 'axiomsmt-connect-follow-and-share-toolbox' ), false ),
			'finetune'  => array( __( 'Fine-tune', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Exact padding, sizes and positions', 'axiomsmt-connect-follow-and-share-toolbox' ), ! self::has_finetune() ),
			'css'       => array( __( 'CSS', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Edit the styles block by block', 'axiomsmt-connect-follow-and-share-toolbox' ), ! self::has_editor() ),
			'selectors' => array( __( 'Selectors', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Every class name and what it styles', 'axiomsmt-connect-follow-and-share-toolbox' ), false ),
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'style';
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'style';
		?>
		<div class="wrap axcfs-axs">
			<h1 class="screen-reader-text"><?php esc_html_e( 'AxiomSMT Design', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h1>
			<div class="axcfs-axs-hero">
				<span class="axcfs-axs-logo" aria-hidden="true">Ax</span>
				<div>
					<h2><?php esc_html_e( 'AxioStyle Design', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
					<p><?php esc_html_e( 'Make the floating bar, follow logos and share buttons match your site. Pick colors, choose a layout and see it change in the preview before you save.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
				</div>
				<a class="axcfs-axs-back" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . AXCFS_Admin::PAGE ) ); ?>"><?php esc_html_e( 'Connect settings', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></a>
			</div>
			<nav class="axcfs-axs-tabs" aria-label="<?php esc_attr_e( 'Design', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
				<?php foreach ( $tabs as $key => $t ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="<?php echo $tab === $key ? 'is-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>>
						<span class="axcfs-axs-tab-title"><?php echo esc_html( $t[0] ); ?><?php echo $t[2] ? ' <span class="axcfs-axs-pro">PRO</span>' : ''; ?></span>
						<small><?php echo esc_html( $t[1] ); ?></small>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php
			switch ( $tab ) {
				case 'finetune':
					if ( self::has_finetune() ) {
						do_action( 'axcfs_axiostyle_finetune_tab' );
					} else {
						self::finetune_promo();
					}
					break;
				case 'css':
					if ( self::has_editor() ) {
						do_action( 'axcfs_axiostyle_css_tab', self::blocks() );
					} else {
						self::css_promo( self::blocks() );
					}
					break;
				case 'selectors':
					self::selectors_tab( self::blocks() );
					break;
				default:
					self::style_tab();
			}
			?>
		</div>
		<?php
	}

	/** A notice after saving. */
	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message after saving.
		$msg  = isset( $_GET['axs'] ) ? sanitize_key( wp_unslash( $_GET['axs'] ) ) : '';
		$msgs = array(
			'saved' => __( 'Design saved.', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'reset' => __( 'Put back to the theme\'s look.', 'axiomsmt-connect-follow-and-share-toolbox' ),
		);
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
		}
	}

	/* ---------------- Controls (Pro uses these too) ---------------- */

	/**
	 * A color box: hex field, RGB field and (unless $picker is false) a color picker.
	 *
	 * @param string $name       Field name.
	 * @param string $value      Saved value: #hex, "transparent" or "".
	 * @param string $label      Label.
	 * @param array  $args       picker (bool), none (bool: offer "None"), var (preview CSS property),
	 *                           on (property that gets a readable text color), key, help.
	 */
	public static function color_field( $name, $value, $label, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'picker' => true,
				'none'   => false,
				'var'    => '',
				'help'   => '',
				'key'    => '',
				'on'     => '',
			)
		);
		$id   = 'axcc-' . md5( $name );
		$hex  = 'transparent' === $value ? 'none' : $value;
		$rgb  = '';
		if ( $value && 'transparent' !== $value ) {
			$h   = ltrim( $value, '#' );
			$rgb = hexdec( substr( $h, 0, 2 ) ) . ', ' . hexdec( substr( $h, 2, 2 ) ) . ', ' . hexdec( substr( $h, 4, 2 ) );
		}
		?>
		<div class="axcfs-cc<?php echo $args['picker'] ? ' has-picker' : ''; ?>" data-none="<?php echo $args['none'] ? '1' : '0'; ?>"<?php echo $args['key'] ? ' data-key="' . esc_attr( $args['key'] ) . '"' : ''; ?><?php echo $args['var'] ? ' data-var="' . esc_attr( $args['var'] ) . '"' : ''; ?><?php echo $args['on'] ? ' data-on="' . esc_attr( $args['on'] ) . '"' : ''; ?>>
			<label class="axcfs-cc__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="axcfs-cc__row">
				<?php if ( $args['picker'] ) : ?>
					<button type="button" class="axcfs-cc__swatch" aria-expanded="false" title="<?php esc_attr_e( 'Open the color picker', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Open the color picker', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span></button>
				<?php else : ?>
					<span class="axcfs-cc__swatch is-static" aria-hidden="true"></span>
				<?php endif; ?>
				<span class="axcfs-cc__in"><abbr title="<?php esc_attr_e( 'Hex code', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">HEX</abbr><input type="text" id="<?php echo esc_attr( $id ); ?>" class="axcfs-cc__hex" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $hex ); ?>" placeholder="<?php esc_attr_e( 'Theme', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>" spellcheck="false" autocomplete="off" maxlength="24"></span>
				<span class="axcfs-cc__in"><abbr title="<?php esc_attr_e( 'Red, green, blue (0 to 255 each)', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">RGB</abbr><input type="text" class="axcfs-cc__rgb" value="<?php echo esc_attr( $rgb ); ?>" placeholder="r, g, b" spellcheck="false" autocomplete="off" maxlength="20" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label */ __( '%s as RGB', 'axiomsmt-connect-follow-and-share-toolbox' ), $label ) ); ?>"></span>
				<span class="axcfs-cc__links"><button type="button" class="button-link axcfs-cc__clear"><?php esc_html_e( 'Use theme', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></button>
				<?php if ( $args['none'] ) : ?>
					<button type="button" class="button-link axcfs-cc__none"><?php esc_html_e( 'None', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></button>
				<?php endif; ?>
				</span>
			</div>
			<?php if ( $args['help'] ) : ?>
				<p class="axcfs-cc__help"><?php echo esc_html( $args['help'] ); ?></p>
			<?php endif; ?>
			<p class="axcfs-cc__error" hidden></p>
			<?php if ( $args['picker'] ) : ?>
				<div class="axcfs-cc__pop" hidden><input type="text" class="axcfs-cc__iris" value="<?php echo esc_attr( $value && 'transparent' !== $value ? $value : '#1fb6ff' ); ?>" tabindex="-1" aria-hidden="true"></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * A row of choice buttons (radios that look like a segmented control).
	 *
	 * @param string $name    Field name.
	 * @param string $current Saved value.
	 * @param array  $options value => label (or value => array( label, icon class )).
	 * @param string $key     Data key used by the preview script.
	 */
	public static function choice( $name, $current, $options, $key = '' ) {
		echo '<div class="axcfs-seg" role="radiogroup"' . ( $key ? ' data-key="' . esc_attr( $key ) . '"' : '' ) . '>';
		foreach ( $options as $value => $label ) {
			$icon = '';
			if ( is_array( $label ) ) {
				$icon  = $label[1];
				$label = $label[0];
			}
			printf(
				'<label class="axcfs-seg__opt" data-value="%2$s"><input type="radio" name="%1$s" value="%2$s" %3$s><span>%4$s<b>%5$s</b></span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( $value, $current, false ),
				$icon ? '<i class="axcfs-seg__ico ' . esc_attr( $icon ) . '" aria-hidden="true"></i>' : '',
				esc_html( $label )
			);
		}
		echo '</div>';
	}

	/* ---------------- Style tab ---------------- */

	private static function style_tab() {
		$s      = AXCFS_Style::get();
		$main   = AXCFS_Settings::get();
		$tokens = AXCFS_Themes::all_tokens();
		$n      = function ( $key ) {
			return 'axcfs_style[' . $key . ']';
		};
		$v      = $s['bar_layout'];
		self::notice();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="axcfs-design-form" data-axcfs-design>
			<input type="hidden" name="action" value="axcfs_style_save">
			<?php wp_nonce_field( 'axcfs_style_save' ); ?>

			<div class="axcfs-axs-bar axcfs-design-bar">
				<p><?php esc_html_e( 'Empty colors follow the color theme. Type a hex code or RGB, or click the square to pick a color.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
				<span class="axcfs-design-state" aria-live="polite"></span>
				<?php submit_button( __( 'Save design', 'axiomsmt-connect-follow-and-share-toolbox' ), 'primary', 'save_top', false ); ?>
			</div>

			<div class="axcfs-design">
				<div class="axcfs-design__controls">

					<section class="axcfs-dsec" id="sec-theme">
						<header><h2><?php esc_html_e( 'Color theme', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'The starting point for every color below.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-themes">
							<?php foreach ( AXCFS_Themes::presets() as $key => $label ) : ?>
								<?php $t = isset( $tokens[ $key ] ) ? $tokens[ $key ] : $tokens['navy']; ?>
								<label class="axcfs-theme-card">
									<input type="radio" name="<?php echo esc_attr( $n( 'theme' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $main['theme'] ); ?>>
									<span class="axcfs-swatch" aria-hidden="true">
										<?php if ( 'brand' === $key ) : ?>
											<i style="background:#0866ff"></i><i style="background:#0285ff"></i><i style="background:#5865f2"></i>
										<?php else : ?>
											<i style="background:<?php echo esc_attr( $t['bar'] ); ?>"></i><i style="background:<?php echo esc_attr( $t['accent'] ); ?>"></i><i style="background:<?php echo esc_attr( $t['icon'] ); ?>"></i>
										<?php endif; ?>
									</span>
									<span class="axcfs-theme-card__name"><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="axcfs-custom-colors axcfs-cc-grid">
							<?php
							self::color_field( $n( 'color_primary' ), $main['color_primary'], __( 'Main color', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'color_primary' ) );
							self::color_field( $n( 'color_accent' ), $main['color_accent'], __( 'Accent color', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'color_accent' ) );
							?>
						</div>
						<p class="description axcfs-match-note"><?php esc_html_e( '"Match my theme" uses the main colors from your theme\'s style settings (block themes). Other themes fall back to Navy.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Button size', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'size' ),
								$main['size'],
								array(
									's' => __( 'Small', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'm' => __( 'Medium', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'l' => __( 'Large', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'size'
							);
							?>
						</div>
					</section>

					<section class="axcfs-dsec" id="sec-bar">
						<header><h2><?php esc_html_e( 'Floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'The bar that stays on screen with your follow logos and the share button.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Layout', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'bar_layout' ),
								$v,
								array(
									'vertical'   => array( __( 'Vertical', 'axiomsmt-connect-follow-and-share-toolbox' ), 'is-vertical' ),
									'horizontal' => array( __( 'Horizontal', 'axiomsmt-connect-follow-and-share-toolbox' ), 'is-horizontal' ),
								),
								'bar_layout'
							);
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Screen edge', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'bar_edge' ),
								$s['bar_edge'],
								array(
									'left'   => __( 'Left', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'right'  => __( 'Right', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'top'    => __( 'Top', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'bottom' => __( 'Bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'bar_edge'
							);
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Position along the edge', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							$vertical = 'vertical' === $v;
							self::choice(
								$n( 'bar_align' ),
								$s['bar_align'],
								array(
									'start'  => $vertical ? __( 'Top', 'axiomsmt-connect-follow-and-share-toolbox' ) : __( 'Left', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'center' => $vertical ? __( 'Middle', 'axiomsmt-connect-follow-and-share-toolbox' ) : __( 'Center', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'end'    => $vertical ? __( 'Bottom', 'axiomsmt-connect-follow-and-share-toolbox' ) : __( 'Right', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'bar_align'
							);
							?>
							<p class="description axcfs-only-v"><?php esc_html_e( '"Top" uses the distance from the top on the Placements tab.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
						</div>
						<div class="axcfs-cc-grid">
							<?php
							self::color_field( $n( 'bar_bg' ), $s['bar_bg'], __( 'Background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'bar_bg' ) );
							self::color_field( $n( 'bar_border' ), $s['bar_border'], __( 'Border', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'bar_border', 'none' => true ) );
							self::color_field( $n( 'bar_accent' ), $s['bar_accent'], __( 'Highlight', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'bar_accent', 'help' => __( 'Share button, hover ring and Follow buttons.', 'axiomsmt-connect-follow-and-share-toolbox' ) ) );
							?>
						</div>
						<?php self::reset_button( 'bar' ); ?>
					</section>

					<section class="axcfs-dsec" id="sec-follow">
						<header><h2><?php esc_html_e( 'Follow logos', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'Your social profile logos in the floating bar and the phone menu.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-cc-grid">
							<?php
							self::color_field( $n( 'follow_bg' ), $s['follow_bg'], __( 'Background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'follow_bg', 'none' => true, 'help' => __( 'The tile behind each logo.', 'axiomsmt-connect-follow-and-share-toolbox' ) ) );
							self::color_field( $n( 'follow_fg' ), $s['follow_fg'], __( 'Logo', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'follow_fg' ) );
							self::color_field( $n( 'follow_border' ), $s['follow_border'], __( 'Border', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'follow_border', 'none' => true ) );
							?>
						</div>
						<?php self::reset_button( 'follow' ); ?>
					</section>

					<section class="axcfs-dsec" id="sec-share">
						<header><h2><?php esc_html_e( 'Share logos', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'The share buttons above or below posts, from the shortcode and block, and in the footer row.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-cc-grid">
							<?php
							self::color_field( $n( 'share_bg' ), $s['share_bg'], __( 'Background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'share_bg', 'none' => true ) );
							self::color_field( $n( 'share_fg' ), $s['share_fg'], __( 'Logo', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'share_fg' ) );
							self::color_field( $n( 'share_border' ), $s['share_border'], __( 'Border', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'share_border', 'none' => true ) );
							self::color_field( $n( 'share_hover' ), $s['share_hover'], __( 'Mouse-over background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'share_hover' ) );
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Layout', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'share_layout' ),
								$s['share_layout'],
								array(
									'row'   => array( __( 'Horizontal', 'axiomsmt-connect-follow-and-share-toolbox' ), 'is-horizontal' ),
									'stack' => array( __( 'Vertical', 'axiomsmt-connect-follow-and-share-toolbox' ), 'is-vertical' ),
								),
								'share_layout'
							);
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Alignment', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'share_align' ),
								$s['share_align'],
								array(
									'left'   => __( 'Left', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'center' => __( 'Center', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'right'  => __( 'Right', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'share_align'
							);
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Label ("Share this:")', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'share_label' ),
								$s['share_label'],
								array(
									'beside' => __( 'Beside', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'above'  => __( 'Above', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'hidden' => __( 'Hidden', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'share_label'
							);
							?>
						</div>
						<?php self::reset_button( 'share' ); ?>
					</section>

					<section class="axcfs-dsec" id="sec-footer">
						<header><h2><?php esc_html_e( 'Footer share row', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'The slim row of share logos above your footer. It uses the share logo colors.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Alignment', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'footer_align' ),
								$s['footer_align'],
								array(
									'left'   => __( 'Left', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'center' => __( 'Center', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'right'  => __( 'Right', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'footer_align'
							);
							?>
						</div>
						<div class="axcfs-cc-grid">
							<?php self::color_field( $n( 'footer_bg' ), $s['footer_bg'], __( 'Row background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'footer_bg', 'none' => true ) ); ?>
						</div>
						<?php self::reset_button( 'footer' ); ?>
					</section>

					<section class="axcfs-dsec" id="sec-table">
						<header><h2><?php esc_html_e( 'Table and chart icon', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2><p><?php esc_html_e( 'The small round share icon on the corner of each table and chart.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></header>
						<div class="axcfs-cc-grid">
							<?php
							self::color_field( $n( 'table_bg' ), $s['table_bg'], __( 'Background', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'table_bg' ) );
							self::color_field( $n( 'table_fg' ), $s['table_fg'], __( 'Logo', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'table_fg' ) );
							self::color_field( $n( 'table_ring' ), $s['table_ring'], __( 'Border', 'axiomsmt-connect-follow-and-share-toolbox' ), array( 'key' => 'table_ring', 'none' => true, 'help' => __( 'The thin ring around the icon. White by default.', 'axiomsmt-connect-follow-and-share-toolbox' ) ) );
							?>
						</div>
						<div class="axcfs-dfield">
							<span class="axcfs-dfield__label"><?php esc_html_e( 'Corner', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span>
							<?php
							self::choice(
								$n( 'table_corner' ),
								$s['table_corner'],
								array(
									'left'  => __( 'Top left', 'axiomsmt-connect-follow-and-share-toolbox' ),
									'right' => __( 'Top right', 'axiomsmt-connect-follow-and-share-toolbox' ),
								),
								'table_corner'
							);
							?>
						</div>
						<?php self::reset_button( 'table' ); ?>
					</section>

					<?php do_action( 'axcfs_axiostyle_style_after' ); ?>

					<div class="axcfs-axs-bottom">
						<?php submit_button( __( 'Save design', 'axiomsmt-connect-follow-and-share-toolbox' ), 'primary button-hero', 'save_bottom', false ); ?>
						<button type="submit" name="reset_all" value="1" class="button-link axcfs-danger" data-axcfs-confirm="<?php esc_attr_e( 'Put every style setting on this tab back to the theme\'s look? The color theme and button size stay as they are.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>"><?php esc_html_e( 'Reset everything on this tab', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></button>
					</div>
				</div>

				<div class="axcfs-design__preview">
					<?php self::preview(); ?>
				</div>
			</div>
		</form>
		<?php
	}

	private static function reset_button( $section ) {
		printf(
			'<p class="axcfs-dsec__reset"><button type="submit" name="reset_section" value="%1$s" class="button-link" data-axcfs-confirm="%2$s">%3$s</button></p>',
			esc_attr( $section ),
			esc_attr__( 'Put this section back to the theme\'s look?', 'axiomsmt-connect-follow-and-share-toolbox' ),
			esc_html__( 'Reset this section', 'axiomsmt-connect-follow-and-share-toolbox' )
		);
	}

	/**
	 * The live preview: a small page drawn with the real front-end classes.
	 * Pro's Fine-tune tab shows it too.
	 */
	public static function preview() {
		$profiles = array_slice( array_keys( AXCFS_Settings::active_profiles() ), 0, 4 );
		if ( ! $profiles ) {
			$profiles = array( 'x', 'bluesky', 'facebook', 'instagram' );
		}
		$targets = array_slice( AXCFS_Settings::active_targets(), 0, 6 );
		if ( ! $targets ) {
			$targets = array( 'x', 'bluesky', 'facebook', 'linkedin', 'email', 'copy' );
		}
		$targets = array_values( array_diff( $targets, array( 'native' ) ) );
		$theme   = 'axcfs-theme-' . sanitize_html_class( AXCFS_Settings::get( 'theme' ) );
		$side    = AXCFS_Style::side();
		$label   = AXCFS_Settings::get( 'inline_label' );
		$classes = (string) apply_filters( 'axcfs_design_preview_classes', '' );
		?>
		<div class="axcfs-preview-wrap">
			<p class="axcfs-preview__title"><?php esc_html_e( 'Live preview', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span><?php esc_html_e( 'Hover the logos to try them.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span></p>
			<div class="axcfs-preview <?php echo esc_attr( $theme . ' ' . $classes ); ?>" id="axcfs-preview">
				<div class="axcfs-root axcfs-side-<?php echo esc_attr( $side . ' ' . AXCFS_Style::rail_classes() . ' ' . $theme ); ?>" id="axcfs-preview-root">
					<div class="axcfs-rail">
						<ul class="axcfs-rail__list">
							<?php foreach ( $profiles as $i => $key ) : ?>
								<li class="axcfs-rail__item axcfs-p-<?php echo esc_attr( $key ); ?><?php echo 0 === $i ? ' is-open' : ''; ?>">
									<span class="axcfs-rail__icon"><?php AXCFS_Platforms::the_icon( $key, 20 ); ?></span>
									<?php if ( 0 === $i ) : ?>
										<span class="axcfs-chip"><span class="axcfs-chip__label"><?php esc_html_e( '@yourname', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span><span class="axcfs-chip__cta"><?php esc_html_e( 'Follow', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
							<li class="axcfs-rail__sep"></li>
							<li class="axcfs-rail__item"><span class="axcfs-rail__share"><?php AXCFS_Platforms::the_icon( 'share', 20 ); ?></span></li>
							<li class="axcfs-rail__item"><span class="axcfs-rail__hide"><?php AXCFS_Platforms::the_icon( 'left', 16 ); ?></span></li>
						</ul>
					</div>
				</div>
				<div class="axcfs-preview__page">
					<div class="axcfs-preview__line is-title"></div>
					<div class="axcfs-preview__line"></div>
					<div class="axcfs-preview__line is-short"></div>
					<div class="axcfs-preview__table">
						<span class="axcfs-tshare axcfs-preview__tshare"><?php AXCFS_Platforms::the_icon( 'share', 15 ); ?></span>
						<div class="axcfs-preview__thead"></div>
						<div class="axcfs-preview__row"></div>
						<div class="axcfs-preview__row"></div>
					</div>
					<div class="axcfs-share axcfs-share--inline <?php echo esc_attr( $theme . ' ' . AXCFS_Style::share_classes( 'inline' ) ); ?>" id="axcfs-preview-share">
						<span class="axcfs-share__label"><?php echo esc_html( $label ? $label : __( 'Share this:', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?></span>
						<ul class="axcfs-share__list">
							<?php foreach ( $targets as $key ) : ?>
								<li><span class="axcfs-btn axcfs-p-<?php echo esc_attr( $key ); ?>"><?php AXCFS_Platforms::the_icon( $key, 18 ); ?><span class="axcfs-btn__label"><?php echo esc_html( AXCFS_Platforms::share()[ $key ]['name'] ); ?></span></span></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="axcfs-footer-row <?php echo esc_attr( AXCFS_Style::footer_class() ); ?>" id="axcfs-preview-footer">
					<div class="axcfs-share axcfs-share--footer <?php echo esc_attr( $theme ); ?>">
						<ul class="axcfs-share__list">
							<?php foreach ( $targets as $key ) : ?>
								<li><span class="axcfs-btn axcfs-p-<?php echo esc_attr( $key ); ?>"><?php AXCFS_Platforms::the_icon( $key, 16 ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<?php do_action( 'axcfs_design_preview_after' ); ?>
			</div>
		</div>
		<?php
	}

	/* ---------------- Fine-tune tab without Pro ---------------- */

	private static function finetune_promo() {
		$url  = AXCFS_PRO_URL;
		$rows = array(
			__( 'Padding boxes (top, right, bottom, left) for the floating bar, share rows and footer row', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Exact position: distance from the screen edge and along it, in pixels', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Logo and button sizes, icon size, gaps between logos', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Corner roundness, border width and shadow strength', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Mouse-over colors, Follow chip colors and label text color and size', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Separate colors for inline buttons, the footer row and the phone share bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Button shapes, outline style, hover effects, names next to icons and dark mode', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'Colors typed as hex or RGB, all shown in the same live preview', 'axiomsmt-connect-follow-and-share-toolbox' ),
		);
		?>
		<div class="axcfs-axs-promo">
			<div class="axcfs-axs-promo-text">
				<h3><?php esc_html_e( 'Set every size and position to the pixel', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span class="axcfs-axs-pro">PRO</span></h3>
				<p><?php esc_html_e( 'The Style tab covers colors and layout. Fine-tune, part of Pro, lets you type exact numbers:', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
				<ul>
					<?php foreach ( $rows as $row ) : ?>
						<li><?php echo esc_html( $row ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $url ) : ?>
					<p><a class="button button-primary button-hero" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Fine-tune with Pro', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span aria-hidden="true">↗</span></a></p>
				<?php endif; ?>
			</div>
			<figure class="axcfs-axs-promo-sample axcfs-ft-sample" aria-label="<?php esc_attr_e( 'Example of the Fine-tune settings', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
				<figcaption><strong><?php esc_html_e( 'Floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></strong><span><?php esc_html_e( 'Example', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span></figcaption>
				<div class="axcfs-ft-sample__body">
					<div class="axcfs-ft-sample__row"><b><?php esc_html_e( 'Padding', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></b><span class="axcfs-ft-sample__box"><i>10</i><i>6</i><i>4</i><i>6</i></span><small>px</small></div>
					<div class="axcfs-ft-sample__row"><b><?php esc_html_e( 'From the edge', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></b><span class="axcfs-ft-sample__one"><i>12</i></span><small>px</small></div>
					<div class="axcfs-ft-sample__row"><b><?php esc_html_e( 'Gap between logos', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></b><span class="axcfs-ft-sample__one"><i>8</i></span><small>px</small></div>
					<div class="axcfs-ft-sample__row"><b><?php esc_html_e( 'Corners', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></b><span class="axcfs-ft-sample__one"><i>18</i></span><small>px</small></div>
					<div class="axcfs-ft-sample__row"><b><?php esc_html_e( 'Mouse-over', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></b><span class="axcfs-ft-sample__one is-wide"><i>#1f51ff</i></span><span class="axcfs-ft-sample__one is-wide"><i>31, 81, 255</i></span></div>
				</div>
			</figure>
		</div>
		<?php
	}

	/* ---------------- Selectors tab ---------------- */

	public static function selectors_tab( $blocks ) {
		$total = 0;
		foreach ( $blocks as $b ) {
			$total += count( self::selectors( $b['css'] ) );
		}
		?>
		<div class="axcfs-axs-help">
			<h3><?php esc_html_e( 'What is a selector?', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h3>
			<p><?php esc_html_e( 'A selector is the name CSS uses to pick which part of the page a style applies to. Most here are class names that start with a dot, like .axcfs-rail, which is the floating bar.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'Find the part you want to change in the list below. Type in the search box to narrow it down.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
				<li><?php esc_html_e( 'Click a selector to copy it, then use it in Appearance > Customize > Additional CSS (or the CSS tab with Pro).', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
				<li><?php esc_html_e( 'Not sure which part is which? Right-click it on your site, choose Inspect, and look for a class starting with "axcfs-". Then search for it here.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
			</ol>
			<?php if ( ! self::has_editor() ) : ?>
				<p class="axcfs-axs-help-pro">
					<?php esc_html_e( 'With Pro, the CSS tab shows the styles for each of these parts in its own small box, with tips, a Save button and a Reset button.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>
					<a href="<?php echo esc_url( self::url( 'css' ) ); ?>"><?php esc_html_e( 'See how it works', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></a>
				</p>
			<?php endif; ?>
		</div>

		<div class="axcfs-axs-bar">
			<label class="screen-reader-text" for="axcfs-axs-search"><?php esc_html_e( 'Search selectors', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label>
			<input type="search" id="axcfs-axs-search" class="axcfs-axs-search" placeholder="<?php esc_attr_e( 'Search: bar, share, chip, .axcfs-btn, color…', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>" data-scope=".axcfs-axs-sel-group">
			<span class="axcfs-axs-count" aria-live="polite">
				<?php
				/* translators: %d: number of selectors */
				echo esc_html( sprintf( _n( '%d selector', '%d selectors', $total, 'axiomsmt-connect-follow-and-share-toolbox' ), $total ) );
				?>
			</span>
		</div>

		<div class="axcfs-axs-jump">
			<?php foreach ( $blocks as $b ) : ?>
				<a href="#sel-<?php echo esc_attr( $b['id'] ); ?>"><?php echo esc_html( $b['title'] ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $blocks as $b ) : ?>
			<section class="axcfs-axs-sel-group" id="sel-<?php echo esc_attr( $b['id'] ); ?>">
				<header>
					<h3><?php echo esc_html( $b['title'] ); ?></h3>
					<?php if ( $b['where'] ) : ?>
						<p class="axcfs-axs-where"><?php echo esc_html( $b['where'] ); ?></p>
					<?php endif; ?>
				</header>
				<table class="axcfs-axs-sel-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Selector', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th>
							<th scope="col"><?php esc_html_e( 'What it styles', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( self::selectors( $b['css'] ) as $sel ) : ?>
							<tr data-search="<?php echo esc_attr( strtolower( $sel . ' ' . self::note( $b, $sel ) . ' ' . $b['title'] ) ); ?>">
								<td><button type="button" class="axcfs-axs-copy" data-copy="<?php echo esc_attr( $sel ); ?>"><code><?php echo esc_html( $sel ); ?></code></button></td>
								<td><?php echo esc_html( self::note( $b, $sel ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endforeach; ?>
		<p class="axcfs-axs-none" hidden><?php esc_html_e( 'Nothing matches that search.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<?php
	}

	/**
	 * What a selector styles: its own note, or a note built from its parts when it has none.
	 */
	public static function note( $block, $sel ) {
		$notes = $block['notes'];
		if ( isset( $notes[ $sel ] ) ) {
			return $notes[ $sel ];
		}
		if ( preg_match( '/^(.+?)(:hover|:focus|:focus-visible|\[aria-expanded="true"\])$/', $sel, $m ) && isset( $notes[ $m[1] ] ) ) {
			/* translators: %s: what the item is */
			return sprintf( __( 'Mouse-over or active look of: %s', 'axiomsmt-connect-follow-and-share-toolbox' ), lcfirst( $notes[ $m[1] ] ) );
		}
		if ( preg_match( '/^(.+?)\.is-([a-z-]+)$/', $sel, $m ) && isset( $notes[ $m[1] ] ) ) {
			/* translators: 1: what the item is, 2: a state such as "open" or "done" */
			return sprintf( __( '%1$s, when it is %2$s', 'axiomsmt-connect-follow-and-share-toolbox' ), $notes[ $m[1] ], str_replace( '-', ' ', $m[2] ) );
		}
		if ( preg_match( '/^(.*?)\s*(>\s*)?([a-z0-9]+|\[[^\]]+\]|::?[a-z-]+.*|\.[a-z0-9_-]+)$/i', $sel, $m ) && isset( $notes[ trim( $m[1] ) ] ) ) {
			/* translators: 1: an HTML tag or part such as "img", 2: what the parent is */
			return sprintf( __( 'The %1$s inside: %2$s', 'axiomsmt-connect-follow-and-share-toolbox' ), trim( $m[3] ), lcfirst( $notes[ trim( $m[1] ) ] ) );
		}
		/* translators: %s: name of the part of the page */
		return sprintf( __( 'Part of: %s', 'axiomsmt-connect-follow-and-share-toolbox' ), $block['title'] );
	}

	/* ---------------- CSS tab without Pro ---------------- */

	public static function css_promo( $blocks ) {
		$examples = array_values(
			array_filter(
				$blocks,
				function ( $b ) {
					return 'share' === $b['id'];
				}
			)
		);
		$examples = $examples ? $examples : array_slice( $blocks, 0, 1 );
		$url      = AXCFS_PRO_URL;
		?>
		<div class="axcfs-axs-promo">
			<div class="axcfs-axs-promo-text">
				<h3><?php esc_html_e( 'Edit the styles one small block at a time', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span class="axcfs-axs-pro">PRO</span></h3>
				<p><?php esc_html_e( 'The AxioStyle CSS editor comes with Pro. Instead of one long stylesheet, you get the CSS for each part of the bar and buttons in its own labeled box:', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'A plain-English name for every block, like "Share buttons"', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Tips under each box, like "change border-radius to make the buttons square"', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Type your changes right in the box', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Save one box, or Save all at the top or bottom of the page', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Reset any box back to the plugin\'s original CSS in one click', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Your changes survive plugin updates', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
				</ul>
				<?php if ( $url ) : ?>
					<p><a class="button button-primary button-hero" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get AxioStyle with Pro', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span aria-hidden="true">↗</span></a></p>
				<?php endif; ?>
				<p class="description"><?php esc_html_e( 'The Style and Selectors tabs are free.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <a href="<?php echo esc_url( self::url( 'selectors' ) ); ?>"><?php esc_html_e( 'Open Selectors', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></a></p>
			</div>
			<?php foreach ( $examples as $b ) : ?>
				<figure class="axcfs-axs-promo-sample" aria-label="<?php esc_attr_e( 'Example block', 'axiomsmt-connect-follow-and-share-toolbox' ); ?>">
					<figcaption><strong><?php echo esc_html( $b['title'] ); ?></strong><span><?php echo esc_html( $b['where'] ); ?></span></figcaption>
					<pre><?php echo esc_html( $b['css'] ); ?></pre>
					<?php if ( $b['hints'] ) : ?>
						<p class="axcfs-axs-hint"><?php echo esc_html( $b['hints'][0] ); ?></p>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* ---------------- Block names, tips and selector notes ---------------- */

	public static function texts() {
		return array(
			'tokens'       => array(
				'title' => __( 'Theme colors and sizes', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Used by every part below', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'Starting values for the color variables. The color theme you pick replaces them, so editing here only matters if something loads before the theme colors.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change --axcfs-shadow to make every shadow softer or stronger, for example 0 4px 12px rgba(0, 0, 0, .12).', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'To change colors, use the Style tab instead: it works with every theme.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					':root' => __( 'The whole page: holds the --axcfs- color and size variables', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'resets'       => array(
				'title' => __( 'Theme resets', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Buttons, links and lists inside the bar and share rows', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'Many themes style every button and list. These rules undo that inside the plugin\'s parts so they look the same on any theme, and add a keyboard focus ring.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change outline on the :focus rules to restyle the ring keyboard users see.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Leave the rest alone unless your theme still leaks bullets or underlines into the bar.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-root button'     => __( 'Buttons in the floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share button'    => __( 'Buttons in share rows', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu button'     => __( 'Buttons in the share menu', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'button.axcfs-tshare'    => __( 'The table and chart share icon', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root a'          => __( 'Links in the floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share a'         => __( 'Links in share rows', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu a'          => __( 'Links in the share menu', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root ul'         => __( 'Lists in the floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share ul'        => __( 'Lists in share rows', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root li'         => __( 'List items in the floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share li'        => __( 'List items in share rows', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root li::before' => __( 'Bullets some themes add (removed)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share li::before' => __( 'Bullets some themes add (removed)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-ico'             => __( 'Every logo icon (SVG)', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'rail'         => array(
				'title' => __( 'Floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the bar on the side of the screen', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The bar box itself: where it sits, its background, border, corners and shadow, and the list of logos inside it.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Raise the 14px in border-radius for rounder corners, or set it to 0 for a square bar.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change gap on .axcfs-rail__list to put more space between the logos.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Raise z-index on .axcfs-rail if a sticky header covers the bar.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-rail'                => __( 'The floating bar box', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-left .axcfs-rail' => __( 'The bar when it is on the left edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-right .axcfs-rail' => __( 'The bar when it is on the right edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail__list'          => __( 'The list of logos inside the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail__item'          => __( 'One spot in the bar (a logo with its Follow chip)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail__sep'           => __( 'The thin line between the follow logos and the share button', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'rail-logos'   => array(
				'title' => __( 'Follow logos and share button in the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: each logo in the floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The tile behind each follow logo, its colors and mouse-over ring, the filled share button and the small hide arrow.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change border-radius on .axcfs-rail__icon to 50% for round logo tiles.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change the .45 in the .axcfs-rail .axcfs-ico size to make logos bigger or smaller inside their tiles.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Remove the box-shadow line in the :hover rule if you don\'t want the ring on mouse-over.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-root .axcfs-rail__icon'  => __( 'A follow logo tile in the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-rail__share' => __( 'The share button in the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail__item.is-open .axcfs-rail__icon' => __( 'A logo while its Follow chip is open', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail__item:hover .axcfs-rail__icon'   => __( 'A logo while the mouse is over it', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-theme-brand .axcfs-rail__item:hover .axcfs-rail__icon' => __( 'Mouse-over look with the Brand colors theme', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-theme-brand .axcfs-rail__item.is-open .axcfs-rail__icon' => __( 'Open look with the Brand colors theme', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-rail__hide'  => __( 'The small arrow that hides the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail .axcfs-ico'         => __( 'Logo size inside the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-rail .axcfs-rail__hide .axcfs-ico' => __( 'Size of the hide arrow', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'rail-layout'  => array(
				'title' => __( 'Floating bar layouts', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the bar in the middle or bottom of a side, or across the top or bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'Rules for the layout choices on the Style tab: middle or bottom of a side, horizontal along the top or bottom edge, and a bar that floats away from the edge.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change the 24px on the halign rules to move a horizontal bar further from the corner.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change the 32px in the admin-bar rule if your theme\'s top toolbar is a different height.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-valign-middle .axcfs-rail'          => __( 'A side bar centered top to bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-valign-middle .axcfs-tab'           => __( 'The edge tab of a centered side bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-valign-bottom .axcfs-rail'          => __( 'A side bar near the bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-valign-bottom .axcfs-tab'           => __( 'The edge tab of a side bar near the bottom', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-floating .axcfs-rail'    => __( 'A bar moved away from the edge (rounded on all corners)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h .axcfs-rail'    => __( 'A horizontal bar along the bottom edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h.axcfs-edge-top .axcfs-rail' => __( 'A horizontal bar along the top edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'body.admin-bar .axcfs-root.axcfs-layout-h.axcfs-edge-top .axcfs-rail' => __( 'A top bar, moved below the WordPress toolbar when you are logged in', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h.axcfs-floating .axcfs-rail' => __( 'A horizontal bar moved away from the edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h.axcfs-halign-start .axcfs-rail' => __( 'A horizontal bar on the left', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h.axcfs-halign-end .axcfs-rail' => __( 'A horizontal bar on the right', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-layout-h .axcfs-rail__list'         => __( 'The logos of a horizontal bar, side by side', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-layout-h .axcfs-rail__item'         => __( 'One spot in a horizontal bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-layout-h .axcfs-rail__sep'          => __( 'The upright divider line in a horizontal bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h .axcfs-rail__hide' => __( 'The hide arrow in a horizontal bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'chip'         => array(
				'title' => __( 'Follow chip', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the bubble with your @name and a Follow button that slides out of a logo', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The pill that opens next to a logo on mouse-over, the Follow (or Join) button inside it, and where it opens for each bar layout.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change border-radius on .axcfs-chip to 10px for a less rounded bubble.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change font-size on .axcfs-chip to make the @name bigger or smaller.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Delete the animation line on .axcfs-chip to show it without the slide.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-chip'                     => __( 'The Follow chip', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-left .axcfs-chip'    => __( 'The chip when the bar is on the left', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-right .axcfs-chip'   => __( 'The chip when the bar is on the right', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-chip::before'             => __( 'An invisible bridge so the chip stays open while the mouse moves onto it', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-layout-h .axcfs-chip'     => __( 'The chip of a horizontal bar (opens above)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-layout-h.axcfs-edge-top .axcfs-chip' => __( 'The chip of a top bar (opens below)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-chip__cta'    => __( 'The Follow button in the chip', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-cta'                      => __( 'Follow buttons (chip and phone menu)', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'tab'          => array(
				'title' => __( 'Edge tab', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the small tab that brings the bar back, and the tab on phones', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'After a visitor hides the bar, and on small screens, a slim tab sits on the edge. Tapping it opens the bar or the phone menu.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change width and height on .axcfs-root .axcfs-tab to make the tab easier to tap.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-root .axcfs-tab'        => __( 'The edge tab', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-left .axcfs-tab'   => __( 'The tab on the left edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-side-right .axcfs-tab'  => __( 'The tab on the right edge', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.axcfs-layout-h .axcfs-tab' => __( 'The tab of a horizontal bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.is-collapsed .axcfs-rail' => __( 'The bar after a visitor hides it', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root.is-collapsed .axcfs-tab'  => __( 'The tab after a visitor hides the bar', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'drawer'       => array(
				'title' => __( 'Phone menu', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site on phones: the panel that opens from the edge tab', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'A list of your profiles with Follow buttons and a big Share this page button, for screens too small for the bar.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change width on .axcfs-drawer for a wider or narrower menu.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change height on .axcfs-root .axcfs-drawer__row for taller rows.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-drawer'               => __( 'The phone menu panel', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__head'         => __( 'Its heading line', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__title'        => __( 'The "Follow us" title', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-drawer__close' => __( 'The close button', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__list'         => __( 'The list of profiles', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-drawer__row' => __( 'One profile row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__brand'        => __( 'The logo and name in a row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__ico'          => __( 'The logo tile in a row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer__row .axcfs-cta' => __( 'The Follow button in a row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root .axcfs-drawer__share' => __( 'The Share this page button', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer[hidden]'       => __( 'The menu while closed', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'share'        => array(
				'title' => __( 'Share buttons', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: share rows above or below posts, the shortcode and block, and the footer row', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The row of share logos, its "Share this:" label, each round button, and the mouse-over look.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change border-radius on .axcfs-share .axcfs-btn to 8px for rounded squares.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change gap on .axcfs-share__list to space the buttons further apart.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Delete the transform line in the :hover rule to stop the small lift on mouse-over.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-share'                  => __( 'A row of share buttons with its label', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share__label'           => __( 'The "Share this:" label', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share__list'            => __( 'The list of share buttons', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share .axcfs-btn'       => __( 'One share button', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share .axcfs-btn .axcfs-ico' => __( 'The logo inside a share button', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-theme-brand.axcfs-share .axcfs-btn:hover' => __( 'Mouse-over look with the Brand colors theme', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-theme-brand.axcfs-share .axcfs-btn:focus-visible' => __( 'Keyboard focus look with the Brand colors theme', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share .axcfs-btn.is-done' => __( 'A button just after it was used (for example Copy link)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share li[hidden]'       => __( 'Buttons kept hidden (the phone Share button on computers)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-btn__label'             => __( 'The platform name next to a logo (shown with Pro\'s labels option)', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'share-layout' => array(
				'title' => __( 'Share button layouts', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: share rows set to vertical, centered or right, or with the label above or hidden', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'Rules for the share layout choices on the Style tab.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Add gap: 12px to .axcfs-share--stack .axcfs-share__list for more room in a vertical list.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-share--stack .axcfs-share__list' => __( 'Share buttons in a vertical list', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--label-above'              => __( 'A share row with the label above the buttons', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--label-hidden .axcfs-share__label' => __( 'The label when it is hidden', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--align-center'             => __( 'A centered share row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--align-center .axcfs-share__list' => __( 'The buttons of a centered row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--align-right'              => __( 'A right-aligned share row', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-share--align-right .axcfs-share__list' => __( 'The buttons of a right-aligned row', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'footer-row'   => array(
				'title' => __( 'Footer share row', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the slim row of share logos above the footer', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The strip that holds the footer share buttons: its padding, background, top line and button size.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change padding on .axcfs-footer-row for a taller or slimmer strip.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change the 36px on .axcfs-footer-row .axcfs-share for bigger footer buttons.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-footer-row'                => __( 'The footer share strip', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-footer-row .axcfs-share'   => __( 'The buttons row inside it', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-footer-row--left .axcfs-share'  => __( 'Footer buttons set to the left', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-footer-row--right .axcfs-share' => __( 'Footer buttons set to the right', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'table-icon'   => array(
				'title' => __( 'Table and chart share icon', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the round icon on the corner of each table and chart', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'It floats over the corner, takes no space and never changes the table\'s size.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change width and height (30px) for a bigger icon.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change border-radius to 8px for a rounded square icon.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'button.axcfs-tshare.axcfs-tshare' => __( 'The table and chart share icon', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'button.axcfs-tshare.axcfs-tshare::before' => __( 'Its larger invisible touch area', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-tshare .axcfs-ico'         => __( 'The share symbol inside it', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'arrived'      => array(
				'title' => __( 'Shared table highlight', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: when someone opens a link to one table, it gets a short outline', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'The outline that shows which table a shared link pointed to, then fades away.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change the 1.6s in transition to keep the outline longer before it fades.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-arrived'                       => __( 'The table a shared link points to', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-arrived.axcfs-arrived--fade'   => __( 'The same table as the outline fades', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'menu'         => array(
				'title' => __( 'Share menu', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Your site: the small menu that opens from the bar\'s share button and the table icon', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'A white card listing every share option. Its logo circles use the share logo colors from the Style tab.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Change width on .axcfs-menu for a wider menu.', 'axiomsmt-connect-follow-and-share-toolbox' ),
					__( 'Change background and color on .axcfs-menu for a dark menu (also change the item colors).', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-menu'                   => __( 'The share menu card', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu[hidden]'           => __( 'The menu while closed', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu__head'             => __( 'Its heading line', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu__title'            => __( 'The "Share this page" title', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu button.axcfs-menu__close' => __( 'The close button', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu .axcfs-menu__item' => __( 'One share option', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu button.axcfs-menu__item' => __( 'Share options that are buttons (Copy link)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu__ico'              => __( 'The logo circle of an option', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
			'motion-print' => array(
				'title' => __( 'Reduced motion and printing', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'where' => __( 'Visitors who turn off animations, and printed pages', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'desc'  => __( 'Turns off the slide and fade animations for visitors who ask for less motion, and hides the bar and buttons when a page is printed.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				'hints' => array(
					__( 'Remove .axcfs-share from the print rule if you want share rows on printed pages.', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
				'sel'   => array(
					'.axcfs-chip'   => __( 'The Follow chip (no animation)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-drawer' => __( 'The phone menu (no animation)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-menu'   => __( 'The share menu (no animation)', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'.axcfs-root'   => __( 'The floating bar (hidden when printing)', 'axiomsmt-connect-follow-and-share-toolbox' ),
				),
			),
		);
	}
}
