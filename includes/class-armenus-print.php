<?php
/**
 * The printable menu: a plain page for one menu at /?armenus_print=<menu>, with the restaurant's name,
 * address, phone and hours, the menu, the dietary legend and the date it was last updated. It doesn't
 * use the theme, so it prints the same everywhere. Search engines are told not to index it.
 * The "Print this menu" link (print="yes" on the menu) opens it with &print=1, which opens the print dialog.
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Print {

	const QV = 'armenus_print';

	/** Print rules for the normal menu page, always loaded with the plugin's output. */
	const PAGE_CSS = '@media print{.armenus-menu-links,.armenus-print-link,.armenus-menu__photo{display:none!important}.armenus-menu__item{break-inside:avoid}.armenus-menu__item.has-photo{display:block}.armenus-menu__title,.armenus-menu__section-title{break-after:avoid}}';

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'render' ), 1 );
	}

	public static function url( $post, $auto = false ) {
		$args = array( self::QV => $post->post_name );
		if ( $auto ) {
			$args['print'] = '1';
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/** The "Print this menu" link shown with a menu. */
	public static function link( $post ) {
		return '<p class="armenus-print-link"><a href="' . esc_url( self::url( $post, true ) ) . '">' . esc_html__( 'Print this menu', 'accessible-restaurant-menus' ) . '</a></p>';
	}

	/** Where "Back to the menu" goes: the menu's own page, else the Menus page, else home. */
	private static function back_url( $post ) {
		$page = (int) get_post_meta( $post->ID, 'armenus_page', true );
		if ( $page && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		$menus = ARMenus_Settings::menus_page_url();
		return $menus ? $menus : home_url( '/' );
	}

	public static function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only public view.
		if ( empty( $_GET[ self::QV ] ) ) {
			return;
		}
		$post = ARMenus_Menus::find( sanitize_title( wp_unslash( $_GET[ self::QV ] ) ) );
		$auto = ! empty( $_GET['print'] );
		// phpcs:enable
		if ( ! $post ) {
			return; // Not a published menu: WordPress carries on with the normal page.
		}
		$d     = ARMenus_Details::get( ARMenus_Menus::location( $post->ID ) );
		$data  = ARMenus_Menus::data( $post->ID );
		$tags  = ARMenus_Menus::tags();
		$photo = ARMenus_Settings::get()['print_images'];

		// Only the dietary tags this menu uses go in the legend.
		$used = array();
		foreach ( ARMenus_Menus::visible( $data ) as $s ) {
			foreach ( $s['items'] as $i ) {
				$used = array_merge( $used, (array) $i['tags'] );
			}
		}
		$legend = '';
		foreach ( $tags as $key => $t ) {
			if ( in_array( $key, $used, true ) ) {
				$legend .= '<li><span class="armenus-menu__tag" aria-hidden="true">' . esc_html( $t[0] ) . '</span> ' . esc_html( $t[1] ) . '</li>';
			}
		}
		$city    = trim( $d['city'] . ', ' . $d['region'] . ' ' . $d['postcode'], ', ' );
		$address = trim( $d['street'] . ', ' . $city, ', ' );
		$contact = array_filter( array( '' !== $d['slug'] ? $d['label'] : '', $address, $d['phone'] ) );
		$updated = date_i18n( get_option( 'date_format' ), get_post_modified_time( 'U', false, $post ) );
		$title   = get_the_title( $post );
		$menu_html = ARMenus_Menus::sc_menu(
			array(
				'menu'    => $post->ID,
				'heading' => '2',
				'images'  => $photo ? 'yes' : 'no',
			)
		);
		$css     = file_get_contents( ARMENUS_DIR . 'assets/print.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local plugin file.

		status_header( 200 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, follow">
<title><?php echo esc_html( sprintf( /* translators: 1: menu name, 2: restaurant name */ __( '%1$s menu, %2$s', 'accessible-restaurant-menus' ), $title, $d['name'] ) ); ?></title>
<link rel="canonical" href="<?php echo esc_url( self::back_url( $post ) ); ?>">
<style><?php echo wp_strip_all_tags( $css ) . ARMenus_Front::SR_CSS; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own CSS. ?></style>
</head>
<body class="armenus-print">
<nav class="armenus-print__tools" aria-label="<?php esc_attr_e( 'Printable menu', 'accessible-restaurant-menus' ); ?>">
	<button type="button" onclick="window.print()"><?php esc_html_e( 'Print this menu', 'accessible-restaurant-menus' ); ?></button>
	<a href="<?php echo esc_url( self::back_url( $post ) ); ?>"><?php esc_html_e( 'Back to the menu', 'accessible-restaurant-menus' ); ?></a>
</nav>
<main>
	<header class="armenus-print__header">
		<p class="armenus-print__name"><?php echo esc_html( $d['name'] ); ?></p>
		<?php if ( $contact ) : ?>
		<p class="armenus-print__contact"><?php echo esc_html( implode( ' · ', $contact ) ); ?></p>
		<?php endif; ?>
		<h1><?php echo esc_html( $title ); ?></h1>
	</header>
	<?php echo $menu_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sc_menu(). ?>
	<footer class="armenus-print__footer">
		<?php if ( $legend ) : ?>
		<ul class="armenus-print__legend"><?php echo $legend; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></ul>
		<?php endif; ?>
		<?php if ( ! empty( $d['hours'] ) ) : ?>
		<h2 class="armenus-print__hours-title"><?php esc_html_e( 'Hours', 'accessible-restaurant-menus' ); ?></h2>
		<?php echo ARMenus_Details::sc_hours( array( 'note' => 'yes', 'location' => $d['slug'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
		<?php endif; ?>
		<p class="armenus-print__updated">
		<?php
		/* translators: %s: date */
		echo esc_html( sprintf( __( 'Updated %s', 'accessible-restaurant-menus' ), $updated ) );
		echo $d['name'] ? ' · ' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) ) ) : '';
		?>
		</p>
	</footer>
</main>
		<?php if ( $auto ) : ?>
<script>window.addEventListener('load',function(){window.print();});</script>
		<?php endif; ?>
</body>
</html>
		<?php
		exit;
	}
}
