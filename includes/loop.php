<?php
/**
 * Home's rooms viewer and offers, read from the post types Accommodation and Offers.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RLS_LOOPS = array(
	'rooms'  => array( 'type' => 'accommodation', 'label' => 'Accommodation', 'count' => 0 ),
	'offers' => array( 'type' => 'offers', 'label' => 'Offers', 'count' => 3 ),
);

/* The few details the design needs that the site's own ACF fields do not have. */
add_action(
	'acf/include_fields',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		$on = function ( $type ) {
			return array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $type ) ) );
		};
		acf_add_local_field_group(
			array(
				'key'      => 'group_rls_room',
				'title'    => 'Room on the Home page',
				'location' => $on( 'accommodation' ),
				'position' => 'side',
				'fields'   => array(
					array( 'key' => 'field_rls_room_type', 'name' => 'rls_room_type', 'label' => 'Room type', 'type' => 'text', 'instructions' => 'Small heading above the name, e.g. Deluxe or Suite. The short text comes from the Excerpt, the photo from the Featured image.' ),
					array( 'key' => 'field_rls_caption', 'name' => 'rls_caption', 'label' => 'Photo caption (optional)', 'type' => 'text' ),
				),
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_rls_offer',
				'title'    => 'Offer on the Home page',
				'location' => $on( 'offers' ),
				'position' => 'side',
				'fields'   => array(
					array( 'key' => 'field_rls_book_url', 'name' => 'rls_book_url', 'label' => 'Booking link (optional)', 'type' => 'url', 'instructions' => 'Where Book now goes. Empty = the booking bar. The text comes from the Excerpt, the photo from the Featured image.' ),
				),
			)
		);
	}
);

function rls_plain( $t ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) );
}

/** The posts as rows in the same shape as the widget's own repeater. */
function rls_loop( $n, $s ) {
	$l = RLS_LOOPS[ $n ];
	if ( ( isset( $s['loop_source'] ) && 'hand' === $s['loop_source'] ) || ! post_type_exists( $l['type'] ) ) {
		return array();
	}
	$by    = isset( $s['loop_order'] ) ? $s['loop_order'] : 'menu_order';
	$order = array( 'date' => array( 'date' => 'DESC' ), 'title' => array( 'title' => 'ASC' ) );
	$count = isset( $s['loop_count'] ) && '' !== $s['loop_count'] ? absint( $s['loop_count'] ) : $l['count'];
	$q     = new WP_Query(
		array(
			'post_type'           => $l['type'],
			'post_status'         => 'publish',
			'posts_per_page'      => $count ? $count : -1,
			'orderby'             => isset( $order[ $by ] ) ? $order[ $by ] : array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	$out = array();
	foreach ( $q->posts as $p ) {
		$m = function ( $k ) use ( $p ) {
			$v = get_post_meta( $p->ID, $k, true );
			return is_scalar( $v ) ? trim( (string) $v ) : '';
		};
		$r = array(
			'img'      => array( 'id' => (int) get_post_thumbnail_id( $p ), 'url' => '' ),
			'title'    => rls_plain( get_the_title( $p ) ),
			'text'     => rls_plain( $p->post_excerpt ),
			'link_url' => array( 'url' => ! empty( $s['loop_pages'] ) ? get_permalink( $p ) : '#' ),
		);
		if ( 'rooms' === $n ) {
			$size = $m( 'room_size' );
			$num  = $m( 'number__room' );
			$r   += array(
				'kick'  => $m( 'rls_room_type' ),
				'size'  => is_numeric( $size ) ? $size . ' m²' : $size,
				'count' => preg_match( '/^\d+/', $num, $x ) ? $x[0] : $num, // "26 Rooms" is shown as 26: the label says Rooms.
				'cap'   => $m( 'rls_caption' ),
			);
			if ( '' === $r['text'] ) {
				$r['text'] = wp_trim_words( rls_plain( $m( 'room_description' ) ), 22 );
			}
		} else {
			$own = $m( 'rls_book_url' );
			$r   = array(
				'title'   => esc_html( $r['title'] ),
				'text'    => esc_html( $r['text'] ),
				'btn'     => isset( $s['loop_btn'] ) ? $s['loop_btn'] : 'Book now',
				'btn_url' => $own ? array( 'url' => $own, 'is_external' => 'on' ) : ( ! empty( $s['loop_btn_url']['url'] ) ? $s['loop_btn_url'] : array( 'url' => '#book' ) ),
				'link'    => isset( $s['loop_link'] ) ? $s['loop_link'] : 'View offer',
			) + $r;
		}
		if ( ! $r['img']['id'] ) {
			$r['img']['url'] = \Elementor\Utils::get_placeholder_image_src(); // shows that the Featured image is missing
		}
		$out[] = $r;
	}
	return $out;
}

/** Makes the design's six rooms and three offers as posts, once. A post that already has the same name is left alone. */
function rls_seed_posts() {
	$sch  = rls_json( 'tpl/schema.json' );
	$old  = array( 'Deluxe Room' => 'Deluxe Garden Room', 'Deluxe Balcony' => 'Deluxe Balcony Room' );
	$made = array();
	$kept = array();
	foreach ( RLS_LOOPS as $n => $l ) {
		if ( ! post_type_exists( $l['type'] ) ) {
			return new WP_Error( 'rls_type', 'Post type ' . $l['type'] . ' is missing.', array( 'status' => 500 ) );
		}
		foreach ( $sch[ $n ]['c'] as $c ) {
			if ( 'rep' !== $c['t'] ) {
				continue;
			}
			foreach ( $c['d'] as $i => $r ) {
				$find = function ( $title, $status ) use ( $l ) {
					$f = get_posts( array( 'post_type' => $l['type'], 'title' => $title, 'post_status' => $status, 'numberposts' => 1, 'fields' => 'ids' ) );
					return $f ? (int) $f[0] : 0;
				};
				$is = $find( $r['title'], array( 'publish', 'draft', 'pending', 'private', 'future' ) );
				if ( $is ) {
					$kept[] = $is;
					continue;
				}
				$text = str_replace( array( '<br/> ', 'of Chiang Mai.' ), array( ' ', "of\u{00A0}Chiang\u{00A0}Mai." ), $r['text'] );
				$id   = wp_insert_post( array( 'post_type' => $l['type'], 'post_status' => 'publish', 'post_title' => $r['title'], 'post_excerpt' => $text, 'menu_order' => $i + 1 ), true );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$img = rls_media( $r['img'] );
				if ( $img['id'] ) {
					set_post_thumbnail( $id, $img['id'] );
				}
				if ( 'rooms' === $n ) {
					$f = array(
						'room_title'       => array( $r['title'], 'field_6a0dacc75e5f7' ),
						'room_description' => array( '<p>' . $r['text'] . '</p>', 'field_681dd6e0851e4' ),
						'room_size'        => array( (string) (int) $r['size'], 'field_681dd876e2d32' ),
						'number__room'     => array( $r['count'], 'field_6a6e668e26414' ),
						'rls_room_type'    => array( $r['kick'], 'field_rls_room_type' ),
						'rls_caption'      => array( $r['cap'], 'field_rls_caption' ),
					);
					// The photos of the same room in the earlier build (now in the trash).
					$was = $find( isset( $old[ $r['title'] ] ) ? $old[ $r['title'] ] : $r['title'], 'trash' );
					$pic = $was ? get_post_meta( $was, 'add_photo', true ) : '';
					if ( $pic && is_array( $pic ) ) {
						$f['add_photo'] = array( $pic, 'field_681dd75a851e5' );
					}
					foreach ( $f as $k => $v ) {
						update_post_meta( $id, $k, $v[0] );
						update_post_meta( $id, '_' . $k, $v[1] );
					}
				}
				$made[] = $id;
			}
		}
	}
	return array( 'made' => $made, 'kept' => $kept );
}
