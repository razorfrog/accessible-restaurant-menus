<?php
/**
 * Site search finds dishes. WordPress searches page text, but a menu's dishes are stored in the menu, so a
 * search for "burrata" found nothing. On the front-end search, each published menu's visible text (section
 * titles and notes, dish names and descriptions, intro and footer) is checked for the search words, and the
 * page that shows a matching menu (its "Menu page", or else the Menus page) joins the results.
 *
 * Excerpts of those pages start with the matching dishes ("On the menu: …"); themes that build their own
 * excerpt can call ARMenus_Search::dishes( $post_id ). Filters: armenus_search_enabled (false turns it off),
 * armenus_search_page (the page a menu's matches go to).
 */

defined( 'ABSPATH' ) || exit;

class ARMenus_Search {

	/** Page id => matching dish names, for the current search. */
	private static $matches = array();

	public static function init() {
		add_filter( 'posts_search', array( __CLASS__, 'posts_search' ), 10, 2 );
		add_filter( 'get_the_excerpt', array( __CLASS__, 'excerpt' ), 20, 2 );
	}

	/** Adds the pages of matching menus to the front-end search's WHERE clause. */
	public static function posts_search( $search, $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || '' === trim( (string) $search ) ) {
			return $search;
		}
		if ( ! apply_filters( 'armenus_search_enabled', true ) ) {
			return $search;
		}
		$types = (array) $query->get( 'post_type' );
		if ( array_filter( $types ) && ! array_intersect( $types, array( 'any', 'page' ) ) ) {
			return $search;
		}
		$terms = array_filter( array_map( 'strval', (array) $query->get( 'search_terms' ) ) );
		$terms = array_values(
			array_filter(
				$terms,
				function ( $t ) {
					return '' !== $t && '-' !== $t[0];
				}
			)
		);
		if ( ! $terms ) {
			return $search;
		}
		self::$matches = self::find( $terms );
		if ( ! self::$matches ) {
			return $search;
		}
		global $wpdb;
		$ids = implode( ',', array_map( 'absint', array_keys( self::$matches ) ) );
		// " AND ((text match)) AND (password check)" becomes " AND ( ID IN (…) OR ((text match)) AND (password check) )".
		$new = preg_replace( '/^\s*AND\s*\(/', " AND ( {$wpdb->posts}.ID IN ($ids) OR (", $search, 1 );
		return ( null === $new || $new === $search ) ? $search : $new . ' )';
	}

	/**
	 * Pages to add, each with the dishes that matched: every word must be in the menu's visible text.
	 *
	 * @param string[] $terms Search words.
	 * @return array<int, string[]>
	 */
	public static function find( $terms ) {
		$out   = array();
		$menus = get_posts(
			array(
				'post_type'        => ARMenus_Menus::CPT,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		foreach ( $menus as $menu_id ) {
			$data   = ARMenus_Menus::data( $menu_id );
			$texts  = array( $data['intro'], $data['footer'] );
			$dishes = array(); // dishes with every word
			$some   = array(); // dishes with at least one, used when none has them all
			foreach ( ARMenus_Menus::visible( $data ) as $s ) {
				$texts[] = $s['title'];
				$texts[] = $s['note'];
				foreach ( $s['items'] as $i ) {
					$texts[] = $i['name'];
					$texts[] = $i['desc'];
					$dish = $i['name'] . ' ' . $i['desc'];
					if ( '' === $i['name'] ) {
						continue;
					}
					if ( self::has_all( $dish, $terms ) ) {
						$dishes[] = $i['name'];
					} elseif ( self::has_any( $dish, $terms ) ) {
						$some[] = $i['name'];
					}
				}
			}
			if ( ! self::has_all( implode( "\n", $texts ), $terms ) ) {
				continue;
			}
			if ( ! $dishes && count( $terms ) > 1 ) {
				$dishes = $some;
			}
			$page = (int) apply_filters( 'armenus_search_page', self::page_for( $menu_id ), $menu_id );
			if ( ! $page ) {
				continue;
			}
			$out[ $page ] = array_values( array_unique( array_merge( isset( $out[ $page ] ) ? $out[ $page ] : array(), $dishes ) ) );
		}
		return $out;
	}

	/** The published, public page that shows a menu: its own Menu page, else the Menus page, else 0. */
	private static function page_for( $menu_id ) {
		$ids = array( (int) get_post_meta( $menu_id, ARMenus_Menus::PAGE, true ), (int) ARMenus_Settings::get()['menus_page'] );
		$by  = get_page_by_path( 'menus' );
		if ( $by ) {
			$ids[] = (int) $by->ID;
		}
		foreach ( $ids as $id ) {
			$p = $id ? get_post( $id ) : null;
			if ( $p && 'publish' === $p->post_status && '' === $p->post_password ) {
				return (int) $p->ID;
			}
		}
		return 0;
	}

	private static function has_all( $text, $terms ) {
		foreach ( $terms as $t ) {
			if ( false === self::pos( $text, $t ) ) {
				return false;
			}
		}
		return true;
	}

	private static function has_any( $text, $terms ) {
		foreach ( $terms as $t ) {
			if ( false !== self::pos( $text, $t ) ) {
				return true;
			}
		}
		return false;
	}

	private static function pos( $text, $term ) {
		return function_exists( 'mb_stripos' ) ? mb_stripos( $text, $term ) : stripos( $text, $term );
	}

	/** The dishes that matched the current search on this page (empty when none or not a search). */
	public static function dishes( $post_id ) {
		return isset( self::$matches[ (int) $post_id ] ) ? self::$matches[ (int) $post_id ] : array();
	}

	/** "On the menu: A, B and 2 more." in front of a matching page's excerpt on the search page. */
	public static function line( $post_id ) {
		$dishes = self::dishes( $post_id );
		if ( ! $dishes ) {
			return '';
		}
		$shown = array_slice( $dishes, 0, 4 );
		$more  = count( $dishes ) - count( $shown );
		$list  = implode( ', ', $shown );
		if ( $more > 0 ) {
			/* translators: 1: dish names, 2: how many more dishes matched */
			$list = sprintf( _n( '%1$s and %2$d more', '%1$s and %2$d more', $more, 'accessible-restaurant-menus' ), $list, $more );
		}
		/* translators: %s: dish names */
		return sprintf( __( 'On the menu: %s.', 'accessible-restaurant-menus' ), $list );
	}

	public static function excerpt( $excerpt, $post = null ) {
		if ( is_admin() || ! is_search() || ! $post ) {
			return $excerpt;
		}
		$line = self::line( $post->ID );
		return '' === $line ? $excerpt : $line . ( '' !== trim( $excerpt ) ? ' ' . $excerpt : '' );
	}
}

ARMenus_Search::init();
