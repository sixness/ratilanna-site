<?php
/**
 * The Dining page (archive of the post type Dining), the page of one restaurant, and the panel that takes table requests.
 * Every place to eat is a post; the texts around them are in the Elementor widgets.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
const RLS_DN = 'dining';

/* Fields ---------------------------------------------------------------- */
function rls_dn_fields() {
	$pos  = 'Part of the picture to keep in view, e.g. 50% 30%. Empty = the middle.';
	$em   = 'Words inside <em></em> are slanted, <br> starts a new line.';
	$link = 'A web address, a part of Home such as #location, or #table to open the reservation panel. #table=Afternoon Tea also chooses that line in it.';
	$look = array( 'choices' => array( 'btn' => 'Button', 'link' => 'Text link' ), 'default_value' => 'btn' );
	return array(
		'=1'               => 'On the Dining page',
		'rls_d_page'       => array( 'Has a page of its own', 'true_false', 'On = shown under "A Table for Every Occasion" with a link to its page. Off = shown in the part after it, without a page.', array( 'ui' => 1, 'default_value' => 1 ) ),
		'rls_d_pos'        => array( 'Picture: part to show', 'text', $pos . ' The picture is the Featured image, the text is the Excerpt, and the order is the Order number.' ),
		'rls_d_hours'      => array( 'Opening hours', 'text', 'Example: 06:00 – 24:00. Also told to Google. Empty = not shown.' ),
		'rls_d_lbtn'       => array( 'Link: text', 'text', 'Empty = "Explore" and the name.' ),
		'rls_d_lurl'       => array( 'Link: where to', 'text', 'Only without a page of its own. ' . $link ),
		'rls_d_llook'      => array( 'Link: look', 'select', 'Only without a page of its own.', array( 'default_value' => 'link' ) + $look ),
		'=2'               => 'Top of its page',
		'rls_d_hero'       => array( 'Opening picture', 'image', 'Empty = the Featured image.' ),
		'rls_d_hero_pos'   => array( 'Opening picture: part to show', 'text', $pos ),
		'rls_d_res'        => array( 'Reservation button', 'text', 'Opens the reservation panel. Empty = Reserve a Table.' ),
		'rls_d_look'       => array( 'Reservation button: look', 'select', '', $look ),
		'rls_d_menu'       => array( 'Menu file', 'file', 'PDF or picture. Opens from View Menu. Without a file, View Menu goes to the menu part below, or says that the menu is in preparation.', array( 'return_format' => 'id' ) ),
		'rls_d_bar'        => array( 'Short name', 'text', 'In the bar at the bottom on phones. Empty = the name.' ),
		'rls_d_label'      => array( 'Introduction: small heading', 'text', '' ),
		'rls_d_title'      => array( 'Introduction: heading', 'textarea', $em, array( 'rows' => 2 ) ),
		'rls_d_text'       => array( 'Introduction: text', 'textarea', '', array( 'rows' => 6 ) ),
		'=3'               => 'Essential information',
		'rls_d_facts'      => array( 'Facts', 'textarea', 'One per line: name | value | small print. The small print is optional. Example: Breakfast | 06:00 – 10:00 | International breakfast buffet. A phone number becomes a link.', array( 'rows' => 8 ) ),
		'rls_d_fimg'       => array( 'Picture', 'image', '' ),
		'rls_d_fpos'       => array( 'Picture: part to show', 'text', $pos ),
		'=4'               => 'At the table',
		'rls_d_mlabel'     => array( 'Small heading', 'text', '' ),
		'rls_d_mtitle'     => array( 'Heading', 'textarea', $em, array( 'rows' => 2 ) ),
		'rls_d_cards'      => array(
			'Cards',
			'repeater',
			'Drag to sort.',
			array(
				'layout'       => 'block',
				'button_label' => 'Add card',
				'collapsed'    => 'field_rls_d_c_title',
				'sub'          => array(
					'title' => array( 'Name', 'text', '' ),
					'img'   => array( 'Picture', 'image', '' ),
					'pos'   => array( 'Picture: part to show', 'text', $pos ),
					'text'  => array( 'Text', 'textarea', '', array( 'rows' => 3 ) ),
					'btn'   => array( 'Link: text', 'text', 'Optional.' ),
					'url'   => array( 'Link: where to', 'text', $link ),
				),
			),
		),
		'=5'               => 'Menu part',
		'rls_d_menu_title' => array( 'Heading', 'textarea', 'Empty = this part is not shown. ' . $em, array( 'rows' => 2 ) ),
		'rls_d_menu_text'  => array( 'Text', 'textarea', '', array( 'rows' => 4 ) ),
		'=6'               => 'Its story',
		'rls_d_slabel'     => array( 'Small heading', 'text', '' ),
		'rls_d_stitle'     => array( 'Heading', 'textarea', $em, array( 'rows' => 2 ) ),
		'rls_d_stext'      => array( 'Text', 'textarea', '', array( 'rows' => 6 ) ),
		'rls_d_simg'       => array( 'Large picture', 'image', '' ),
		'rls_d_spos'       => array( 'Large picture: part to show', 'text', $pos ),
		'rls_d_scap'       => array( 'Large picture: caption', 'text', '' ),
		'rls_d_simg2'      => array( 'Small picture', 'image', 'Optional.' ),
		'rls_d_spos2'      => array( 'Small picture: part to show', 'text', $pos ),
		'rls_d_scap2'      => array( 'Small picture: caption', 'text', '' ),
		'rls_d_snat'       => array( 'Small picture: show all of it', 'true_false', 'On = keeps its own shape. Off = cut to 4:5.', array( 'ui' => 1 ) ),
		'=7'               => 'Wide picture',
		'rls_d_eimg'       => array( 'Picture', 'image', '' ),
		'rls_d_epos'       => array( 'Picture: part to show', 'text', $pos ),
		'rls_d_etitle'     => array( 'Heading', 'textarea', $em, array( 'rows' => 2 ) ),
		'rls_d_etext'      => array( 'Text', 'textarea', '', array( 'rows' => 5 ) ),
		'rls_d_ebtn'       => array( 'Reservation button', 'text', 'Empty = the same as at the top.' ),
		'=8'               => 'On the other restaurants\' pages',
		'rls_d_clabel'     => array( 'Small heading', 'text', 'Example: Brazilian Churrascaria' ),
		'rls_d_cline'      => array( 'One line', 'text', '' ),
		'rls_d_cimg'       => array( 'Picture', 'image', 'Empty = the Featured image.' ),
		'rls_d_cpos'       => array( 'Picture: part to show', 'text', $pos ),
	);
}
add_action(
	'acf/include_fields',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$one = function ( $n, $f, $key ) {
			$x = ( isset( $f[3] ) ? $f[3] : array() ) + ( 'image' === $f[1] ? array( 'return_format' => 'id', 'preview_size' => 'medium' ) : array() );
			unset( $x['sub'] );
			return array( 'key' => $key, 'name' => $n, 'label' => $f[0], 'type' => $f[1], 'instructions' => esc_html( $f[2] ) ) + $x;
		};
		$own = array( array( array( 'field' => 'field_rls_d_page', 'operator' => '==', 'value' => '1' ) ) );
		$out = array();
		foreach ( rls_dn_fields() as $n => $f ) {
			if ( '=' === $n[0] ) {
				$out[] = array( 'key' => 'field_rls_dtab' . substr( $n, 1 ), 'label' => $f, 'name' => '', 'type' => 'tab' ) + ( '=1' === $n ? array() : array( 'conditional_logic' => $own ) );
				continue;
			}
			$x = $one( $n, $f, 'field_' . $n );
			if ( in_array( $n, array( 'rls_d_lurl', 'rls_d_llook' ), true ) ) {
				$x['conditional_logic'] = array( array( array( 'field' => 'field_rls_d_page', 'operator' => '!=', 'value' => '1' ) ) );
			}
			foreach ( isset( $f[3]['sub'] ) ? $f[3]['sub'] : array() as $k => $s ) {
				$x['sub_fields'][] = $one( $k, $s, 'field_rls_d_c_' . $k );
			}
			$out[] = $x;
		}
		acf_add_local_field_group( array( 'key' => 'group_rls_dn', 'title' => 'Dining (RatiLanna)', 'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => RLS_DN ) ) ), 'fields' => $out, 'menu_order' => -5 ) );
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && RLS_DN === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
		}
	}
);

/* Reading ------------------------------------------------------------------ */
/** Places to eat, in order. $page: true = with a page of their own, false = without. */
function rls_dn_posts( $page = null ) {
	static $all = null;
	if ( null === $all ) {
		$all = get_posts( array( 'post_type' => RLS_DN, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ), 'suppress_filters' => false ) );
	}
	return null === $page ? $all : array_values( array_filter( $all, function ( $p ) use ( $page ) {
		return rls_dn_own( $p->ID ) === $page;
	} ) );
}
function rls_dn_own( $id ) {
	return '0' !== rls_rv( $id, 'rls_d_page' );
}
function rls_dn_id() {
	$id = (int) get_the_ID();
	if ( RLS_DN === get_post_type( $id ) ) {
		return $id;
	}
	$a = rls_dn_posts( true );
	return $a ? (int) $a[0]->ID : 0;
}
/** The cards, from ACF's repeater. */
function rls_dn_cards( $id ) {
	$o = array();
	for ( $i = 0, $n = (int) rls_rv( $id, 'rls_d_cards' ); $i < $n; $i++ ) {
		$r = array();
		foreach ( array( 'title', 'img', 'pos', 'text', 'btn', 'url' ) as $k ) {
			$r[ $k ] = rls_rv( $id, "rls_d_cards_{$i}_$k" );
		}
		$o[] = $r;
	}
	return $o;
}
function rls_dn_flow( $dx, $style ) {
	return '<div class="flow" data-flow data-dx="' . $dx . '" data-dy="32" data-rot="8" data-span=".5" style="' . $style . '" aria-hidden="true">' . rls_tpl( '_flow-dn' ) . '</div>';
}
/** A link or button; "#table" opens the reservation panel. */
function rls_dn_link( $text, $url, $look, $blank = false ) {
	return $text ? '<a class="' . $look . '" ' . rls_href( $url, $text, $blank ) . '>' . esc_html( $text ) . '</a>' : '';
}
function rls_dn_reserve( $id, $text = '' ) {
	$text = $text ? $text : rls_rv( $id, 'rls_d_res' );
	return rls_dn_link( $text ? $text : 'Reserve a Table', '#table=' . rls_plain( get_the_title( $id ) ), 'link' === rls_rv( $id, 'rls_d_look' ) ? 'tl' : 'btn solid' );
}
function rls_dn_menu( $id, $text ) {
	$file = wp_get_attachment_url( (int) rls_rv( $id, 'rls_d_menu' ) );
	if ( ! $text ) {
		return '';
	}
	if ( $file ) {
		return rls_dn_link( $text, $file, 'tl', true );
	}
	return '<a class="tl" ' . ( rls_rv( $id, 'rls_d_menu_title' ) ? 'href="#menu-' . esc_attr( get_post_field( 'post_name', $id ) ) . '"' : 'href="#" data-pending="Menu"' ) . '>' . esc_html( $text ) . '</a>';
}
function rls_dn_hours( $id, $label ) {
	$h = rls_rv( $id, 'rls_d_hours' );
	return $h ? '<p class="hrs"><span class="label">' . esc_html( $label ) . '</span>' . esc_html( $h ) . '</p>' : '';
}
function rls_dn_mark() {
	return '<svg class="mark" aria-hidden="true"><use href="#mark-a"/></svg>';
}

/* What each widget prints ---------------------------------------------------- */
function rls_dn_tokens( $n, $s ) {
	$t   = function ( $k ) use ( $s ) {
		return isset( $s[ $k ] ) && is_string( $s[ $k ] ) ? $s[ $k ] : '';
	};
	$row = function ( $r, $k ) {
		return isset( $r[ $k ] ) && is_string( $r[ $k ] ) ? trim( $r[ $k ] ) : '';
	};
	$rows = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
	$pic  = function ( $r, $o ) {
		$id = ! empty( $r['img']['id'] ) ? (int) $r['img']['id'] : 0;
		$st = isset( $r['img_style'] ) ? trim( preg_replace( '/^\s*object-position\s*:/', '', (string) $r['img_style'] ), " ;" ) : '';
		if ( $id ) {
			return rls_pic( $id, $o + array( 'pos' => $st ) );
		}
		return empty( $r['img']['url'] ) ? '' : '<img src="' . esc_url( $r['img']['url'] ) . '" alt="" loading="lazy">';
	};
	if ( 'dntab' === $n ) {
		$h = '';
		foreach ( array_chunk( rls_dn_posts( true ), 3 ) as $set ) {
			$h .= '<div class="outs">';
			foreach ( $set as $i => $p ) {
				$u    = esc_url( get_permalink( $p ) );
				$name = esc_html( rls_plain( $p->post_title ) );
				$b    = rls_rv( $p->ID, 'rls_d_lbtn' );
				$h   .= '<article class="o ' . array( 'mira', 'rio', 'malin' )[ $i ] . '" id="' . esc_attr( $p->post_name ) . '"><a class="pic" href="' . $u . '" tabindex="-1" aria-hidden="true"><div class="mask">' . rls_pic( (int) get_post_thumbnail_id( $p ), array( 'alt' => '', 'pos' => rls_rv( $p->ID, 'rls_d_pos' ), 'sizes' => '(max-width:900px) 100vw, 50vw' ) ) . '</div></a><h3><a href="' . $u . '">' . $name . '</a></h3><p>' . esc_html( rls_plain( $p->post_excerpt ) ) . '</p>' . rls_dn_hours( $p->ID, $t( 'hours' ) ) . '<a class="tl" href="' . $u . '">' . ( $b ? esc_html( $b ) : 'Explore ' . $name ) . '</a></article>';
			}
			$h .= '</div>';
		}
		return array( '{{_outs}}' => $h );
	}
	if ( 'dnduo' === $n ) {
		$h   = '';
		$img = '';
		foreach ( rls_dn_posts( false ) as $p ) {
			if ( ! $img && has_post_thumbnail( $p ) ) {
				$img = '<div class="mask pb">' . rls_pic( (int) get_post_thumbnail_id( $p ), array( 'pos' => rls_rv( $p->ID, 'rls_d_pos' ), 'sizes' => '(max-width:900px) 100vw, 58vw' ) ) . '</div>';
			}
			$h .= '<article id="' . esc_attr( $p->post_name ) . '"><h3>' . esc_html( rls_plain( $p->post_title ) ) . '</h3><p>' . esc_html( rls_plain( $p->post_excerpt ) ) . '</p>' . rls_dn_hours( $p->ID, $t( 'hours' ) ) . rls_dn_link( rls_rv( $p->ID, 'rls_d_lbtn' ), rls_rv( $p->ID, 'rls_d_lurl' ), 'btn' === rls_rv( $p->ID, 'rls_d_llook' ) ? 'btn ghost' : 'tl' ) . '</article>';
		}
		return array( '{{_duo}}' => $img . $h );
	}
	if ( 'dnbey' === $n ) {
		$h = '';
		foreach ( $rows as $r ) {
			$to   = isset( $r['line_url']['url'] ) ? $r['line_url']['url'] : '';
			$line = $row( $r, 'line' );
			$h   .= '<article class="e"><div class="mask">' . $pic( $r, array( 'sizes' => '(max-width:900px) 78vw, 25vw' ) ) . '</div><h3>' . wp_kses_post( $row( $r, 'title' ) ) . '</h3>' . ( $line ? '<p class="m">' . ( $to && '#' !== $to ? '<a ' . rls_href( $to, $line ) . '>' . esc_html( $line ) . '</a>' : esc_html( $line ) ) . '</p>' : '' ) . '<p class="d">' . wp_kses_post( $row( $r, 'text' ) ) . '</p>' . ( $row( $r, 'note' ) ? '<p class="g">' . wp_kses_post( $row( $r, 'note' ) ) . '</p>' : '' ) . rls_dn_link( rls_plain( $row( $r, 'btn' ) ), isset( $r['btn_url']['url'] ) ? $r['btn_url']['url'] : '#', 'btn' === $row( $r, 'look' ) ? 'btn solid' : 'tl' ) . '</article>';
		}
		return array( '{{_cards}}' => $h );
	}
	if ( 'dnsea' === $n ) {
		$h = '';
		$d = '';
		foreach ( $rows as $i => $r ) {
			$r['img_style'] = '';
			$p  = $row( $r, 'pos' );
			$m  = $row( $r, 'posm' );
			$ok = '/^[\d.]+% [\d.]+%$/';
			$st = '--p:' . ( preg_match( $ok, $p ) ? $p : '50% 50%' ) . ';--m:' . ( preg_match( $ok, $m ) ? $m : ( preg_match( $ok, $p ) ? $p : '50% 50%' ) );
			$h .= str_replace( '<img ', '<img ' . ( $i ? 'aria-hidden="true" ' : 'class="on" ' ) . 'style="' . $st . '" ', $pic( $r, array() ) );
			$d .= '<button type="button" data-to="' . $i . '" aria-label="' . esc_attr( rls_plain( $row( $r, 'title' ) ) ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '></button>';
		}
		return array( '{{_pics}}' => $h, '{{_dots}}' => count( $rows ) > 1 ? $d : '' );
	}
	if ( 0 !== strpos( $n, 'dd' ) ) {
		return array();
	}

	$id = rls_dn_id();
	if ( ! $id ) {
		return array( '{{_all}}' => '', '{{_cards}}' => '' );
	}
	$v    = function ( $k ) use ( $id ) {
		return rls_rv( $id, 'rls_d_' . $k );
	};
	$x    = function ( $k ) use ( $v ) { // text with slanted words and line breaks
		return wp_kses( $v( $k ), array( 'em' => array(), 'i' => array(), 'strong' => array(), 'b' => array(), 'br' => array( 'class' => true ), 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) );
	};
	$img  = function ( $k, $pos, $o = array() ) use ( $v ) {
		return rls_pic( (int) $v( $k ), $o + array( 'pos' => $v( $pos ) ) );
	};
	$name = esc_html( rls_plain( get_the_title( $id ) ) );
	$all  = '';
	if ( 'ddhero' === $n ) {
		$h   = (int) $v( 'hero' );
		$to  = isset( $s['back_url']['url'] ) ? $s['back_url']['url'] : '';
		$to  = $to && '#' !== $to ? $to : (string) get_post_type_archive_link( RLS_DN );
		$all = '<section class="hero mh" aria-labelledby="page-h">' . rls_pic( $h ? $h : (int) get_post_thumbnail_id( $id ), array( 'pos' => $h ? $v( 'hero_pos' ) : $v( 'pos' ), 'eager' => 1 ) ) . '<div class="copy"><div class="wrap">' . ( $t( 'back' ) ? '<p class="label"><a ' . rls_href( $to ) . '>' . esc_html( $t( 'back' ) ) . '</a></p>' : '' ) . '<h1 id="page-h">' . $name . '</h1><div class="ctas">' . rls_dn_reserve( $id ) . rls_dn_menu( $id, $t( 'menu' ) ) . '</div></div></div></section>';
	} elseif ( 'ddintro' === $n && $v( 'text' ) ) {
		$all = '<section class="mi">' . rls_dn_flow( -260, 'width:min(520px,42vw);left:max(-11vw,-170px);top:90px' ) . rls_dn_flow( 240, 'width:min(440px,34vw);right:max(-10vw,-150px);bottom:-40px' ) . '<div class="wrap">' . ( $v( 'label' ) ? '<div class="rv"><p class="label fl">' . rls_dn_mark() . esc_html( $v( 'label' ) ) . '</p></div>' : '' ) . '<h2 class="display rv">' . ( $v( 'title' ) ? $x( 'title' ) : $name ) . '</h2><svg class="dv rv" viewBox="0 0 220 12" aria-hidden="true"><use href="#div-a"/></svg><p class="sub rv d1">' . $x( 'text' ) . '</p></div></section>';
	} elseif ( 'ddfacts' === $n && $v( 'facts' ) ) {
		$dl = '';
		foreach ( rls_lines( $v( 'facts' ) ) as $l ) {
			$p   = array_map( 'trim', explode( '|', $l, 3 ) ) + array( '', '', '' );
			$val = esc_html( $p[1] );
			if ( preg_match( '/^\+?[\d ()\-]{8,}$/', $p[1] ) ) {
				$val = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $p[1] ) ) . '">' . $val . '</a>';
			}
			$dl .= '<div><dt>' . esc_html( $p[0] ) . '</dt><dd>' . $val . ( $p[2] ? '<small>' . esc_html( $p[2] ) . '</small>' : '' ) . '</dd></div>';
		}
		$all = '<section class="mf" id="details"><div class="wrap g12"><div class="tx rv"><h2 class="label ei">' . esc_html( $t( 'title' ) ) . '</h2><dl>' . $dl . '</dl><div class="ctas">' . rls_dn_reserve( $id ) . rls_dn_menu( $id, $t( 'menu' ) ) . '</div></div><div class="mask">' . $img( 'fimg', 'fpos', array( 'sizes' => '(max-width:900px) 100vw, 50vw' ) ) . '</div></div></section>';
	} elseif ( 'ddcards' === $n && rls_dn_cards( $id ) ) {
		$c = '';
		foreach ( rls_dn_cards( $id ) as $r ) {
			$c .= '<article class="c"><div class="mask">' . rls_pic( (int) $r['img'], array( 'pos' => $r['pos'], 'sizes' => '(max-width:900px) 74vw, 30vw' ) ) . '</div><h3>' . esc_html( $r['title'] ) . '</h3><p>' . esc_html( $r['text'] ) . '</p>' . rls_dn_link( $r['btn'], $r['url'], 'tl' ) . '</article>';
		}
		$ch  = '<button type="button" class="chev" data-%s aria-label="%s photograph"><svg aria-hidden="true"><use href="#%s"/></svg></button>';
		$all = '<section class="mc"><div class="wrap"><div class="mhd rv">' . ( $v( 'mlabel' ) ? '<p class="label">' . esc_html( $v( 'mlabel' ) ) . '</p>' : '' ) . '<h2 class="display">' . $x( 'mtitle' ) . '</h2></div></div><div class="car" data-car><div class="ctr" tabindex="0" role="group" aria-label="' . $name . ', in pictures">' . $c . '</div><div class="wrap cbar"><div class="pr" aria-hidden="true"><i></i></div>' . sprintf( $ch, 'cprev', 'Previous', 'go-prev' ) . sprintf( $ch, 'cnext', 'Next', 'go-next' ) . '</div></div></section>';
	} elseif ( 'ddmenu' === $n && $v( 'menu_title' ) ) {
		$all = '<section class="mt" id="menu-' . esc_attr( get_post_field( 'post_name', $id ) ) . '" aria-labelledby="mt-h"><div class="wrap rv"><h2 class="display" id="mt-h">' . $x( 'menu_title' ) . '</h2><p class="sub' . ( strpos( $v( 'menu_text' ), 'class="lc"' ) ? ' lcs' : '' ) . '">' . $x( 'menu_text' ) . '</p></div></section>';
	} elseif ( 'ddstory' === $n && $v( 'stext' ) ) {
		$small = $img( 'simg2', 'spos2', array( 'sizes' => '(max-width:900px) 66vw, 25vw' ) );
		$sz    = $small && '1' === $v( 'snat' ) ? wp_get_attachment_image_src( (int) $v( 'simg2' ), 'full' ) : false;
		$all   = '<section class="ms' . ( $small ? '' : ' solo' ) . '">' . rls_dn_flow( 200, 'width:min(440px,32vw);right:max(-12vw,-180px);top:-40px' ) . '<div class="wrap g12"><div class="mask">' . $img( 'simg', 'spos', array( 'sizes' => '(max-width:900px) 88vw, 50vw' ) ) . '</div>' . ( $v( 'scap' ) ? '<p class="pcap">' . esc_html( $v( 'scap' ) ) . '</p>' : '' )
			. '<div class="tx rv">' . ( $v( 'slabel' ) ? '<p class="label">' . esc_html( $v( 'slabel' ) ) . '</p>' : '' ) . '<h2 class="display">' . $x( 'stitle' ) . '</h2><p class="sub">' . $x( 'stext' ) . '</p></div>'
			. ( $small ? '<div class="mask sm"' . ( $sz ? ' style="aspect-ratio:' . (int) $sz[1] . '/' . (int) $sz[2] . ';width:91.8%"' : '' ) . '>' . $small . '</div>' . ( $v( 'scap2' ) ? '<p class="pcap s">' . esc_html( $v( 'scap2' ) ) . '</p>' : '' ) : '' ) . '</div></section>';
	} elseif ( 'ddeve' === $n && $v( 'eimg' ) ) {
		$all = '<section class="mr6"><div class="mask">' . $img( 'eimg', 'epos' ) . '</div><div class="wrap g12 rv"><h2 class="display">' . $x( 'etitle' ) . '</h2><div><p class="sub">' . $x( 'etext' ) . '</p>' . rls_dn_reserve( $id, $v( 'ebtn' ) ) . '</div></div></section>';
	} elseif ( 'ddalso' === $n ) {
		$c = '';
		foreach ( rls_dn_posts( true ) as $p ) {
			if ( (int) $p->ID === $id ) {
				continue;
			}
			$u  = esc_url( get_permalink( $p ) );
			$nm = esc_html( rls_plain( $p->post_title ) );
			$i  = (int) rls_rv( $p->ID, 'rls_d_cimg' );
			$l  = rls_rv( $p->ID, 'rls_d_clabel' );
			$m  = rls_rv( $p->ID, 'rls_d_cline' );
			$c .= '<article class="r"><a class="pic" href="' . $u . '" tabindex="-1" aria-hidden="true"><div class="mask">' . rls_pic( $i ? $i : (int) get_post_thumbnail_id( $p ), array( 'alt' => '', 'pos' => rls_rv( $p->ID, $i ? 'rls_d_cpos' : 'rls_d_pos' ), 'sizes' => '(max-width:900px) 100vw, 50vw' ) ) . '</div></a>' . ( $l ? '<p class="label">' . esc_html( $l ) . '</p>' : '' ) . '<h3><a href="' . $u . '">' . $nm . '</a></h3>' . ( $m ? '<p class="m">' . esc_html( $m ) . '</p>' : '' ) . '<a class="tl" href="' . $u . '">Explore ' . $nm . '</a></article>';
		}
		return array( '{{_cards}}' => $c );
	}
	return array( '{{_all}}' => $all );
}
/** The bar at the bottom on phones: on these pages it reserves a table. */
function rls_dn_bar() {
	if ( is_post_type_archive( RLS_DN ) ) {
		return '<span>Dining at RatiLanna</span><a class="btn solid" href="#table" data-table="">Reserve</a>';
	}
	if ( ! is_singular( RLS_DN ) ) {
		return '';
	}
	$id = get_queried_object_id();
	$n  = rls_rv( $id, 'rls_d_bar' );
	return '<span>' . esc_html( $n ? $n : rls_plain( get_the_title( $id ) ) ) . '</span>' . rls_dn_link( 'link' === rls_rv( $id, 'rls_d_look' ) ? 'Enquire' : 'Reserve', '#table=' . rls_plain( get_the_title( $id ) ), 'btn solid' );
}

/* A place without a page: its address opens it on the Dining page ------------------------- */
add_action(
	'template_redirect',
	function () {
		if ( is_singular( RLS_DN ) && ! rls_dn_own( get_queried_object_id() ) && ! is_preview() && ! isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$u = get_post_type_archive_link( RLS_DN );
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
		return 'post' === $type && isset( $o->post_type, $o->ID ) && RLS_DN === $o->post_type && ! rls_dn_own( $o->ID ) ? false : $url;
	},
	10,
	3
);

/* For search engines ----------------------------------------------------------------------- */
function rls_dn_node( $p ) {
	$id   = $p->ID;
	$name = rls_plain( $p->post_title );
	$own  = rls_dn_own( $id );
	$url  = $own ? get_permalink( $p ) : get_post_type_archive_link( RLS_DN ) . '#' . $p->post_name;
	$org  = home_url( '/' ) . '#organization';
	$n    = array( '@type' => false !== stripos( $name, 'restaurant' ) ? 'Restaurant' : 'FoodEstablishment', '@id' => $own ? $url . '#restaurant' : $url, 'name' => $name, 'url' => $url, 'description' => rls_plain( $p->post_excerpt ), 'containedInPlace' => array( '@id' => $org ) );
	$img  = array_values( array_unique( array_filter( array( get_the_post_thumbnail_url( $p, 'full' ), wp_get_attachment_url( (int) rls_rv( $id, 'rls_d_hero' ) ), wp_get_attachment_url( (int) rls_rv( $id, 'rls_d_fimg' ) ) ) ) ) );
	if ( $img ) {
		$n['image'] = $img;
	}
	foreach ( rls_lines( rls_rv( $id, 'rls_d_facts' ) ) as $l ) {
		$f = array_map( 'trim', explode( '|', $l ) ) + array( '', '' );
		if ( 'cuisine' === strtolower( $f[0] ) ) {
			$n['servesCuisine'] = $f[1];
		} elseif ( preg_match( '/^\+?[\d ()\-]{8,}$/', $f[1] ) ) {
			$n['telephone'] = $f[1];
		}
	}
	if ( preg_match( '/(\d{1,2}:\d\d)\s*[–—-]\s*(\d{1,2}:\d\d)/u', rls_rv( $id, 'rls_d_hours' ), $h ) ) {
		$n['openingHoursSpecification'] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ), 'opens' => $h[1], 'closes' => '24:00' === $h[2] ? '23:59' : $h[2] );
	}
	$menu = wp_get_attachment_url( (int) rls_rv( $id, 'rls_d_menu' ) );
	if ( $menu ) {
		$n['hasMenu'] = $menu;
	}
	if ( $own ) {
		$n['acceptsReservations'] = true;
	}
	$hotel = is_callable( array( 'WPPHI_Schema', 'hotel_node' ) ) ? WPPHI_Schema::hotel_node() : array();
	if ( ! empty( $hotel['address'] ) ) {
		$n['address'] = $hotel['address'];
	}
	return $n;
}
add_action(
	'wp_footer',
	function () {
		$out = array();
		if ( is_singular( RLS_DN ) ) {
			$out[] = rls_dn_node( get_queried_object() );
		} elseif ( is_post_type_archive( RLS_DN ) ) {
			$it = array();
			foreach ( rls_dn_posts() as $p ) {
				if ( rls_dn_own( $p->ID ) || rls_rv( $p->ID, 'rls_d_hours' ) ) { // room service is not a place
					$it[] = array( '@type' => 'ListItem', 'position' => count( $it ) + 1, 'item' => rls_dn_node( $p ) );
				}
			}
			if ( $it ) {
				$out[] = array( '@type' => 'ItemList', '@id' => get_post_type_archive_link( RLS_DN ) . '#list', 'name' => 'Restaurants and bars at RatiLanna', 'numberOfItems' => count( $it ), 'itemListElement' => $it );
			}
		}
		if ( $out ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $out ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	5
);

/* Setup, step "dining" ------------------------------------------------------ */
/** Posts of the design. What is already there stays as it is. */
function rls_dn_fill( $d ) {
	$ids = (array) get_option( 'rls_dn_ids', array() );
	$fd  = rls_dn_fields();
	$sub = $fd['rls_d_cards'][3]['sub'];
	$n   = 0;
	$put = function ( $id, $k, $key, $v ) {
		update_post_meta( $id, $k, wp_slash( $v ) );
		update_post_meta( $id, '_' . $k, 'field_' . $key );
	};
	foreach ( $d['posts'] as $i => $p ) {
		if ( ! empty( $ids[ $p['slug'] ] ) && get_post( $ids[ $p['slug'] ] ) ) {
			continue;
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => RLS_DN, 'post_status' => 'publish', 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_excerpt' => $p['excerpt'], 'menu_order' => $i + 1 ) ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$ids[ $p['slug'] ] = $id;
		update_option( 'rls_dn_ids', $ids, false );
		$th = $p['img'] ? rls_media( $p['img'] )['id'] : 0;
		if ( $th ) {
			set_post_thumbnail( $id, $th );
		}
		foreach ( $p['f'] as $k => $v ) {
			if ( 'rls_d_cards' === $k ) {
				foreach ( $v as $x => $r ) {
					foreach ( $r as $s => $y ) {
						$put( $id, "rls_d_cards_{$x}_$s", 'rls_d_c_' . $s, 'image' === $sub[ $s ][1] ? (string) rls_media( $y )['id'] : $y );
					}
				}
				$put( $id, $k, $k, (string) count( $v ) );
			} elseif ( isset( $fd[ $k ] ) && '' !== $v ) {
				$put( $id, $k, $k, 'image' === $fd[ $k ][1] ? (string) rls_media( $v )['id'] : $v );
			}
		}
		if ( $p['seo'][0] ) {
			update_post_meta( $id, 'rank_math_title', wp_slash( $p['seo'][0] ) );
			update_post_meta( $id, 'rank_math_description', wp_slash( $p['seo'][1] ) );
		}
		++$n;
	}
	return $n;
}
function rls_dn_setup() {
	if ( ! post_type_exists( RLS_DN ) || ! did_action( 'elementor/loaded' ) ) {
		return new WP_Error( 'rls_type', 'The post type Dining or Elementor is missing.', array( 'status' => 500 ) );
	}
	$d = rls_json( 'seed/dining.json' );
	$m = rls_repo_media( $d['files'] );
	if ( is_wp_error( $m ) || $m['done'] < $m['total'] ) {
		return $m;
	}
	$f = rls_dn_fill( $d );
	if ( is_wp_error( $f ) ) {
		return $f;
	}
	$out  = $m + array( 'posts' => $f );
	$home = home_url( '/' );
	$url  = (string) get_post_type_archive_link( RLS_DN );
	$xp   = (string) get_post_type_archive_link( RLS_XP );
	$post = (array) get_option( 'rls_dn_ids', array() );
	$to   = function ( $slug ) use ( $post, $url ) {
		return ! empty( $post[ $slug ] ) ? (string) get_permalink( $post[ $slug ] ) : $url;
	};
	$ids  = (array) get_option( 'rls_ids', array() );
	$has  = function ( $k ) use ( $ids ) {
		return ! empty( $ids[ $k ] ) && 'publish' === get_post_status( $ids[ $k ] );
	};
	$sec  = function ( $k, $title, $links = array(), $id = '' ) {
		$w = rls_sec( $k );
		foreach ( $links as $n => $u ) {
			$w['settings'][ $n . '_url' ] = array( 'url' => $u, 'is_external' => '', 'nofollow' => '' );
		}
		return rls_con( 'c-' . $k, '', array( $w ), $id, false, $title );
	};
	if ( ! $has( 'dining' ) ) {
		$bey = $sec( 'dnbey', 'Beyond the table', array( 'btn' => $xp ) );
		foreach ( $bey['elements'][0]['settings']['items'] as &$r ) {
			$r['line_url'] = array( 'url' => 'Malin Pavilion' === $r['line'] ? $to( 'malin-pavilion' ) : ( 'Mira Restaurant' === $r['line'] ? $to( 'mira-restaurant' ) : '' ), 'is_external' => '', 'nofollow' => '' );
		}
		unset( $r );
		$r = rls_template( 'dining', 'archive', 'RatiLanna Dining', array(
			$sec( 'dnhero', 'Opening picture', array(), 'top' ),
			$sec( 'dness', 'Introduction' ),
			$sec( 'dnland', 'The ingredients' ),
			$sec( 'dntab', 'Restaurants (posts)' ),
			$sec( 'dnduo', 'Places without a page (posts)' ),
			$bey,
			$sec( 'dnsea', 'Seasons', array( 'btn' => $home . '#offers' ) ),
			$sec( 'dnrom', 'Evening Romance', array( 'link' => $xp . '#at-ratilanna' ) ),
			$sec( 'dnfaq', 'Questions' ),
		), array( 'include', 'archive', RLS_DN . '_archive' ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out['archive'] = $r;
	}
	if ( ! $has( 'restaurant' ) ) {
		$r = rls_template( 'restaurant', 'single-post', 'RatiLanna Restaurant', array(
			$sec( 'ddhero', 'Opening picture', array( 'back' => $url ), 'top' ),
			$sec( 'ddintro', 'Introduction' ),
			$sec( 'ddfacts', 'Essential information' ),
			$sec( 'ddcards', 'At the table' ),
			$sec( 'ddmenu', 'The menu' ),
			$sec( 'ddstory', 'Its story' ),
			$sec( 'ddeve', 'Wide picture' ),
			$sec( 'ddalso', 'More tables', array( 'btn' => $url ) ),
		), array( 'include', 'singular', RLS_DN ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out['single'] = $r;
	}
	$p = rls_dn_panel();
	if ( is_wp_error( $p ) ) {
		return $p;
	}
	$out['panel'] = $p;
	$out['links'] = rls_dn_links( $url, $to );
	$t            = get_option( 'rank-math-options-titles' );
	if ( is_array( $t ) && empty( $t['rls_dn'] ) ) {
		$t[ 'pt_' . RLS_DN . '_archive_title' ]       = $d['archive']['t'];
		$t[ 'pt_' . RLS_DN . '_archive_description' ] = $d['archive']['d'];
		$t['rls_dn']                                  = 1;
		update_option( 'rank-math-options-titles', $t );
	}
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return $out;
}
/** The reservation panel goes into the footer, after the Book Now panel; nothing else there changes. */
function rls_dn_panel() {
	$ids = (array) get_option( 'rls_ids', array() );
	$id  = ! empty( $ids['footer'] ) ? (int) $ids['footer'] : 0;
	$raw = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
	$d   = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! $d ) {
		return new WP_Error( 'rls_footer', 'The RatiLanna footer was not found.', array( 'status' => 500 ) );
	}
	if ( false !== strpos( wp_json_encode( $d ), 'rl-tbform' ) ) {
		return false;
	}
	$put = function ( &$list ) use ( &$put ) {
		foreach ( $list as &$e ) {
			if ( isset( $e['widgetType'] ) && 'rls-members' === $e['widgetType'] ) {
				$list[] = rls_sec( 'table' );
				$list[] = rls_dn_form();
				return true;
			}
			if ( ! empty( $e['elements'] ) && $put( $e['elements'] ) ) {
				return true;
			}
		}
		return false;
	};
	if ( ! $put( $d ) ) {
		return new WP_Error( 'rls_footer', 'The Member Privileges panel is not in the footer.', array( 'status' => 500 ) );
	}
	$r = rls_save_doc( $id, $d );
	return is_wp_error( $r ) ? $r : true;
}
function rls_dn_form() {
	$f = function ( $id, $type, $label, $req, $more = array() ) {
		return array( '_id' => rls_id( 'tb' . $id ), 'custom_id' => $id, 'field_type' => $type, 'field_label' => $label, 'placeholder' => '', 'required' => $req ? 'true' : '', 'width' => '100', 'width_mobile' => '100' ) + $more;
	};
	$half = array( 'width' => '50', 'width_mobile' => '50' );
	$x    = function ( $a, $b ) {
		return $b + $a;
	};
	return rls_wid(
		'tb-form',
		'form',
		array(
			'form_name'       => 'Table reservation',
			'form_fields'     => array(
				$f( 'place', 'select', 'Table or Experience', true, array( 'field_options' => "Mira Restaurant\nRio Restaurant & Wine Bar\nMalin Pavilion\nEvening Romance\nAfternoon Tea\nNorthern Thai Cooking Class\nDinner by the River\nIn-Room Dining" ) ),
				$x( $f( 'day', 'date', 'Preferred Date', true, array( 'use_native_date' => 'yes' ) ), $half ),
				$x( $f( 'time', 'time', 'Preferred Time', true, array( 'use_native_time' => 'yes', 'field_value' => '18:00' ) ), $half ),
				$f( 'party', 'select', 'Number of Guests', true, array( 'field_options' => "1 guest\n2 guests\n3 guests\n4 guests\n5 guests\n6 or more", 'field_value' => '2 guests' ) ),
				$f( 'guest', 'text', 'Your Name', true ),
				$x( $f( 'mail', 'email', 'Email Address', true ), $half ),
				$x( $f( 'phone', 'tel', 'Phone Number', true ), $half ),
				$f( 'wish', 'textarea', 'Seating, dietary or other requests', false, array( 'rows' => 2 ) ),
				$f( 'consent', 'acceptance', 'Privacy consent', true, array( 'acceptance_text' => 'I agree to RatiLanna using these details to arrange my reservation.' ) ),
			),
			'show_labels'     => 'true',
			'button_text'     => 'Request Reservation',
			'button_width'    => '100',
			'submit_actions'  => array( 'save-to-database' ), // e-mail to the hotel is added once its address is confirmed
			'success_message' => 'Thank you. We have received your request. It is confirmed once our dining team replies to you.',
			'custom_messages' => 'yes',
			'_css_classes'    => 'rl-tbform',
			'_title'          => 'Table reservation form',
		)
	);
}
/** Menus, Home and the experiences lead here. Only links that wait ("#") or point at Home's dining part change. */
function rls_dn_links( $url, $to ) {
	$n    = array( 'menu' => 0, 'pages' => 0, 'posts' => 0 );
	$wait = function ( $u ) {
		return '' === $u || '#' === $u || '#dining' === substr( $u, -7 );
	};
	$post = (array) get_option( 'rls_dn_ids', array() );
	foreach ( array( 'RatiLanna Main', 'RatiLanna Explore' ) as $name ) {
		$menu = wp_get_nav_menu_object( $name );
		foreach ( $menu ? wp_get_nav_menu_items( $menu->term_id ) : array() as $i ) {
			if ( 'custom' !== $i->type || ! $wait( $i->url ) ) {
				continue;
			}
			$t = rls_plain( $i->title );
			$s = sanitize_title( $t );
			$a = 'Dining' === $t ? array( 'menu-item-type' => 'post_type_archive', 'menu-item-object' => RLS_DN ) : array();
			foreach ( $a ? array() : $post as $slug => $id ) {
				if ( $s && 0 === strpos( $slug, $s ) && rls_dn_own( $id ) ) {
					$a = array( 'menu-item-type' => 'post_type', 'menu-item-object' => RLS_DN, 'menu-item-object-id' => $id );
				}
			}
			if ( $a && ! is_wp_error( wp_update_nav_menu_item( $menu->term_id, $i->ID, $a + array( 'menu-item-title' => $i->title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $i->menu_item_parent, 'menu-item-position' => $i->menu_order, 'menu-item-target' => $i->target ) ) ) ) {
				++$n['menu'];
			}
		}
	}
	$go = function ( &$a, &$hit ) use ( &$go, $url, $wait ) {
		foreach ( $a as $k => &$v ) {
			if ( ! is_array( $v ) ) {
				continue;
			}
			if ( isset( $v['url'] ) && is_string( $v['url'] ) && preg_match( '/^(.+)_url$/', (string) $k, $x ) ) {
				$l = isset( $a[ $x[1] ] ) && is_string( $a[ $x[1] ] ) ? strtolower( rls_plain( $a[ $x[1] ] ) ) : '';
				if ( 'explore dining' === $l && $wait( $v['url'] ) ) {
					$v['url'] = $url;
					++$hit;
				}
				continue;
			}
			$go( $v, $hit );
		}
	};
	$id  = (int) get_option( 'page_on_front' );
	$raw = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
	$d   = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	$hit = 0;
	if ( $d ) {
		$go( $d, $hit );
		$doc = $hit ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
		if ( $doc && $doc->save( array( 'elements' => $d ) ) ) { // no 'settings': the page's own stay
			$n['pages'] = $hit;
		}
	}
	foreach ( get_posts( array( 'post_type' => RLS_XP, 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) ) as $id ) {
		$u = rls_rv( $id, 'rls_x_url' );
		$b = strtolower( rls_rv( $id, 'rls_x_btn' ) );
		if ( $b && $wait( $u ) ) {
			$v = 'explore malin pavilion' === $b ? $to( 'malin-pavilion' ) : ( '#dining' === substr( $u, -7 ) ? $url : '' );
			if ( $v ) {
				update_post_meta( $id, 'rls_x_url', $v );
				++$n['posts'];
			}
		}
	}
	return $n;
}
