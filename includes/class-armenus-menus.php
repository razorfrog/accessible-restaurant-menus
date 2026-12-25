<?php
/**
 * Menus: a "Menu" post type. Each menu is one post whose edit screen is a table of sections and dishes
 * (name, description, price, dietary tags, Hide). It's stored as JSON in one meta field that WordPress
 * keeps in revisions, so staff can undo a change from the Revisions screen.
 *
 * [armenus_menu menu="dinner"]        one menu (slug or ID): sections as headings, dishes as a list
 * [armenus_menu_links]                links to every menu that has a page, the current one marked; style="sidebar"
 *                                     puts them beside the menu that follows, with its sections (Settings sets the default)
 * [armenus_menu ... print="yes"]       adds a "Print this menu" link to the printable page (class-armenus-print.php)
 * [armenus_menu_legend]               what the dietary letters mean
 * [armenus_featured menu="" limit="6"] the dishes marked Featured (one menu, or all), with their photos
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Menus {

	const CPT  = 'armenus_menu';
	const META = 'armenus_data';
	const PAGE = 'armenus_page';
	const LOCATION = 'armenus_location';
	const DATE_HOOK = 'armenus_menu_date_change';

	/** Menus printed on this page, for the JSON-LD in the footer. */
	private static $printed = array();

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_shortcode( 'armenus_menu', array( __CLASS__, 'sc_menu' ) );
		add_shortcode( 'armenus_menu_links', array( __CLASS__, 'sc_links' ) );
		add_shortcode( 'armenus_menu_legend', array( __CLASS__, 'sc_legend' ) );
		add_shortcode( 'armenus_featured', array( __CLASS__, 'sc_featured' ) );
		add_action( 'wp_footer', array( __CLASS__, 'schema' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'nav_assets_early' ) );
		add_action( self::DATE_HOOK, array( __CLASS__, 'date_change' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'unschedule' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status_change' ), 10, 3 );
		add_action( 'wp_restore_post_revision', array( __CLASS__, 'schedule' ) ); // A restored revision can bring other dates back.
		add_action( 'admin_init', array( __CLASS__, 'schedule_all_once' ) );
	}

	/** Dietary tags: key => array( short label shown, full name read out ). Set in Menus › Settings; the armenus_dietary_tags filter runs last. */
	public static function tags() {
		return apply_filters( 'armenus_dietary_tags', ARMenus_Settings::tags() );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'        => array(
					'name'          => __( 'Menus', 'accessible-restaurant-menus' ),
					'singular_name' => __( 'Menu', 'accessible-restaurant-menus' ),
					'add_new_item'  => __( 'Add menu', 'accessible-restaurant-menus' ),
					'edit_item'     => __( 'Edit menu', 'accessible-restaurant-menus' ),
					'all_items'     => __( 'All menus', 'accessible-restaurant-menus' ),
					'search_items'  => __( 'Search menus', 'accessible-restaurant-menus' ),
					'not_found'     => __( 'No menus found.', 'accessible-restaurant-menus' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_rest'  => false, // the classic edit screen: one plain form
				'menu_icon'     => 'dashicons-food',
				'menu_position' => 21,
				'supports'      => array( 'title', 'revisions', 'page-attributes' ),
				'map_meta_cap'  => true,
				// Its own capabilities, so the "Menu editor" role can edit menus without editing pages (see ARMenus_Roles).
				'capability_type' => array( 'armenus_menu', 'armenus_menus' ),
			)
		);
		register_post_meta(
			self::CPT,
			self::META,
			array(
				'type'              => 'string',
				'single'            => true,
				'revisions_enabled' => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_armenus_menus' );
				},
			)
		);
		register_post_meta(
			self::CPT,
			self::LOCATION,
			array(
				'type'              => 'string',
				'single'            => true,
				'revisions_enabled' => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_armenus_menus' );
				},
			)
		);
		register_post_meta(
			self::CPT,
			self::PAGE,
			array(
				'type'              => 'integer',
				'single'            => true,
				'revisions_enabled' => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_armenus_menus' );
				},
			)
		);
	}

	/** The stored menu, always in the full shape. */
	public static function data( $post_id ) {
		$raw  = get_post_meta( $post_id, self::META, true );
		$data = $raw ? json_decode( $raw, true ) : array();
		$data = is_array( $data ) ? $data : array();
		$data = wp_parse_args( $data, array( 'intro' => '', 'footer' => '', 'sections' => array() ) );
		foreach ( $data['sections'] as &$sec ) {
			$sec = wp_parse_args( $sec, array( 'title' => '', 'note' => '', 'hidden' => false, 'sub' => false, 'from' => '', 'until' => '', 'items' => array() ) );
			foreach ( $sec['items'] as &$it ) {
				$it = wp_parse_args( $it, array( 'name' => '', 'desc' => '', 'price' => '', 'price_label' => '', 'more' => array(), 'tags' => array(), 'hidden' => false, 'featured' => false, 'image' => 0, 'alt' => '', 'soldout' => '' ) );
			}
			unset( $it );
		}
		unset( $sec );
		return $data;
	}

	/** A menu's location slug, or '' for the main one (also when its location was deleted). */
	public static function location( $post_id ) {
		$loc = (string) get_post_meta( $post_id, self::LOCATION, true );
		return '' !== $loc && isset( ARMenus_Details::extra()[ $loc ] ) ? $loc : '';
	}

	/** Ids used on this page so far, so the same menu twice (or two sections with one title) stay unique. */
	private static $ids = array();

	private static function unique_id( $id ) {
		$base = $id;
		for ( $n = 2; isset( self::$ids[ $id ] ); $n++ ) {
			$id = $base . '-' . $n;
		}
		self::$ids[ $id ] = true;
		return $id;
	}

	/** Whether a section shows today: not hidden, and inside its dates (site time zone) if it has any. */
	public static function section_live( $s ) {
		if ( ! empty( $s['hidden'] ) ) {
			return false;
		}
		$today = wp_date( 'Y-m-d' );
		return ( empty( $s['from'] ) || $today >= $s['from'] ) && ( empty( $s['until'] ) || $today <= $s['until'] );
	}

	/** Whether a dish is marked sold out for today (the mark holds the day it was set, site time). */
	public static function sold_out( $i ) {
		return ! empty( $i['soldout'] ) && wp_date( 'Y-m-d' ) === $i['soldout'];
	}

	/** The sections and dishes guests see today: hidden ones and sections outside their dates left out. */
	public static function visible( $data ) {
		$out = array();
		foreach ( $data['sections'] as $n => $s ) {
			if ( ! self::section_live( $s ) ) {
				continue;
			}
			$s['items'] = array_values(
				array_filter(
					$s['items'],
					function ( $i ) {
						return empty( $i['hidden'] );
					}
				)
			);
			$out[ $n ] = $s;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ edit screen */

	public static function meta_boxes() {
		add_meta_box( 'armenus-editor', __( 'Sections and dishes', 'accessible-restaurant-menus' ), array( __CLASS__, 'editor_box' ), self::CPT, 'normal', 'high' );
		add_meta_box( 'armenus-page', __( 'Menu page', 'accessible-restaurant-menus' ), array( __CLASS__, 'page_box' ), self::CPT, 'side' );
	}

	public static function editor_box( $post ) {
		wp_nonce_field( 'armenus_save', 'armenus_nonce' );
		$tags = array();
		foreach ( self::tags() as $key => $t ) {
			$tags[] = array( 'key' => $key, 'short' => $t[0], 'name' => $t[1] );
		}
		?>
		<p class="description"><?php esc_html_e( 'Long menus start with their sections closed: click Open under a section (or use Jump to) to see its items. Drag the ☰ handles to reorder, or use Move up and Move down. "Hide" keeps a dish or section here but takes it off the website (for something seasonal or off the menu for a while); "Sold out today" shows the dish as sold out until midnight, then clears itself. Save with the Update button at the bottom of the screen; Revisions lists earlier versions you can go back to.', 'accessible-restaurant-menus' ); ?></p>
		<textarea id="armenus-data" name="armenus_data" hidden><?php echo esc_textarea( wp_json_encode( self::data( $post->ID ) ) ); ?></textarea>
		<?php
		$page = (int) get_post_meta( $post->ID, self::PAGE, true );
		$view = ( $page && 'publish' === get_post_status( $page ) && 'publish' === $post->post_status ) ? get_permalink( $page ) : '';
		?>
		<?php
		$images = array();
		foreach ( self::data( $post->ID )['sections'] as $s ) {
			foreach ( $s['items'] as $i ) {
				if ( ! empty( $i['image'] ) && wp_attachment_is_image( $i['image'] ) ) {
					$src                     = wp_get_attachment_image_src( $i['image'], 'thumbnail' );
					$images[ $i['image'] ] = array( 'thumb' => $src ? $src[0] : '' );
				}
			}
		}
		?>
		<div id="armenus-app" data-post="<?php echo esc_attr( $post->ID ); ?>" data-view="<?php echo esc_url( $view ); ?>" data-tags="<?php echo esc_attr( wp_json_encode( $tags ) ); ?>" data-images="<?php echo esc_attr( wp_json_encode( (object) $images ) ); ?>" data-media="<?php echo current_user_can( 'upload_files' ) ? '1' : '0'; ?>" data-today="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" data-tz-offset="<?php echo esc_attr( (string) ( wp_timezone()->getOffset( new DateTime( 'now' ) ) / 60 ) ); ?>"></div>
		<noscript><p><?php esc_html_e( 'The menu editor needs JavaScript.', 'accessible-restaurant-menus' ); ?></p></noscript>
		<?php
	}

	public static function page_box( $post ) {
		$page = (int) get_post_meta( $post->ID, self::PAGE, true );
		echo '<p><label for="armenus-page-select">' . esc_html__( 'The page that shows this menu. Used for the links between menus and for search engines.', 'accessible-restaurant-menus' ) . '</label></p>';
		wp_dropdown_pages(
			array(
				'name'              => 'armenus_page',
				'id'                => 'armenus-page-select',
				'selected'          => $page, // phpcs:ignore WordPress.Security.EscapeOutput -- wp_dropdown_pages escapes.
				'show_option_none'  => esc_html__( '— None —', 'accessible-restaurant-menus' ),
				'option_none_value' => 0,
			)
		);
		// The location, once Hours & details has more than one.
		$locs = ARMenus_Details::locations();
		if ( count( $locs ) > 1 ) {
			$cur = self::location( $post->ID );
			echo '<p><label for="armenus-location">' . esc_html__( 'Location (its address and hours go on the printable menu and in search results):', 'accessible-restaurant-menus' ) . '</label><br><select name="armenus_location" id="armenus-location">';
			foreach ( $locs as $slug => $label ) {
				echo '<option value="' . esc_attr( $slug ) . '"' . selected( $cur, $slug, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></p>';
		}
		$code = '[armenus_menu menu="' . $post->post_name . '"]';
		echo '<p>' . esc_html__( 'Shortcode for the page (or use the "Restaurant menu" element in WPBakery):', 'accessible-restaurant-menus' ) . '<br><code>' . esc_html( $code ) . '</code></p>';
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['armenus_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['armenus_nonce'] ), 'armenus_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['armenus_data'] ) ) {
			$in = json_decode( wp_unslash( $_POST['armenus_data'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decoded, then every field sanitized below.
			if ( is_array( $in ) ) {
				update_post_meta( $post_id, self::META, wp_slash( wp_json_encode( self::sanitize( $in ) ) ) );
			}
		}
		if ( isset( $_POST['armenus_page'] ) ) {
			update_post_meta( $post_id, self::PAGE, absint( $_POST['armenus_page'] ) );
		}
		if ( isset( $_POST['armenus_location'] ) ) {
			update_post_meta( $post_id, self::LOCATION, sanitize_key( wp_unslash( $_POST['armenus_location'] ) ) );
		}
		self::schedule( $post_id );
		// The menu shows on another page (and in Featured dishes), which a page cache won't clear for a menu edit.
		if ( 'publish' === $post->post_status ) {
			self::clear_caches( $post_id );
		}
	}

	/* ------------------------------------------------------------------ dated sections and page caches */

	/**
	 * A section with dates appears and disappears at midnight (site time) without anyone saving, so a
	 * cached copy of the page would keep showing yesterday's menu. Schedule a cache clear for each
	 * upcoming start (its day) and end (the day after), replacing what was scheduled before.
	 */
	public static function schedule( $post_id ) {
		self::unschedule( $post_id );
		if ( 'publish' !== get_post_status( $post_id ) ) {
			return;
		}
		$days = array();
		foreach ( self::data( $post_id )['sections'] as $sec ) {
			if ( ! empty( $sec['from'] ) ) {
				$days[] = $sec['from'];
			}
			if ( ! empty( $sec['until'] ) ) {
				$days[] = gmdate( 'Y-m-d', strtotime( $sec['until'] . ' +1 day' ) );
			}
			foreach ( $sec['items'] as $i ) {
				if ( self::sold_out( $i ) ) {
					$days[] = wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ); // "Sold out today" ends at midnight.
				}
			}
		}
		$now = time();
		foreach ( array_unique( $days ) as $day ) {
			$at = date_create_immutable( $day . ' 00:00:30', wp_timezone() );
			if ( $at && $at->getTimestamp() > $now ) {
				wp_schedule_single_event( $at->getTimestamp(), self::DATE_HOOK, array( (int) $post_id, $day ) );
			}
		}
	}

	/** Published, unpublished or trashed (also from Quick Edit): schedule again, or drop the schedule. */
	public static function status_change( $new_status, $old_status, $post ) {
		if ( self::CPT === $post->post_type && $new_status !== $old_status ) {
			self::schedule( $post->ID );
		}
	}

	/** Menus saved before this version (or while the plugin was off) get their schedule once. */
	public static function schedule_all_once() {
		if ( get_option( 'armenus_dates_scheduled' ) === ARMENUS_VERSION ) {
			return;
		}
		foreach ( get_posts( array( 'post_type' => self::CPT, 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			self::schedule( $id );
		}
		update_option( 'armenus_dates_scheduled', ARMENUS_VERSION, false );
	}

	/** On deactivation: drop every scheduled cache clear (they come back when it's active again). */
	public static function deactivate() {
		wp_unschedule_hook( self::DATE_HOOK );
		delete_option( 'armenus_dates_scheduled' );
	}

	public static function unschedule( $post_id ) {
		if ( self::CPT !== get_post_type( $post_id ) ) {
			return;
		}
		$crons = _get_cron_array();
		foreach ( is_array( $crons ) ? $crons : array() as $time => $hooks ) {
			if ( empty( $hooks[ self::DATE_HOOK ] ) ) {
				continue;
			}
			foreach ( $hooks[ self::DATE_HOOK ] as $event ) {
				if ( isset( $event['args'][0] ) && (int) $event['args'][0] === (int) $post_id ) {
					wp_unschedule_event( $time, self::DATE_HOOK, $event['args'] );
				}
			}
		}
	}

	/**
	 * A dated section just started or ended: clear page caches. The menu can sit on any page (and the
	 * Featured dishes block on the home page), so the whole site cache is cleared, through whichever
	 * cache plugin is there. Hook armenus_menu_dates_changed to clear another cache (a CDN, say).
	 */
	public static function date_change( $post_id ) {
		$page = self::clear_caches( $post_id );
		do_action( 'armenus_menu_dates_changed', (int) $post_id, $page );
	}

	/** Clear page caches after a menu changes, through whichever cache plugin is there. Returns the menu's page id. */
	public static function clear_caches( $post_id ) {
		$page = (int) get_post_meta( $post_id, self::PAGE, true );
		if ( $page ) {
			clean_post_cache( $page );
		}
		do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Nginx Helper's own hook (GridPane and others).
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache(); // WP Super Cache.
		}
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Breeze's own hook.
		do_action( 'armenus_menu_caches_cleared', (int) $post_id, $page ); // Hook this to clear another cache (a CDN, say).
		return $page;
	}

	private static function sanitize( $in ) {
		$tags = array_keys( self::tags() );
		$image = function ( $id ) {
			$id = absint( $id );
			return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
		};
		$text = function ( $v ) {
			return is_string( $v ) ? sanitize_textarea_field( $v ) : '';
		};
		// Section dates: YYYY-MM-DD or empty.
		$date = function ( $v ) {
			return is_string( $v ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		};
		$out = array(
			'intro'    => $text( isset( $in['intro'] ) ? $in['intro'] : '' ),
			'footer'   => $text( isset( $in['footer'] ) ? $in['footer'] : '' ),
			'sections' => array(),
		);
		foreach ( isset( $in['sections'] ) && is_array( $in['sections'] ) ? $in['sections'] : array() as $s ) {
			$section = array(
				'title'  => sanitize_text_field( isset( $s['title'] ) ? $s['title'] : '' ),
				'note'   => $text( isset( $s['note'] ) ? $s['note'] : '' ),
				'hidden' => ! empty( $s['hidden'] ),
				'sub'    => ! empty( $s['sub'] ),
				'from'   => $date( isset( $s['from'] ) ? $s['from'] : '' ),
				'until'  => $date( isset( $s['until'] ) ? $s['until'] : '' ),
				'items'  => array(),
			);
			foreach ( isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array() as $i ) {
				$item = array(
					'name'   => sanitize_text_field( isset( $i['name'] ) ? $i['name'] : '' ),
					'desc'   => $text( isset( $i['desc'] ) ? $i['desc'] : '' ),
					'price'  => sanitize_text_field( isset( $i['price'] ) ? $i['price'] : '' ),
					'tags'   => array_values( array_intersect( $tags, isset( $i['tags'] ) && is_array( $i['tags'] ) ? $i['tags'] : array() ) ),
					'hidden'   => ! empty( $i['hidden'] ),
					'featured' => ! empty( $i['featured'] ),
					// The day it was marked sold out; kept only while that day is today.
					'soldout'  => ( isset( $i['soldout'] ) && wp_date( 'Y-m-d' ) === $date( $i['soldout'] ) ) ? $i['soldout'] : '',
					'image'    => $image( isset( $i['image'] ) ? $i['image'] : 0 ),
					'alt'      => sanitize_text_field( isset( $i['alt'] ) ? $i['alt'] : '' ),
					// A label for the first price ("Glass") and more prices ("Bottle", "$48"), up to six in all.
					'price_label' => sanitize_text_field( isset( $i['price_label'] ) ? $i['price_label'] : '' ),
					'more'        => array(),
				);
				foreach ( isset( $i['more'] ) && is_array( $i['more'] ) ? array_slice( $i['more'], 0, 5 ) : array() as $m ) {
					$row = array(
						'label' => sanitize_text_field( isset( $m['label'] ) ? $m['label'] : '' ),
						'price' => sanitize_text_field( isset( $m['price'] ) ? $m['price'] : '' ),
					);
					if ( '' !== $row['label'] || '' !== $row['price'] ) {
						$item['more'][] = $row;
					}
				}
				if ( ! $item['image'] ) {
					$item['alt'] = '';
				}
				if ( '' !== $item['name'] || '' !== $item['desc'] ) {
					$section['items'][] = $item;
				}
			}
			if ( '' !== $section['title'] || $section['items'] ) {
				$out['sections'][] = $section;
			}
		}
		return $out;
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || self::CPT !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'armenus-admin', ARMENUS_URL . 'assets/admin.css', array(), ARMENUS_VERSION );
		wp_enqueue_script( 'armenus-admin', ARMENUS_URL . 'assets/admin.js', array( 'jquery-ui-sortable', 'wp-i18n', 'wp-a11y' ), ARMENUS_VERSION, true );
		wp_set_script_translations( 'armenus-admin', 'accessible-restaurant-menus' );
	}

	/* ------------------------------------------------------------------ output */

	public static function find( $menu ) {
		if ( is_numeric( $menu ) ) {
			$post = get_post( (int) $menu );
		} else {
			$posts = get_posts( array( 'post_type' => self::CPT, 'name' => sanitize_title( $menu ), 'numberposts' => 1 ) );
			$post  = $posts ? $posts[0] : null;
			if ( ! $post ) {
				// The menu's slug was changed after a page started showing it: WordPress keeps the old one.
				$posts = get_posts(
					array(
						'post_type'   => self::CPT,
						'numberposts' => 1,
						'meta_key'    => '_wp_old_slug', // phpcs:ignore WordPress.DB.SlowDBQuery -- only when the slug isn't found.
						'meta_value'  => sanitize_title( $menu ), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				);
				$post  = $posts ? $posts[0] : null;
			}
		}
		return ( $post && self::CPT === $post->post_type && 'publish' === $post->post_status ) ? $post : null;
	}

	/** Paragraphs from plain text: blank lines split paragraphs, single line breaks stay. */
	private static function paras( $text, $class ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		$html = '';
		foreach ( preg_split( "/\n\s*\n/", $text ) as $p ) {
			$html .= '<p class="' . esc_attr( $class ) . '">' . nl2br( esc_html( trim( $p ) ) ) . '</p>';
		}
		return $html;
	}

	public static function sc_menu( $atts ) {
		$atts = shortcode_atts( array( 'menu' => '', 'heading' => '2', 'title' => 'no', 'images' => 'yes', 'print' => 'no' ), $atts, 'armenus_menu' );
		$show_images = 'no' !== $atts['images'];
		$post = self::find( $atts['menu'] );
		if ( ! $post ) {
			return current_user_can( 'edit_pages' ) ? '<p><em>' . esc_html__( 'Menu not found.', 'accessible-restaurant-menus' ) . '</em></p>' : '';
		}
		ARMenus_Front::enqueue();
		$data  = self::data( $post->ID );
		$tags  = self::tags();
		$h     = max( 2, min( 5, (int) $atts['heading'] ) );
		$hi    = 'h' . $h;
		$slug  = sanitize_html_class( $post->post_name );
		self::$printed[ $post->ID ] = $data;

		$html = 'yes' === $atts['print'] ? ARMenus_Print::link( $post ) : '';
		$html .= '<div class="armenus-menu armenus-menu--' . esc_attr( $slug ) . '">';
		if ( 'yes' === $atts['title'] ) {
			$html .= '<' . $hi . ' class="armenus-menu__title">' . esc_html( get_the_title( $post ) ) . '</' . $hi . '>';
			$hi    = 'h' . min( 6, $h + 1 );
		}
		$html .= self::paras( $data['intro'], 'armenus-menu__intro' );
		$toc   = array();
		foreach ( self::visible( $data ) as $n => $s ) {
			$items = $s['items'];
			// A subsection (e.g. "Bubbles" under "Wine List") gets a heading one level down.
			$sub   = ! empty( $s['sub'] );
			$sh    = $sub ? 'h' . min( 6, (int) substr( $hi, 1 ) + 1 ) : $hi;
			$id    = self::unique_id( 'menu-' . $slug . '-' . ( sanitize_title( $s['title'] ) ? sanitize_title( $s['title'] ) : $n ) );
			if ( ! $sub ) {
				$toc[] = array( $id, $s['title'] );
			}
			$html .= '<section class="armenus-menu__section' . ( $sub ? ' armenus-menu__section--sub' : '' ) . '" aria-labelledby="' . esc_attr( $id ) . '">';
			$html .= '<' . $sh . ' class="armenus-menu__section-title" id="' . esc_attr( $id ) . '">' . esc_html( $s['title'] ) . '</' . $sh . '>';
			$html .= self::paras( $s['note'], 'armenus-menu__section-note' );
			if ( $items ) {
				$html .= '<ul class="armenus-menu__items">';
				foreach ( $items as $i ) {
					$html .= self::item_html( $i, $tags, $show_images );
				}
				$html .= '</ul>';
			}
			$html .= '</section>';
		}
		$html .= self::paras( $data['footer'], 'armenus-menu__footer' );
		$html .= '</div>';
		// [armenus_menu_links] in sidebar style left its links for the first menu after it.
		if ( self::$nav ) {
			$nav       = self::$nav;
			self::$nav = null;
			$html      = self::nav_wrap( $nav, $toc, $html );
		}
		return $html;
	}

	/**
	 * Sidebar style: the menus (with this menu's sections under the current one) in a sidebar on wide screens
	 * and in a dropdown that stays at the top on phones, with the menu beside or below.
	 */
	private static function nav_wrap( $nav, $toc, $html ) {
		$sections = '';
		if ( count( $toc ) >= 2 ) {
			foreach ( $toc as $t ) {
				$sections .= '<li><a href="#' . esc_attr( $t[0] ) . '">' . esc_html( $t[1] ) . '</a></li>';
			}
			$sections = '<ul class="armenus-nav__sections" aria-label="' . esc_attr__( 'Sections of this menu', 'accessible-restaurant-menus' ) . '">' . $sections . '</ul>';
		}
		$current = '';
		foreach ( $nav['menus'] as $m ) {
			if ( $m['current'] ) {
				$current = $m['title'];
			}
		}
		$list  = self::links_ul( $nav['menus'], $sections );
		$label = esc_attr( $nav['label'] );
		self::nav_assets();
		$out  = '<div class="armenus-layout">';
		$out .= '<aside class="armenus-nav"><nav class="armenus-nav__menus" aria-label="' . $label . '">' . $list . '</nav></aside>';
		$out .= '<div class="armenus-layout__main">';
		$out .= '<details class="armenus-switch"><summary class="armenus-switch__toggle"><span class="armenus-switch__label">' . esc_html__( 'Menu:', 'accessible-restaurant-menus' ) . '</span> <span class="armenus-switch__current">' . esc_html( '' !== $current ? $current : $nav['label'] ) . '</span></summary>';
		$out .= '<nav class="armenus-switch__list" aria-label="' . $label . '">' . $list . '</nav></details>';
		return $out . $html . '</div></div>';
	}

	/** The sidebar style's own CSS and script. They load whatever the basic styles setting says: it needs them to work. */
	public static function nav_assets() {
		wp_enqueue_style( 'armenus-nav', ARMENUS_URL . 'assets/nav.css', array(), ARMENUS_VERSION );
		wp_enqueue_script( 'armenus-nav', ARMENUS_URL . 'assets/nav.js', array(), ARMENUS_VERSION, true );
	}

	/** Load the sidebar style's CSS in the head on pages that will use it, so it doesn't arrive late. */
	public static function nav_assets_early() {
		$p = is_singular() ? get_post() : null;
		if ( ! $p ) {
			return;
		}
		$sc    = has_shortcode( $p->post_content, 'armenus_menu_links' ) || has_block( 'armenus/menu-links', $p );
		$style = 'sidebar' === ARMenus_Settings::get()['links_style'] || false !== strpos( $p->post_content, 'style="sidebar"' );
		if ( $sc && $style && self::menu_follows( $p ) ) {
			self::nav_assets();
		}
	}

	/** Whether the page shows a menu, so the links can go beside it. */
	private static function menu_follows( $p ) {
		return $p && ( has_shortcode( $p->post_content, 'armenus_menu' ) || has_block( 'armenus/menu', $p ) );
	}

	/** [armenus_menu_links] in sidebar style, waiting for the menu that follows it. */
	private static $nav = null;

	/** One dish: name, tags, price, description, and the photo when there is one (after the text, so it's read second). */
	public static function item_html( $i, $tags, $show_images = true, $tag = 'li', $size = 'thumbnail', $sizes = '(max-width: 600px) 72px, 120px' ) {
		$i       = wp_parse_args( $i, array( 'name' => '', 'desc' => '', 'price' => '', 'price_label' => '', 'more' => array(), 'tags' => array(), 'image' => 0, 'alt' => '', 'featured' => false, 'soldout' => '' ) );
		$sold    = self::sold_out( $i );
		$photo   = $show_images ? self::photo( $i, $size, $sizes ) : '';
		$classes = 'armenus-menu__item' . ( $photo ? ' has-photo' : '' ) . ( $i['featured'] ? ' is-featured' : '' ) . ( $sold ? ' is-soldout' : '' );
		$html    = '<' . $tag . ' class="' . esc_attr( $classes ) . '">';
		if ( $photo ) {
			$html .= '<div class="armenus-menu__body">';
		}
		// Name, then the dietary tags beside it, then the price: one line where it fits.
		$html .= '<div class="armenus-menu__item-head"><span class="armenus-menu__name">' . esc_html( $i['name'] ) . '</span>';
		$html .= self::tags_html( $i['tags'], $tags );
		$html .= self::prices_html( $i );
		if ( $sold ) {
			$html .= ' <span class="armenus-menu__soldout">' . esc_html__( 'Sold out', 'accessible-restaurant-menus' ) . '</span>';
		}
		$html .= '</div>';
		$html .= self::paras( $i['desc'], 'armenus-menu__desc' );
		if ( $photo ) {
			$html .= '</div>' . $photo;
		}
		return $html . '</' . $tag . '>';
	}

	/**
	 * One price, or several with labels ("Glass $12 / Bottle $48"). Each says "Price:" to screen readers;
	 * the slashes between them are visual only.
	 */
	private static function prices_html( $i ) {
		$rows = array();
		if ( '' !== $i['price'] || '' !== $i['price_label'] ) {
			$rows[] = array( 'label' => $i['price_label'], 'price' => $i['price'] );
		}
		foreach ( (array) $i['more'] as $m ) {
			$rows[] = wp_parse_args( $m, array( 'label' => '', 'price' => '' ) );
		}
		if ( ! $rows ) {
			return '';
		}
		$parts = array();
		foreach ( $rows as $r ) {
			$label   = '' !== $r['label'] ? '<span class="armenus-menu__price-label">' . esc_html( $r['label'] ) . '</span> ' : '';
			$parts[] = '<span class="armenus-menu__price">' . ARMenus_Front::sr( __( 'Price:', 'accessible-restaurant-menus' ) . ' ' ) . $label . esc_html( $r['price'] ) . '</span>';
		}
		if ( 1 === count( $parts ) ) {
			return ' ' . $parts[0];
		}
		return ' <span class="armenus-menu__prices">' . implode( '<span class="armenus-menu__price-sep" aria-hidden="true"> / </span>', $parts ) . '</span>';
	}

	private static function tags_html( $keys, $tags ) {
		$out = '';
		foreach ( (array) $keys as $t ) {
			if ( isset( $tags[ $t ] ) ) {
				$out .= '<li class="armenus-menu__tag armenus-menu__tag--' . esc_attr( $t ) . '"><span aria-hidden="true">' . esc_html( $tags[ $t ][0] ) . '</span>' . ARMenus_Front::sr( $tags[ $t ][1] ) . '</li>';
			}
		}
		return $out ? '<ul class="armenus-menu__tags">' . $out . '</ul>' : '';
	}

	/** The dish photo. Its alt is the description staff wrote; empty means screen readers skip it (the name is beside it). */
	private static function photo( $i, $size = 'thumbnail', $sizes = '(max-width: 600px) 72px, 120px' ) {
		if ( empty( $i['image'] ) || ! wp_attachment_is_image( $i['image'] ) ) {
			return '';
		}
		$img = wp_get_attachment_image(
			$i['image'],
			$size,
			false,
			array(
				'class'   => 'armenus-menu__img',
				'alt'     => isset( $i['alt'] ) ? $i['alt'] : '',
				'loading' => 'lazy',
				'sizes'   => $sizes,
			)
		);
		return $img ? '<div class="armenus-menu__photo">' . $img . '</div>' : '';
	}

	/** Dishes marked Featured, from one menu or all of them, in menu order. Hidden dishes and sections are left out. */
	public static function sc_featured( $atts ) {
		$atts  = shortcode_atts( array( 'menu' => '', 'limit' => '6', 'images' => 'yes', 'label' => '' ), $atts, 'armenus_featured' );
		$menus = array();
		if ( '' !== $atts['menu'] ) {
			$one   = self::find( $atts['menu'] );
			$menus = $one ? array( $one ) : array();
		} else {
			$menus = get_posts( array( 'post_type' => self::CPT, 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
		}
		$limit = max( 1, (int) $atts['limit'] );
		$tags  = self::tags();
		$out   = array();
		foreach ( $menus as $m ) {
			foreach ( self::visible( self::data( $m->ID ) ) as $sec ) {
				foreach ( $sec['items'] as $i ) {
					if ( ! empty( $i['featured'] ) && ! self::sold_out( $i ) && count( $out ) < $limit ) {
						$out[] = self::item_html( $i, $tags, 'no' !== $atts['images'], 'li', 'medium_large', '(max-width: 600px) 100vw, 360px' );
					}
				}
			}
		}
		if ( ! $out ) {
			return '';
		}
		ARMenus_Front::enqueue();
		$label = '' !== $atts['label'] ? ' aria-label="' . esc_attr( $atts['label'] ) . '"' : '';
		return '<ul class="armenus-featured"' . $label . '>' . implode( '', $out ) . '</ul>';
	}

	public static function sc_links( $atts ) {
		$atts  = shortcode_atts( array( 'label' => __( 'Menus', 'accessible-restaurant-menus' ), 'location' => '', 'style' => '' ), $atts, 'armenus_menu_links' );
		$menus = self::linked_menus( $atts['location'] );
		if ( ! $menus ) {
			return '';
		}
		ARMenus_Front::enqueue();
		$style = in_array( $atts['style'], array( 'buttons', 'sidebar' ), true ) ? $atts['style'] : ARMenus_Settings::get()['links_style'];
		// Sidebar style: the menu after these links prints them beside itself, with its sections.
		if ( 'sidebar' === $style && self::menu_follows( get_post() ) ) {
			self::$nav = array( 'menus' => $menus, 'label' => $atts['label'] );
			return '';
		}
		return '<nav class="armenus-menu-links" aria-label="' . esc_attr( $atts['label'] ) . '">' . self::links_ul( $menus ) . '</nav>';
	}

	/** The menus that have a published page, in menu order (location="oakland" only that location's, "main" the main one's). */
	private static function linked_menus( $location ) {
		$menus = get_posts( array( 'post_type' => self::CPT, 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
		$here  = get_queried_object_id();
		$out   = array();
		foreach ( $menus as $m ) {
			$page = (int) get_post_meta( $m->ID, self::PAGE, true );
			if ( ! $page || 'publish' !== get_post_status( $page ) ) {
				continue;
			}
			if ( '' !== $location && self::location( $m->ID ) !== ( 'main' === $location ? '' : sanitize_key( $location ) ) ) {
				continue;
			}
			$out[] = array(
				'url'     => get_permalink( $page ),
				'title'   => get_the_title( $m ),
				'current' => $page === $here,
			);
		}
		return $out;
	}

	/** The list of menu links; $sections (a list) goes under the current menu. */
	private static function links_ul( $menus, $sections = '' ) {
		$items = '';
		foreach ( $menus as $m ) {
			$items .= '<li class="armenus-menu-links__item"><a href="' . esc_url( $m['url'] ) . '"' . ( $m['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $m['title'] ) . '</a>' . ( $m['current'] ? $sections : '' ) . '</li>';
		}
		return '<ul>' . $items . '</ul>';
	}

	public static function sc_legend() {
		ARMenus_Front::enqueue();
		$html = '<ul class="armenus-menu-legend">';
		foreach ( self::tags() as $key => $t ) {
			$html .= '<li class="armenus-menu-legend__item"><span class="armenus-menu__tag armenus-menu__tag--' . esc_attr( $key ) . '" aria-hidden="true">' . esc_html( $t[0] ) . '</span> ' . esc_html( $t[1] ) . '</li>';
		}
		return $html . '</ul>';
	}

	/** schema.org Menu for each menu printed on the page. */
	public static function schema() {
		if ( ! self::$printed ) {
			return;
		}
		$graph = array();
		foreach ( self::$printed as $post_id => $data ) {
			$page = (int) get_post_meta( $post_id, self::PAGE, true );
			$menu = array(
				'@type' => 'Menu',
				'name'  => get_the_title( $post_id ),
				'url'   => $page ? get_permalink( $page ) : get_permalink(),
			);
			foreach ( self::visible( $data ) as $s ) {
				$section = array( '@type' => 'MenuSection', 'name' => $s['title'], 'hasMenuItem' => array() );
				foreach ( $s['items'] as $i ) {
					$item = array( '@type' => 'MenuItem', 'name' => $i['name'] );
					if ( '' !== $i['desc'] ) {
						$item['description'] = $i['desc'];
					}
					$diet = array(
						'v'  => 'https://schema.org/VegetarianDiet',
						'vg' => 'https://schema.org/VeganDiet',
						'gf' => 'https://schema.org/GlutenFreeDiet',
					);
					if ( ! empty( $i['image'] ) ) {
						$src = wp_get_attachment_image_url( $i['image'], 'large' );
						if ( $src ) {
							$item['image'] = $src;
						}
					}
					$suitable = array_values( array_intersect_key( $diet, array_flip( $i['tags'] ) ) );
					if ( $suitable ) {
						$item['suitableForDiet'] = $suitable;
					}
					$section['hasMenuItem'][] = $item;
				}
				$menu['hasMenuSection'][] = $section;
			}
			// A menu at another location: say which restaurant serves it, with that location's address and hours.
			$loc = self::location( $post_id );
			if ( '' !== $loc ) {
				$d          = ARMenus_Details::get( $loc );
				$menu['@id'] = $menu['url'] . '#menu-' . get_post_field( 'post_name', $post_id );
				$place      = array(
					'@type'   => 'Restaurant',
					'name'    => trim( $d['name'] . ' ' . $d['label'] ),
					'address' => array_filter(
						array(
							'@type'           => 'PostalAddress',
							'streetAddress'   => $d['street'],
							'addressLocality' => $d['city'],
							'addressRegion'   => $d['region'],
							'postalCode'      => $d['postcode'],
						)
					),
					'hasMenu' => array( '@id' => $menu['@id'] ),
				);
				if ( '' !== $d['phone_tel'] ) {
					$place['telephone'] = $d['phone_tel'];
				}
				$specs = array_values( array_filter( wp_list_pluck( $d['hours'], 'spec' ) ) );
				if ( $specs ) {
					$place['openingHours'] = $specs;
				}
				foreach ( array( 'cuisine' => 'servesCuisine', 'price' => 'priceRange' ) as $k => $prop ) {
					if ( '' !== $d[ $k ] ) {
						$place[ $prop ] = $d[ $k ];
					}
				}
				$graph[] = $place;
			}
			$graph[] = $menu;
		}
		$json = array( '@context' => 'https://schema.org', '@graph' => $graph );
		echo '<script type="application/ld+json">' . wp_json_encode( $json, JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON encoded.
	}
}
