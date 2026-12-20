<?php
/**
 * Plugin settings (Menus › Settings, administrators only): dietary tags, basic styles, what Menu
 * editors see, the menus overview page, and whether uninstalling deletes the data.
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Settings {

	const OPTION = 'armenus_settings';
	const SLUG   = 'armenus-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ARMENUS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/** Default dietary tags: key => array( short label shown, full name read out ). */
	public static function default_tags() {
		return array(
			'v'  => array( 'V', __( 'Vegetarian', 'accessible-restaurant-menus' ) ),
			'vg' => array( 'VG', __( 'Vegan', 'accessible-restaurant-menus' ) ),
			'gf' => array( 'GF', __( 'Gluten free', 'accessible-restaurant-menus' ) ),
			'n'  => array( 'N', __( 'Contains nuts', 'accessible-restaurant-menus' ) ),
			'na' => array( 'NA', __( 'Non-alcoholic', 'accessible-restaurant-menus' ) ),
		);
	}

	public static function get() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return wp_parse_args(
			$s,
			array(
				'styles'       => true,  // basic menu styles on the front end
				'staff_view'   => true,  // Menu editors see only Menus and their profile, and land on Menus
				'menus_page'   => 0,     // the page listing all menus, for search engines (0: a page at /menus/)
				'tags'         => null,  // null: the defaults above
				'delete_data'  => false, // delete menus and settings when the plugin is deleted
				'print_images' => false, // dish photos on the printable menu (off saves ink)
				'links_style'  => 'buttons', // [armenus_menu_links]: a row of buttons, or a sidebar beside the menu
			)
		);
	}

	public static function tags() {
		$s = self::get();
		return is_array( $s['tags'] ) && $s['tags'] ? $s['tags'] : self::default_tags();
	}

	/** The page that lists the menus: the setting, or a published page at /menus/. */
	public static function menus_page_url() {
		$id = (int) self::get()['menus_page'];
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}
		$page = get_page_by_path( 'menus' );
		return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
	}

	/** The settings page's hook suffix, for loading its styles. */
	private static $hook = '';

	public static function admin_menu() {
		self::$hook = (string) add_submenu_page(
			'edit.php?post_type=' . ARMenus_Menus::CPT,
			__( 'Restaurant menu settings', 'accessible-restaurant-menus' ),
			__( 'Settings', 'accessible-restaurant-menus' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function admin_assets( $hook ) {
		if ( '' !== self::$hook && self::$hook === $hook ) {
			wp_enqueue_style( 'armenus-admin', ARMENUS_URL . 'assets/admin.css', array(), ARMENUS_VERSION );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . ARMenus_Menus::CPT . '&page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'accessible-restaurant-menus' ) . '</a>' );
		return $links;
	}

	public static function register_setting() {
		register_setting(
			'armenus_settings',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array(
			'styles'      => ! empty( $in['styles'] ),
			'staff_view'  => ! empty( $in['staff_view'] ),
			'menus_page'  => isset( $in['menus_page'] ) ? absint( $in['menus_page'] ) : 0,
			'delete_data' => ! empty( $in['delete_data'] ),
			'print_images' => ! empty( $in['print_images'] ),
			'links_style'  => isset( $in['links_style'] ) && 'sidebar' === $in['links_style'] ? 'sidebar' : 'buttons',
			'tags'        => array(),
		);
		if ( ! empty( $in['tags'] ) && is_array( $in['tags'] ) ) {
			foreach ( $in['tags'] as $row ) {
				$short = isset( $row['short'] ) ? sanitize_text_field( $row['short'] ) : '';
				$name  = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
				$key   = isset( $row['key'] ) ? sanitize_key( $row['key'] ) : '';
				if ( '' === $short || '' === $name ) {
					continue;
				}
				// A new tag gets a key from its short label; a kept tag keeps its key, so dishes keep it.
				$key = '' !== $key ? $key : sanitize_key( $short );
				if ( '' !== $key && ! isset( $out['tags'][ $key ] ) ) {
					$out['tags'][ $key ] = array( $short, $name );
				}
			}
		}
		if ( ! $out['tags'] ) {
			$out['tags'] = null;
		}
		return $out;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = self::get();
		$name = function ( $key ) {
			return self::OPTION . '[' . $key . ']';
		};
		$rows = array();
		foreach ( self::tags() as $key => $t ) {
			$rows[] = array( 'key' => $key, 'short' => $t[0], 'name' => $t[1] );
		}
		$rows[] = array( 'key' => '', 'short' => '', 'name' => '' );
		$rows[] = array( 'key' => '', 'short' => '', 'name' => '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Restaurant menu settings', 'accessible-restaurant-menus' ); ?></h1>
			<div class="armenus-settings-layout">
			<div class="armenus-settings-main">
			<form method="post" action="options.php">
				<?php settings_fields( 'armenus_settings' ); ?>

				<h2><?php esc_html_e( 'Dietary tags', 'accessible-restaurant-menus' ); ?></h2>
				<p><?php esc_html_e( 'The short label shows beside a dish; screen readers read the full name instead, and the legend explains each one. Clear both fields to remove a tag (dishes that had it lose it). Save to get more empty rows.', 'accessible-restaurant-menus' ); ?></p>
				<table class="widefat striped" style="max-width:40rem">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Short label', 'accessible-restaurant-menus' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Full name', 'accessible-restaurant-menus' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $rows as $i => $row ) : ?>
						<tr>
							<td>
								<input type="hidden" name="<?php echo esc_attr( $name( 'tags' ) . "[$i][key]" ); ?>" value="<?php echo esc_attr( $row['key'] ); ?>">
								<input type="text" class="small-text" aria-label="<?php esc_attr_e( 'Short label', 'accessible-restaurant-menus' ); ?>" name="<?php echo esc_attr( $name( 'tags' ) . "[$i][short]" ); ?>" value="<?php echo esc_attr( $row['short'] ); ?>">
							</td>
							<td><input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'Full name', 'accessible-restaurant-menus' ); ?>" name="<?php echo esc_attr( $name( 'tags' ) . "[$i][name]" ); ?>" value="<?php echo esc_attr( $row['name'] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Display and access', 'accessible-restaurant-menus' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Styles', 'accessible-restaurant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name( 'styles' ) ); ?>" value="1" <?php checked( $s['styles'] ); ?>> <?php esc_html_e( 'Load basic menu styles (turn off if your theme styles the menus itself)', 'accessible-restaurant-menus' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Menu links', 'accessible-restaurant-menus' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Menu links', 'accessible-restaurant-menus' ); ?></legend>
								<label><input type="radio" name="<?php echo esc_attr( $name( 'links_style' ) ); ?>" value="buttons" <?php checked( 'buttons', $s['links_style'] ); ?>> <?php esc_html_e( 'A row of buttons', 'accessible-restaurant-menus' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $name( 'links_style' ) ); ?>" value="sidebar" <?php checked( 'sidebar', $s['links_style'] ); ?>> <?php esc_html_e( 'A sidebar beside the menu, listing its sections too (a dropdown that stays at the top on phones)', 'accessible-restaurant-menus' ); ?></label>
								<p class="description"><?php esc_html_e( 'The sidebar is used where the Menu links come before a menu on the same page; anywhere else they stay buttons.', 'accessible-restaurant-menus' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Printable menu', 'accessible-restaurant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name( 'print_images' ) ); ?>" value="1" <?php checked( $s['print_images'] ); ?>> <?php esc_html_e( 'Show dish photos on the printable menu (off saves ink)', 'accessible-restaurant-menus' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Menu editors', 'accessible-restaurant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name( 'staff_view' ) ); ?>" value="1" <?php checked( $s['staff_view'] ); ?>> <?php esc_html_e( 'Show users with the Menu editor role only Menus and their profile, and open Menus when they log in', 'accessible-restaurant-menus' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="armenus-menus-page"><?php esc_html_e( 'Menus page', 'accessible-restaurant-menus' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $name( 'menus_page' ) ),
									'id'                => 'armenus-menus-page',
									'selected'          => (int) $s['menus_page'], // phpcs:ignore WordPress.Security.EscapeOutput -- wp_dropdown_pages escapes.
									'show_option_none'  => esc_html__( '— The page at /menus/, if there is one —', 'accessible-restaurant-menus' ),
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'The page that lists all the menus. Search engines get it as the restaurant\'s menu (with Rank Math\'s local business schema).', 'accessible-restaurant-menus' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall', 'accessible-restaurant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name( 'delete_data' ) ); ?>" value="1" <?php checked( $s['delete_data'] ); ?>> <?php esc_html_e( 'Delete all menus, restaurant details and these settings when the plugin is deleted', 'accessible-restaurant-menus' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			</div>
			<?php self::sidebar(); ?>
			</div>
		</div>
		<?php
	}

	/** The Razorfrog sidebar: who makes the plugin, where to get help, and our other plugins. */
	private static function sidebar() {
		$wporg   = 'https://wordpress.org/plugins/';
		$plugins = array(
			'cinza-grid'                  => array( 'Cinza Grid', __( 'A minimal grid plugin built with Isotope.', 'accessible-restaurant-menus' ) ),
			'cinza-slider'                => array( 'Cinza Slider', __( 'A minimal slider plugin built with Flickity.', 'accessible-restaurant-menus' ) ),
			'easy-content-lists'          => array( 'Easy Content Lists', __( 'Shortcodes for listing your pages, posts, taxonomies and tags.', 'accessible-restaurant-menus' ) ),
			'woo-product-dropdown-widget' => array( 'Product Dropdown Widget for WooCommerce', __( 'A dropdown of WooCommerce products, by category, sorted by price, reviews or more.', 'accessible-restaurant-menus' ) ),
			'bulk-convert-post-format'    => array( 'Bulk Convert Post Format', __( 'Converts all posts in a category to a chosen post format.', 'accessible-restaurant-menus' ) ),
			'spinitron-player'            => array( 'Spinitron Player', __( 'A streaming player for radio stations that use Spinitron.', 'accessible-restaurant-menus' ) ),
			'link-in-bio-report'          => array( 'Link in Bio Report', __( 'Counts taps on your Instagram links page and emails a weekly report.', 'accessible-restaurant-menus' ) ),
		);
		$new_tab = '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'accessible-restaurant-menus' ) . '</span>';
		?>
		<div class="armenus-sidebar">
			<div class="armenus-box armenus-about">
				<a href="https://razorfrog.com/" target="_blank" rel="noopener noreferrer" class="armenus-logo">
					<img src="<?php echo esc_url( ARMENUS_URL . 'assets/razorfrog-icon.png' ); ?>" alt="" width="40" height="40" />
					<span>Razorfrog</span><?php echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>
				</a>
				<p><?php esc_html_e( 'Accessible Restaurant Menus is a free plugin by Razorfrog, a web agency in San Francisco.', 'accessible-restaurant-menus' ); ?></p>
				<p class="armenus-buttons">
					<a class="button" href="https://wordpress.org/support/plugin/accessible-restaurant-menus/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get help', 'accessible-restaurant-menus' ); ?><?php echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></a>
					<a class="button" href="https://wordpress.org/support/plugin/accessible-restaurant-menus/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'accessible-restaurant-menus' ); ?><?php echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></a>
				</p>
			</div>
			<div class="armenus-box">
				<h2><?php esc_html_e( 'More free plugins from Razorfrog', 'accessible-restaurant-menus' ); ?></h2>
				<ul class="armenus-plugins">
					<?php foreach ( $plugins as $plugin_slug => $plugin ) : ?>
						<li>
							<a href="<?php echo esc_url( $wporg . $plugin_slug . '/' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $plugin[0] ); ?><?php echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></a>
							<span><?php echo esc_html( $plugin[1] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php
	}
}
