<?php
/**
 * Go Pro: what AxiomSMT Connect, Follow, and Share Toolbox Pro adds, how upgrading works, and a few one-line
 * tips that can be closed for good. Hidden once Pro is installed.
 * Nothing in the free plugin is locked (WordPress.org guideline 5), and tips
 * are limited and dismissible (guideline 11).
 *
 * @package AxiomSMT_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AXCFS_Go_Pro {

	const PRO_URL = 'https://flyingmittshockey.com/product/axiomsmt-connect-follow-and-share-toolbox-pro/';
	const DISMISS = 'axcfs_dismissed_tips';

	/** True when Pro is installed and active. */
	public static function has_pro() {
		return (bool) apply_filters( 'axcfs_has_pro', defined( 'AXCFS_PRO_VERSION' ) );
	}

	public static function init() {
		add_action( 'admin_post_axcfs_dismiss_tip', array( __CLASS__, 'dismiss' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/** The Pro page, tagged with where the click came from. */
	public static function url( $from = 'page' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'axcfs-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => sanitize_key( $from ),
			),
			(string) apply_filters( 'axcfs_pro_url', self::PRO_URL )
		);
	}

	/** [ icon, title, text ] for each Pro feature. */
	public static function features() {
		return array(
			array( '📐', __( 'AxioStyle Fine-tune', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Exact padding, positions, sizes, gaps and corners in pixels, plus button shapes, hover effects and dark mode.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '🧩', __( 'AxioStyle CSS editor', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'The plugin\'s CSS in small labeled blocks with tips, Save and Reset for each.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '📱', __( 'Phone share bar', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'A floating share bar at the bottom of phone screens, where thumbs can reach it.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '💬', __( 'Click-to-share quotes', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'A quote block visitors can share with one click.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '🖼️', __( 'Share icon on images', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'A share button on your post images and charts.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '📊', __( 'Share counts and analytics', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Share counts kept on your own site, plus a dashboard of shares per day and top platforms.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '🎨', __( 'Branded share images', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Share images made with your logo and colors.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '✏️', __( 'Per-post share text', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Your own share title, text and image for each post and table.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '🎯', __( 'Display rules', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'Choose where each placement shows: post types, categories, pages and devices.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
			array( '➕', __( 'More platforms', 'axiomsmt-connect-follow-and-share-toolbox' ), __( 'More follow and share platforms, including YouTube and TikTok.', 'axiomsmt-connect-follow-and-share-toolbox' ) ),
		);
	}

	public static function styles() {
		wp_register_style( 'axcfs-gopro', false, array(), '1.0.0' );
		wp_enqueue_style( 'axcfs-gopro' );
		wp_add_inline_style( 'axcfs-gopro', '.axgp-hero{display:flex;gap:24px;align-items:flex-start;margin:16px 0 20px;padding:26px;background:linear-gradient(135deg,#03002e,#0b0a5a);border-radius:12px;color:#fff}.axgp-hero h2{color:#fff;font-size:24px;line-height:1.3;margin:4px 0 8px}.axgp-hero p{color:#d6d8f5;font-size:14px;margin:0 0 10px}.axgp-kicker{color:#00c6ff!important;font-weight:700;text-transform:uppercase;letter-spacing:.05em;font-size:12px!important;margin:0!important}.axgp-points{display:flex;gap:18px;flex-wrap:wrap;margin:12px 0 0;padding:0;list-style:none}.axgp-points li::before{content:"\2713  ";color:#00c6ff;font-weight:700}.axgp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px;margin:0 0 18px}.axgp-card{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:16px 18px}.axgp-card h3{margin:6px 0 4px;color:#03002e;font-size:15px}.axgp-card p{margin:0;color:#50575e}.axgp-icon{font-size:22px}.axgp-box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:16px 20px;max-width:760px}.axgp-box h2{margin:0 0 8px;color:#03002e;font-size:16px}.axgp-tip{position:relative;margin:12px 0;padding:9px 36px 9px 12px;background:#f0f6fc;border:1px solid #c5d9ed;border-radius:6px;font-size:13px;max-width:900px}.axgp-tip-badge{display:inline-block;margin-right:6px;padding:0 7px;border-radius:3px;background:#03002e;color:#fff;font-size:11px;font-weight:700}.axgp-tip-close{position:absolute;top:6px;right:10px;text-decoration:none;font-size:18px;color:#646970}@media(max-width:782px){.axgp-hero{flex-direction:column}}' );
	}

	public static function page() {
		?>
		<div class="axgp">
			<div class="axgp-hero">
				<img src="<?php echo esc_url( AXCFS_URL . 'assets/icon.png' ); ?>" alt="" width="96" height="96" style="border-radius:18px;flex:0 0 96px;">
				<div>
					<p class="axgp-kicker"><?php echo esc_html( 'AxiomSMT Connect, Follow, and Share Toolbox Pro' ); ?></p>
					<h2><?php esc_html_e( 'More places to share, and proof that it works', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
					<p><?php esc_html_e( 'Everything you use now stays free. Pro is an add-on: your settings stay exactly as they are.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></p>
					<p><a class="button button-primary button-hero" href="<?php echo esc_url( self::url( 'go-pro-page' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro and pricing', 'axiomsmt-connect-follow-and-share-toolbox' ); ?> <span aria-hidden="true">↗</span></a></p>
					<ul class="axgp-points">
						<li><?php esc_html_e( 'One-time payment, lifetime updates', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
						<li><?php esc_html_e( 'Priority support with your license', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
						<li><?php esc_html_e( '30-day money-back guarantee', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					</ul>
				</div>
			</div>
			<div class="axgp-grid">
				<?php foreach ( self::features() as $f ) : ?>
					<div class="axgp-card"><span class="axgp-icon" aria-hidden="true"><?php echo esc_html( $f[0] ); ?></span><h3><?php echo esc_html( $f[1] ); ?></h3><p><?php echo esc_html( $f[2] ); ?></p></div>
				<?php endforeach; ?>
			</div>
			<div class="axgp-box">
				<h2><?php esc_html_e( 'How upgrading works', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Buy Pro on our website. You can download it right away, and your license key is emailed to you.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Go to Plugins → Add New → Upload Plugin, choose the Pro file and click Activate. Keep this free plugin installed.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
					<li><?php esc_html_e( 'Enter your license key when Pro asks for it, so it updates itself like any other plugin.', 'axiomsmt-connect-follow-and-share-toolbox' ); ?></li>
				</ol>
			</div>
		</div>
		<?php
	}

	/** A one-line tip that can be closed for good. */
	public static function tip( $key, $text ) {
		if ( self::has_pro() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$closed = (array) get_user_meta( get_current_user_id(), self::DISMISS, true );
		if ( in_array( $key, $closed, true ) ) {
			return;
		}
		$back  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$close = wp_nonce_url( admin_url( 'admin-post.php?action=axcfs_dismiss_tip&tip=' . rawurlencode( $key ) . '&back=' . rawurlencode( $back ) ), 'axcfs_dismiss_tip' );
		printf(
			'<div class="axgp-tip"><span class="axgp-tip-badge">%1$s</span> %2$s <a href="%3$s" target="_blank" rel="noopener">%4$s</a><a class="axgp-tip-close" href="%5$s" aria-label="%6$s" title="%6$s">×</a></div>',
			esc_html__( 'Pro', 'axiomsmt-connect-follow-and-share-toolbox' ),
			esc_html( $text ),
			esc_url( self::url( 'tip-' . $key ) ),
			esc_html__( 'Learn more', 'axiomsmt-connect-follow-and-share-toolbox' ),
			esc_url( $close ),
			esc_attr__( 'Don\'t show this again', 'axiomsmt-connect-follow-and-share-toolbox' )
		);
	}

	public static function dismiss() {
		check_admin_referer( 'axcfs_dismiss_tip' );
		$tip = isset( $_GET['tip'] ) ? sanitize_key( wp_unslash( $_GET['tip'] ) ) : '';
		if ( $tip ) {
			$closed   = array_filter( (array) get_user_meta( get_current_user_id(), self::DISMISS, true ) );
			$closed[] = $tip;
			update_user_meta( get_current_user_id(), self::DISMISS, array_values( array_unique( $closed ) ) );
		}
		$back = isset( $_GET['back'] ) ? esc_url_raw( wp_unslash( $_GET['back'] ) ) : admin_url();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
