<?php
/**
 * Plugin Name:       Accessible Restaurant Menus
 * Plugin URI:        https://github.com/razorfrog/accessible-restaurant-menus
 * Description:       Restaurant menus staff can edit on one screen (sections, dishes, prices, dietary tags), printed as plain, accessible HTML with schema.org Menu data, plus one place for the restaurant's hours, address and links. Your theme styles them.
 * Version:           0.9.6
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Razorfrog Web Design
 * Author URI:        https://razorfrog.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       accessible-restaurant-menus
 *
 * Source: https://github.com/razorfrog/accessible-restaurant-menus
 */

defined( 'ABSPATH' ) || exit;

define( 'ARMENUS_VERSION', '0.9.6' );
define( 'ARMENUS_FILE', __FILE__ );
define( 'ARMENUS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARMENUS_URL', plugin_dir_url( __FILE__ ) );

require_once ARMENUS_DIR . 'includes/class-armenus-settings.php';
require_once ARMENUS_DIR . 'includes/class-armenus-front.php';
require_once ARMENUS_DIR . 'includes/class-armenus-print.php';
require_once ARMENUS_DIR . 'includes/class-armenus-roles.php';
require_once ARMENUS_DIR . 'includes/class-armenus-details.php';
require_once ARMENUS_DIR . 'includes/class-armenus-menus.php';
require_once ARMENUS_DIR . 'includes/class-armenus-search.php';
require_once ARMENUS_DIR . 'includes/class-armenus-blocks.php';
require_once ARMENUS_DIR . 'includes/wpbakery.php';
require_once ARMENUS_DIR . 'includes/elementor.php';

ARMenus_Settings::init();
ARMenus_Front::init();
ARMenus_Print::init();
ARMenus_Roles::init();
ARMenus_Details::init();
ARMenus_Menus::init();
ARMenus_Blocks::init();
register_activation_hook( __FILE__, array( 'ARMenus_Roles', 'install' ) );
register_deactivation_hook( __FILE__, array( 'ARMenus_Menus', 'deactivate' ) );
