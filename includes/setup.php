<?php
/**
 * Tools > RatiLanna Setup: brings the design photos into the media library and puts the Home page, header, footer,
 * menus and global colours together. Safe to run again: photos and menus are reused.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'RatiLanna Setup', 'RatiLanna Setup', 'manage_options', 'rls-setup', 'rls_setup_page' );
	}
);
add_filter(
	'plugin_action_links_ratilanna-site/ratilanna-site.php',
	function ( $l ) {
		array_unshift( $l, '<a href="' . esc_url( admin_url( 'tools.php?page=rls-setup' ) ) . '">Setup</a>' );
		return $l;
	}
);
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'rls/v1',
			'/setup',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => function ( $r ) {
					return rls_setup_step( (string) $r->get_param( 'step' ), (bool) $r->get_param( 'force' ) );
				},
			)
		);
	}
);

function rls_setup_page() {
	$done = get_option( 'rls_built' );
	?>
	<div class="wrap"><h1>RatiLanna Setup</h1>
	<p>นำรูปและวิดีโอจากแบบเข้า Media Library แล้วสร้างหน้า Home, Header, Footer, เมนู และสีของเว็บให้</p>
	<?php if ( $done ) : ?>
	<p><b>สร้างไว้แล้วเมื่อ <?php echo esc_html( wp_date( 'j M Y H:i', (int) $done['time'] ) ); ?></b> ถ้ากดสร้างใหม่ หน้า Home, Header และ Footer จะกลับไปเป็นแบบแรกเริ่ม (ที่แก้ไว้จะหาย)</p>
	<?php endif; ?>
	<p><button class="button button-primary" id="rls-go"><?php echo $done ? 'สร้างใหม่' : 'สร้างหน้า Home'; ?></button> <span id="rls-st" role="status"></span></p>
	<script>
	document.getElementById('rls-go').onclick=async function(){
		const s=document.getElementById('rls-st'),b=this;b.disabled=true;
		const go=async step=>{const r=await fetch(<?php echo wp_json_encode( rest_url( 'rls/v1/setup' ) ); ?>,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-WP-Nonce':<?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>},body:JSON.stringify({step:step,force:true})});const j=await r.json();if(!r.ok)throw new Error(j.message||r.status);return j};
		try{let j;do{j=await go('media');s.textContent='กำลังนำรูปเข้า '+j.done+'/'+j.total}while(j.done<j.total);
			s.textContent='กำลังสร้างหน้า…';j=await go('build');s.innerHTML='เสร็จแล้ว <a href="'+j.url+'" target="_blank">ดูหน้าเว็บ</a>'}
		catch(e){s.textContent='ไม่สำเร็จ: '+e.message;b.disabled=false}
	};
	</script></div>
	<?php
}

function rls_setup_step( $step, $force ) {
	if ( 'media' === $step ) {
		return rls_import_media();
	}
	if ( 'build' === $step ) {
		if ( get_option( 'rls_built' ) && ! $force ) {
			return new WP_Error( 'rls_built', 'Already built. Send force to build it again.', array( 'status' => 409 ) );
		}
		return rls_build();
	}
	if ( 'member' === $step ) {
		return rls_member_setup();
	}
	if ( 'booking' === $step ) {
		return rls_booking_setup();
	}
	if ( 'rooms' === $step ) {
		return rls_rooms_setup();
	}
	if ( 'experiences' === $step ) {
		return rls_xp_setup();
	}
	if ( 'dining' === $step ) {
		return rls_dn_setup();
	}
	if ( 'spa' === $step ) {
		return rls_spa_setup();
	}
	if ( 'posts' === $step ) {
		return rls_seed_posts();
	}
	return new WP_Error( 'rls_step', 'Unknown step.', array( 'status' => 400 ) );
}

/* Photos --------------------------------------------------------------- */
function rls_alts() {
	$a = array();
	foreach ( rls_json( 'tpl/schema.json' ) as $w ) {
		foreach ( $w['c'] as $c ) {
			if ( 'img' === $c['t'] && ! empty( $c['alt'] ) ) {
				$a[ $c['d'] ] = $c['alt'];
			}
			foreach ( 'rep' === $c['t'] ? $c['d'] : array() as $r ) {
				if ( ! empty( $r['img_alt'] ) ) {
					$a[ $r['img'] ] = $r['img_alt'];
				}
			}
		}
	}
	foreach ( array_merge( rls_json( 'seed/hero.json' ), rls_json( 'seed/gallery.json' ) ) as $r ) {
		$a[ $r['image'] ] = $r['alt'];
	}
	foreach ( rls_json( 'seed/city.json' ) as $r ) {
		if ( empty( $a[ $r['image'] ] ) ) {
			$a[ $r['image'] ] = $r['name'];
		}
	}
	$a['logo.png']              = 'RatiLanna Riverside Spa Resort, Chiang Mai';
	$a['logo-white-footer.png'] = $a['logo.png'];
	return $a;
}
function rls_import_media() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$files = rls_json( 'seed/files.json' );
	$map   = (array) get_option( 'rls_media', array() );
	$alts  = rls_alts();
	$caps  = wp_list_pluck( rls_json( 'seed/gallery.json' ), 'cap', 'image' );
	$t     = microtime( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore
	}
	foreach ( $files as $src => $name ) {
		if ( ! empty( $map[ $src ] ) && wp_get_attachment_url( $map[ $src ] ) ) {
			continue;
		}
		if ( microtime( true ) - $t > 15 ) {
			break;
		}
		$up = wp_upload_bits( $name, null, file_get_contents( RLS_DIR . 'seed/img/' . $name ) ); // phpcs:ignore
		if ( ! empty( $up['error'] ) ) {
			return new WP_Error( 'rls_media', $name . ': ' . $up['error'], array( 'status' => 500 ) );
		}
		$type = wp_check_filetype( $up['file'] );
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => $type['type'],
				'post_title'     => ucfirst( str_replace( '-', ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ),
				'post_excerpt'   => isset( $caps[ $src ] ) ? $caps[ $src ] : '',
				'post_status'    => 'inherit',
			),
			$up['file'],
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
		if ( ! empty( $alts[ $src ] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alts[ $src ] );
		}
		$map[ $src ] = $id;
		update_option( 'rls_media', $map, false );
	}
	return array( 'done' => count( array_intersect_key( $map, $files ) ), 'total' => count( $files ) );
}
function rls_media( $src ) {
	$map = (array) get_option( 'rls_media', array() );
	$id  = ! empty( $map[ $src ] ) ? (int) $map[ $src ] : 0;
	return $id ? array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) : array( 'id' => '', 'url' => rls_seed_url( $src ) );
}

/* Menus ---------------------------------------------------------------- */
function rls_make_menu( $name, $items ) {
	$m = wp_get_nav_menu_object( $name );
	if ( $m ) {
		return (int) $m->term_id;
	}
	$id = wp_create_nav_menu( $name );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$add = function ( $it, $parent ) use ( $id, &$add ) {
		$x = array(
			'menu-item-title'     => $it[0],
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
		);
		if ( 'home' === $it[1] ) {
			$x += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => (int) get_option( 'page_on_front' ) );
		} else {
			$x += array( 'menu-item-type' => 'custom', 'menu-item-url' => $it[1] );
		}
		$n = wp_update_nav_menu_item( $id, 0, $x );
		foreach ( isset( $it[2] ) ? $it[2] : array() as $s ) {
			$add( $s, $n );
		}
	};
	foreach ( $items as $it ) {
		$add( $it, 0 );
	}
	return $id;
}
/* "#" = page not built yet. The others open the part of Home that already tells about it. */
function rls_menus() {
	$h    = home_url( '/' );
	$more = array( array( 'Gallery', $h . '#gallery' ), array( 'Location &amp; Contact', $h . '#location' ), array( 'Influencer &amp; Creator Collaborations', '#' ) );
	$top  = array(
		array( 'Home', 'home' ),
		array( 'The Resort', $h . '#story' ),
		array( 'Rooms &amp; Suites', $h . '#rooms', array( array( 'Deluxe Room', '#' ), array( 'Deluxe Terrace', '#' ), array( 'Deluxe Balcony', '#' ), array( 'Executive Suite', '#' ), array( 'Riverside Garden Suite', '#' ), array( 'Riverside Pool Suite', '#' ) ) ),
		array( 'Dining', $h . '#dining', array( array( 'Mira Restaurant', '#' ), array( 'Malin Pavilion', '#' ), array( 'Rio Restaurant &amp; Wine Bar', '#' ) ) ),
		array( 'Spa', $h . '#spa' ),
		array( 'Facilities', $h . '#highlights' ),
		array( 'Experiences', $h . '#day' ),
		array( 'Meetings &amp; Events', '#' ),
		array( 'Weddings', '#' ),
		array( 'Offers', $h . '#offers' ),
	);
	$flat = array_map(
		function ( $i ) {
			return array( $i[0], $i[1] );
		},
		$top
	);
	return array(
		'RatiLanna Main'        => array_merge( $top, array( array( 'More', '#', $more ) ) ),
		'RatiLanna Explore'     => $flat,
		'RatiLanna Information' => array_merge( array( $more[0], $more[1], array( 'Influencer &amp;<br>Creator Collaborations', '#' ) ), array( array( 'FAQs', $h . '#faq' ) ) ),
		'RatiLanna Legal'       => array( array( 'Privacy policy', '#' ), array( 'Cookie settings', '#' ), array( 'Terms &amp; conditions', '#' ) ),
	);
}

/* Elementor data ------------------------------------------------------- */
function rls_id( $k ) {
	return substr( md5( 'rls' . $k ), 0, 7 );
}
function rls_con( $k, $class, $kids, $id = '', $inner = false, $title = '' ) {
	$z = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
	return array(
		'id'       => rls_id( $k ),
		'elType'   => 'container',
		'isInner'  => $inner,
		'settings' => array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'flex_gap'       => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
			'padding'        => $z,
			'padding_mobile' => $z,
			'css_classes'    => trim( ( $inner ? '' : 'rlc ' ) . $class ),
			'_element_id'    => $id,
			'_title'         => $title,
		),
		'elements' => $kids,
	);
}
function rls_wid( $k, $type, $s = array() ) {
	return array( 'id' => rls_id( $k ), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $s, 'elements' => array() );
}
/** A section widget with every field filled in from the design. */
function rls_sec( $name ) {
	require_once RLS_DIR . 'includes/widgets.php';
	$d = rls_json( 'tpl/schema.json' )[ $name ];
	$s = array();
	foreach ( $d['c'] as $c ) {
		$k = $c['k'];
		if ( 'rep' === $c['t'] ) {
			$s[ $k ] = RLS_Widget::rows( $c, 'rls_media' );
			foreach ( $s[ $k ] as $i => $r ) {
				$s[ $k ][ $i ]['_id'] = rls_id( $name . $k . $i );
			}
		} elseif ( 'file' === $c['t'] ) {
			$s[ $k ] = rls_media( $c['d'] );
		} elseif ( 'img' === $c['t'] ) {
			$s[ $k ]            = rls_media( $c['d'] );
			$s[ $k . '_style' ] = isset( $c['pos'] ) ? $c['pos'] : '';
		} else {
			$s[ $k ] = $c['d'];
			if ( isset( $c['url'] ) ) {
				$s[ $k . '_url' ] = array( 'url' => rls_url( $c['url'], $c['d'] ), 'is_external' => 0 === strpos( $c['url'], 'http' ) ? 'on' : '', 'nofollow' => '' );
			}
		}
		foreach ( 'rep' === $c['t'] ? $s[ $k ] : array() as $i => $r ) {
			foreach ( $r as $f => $v ) {
				if ( '_url' === substr( $f, -4 ) ) {
					$t = substr( $f, 0, -4 );
					$s[ $k ][ $i ][ $f ]['url'] = rls_url( $v['url'], isset( $r[ $t ] ) && is_string( $r[ $t ] ) ? $r[ $t ] : '' );
				}
			}
		}
	}
	return rls_wid( 'w-' . $name, 'rls-' . $name, $s );
}
/** The prototype's page links: pages that do not exist yet become "#". */
function rls_url( $u, $text = '' ) {
	if ( '' === $u || '?' === $u[0] ) {
		return '#';
	}
	$self = array( '#story' => 'Our Story', '#offers' => '', '#reviews' => '', '#day' => '', '#dining' => '', '#spa' => '', '#location' => '' );
	return isset( $self[ $u ] ) ? '#' : $u; // links to the section they already stand in wait for their page
}
function rls_home_data() {
	$gal  = array();
	foreach ( rls_json( 'seed/gallery.json' ) as $i => $g ) {
		$gal[] = array(
			'_id'        => rls_id( 'gal' . $i ),
			'type'       => $g['video'] ? 'file' : 'image',
			'image'      => rls_media( $g['image'] ),
			'video_file' => $g['video'] ? rls_media( $g['video'] ) : array( 'id' => '', 'url' => '' ),
			'ratio'      => $g['sq'] ? '1:1' : '4:5',
		);
	}
	$pins = array();
	foreach ( rls_json( 'seed/city.json' ) as $i => $c ) {
		$pins[] = array(
			'_id'       => rls_id( 'pin' . $i ),
			'name'      => $c['name'],
			'label'     => $c['label'],
			'text'      => $c['text'],
			'image'     => rls_media( $c['image'] ),
			'pos_x'     => array( 'unit' => '%', 'size' => $c['x'], 'sizes' => array() ),
			'pos_y'     => array( 'unit' => '%', 'size' => $c['y'], 'sizes' => array() ),
			'link_text' => $c['link_text'],
			'link'      => array( 'url' => $c['link_text'] ? home_url( '/' ) . '#day' : '', 'is_external' => '', 'nofollow' => '' ),
		);
	}
	$hero = array();
	foreach ( rls_json( 'seed/hero.json' ) as $h ) {
		$hero[] = rls_media( $h['image'] );
	}
	$book = rls_booking_settings( 'rl-book' );
	return array(
		rls_con( 'hero', 'hero', array(
			rls_wid( 'hero-g', 'wppmw-gallery-carousel', array( 'source' => 'gallery', 'gallery' => $hero, 'image_size' => 'full', 'thumb_size' => 'thumbnail', 'on_click' => 'none', 'effect' => 'fade', 'speed' => 1800, 'loop' => 'yes', 'autoplay' => 'yes', 'autoplay_delay' => 7, 'autoplay_hover' => 'no', 'arrows' => 'float', 'arrow_style' => 'chevron', 'thumbs' => 'yes', 'thumb_arrows' => 'no', '_css_classes' => 'rl-slider' ) ),
			rls_sec( 'herotext' ),
		), 'top', false, 'Hero' ),
		rls_con( 'book', 'book', array( rls_wid( 'book-w', 'new-reservation-form', $book ) ), 'book', false, 'Booking bar (Travelanium)' ),
		rls_con( 'c-intro', '', array( rls_sec( 'intro' ) ), '', false, 'Welcome story' ),
		rls_con( 'c-day', '', array( rls_sec( 'day' ) ), '', false, 'Guest journey' ),
		rls_con( 'c-rooms', '', array( rls_sec( 'rooms' ) ), '', false, 'Rooms' ),
		rls_con( 'c-hl', '', array( rls_sec( 'highlights' ) ), '', false, 'Highlights' ),
		rls_con( 'c-rev', '', array( rls_sec( 'reviews' ) ), '', false, 'Reviews' ),
		rls_con( 'c-off', '', array( rls_sec( 'offers' ) ), '', false, 'Offers' ),
		rls_con( 'loc', 'sec lx', array(
			rls_con( 'loc-in', 'wrap', array(
				rls_sec( 'maphead' ),
				rls_wid( 'loc-m', 'wppmw-interactive-map', array( 'map_image' => array( 'id' => '', 'url' => RLS_URL . 'assets/city.svg' ), 'map_alt' => 'Illustrated map of Chiang Mai', 'note' => '', 'markers' => $pins, 'active_index' => 1, 'card_position' => 'left', 'stack' => 'none', 'show_label' => 'yes', 'card_image_size' => 'full', 'card_skin' => 'plain', 'button_text' => '', 'pin_hover' => 'none', 'show_nav' => 'yes', 'show_counter' => 'yes', '_css_classes' => 'rl-map' ) ),
				rls_sec( 'mapfoot' ),
			), '', true ),
		), 'location', false, 'Location and map' ),
		rls_con( 'gal', 'sec gal', array(
			rls_sec( 'sechead' ),
			rls_wid( 'gal-w', 'wpp-justified-carousel', array( 'items' => $gal, 'image_size' => 'full', 'bleed' => 'none', 'fit_wide' => 'yes', 'loop' => 'yes', 'arrows' => 'yes', 'dots' => '', 'align' => 'start', '_css_classes' => 'rl-gal' ) ),
		), 'gallery', false, 'Gallery (Moments)' ),
		rls_con( 'c-faq', '', array( rls_sec( 'faq' ) ), '', false, 'Questions' ),
	);
}

/* Build ---------------------------------------------------------------- */
function rls_save_doc( $id, $data, $settings = array() ) {
	$doc = \Elementor\Plugin::$instance->documents->get( $id, false );
	if ( ! $doc ) {
		return new WP_Error( 'rls_doc', 'Elementor could not open post ' . $id, array( 'status' => 500 ) );
	}
	$ok = $doc->save( array( 'elements' => $data, 'settings' => $settings ) );
	return $ok ? true : new WP_Error( 'rls_save', 'Elementor did not save post ' . $id, array( 'status' => 500 ) );
}
function rls_template( $key, $type, $title, $data, $where = array( 'include', 'general' ) ) {
	$ids = (array) get_option( 'rls_ids', array() );
	$id  = ! empty( $ids[ $key ] ) && 'publish' === get_post_status( $ids[ $key ] ) ? (int) $ids[ $key ] : 0;
	if ( ! $id ) {
		$id = wp_insert_post( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'post_title' => $title ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_elementor_template_type', $type );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		wp_set_object_terms( $id, $type, 'elementor_library_type' );
		$ids[ $key ] = $id;
		update_option( 'rls_ids', $ids, false );
	}
	$r = rls_save_doc( $id, $data );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
		\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $id, array( $where ) );
	}
	return $id;
}
function rls_kit() {
	$id  = (int) get_option( 'elementor_active_kit' );
	$old = (array) get_post_meta( $id, '_elementor_page_settings', true );
	if ( ! get_option( 'rls_kit_backup' ) ) {
		add_option( 'rls_kit_backup', $old, '', false );
	}
	$new = array();
	foreach ( $old as $k => $v ) {
		if ( preg_match( '/^(site_|viewport_|active_breakpoints|default_page_template)/', (string) $k ) ) {
			$new[ $k ] = $v;
		}
	}
	$col  = function ( $i, $t, $c ) {
		return array( '_id' => $i, 'title' => $t, 'color' => $c );
	};
	$typ  = function ( $i, $t, $f, $w, $s, $l ) {
		return array( '_id' => $i, 'title' => $t, 'typography_typography' => 'custom', 'typography_font_family' => $f, 'typography_font_weight' => $w, 'typography_font_size' => array( 'unit' => 'px', 'size' => $s, 'sizes' => array() ), 'typography_line_height' => array( 'unit' => 'em', 'size' => $l, 'sizes' => array() ) );
	};
	$new += array(
		'system_colors'         => array( $col( 'primary', 'Ink', '#363635' ), $col( 'secondary', 'Gold', '#B09A6E' ), $col( 'text', 'Text grey', '#636362' ), $col( 'accent', 'Red', '#7E2A22' ) ),
		'custom_colors'         => array( $col( 'rlgoldl', 'Gold light', '#CDBF98' ), $col( 'rlink2', 'Ink soft', '#4A4A49' ), $col( 'rlgrey2', 'Grey', '#6F6F6E' ), $col( 'rlline', 'Line', '#E2E2E1' ), $col( 'rlpaper', 'Paper', '#F4F4F3' ), $col( 'rlcream', 'Cream', '#FAF9F5' ), $col( 'rlwhite', 'White', '#FFFFFF' ) ),
		'system_typography'     => array( $typ( 'primary', 'Heading', 'Sorts Mill Goudy', '400', 48, 1.1 ), $typ( 'secondary', 'Sub heading', 'Halant', '400', 18, 1.5 ), $typ( 'text', 'Text', 'Karla', '300', 16, 1.4 ), $typ( 'accent', 'Label', 'Karla', '400', 12, 1.5 ) ),
		'custom_typography'     => array(),
		'container_width'       => array( 'unit' => 'px', 'size' => 1440, 'sizes' => array() ),
		'space_between_widgets' => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true, 'sizes' => array() ),
		'default_generic_fonts' => 'Sans-serif',
	);
	update_post_meta( $id, '_elementor_page_settings', $new );
	return $id;
}
function rls_build() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return new WP_Error( 'rls_el', 'Elementor is not active.', array( 'status' => 500 ) );
	}
	$home = (int) get_option( 'page_on_front' );
	if ( ! $home ) {
		return new WP_Error( 'rls_home', 'Choose a static front page first.', array( 'status' => 500 ) );
	}
	rls_kit();
	foreach ( rls_menus() as $n => $items ) {
		$m = rls_make_menu( $n, $items );
		if ( is_wp_error( $m ) ) {
			return $m;
		}
	}
	$h = rls_template( 'header', 'header', 'RatiLanna Header', array( rls_con( 'hdr', 'rl-hdr', array( rls_sec( 'header' ) ) ) ) );
	if ( is_wp_error( $h ) ) {
		return $h;
	}
	$f = rls_template( 'footer', 'footer', 'RatiLanna Footer', array( rls_con( 'end', '', array( rls_sec( 'closing' ) ), '', false, 'Closing scene' ), rls_con( 'ftr', '', array( rls_sec( 'footer' ), rls_sec( 'members' ), rls_member_form(), rls_sec( 'booking' ), rls_booking_form() ), '', false, 'Footer' ) ) );
	if ( is_wp_error( $f ) ) {
		return $f;
	}
	update_post_meta( $home, '_elementor_edit_mode', 'builder' );
	update_post_meta( $home, '_wp_page_template', 'elementor_header_footer' );
	$p = rls_save_doc( $home, rls_home_data(), array( 'template' => 'elementor_header_footer', 'hide_title' => 'yes', 'post_title' => 'Home', 'post_status' => 'publish' ) );
	if ( is_wp_error( $p ) ) {
		return $p;
	}
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	update_option( 'rls_built', array( 'time' => time(), 'home' => $home, 'header' => $h, 'footer' => $f ), false );
	return array( 'ok' => true, 'home' => $home, 'header' => $h, 'footer' => $f, 'url' => home_url( '/' ) );
}

/* Booking (Travelanium) -------------------------------------------------- */
function rls_booking_settings( $class ) {
	return array(
		'property_id'           => '416',
		'baseurl'               => 'https://reservation.ratilannachiangmai.com',
		'online_id'             => '4',
		'currency'              => 'THB',
		'lang'                  => 'en',
		'childrens_age'         => '0-11',
		'label_date'            => 'Reservation Date',
		'label_guest'           => 'Rooms & Guests',
		'label_numofroom'       => 'Room',
		'label_numofadult'      => 'Adult',
		'label_numofchild'      => 'Child',
		'label_code'            => 'Promo code',
		'code_placeholder_text' => 'Optional',
		'submit_label'          => 'Check availability',
		'style_accent_color'    => '#7E2A22',
		'_css_classes'          => $class,
	);
}
/** Travelanium form shown inside the Book Now panel. */
function rls_booking_form() {
	return rls_wid( 'bk-form', 'new-reservation-form', array( 'code_placeholder_text' => 'Promo code', '_title' => 'Book Now form (Travelanium)' ) + rls_booking_settings( 'rl-bkform' ) );
}
/** Adds the Book Now panel to the footer that is already on the site; nothing else in it changes. */
function rls_booking_setup() {
	$ids = (array) get_option( 'rls_ids', array() );
	$id  = ! empty( $ids['footer'] ) ? (int) $ids['footer'] : 0;
	$raw = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
	$d   = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! $d ) {
		return new WP_Error( 'rls_footer', 'The RatiLanna footer was not found.', array( 'status' => 500 ) );
	}
	if ( false !== strpos( wp_json_encode( $d ), 'rl-bkform' ) ) {
		return array( 'panel_added' => false );
	}
	$put = function ( &$list ) use ( &$put ) {
		foreach ( $list as &$e ) {
			if ( isset( $e['widgetType'] ) && 'rls-members' === $e['widgetType'] ) {
				$list[] = rls_sec( 'booking' );
				$list[] = rls_booking_form();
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
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	return array( 'panel_added' => true );
}

/* Member Privileges (WP Pro Member) -------------------------------------- */
/** Elementor form shown inside the Member Privileges panel; WP Pro Member answers it. */
function rls_member_form() {
	$f = function ( $id, $type, $label, $req, $more = array() ) {
		return array( '_id' => rls_id( 'mf' . $id ), 'custom_id' => $id, 'field_type' => $type, 'field_label' => $label, 'placeholder' => '', 'required' => $req ? 'true' : '', 'width' => '100' ) + $more;
	};
	return rls_wid(
		'mp-form',
		'form',
		array(
			'form_name'        => 'Member Privileges',
			'form_fields'      => array(
				$f( 'name', 'text', 'Your Name', true ),
				$f( 'email', 'email', 'Email Address', true ),
				$f( 'agree', 'acceptance', 'Privacy consent', true, array( 'acceptance_text' => 'I agree to RatiLanna using my name and email address to provide my member privileges.' ) ),
				$f( 'news', 'acceptance', 'Offers and news by email', false, array( 'acceptance_text' => 'Send me RatiLanna offers and news by email (optional)' ) ),
			),
			'show_labels'      => 'true',
			'button_text'      => 'Unlock my privileges',
			'button_width'     => '100',
			'submit_actions'   => array( 'save-to-database', 'wp_pro_member' ),
			'wppm_email_field' => 'email',
			'wppm_name_field'  => 'name',
			'wppm_hide_selector' => '',
			'success_message'  => 'Thank you. Your details have been received.',
			'custom_messages'  => 'yes',
			'_css_classes'     => 'rl-mpform',
			'_title'           => 'Member form (WP Pro Member)',
		)
	);
}
/** Adds the form to the footer that is already on the site (nothing else in it changes) and fills in WP Pro Member's texts if they are still its defaults. */
function rls_member_setup() {
	$ids = (array) get_option( 'rls_ids', array() );
	$id  = ! empty( $ids['footer'] ) ? (int) $ids['footer'] : 0;
	$raw = $id ? get_post_meta( $id, '_elementor_data', true ) : '';
	$d   = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! $d ) {
		return new WP_Error( 'rls_footer', 'The RatiLanna footer was not found.', array( 'status' => 500 ) );
	}
	$added = false;
	if ( false === strpos( wp_json_encode( $d ), 'rl-mpform' ) ) {
		$put = function ( &$list ) use ( &$put, &$added ) {
			foreach ( $list as $i => &$e ) {
				if ( isset( $e['widgetType'] ) && 'rls-members' === $e['widgetType'] ) {
					array_splice( $list, $i + 1, 0, array( rls_member_form() ) );
					$added = true;
					return;
				}
				if ( ! $added && ! empty( $e['elements'] ) ) {
					$put( $e['elements'] );
				}
				if ( $added ) {
					return;
				}
			}
		};
		$put( $d );
		if ( ! $added ) {
			return new WP_Error( 'rls_footer', 'The Member Privileges panel is not in the footer.', array( 'status' => 500 ) );
		}
		$r = rls_save_doc( $id, $d );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	$set = array();
	if ( class_exists( 'WPMB_Settings' ) ) {
		$now  = (array) get_option( 'wppm_settings', array() );
		$def  = WPMB_Settings::defaults();
		$want = array(
			'booking_url'    => 'https://reservation.ratilannachiangmai.com/propertyibe2/?propertyId=416&onlineId=4&accesscode={code}',
			'booking_target' => '_blank',
			'heading'        => 'Welcome, {guest_name}',
			'message'        => 'Your member privileges are ready to enjoy when you book directly with RatiLanna.',
			'email_accent'   => '#7E2A22',
			'email_bg'       => '#F4F4F3',
		);
		foreach ( $want as $k => $v ) {
			if ( ! isset( $now[ $k ] ) || $now[ $k ] === $def[ $k ] ) {
				$now[ $k ] = $v;
				$set[]     = $k;
			}
		}
		if ( $set ) {
			update_option( 'wppm_settings', $now );
			WPMB_Settings::flush_cache();
		}
	}
	return array( 'form_added' => $added, 'texts_set' => $set, 'member_plugin' => class_exists( 'WPMB_Settings' ), 'code_set' => class_exists( 'WPMB_Settings' ) && WPMB_Settings::has_code() );
}
