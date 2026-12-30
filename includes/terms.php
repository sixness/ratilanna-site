<?php
/**
 * Lists to tick in a room: amenities (in groups, each with a line drawing), bed types and views.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RLS_TAX = array(
	'rls_amenity' => array( 'Room Amenities', 'Amenity', true ),
	'rls_bed'     => array( 'Bed Types', 'Bed Type', false ),
	'rls_view'    => array( 'Views', 'View', false ),
);
/** The lists as first filled. A key of rls_amenity is a group: its name is the heading on the room page. */
const RLS_TERMS = array(
	'rls_amenity' => array(
		'Outdoor Living'   => array( 'Private balcony', 'Private garden-facing terrace', 'Outdoor daybed', 'Private plunge pool', 'Gazebo', 'Outdoor dining area', 'Rocking bench' ),
		'Living & Leisure' => array( 'Separate living room', 'Separate dining area', 'Separate living and dining areas', 'Counter bar', 'Private treadmill' ),
		'Bath & Body'      => array( 'Bathtub', 'Jacuzzi', 'Whirlpool Jacuzzi', 'Indoor whirlpool Jacuzzi', 'Separate rain shower', 'Walk-in wardrobe', 'Dressing area', 'Aromatherapy amenities', 'Bathrobe', 'Hair dryer' ),
		'Room Comforts'    => array( 'Writing desk', 'Mini bar', 'In-room safe', 'Air-conditioning', 'Individual air-conditioning' ),
		'Technology'       => array( 'Home theatre system', 'LCD television', 'LCD televisions in bedroom and bathroom', 'Three LCD televisions', 'Complimentary Wi-Fi', 'Telephone', 'Two telephones' ),
	),
	'rls_bed'     => array( 'King Bed', 'King or Twin Beds', 'Queen Bed', 'Twin Beds' ),
	'rls_view'    => array( 'Garden View', 'Pool View', 'River View', 'Pool or Garden View', 'River and Garden View', 'River and Pool View' ),
);

add_action(
	'init',
	function () {
		foreach ( RLS_TAX as $t => $x ) {
			register_taxonomy(
				$t,
				RLS_ROOM,
				array(
					'labels'            => array( 'name' => $x[0], 'singular_name' => $x[1], 'menu_name' => $x[0], 'add_new_item' => 'Add ' . $x[1], 'edit_item' => 'Edit ' . $x[1], 'search_items' => 'Search ' . $x[0], 'parent_item' => 'Group', 'parent_item_colon' => 'Group:', 'back_to_items' => 'Back to ' . $x[0] ),
					'hierarchical'      => $x[2],
					'public'            => false,
					'show_ui'           => true,
					'show_in_nav_menus' => false,
					'show_in_rest'      => false,
					'show_tagcloud'     => false,
					'meta_box_cb'       => false, // ticked in the box "Room page (RatiLanna)"
					'rewrite'           => false,
				)
			);
		}
		// Once: the lists, and what the rooms had as typed text.
		if ( is_blog_installed() && post_type_exists( RLS_ROOM ) && add_option( 'rls_terms', time() ) ) {
			rls_terms_start();
		}
	},
	20
);

/* Reading ------------------------------------------------------------------ */
/** The ticked terms, in the order of the lists. */
function rls_ticked( $id, $tax ) {
	$t = get_the_terms( $id, $tax );
	if ( ! is_array( $t ) ) {
		return array();
	}
	usort( $t, function ( $a, $b ) {
		return $a->term_id - $b->term_id;
	} );
	return $t;
}
function rls_term_name( $t ) {
	return html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
}
function rls_ticked_names( $id, $tax ) {
	return array_map( 'rls_term_name', rls_ticked( $id, $tax ) );
}
/** Amenities by group: array( array( heading, array( term, ... ) ), ... ). A ticked group by itself says nothing. */
function rls_room_amenities( $id ) {
	$top = array();
	$out = array();
	foreach ( get_terms( array( 'taxonomy' => 'rls_amenity', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'term_id' ) ) as $g ) {
		$top[ $g->term_id ] = $g;
		$out[ $g->term_id ] = array( rls_term_name( $g ), array() );
	}
	$out[0] = array( 'Amenities', array() );
	foreach ( rls_ticked( $id, 'rls_amenity' ) as $t ) {
		if ( $t->parent ) {
			$a = get_ancestors( $t->term_id, 'rls_amenity', 'taxonomy' );
			$k = $a ? end( $a ) : 0;
			$out[ isset( $out[ $k ] ) ? $k : 0 ][1][] = $t;
		} elseif ( ! get_term_children( $t->term_id, 'rls_amenity' ) ) {
			$out[0][1][] = $t; // no group chosen
		}
	}
	return array_values( array_filter( $out, function ( $g ) {
		return (bool) $g[1];
	} ) );
}
function rls_term_icon( $t ) {
	$i = (string) get_term_meta( $t->term_id, 'rls_icon', true );
	return rls_amenity_icon( '' !== $i ? $i : rls_term_name( $t ) );
}
function rls_icon_svg( $d, $size = 34 ) {
	return '<svg viewBox="0 0 40 40" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $d ) . '"/></svg>';
}

/* First filling ------------------------------------------------------------ */
function rls_term_id( $name, $tax, $parent = 0 ) {
	$name = trim( $name );
	$is   = term_exists( $name, $tax );
	$is   = $is ? $is : wp_insert_term( $name, $tax, array( 'parent' => $parent ) );
	return is_wp_error( $is ) ? 0 : (int) $is['term_id'];
}
function rls_terms_start() {
	foreach ( RLS_TERMS as $tax => $list ) {
		foreach ( $list as $k => $v ) {
			$p = rls_term_id( is_array( $v ) ? $k : $v, $tax );
			foreach ( is_array( $v ) ? $v : array() as $n ) {
				rls_term_id( $n, $tax, $p );
			}
		}
	}
	foreach ( get_posts( array( 'post_type' => RLS_ROOM, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$old = array();
		foreach ( array( 'rls_am1', 'rls_am2', 'rls_am3', 'rls_specs', 'rls_list_specs' ) as $k ) {
			$old[ $k ] = rls_rv( $id, $k );
		}
		rls_terms_tick( $id, $old );
	}
}
/** Typed amenities and facts become ticks; the facts that have a list of their own leave the typed text. */
function rls_terms_tick( $id, $old ) {
	$am = array();
	foreach ( array( 'rls_am1', 'rls_am2', 'rls_am3' ) as $k ) {
		foreach ( rls_pairs( isset( $old[ $k ] ) ? $old[ $k ] : '' ) as $a ) {
			$t    = rls_term_id( $a[0], 'rls_amenity' );
			$am[] = $t;
			if ( $t && '' !== $a[1] && ! get_term_meta( $t, 'rls_icon', true ) ) {
				update_term_meta( $t, 'rls_icon', $a[1] );
			}
		}
	}
	$rest = array( 'rls_specs' => array(), 'rls_list_specs' => array() );
	$val  = array();
	foreach ( $rest as $k => $x ) {
		foreach ( rls_pairs( isset( $old[ $k ] ) ? $old[ $k ] : '' ) as $p ) {
			if ( in_array( $p[0], array( 'Size', 'Beds', 'View' ), true ) ) {
				$val += array( $p[0] => $p[1] );
			} else {
				$rest[ $k ][] = $p[0] . ' | ' . $p[1];
			}
		}
	}
	$rest['rls_list_specs'] = array_diff( $rest['rls_list_specs'], $rest['rls_specs'] );
	foreach ( array( 'rls_amenity' => $am, 'rls_bed' => isset( $val['Beds'] ) ? array( rls_term_id( $val['Beds'], 'rls_bed' ) ) : array(), 'rls_view' => isset( $val['View'] ) ? array( rls_term_id( $val['View'], 'rls_view' ) ) : array() ) as $tax => $t ) {
		if ( array_filter( $t ) && ! get_the_terms( $id, $tax ) ) {
			wp_set_object_terms( $id, array_values( array_filter( $t ) ), $tax );
		}
	}
	if ( isset( $val['Size'] ) && '' === rls_rv( $id, 'room_size' ) ) {
		update_post_meta( $id, 'room_size', trim( str_replace( 'm²', '', $val['Size'] ) ) );
	}
	foreach ( $rest as $k => $l ) {
		update_post_meta( $id, $k, wp_slash( implode( "\n", $l ) ) );
	}
}

/* The drawing of an amenity, chosen by its picture --------------------------- */
function rls_icon_choice( $now = '' ) {
	$seen = array();
	$all  = rls_json( 'tpl/icons-room.json' );
	$sel  = '' !== $now && isset( $all[ $now ] ) ? $all[ $now ] : '';
	wp_nonce_field( 'rls_icon', 'rls_icon_n' );
	echo '<style>.rls-ics{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:6px;max-width:760px}.rls-ics label{display:flex;flex-direction:column;align-items:center;gap:4px;padding:10px 6px;border:1px solid #dcdcde;background:#fff;font-size:12px;line-height:1.3;text-align:center;cursor:pointer}.rls-ics label:hover{border-color:#8c8f94}.rls-ics input{position:absolute;opacity:0}.rls-ics label:has(:checked){border-color:#2271b1;background:#f0f6fc;color:#135e96}.rls-ics .au{justify-content:center}</style><div class="rls-ics" role="radiogroup" aria-label="Line drawing">';
	echo '<label class="au"><input type="radio" name="rls_icon" value=""' . checked( $sel, '', false ) . '>เลือกให้อัตโนมัติจากชื่อ</label>';
	foreach ( $all as $n => $d ) {
		if ( ! isset( $seen[ $d ] ) ) {
			$seen[ $d ] = 1;
			echo '<label><input type="radio" name="rls_icon" value="' . esc_attr( $n ) . '"' . checked( $sel, $d, false ) . '>' . rls_icon_svg( $d ) . esc_html( $n ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</div>';
}
add_action(
	'rls_amenity_add_form_fields',
	function () {
		echo '<div class="form-field"><label>Line drawing</label>';
		rls_icon_choice();
		echo '<p>ไอคอนที่โชว์หน้าห้อง ถ้าเป็นกลุ่มไม่ต้องเลือก</p></div>';
	}
);
add_action(
	'rls_amenity_edit_form_fields',
	function ( $t ) {
		echo '<tr class="form-field"><th scope="row">Line drawing</th><td>';
		rls_icon_choice( (string) get_term_meta( $t->term_id, 'rls_icon', true ) );
		echo '<p class="description">ไอคอนที่โชว์หน้าห้อง ถ้าเป็นกลุ่มไม่ต้องเลือก</p></td></tr>';
	}
);
foreach ( array( 'created_rls_amenity', 'edited_rls_amenity' ) as $rls_h ) {
	add_action(
		$rls_h,
		function ( $id ) {
			if ( ! isset( $_POST['rls_icon'], $_POST['rls_icon_n'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rls_icon_n'] ), 'rls_icon' ) || ! current_user_can( 'edit_term', $id ) ) {
				return;
			}
			$n = sanitize_text_field( wp_unslash( $_POST['rls_icon'] ) );
			if ( isset( rls_json( 'tpl/icons-room.json' )[ $n ] ) ) {
				update_term_meta( $id, 'rls_icon', $n );
			} else {
				delete_term_meta( $id, 'rls_icon' );
			}
		}
	);
}
add_filter(
	'manage_edit-rls_amenity_columns',
	function ( $c ) {
		unset( $c['description'], $c['slug'] );
		return array_slice( $c, 0, 1, true ) + array( 'rls_icon' => 'Drawing' ) + $c;
	}
);
add_filter(
	'manage_rls_amenity_custom_column',
	function ( $h, $c, $id ) {
		$t = 'rls_icon' === $c ? get_term( $id, 'rls_amenity' ) : null;
		return $t instanceof WP_Term && ( $t->parent || ! get_term_children( $id, 'rls_amenity' ) ) ? rls_icon_svg( rls_term_icon( $t ), 28 ) : $h;
	},
	10,
	3
);
add_action(
	'admin_head-edit-tags.php',
	function () {
		echo '<style>.taxonomy-rls_amenity .column-rls_icon{width:70px}.taxonomy-rls_amenity .term-description-wrap,.taxonomy-rls_amenity .term-slug-wrap,.taxonomy-rls_amenity .term-parent-wrap p{display:none}</style>';
	}
);
// In the room: a group is a heading, not something to tick.
add_action(
	'acf/input/admin_head',
	function () {
		echo '<style>.acf-field[data-name="rls_amenities"] .acf-checkbox-list>li:has(ul)>label{font-weight:600;cursor:default;pointer-events:none}.acf-field[data-name="rls_amenities"] .acf-checkbox-list>li:has(ul)>label input{display:none}.acf-field[data-name="rls_amenities"] .acf-taxonomy-field .categorychecklist-holder{max-height:520px}</style>';
	}
);
