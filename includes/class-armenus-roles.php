<?php
/**
 * Who can edit menus and the restaurant details.
 *
 * Menus have their own capabilities (edit_armenus_menus and the rest) and the details page needs
 * manage_armenus_details. Administrators and Editors get all of them. The "Menu editor" role is for
 * restaurant staff who should only change menus, hours and links: wp-admin shows them Menus and
 * their profile, nothing else (Menus › Settings can turn that off). Give staff that role in Users.
 *
 * The capabilities are written into the roles when the plugin is activated, and once per
 * ARMenus_Roles::VERSION (on the first admin page load after an update), because roles are stored
 * in the database.
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Roles {

	const CAP     = 'manage_armenus_details';
	const ROLE    = 'armenus_menu_editor';
	const VERSION = '2';
	const OPTION  = 'armenus_roles_version';

	public static function init() {
		// On init, not admin_init: wp-admin checks who may open a screen before admin_init runs.
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 1 );
		add_action( 'admin_menu', array( __CLASS__, 'trim_menu' ), 999 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'load-index.php', array( __CLASS__, 'skip_dashboard' ) );
	}

	/** The Dashboard isn't in a Menu editor's sidebar; a bookmark or the admin bar's link goes to Menus. */
	public static function skip_dashboard() {
		if ( self::is_menu_editor() && ARMenus_Settings::get()['staff_view'] ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=armenus_menu' ) );
			exit;
		}
	}

	/** Every menu capability, for the post type registered with capability_type armenus_menu/armenus_menus. */
	public static function menu_caps( $with_delete = true ) {
		$caps = array( 'edit_armenus_menus', 'edit_others_armenus_menus', 'edit_published_armenus_menus', 'edit_private_armenus_menus', 'publish_armenus_menus', 'read_private_armenus_menus' );
		if ( $with_delete ) {
			$caps = array_merge( $caps, array( 'delete_armenus_menus', 'delete_others_armenus_menus', 'delete_published_armenus_menus', 'delete_private_armenus_menus' ) );
		}
		return $caps;
	}

	public static function maybe_install() {
		if ( ! is_admin() || get_option( self::OPTION ) === self::VERSION ) {
			return;
		}
		self::install();
		// The person loading this page read their capabilities before the roles changed.
		$user = wp_get_current_user();
		if ( $user && $user->exists() ) {
			$user->get_role_caps();
		}
	}

	public static function install() {
		foreach ( array( 'administrator', 'editor' ) as $name ) {
			$role = get_role( $name );
			if ( $role ) {
				foreach ( array_merge( self::menu_caps(), array( self::CAP ) ) as $cap ) {
					$role->add_cap( $cap );
				}
			}
		}
		// Staff: menus (no deleting a whole menu), the details page and dish photos. "read" lets them into wp-admin.
		$caps = array( 'read' => true, 'upload_files' => true, self::CAP => true ); // upload_files: dish photos
		foreach ( self::menu_caps( false ) as $cap ) {
			$caps[ $cap ] = true;
		}
		remove_role( self::ROLE );
		add_role( self::ROLE, __( 'Menu editor', 'accessible-restaurant-menus' ), $caps );
		update_option( self::OPTION, self::VERSION, false );
	}

	/** Undo on uninstall (called from uninstall.php). */
	public static function uninstall() {
		foreach ( array( 'administrator', 'editor' ) as $name ) {
			$role = get_role( $name );
			if ( $role ) {
				foreach ( array_merge( self::menu_caps(), array( self::CAP ) ) as $cap ) {
					$role->remove_cap( $cap );
				}
			}
		}
		remove_role( self::ROLE );
		delete_option( self::OPTION );
	}

	private static function is_menu_editor() {
		$user = wp_get_current_user();
		return $user && in_array( self::ROLE, (array) $user->roles, true );
	}

	/** Menu editors see Menus and their profile; the Dashboard and anything plugins add for "read" go. */
	public static function trim_menu() {
		if ( ! self::is_menu_editor() || ! ARMenus_Settings::get()['staff_view'] ) {
			return;
		}
		// "WordPress x.y is available! Please notify the site administrator" means nothing to staff.
		remove_action( 'admin_notices', 'update_nag', 3 );
		remove_action( 'network_admin_notices', 'update_nag', 3 );
		global $menu;
		foreach ( (array) $menu as $item ) {
			if ( isset( $item[2] ) && ! in_array( $item[2], array( 'edit.php?post_type=armenus_menu', 'profile.php' ), true ) ) {
				remove_menu_page( $item[2] );
			}
		}
	}

	/** Menu editors land on the menu list after logging in. */
	public static function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof WP_User && in_array( self::ROLE, (array) $user->roles, true ) && ARMenus_Settings::get()['staff_view'] && ( '' === $requested || admin_url() === $requested ) ) {
			return admin_url( 'edit.php?post_type=armenus_menu' );
		}
		return $to;
	}
}
