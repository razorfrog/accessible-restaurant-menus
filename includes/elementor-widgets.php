<?php
/**
 * The Elementor widget classes. Loaded once, by armenus_elementor_widgets(), after Elementor is ready, so
 * a second run of Elementor's register hook (some add-ons fire it again) doesn't declare them twice.
 */

defined( 'ABSPATH' ) || exit;

/** Shared parts. */
abstract class ARMenus_Elementor_Widget extends \Elementor\Widget_Base {
	public function get_categories() {
		return array( 'armenus' );
	}
	public function get_keywords() {
		return array( 'menu', 'restaurant', 'food', 'dishes' );
	}
	/** So Elementor loads the menu styles in its editor preview too, where widgets are drawn after the head. */
	public function get_style_depends() {
		ARMenus_Front::register();
		return array( 'armenus' );
	}
	protected function switch_control( $id, $label, $default ) {
		$this->add_control(
			$id,
			array(
				'label'        => $label,
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => $default ? 'yes' : '',
			)
		);
	}
	protected function out( $html ) {
		if ( '' === $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$html = '<p><em>' . esc_html__( 'Nothing to show yet.', 'accessible-restaurant-menus' ) . '</em></p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the shortcode functions.
	}
}

class ARMenus_Elementor_Menu extends ARMenus_Elementor_Widget {
	public function get_name() {
		return 'armenus_menu';
	}
	public function get_title() {
		return __( 'Restaurant menu', 'accessible-restaurant-menus' );
	}
	public function get_icon() {
		return 'eicon-menu-card';
	}
	protected function register_controls() {
		$this->start_controls_section( 'menu_section', array( 'label' => __( 'Menu', 'accessible-restaurant-menus' ) ) );
		$this->add_control(
			'menu',
			array(
				'label'   => __( 'Menu', 'accessible-restaurant-menus' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => armenus_elementor_menus(),
				'default' => '',
			)
		);
		$this->add_control(
			'heading',
			array(
				'label'       => __( 'Heading level of the sections', 'accessible-restaurant-menus' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array( '2' => 'H2', '3' => 'H3', '4' => 'H4', '5' => 'H5' ),
				'default'     => '2',
				'description' => __( 'H2 when the page title is the only heading above the menu.', 'accessible-restaurant-menus' ),
			)
		);
		$this->switch_control( 'title', __( 'Show the menu name as a heading', 'accessible-restaurant-menus' ), false );
		$this->switch_control( 'images', __( 'Show dish photos', 'accessible-restaurant-menus' ), true );
		$this->switch_control( 'print', __( 'Show a "Print this menu" link', 'accessible-restaurant-menus' ), false );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['menu'] ) ) {
			$this->out( '' );
			return;
		}
		$this->out(
			ARMenus_Menus::sc_menu(
				array(
					'menu'    => $s['menu'],
					'heading' => $s['heading'],
					'title'   => 'yes' === $s['title'] ? 'yes' : 'no',
					'images'  => 'yes' === $s['images'] ? 'yes' : 'no',
					'print'   => 'yes' === $s['print'] ? 'yes' : 'no',
				)
			)
		);
	}
}

class ARMenus_Elementor_Featured extends ARMenus_Elementor_Widget {
	public function get_name() {
		return 'armenus_featured';
	}
	public function get_title() {
		return __( 'Featured dishes', 'accessible-restaurant-menus' );
	}
	public function get_icon() {
		return 'eicon-star';
	}
	protected function register_controls() {
		$this->start_controls_section( 'featured_section', array( 'label' => __( 'Featured dishes', 'accessible-restaurant-menus' ) ) );
		$this->add_control(
			'menu',
			array(
				'label'   => __( 'From', 'accessible-restaurant-menus' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => armenus_elementor_menus( __( 'All menus', 'accessible-restaurant-menus' ) ),
				'default' => '',
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Most dishes to show', 'accessible-restaurant-menus' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 24,
				'default' => 6,
			)
		);
		$this->switch_control( 'images', __( 'Show dish photos', 'accessible-restaurant-menus' ), true );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$this->out(
			ARMenus_Menus::sc_featured(
				array(
					'menu'   => $s['menu'],
					'limit'  => (string) (int) $s['limit'],
					'images' => 'yes' === $s['images'] ? 'yes' : 'no',
				)
			)
		);
	}
}

class ARMenus_Elementor_Links extends ARMenus_Elementor_Widget {
	public function get_name() {
		return 'armenus_menu_links';
	}
	public function get_title() {
		return __( 'Menu links', 'accessible-restaurant-menus' );
	}
	public function get_icon() {
		return 'eicon-bullet-list';
	}
	protected function register_controls() {
		$opts = array( '' => __( 'All locations', 'accessible-restaurant-menus' ) );
		foreach ( ARMenus_Details::locations() as $slug => $label ) {
			$opts[ '' === $slug ? 'main' : $slug ] = $label;
		}
		if ( count( $opts ) < 3 ) {
			return;
		}
		$this->start_controls_section( 'links_section', array( 'label' => __( 'Menu links', 'accessible-restaurant-menus' ) ) );
		$this->add_control( 'location', array( 'label' => __( 'Location', 'accessible-restaurant-menus' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $opts, 'default' => '' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$this->out( ARMenus_Menus::sc_links( array( 'location' => isset( $s['location'] ) ? (string) $s['location'] : '' ) ) );
	}
}

class ARMenus_Elementor_Legend extends ARMenus_Elementor_Widget {
	public function get_name() {
		return 'armenus_menu_legend';
	}
	public function get_title() {
		return __( 'Dietary legend', 'accessible-restaurant-menus' );
	}
	public function get_icon() {
		return 'eicon-info-circle-o';
	}
	protected function render() {
		$this->out( ARMenus_Menus::sc_legend() );
	}
}

class ARMenus_Elementor_Hours extends ARMenus_Elementor_Widget {
	public function get_name() {
		return 'armenus_hours';
	}
	public function get_title() {
		return __( 'Opening hours', 'accessible-restaurant-menus' );
	}
	public function get_icon() {
		return 'eicon-clock-o';
	}
	protected function register_controls() {
		$this->start_controls_section( 'hours_section', array( 'label' => __( 'Opening hours', 'accessible-restaurant-menus' ) ) );
		$this->switch_control( 'note', __( 'Show the note under the hours', 'accessible-restaurant-menus' ), true );
		$locs = ARMenus_Details::locations();
		if ( count( $locs ) > 1 ) {
			$this->add_control( 'location', array( 'label' => __( 'Location', 'accessible-restaurant-menus' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $locs, 'default' => '' ) );
		}
		$this->end_controls_section();
	}
	protected function render() {
		$s = $this->get_settings_for_display();
		$this->out( ARMenus_Details::sc_hours( array( 'note' => 'yes' === $s['note'] ? 'yes' : 'no', 'location' => isset( $s['location'] ) ? (string) $s['location'] : '' ) ) );
	}
}
