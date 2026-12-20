<?php
/**
 * WPBakery elements for the shortcodes, so staff can place a menu, the menu links, the hours or a
 * restaurant link from the builder without typing a shortcode.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'vc_before_init', 'armenus_wpbakery_elements' );
function armenus_wpbakery_elements() {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}
	$menus = array( __( '— Pick a menu —', 'accessible-restaurant-menus' ) => '' );
	foreach ( get_posts( array( 'post_type' => ARMenus_Menus::CPT, 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $m ) {
		$menus[ $m->post_title ] = $m->post_name;
	}
	$links = array();
	foreach ( ARMenus_Details::link_types() as $type => $label ) {
		$links[ $label ] = $type;
	}
	$cat = __( 'Restaurant', 'accessible-restaurant-menus' );

	// A Location setting on the hours, link and detail elements once there's more than one location.
	$loc_param = array();
	$link_loc  = array();
	if ( count( ARMenus_Details::locations() ) > 1 ) {
		$choices = array();
		$all     = array( __( 'All locations', 'accessible-restaurant-menus' ) => '' );
		foreach ( ARMenus_Details::locations() as $slug => $label ) {
			$choices[ $label ] = (string) $slug;
			$all[ $label ]     = '' === $slug ? 'main' : $slug;
		}
		$loc_param = array( array( 'type' => 'dropdown', 'heading' => __( 'Location', 'accessible-restaurant-menus' ), 'param_name' => 'location', 'value' => $choices, 'admin_label' => true ) );
		$link_loc  = array( array( 'type' => 'dropdown', 'heading' => __( 'Location', 'accessible-restaurant-menus' ), 'param_name' => 'location', 'value' => $all, 'admin_label' => true ) );
	}

	vc_map(
		array(
			'name'        => __( 'Restaurant menu', 'accessible-restaurant-menus' ),
			'description' => __( 'A menu from Menus, as text', 'accessible-restaurant-menus' ),
			'base'        => 'armenus_menu',
			'icon'        => 'dashicons dashicons-food',
			'category'    => $cat,
			'params'      => array(
				array( 'type' => 'dropdown', 'heading' => __( 'Menu', 'accessible-restaurant-menus' ), 'param_name' => 'menu', 'value' => $menus, 'admin_label' => true ),
				array( 'type' => 'dropdown', 'heading' => __( 'Show the menu name as a heading', 'accessible-restaurant-menus' ), 'param_name' => 'title', 'value' => array( __( 'No', 'accessible-restaurant-menus' ) => 'no', __( 'Yes', 'accessible-restaurant-menus' ) => 'yes' ) ),
				array( 'type' => 'dropdown', 'heading' => __( 'Heading level of the sections', 'accessible-restaurant-menus' ), 'param_name' => 'heading', 'value' => array( 'H2' => '2', 'H3' => '3', 'H4' => '4' ), 'description' => __( 'H2 when the page title is the only heading above the menu.', 'accessible-restaurant-menus' ) ),
				array( 'type' => 'dropdown', 'heading' => __( 'Dish photos', 'accessible-restaurant-menus' ), 'param_name' => 'images', 'value' => array( __( 'Show', 'accessible-restaurant-menus' ) => 'yes', __( 'Hide', 'accessible-restaurant-menus' ) => 'no' ) ),
				array( 'type' => 'dropdown', 'heading' => __( 'Print this menu link', 'accessible-restaurant-menus' ), 'param_name' => 'print', 'value' => array( __( 'No', 'accessible-restaurant-menus' ) => 'no', __( 'Yes', 'accessible-restaurant-menus' ) => 'yes' ) ),
			),
		)
	);
	vc_map(
		array(
			'name'        => __( 'Featured dishes', 'accessible-restaurant-menus' ),
			'description' => __( 'Dishes marked Featured, with their photos', 'accessible-restaurant-menus' ),
			'base'        => 'armenus_featured',
			'icon'        => 'dashicons dashicons-star-filled',
			'category'    => $cat,
			'params'      => array(
				array( 'type' => 'dropdown', 'heading' => __( 'From', 'accessible-restaurant-menus' ), 'param_name' => 'menu', 'value' => array( __( 'All menus', 'accessible-restaurant-menus' ) => '' ) + array_slice( $menus, 1, null, true ), 'admin_label' => true ),
				array( 'type' => 'textfield', 'heading' => __( 'Most dishes to show', 'accessible-restaurant-menus' ), 'param_name' => 'limit', 'value' => '6' ),
				array( 'type' => 'dropdown', 'heading' => __( 'Dish photos', 'accessible-restaurant-menus' ), 'param_name' => 'images', 'value' => array( __( 'Show', 'accessible-restaurant-menus' ) => 'yes', __( 'Hide', 'accessible-restaurant-menus' ) => 'no' ) ),
			),
		)
	);
	vc_map(
		array(
			'name'                    => __( 'Menu links', 'accessible-restaurant-menus' ),
			'description'             => __( 'Links to every menu page', 'accessible-restaurant-menus' ),
			'base'                    => 'armenus_menu_links',
			'icon'                    => 'dashicons dashicons-list-view',
			'category'                => $cat,
			'show_settings_on_create' => false,
			'params'                  => array_merge(
				$link_loc,
				array( array( 'type' => 'dropdown', 'heading' => __( 'Style', 'accessible-restaurant-menus' ), 'param_name' => 'style', 'value' => array( __( 'As in Menus › Settings', 'accessible-restaurant-menus' ) => '', __( 'Buttons', 'accessible-restaurant-menus' ) => 'buttons', __( 'Sidebar beside the menu', 'accessible-restaurant-menus' ) => 'sidebar' ) ) )
			),
		)
	);
	vc_map(
		array(
			'name'                    => __( 'Dietary legend', 'accessible-restaurant-menus' ),
			'base'                    => 'armenus_menu_legend',
			'icon'                    => 'dashicons dashicons-info-outline',
			'category'                => $cat,
			'show_settings_on_create' => false,
			'params'                  => array(),
		)
	);
	vc_map(
		array(
			'name'        => __( 'Opening hours', 'accessible-restaurant-menus' ),
			'description' => __( 'From Menus › Hours & details', 'accessible-restaurant-menus' ),
			'base'        => 'armenus_hours',
			'icon'        => 'dashicons dashicons-clock',
			'category'    => $cat,
			'params'      => array_merge( array(
				array( 'type' => 'dropdown', 'heading' => __( 'Show the note under the hours', 'accessible-restaurant-menus' ), 'param_name' => 'note', 'value' => array( __( 'Yes', 'accessible-restaurant-menus' ) => 'yes', __( 'No', 'accessible-restaurant-menus' ) => 'no' ) ),
			), $loc_param ),
		)
	);
	vc_map(
		array(
			'name'        => __( 'Restaurant link', 'accessible-restaurant-menus' ),
			'description' => __( 'Reservations, ordering and other links from Menus › Hours & details', 'accessible-restaurant-menus' ),
			'base'        => 'armenus_link',
			'icon'        => 'dashicons dashicons-admin-links',
			'category'    => $cat,
			'params'      => array_merge( array(
				array( 'type' => 'dropdown', 'heading' => __( 'Link', 'accessible-restaurant-menus' ), 'param_name' => 'type', 'value' => $links, 'admin_label' => true ),
				array( 'type' => 'textfield', 'heading' => __( 'Text', 'accessible-restaurant-menus' ), 'param_name' => 'text', 'admin_label' => true ),
				array( 'type' => 'textfield', 'heading' => __( 'CSS class', 'accessible-restaurant-menus' ), 'param_name' => 'class', 'description' => __( 'theme-button makes it a button.', 'accessible-restaurant-menus' ) ),
			), $loc_param ),
		)
	);
	vc_map(
		array(
			'name'        => __( 'Restaurant detail', 'accessible-restaurant-menus' ),
			'description' => __( 'Address, phone or email from Menus › Hours & details', 'accessible-restaurant-menus' ),
			'base'        => 'armenus_info',
			'icon'        => 'dashicons dashicons-location',
			'category'    => $cat,
			'params'      => array_merge( array(
				array(
					'type'        => 'dropdown',
					'heading'     => __( 'Detail', 'accessible-restaurant-menus' ),
					'param_name'  => 'field',
					'admin_label' => true,
					'value'       => array(
						__( 'Address, one line', 'accessible-restaurant-menus' ) => 'address',
						__( 'Address, two lines', 'accessible-restaurant-menus' ) => 'address_lines',
						__( 'Phone', 'accessible-restaurant-menus' ) => 'phone',
						__( 'Email', 'accessible-restaurant-menus' ) => 'email',
						__( 'Name', 'accessible-restaurant-menus' ) => 'name',
					),
				),
			), $loc_param ),
		)
	);
}
