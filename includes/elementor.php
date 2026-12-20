<?php
/**
 * Elementor widgets: Restaurant menu, Featured dishes, Menu links, Dietary legend and Opening hours,
 * in a "Restaurant menus" category. Each one prints the same markup as the matching shortcode.
 * Loaded only when Elementor is active.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'elementor/elements/categories_registered', 'armenus_elementor_category' );
add_action( 'elementor/widgets/register', 'armenus_elementor_widgets' );

function armenus_elementor_category( $manager ) {
	$manager->add_category( 'armenus', array( 'title' => __( 'Restaurant menus', 'accessible-restaurant-menus' ), 'icon' => 'eicon-menu-card' ) );
}

/** Published menus for a dropdown: slug => title. */
function armenus_elementor_menus( $any_label = '' ) {
	$out = $any_label ? array( '' => $any_label ) : array( '' => __( 'Choose a menu', 'accessible-restaurant-menus' ) );
	foreach ( get_posts( array( 'post_type' => ARMenus_Menus::CPT, 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) as $m ) {
		$out[ $m->post_name ] = get_the_title( $m );
	}
	return $out;
}

function armenus_elementor_widgets( $widgets ) {
	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}

	require_once __DIR__ . '/elementor-widgets.php';

	foreach ( array( 'Menu', 'Featured', 'Links', 'Legend', 'Hours' ) as $w ) {
		$class = 'ARMenus_Elementor_' . $w;
		$widgets->register( new $class() );
	}
}
