<?php
/**
 * Settings screen: tabs, live preview, notices.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Admin {

	const TD   = 'axiomsmt-connect-follow-and-share-toolbox';
	const PAGE = 'axcfs';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'AxiomSMT Connect, Follow, and Share Toolbox', 'axiomsmt-connect-follow-and-share-toolbox' ),
			__( 'AxiomSMT Connect', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'manage_options',
			'axcfs',
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'axcfs_group',
			AXCFS_Settings::OPTION,
			array( 'sanitize_callback' => array( 'AXCFS_Settings', 'sanitize' ) )
		);
	}

	public static function assets( $hook ) {
		if ( 'settings_page_axcfs' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'axcfs-admin', AXCFS_URL . 'assets/css/admin.css', array(), AXCFS_VERSION );
		wp_enqueue_script( 'axcfs-admin', AXCFS_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), AXCFS_VERSION, true );
	}

	public static function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( defined( 'SOCN_VERSION' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'AxiomSMT Connect replaces Social Connection. Your settings were imported, and links shared earlier keep working. Please deactivate Social Connection so the two do not show twice.', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------------ */

	private static function name( $key ) {
		return AXCFS_Settings::OPTION . '[' . $key . ']';
	}

	private static function checkbox( $key, $label ) {
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( self::name( $key ) ),
			checked( 1, (int) AXCFS_Settings::get( $key ), false ),
			esc_html( $label )
		);
	}

	private static function radios( $key, $options ) {
		$current = AXCFS_Settings::get( $key );
		foreach ( $options as $value => $label ) {
			printf(
				'<label class="axcfs-radio"><input type="radio" name="%1$s" value="%2$s" %3$s> %4$s</label>',
				esc_attr( self::name( $key ) ),
				esc_attr( $value ),
				checked( $value, $current, false ),
				esc_html( $label )
			);
		}
	}

	private static function post_type_boxes( $key ) {
		$selected = (array) AXCFS_Settings::get( $key );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			printf(
				'<label class="axcfs-radio"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label>',
				esc_attr( self::name( $key ) ),
				esc_attr( $type->name ),
				checked( in_array( $type->name, $selected, true ), true, false ),
				esc_html( $type->labels->name )
			);
		}
	}

	public static function tabs() {
		$tabs = array(
			'profiles'   => __( 'Profiles', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'placements' => __( 'Placements', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'sharing'    => __( 'Sharing', 'axiomsmt-connect-follow-and-share-toolbox' ),
			'seo'        => __( 'SEO', 'axiomsmt-connect-follow-and-share-toolbox' ),
		);
		$tabs = apply_filters( 'axcfs_admin_tabs', $tabs );
		if ( ! defined( 'AXCFS_PRO_VERSION' ) ) {
			$tabs['pro'] = __( 'Go Pro', 'axiomsmt-connect-follow-and-share-toolbox' );
		}
		return $tabs;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which screen to show.
		$support = isset( $_GET['tab'] ) && 'support' === $_GET['tab'];
		?>
		<div class="wrap axcfs-wrap">
			<h1><?php esc_html_e( 'AxiomSMT Connect, Follow, and Share Toolbox', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h1>
			<?php
			if ( $support ) {
				echo '<nav class="nav-tab-wrapper" style="margin-bottom:16px;"><a class="nav-tab" href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</a><a class="nav-tab nav-tab-active" href="#">' . esc_html__( 'Support', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</a></nav>';
				AXCFS_Support::page();
				echo '</div>';
				return;
			}
			?>
			<?php if ( get_option( 'axcfs_imported_legacy' ) ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Your Social Connection settings were imported. Inline buttons and the footer share row start off so your site looks the same; turn them on under Placements.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></div>
				<?php delete_option( 'axcfs_imported_legacy' ); // Shown once. ?>
			<?php endif; ?>
			<nav class="nav-tab-wrapper axcfs-tabs" role="tablist">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="#<?php echo esc_attr( $key ); ?>" class="nav-tab" role="tab" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( AXCFS_AxioStyle::url() ); ?>" class="nav-tab axcfs-design-tab"><?php esc_html_e( 'Design', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span class="dashicons dashicons-art" aria-hidden="true"></span></a>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::PAGE . '&tab=support' ) ); ?>" class="axcfs-support-tab" style="float:left;margin-left:.5em;padding:5px 10px;font-size:14px;line-height:1.71428571;font-weight:600;text-decoration:none;color:#50575e;border:1px solid #c3c4c7;border-bottom:none;background:#dcdcde;"><?php esc_html_e( 'Support', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></a>
			</nav>
			<form method="post" action="options.php" class="axcfs-form">
				<?php settings_fields( 'axcfs_group' ); ?>
				<?php
				foreach ( array_keys( $tabs ) as $key ) {
					echo '<section class="axcfs-panel" id="axcfs-tab-' . esc_attr( $key ) . '" data-panel="' . esc_attr( $key ) . '" role="tabpanel">';
					$method = 'tab_' . $key;
					if ( method_exists( __CLASS__, $method ) ) {
						self::$method();
					}
					do_action( 'axcfs_admin_tab_' . $key );
					echo '</section>';
				}
				?>
				<div class="axcfs-submit"><?php submit_button(); ?></div>
			</form>
		</div>
		<?php
	}

	/* ---------------- Profiles ---------------- */

	private static function tab_profiles() {
		$s         = AXCFS_Settings::get();
		$platforms = AXCFS_Platforms::follow();
		$order     = array_unique( array_merge( (array) $s['profile_order'], array_keys( $platforms ) ) );
		?>
		<p class="axcfs-lead"><?php esc_html_e( 'Paste the link to each profile you want in the floating bar. Empty ones are hidden. Drag rows to change the order.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<input type="hidden" id="axcfs-profile-order" name="<?php echo esc_attr( self::name( 'profile_order' ) ); ?>" value="<?php echo esc_attr( implode( ',', $order ) ); ?>">
		<table class="widefat striped axcfs-profiles">
			<thead><tr><th class="axcfs-drag-col"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></span></th><th><?php esc_html_e( 'Platform', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><th><?php esc_html_e( 'Profile link', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><th><?php esc_html_e( 'Label (optional)', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th></tr></thead>
			<tbody id="axcfs-profile-rows">
			<?php foreach ( $order as $key ) : ?>
				<?php
				if ( ! isset( $platforms[ $key ] ) ) {
					continue;
				}
				$p = $platforms[ $key ];
				?>
				<tr data-key="<?php echo esc_attr( $key ); ?>">
					<td class="axcfs-drag-col"><span class="dashicons dashicons-menu axcfs-handle" aria-hidden="true"></span></td>
					<th scope="row"><span class="axcfs-plat axcfs-theme-brand"><span class="axcfs-menu__ico axcfs-p-<?php echo esc_attr( $key ); ?>"><?php AXCFS_Platforms::the_icon( $key, 15 ); ?></span><?php echo esc_html( $p['name'] ); ?></span></th>
					<td><input type="url" class="regular-text" placeholder="<?php echo esc_attr( $p['placeholder'] ); ?>" aria-label="<?php echo esc_attr( $p['name'] ); ?>" name="<?php echo esc_attr( self::name( 'profiles' ) . '[' . $key . '][url]' ); ?>" value="<?php echo esc_attr( $s['profiles'][ $key ]['url'] ); ?>"></td>
					<td><input type="text" class="regular-text" placeholder="<?php echo esc_attr( AXCFS_Settings::label_from_url( $key, $p['placeholder'], $p['name'] ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s platform */ __( '%s label', 'axiomsmt-connect-follow-and-share-toolbox' ), $p['name'] ) ); ?>" name="<?php echo esc_attr( self::name( 'profiles' ) . '[' . $key . '][label]' ); ?>" value="<?php echo esc_attr( $s['profiles'][ $key ]['label'] ); ?>"></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Discord: use an invite link set to never expire with no use limit, or it stops working after 7 days.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<?php
	}

	/* ---------------- Placements ---------------- */

	private static function tab_placements() {
		$s = AXCFS_Settings::get();
		?>
		<h2><?php esc_html_e( 'Floating bar', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Show', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::checkbox( 'rail_enabled', __( 'Show the floating follow and share bar on every page', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Position and look', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><a class="button" href="<?php echo esc_url( AXCFS_AxioStyle::url( 'style' ) ); ?>"><?php esc_html_e( 'Open Design', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></a><p class="description"><?php esc_html_e( 'Choose the screen edge, vertical or horizontal layout, alignment and colors on the Design page.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><label for="axcfs-top"><?php esc_html_e( 'Distance from top', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-top" type="number" min="0" class="small-text" name="<?php echo esc_attr( self::name( 'rail_top' ) ); ?>" value="<?php echo esc_attr( $s['rail_top'] ); ?>"> px</td></tr>
			<tr><th scope="row"><label for="axcfs-bp"><?php esc_html_e( 'Full bar from', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-bp" type="number" min="320" class="small-text" name="<?php echo esc_attr( self::name( 'rail_breakpoint' ) ); ?>" value="<?php echo esc_attr( $s['rail_breakpoint'] ); ?>"> px<p class="description"><?php esc_html_e( 'Narrower screens get a slim edge tab with a slide-out drawer, so the bar never covers content.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><label for="axcfs-ex"><?php esc_html_e( 'Hide on page IDs', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-ex" type="text" class="regular-text" placeholder="12, 345" name="<?php echo esc_attr( self::name( 'rail_exclude_ids' ) ); ?>" value="<?php echo esc_attr( $s['rail_exclude_ids'] ); ?>"></td></tr>
		</table>

		<h2><?php esc_html_e( 'Footer share row', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Show', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::checkbox( 'footer_enabled', __( 'One slim row of share icons above the footer', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Placement', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td>
			<?php
			self::radios(
				'footer_placement',
				array(
					'auto'   => __( 'Automatic', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'manual' => __( 'I will place the [axcfs_share] shortcode or Share Buttons block myself', 'axiomsmt-connect-follow-and-share-toolbox' ),
				)
			);
			?>
			</td></tr>
		</table>

		<h2><?php esc_html_e( 'Inline share buttons', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Position', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td>
			<?php
			self::radios(
				'inline_position',
				array(
					'none'  => __( 'Off', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'above' => __( 'Above content', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'below' => __( 'Below content', 'axiomsmt-connect-follow-and-share-toolbox' ),
					'both'  => __( 'Both', 'axiomsmt-connect-follow-and-share-toolbox' ),
				)
			);
			?>
			</td></tr>
			<tr><th scope="row"><label for="axcfs-il"><?php esc_html_e( 'Label', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-il" type="text" class="regular-text" name="<?php echo esc_attr( self::name( 'inline_label' ) ); ?>" value="<?php echo esc_attr( $s['inline_label'] ); ?>"><p class="description"><?php esc_html_e( 'Shown before the buttons. Leave empty for none.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Show on', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::post_type_boxes( 'inline_post_types' ); ?></td></tr>
		</table>

		<h2><?php esc_html_e( 'Tables and charts', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Share icon', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::checkbox( 'tables_enabled', __( 'Add a small round share icon to the corner of every table', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?><p class="description"><?php esc_html_e( 'The icon floats over the corner and takes no space, so tables keep their exact size.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Show on', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::post_type_boxes( 'table_post_types' ); ?></td></tr>
			<tr><th scope="row"><label for="axcfs-cc"><?php esc_html_e( 'Chart CSS classes', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-cc" type="text" class="large-text" placeholder="my-chart, stats-widget" name="<?php echo esc_attr( self::name( 'chart_classes' ) ); ?>" value="<?php echo esc_attr( $s['chart_classes'] ); ?>"><p class="description"><?php esc_html_e( 'Tables are found automatically. List the outer CSS class of any chart or custom block that should get a share icon too. Elements with a data-axcfs-share attribute are included as well.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><label for="axcfs-xc"><?php esc_html_e( 'Skip CSS classes', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-xc" type="text" class="large-text" placeholder="layout-table" name="<?php echo esc_attr( self::name( 'exclude_classes' ) ); ?>" value="<?php echo esc_attr( $s['exclude_classes'] ); ?>"><p class="description"><?php esc_html_e( 'WooCommerce tables, calendars, layout tables and anything with the axcfs-no-share class are always skipped.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
		</table>
		<?php
	}

	/* ---------------- Sharing ---------------- */

	private static function tab_sharing() {
		$s = AXCFS_Settings::get();
		?>
		<h2><?php esc_html_e( 'Share to', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
		<p class="axcfs-lead"><?php esc_html_e( 'These appear in the share menus, the inline buttons and the footer row.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<div class="axcfs-targets axcfs-theme-brand">
			<?php foreach ( AXCFS_Platforms::share() as $key => $t ) : ?>
				<label class="axcfs-target">
					<input type="checkbox" name="<?php echo esc_attr( self::name( 'share_targets' ) ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $s['share_targets'], true ) ); ?>>
					<span class="axcfs-menu__ico axcfs-p-<?php echo esc_attr( $key ); ?>"><?php AXCFS_Platforms::the_icon( $key, 15 ); ?></span>
					<span><?php echo esc_html( $t['label'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<p class="description"><?php esc_html_e( '"More options" opens the device\'s own share menu (texts, Instagram, Discord and other apps) and only appears where the browser supports it.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="axcfs-via"><?php esc_html_e( 'X handle for "via"', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td>@<input id="axcfs-via" type="text" class="regular-text" name="<?php echo esc_attr( self::name( 'x_via' ) ); ?>" value="<?php echo esc_attr( $s['x_via'] ); ?>"><p class="description"><?php esc_html_e( 'Adds "via @yourhandle" to posts shared on X.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Tracking', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::checkbox( 'utm_enabled', __( 'Tag shared links so Google Analytics shows which platform brought each visitor', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?><br><?php self::checkbox( 'ga_events', __( 'Send share and follow clicks to my Google Analytics as events (only if this site already uses Google Analytics or Google Tag Manager)', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?><p class="description"><?php esc_html_e( 'Off by default. The plugin never loads Google Analytics itself; it only adds events to the Analytics your site already runs.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p></td></tr>
		</table>
		<?php
	}

	/* ---------------- SEO ---------------- */

	private static function tab_seo() {
		$s       = AXCFS_Settings::get();
		$example = home_url( '/' . $s['share_base'] . '/123/a1b2c3d4/table-title/' );
		?>
		<p class="axcfs-lead">
			<?php
			echo AXCFS_SEO::seo_plugin_active()
				? esc_html__( 'An SEO plugin is active, so it keeps handling page titles, descriptions and preview images. This plugin only adds share cards for tables and table structured data.', 'axiomsmt-connect-follow-and-share-toolbox' )
				: esc_html__( 'No SEO plugin found, so this plugin also adds basic preview card tags to your pages.', 'axiomsmt-connect-follow-and-share-toolbox' );
			?>
		</p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Structured data', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></th><td><?php self::checkbox( 'schema_enabled', __( 'Describe each table to search engines (titles and links only, never table data)', 'axiomsmt-connect-follow-and-share-toolbox' ) ); ?></td></tr>
			<tr><th scope="row"><label for="axcfs-base"><?php esc_html_e( 'Share link base', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></label></th><td><input id="axcfs-base" type="text" class="regular-text" name="<?php echo esc_attr( self::name( 'share_base' ) ); ?>" value="<?php echo esc_attr( $s['share_base'] ); ?>"><p class="description"><?php echo esc_html( sprintf( /* translators: %s example URL */ __( 'Table share links look like %s', 'axiomsmt-connect-follow-and-share-toolbox' ), $example ) ); ?></p></td></tr>
		</table>
		<p class="description"><?php esc_html_e( 'Using a page cache? Exclude URLs that start with your share link base from caching. Social sites and visitors get different responses from those links.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
		<?php
	}

	/* ---------------- Go Pro ---------------- */

	private static function tab_pro() {
		AXCFS_Go_Pro::page();
	}
}
