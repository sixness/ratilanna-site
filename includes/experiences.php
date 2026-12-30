<?php
/**
 * The Experiences page (archive of the post type Experiences): the hotel's own experiences, the guide to the city and the seasons.
 * Every experience is a post, ticked in one group; the texts of a chapter or season are in its group.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
const RLS_XP  = 'experience';
const RLS_XPG = 'rls_xp_group';

add_action(
	'init',
	function () {
		register_taxonomy(
			RLS_XPG,
			RLS_XP,
			array(
				'labels'            => array( 'name' => 'Experience Groups', 'singular_name' => 'Group', 'menu_name' => 'Groups', 'add_new_item' => 'Add Group', 'edit_item' => 'Edit Group', 'search_items' => 'Search Groups', 'parent_item' => 'Part of the page', 'parent_item_colon' => 'Part of the page:', 'back_to_items' => 'Back to Groups' ),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => false,
				'show_in_rest'      => false,
				'show_tagcloud'     => false,
				'meta_box_cb'       => false, // ticked in the box "Experience (RatiLanna)"
				'rewrite'           => false,
			)
		);
	},
	20
);

/* Fields ---------------------------------------------------------------- */
function rls_xp_fields() {
	$pos = 'Part of the picture to keep in view, e.g. 50% 30%. Empty = the middle.';
	return array(
		'=1'           => 'Everywhere',
		'rls_x_group'  => array( 'Group', 'taxonomy', 'ติ๊กกลุ่มที่จะให้แสดง เพิ่มกลุ่มใหม่ได้ที่เมนู Experiences > Groups', array( 'taxonomy' => RLS_XPG, 'field_type' => 'checkbox', 'add_term' => 0, 'save_terms' => 1, 'load_terms' => 1, 'return_format' => 'id' ) ),
		'rls_x_pos'    => array( 'Picture: part to show', 'text', $pos . ' The picture is the Featured image, the line under the name is the Excerpt, the text is the main text box above, and the order is the Order number.' ),
		'=2'           => 'At RatiLanna',
		'rls_x_big'    => array( 'Large, with the picture beside it', 'true_false', 'Off = a small card under "More at RatiLanna".', array( 'ui' => 1 ) ),
		'rls_x_title'  => array( 'Heading', 'textarea', 'Large ones only. Words inside <em></em> are slanted. Empty = the name.', array( 'rows' => 2 ) ),
		'rls_x_btn'    => array( 'Button', 'text', '' ),
		'rls_x_url'    => array( 'Button: link', 'text', 'A web address, a part of Home such as #dining, or mailto:name@hotel.com. # = the page is not ready yet.' ),
		'rls_x_look'   => array( 'Button: look', 'select', '', array( 'choices' => array( 'btn' => 'Button', 'link' => 'Text link' ), 'default_value' => 'btn' ) ),
		'=3'           => 'Discover Chiang Mai',
		'rls_x_place'  => array( 'Where', 'text', '' ),
		'rls_x_cap'    => array( 'Caption under the picture', 'text', 'Empty = the name.' ),
		'rls_x_more'   => array( 'Text after See more', 'textarea', '', array( 'rows' => 4 ) ),
		'rls_x_facts'  => array( 'Facts after See more', 'textarea', 'One per line, name and value with | between them. Example: Best time | Morning', array( 'rows' => 4 ) ),
		'=4'           => 'Seasons',
		'rls_x_when'   => array( 'When', 'text', 'Example: November (dates vary). The main text is shown after See more.' ),
		'rls_x_img2'   => array( 'Second picture', 'image', 'Optional. Takes turns with the Featured image.' ),
		'rls_x_pos2'   => array( 'Second picture: part to show', 'text', $pos ),
	);
}
function rls_xpg_fields() {
	return array(
		'rls_g_order'  => array( 'Order', 'number', 'Smaller numbers first.' ),
		'rls_g_line'   => array( 'Line under the name', 'text', 'Chapter: under its heading. Season: the heading on its picture.' ),
		'rls_g_text'   => array( 'Text', 'textarea', '', array( 'rows' => 5 ) ),
		'rls_g_period' => array( 'Season: months', 'text', 'Example: November – February (approx.)' ),
		'rls_g_at'     => array( 'Season: At RatiLanna', 'textarea', '', array( 'rows' => 3 ) ),
		'rls_g_img'    => array( 'Season: picture', 'image', 'Shown until the season is opened. Empty = the picture of its first experience.' ),
		'rls_g_pos'    => array( 'Season: part of the picture to show', 'text', 'Example: 50% 30%' ),
	);
}
add_action(
	'acf/include_fields',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$make = function ( $list, $tab ) {
			$out = array();
			foreach ( $list as $n => $f ) {
				if ( '=' === $n[0] ) {
					$out[] = array( 'key' => 'field_' . $tab . substr( $n, 1 ), 'label' => $f, 'name' => '', 'type' => 'tab' );
					continue;
				}
				$x     = ( isset( $f[3] ) ? $f[3] : array() ) + ( 'image' === $f[1] ? array( 'return_format' => 'id', 'preview_size' => 'medium' ) : array() );
				$out[] = array( 'key' => 'field_' . $n, 'name' => $n, 'label' => $f[0], 'type' => $f[1], 'instructions' => esc_html( $f[2] ) ) + $x;
			}
			return $out;
		};
		acf_add_local_field_group( array( 'key' => 'group_rls_xp', 'title' => 'Experience (RatiLanna)', 'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => RLS_XP ) ) ), 'fields' => $make( rls_xp_fields(), 'rls_xtab' ), 'menu_order' => -5 ) );
		acf_add_local_field_group( array( 'key' => 'group_rls_xpg', 'title' => 'On the Experiences page', 'location' => array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => RLS_XPG ) ) ), 'fields' => $make( rls_xpg_fields(), 'rls_gtab' ) ) );
	}
);
// A part of the page with groups in it is a heading, not something to tick.
add_action(
	'acf/input/admin_head',
	function () {
		echo '<style>.acf-field[data-name="rls_x_group"] .acf-checkbox-list>li:has(ul)>label{font-weight:600;cursor:default;pointer-events:none}.acf-field[data-name="rls_x_group"] .acf-checkbox-list>li:has(ul)>label input{display:none}.acf-field[data-name="rls_x_group"] .acf-taxonomy-field .categorychecklist-holder{max-height:420px}.taxonomy-rls_xp_group .term-description-wrap,.taxonomy-rls_xp_group .term-slug-wrap{display:none}</style>';
	}
);

// The list in the admin follows the order of the page.
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && RLS_XP === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
		}
	}
);

/* Reading ------------------------------------------------------------------ */
/** The part of the page a group stands for: hotel, city or season. */
function rls_xp_part( $role ) {
	$t = taxonomy_exists( RLS_XPG ) ? get_terms( array( 'taxonomy' => RLS_XPG, 'hide_empty' => false, 'number' => 1, 'meta_key' => 'rls_role', 'meta_value' => $role ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	return is_array( $t ) && $t ? $t[0] : null;
}
/** Its chapters or seasons, in order; only those with experiences. */
function rls_xp_groups( $role ) {
	$p = rls_xp_part( $role );
	$g = $p ? get_terms( array( 'taxonomy' => RLS_XPG, 'parent' => $p->term_id, 'hide_empty' => false ) ) : array();
	$o = array();
	foreach ( is_array( $g ) ? $g : array() as $t ) {
		$l = rls_xp_posts( $t );
		if ( $l ) {
			$o[] = array( $t, $l );
		}
	}
	usort( $o, function ( $a, $b ) {
		$x = (int) rls_tv( $a[0], 'rls_g_order' ) - (int) rls_tv( $b[0], 'rls_g_order' );
		return $x ? $x : $a[0]->term_id - $b[0]->term_id;
	} );
	return $o;
}
function rls_xp_posts( $term ) {
	return $term ? get_posts( array( 'post_type' => RLS_XP, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ), 'suppress_filters' => false, 'tax_query' => array( array( 'taxonomy' => RLS_XPG, 'terms' => $term->term_id, 'include_children' => false ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
}
function rls_tv( $t, $k ) {
	$v = get_term_meta( $t->term_id, $k, true );
	return is_scalar( $v ) ? trim( (string) $v ) : '';
}
/** The main text as plain paragraphs with links and slanted words only. */
function rls_xp_text( $p, $class = '' ) {
	$t = wp_kses( strip_shortcodes( excerpt_remove_blocks( $p->post_content ) ), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'em' => array(), 'i' => array(), 'strong' => array(), 'b' => array(), 'br' => array(), 'p' => array() ) );
	$t = preg_split( '#\s*</?p>\s*|\n\s*\n#', $t );
	$h = '';
	foreach ( array_filter( array_map( 'trim', $t ), 'strlen' ) as $x ) {
		$h .= '<p' . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $x . '</p>';
	}
	return $h;
}
function rls_xp_line( $p ) {
	return rls_plain( $p->post_excerpt );
}
function rls_xp_img( $p, $o = array() ) {
	return rls_pic( (int) get_post_thumbnail_id( $p ), $o + array( 'pos' => rls_rv( $p->ID, 'rls_x_pos' ) ) );
}
function rls_xp_btn( $p ) {
	$b = rls_rv( $p->ID, 'rls_x_btn' );
	return $b ? '<div class="ct"><a class="' . ( 'link' === rls_rv( $p->ID, 'rls_x_look' ) ? 'tl' : 'btn ghost' ) . '" ' . rls_href( rls_rv( $p->ID, 'rls_x_url' ), $b ) . '>' . esc_html( $b ) . '</a></div>' : '';
}
function rls_xp_more_btn( $cls, $id, $attr, $m, $l ) {
	return '<button type="button" class="tl ' . $cls . '" aria-expanded="false" aria-controls="' . $id . '" ' . $attr . ' data-m="' . esc_attr( $m ) . '" data-l="' . esc_attr( $l ) . '"><span>' . esc_html( $m ) . '</span><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor"/></svg></button>';
}

/* What each widget prints ---------------------------------------------------- */
function rls_xp_tokens( $n, $s ) {
	$t = function ( $k ) use ( $s ) {
		return isset( $s[ $k ] ) && is_string( $s[ $k ] ) ? $s[ $k ] : '';
	};
	if ( 'xphotel' === $n ) {
		$big  = '';
		$card = '';
		$b    = 0;
		$c    = 0;
		foreach ( rls_xp_posts( rls_xp_part( 'hotel' ) ) as $p ) {
			$id   = esc_attr( $p->post_name );
			$name = esc_html( rls_plain( $p->post_title ) );
			$text = rls_xp_text( $p, 'tx' );
			if ( '1' !== rls_rv( $p->ID, 'rls_x_big' ) ) {
				$card .= '<article class="xp rv' . ( $c % 3 ? ' d' . ( $c % 3 ) : '' ) . '" id="' . $id . '" aria-labelledby="' . $id . '-h"><div class="mask">' . rls_xp_img( $p, array( 'sizes' => '(max-width:900px) 76vw, 33vw' ) ) . '</div><h3 id="' . $id . '-h">' . $name . '</h3>' . $text . rls_xp_btn( $p ) . '</article>';
				++$c;
				continue;
			}
			$h    = rls_rv( $p->ID, 'rls_x_title' );
			$l    = rls_xp_line( $p );
			$in   = '<h3 id="' . $id . '-h">' . ( $h ? wp_kses_post( $h ) : $name ) . '</h3>' . ( $l ? '<p class="sb">' . esc_html( $l ) . '</p>' : '' ) . $text . rls_xp_btn( $p );
			$pic  = rls_xp_img( $p, array( 'sizes' => '(max-width:900px) 100vw, 65vw' ) );
			$big .= 0 === $b % 2
				? '<article class="xp f1" id="' . $id . '" aria-labelledby="' . $id . '-h"><figure class="ph"><div class="mask rv">' . $pic . '</div></figure><div class="card rv d1">' . $in . '</div></article>'
				: '<article class="xp f2" id="' . $id . '" aria-labelledby="' . $id . '-h">' . rls_tpl( '_flow-xp' ) . '<div class="info rv">' . $in . '</div><figure class="ph"><div class="mask rv d1">' . $pic . '</div></figure></article>';
			++$b;
		}
		return array( '{{_big}}' => $big, '{{_cards}}' => $card, '{{_more}}' => $card ? '' : ' hidden' );
	}
	if ( 'xpcity' === $n ) {
		$g   = rls_xp_groups( 'city' );
		$all = count( $g );
		$toc = '';
		$sp  = '';
		$rom = array( 'i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x' );
		foreach ( $g as $i => $x ) {
			list( $term, $list ) = $x;
			$v    = sprintf( '%02d', $i + 1 );
			$name = esc_html( rls_term_name( $term ) );
			$on   = 0 === $i;
			$toc .= '<button type="button" role="tab" id="ch-' . $i . '" aria-controls="chp-' . $i . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? 0 : -1 ) . '" data-ch="' . $i . '"><span class="no">' . $v . '</span><span class="tt">' . $name . '</span><span class="ct">' . count( $list ) . ' destinations</span></button>';
			$pics = '';
			$tabs = '';
			$det  = '';
			foreach ( $list as $k => $p ) {
				$nm    = esc_html( rls_plain( $p->post_title ) );
				$cap   = rls_rv( $p->ID, 'rls_x_cap' );
				$pics .= str_replace( '<img ', '<img ' . ( $k ? '' : 'class="on" ' ), rls_xp_img( $p, array( 'sizes' => '(max-width:900px) 100vw, 44vw' ) ) );
				$tabs .= '<button type="button" role="tab" id="' . esc_attr( $p->post_name ) . '" aria-controls="det-' . $i . '-' . $k . '" aria-selected="' . ( $k ? 'false' : 'true' ) . '" tabindex="' . ( $k ? -1 : 0 ) . '" data-dest="' . $k . '" data-cap="' . esc_attr( $cap ? $cap : rls_plain( $p->post_title ) ) . '"><span class="rn">' . ( isset( $rom[ $k ] ) ? $rom[ $k ] : $k + 1 ) . '.</span><span class="n">' . $nm . '</span><span class="s">' . esc_html( rls_xp_line( $p ) ) . '</span></button>';
				$dl    = '';
				foreach ( rls_pairs( rls_rv( $p->ID, 'rls_x_facts' ) ) as $f ) {
					$dl .= '<div><dt>' . esc_html( $f[0] ) . '</dt><dd>' . esc_html( $f[1] ) . '</dd></div>';
				}
				$mo   = rls_rv( $p->ID, 'rls_x_more' );
				$lo   = rls_rv( $p->ID, 'rls_x_place' );
				$det .= '<div class="det" id="det-' . $i . '-' . $k . '" role="tabpanel" aria-labelledby="' . esc_attr( $p->post_name ) . '" data-det' . ( $k ? ' hidden' : '' ) . '><h4>' . $nm . '</h4>' . ( $lo ? '<p class="lo">' . esc_html( $lo ) . '</p>' : '' ) . rls_xp_text( $p, 'in' )
					. ( $mo || $dl ? '<div class="xmore" id="more-' . $i . '-' . $k . '"><div>' . ( $mo ? '<p>' . esc_html( $mo ) . '</p>' : '' ) . ( $dl ? '<dl>' . $dl . '</dl>' : '' ) . '</div></div>' . rls_xp_more_btn( 'tog', 'more-' . $i . '-' . $k, 'data-tog', $t( 'm' ), $t( 'l' ) ) : '' ) . '</div>';
			}
			$first = rls_rv( $list[0]->ID, 'rls_x_cap' );
			$li    = rls_tv( $term, 'rls_g_line' );
			$tx    = rls_tv( $term, 'rls_g_text' );
			$sp   .= '<div class="sp" id="chp-' . $i . '" role="tabpanel" aria-labelledby="ch-' . $i . '" data-sp data-v="' . ( $i % 5 + 1 ) . '"' . ( $on ? '' : ' hidden' ) . '><div class="spread2"><figure class="pic pg-l"><div class="fr">' . $pics . '</div><figcaption><b data-pcap>' . esc_html( $first ? $first : rls_plain( $list[0]->post_title ) ) . '</b></figcaption></figure><div class="pg-r"><p class="k">' . esc_html( $t( 'chap' ) ) . ' ' . $v . '</p><h3>' . $name . '</h3>' . ( $li ? '<p class="ep">' . esc_html( $li ) . '</p>' : '' ) . ( $tx ? '<p class="in">' . esc_html( $tx ) . '</p>' : '' ) . '<p class="idx">' . esc_html( $t( 'inch' ) ) . '</p><div class="dl" role="tablist" aria-label="' . esc_attr( rls_term_name( $term ) . ' destinations' ) . '">' . $tabs . '</div>' . $det . '</div></div>'
				. '<div class="folio"><span>' . esc_html( $t( 'foot' ) ) . '</span><span class="pg">' . $v . ' / ' . sprintf( '%02d', $all ) . '</span>' . ( $all > 1 ? '<button type="button" class="tl" data-nextch>' . esc_html( $t( 'next' ) . ' ' . rls_term_name( $g[ ( $i + 1 ) % $all ][0] ) ) . '</button>' : '' ) . '</div></div>';
		}
		return array( '{{_toc}}' => $toc, '{{_sp}}' => $sp );
	}
	if ( 'xpseason' !== $n ) {
		return array();
	}
	$pans  = '';
	$box   = '';
	$guide = '';
	$btn   = $t( 'btn' );
	$to    = isset( $s['btn_url']['url'] ) ? $s['btn_url']['url'] : '#';
	$frame = function ( $id, $pos ) {
		$x = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
		return $x ? array( $x[0], (string) wp_get_attachment_image_srcset( $id, 'full' ), $pos ? $pos : '50% 50%' ) : null;
	};
	foreach ( rls_xp_groups( 'season' ) as $i => $x ) {
		list( $term, $list ) = $x;
		$on    = 0 === $i;
		$name  = rls_term_name( $term );
		$per   = rls_tv( $term, 'rls_g_period' );
		$img   = $on ? 0 : (int) rls_tv( $term, 'rls_g_img' ); // the open season starts with its first experience
		$pic   = $img ? rls_pic( $img, array( 'alt' => '', 'pos' => rls_tv( $term, 'rls_g_pos' ), 'sizes' => '(max-width:900px) 82vw, 67vw' ) ) : rls_xp_img( $list[0], array( 'alt' => '', 'sizes' => '(max-width:900px) 82vw, 67vw' ) );
		$pans .= '<button type="button" class="pan" role="tab" id="t-' . $i . '" aria-controls="sg" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? 0 : -1 ) . '" data-season="' . $i . '">' . $pic . '<span class="vt">' . esc_html( $name ) . '</span><span class="ov"><span class="label">' . esc_html( $name . ( $per ? ' · ' . $per : '' ) ) . '</span><h3>' . esc_html( rls_tv( $term, 'rls_g_line' ) ) . '</h3></span></button>';
		$li    = '';
		foreach ( $list as $k => $p ) {
			$fr  = array_values( array_filter( array( $frame( (int) get_post_thumbnail_id( $p ), rls_rv( $p->ID, 'rls_x_pos' ) ), $frame( (int) rls_rv( $p->ID, 'rls_x_img2' ), rls_rv( $p->ID, 'rls_x_pos2' ) ) ) ) );
			$tx  = rls_xp_text( $p );
			$hid = 'hm-' . $i . '-' . $k;
			$li .= '<li id="' . esc_attr( $p->post_name ) . '"' . ( $k ? '' : ' class="on"' ) . '><button type="button" class="pick" aria-pressed="' . ( $k ? 'false' : 'true' ) . '" data-hi="' . $k . '" data-f="' . esc_attr( wp_json_encode( $fr ) ) . '" data-w="' . esc_attr( $name . ' · ' . rls_rv( $p->ID, 'rls_x_when' ) ) . '"><span class="w">' . esc_html( rls_rv( $p->ID, 'rls_x_when' ) ) . '</span><span class="h5">' . esc_html( rls_plain( $p->post_title ) ) . '</span><span class="p">' . esc_html( rls_xp_line( $p ) ) . '</span></button>'
				. ( $tx ? '<div class="hmore" id="' . $hid . '"><div>' . $tx . '</div></div>' . rls_xp_more_btn( 'htog', $hid, 'data-htog="' . $k . '"', $t( 'm' ), $t( 'l' ) ) : '' ) . '</li>';
		}
		$box   .= '<div class="hap" data-season-box="' . $i . '"' . ( $on ? '' : ' hidden' ) . '><h4>' . esc_html( $t( 'hl' ) ) . '</h4><ul class="hl2">' . $li . '</ul></div>';
		$at     = rls_tv( $term, 'rls_g_at' );
		$guide .= '<div data-season-box="' . $i . '"' . ( $on ? '' : ' hidden' ) . '><div class="intro-s"><p>' . esc_html( rls_tv( $term, 'rls_g_text' ) ) . '</p></div>' . ( $at ? '<div class="at"><h4>' . esc_html( $t( 'at' ) ) . '</h4><p>' . esc_html( $at ) . '</p>' . ( $btn ? '<a class="btn ghost" ' . rls_href( $to, $btn ) . '>' . esc_html( $btn ) . '</a>' : '' ) . '</div>' : '' ) . '</div>';
	}
	return array( '{{_pans}}' => $pans, '{{_box}}' => $box, '{{_guide}}' => $guide );
}

/* An experience has no page of its own: its address opens it on the Experiences page -------- */
add_action(
	'template_redirect',
	function () {
		if ( is_singular( RLS_XP ) && ! is_preview() && ! isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$u = get_post_type_archive_link( RLS_XP );
			if ( $u ) {
				wp_safe_redirect( $u . '#' . get_post_field( 'post_name', get_queried_object_id() ), 302 );
				exit;
			}
		}
	}
);
add_filter(
	'rank_math/sitemap/entry',
	function ( $url, $type, $o ) {
		return 'post' === $type && isset( $o->post_type ) && RLS_XP === $o->post_type ? false : $url;
	},
	10,
	3
);
/** The experiences as lists for search engines. Festivals stay out: an event needs exact dates. */
add_action(
	'wp_footer',
	function () {
		if ( ! is_post_type_archive( RLS_XP ) ) {
			return;
		}
		$url  = get_post_type_archive_link( RLS_XP );
		$org  = array( '@id' => home_url( '/' ) . '#organization' );
		$city = array();
		foreach ( rls_xp_groups( 'city' ) as $g ) {
			$city = array_merge( $city, $g[1] );
		}
		$out = array();
		foreach ( array( array( 'hotel', rls_xp_posts( rls_xp_part( 'hotel' ) ) ), array( 'city', $city ) ) as $l ) {
			$part = rls_xp_part( $l[0] );
			$it   = array();
			foreach ( $l[1] as $i => $p ) {
				$img = get_the_post_thumbnail_url( $p, 'full' );
				$x   = array( '@type' => 'hotel' === $l[0] ? 'Service' : 'TouristAttraction', 'name' => rls_plain( $p->post_title ), 'description' => rls_plain( $p->post_content ), 'url' => $url . '#' . $p->post_name );
				if ( $img ) {
					$x['image'] = $img;
				}
				if ( 'hotel' === $l[0] ) {
					$x['provider'] = $org;
				} elseif ( rls_rv( $p->ID, 'rls_x_place' ) ) {
					$x['address'] = rls_rv( $p->ID, 'rls_x_place' );
				}
				$it[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'item' => $x );
			}
			if ( $it ) {
				$out[] = array( '@type' => 'ItemList', '@id' => $url . '#list-' . $l[0], 'name' => rls_term_name( $part ), 'numberOfItems' => count( $it ), 'itemListElement' => $it );
			}
		}
		if ( $out ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $out ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	5
);

/* Setup, step "experiences" ------------------------------------------------------ */
/** Groups and posts of the design. What is already there stays as it is. */
function rls_xp_fill() {
	$d   = rls_json( 'seed/experiences.json' );
	$ids = (array) get_option( 'rls_xp_ids', array() );
	$n   = array( 'groups' => 0, 'posts' => 0 );
	$put = function ( $what, $id, $k, $v ) {
		$m = 'post' === $what ? 'update_post_meta' : 'update_term_meta';
		$m( $id, $k, wp_slash( $v ) );
		$m( $id, '_' . $k, 'field_' . $k );
	};
	$val = function ( $def, $v ) {
		return 'image' === $def[1] ? (string) rls_media( $v )['id'] : (string) $v;
	};
	foreach ( $d['groups'] as $g ) {
		if ( ! empty( $ids[ 'g-' . $g['k'] ] ) && get_term( $ids[ 'g-' . $g['k'] ], RLS_XPG ) instanceof WP_Term ) {
			continue;
		}
		$t = wp_insert_term( wp_slash( $g['name'] ), RLS_XPG, array( 'parent' => isset( $g['in'] ) ? $ids[ 'g-' . $g['in'] ] : 0 ) );
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$ids[ 'g-' . $g['k'] ] = (int) $t['term_id'];
		update_option( 'rls_xp_ids', $ids, false );
		if ( isset( $g['role'] ) ) {
			update_term_meta( $t['term_id'], 'rls_role', $g['role'] );
		}
		foreach ( rls_xpg_fields() as $k => $f ) {
			if ( isset( $g[ $k ] ) ) {
				$put( 'term', $t['term_id'], $k, $val( $f, $g[ $k ] ) );
			}
		}
		++$n['groups'];
	}
	$fd = rls_xp_fields();
	foreach ( $d['posts'] as $i => $p ) {
		$key = 'p-' . $p['slug'];
		if ( ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) {
			continue;
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => RLS_XP, 'post_status' => 'publish', 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_excerpt' => $p['excerpt'], 'post_content' => $p['content'], 'menu_order' => $i + 1 ) ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$ids[ $key ] = $id;
		update_option( 'rls_xp_ids', $ids, false );
		$th = rls_media( $p['img'] )['id'];
		if ( $th ) {
			set_post_thumbnail( $id, $th );
		}
		$g = array( (int) $ids[ 'g-' . $p['g'] ] );
		wp_set_object_terms( $id, $g, RLS_XPG );
		$put( 'post', $id, 'rls_x_group', array( (string) $g[0] ) );
		foreach ( $p['f'] as $k => $v ) {
			if ( isset( $fd[ $k ] ) && '' !== $v ) {
				$put( 'post', $id, $k, $val( $fd[ $k ], $v ) );
			}
		}
		++$n['posts'];
	}
	return $n;
}
function rls_xp_setup() {
	if ( ! post_type_exists( RLS_XP ) || ! did_action( 'elementor/loaded' ) ) {
		return new WP_Error( 'rls_type', 'The post type Experiences or Elementor is missing.', array( 'status' => 500 ) );
	}
	$d = rls_json( 'seed/experiences.json' );
	$m = rls_repo_media( $d['files'] );
	if ( is_wp_error( $m ) || $m['done'] < $m['total'] ) {
		return $m;
	}
	$f = rls_xp_fill();
	if ( is_wp_error( $f ) ) {
		return $f;
	}
	$out = $m + $f;
	$url = (string) get_post_type_archive_link( RLS_XP );
	$ids = (array) get_option( 'rls_ids', array() );
	if ( empty( $ids['experiences'] ) || 'publish' !== get_post_status( $ids['experiences'] ) ) {
		$w = function ( $name, $k = '', $to = '' ) {
			$x = rls_sec( $name );
			if ( $k ) {
				$x['settings'][ $k . '_url' ] = array( 'url' => home_url( '/' ) . $to, 'is_external' => '', 'nofollow' => '' );
			}
			return array( $x );
		};
		$r = rls_template( 'experiences', 'archive', 'RatiLanna Experiences', array(
			rls_con( 'xp-hero', '', $w( 'xphero' ), 'top', false, 'Opening picture' ),
			rls_con( 'xp-intro', '', $w( 'xpintro' ), '', false, 'Introduction' ),
			rls_con( 'xp-tabs', 'rl-tabs', $w( 'xptabs' ), '', false, 'Links to the parts' ),
			rls_con( 'xp-hotel', '', $w( 'xphotel' ), '', false, 'At RatiLanna' ),
			rls_con( 'xp-boat', '', $w( 'xpboat' ), '', false, 'The boat' ),
			rls_con( 'xp-city', '', $w( 'xpcity' ), '', false, 'Discover Chiang Mai' ),
			rls_con( 'xp-season', '', $w( 'xpseason', 'btn', '#offers' ), '', false, 'The seasons' ),
			rls_con( 'xp-plan', '', $w( 'xpplan', 'btn', '#location' ), '', false, 'Closing' ),
		), array( 'include', 'archive', RLS_XP . '_archive' ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out['template'] = $r;
	}
	$out['links'] = rls_xp_links( $url );
	$t            = get_option( 'rank-math-options-titles' );
	if ( is_array( $t ) && empty( $t['rls_xp'] ) ) {
		$t[ 'pt_' . RLS_XP . '_archive_title' ]       = $d['archive']['t'];
		$t[ 'pt_' . RLS_XP . '_archive_description' ] = $d['archive']['d'];
		$t['rls_xp']                                  = 1;
		update_option( 'rank-math-options-titles', $t );
	}
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return $out;
}
/** Menus, Home and the Rooms page lead here. Only links that wait ("#") or point at Home's day part change. */
function rls_xp_links( $url ) {
	$n    = array( 'menu' => 0, 'pages' => 0 );
	$wait = function ( $u ) {
		return '' === $u || '#' === $u || '#day' === substr( $u, -4 );
	};
	foreach ( array( 'RatiLanna Main', 'RatiLanna Explore' ) as $name ) {
		$menu = wp_get_nav_menu_object( $name );
		foreach ( $menu ? wp_get_nav_menu_items( $menu->term_id ) : array() as $i ) {
			if ( 'custom' === $i->type && 'Experiences' === rls_plain( $i->title ) && $wait( $i->url ) && ! is_wp_error( wp_update_nav_menu_item( $menu->term_id, $i->ID, array( 'menu-item-title' => $i->title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $i->menu_item_parent, 'menu-item-position' => $i->menu_order, 'menu-item-target' => $i->target, 'menu-item-type' => 'post_type_archive', 'menu-item-object' => RLS_XP ) ) ) ) {
				++$n['menu'];
			}
		}
	}
	$to = array( 'explore experiences' => $url, 'explore cultural experiences' => $url, 'explore the river journey' => $url, 'explore chiang mai' => $url . '#discover' );
	$go = function ( &$a, &$hit ) use ( &$go, $to, $wait ) {
		foreach ( $a as $k => &$v ) {
			if ( ! is_array( $v ) ) {
				continue;
			}
			if ( isset( $v['url'] ) && is_string( $v['url'] ) && preg_match( '/^(.+)_url$|^link$/', (string) $k, $x ) ) {
				$l = isset( $x[1] ) ? $x[1] : 'link_text';
				$l = isset( $a[ $l ] ) && is_string( $a[ $l ] ) ? strtolower( rls_plain( $a[ $l ] ) ) : '';
				if ( isset( $to[ $l ] ) && $wait( $v['url'] ) ) {
					$v['url'] = $to[ $l ];
					++$hit;
				}
				continue;
			}
			$go( $v, $hit );
		}
	};
	$ids = (array) get_option( 'rls_ids', array() );
	foreach ( array( (int) get_option( 'page_on_front' ), isset( $ids['rooms'] ) ? (int) $ids['rooms'] : 0 ) as $id ) {
		$raw = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
		$d   = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		$hit = 0;
		if ( ! $d ) {
			continue;
		}
		$go( $d, $hit );
		$doc = $hit ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
		if ( $doc && $doc->save( array( 'elements' => $d ) ) ) { // no 'settings': the page's own stay
			$n['pages'] += $hit;
		}
	}
	return $n;
}
