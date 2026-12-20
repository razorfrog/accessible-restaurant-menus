<?php
/**
 * Front-end styles. One rule always loads with the plugin's output: the visually hidden text that
 * screen readers depend on (prices, dietary names, new-tab notices), so it works on any theme. The
 * basic menu styles are optional (Menus › Settings).
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Front {

	const SR_CSS = '.armenus-sr{border:0;clip:rect(1px,1px,1px,1px);clip-path:inset(50%);height:1px;margin:-1px;overflow:hidden;padding:0;position:absolute!important;width:1px;word-wrap:normal!important}';

	public static function init() {
		// Registered early so the blocks can name it as their style (loaded in the editor too).
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	public static function register() {
		if ( wp_style_is( 'armenus', 'registered' ) ) {
			return;
		}
		$src = ARMenus_Settings::get()['styles'] ? ARMENUS_URL . 'assets/menu.css' : false;
		wp_register_style( 'armenus', $src, array(), ARMENUS_VERSION );
		wp_add_inline_style( 'armenus', self::SR_CSS . ARMenus_Print::PAGE_CSS );
	}

	/** Called by every shortcode and block that prints something. */
	public static function enqueue() {
		self::register();
		wp_enqueue_style( 'armenus' );
	}

	/** Visually hidden text for screen readers. */
	public static function sr( $text ) {
		return '<span class="screen-reader-text armenus-sr">' . esc_html( $text ) . '</span>';
	}
}
