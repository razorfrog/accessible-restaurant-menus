<?php
/**
 * Restaurant details: one settings screen (Menus › Hours & details) for the name, address, phone, email,
 * hours and outside links, read by shortcodes so the header, footer, hours page and schema agree.
 *
 * [armenus_info field="address" location=""]      one field (name, street, city, region, postcode, address,
 *                                      address_lines, phone, email, hours_note; the address links to
 *                                      the Map link and the phone to tel:, unless link="no")
 * [armenus_hours]                      the opening hours as a description list
 * [armenus_link type="reserve" text="Reserve a table"]   a link from the Links list, with a new-tab notice
 *
 * More than one location: the main details are the first location, and Hours & details has a tab for
 * each other one (option armenus_locations, slug => fields). Each shortcode takes location="<slug>".
 * A location's empty links fall back to the main location's, except the map link.
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Details {

	const OPTION    = 'armenus_details';
	const LOCATIONS = 'armenus_locations';

	/** Fields every location has. */
	const FIELDS = array( 'label', 'name', 'street', 'city', 'region', 'postcode', 'phone', 'phone_tel', 'email', 'hours', 'hours_note', 'links' );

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

	/** The other locations as saved: slug => fields. */
	public static function extra() {
		$all = get_option( self::LOCATIONS, array() );
		return is_array( $all ) ? $all : array();
	}

	/** Every location for a dropdown: '' (the main one) first, then slug => name. */
	public static function locations() {
		$main = self::get();
		$out  = array( '' => '' !== $main['label'] ? $main['label'] : __( 'Main location', 'accessible-restaurant-menus' ) );
		foreach ( self::extra() as $slug => $l ) {
			$out[ $slug ] = isset( $l['label'] ) ? $l['label'] : $slug;
		}
		return $out;
	}

	/**
	 * One location's details: the main one for '' or an unknown slug. Another location takes the main
	 * name, cuisine and price range, and the main links it leaves empty (not the map).
	 */
	public static function get( $loc = '' ) {
		$d    = get_option( self::OPTION, array() );
		$d    = is_array( $d ) ? $d : array();
		$main = self::with_defaults( $d );
		$all  = self::extra();
		$loc  = (string) $loc;
		if ( '' === $loc || ! isset( $all[ $loc ] ) ) {
			$main['slug'] = '';
			return $main;
		}
		$l = self::with_defaults( $all[ $loc ] );
		if ( '' === $l['name'] ) {
			$l['name'] = $main['name'];
		}
		$l['cuisine'] = $main['cuisine'];
		$l['price']   = $main['price'];
		foreach ( $main['links'] as $type => $url ) {
			if ( 'map' !== $type && empty( $l['links'][ $type ] ) ) {
				$l['links'][ $type ] = $url;
			}
		}
		$l['slug'] = $loc;
		return $l;
	}

	private static function with_defaults( $d ) {
		return wp_parse_args(
			$d,
			array(
				'label'      => '',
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

	public static function link( $type, $loc = '' ) {
		$d = self::get( $loc );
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
		register_setting(
			'armenus_details',
			self::LOCATIONS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_locations' ),
			)
		);
	}

	/** Editors and Menu editors (restaurant staff) may change these, not only administrators. */
	public static function option_page_capability() {
		return ARMenus_Roles::CAP;
	}

	/**
	 * The main location. Both options save from the same screen, which posts only the location being
	 * edited, so an option that wasn't posted keeps what it had.
	 */
	public static function sanitize( $in ) {
		if ( ! is_array( $in ) ) {
			$old = get_option( self::OPTION, array() );
			return is_array( $old ) ? $old : array();
		}
		$out            = self::sanitize_fields( $in );
		$out['cuisine'] = isset( $in['cuisine'] ) ? sanitize_text_field( $in['cuisine'] ) : '';
		$out['price']   = isset( $in['price'] ) ? sanitize_text_field( $in['price'] ) : '';
		return $out;
	}

	/** The other locations: updates the one posted, adds a new one (key __new) or deletes one (_delete). */
	public static function sanitize_locations( $in ) {
		// The first save of a new option runs this twice (update_option, then add_option), the second
		// time on our own result: hand that back as it is.
		static $last = null;
		if ( null !== $last && $in === $last ) {
			return $last;
		}
		$all = self::extra();
		if ( ! is_array( $in ) ) {
			return $all;
		}
		foreach ( $in as $key => $loc ) {
			if ( ! is_array( $loc ) ) {
				continue;
			}
			if ( '__new' === $key ) {
				$fields = self::sanitize_fields( $loc );
				if ( '' === $fields['label'] ) {
					add_settings_error( self::LOCATIONS, 'armenus-no-name', __( 'Give the new location a name.', 'accessible-restaurant-menus' ) );
					continue;
				}
				$slug = self::new_slug( $fields['label'], $all );
				$all[ $slug ] = $fields;
				$last         = $all;
				// Back on the screen, show the location just added.
				add_filter(
					'wp_redirect',
					function ( $url ) use ( $slug ) {
						return add_query_arg( 'loc', $slug, $url );
					}
				);
				continue;
			}
			$key = sanitize_key( $key );
			if ( ! isset( $all[ $key ] ) ) {
				continue;
			}
			if ( ! empty( $loc['_delete'] ) ) {
				unset( $all[ $key ] );
				add_filter(
					'wp_redirect',
					function ( $url ) {
						return remove_query_arg( 'loc', $url );
					}
				);
				continue;
			}
			$fields = self::sanitize_fields( $loc );
			if ( '' === $fields['label'] ) {
				$fields['label'] = $all[ $key ]['label'];
			}
			$all[ $key ] = $fields;
		}
		$last = $all;
		return $all;
	}

	/**
	 * A short name for a new location, for shortcodes and the tab's address: plain a-z, 0-9 and dashes
	 * (a name in another script becomes location, location-2...), never "new" or "main" (the add tab
	 * and the main location in [armenus_menu_links]), and not one already used.
	 */
	private static function new_slug( $label, $all ) {
		$slug = sanitize_title( remove_accents( $label ) );
		if ( '' === $slug || ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			$slug = 'location';
		}
		$base = $slug;
		for ( $n = 2; isset( $all[ $slug ] ) || in_array( $slug, array( 'new', 'main' ), true ); $n++ ) {
			$slug = $base . '-' . $n;
		}
		return $slug;
	}

	private static function sanitize_fields( $in ) {
		$out = array();
		foreach ( array( 'label', 'name', 'street', 'city', 'region', 'postcode', 'phone' ) as $k ) {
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
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which tab to show.
		$loc   = isset( $_GET['loc'] ) ? sanitize_key( wp_unslash( $_GET['loc'] ) ) : '';
		$extra = self::extra();
		if ( '' !== $loc && 'new' !== $loc && ! isset( $extra[ $loc ] ) ) {
			$loc = '';
		}
		$main    = self::get();
		$is_main = '' === $loc;
		$is_new  = 'new' === $loc;
		if ( $is_main ) {
			$d = $main;
			$f = function ( $key ) {
				return self::OPTION . '[' . $key . ']';
			};
		} else {
			$key = $is_new ? '__new' : $loc;
			$d   = self::with_defaults( $is_new ? array( 'name' => '' ) : $extra[ $loc ] );
			$f   = function ( $field ) use ( $key ) {
				return self::LOCATIONS . '[' . $key . '][' . $field . ']';
			};
		}
		$hours   = $d['hours'];
		$hours[] = array( 'days' => '', 'times' => '', 'spec' => '' );
		$hours[] = array( 'days' => '', 'times' => '', 'spec' => '' );
		$base    = admin_url( 'edit.php?post_type=armenus_menu&page=armenus-details' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Restaurant details', 'accessible-restaurant-menus' ); ?></h1>
			<p><?php esc_html_e( 'The header buttons, footer, hours page and search results all read these. Change them here and every page follows.', 'accessible-restaurant-menus' ); ?></p>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Locations', 'accessible-restaurant-menus' ); ?>">
				<?php foreach ( self::locations() as $slug => $label ) : ?>
					<a class="nav-tab<?php echo $slug === $loc ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( '' === $slug ? $base : add_query_arg( 'loc', $slug, $base ) ); ?>"<?php echo $slug === $loc ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
				<a class="nav-tab<?php echo $is_new ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'loc', 'new', $base ) ); ?>"<?php echo $is_new ? ' aria-current="page"' : ''; ?>><?php esc_html_e( '+ Add a location', 'accessible-restaurant-menus' ); ?></a>
			</nav>
			<?php if ( $is_new ) : ?>
				<p><?php esc_html_e( 'For a restaurant with more than one location. Each location has its own address, phone and hours; each menu can then be set to one location.', 'accessible-restaurant-menus' ); ?></p>
			<?php elseif ( ! $is_main ) : ?>
				<p>
				<?php
				/* translators: %s: shortcode */
				printf( esc_html__( 'Show these details with location="%s" on the shortcodes, or pick the location in the block or widget.', 'accessible-restaurant-menus' ), esc_html( $loc ) );
				?>
				</p>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'armenus_details' ); ?>
				<h2><?php esc_html_e( 'Name and address', 'accessible-restaurant-menus' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$rows = array(
						'label'     => $is_main ? __( 'Location name (only needed with more than one location, e.g. San Francisco)', 'accessible-restaurant-menus' ) : __( 'Location name, e.g. Oakland', 'accessible-restaurant-menus' ),
						'name'      => $is_main ? __( 'Restaurant name', 'accessible-restaurant-menus' ) : __( 'Restaurant name, if different here', 'accessible-restaurant-menus' ),
						'street'    => __( 'Street address', 'accessible-restaurant-menus' ),
						'city'      => __( 'City', 'accessible-restaurant-menus' ),
						'region'    => __( 'State or region', 'accessible-restaurant-menus' ),
						'postcode'  => __( 'Postal code', 'accessible-restaurant-menus' ),
						'phone'     => __( 'Phone, as shown', 'accessible-restaurant-menus' ),
						'phone_tel' => __( 'Phone, digits only with country code, e.g. +14155550100 (for tap to call)', 'accessible-restaurant-menus' ),
						'email'     => __( 'Email', 'accessible-restaurant-menus' ),
					);
					if ( $is_main ) {
						$rows['cuisine'] = __( 'Cuisine (for search engines)', 'accessible-restaurant-menus' );
						$rows['price']   = __( 'Price range, e.g. $$$ (for search engines)', 'accessible-restaurant-menus' );
					}
					foreach ( $rows as $key => $label ) :
						?>
						<tr>
							<th scope="row"><label for="armenus-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input class="regular-text" type="<?php echo 'email' === $key ? 'email' : 'text'; ?>" id="armenus-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $f( $key ) ); ?>" value="<?php echo esc_attr( $d[ $key ] ); ?>"<?php echo ( 'label' === $key && ! $is_main ) ? ' required' : ''; ?><?php echo ( 'name' === $key && ! $is_main ) ? ' placeholder="' . esc_attr( $main['name'] ) . '"' : ''; ?>></td>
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
				<p>
				<?php
				if ( $is_main ) {
					esc_html_e( 'Full web addresses. Leave a line empty if the restaurant doesn\'t have it: its button disappears.', 'accessible-restaurant-menus' );
				} else {
					esc_html_e( 'Full web addresses. An empty line uses the main location\'s link, except the map.', 'accessible-restaurant-menus' );
				}
				?>
				</p>
				<table class="form-table" role="presentation">
					<?php foreach ( self::link_types() as $type => $label ) : ?>
						<tr>
							<th scope="row"><label for="armenus-link-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input class="large-text" type="url" id="armenus-link-<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $f( 'links' ) . "[$type]" ); ?>" value="<?php echo esc_attr( isset( $d['links'][ $type ] ) ? $d['links'][ $type ] : '' ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php if ( ! $is_main && ! $is_new ) : ?>
					<h2><?php esc_html_e( 'Delete this location', 'accessible-restaurant-menus' ); ?></h2>
					<p><label><input type="checkbox" name="<?php echo esc_attr( $f( '_delete' ) ); ?>" value="1"> <?php esc_html_e( 'Delete this location when I save. Its menus move to the main location; they aren\'t deleted.', 'accessible-restaurant-menus' ); ?></label></p>
				<?php endif; ?>
				<?php submit_button( $is_new ? __( 'Add location', 'accessible-restaurant-menus' ) : null ); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ shortcodes */

	public static function sc_field( $atts ) {
		$atts = shortcode_atts( array( 'field' => 'name', 'link' => 'yes', 'location' => '' ), $atts, 'armenus_info' );
		$d    = self::get( $atts['location'] );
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
		$atts = shortcode_atts( array( 'note' => 'yes', 'location' => '' ), $atts, 'armenus_hours' );
		$d    = self::get( $atts['location'] );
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
				'location' => '',
			),
			$atts,
			'armenus_link'
		);
		$url = self::link( $atts['type'], $atts['location'] );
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
