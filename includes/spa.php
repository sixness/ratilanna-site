<?php
/**
 * The Spa page: an ordinary WordPress page made of the "RL Spa: …" widgets, with its reservation panel and the Spa Menu to read.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function rls_spa_id() {
	$ids = (array) get_option( 'rls_ids', array() );
	return ! empty( $ids['spa'] ) && 'publish' === get_post_status( $ids['spa'] ) ? (int) $ids['spa'] : 0;
}
/** href for "#treatment=The Rose of RatiLanna" (reservation panel) and "#spamenu=8" (Spa Menu, page 8); from other pages they lead to the Spa page and open there. */
function rls_spa_href( $what, $val ) {
	$val = rls_plain( rawurldecode( $val ) );
	if ( 'spa' === rls_page_css() ) {
		return 'href="#' . $what . '" data-at="' . esc_attr( $val ) . '"';
	}
	$id = rls_spa_id();
	return $id ? 'href="' . esc_url( get_permalink( $id ) . '#' . $what . ( '' !== $val ? '=' . rawurlencode( $val ) : '' ) ) . '"' : 'href="#" data-pending="Spa"';
}
/** Opening hours, telephone and e-mail typed in the "opening hours and contact" widget: kept for the structured data. */
function rls_spa_facts( $set = null ) {
	static $f = array();
	if ( null !== $set ) {
		$f = $set;
	}
	return $f;
}
/** "10:00 – 22:00" as two times. */
function rls_spa_times( $t ) {
	return preg_match( '/(\d{1,2}):(\d\d)\s*[–—-]\s*(\d{1,2}):(\d\d)/u', $t, $m ) ? array( sprintf( '%02d:%s', $m[1], $m[2] ), 24 === (int) $m[3] ? '23:59' : sprintf( '%02d:%s', $m[3], $m[4] ) ) : array();
}
function rls_spa_bar() {
	return 'spa' === rls_page_css() ? '<span>RatiLanna Spa</span>' . rls_dn_link( 'Reserve', '#treatment', 'btn solid' ) : '';
}

/* What each widget prints ---------------------------------------------------- */
function rls_spa_tokens( $n, $s ) {
	$get = function ( $r, $k ) {
		return isset( $r[ $k ] ) && is_scalar( $r[ $k ] ) ? trim( (string) $r[ $k ] ) : '';
	};
	$t   = function ( $k ) use ( $s, $get ) {
		return $get( $s, $k );
	};
	$h   = 'wp_kses_post';
	$pic = function ( $r, $o = array() ) {
		$id = ! empty( $r['img']['id'] ) ? (int) $r['img']['id'] : 0;
		if ( $id ) {
			return rls_pic( $id, $o + array( 'pos' => isset( $r['img_style'] ) ? trim( preg_replace( '/^\s*object-position\s*:/', '', (string) $r['img_style'] ), ' ;' ) : '' ) );
		}
		return empty( $r['img']['url'] ) ? '' : '<img src="' . esc_url( $r['img']['url'] ) . '" alt="" loading="lazy">';
	};
	$btn  = function ( $r, $look ) use ( $get ) { // the link's name says which treatment it is for
		$b = rls_plain( $get( $r, 'btn' ) );
		return str_replace( '<a ', '<a aria-label="' . esc_attr( $b . ': ' . rls_plain( $get( $r, 'title' ) ) ) . '" ', rls_dn_link( $b, isset( $r['btn_url']['url'] ) ? $r['btn_url']['url'] : '#', $look ) );
	};
	$rows = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();

	if ( 'spahero' === $n ) {
		return array( '{{_img}}' => $pic( $s, array( 'eager' => 1 ) ) );
	}
	if ( 'spawis' === $n || 'spaexp' === $n ) { // on phones the picture is taller than wide, so a larger file is needed
		return array( '{{_img}}' => $pic( $s, array( 'sizes' => 'spawis' === $n ? '(max-width:900px) 172vw, 92vw' : 'max(100vw, 1400px)' ) ) );
	}
	if ( 'sparose' === $n ) {
		$p = '';
		$b = '';
		$i = '';
		foreach ( $rows as $x => $r ) {
			$k  = $x + 1;
			$on = $x ? '' : ' class="on"';
			$p .= '<div role="tabpanel" id="rose-p' . $k . '" aria-labelledby="rose-t' . $k . '"' . $on . '><p class="k">' . esc_html( trim( $t( 'part' ) . ' ' . sprintf( '%02d', $k ) ) ) . '</p><h3>' . $h( $get( $r, 'title' ) ) . '</h3><p class="ep">' . $h( $get( $r, 'line' ) ) . '</p><p class="sub">' . $h( $get( $r, 'text' ) ) . '</p></div>';
			$b .= '<button type="button" role="tab" id="rose-t' . $k . '" aria-controls="rose-p' . $k . '" aria-selected="' . ( $x ? 'false" tabindex="-1' : 'true' ) . '"><span class="n">' . $h( $get( $r, 'title' ) ) . '</span><span class="s">' . $h( $get( $r, 'short' ) ) . '</span></button>';
			$i .= str_replace( '<img ', '<img' . ( $x ? ' aria-hidden="true"' : $on ) . ' ', $pic( $r, array( 'sizes' => '(max-width:900px) 100vw, 58vw' ) ) );
		}
		return array( '{{_pans}}' => $p, '{{_tabs}}' => $b, '{{_pics}}' => $i, '{{_aria}}' => esc_attr( 'Parts of ' . rls_plain( $t( 'title' ) ) ) );
	}
	if ( 'spaheal' === $n ) {
		$o = '';
		foreach ( array_chunk( $rows, 3 ) as $set ) {
			$o .= '<div class="outs">';
			foreach ( $set as $x => $r ) {
				$o .= '<article class="o ' . array( 'mira', 'rio', 'malin' )[ $x ] . '" id="' . esc_attr( sanitize_title( rls_plain( $get( $r, 'title' ) ) ) ) . '"><div class="mask">' . $pic( $r, array( 'sizes' => '(max-width:900px) 100vw, 50vw' ) ) . '</div><h3>' . $h( $get( $r, 'title' ) ) . '</h3>' . ( $get( $r, 'line' ) ? '<p class="alt">' . $h( $get( $r, 'line' ) ) . '</p>' : '' ) . '<p>' . $h( $get( $r, 'text' ) ) . '</p><div class="ctas">' . $btn( $r, 'btn solid' ) . '</div></article>';
			}
			$o .= '</div>';
		}
		return array( '{{_outs}}' => $o );
	}
	if ( 'spadisc' === $n ) {
		$o = '';
		foreach ( $rows as $r ) {
			$l = '';
			foreach ( rls_lines( $get( $r, 'list' ) ) as $z ) {
				$l .= '<li><svg aria-hidden="true"><use href="#bul-a"/></svg><span>' . $h( $z ) . '</span></li>';
			}
			$o .= '<article><div class="mask">' . $pic( $r, array( 'sizes' => '(max-width:900px) 78vw, 25vw' ) ) . '</div><h3>' . $h( $get( $r, 'title' ) ) . '</h3><p class="d">' . $h( $get( $r, 'text' ) ) . '</p><ul class="bul">' . $l . '</ul>' . $btn( $r, 'tl' ) . '</article>';
		}
		return array( '{{_cards}}' => $o );
	}
	if ( 'spavisit' === $n ) {
		$m  = sanitize_email( rls_plain( $t( 'mail' ) ) );
		$c  = '+' . preg_replace( '/\D/', '', str_replace( '(0)', '', $t( 'phone' ) ) );
		$li = function ( $l, $v ) {
			return $v ? '<li>' . ( $l ? '<span>' . esc_html( $l ) . '</span> ' : '' ) . $v . '</li>' : '';
		};
		$tm = rls_spa_times( rls_plain( $t( 'hours' ) ) );
		rls_spa_facts( array( 'times' => $tm, 'phone' => rls_plain( $t( 'phone' ) ), 'mail' => $m ) );
		return array(
			'{{_info}}' => $li( $t( 'hours_l' ), esc_html( rls_plain( $t( 'hours' ) ) ) ) . $li( $t( 'phone_l' ), $t( 'phone' ) ? '<a href="tel:' . esc_attr( $c ) . '">' . esc_html( rls_plain( $t( 'phone' ) ) ) . '</a>' : '' ) . $li( $t( 'mail_l' ), $m ? '<a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a>' : '' ),
			'{{_data}}' => $tm ? 'data-from="' . $tm[0] . '" data-to="' . $tm[1] . '"' : '',
		);
	}
	if ( 'spamenu' === $n ) {
		$j = '';
		$g = '';
		$k = 0;
		foreach ( $rows as $r ) {
			$i = $pic( $r );
			if ( ! $i ) {
				continue;
			}
			++$k;
			$g .= preg_replace( '/ srcset="[^"]*" sizes="[^"]*"/', '', $i ); // always the full page, so that it stays sharp when zoomed
			$j .= $get( $r, 'label' ) ? '<button type="button" data-pg="' . $k . '">' . esc_html( rls_plain( $get( $r, 'label' ) ) ) . '</button>' : '';
		}
		$f = ! empty( $s['pdf']['id'] ) ? (string) wp_get_attachment_url( (int) $s['pdf']['id'] ) : '';
		return array( '{{_pages}}' => $g, '{{_jump}}' => $j, '{{_pdf}}' => $f && $t( 'pdf_t' ) ? '<a class="tl" href="' . esc_url( $f ) . '" download="RatiLanna-Spa-Menu.pdf">' . esc_html( $t( 'pdf_t' ) ) . '</a>' : '' );
	}
	return array();
}

/* For search engines ----------------------------------------------------------------------- */
add_action(
	'wp_footer',
	function () {
		$f = rls_spa_facts();
		if ( ! $f || ! is_page() ) {
			return;
		}
		$id  = (int) get_queried_object_id();
		$url = get_permalink( $id );
		$n   = array( '@context' => 'https://schema.org', '@type' => 'DaySpa', '@id' => $url . '#spa', 'name' => 'RatiLanna Spa', 'url' => $url, 'containedInPlace' => array( '@id' => home_url( '/' ) . '#organization' ) );
		$d   = rls_plain( get_the_excerpt( $id ) );
		$i   = get_the_post_thumbnail_url( $id, 'full' );
		if ( $d ) {
			$n['description'] = $d;
		}
		if ( $i ) {
			$n['image'] = $i;
		}
		if ( $f['phone'] ) {
			$n['telephone'] = trim( preg_replace( '/\s+/', ' ', str_replace( '(0)', '', $f['phone'] ) ) );
		}
		if ( $f['mail'] ) {
			$n['email'] = $f['mail'];
		}
		if ( $f['times'] ) {
			$n['openingHoursSpecification'] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ), 'opens' => $f['times'][0], 'closes' => $f['times'][1] );
		}
		$hotel = is_callable( array( 'WPPHI_Schema', 'hotel_node' ) ) ? WPPHI_Schema::hotel_node() : array();
		if ( ! empty( $hotel['address'] ) ) {
			$n['address'] = $hotel['address'];
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	5
);

/* Setup, step "spa" ------------------------------------------------------ */
/** Makes the page once. Afterwards it is edited in Elementor: running the step again leaves it as it is. */
function rls_spa_setup() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return new WP_Error( 'rls_el', 'Elementor is not active.', array( 'status' => 500 ) );
	}
	$d = rls_json( 'seed/spa.json' );
	$m = rls_repo_media( $d['files'] );
	if ( is_wp_error( $m ) || $m['done'] < $m['total'] ) {
		return $m;
	}
	$out = $m;
	$id  = rls_spa_id();
	if ( ! $id ) {
		$p  = $d['page'];
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_excerpt' => $p['excerpt'], 'comment_status' => 'closed' ) ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		update_post_meta( $id, 'rank_math_rich_snippet', 'off' ); // a page, not an article
		update_post_meta( $id, 'rank_math_title', wp_slash( $p['seo'][0] ) );
		update_post_meta( $id, 'rank_math_description', wp_slash( $p['seo'][1] ) );
		$th = rls_media( 'spa/hero-room-2.jpg' );
		if ( $th['id'] ) {
			set_post_thumbnail( $id, $th['id'] );
		}
		$sec = function ( $k, $title, $a = '' ) {
			return rls_con( 'c-' . $k, '', array( rls_sec( $k ) ), $a, false, $title );
		};
		$r   = rls_save_doc(
			$id,
			array(
				$sec( 'spahero', 'Opening picture', 'top' ),
				$sec( 'spawis', 'Philosophy' ),
				$sec( 'sparose', 'Signature ritual' ),
				$sec( 'spaheal', 'Treatments' ),
				$sec( 'spadisc', 'Treatment collections' ),
				$sec( 'spafaq', 'Questions' ),
				$sec( 'spaexp', 'Plan your visit' ),
				$sec( 'spavisit', 'Opening hours and contact' ),
				rls_con( 'c-spapanels', '', array( rls_sec( 'spapanel' ), rls_spa_form(), rls_sec( 'spamenu' ) ), '', false, 'Reservation panel and Spa Menu' ),
			),
			array( 'template' => 'elementor_header_footer', 'hide_title' => 'yes', 'post_title' => $p['title'], 'post_status' => 'publish' )
		);
		if ( is_wp_error( $r ) ) {
			wp_delete_post( $id, true );
			return $r;
		}
		$ids        = (array) get_option( 'rls_ids', array() );
		$ids['spa'] = $id;
		update_option( 'rls_ids', $ids, false );
		$out['made'] = true;
	}
	$out['page']  = $id;
	$out['url']   = get_permalink( $id );
	$out['links'] = rls_spa_links( $id );
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return $out;
}
/** Elementor form shown inside the panel. Its fields have names of their own, because the table form is on this page too. */
function rls_spa_form() {
	$f    = function ( $id, $type, $label, $req, $more = array() ) {
		return $more + array( '_id' => rls_id( 'sp' . $id ), 'custom_id' => 'sp_' . $id, 'field_type' => $type, 'field_label' => $label, 'placeholder' => '', 'required' => $req ? 'true' : '', 'width' => '100', 'width_mobile' => '100' );
	};
	$half = array( 'width' => '50', 'width_mobile' => '50' );
	return rls_wid(
		'sp-form',
		'form',
		array(
			'form_name'       => 'Spa reservation',
			'form_fields'     => array(
				$f( 'treatment', 'select', 'Treatment', true, array( 'field_options' => "The Rose of RatiLanna\nLanna Exotic Massage (Tok Sen)\nAncient Bamboo Massage\nThai Herbal Compress Massage\nAnother Massage\nBody Treatment\nFacial Treatment\nRatiLanna Spa Journey" ) ),
				$f( 'day', 'date', 'Preferred Date', true, $half + array( 'use_native_date' => 'yes' ) ),
				$f( 'time', 'time', 'Preferred Time', true, $half + array( 'use_native_time' => 'yes', 'field_value' => '14:00' ) ),
				$f( 'party', 'select', 'Number of Guests', true, array( 'field_options' => "1 guest\n2 guests\n3 guests\n4 or more", 'field_value' => '2 guests' ) ),
				$f( 'guest', 'text', 'Your Name', true ),
				$f( 'mail', 'email', 'Email Address', true, $half ),
				$f( 'phone', 'tel', 'Phone Number', true, $half ),
				$f( 'health', 'textarea', 'Health Notes', false, array( 'rows' => 2, 'placeholder' => 'Please tell us about any health conditions, allergies or injuries.' ) ),
				$f( 'consent', 'acceptance', 'Privacy consent', true, array( 'acceptance_text' => 'I agree to RatiLanna using these details, including any health notes, to arrange my treatment.' ) ),
			),
			'show_labels'     => 'true',
			'button_text'     => 'Request Reservation',
			'button_width'    => '100',
			'submit_actions'  => array( 'save-to-database' ), // e-mail to the spa is added once its address is confirmed
			'success_message' => 'Thank you. We have received your request. It is confirmed once our spa team replies to you.',
			'custom_messages' => 'yes',
			'_css_classes'    => 'rl-tbform rl-spform',
			'_title'          => 'Spa reservation form',
		)
	);
}
/** Menus, Home and the experiences lead here. Only links that wait ("#") or point at Home's spa part change. */
function rls_spa_links( $page ) {
	$n    = array( 'menu' => 0, 'pages' => 0, 'posts' => 0 );
	$url  = get_permalink( $page );
	$wait = function ( $u ) {
		return '' === $u || '#' === $u || '#spa' === substr( $u, -4 );
	};
	foreach ( array( 'RatiLanna Main', 'RatiLanna Explore' ) as $name ) {
		$menu = wp_get_nav_menu_object( $name );
		foreach ( $menu ? wp_get_nav_menu_items( $menu->term_id ) : array() as $i ) {
			if ( 'custom' === $i->type && 'Spa' === rls_plain( $i->title ) && $wait( $i->url )
				&& ! is_wp_error( wp_update_nav_menu_item( $menu->term_id, $i->ID, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page, 'menu-item-title' => $i->title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $i->menu_item_parent, 'menu-item-position' => $i->menu_order, 'menu-item-target' => $i->target ) ) ) ) {
				++$n['menu'];
			}
		}
	}
	$go  = function ( &$a, &$hit ) use ( &$go, $url, $wait ) {
		foreach ( $a as $k => &$v ) {
			if ( ! is_array( $v ) ) {
				continue;
			}
			if ( isset( $v['url'] ) && is_string( $v['url'] ) && preg_match( '/^(.+)_url$/', (string) $k, $x ) ) {
				$l = isset( $a[ $x[1] ] ) && is_string( $a[ $x[1] ] ) ? strtolower( rls_plain( $a[ $x[1] ] ) ) : '';
				if ( 'explore ratilanna spa' === $l && $wait( $v['url'] ) ) {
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
	foreach ( get_posts( array( 'post_type' => RLS_XP, 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) ) as $x ) {
		if ( rls_rv( $x, 'rls_x_btn' ) && '#spa' === substr( rls_rv( $x, 'rls_x_url' ), -4 ) ) {
			update_post_meta( $x, 'rls_x_url', $url );
			++$n['posts'];
		}
	}
	return $n;
}
