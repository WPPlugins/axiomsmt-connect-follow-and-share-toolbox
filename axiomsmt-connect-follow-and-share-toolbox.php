<?php
/**
 * Plugin Name:       AxiomSMT Connect, Follow, and Share Toolbox
 * Plugin URI:        https://wordpress.org/plugins/axiomsmt-connect-follow-and-share-toolbox/
 * Description:       A slim social rail, inline and footer share buttons, and a share icon on every table and chart, with share links that get their own preview cards. Restyle it all on the AxioStyle Design page.
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            AxioMetric
 * Author URI:        https://profiles.wordpress.org/josephmosley/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       axiomsmt-connect-follow-and-share-toolbox
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AXCFS_VERSION', '1.1.1' );
define( 'AXCFS_FILE', __FILE__ );
define( 'AXCFS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AXCFS_URL', plugin_dir_url( __FILE__ ) );
define( 'AXCFS_META_KEY', '_axcfs_tables' );

/*
 * Where the "Go Pro" tab links. Left empty until the Pro product page is live;
 * while empty the tab lists Pro features without a buy link.
 */
if ( ! defined( 'AXCFS_PRO_URL' ) ) {
	define( 'AXCFS_PRO_URL', 'https://flyingmittshockey.com/product/axiomsmt-connect-follow-and-share-toolbox-pro/' );
}

require_once AXCFS_DIR . 'includes/class-axcfs-platforms.php';
require_once AXCFS_DIR . 'includes/class-axcfs-settings.php';
require_once AXCFS_DIR . 'includes/class-axcfs-themes.php';
require_once AXCFS_DIR . 'includes/class-axcfs-style.php';
require_once AXCFS_DIR . 'includes/class-axcfs-axiostyle.php';
require_once AXCFS_DIR . 'includes/class-axcfs-context.php';
require_once AXCFS_DIR . 'includes/class-axcfs-frontend.php';
require_once AXCFS_DIR . 'includes/class-axcfs-tables.php';
require_once AXCFS_DIR . 'includes/class-axcfs-share-links.php';
require_once AXCFS_DIR . 'includes/class-axcfs-seo.php';
require_once AXCFS_DIR . 'includes/class-axcfs-admin.php';
require_once AXCFS_DIR . 'includes/class-axcfs-support.php';
require_once AXCFS_DIR . 'includes/class-axcfs-go-pro.php';

/**
 * Boot the plugin.
 */
function axcfs_init() {
	AXCFS_Settings::init();
	AXCFS_Frontend::init();
	AXCFS_Tables::init();
	AXCFS_Share_Links::init();
	AXCFS_SEO::init();
	if ( is_admin() ) {
		AXCFS_Admin::init();
		AXCFS_AxioStyle::init();
		AXCFS_Style::init();
		AXCFS_Support::init();
		AXCFS_Go_Pro::init();
		add_filter(
			'axcfs_support_url',
			function () {
				return admin_url( 'options-general.php?page=' . AXCFS_Admin::PAGE . '&tab=support' );
			}
		);
	}
	/**
	 * Fires once the free plugin is loaded. The Pro add-on hooks in here.
	 */
	do_action( 'axcfs_loaded' );
}
add_action( 'plugins_loaded', 'axcfs_init' );

/**
 * Activation: import settings from Social Connection if present, register the share route.
 */
function axcfs_activate() {
	AXCFS_Settings::maybe_import_legacy();
	AXCFS_Share_Links::add_rewrite();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'axcfs_activate' );

/**
 * Deactivation: drop the share route.
 */
function axcfs_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'axcfs_deactivate' );

/**
 * Settings link on the Plugins screen (plus the one allowed Go Pro link).
 *
 * @param array $links Existing links.
 * @return array
 */
function axcfs_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=axcfs' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</a>', '<a href="' . esc_url( admin_url( 'options-general.php?page=axcfs-design' ) ) . '">' . esc_html__( 'Design', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</a>' );
	if ( AXCFS_PRO_URL && ! defined( 'AXCFS_PRO_VERSION' ) ) {
		$links[] = '<a href="' . esc_url( AXCFS_PRO_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Go Pro', 'axiomsmt-connect-follow-and-share-toolbox' ) . '</a>';
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'axcfs_action_links' );
