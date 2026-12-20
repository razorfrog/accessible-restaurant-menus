<?php
/**
 * Blocks for the block editor: Restaurant menu, Featured dishes, Menu links, Dietary legend and Opening hours.
 * Each is rendered on the server by the same code as its shortcode, so both always match.
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Blocks {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'armenus-blocks',
			ARMENUS_URL . 'blocks/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			ARMENUS_VERSION,
			true
		);
		wp_set_script_translations( 'armenus-blocks', 'accessible-restaurant-menus' );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );

		$common = array(
			'editor_script' => 'armenus-blocks',
			'style'         => 'armenus',
			'supports'      => array( 'align' => array( 'wide', 'full' ), 'html' => false ),
		);
		register_block_type(
			'armenus/menu',
			$common + array(
				'attributes'      => array(
					'menu'      => array( 'type' => 'string', 'default' => '' ),
					'heading'   => array( 'type' => 'number', 'default' => 2 ),
					'showTitle' => array( 'type' => 'boolean', 'default' => false ),
					'showImages' => array( 'type' => 'boolean', 'default' => true ),
					'showPrint'  => array( 'type' => 'boolean', 'default' => false ),
				),
				'render_callback' => array( __CLASS__, 'render_menu' ),
			)
		);
		register_block_type(
			'armenus/menu-links',
			$common + array(
				'attributes'      => array(
					'label'    => array( 'type' => 'string', 'default' => '' ),
					'location' => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => array( __CLASS__, 'render_links' ),
			)
		);
		register_block_type(
			'armenus/featured',
			$common + array(
				'attributes'      => array(
					'menu'       => array( 'type' => 'string', 'default' => '' ),
					'limit'      => array( 'type' => 'number', 'default' => 6 ),
					'showImages' => array( 'type' => 'boolean', 'default' => true ),
				),
				'render_callback' => array( __CLASS__, 'render_featured' ),
			)
		);
		register_block_type( 'armenus/legend', $common + array( 'render_callback' => array( __CLASS__, 'render_legend' ) ) );
		register_block_type(
			'armenus/hours',
			$common + array(
				'attributes'      => array(
					'showNote' => array( 'type' => 'boolean', 'default' => true ),
					'location' => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => array( __CLASS__, 'render_hours' ),
			)
		);
	}

	/** The published menus, for the Restaurant menu block's dropdown. */
	public static function editor_data() {
		$menus = array();
		foreach ( get_posts( array( 'post_type' => ARMenus_Menus::CPT, 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) as $m ) {
			$menus[] = array( 'value' => $m->post_name, 'label' => get_the_title( $m ) );
		}
		$locations = array();
		foreach ( ARMenus_Details::locations() as $slug => $label ) {
			$locations[] = array( 'value' => (string) $slug, 'label' => $label );
		}
		wp_add_inline_script( 'armenus-blocks', 'window.armenusBlocks = ' . wp_json_encode( array( 'menus' => $menus, 'locations' => $locations, 'newMenu' => admin_url( 'post-new.php?post_type=' . ARMenus_Menus::CPT ) ) ) . ';', 'before' );
	}

	private static function wrap( $html, $class ) {
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes( array( 'class' => $class ) ) . '>' . $html . '</div>';
	}

	public static function render_menu( $attrs ) {
		$attrs = wp_parse_args( (array) $attrs, array( 'menu' => '', 'heading' => 2, 'showTitle' => false, 'showImages' => true, 'showPrint' => false ) );
		if ( '' === $attrs['menu'] ) {
			return '';
		}
		return self::wrap(
			ARMenus_Menus::sc_menu(
				array(
					'menu'    => $attrs['menu'],
					'heading' => (string) (int) $attrs['heading'],
					'title'   => $attrs['showTitle'] ? 'yes' : 'no',
					'images'  => $attrs['showImages'] ? 'yes' : 'no',
					'print'   => $attrs['showPrint'] ? 'yes' : 'no',
				)
			),
			'armenus-block'
		);
	}

	public static function render_featured( $attrs ) {
		$attrs = wp_parse_args( (array) $attrs, array( 'menu' => '', 'limit' => 6, 'showImages' => true ) );
		return self::wrap(
			ARMenus_Menus::sc_featured(
				array(
					'menu'   => $attrs['menu'],
					'limit'  => (string) (int) $attrs['limit'],
					'images' => $attrs['showImages'] ? 'yes' : 'no',
				)
			),
			'armenus-block'
		);
	}

	public static function render_links( $attrs ) {
		$atts = array();
		if ( ! empty( $attrs['label'] ) ) {
			$atts['label'] = $attrs['label'];
		}
		if ( ! empty( $attrs['location'] ) ) {
			$atts['location'] = $attrs['location'];
		}
		return self::wrap( ARMenus_Menus::sc_links( $atts ), 'armenus-block' );
	}

	public static function render_legend() {
		return self::wrap( ARMenus_Menus::sc_legend(), 'armenus-block' );
	}

	public static function render_hours( $attrs ) {
		$show = ! isset( $attrs['showNote'] ) || $attrs['showNote'];
		return self::wrap( ARMenus_Details::sc_hours( array( 'note' => $show ? 'yes' : 'no', 'location' => isset( $attrs['location'] ) ? (string) $attrs['location'] : '' ) ), 'armenus-block' );
	}
}
