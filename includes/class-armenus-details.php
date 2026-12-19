<?php
/**
 * Restaurant details: one settings screen (Menus › Hours & details) for the name, address, phone, email,
 * hours and outside links, read by shortcodes so the header, footer, hours page and schema agree.
 *
 * [armenus_info field="address"]      one field (name, street, city, region, postcode, address,
 *                                      address_lines, phone, email, hours_note; the address links to
 *                                      the Map link and the phone to tel:, unless link="no")
 * [armenus_hours]                      the opening hours as a description list
 * [armenus_link type="reserve" text="Reserve a table"]   a link from the Links list, with a new-tab notice
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Details {

	const OPTION = 'armenus_details';

	/** The outside links a restaurant usually has. Label => key. */
	public static function link_types() {
		return array(
			'reserve'  => __( 'Reservations', 'accessible-restaurant-menus' ),
			'order'    => __( 'Online ordering', 'accessible-restaurant-menus' ),
			'giftcard' => __( 'Gift cards', 'accessible-restaurant-menus' ),
			'events'   => __( 'Private events', 'accessible-restaurant-menus' ),
			'catering' => __( 'Catering', 'accessible-restaurant-menus' ),
			'careers'  => __( 'Careers', 'accessible-restaurant-menus' ),
			'map'      => __( 'Map / directions', 'accessible-restaurant-menus' ),
			'instagram' => __( 'Instagram', 'accessible-restaurant-menus' ),
			'facebook' => __( 'Facebook', 'accessible-restaurant-menus' ),
		);
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_shortcode( 'armenus_info', array( __CLASS__, 'sc_field' ) );
		add_shortcode( 'armenus_hours', array( __CLASS__, 'sc_hours' ) );
		add_shortcode( 'armenus_link', array( __CLASS__, 'sc_link' ) );
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'rank_math_schema' ), 99, 2 );
	}

	/**
	 * Rank Math's local business node gets the hours, cuisine, price, menu, reservations and
	 * social profiles from these settings, so search results follow what staff enter here.
	 */
	public static function rank_math_schema( $data, $jsonld = null ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$d = self::get();
		foreach ( $data as $key => $node ) {
			$types = isset( $node['@type'] ) ? (array) $node['@type'] : array();
			if ( ! array_intersect( $types, array( 'Restaurant', 'FoodEstablishment', 'BarOrPub', 'CafeOrCoffeeShop', 'LocalBusiness' ) ) ) {
				continue;
			}
			$specs = array_values( array_filter( wp_list_pluck( $d['hours'], 'spec' ) ) );
			if ( $specs ) {
				unset( $data[ $key ]['openingHoursSpecification'] );
				$data[ $key ]['openingHours'] = $specs;
			}
			if ( '' !== $d['cuisine'] ) {
				$data[ $key ]['servesCuisine'] = $d['cuisine'];
			}
			if ( '' !== $d['price'] ) {
				$data[ $key ]['priceRange'] = $d['price'];
			}
			if ( '' !== $d['phone_tel'] ) {
				$data[ $key ]['telephone'] = $d['phone_tel'];
			}
			$menus = ARMenus_Settings::menus_page_url();
			if ( $menus ) {
				$data[ $key ]['hasMenu'] = $menus;
			}
			if ( ! empty( $d['links']['reserve'] ) ) {
				$data[ $key ]['acceptsReservations'] = $d['links']['reserve'];
			}
			$same = array();
			foreach ( array( 'instagram', 'facebook' ) as $k ) {
				if ( ! empty( $d['links'][ $k ] ) ) {
					$same[] = $d['links'][ $k ];
				}
			}
			if ( $same ) {
				$had = isset( $node['sameAs'] ) ? (array) $node['sameAs'] : array();
				$data[ $key ]['sameAs'] = array_values( array_unique( array_merge( $had, $same ) ) );
			}
		}
		return $data;
	}

	public static function get() {
		$d = get_option( self::OPTION, array() );
		$d = is_array( $d ) ? $d : array();
		return wp_parse_args(
			$d,
			array(
				'name'       => get_bloginfo( 'name' ),
				'street'     => '',
				'city'       => '',
				'region'     => '',
				'postcode'   => '',
				'phone'      => '',
				'phone_tel'  => '',
				'email'      => '',
				'hours'      => array(),
				'hours_note' => '',
				'links'      => array(),
				'cuisine'    => '',
				'price'      => '',
			)
		);
	}

	public static function link( $type ) {
		$d = self::get();
		return isset( $d['links'][ $type ] ) ? $d['links'][ $type ] : '';
	}

	/* ------------------------------------------------------------------ settings screen */

	public static function admin_menu() {
		// Under Menus, next to the menus themselves: the one place staff go for menus, hours and links.
		add_submenu_page(
			'edit.php?post_type=armenus_menu',
			__( 'Restaurant details', 'accessible-restaurant-menus' ),
			__( 'Hours & details', 'accessible-restaurant-menus' ),
			ARMenus_Roles::CAP,
			'armenus-details',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_setting() {
		register_setting(
			'armenus_details',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/** Editors and Menu editors (restaurant staff) may change these, not only administrators. */
	public static function option_page_capability() {
		return ARMenus_Roles::CAP;
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( array( 'name', 'street', 'city', 'region', 'postcode', 'phone', 'cuisine', 'price' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
		}
		$out['phone_tel']  = isset( $in['phone_tel'] ) ? preg_replace( '/[^0-9+]/', '', $in['phone_tel'] ) : '';
		$out['email']      = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		$out['hours_note'] = isset( $in['hours_note'] ) ? sanitize_text_field( $in['hours_note'] ) : '';
		$out['hours']      = array();
		if ( ! empty( $in['hours'] ) && is_array( $in['hours'] ) ) {
			foreach ( $in['hours'] as $row ) {
				$days  = isset( $row['days'] ) ? sanitize_text_field( $row['days'] ) : '';
				$times = isset( $row['times'] ) ? sanitize_text_field( $row['times'] ) : '';
				$spec  = isset( $row['spec'] ) ? sanitize_text_field( $row['spec'] ) : '';
				if ( '' !== $days || '' !== $times ) {
					$out['hours'][] = compact( 'days', 'times', 'spec' );
				}
			}
		}
		$out['links'] = array();
		foreach ( array_keys( self::link_types() ) as $type ) {
			if ( ! empty( $in['links'][ $type ] ) ) {
				$out['links'][ $type ] = esc_url_raw( trim( $in['links'][ $type ] ) );
			}
		}
		return $out;
	}

	public static function render_page() {
		if ( ! current_user_can( ARMenus_Roles::CAP ) ) {
			return;
		}
		$d     = self::get();
		$hours = $d['hours'];
		$hours[] = array( 'days' => '', 'times' => '', 'spec' => '' );
		$hours[] = array( 'days' => '', 'times' => '', 'spec' => '' );
		$f = function ( $key ) {
			return self::OPTION . '[' . $key . ']';
		};
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Restaurant details', 'accessible-restaurant-menus' ); ?></h1>
			<p><?php esc_html_e( 'The header buttons, footer, hours page and search results all read these. Change them here and every page follows.', 'accessible-restaurant-menus' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'armenus_details' ); ?>
				<h2><?php esc_html_e( 'Name and address', 'accessible-restaurant-menus' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$rows = array(
						'name'      => __( 'Restaurant name', 'accessible-restaurant-menus' ),
						'street'    => __( 'Street address', 'accessible-restaurant-menus' ),
						'city'      => __( 'City', 'accessible-restaurant-menus' ),
						'region'    => __( 'State or region', 'accessible-restaurant-menus' ),
						'postcode'  => __( 'Postal code', 'accessible-restaurant-menus' ),
						'phone'     => __( 'Phone, as shown', 'accessible-restaurant-menus' ),
						'phone_tel' => __( 'Phone, digits only with country code, e.g. +14155550100 (for tap to call)', 'accessible-restaurant-menus' ),
						'email'     => __( 'Email', 'accessible-restaurant-menus' ),
						'cuisine'   => __( 'Cuisine (for search engines)', 'accessible-restaurant-menus' ),
						'price'     => __( 'Price range, e.g. $$$ (for search engines)', 'accessible-restaurant-menus' ),
					);
					foreach ( $rows as $key => $label ) :
						?>
						<tr>
							<th scope="row"><label for="armenus-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input class="regular-text" type="<?php echo 'email' === $key ? 'email' : 'text'; ?>" id="armenus-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $f( $key ) ); ?>" value="<?php echo esc_attr( $d[ $key ] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2><?php esc_html_e( 'Hours', 'accessible-restaurant-menus' ); ?></h2>
				<p><?php esc_html_e( 'One row per group of days, written the way guests should read it. Clear a row to remove it; save to get more empty rows.', 'accessible-restaurant-menus' ); ?></p>
				<table class="widefat striped" style="max-width:60rem">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Days', 'accessible-restaurant-menus' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Hours', 'accessible-restaurant-menus' ); ?></th>
						<th scope="col"><?php esc_html_e( 'For search engines (optional), e.g. Mo-We 11:30-21:00', 'accessible-restaurant-menus' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $hours as $i => $row ) : ?>
						<tr>
							<td><input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'Days', 'accessible-restaurant-menus' ); ?>" name="<?php echo esc_attr( $f( 'hours' ) . "[$i][days]" ); ?>" value="<?php echo esc_attr( $row['days'] ); ?>" placeholder="Monday – Wednesday"></td>
							<td><input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'Hours', 'accessible-restaurant-menus' ); ?>" name="<?php echo esc_attr( $f( 'hours' ) . "[$i][times]" ); ?>" value="<?php echo esc_attr( $row['times'] ); ?>" placeholder="11:30 am – 9 pm"></td>
							<td><input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'For search engines', 'accessible-restaurant-menus' ); ?>" name="<?php echo esc_attr( $f( 'hours' ) . "[$i][spec]" ); ?>" value="<?php echo esc_attr( $row['spec'] ); ?>" placeholder="Mo-We 11:30-21:00"></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><label for="armenus-hours-note"><?php esc_html_e( 'Note under the hours', 'accessible-restaurant-menus' ); ?></label><br>
				<input class="large-text" type="text" id="armenus-hours-note" name="<?php echo esc_attr( $f( 'hours_note' ) ); ?>" value="<?php echo esc_attr( $d['hours_note'] ); ?>"></p>

				<h2><?php esc_html_e( 'Links', 'accessible-restaurant-menus' ); ?></h2>
				<p><?php esc_html_e( 'Full web addresses. Leave a line empty if the restaurant doesn\'t have it: its button disappears.', 'accessible-restaurant-menus' ); ?></p>
				<table class="form-table" role="presentation">
					<?php foreach ( self::link_types() as $type => $label ) : ?>
						<tr>
							<th scope="row"><label for="armenus-link-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input class="large-text" type="url" id="armenus-link-<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $f( 'links' ) . "[$type]" ); ?>" value="<?php echo esc_attr( isset( $d['links'][ $type ] ) ? $d['links'][ $type ] : '' ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ shortcodes */

	public static function sc_field( $atts ) {
		$atts = shortcode_atts( array( 'field' => 'name', 'link' => 'yes' ), $atts, 'armenus_info' );
		$d    = self::get();
		$link = 'no' !== $atts['link'];
		ARMenus_Front::enqueue();
		switch ( $atts['field'] ) {
			case 'address':
			case 'address_lines':
				$city = trim( $d['city'] . ', ' . $d['region'] . ' ' . $d['postcode'], ', ' );
				$html = 'address' === $atts['field']
					? esc_html( trim( $d['street'] . ', ' . $city, ', ' ) )
					: esc_html( $d['street'] ) . '<br>' . esc_html( $city );
				// With a Map link set, the address opens it (link="no" for plain text).
				$map = isset( $d['links']['map'] ) ? $d['links']['map'] : '';
				if ( $link && $map ) {
					$html = '<a class="armenus-address-link" href="' . esc_url( $map ) . '" target="_blank" rel="noopener">' . $html
						. ARMenus_Front::sr( ' ' . __( '(map, opens in a new tab)', 'accessible-restaurant-menus' ) ) . '</a>';
				}
				return $html;
			case 'phone':
				if ( $link && $d['phone_tel'] ) {
					return '<a href="tel:' . esc_attr( $d['phone_tel'] ) . '">' . esc_html( $d['phone'] ? $d['phone'] : $d['phone_tel'] ) . '</a>';
				}
				return esc_html( $d['phone'] );
			case 'email':
				if ( $link && $d['email'] ) {
					return '<a href="mailto:' . esc_attr( antispambot( $d['email'] ) ) . '">' . esc_html( antispambot( $d['email'] ) ) . '</a>';
				}
				return esc_html( $d['email'] );
			default:
				return isset( $d[ $atts['field'] ] ) && is_string( $d[ $atts['field'] ] ) ? esc_html( $d[ $atts['field'] ] ) : '';
		}
	}

	public static function sc_hours( $atts ) {
		$atts = shortcode_atts( array( 'note' => 'yes' ), $atts, 'armenus_hours' );
		$d    = self::get();
		if ( empty( $d['hours'] ) ) {
			return '';
		}
		ARMenus_Front::enqueue();
		$html = '<dl class="armenus-hours">';
		foreach ( $d['hours'] as $row ) {
			$html .= '<div class="armenus-hours__row"><dt class="armenus-hours__days">' . esc_html( $row['days'] ) . '</dt><dd class="armenus-hours__times">' . esc_html( $row['times'] ) . '</dd></div>';
		}
		$html .= '</dl>';
		if ( 'no' !== $atts['note'] && $d['hours_note'] ) {
			$html .= '<p class="armenus-hours__note">' . esc_html( $d['hours_note'] ) . '</p>';
		}
		return $html;
	}

	/**
	 * A link from the Links list. Outside links open in a new tab and say so to screen readers.
	 */
	public static function sc_link( $atts ) {
		$atts = shortcode_atts(
			array(
				'type'  => 'reserve',
				'text'  => '',
				'class' => '',
				'newtab' => 'yes',
			),
			$atts,
			'armenus_link'
		);
		$url = self::link( $atts['type'] );
		if ( ! $url ) {
			return '';
		}
		ARMenus_Front::enqueue();
		$types = self::link_types();
		$text  = '' !== $atts['text'] ? $atts['text'] : ( isset( $types[ $atts['type'] ] ) ? $types[ $atts['type'] ] : $url );
		return self::anchor( $url, $text, 'armenus-link armenus-link--' . sanitize_html_class( $atts['type'] ) . ' ' . $atts['class'], 'no' !== $atts['newtab'] );
	}

	/** An <a>; external links in a new tab get a visually hidden "(opens in a new tab)". */
	public static function anchor( $url, $text, $class = '', $newtab = true ) {
		$host     = wp_parse_url( home_url(), PHP_URL_HOST );
		$external = wp_parse_url( $url, PHP_URL_HOST ) && wp_parse_url( $url, PHP_URL_HOST ) !== $host;
		$attrs    = ' href="' . esc_url( $url ) . '"';
		$attrs   .= trim( $class ) ? ' class="' . esc_attr( trim( $class ) ) . '"' : '';
		$extra    = '';
		if ( $external && $newtab ) {
			$attrs .= ' target="_blank" rel="noopener"';
			$extra  = ARMenus_Front::sr( ' ' . __( '(opens in a new tab)', 'accessible-restaurant-menus' ) );
		}
		return '<a' . $attrs . '>' . esc_html( $text ) . $extra . '</a>';
	}
}

add_filter( 'option_page_capability_armenus_details', array( 'ARMenus_Details', 'option_page_capability' ) );
