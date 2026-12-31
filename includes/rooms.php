<?php
/**
 * The Rooms page (archive of the post type Accommodation) and the single room page.
 * Everything a room shows comes from its own post; the texts around it are in the Elementor widgets.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
const RLS_ROOM = 'accommodation';

/* Fields ---------------------------------------------------------------- */
/** name => array( label, type, instructions, extra ). A name starting with "=" opens a tab. */
function rls_tick_field( $label, $tax ) {
	return array( $label, 'taxonomy', 'ติ๊กเลือก เพิ่มตัวเลือกใหม่ได้ที่ปุ่ม + หรือเมนู Accommodation > ' . RLS_TAX[ $tax ][0], array( 'taxonomy' => $tax, 'field_type' => 'checkbox', 'add_term' => 1, 'save_terms' => 1, 'load_terms' => 1, 'return_format' => 'id' ) );
}
function rls_room_fields() {
	$pos = 'Part of the picture to keep in view, e.g. 50% 30%. Empty = the middle.';
	$ln  = 'One per line.';
	$f   = array(
		'=1'             => 'Top and facts',
		'rls_kind'       => array( 'Kind', 'select', 'Chooses the group on the Rooms page.', array( 'choices' => array( 'Room' => 'Room', 'Suite' => 'Suite' ), 'default_value' => 'Room' ) ),
		'rls_h1'         => array( 'Page heading', 'textarea', 'Words inside <em></em> are shown in gold. Empty = the room name.', array( 'rows' => 2 ) ),
		'rls_hero'       => array( 'Opening picture', 'image', 'Empty = the Featured image.' ),
		'rls_hero_pos'   => array( 'Opening picture: part to show', 'text', $pos ),
		'rls_intro'      => array( 'Introduction', 'textarea', '', array( 'rows' => 6 ) ),
		'room_size'      => array( 'Size (m²)', 'text', 'Number only, e.g. 40. Shown on every page and told to Google.' ),
		'rls_beds'       => rls_tick_field( 'Bed Type', 'rls_bed' ),
		'rls_views'      => rls_tick_field( 'View', 'rls_view' ),
		'rls_specs'      => array( 'Other facts', 'textarea', 'After Size, Beds and View. One per line, name and value with | between them. Example: Guests | 2+ Guests', array( 'rows' => 4 ) ),
		'rls_points'     => array( 'Highlights list', 'textarea', $ln, array( 'rows' => 5 ) ),
		'=2'             => 'Photographs',
		'rls_gallery'    => array( 'Photographs of the room page', 'gallery', 'Drag to sort. The caption comes from each photo\'s Caption in the Media Library.' ),
		'=3'             => 'Details and amenities',
		'rls_amenities'  => rls_tick_field( 'Room Amenity', 'rls_amenity' ),
		'rls_det_title'  => array( 'Heading', 'textarea', 'Words inside <em></em> are shown in gold.', array( 'rows' => 2 ) ),
		'rls_det_text'   => array( 'Text', 'textarea', '', array( 'rows' => 3 ) ),
		'rls_det_img'    => array( 'Picture', 'image', '' ),
		'rls_det_pos'    => array( 'Picture: part to show', 'text', $pos ),
	);
	$f['=4'] = 'Three highlights';
	foreach ( array( 1, 2, 3 ) as $i ) {
		$f[ "rls_h{$i}_img" ]   = array( "Highlight $i: picture", 'image', '' );
		$f[ "rls_h{$i}_pos" ]   = array( "Highlight $i: part to show", 'text', $pos );
		$f[ "rls_h{$i}_label" ] = array( "Highlight $i: small heading", 'text', '' );
		$f[ "rls_h{$i}_title" ] = array( "Highlight $i: heading", 'text', '' );
		$f[ "rls_h{$i}_text" ]  = array( "Highlight $i: text", 'textarea', '', array( 'rows' => 4 ) );
	}
	return $f + array(
		'rls_hil_shape'   => array( 'Shape of the pictures', 'select', '', array( 'choices' => array( '' => 'Standard', 'tall' => 'Taller' ) ) ),
		'=5'              => 'On the Rooms page and cards',
		'rls_list_text'   => array( 'Text on the Rooms page', 'textarea', 'Empty = the Excerpt.', array( 'rows' => 4 ) ),
		'rls_list_photos' => array( 'Photographs on the Rooms page', 'gallery', 'Empty = the photographs of the room page.' ),
		'rls_list_specs'  => array( 'More facts on the Rooms page', 'textarea', 'Added after the facts of the room page. Guests is left out there.', array( 'rows' => 3 ) ),
		'rls_list_points' => array( 'Highlights on the Rooms page', 'textarea', 'Empty = the highlights of the room page.', array( 'rows' => 4 ) ),
		'rls_want'        => array( 'Find Your Room: this room offers', 'checkbox', '', array( 'choices' => array(), 'allow_custom' => 1, 'save_custom' => 0 ) ),
		'rls_card_img'    => array( 'Card picture (You may also like)', 'image', 'Empty = the Featured image.' ),
		'rls_card_pos'    => array( 'Card picture: part to show', 'text', $pos ),
		'rls_card_line'   => array( 'Card: one line', 'text', 'Empty = the first highlight.' ),
		'rls_also'        => array( 'You may also like: rooms shown first', 'relationship', 'The other rooms follow by themselves. Empty = the next rooms in order.', array( 'post_type' => array( RLS_ROOM ), 'max' => 3, 'filters' => array( 'search' ), 'return_format' => 'id' ) ),
		'rls_also_text'   => array( 'You may also like: text', 'textarea', '', array( 'rows' => 2 ) ),
	);
}
add_action(
	'acf/include_fields',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$out = array();
		foreach ( rls_room_fields() as $n => $f ) {
			if ( '=' === $n[0] ) {
				$out[] = array( 'key' => 'field_rls_tab' . substr( $n, 1 ), 'label' => $f, 'name' => '', 'type' => 'tab' );
				continue;
			}
			$x = isset( $f[3] ) ? $f[3] : array();
			if ( 'rls_want' === $n ) {
				$w            = preg_split( '/\R/', rls_wants_default() );
				$x['choices'] = array_combine( $w, $w );
			}
			if ( in_array( $f[1], array( 'image', 'gallery' ), true ) ) {
				$x += array( 'return_format' => 'id', 'preview_size' => 'medium' );
			}
			$out[] = array( 'key' => 'field_' . $n, 'name' => $n, 'label' => $f[0], 'type' => $f[1], 'instructions' => esc_html( $f[2] ) ) + $x;
		}
		acf_add_local_field_group( array( 'key' => 'group_rls_roompage', 'title' => 'Room page (RatiLanna)', 'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => RLS_ROOM ) ) ), 'fields' => $out, 'menu_order' => -5 ) );
	}
);
function rls_wants_default() {
	foreach ( rls_json( 'tpl/schema.json' )['rmfinder']['c'] as $c ) {
		if ( 'wants' === $c['k'] ) {
			return $c['d'];
		}
	}
	return '';
}

/* Reading a room --------------------------------------------------------- */
function rls_rv( $id, $k ) {
	$v = get_post_meta( $id, $k, true );
	return is_scalar( $v ) ? trim( (string) $v ) : ( is_array( $v ) ? $v : '' );
}
function rls_ids_of( $v ) {
	return is_array( $v ) ? array_values( array_filter( array_map( 'intval', $v ) ) ) : array();
}
function rls_lines( $t ) {
	return is_string( $t ) ? array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $t ) ), 'strlen' ) ) : array();
}
/** "Name | value" lines. */
function rls_pairs( $t ) {
	$o = array();
	foreach ( rls_lines( $t ) as $l ) {
		$p   = array_map( 'trim', explode( '|', $l, 2 ) );
		$o[] = array( $p[0], isset( $p[1] ) ? $p[1] : '' );
	}
	return $o;
}
function rls_room_kind( $id ) {
	$k = rls_rv( $id, 'rls_kind' );
	return $k ? $k : ( false !== stripos( get_the_title( $id ), 'suite' ) ? 'Suite' : 'Room' );
}
function rls_room_specs( $id ) {
	$size = rls_rv( $id, 'room_size' );
	$p    = array();
	foreach ( array( 'Size' => is_numeric( $size ) ? $size . ' m²' : $size, 'Beds' => implode( ', ', rls_ticked_names( $id, 'rls_bed' ) ), 'View' => implode( ', ', rls_ticked_names( $id, 'rls_view' ) ) ) as $n => $v ) {
		if ( is_string( $v ) && '' !== $v ) {
			$p[] = array( $n, $v );
		}
	}
	return array_merge( $p, rls_pairs( rls_rv( $id, 'rls_specs' ) ) );
}
function rls_room_photos( $id ) {
	$g = rls_ids_of( rls_rv( $id, 'rls_gallery' ) );
	return $g ? $g : array_filter( array( (int) get_post_thumbnail_id( $id ) ) );
}
function rls_rooms( $kind = '' ) {
	static $all = null;
	if ( null === $all ) {
		$all = get_posts( array( 'post_type' => RLS_ROOM, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ), 'fields' => 'ids', 'suppress_filters' => false ) );
	}
	return $kind ? array_values( array_filter( $all, function ( $i ) use ( $kind ) {
		return rls_room_kind( $i ) === $kind;
	} ) ) : $all;
}
/** The room a single-room widget speaks about; in the editor without a room, the first one. */
function rls_room_id() {
	$id = (int) get_the_ID();
	if ( RLS_ROOM === get_post_type( $id ) ) {
		return $id;
	}
	$a = rls_rooms();
	return $a ? (int) $a[0] : 0;
}
/** <img> with its smaller sizes. $o: pos, alt, sizes, eager, lazy (kept back until it is needed). */
function rls_pic( $id, $o = array() ) {
	$s = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $s ) {
		return '';
	}
	$set = (string) wp_get_attachment_image_srcset( $id, 'full' );
	$d   = ! empty( $o['lazy'] ) ? 'data-' : '';
	$pos = ! empty( $o['pos'] ) ? safecss_filter_attr( 'object-position:' . $o['pos'] ) : '';
	return '<img ' . $d . 'src="' . esc_url( $s[0] ) . '"' . ( $set ? ' ' . $d . 'srcset="' . esc_attr( $set ) . '" sizes="' . esc_attr( isset( $o['sizes'] ) ? $o['sizes'] : ( empty( $o['eager'] ) ? '100vw' : 'max(100vw, 178vh)' ) ) . '"' : '' )
		. ' width="' . (int) $s[1] . '" height="' . (int) $s[2] . '" alt="' . esc_attr( isset( $o['alt'] ) ? $o['alt'] : (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) . '"'
		. ( $pos ? ' style="' . esc_attr( $pos ) . '"' : '' ) . ( ! empty( $o['eager'] ) ? ' fetchpriority="high"' : ( $d ? '' : ' loading="lazy"' ) ) . '>';
}
function rls_bul( $lines, $c = 'bul' ) {
	$h = '';
	foreach ( $lines as $l ) {
		$h .= '<li><svg aria-hidden="true"><use href="#bul-a"/></svg><span>' . esc_html( $l ) . '</span></li>';
	}
	return $h ? '<ul class="' . $c . '">' . $h . '</ul>' : '';
}
/** The line drawing for an amenity: same words, else the longest known name it shares, else a lozenge. */
function rls_amenity_icon( $t ) {
	$all = rls_json( 'tpl/icons-room.json' );
	if ( isset( $all[ $t ] ) ) {
		return $all[ $t ];
	}
	$best = '';
	$l    = strtolower( $t );
	foreach ( array( 'tv|television|netflix' => 'LCD television', 'wi-?fi|internet' => 'Complimentary Wi-Fi', 'phone' => 'Telephone', 'minibar|fridge|refrigerator' => 'Mini bar', 'safe' => 'In-room safe', 'shower' => 'Separate rain shower', 'air.?con|ceiling fan' => 'Air-conditioning', 'day ?bed|sun ?bed|sun ?deck' => 'Outdoor daybed', 'terrace' => 'Private garden-facing terrace', 'balcony' => 'Private balcony', 'robe' => 'Bathrobe', 'living' => 'Separate living room', 'dining' => 'Separate dining area', 'pool' => 'Private plunge pool', 'desk' => 'Writing desk', 'closet|hanger' => 'Walk-in wardrobe', 'toiletries|shampoo' => 'Aromatherapy amenities' ) as $re => $n ) {
		if ( preg_match( '/\b(' . $re . ')(s|es)?\b/', $l ) ) {
			return $all[ $n ];
		}
	}
	foreach ( $all as $n => $p ) {
		$k = strtolower( $n );
		if ( ( false !== strpos( $l, $k ) || ( strlen( $l ) > 3 && false !== strpos( $k, $l ) ) ) && strlen( $k ) > strlen( $best ) ) {
			$best = $k;
			$hit  = $p;
		}
	}
	return $best ? $hit : 'M20 8L32 20L20 32L8 20Z';
}

/* What each widget prints --------------------------------------------------- */
function rls_room_tokens( $n, $s ) {
	$v = array();
	$t = function ( $k ) use ( $s ) {
		return isset( $s[ $k ] ) && is_string( $s[ $k ] ) ? $s[ $k ] : '';
	};
	if ( 'rmlist' === $n ) {
		$kind           = 'Suite' === $t( 'kind' ) ? 'Suite' : 'Room';
		$c              = 'Suite' === $kind ? 'su' : 'de';
		$v['{{_cls}}']  = $c;
		$v['{{_flow}}'] = rls_tpl( '_flow-' . $c );
		$v['{{_rows}}'] = '';
		foreach ( rls_rooms( $kind ) as $id ) {
			$v['{{_rows}}'] .= rls_room_row( $id, $kind, $t( 'book' ), $t( 'more' ) );
		}
		return $v;
	}
	if ( 'rmfinder' === $n ) {
		$v['{{_chips}}'] = '';
		foreach ( rls_lines( $t( 'wants' ) ) as $w ) {
			$v['{{_chips}}'] .= '<button type="button" aria-pressed="false" data-want="' . esc_attr( $w ) . '"><svg aria-hidden="true"><use href="#bul-a"/></svg>' . esc_html( $w ) . '</button>';
		}
		foreach ( array( 's1', 's2', 's3', 'q' ) as $k ) {
			$v[ '{{_' . $k . '}}' ] = esc_attr( wp_strip_all_tags( $t( $k ) ) );
		}
		$v['{{_list}}'] = '';
		foreach ( rls_rooms() as $id ) {
			$g    = rls_ids_of( rls_rv( $id, 'rls_list_photos' ) );
			$g    = $g ? $g : rls_room_photos( $id );
			$sp   = rls_room_specs( $id );
			$name = get_the_title( $id );
			$want = rls_rv( $id, 'rls_want' );
			$v['{{_list}}'] .= '<li data-w="' . esc_attr( wp_json_encode( is_array( $want ) ? array_values( $want ) : array() ) ) . '"><div class="im">' . ( $g ? rls_pic( $g[0], array( 'alt' => '', 'sizes' => '150px' ) ) : '' ) . '</div><div><p class="rn">' . esc_html( rls_plain( $name ) ) . '</p><p class="m">' . esc_html( ( $sp ? $sp[0][1] . ' · ' : '' ) . rls_room_kind( $id ) ) . '</p></div><a class="tl" href="' . esc_url( get_permalink( $id ) ) . '" aria-label="' . esc_attr( 'View ' . rls_plain( $name ) ) . '">' . esc_html( $t( 'view' ) ) . '</a></li>';
		}
		return $v;
	}
	if ( 0 !== strpos( $n, 'rd' ) ) {
		return $v;
	}
	$id   = rls_room_id();
	$name = rls_plain( get_the_title( $id ) );
	$kind = rls_room_kind( $id );
	$m    = function ( $k ) use ( $id ) {
		$x = rls_rv( $id, $k );
		return is_string( $x ) ? $x : '';
	};
	$v['{{_name}}'] = esc_html( $name );
	if ( 'rdhero' === $n ) {
		$img           = (int) $m( 'rls_hero' );
		$v['{{_img}}'] = rls_pic( $img ? $img : (int) get_post_thumbnail_id( $id ), array( 'pos' => $m( 'rls_hero_pos' ), 'eager' => 1 ) );
		$v['{{_h1}}']  = $m( 'rls_h1' ) ? wp_kses_post( $m( 'rls_h1' ) ) : esc_html( $name );
	} elseif ( 'rdover' === $n ) {
		$v['{{_kind}}']  = esc_html( trim( $t( 'pre' ) . ' ' . $kind ) );
		$v['{{_intro}}'] = $m( 'rls_intro' ) ? wp_kses_post( $m( 'rls_intro' ) ) : esc_html( rls_plain( get_post_field( 'post_excerpt', $id ) ) );
		$h               = '';
		foreach ( rls_room_specs( $id ) as $p ) {
			$h .= '<div><dt class="label">' . esc_html( $p[0] ) . '</dt><dd>' . esc_html( $p[1] ) . '</dd></div>';
		}
		$b = rls_bul( rls_lines( $m( 'rls_points' ) ) );
		$v['{{_specs}}'] = $h . ( $b ? '<div class="h"><dt class="label">' . esc_html( $t( 'hl' ) ) . '</dt><dd>' . $b . '</dd></div>' : '' );
	} elseif ( 'rdgal' === $n ) {
		$h = '';
		foreach ( rls_room_photos( $id ) as $p ) {
			$x = wp_get_attachment_image_src( $p, 'full' );
			if ( ! $x ) {
				continue;
			}
			// Three proportions, as in the design: wide, 3:2 and upright.
			$q  = $x[2] ? $x[1] / $x[2] : 1.5;
			$ar = $q > 1.65 ? '1068/600' : ( $q >= 1 ? '900/600' : '400/600' );
			$c  = wp_get_attachment_caption( $p );
			$c  = $c ? $c : (string) get_post_meta( $p, '_wp_attachment_image_alt', true );
			$h .= '<figure style="--ar:' . $ar . '" data-c="' . esc_attr( $c ) . '">' . rls_pic( $p, array( 'sizes' => '(max-width:900px) 86vw, 1068px' ) ) . '</figure>';
		}
		$v['{{_figs}}'] = $h;
		$v['{{_name}}'] = esc_attr( $name );
	} elseif ( 'rddet' === $n ) {
		$v['{{_title}}'] = $m( 'rls_det_title' ) ? wp_kses_post( $m( 'rls_det_title' ) ) : 'Thoughtful<br><em>Details</em>';
		$v['{{_text}}']  = esc_html( $m( 'rls_det_text' ) );
		$p               = rls_pic( (int) $m( 'rls_det_img' ), array( 'pos' => $m( 'rls_det_pos' ), 'sizes' => '300px' ) );
		$v['{{_pic}}']   = $p ? '<div class="mask">' . $p . '</div>' : '';
		$h               = '';
		foreach ( rls_room_amenities( $id ) as $g ) {
			$li = '';
			foreach ( $g[1] as $a ) {
				$li .= '<li><svg class="ico" viewBox="0 0 40 40" aria-hidden="true"><path d="' . esc_attr( rls_term_icon( $a ) ) . '"/></svg>' . esc_html( rls_term_name( $a ) ) . '</li>';
			}
			$h .= '<details class="rv"' . ( $h ? '' : ' open' ) . '><summary><h3>' . esc_html( $g[0] ) . '</h3><i aria-hidden="true"></i></summary><ul class="am">' . $li . '</ul></details>';
		}
		$v['{{_groups}}'] = $h;
	} elseif ( 'rdhil' === $n ) {
		$h = '';
		foreach ( array( 1, 2, 3 ) as $i ) {
			$p = rls_pic( (int) $m( "rls_h{$i}_img" ), array( 'pos' => $m( "rls_h{$i}_pos" ), 'sizes' => '(max-width:900px) 78vw, ' . ( 1 === $i ? '50vw' : '25vw' ) ) );
			if ( $p || $m( "rls_h{$i}_title" ) ) {
				$h .= '<article><div class="mask">' . $p . '</div><p class="label">' . esc_html( $m( "rls_h{$i}_label" ) ) . '</p><h3>' . esc_html( $m( "rls_h{$i}_title" ) ) . '</h3><p class="t">' . esc_html( $m( "rls_h{$i}_text" ) ) . '</p></article>';
			}
		}
		$v['{{_cards}}'] = $h;
		$v['{{_shape}}'] = 'tall' === $m( 'rls_hil_shape' ) ? 'tall' : '';
	} elseif ( 'rdalso' === $n ) {
		$all  = rls_rooms();
		$also = array_values( array_diff( array_filter( rls_ids_of( rls_rv( $id, 'rls_also' ) ), function ( $x ) {
			return 'publish' === get_post_status( $x );
		} ), array( $id ) ) );
		// The chosen rooms first, then every other room in order.
		$at   = (int) array_search( $id, $all, true );
		$also = array_unique( array_merge( $also, array_slice( $all, $at + 1 ), array_slice( $all, 0, $at ) ) );
		$h = '';
		foreach ( array_values( $also ) as $i => $r ) {
			$u  = esc_url( get_permalink( $r ) );
			$n2 = rls_plain( get_the_title( $r ) );
			$sp = array_column( rls_room_specs( $r ), 1, 0 );
			$pt = rls_lines( rls_rv( $r, 'rls_points' ) );
			$ln = rls_rv( $r, 'rls_card_line' );
			$im = (int) rls_rv( $r, 'rls_card_img' );
			$mm = array_filter( array( isset( $sp['Size'] ) ? $sp['Size'] : '', isset( $sp['View'] ) ? $sp['View'] : ( isset( $sp['Beds'] ) ? $sp['Beds'] : '' ) ) );
			$h .= '<article' . ( $i < 3 ? ' class="rv d' . $i . '"' : '' ) . '><a class="pic" href="' . $u . '" tabindex="-1" aria-hidden="true"><div class="mask">' . rls_pic( $im ? $im : (int) get_post_thumbnail_id( $r ), array( 'alt' => '', 'pos' => rls_rv( $r, 'rls_card_pos' ), 'sizes' => '(max-width:900px) 78vw, 33vw' ) ) . '</div></a><h3><a href="' . $u . '">' . esc_html( $n2 ) . '</a></h3><p class="m">' . esc_html( implode( ' · ', $mm ) ) . '</p><p class="b">' . esc_html( $ln ? $ln : ( $pt ? $pt[0] : '' ) ) . '</p><div class="ctas"><a class="tl" href="' . $u . '" aria-label="' . esc_attr( 'Explore ' . $n2 ) . '">' . esc_html( $t( 'more' ) . ' ' . strtolower( rls_room_kind( $r ) ) ) . '</a></div></article>';
		}
		$v['{{_cards}}'] = $h;
		$v['{{_text}}']  = $m( 'rls_also_text' ) ? '<p>' . esc_html( $m( 'rls_also_text' ) ) . '</p>' : '';
	}
	return $v;
}
/** One room on the Rooms page: photographs left, facts right. */
function rls_room_row( $id, $kind, $book, $more ) {
	$name = rls_plain( get_the_title( $id ) );
	$slug = sanitize_html_class( get_post_field( 'post_name', $id ) );
	$url  = esc_url( get_permalink( $id ) );
	$g    = rls_ids_of( rls_rv( $id, 'rls_list_photos' ) );
	$g    = $g ? $g : rls_room_photos( $id );
	$img  = '';
	foreach ( array_values( $g ) as $i => $p ) {
		$img .= rls_pic( $p, array( 'sizes' => '(max-width:900px) 100vw, 760px', 'lazy' => $i > 0 ) );
	}
	$sp = array_values( array_filter( array_merge( rls_room_specs( $id ), rls_pairs( rls_rv( $id, 'rls_list_specs' ) ) ), function ( $x ) {
		return 'Guests' !== $x[0];
	} ) );
	$dl = '';
	foreach ( $sp as $x ) {
		$dl .= '<div><dt>' . esc_html( $x[0] ) . '</dt><dd>' . esc_html( $x[1] ) . '</dd></div>';
	}
	$pt = rls_lines( rls_rv( $id, 'rls_list_points' ) );
	$pt = $pt ? $pt : rls_lines( rls_rv( $id, 'rls_points' ) );
	$tx = rls_rv( $id, 'rls_list_text' );
	$tx = $tx ? $tx : rls_plain( get_post_field( 'post_excerpt', $id ) );
	$nm = esc_html( $name );
	return '<article id="' . $slug . '" class="row" data-page="' . $url . '" aria-labelledby="' . $slug . '-h"><div class="ph" data-gal tabindex="0" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( $name . ' photographs, use arrow keys to move' ) . '"><div class="mask frame rv" data-frame>' . $img . '</div><div class="pc"><span class="cnt" data-count></span><span class="cp" data-cap aria-live="polite"></span><span class="nav"><button type="button" class="chev" data-gprev aria-label="Previous photograph"><svg aria-hidden="true"><use href="#go-prev"/></svg></button><button type="button" class="chev" data-gnext aria-label="Next photograph"><svg aria-hidden="true"><use href="#go-next"/></svg></button></span></div></div>'
		. '<div class="info rv d1"><h3 id="' . $slug . '-h"><a href="' . $url . '">' . $nm . '</a></h3><p class="ds">' . esc_html( $tx ) . '</p>' . ( $dl ? '<dl class="specs ' . ( count( $sp ) % 2 ? 'odd' : '' ) . '">' . $dl . '</dl>' : '' ) . rls_bul( $pt )
		. '<div class="ctas"><a class="btn solid" data-book-link href="#book" aria-label="' . esc_attr( 'Book Now, ' . $name ) . '">' . esc_html( $book ) . '</a><a class="tl" href="' . $url . '" aria-label="' . esc_attr( $more . ' ' . $kind . ', ' . $name ) . '">' . esc_html( $more . ' ' . $kind ) . '</a></div></div></article>';
}

/* Which design style sheet a page needs ------------------------------------- */
function rls_page_css() {
	if ( is_singular( RLS_ROOM ) ) {
		return 'room';
	}
	if ( is_post_type_archive( RLS_ROOM ) ) {
		return 'rooms';
	}
	if ( is_post_type_archive( RLS_XP ) ) {
		return 'experiences';
	}
	if ( is_post_type_archive( RLS_DN ) || is_singular( RLS_DN ) ) {
		return 'dining';
	}
	$id  = is_singular() ? (int) get_queried_object_id() : 0;
	$ids = (array) get_option( 'rls_ids', array() );
	foreach ( array( 'room' => 'rdhero', 'rooms' => 'rmlist', 'experiences' => 'xphotel', 'dining' => 'dntab', 'spa' => 'spawis', 'restaurant' => 'ddhero' ) as $k => $w ) { // the templates themselves, in the editor
		if ( $id && ( ( ! empty( $ids[ $k ] ) && $id === (int) $ids[ $k ] ) || false !== strpos( wp_json_encode( get_post_meta( $id, '_elementor_data', true ) ), 'rls-' . $w ) ) ) {
			return 'restaurant' === $k ? 'dining' : $k;
		}
	}
	return 'site';
}

/* Setup, step "rooms" -------------------------------------------------------- */
/** Address of a photo of the rooms pages: they are kept in the GitHub repository, not in the plugin's zip. */
function rls_room_seed( $src ) {
	$f = rls_json( 'seed/rooms.json' )['files'] + rls_json( 'seed/experiences.json' )['files'] + rls_json( 'seed/dining.json' )['files'] + rls_json( 'seed/spa.json' )['files'];
	return isset( $f[ $src ] ) ? 'https://raw.githubusercontent.com/' . RLS_REPO . '/main/media/' . $f[ $src ]['f'] : '';
}
function rls_rooms_media() {
	return rls_repo_media( rls_json( 'seed/rooms.json' )['files'] );
}
function rls_repo_media( $files ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$map   = (array) get_option( 'rls_media', array() );
	$t     = microtime( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore
	}
	foreach ( $files as $src => $x ) {
		if ( ! empty( $map[ $src ] ) && wp_get_attachment_url( $map[ $src ] ) ) {
			continue;
		}
		if ( microtime( true ) - $t > 20 ) {
			break;
		}
		$here = RLS_DIR . 'media/' . $x['f'];
		if ( is_readable( $here ) ) {
			$bin = file_get_contents( $here ); // phpcs:ignore
		} else {
			$r = wp_remote_get( rls_room_seed( $src ), array( 'timeout' => 20 ) );
			if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
				return new WP_Error( 'rls_media', $x['f'] . ': ' . ( is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) ), array( 'status' => 502 ) );
			}
			$bin = wp_remote_retrieve_body( $r );
		}
		$up = wp_upload_bits( $x['f'], null, $bin );
		if ( ! empty( $up['error'] ) ) {
			return new WP_Error( 'rls_media', $x['f'] . ': ' . $up['error'], array( 'status' => 500 ) );
		}
		$pdf = '.pdf' === substr( $x['f'], -4 );
		$id  = wp_insert_attachment( array( 'post_mime_type' => $pdf ? 'application/pdf' : 'image/webp', 'post_title' => ucfirst( str_replace( '-', ' ', pathinfo( $x['f'], PATHINFO_FILENAME ) ) ), 'post_excerpt' => $x['cap'], 'post_status' => 'inherit' ), $up['file'], 0, true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$map[ $src ] = $id;
		update_option( 'rls_media', $map, false ); // before the sizes are made, so a time-out leaves no double
		if ( $pdf ) {
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $x['alt'] );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	}
	return array( 'done' => count( array_intersect_key( $map, $files ) ), 'total' => count( $files ) );
}
/** Fills the empty fields of the six rooms; what somebody typed stays. */
function rls_rooms_fill() {
	$d   = rls_json( 'seed/rooms.json' );
	$fd  = rls_room_fields();
	$ids = array();
	$set = array();
	foreach ( $d['rooms'] as $slug => $r ) {
		$p = get_page_by_path( $slug, OBJECT, RLS_ROOM );
		if ( $p ) {
			$ids[ $slug ] = (int) $p->ID;
		}
	}
	foreach ( $ids as $slug => $id ) {
		$set[ $slug ] = 0;
		foreach ( $d['rooms'][ $slug ] as $k => $v ) {
			if ( ! isset( $fd[ $k ] ) || '' === $v || array() === $v || metadata_exists( 'post', $id, $k ) ) {
				continue;
			}
			if ( 'image' === $fd[ $k ][1] ) {
				$v = rls_media( $v )['id'];
			} elseif ( 'gallery' === $fd[ $k ][1] ) {
				$v = array_map( function ( $s ) {
					return (string) rls_media( $s )['id'];
				}, $v );
			} elseif ( 'rls_also' === $k ) {
				$v = array_values( array_map( 'strval', array_intersect_key( $ids, array_flip( $v ) ) + array() ) );
				$o = array();
				foreach ( $d['rooms'][ $slug ]['rls_also'] as $s ) {
					if ( isset( $ids[ $s ] ) ) {
						$o[] = (string) $ids[ $s ];
					}
				}
				$v = $o;
			}
			update_post_meta( $id, $k, wp_slash( $v ) );
			update_post_meta( $id, '_' . $k, 'field_' . $k );
			++$set[ $slug ];
		}
		if ( ! get_the_terms( $id, 'rls_amenity' ) ) {
			rls_terms_tick( $id, $d['rooms'][ $slug ] );
		}
		foreach ( array( 'rank_math_title' => '_t', 'rank_math_description' => '_d' ) as $k => $s ) {
			if ( ! get_post_meta( $id, $k, true ) ) {
				update_post_meta( $id, $k, wp_slash( $d['rooms'][ $slug ][ $s ] ) );
			}
		}
	}
	return $set;
}
function rls_rooms_setup() {
	if ( ! post_type_exists( RLS_ROOM ) || ! did_action( 'elementor/loaded' ) ) {
		return new WP_Error( 'rls_type', 'The post type Accommodation or Elementor is missing.', array( 'status' => 500 ) );
	}
	$m = rls_rooms_media();
	if ( is_wp_error( $m ) || $m['done'] < $m['total'] ) {
		return $m;
	}
	$out  = $m + array( 'fields' => rls_rooms_fill() );
	$d    = rls_json( 'seed/rooms.json' );
	$url  = (string) get_post_type_archive_link( RLS_ROOM );
	$home = home_url( '/' );
	$with = function ( $key, $name, $set ) {
		$w             = rls_sec( $name );
		$w['id']       = rls_id( $key );
		$w['settings'] = $set + $w['settings'];
		return $w;
	};
	$lk   = function ( $u ) {
		return array( 'url' => $u, 'is_external' => '', 'nofollow' => '' );
	};
	$rows = function ( $a, $k ) {
		foreach ( $a as $i => $r ) {
			$a[ $i ]['_id'] = rls_id( $k . $i );
		}
		return $a;
	};
	$ids  = (array) get_option( 'rls_ids', array() );
	$has  = function ( $k ) use ( $ids ) {
		return ! empty( $ids[ $k ] ) && 'publish' === get_post_status( $ids[ $k ] );
	};
	if ( ! $has( 'rooms' ) ) {
		$su         = $d['suites'];
		$su['meta'] = $rows( $su['meta'], 'sumeta' );
		$fq         = $d['faq'];
		$fq['items'] = $rows( $fq['items'], 'rfaq' );
		$r          = rls_template( 'rooms', 'archive', 'RatiLanna Rooms & Suites', array(
			rls_con( 'rm-hero', '', array( rls_sec( 'rmhero' ) ), 'top', false, 'Opening picture' ),
			rls_con( 'rm-book', 'book', array( rls_wid( 'rm-book-w', 'new-reservation-form', rls_booking_settings( 'rl-book' ) ) ), 'book', false, 'Booking bar (Travelanium)' ),
			rls_con( 'rm-intro', '', array( rls_sec( 'rmintro' ) ), '', false, 'Introduction' ),
			rls_con( 'rm-de', '', array( rls_sec( 'rmlist' ) ), '', false, 'Deluxe Rooms' ),
			rls_con( 'rm-su', '', array( $with( 'rm-su-w', 'rmlist', $su ) ), '', false, 'Suites' ),
			rls_con( 'rm-her', '', array( $with( 'rm-her-w', 'rmheritage', array( 'link_url' => $lk( $home . '#story' ), 'btn_url' => $lk( $home . '#day' ) ) ) ), '', false, 'Heritage' ),
			rls_con( 'rm-find', '', array( rls_sec( 'rmfinder' ) ), '', false, 'Find your room' ),
			rls_con( 'rm-faq', '', array( $with( 'rm-faq-w', 'faq', $fq ) ), '', false, 'Questions' ),
		), array( 'include', 'archive', RLS_ROOM . '_archive' ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out['rooms'] = $r;
	}
	if ( ! $has( 'room' ) ) {
		$r = rls_template( 'room', 'single-post', 'RatiLanna Room', array(
			rls_con( 'rd-hero', '', array( $with( 'rd-hero-w', 'rdhero', array( 'back_url' => $lk( $url ) ) ) ), 'top', false, 'Opening picture' ),
			rls_con( 'rd-over', '', array( rls_sec( 'rdover' ) ), '', false, 'Overview and facts' ),
			rls_con( 'rd-gal', '', array( rls_sec( 'rdgal' ) ), '', false, 'Photographs' ),
			rls_con( 'rd-det', '', array( rls_sec( 'rddet' ) ), '', false, 'Details and amenities' ),
			rls_con( 'rd-hil', '', array( rls_sec( 'rdhil' ) ), '', false, 'Three highlights' ),
			rls_con( 'rd-also', '', array( rls_sec( 'rdalso' ) ), '', false, 'You may also like' ),
		), array( 'include', 'singular', RLS_ROOM ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out['room'] = $r;
	}
	$out['links'] = rls_rooms_links( $url );
	$t            = get_option( 'rank-math-options-titles' );
	if ( is_array( $t ) && empty( $t['rls_rooms'] ) ) {
		$t[ 'pt_' . RLS_ROOM . '_archive_title' ]       = $d['archive']['t'];
		$t[ 'pt_' . RLS_ROOM . '_archive_description' ] = $d['archive']['d'];
		$t['rls_rooms']                                 = 1;
		update_option( 'rank-math-options-titles', $t );
	}
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return $out;
}
/** Menus and Home lead to the new pages. Only links that still wait ("#") or point at Home's rooms part change. */
function rls_rooms_links( $url ) {
	$n    = array( 'menu' => 0, 'home' => false );
	$room = array();
	foreach ( rls_rooms() as $id ) {
		$room[ rls_plain( get_the_title( $id ) ) ] = $id;
	}
	foreach ( array( 'RatiLanna Main', 'RatiLanna Explore' ) as $name ) {
		$menu = wp_get_nav_menu_object( $name );
		foreach ( $menu ? wp_get_nav_menu_items( $menu->term_id ) : array() as $i ) {
			$t = rls_plain( $i->title );
			$x = array( 'menu-item-title' => $i->title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $i->menu_item_parent, 'menu-item-position' => $i->menu_order, 'menu-item-target' => $i->target );
			if ( 'custom' !== $i->type ) {
				continue;
			}
			if ( isset( $room[ $t ] ) && '#' === $i->url ) {
				$x += array( 'menu-item-type' => 'post_type', 'menu-item-object' => RLS_ROOM, 'menu-item-object-id' => $room[ $t ] );
			} elseif ( 'Rooms & Suites' === $t && ( '#' === $i->url || '#rooms' === substr( $i->url, -6 ) ) ) {
				$x += array( 'menu-item-type' => 'post_type_archive', 'menu-item-object' => RLS_ROOM );
			} else {
				continue;
			}
			if ( ! is_wp_error( wp_update_nav_menu_item( $menu->term_id, $i->ID, $x ) ) ) {
				++$n['menu'];
			}
		}
	}
	$home = (int) get_option( 'page_on_front' );
	$raw  = get_post_meta( $home, '_elementor_data', true );
	$d    = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	$go   = function ( &$list ) use ( &$go, $url, &$n ) {
		foreach ( $list as &$e ) {
			if ( isset( $e['widgetType'] ) && 'rls-rooms' === $e['widgetType'] && empty( $e['settings']['loop_pages'] ) ) {
				$e['settings']['loop_pages'] = 'yes';
				if ( empty( $e['settings']['all_url']['url'] ) || '#' === $e['settings']['all_url']['url'] ) {
					$e['settings']['all_url'] = array( 'url' => $url, 'is_external' => '', 'nofollow' => '' );
				}
				$n['home'] = true;
			}
			if ( ! empty( $e['elements'] ) ) {
				$go( $e['elements'] );
			}
		}
	};
	if ( $d ) {
		$go( $d );
		if ( $n['home'] ) {
			$doc = \Elementor\Plugin::$instance->documents->get( $home, false );
			$n['home'] = $doc ? (bool) $doc->save( array( 'elements' => $d ) ) : false; // no 'settings': the page's own stay
		}
	}
	return $n;
}
