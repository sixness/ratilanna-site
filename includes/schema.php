<?php
/**
 * What the pages say, told to WP Pro Hotel Schema: a room's beds, view and comforts, and the questions of the FAQ section.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'wpphi_room_schema',
	function ( $node, $id ) {
		if ( ! is_array( $node ) || RLS_ROOM !== get_post_type( $id ) ) {
			return $node;
		}
		$have = array();
		foreach ( isset( $node['amenityFeature'] ) ? (array) $node['amenityFeature'] : array() as $f ) {
			$have[ strtolower( $f['name'] ) ] = $f;
		}
		$add = function ( $name ) use ( &$have ) {
			$name = trim( wp_strip_all_tags( $name ) );
			$k    = strtolower( $name );
			if ( '' !== $name && ! isset( $have[ $k ] ) ) {
				$have[ $k ] = array( '@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => true );
			}
		};
		foreach ( rls_room_specs( $id ) as $p ) {
			$n = strtolower( $p[0] );
			if ( 0 === strpos( $n, 'bed' ) && empty( $node['bed'] ) ) {
				$beds = array();
				$list = preg_split( '/\s+or\s+|\s*\/\s*/i', trim( $p[1] ) );
				foreach ( $list as $b ) {
					$b = trim( $b );
					if ( '' !== $b ) {
						$beds[] = array( '@type' => 'BedDetails', 'typeOfBed' => preg_match( '/\bbeds?$/i', $b ) || ! preg_match( '/\bbeds?$/i', $p[1] ) ? $b : $b . ' Bed' );
					}
				}
				if ( $beds ) {
					$node['bed'] = $beds;
				}
			} elseif ( 'view' === $n ) {
				$add( $p[1] );
			}
		}
		foreach ( array( 'rls_am1', 'rls_am2', 'rls_am3' ) as $k ) {
			foreach ( rls_pairs( rls_rv( $id, $k ) ) as $l ) { // "Name | drawing": only the name
				$add( $l[0] );
			}
		}
		if ( $have ) {
			$node['amenityFeature'] = array_values( $have );
		}
		return $node;
	},
	10,
	2
);

/** Questions shown on the page join the plugin's one FAQPage. $items: rows with q and a. */
function rls_faq_schema( $items ) {
	if ( ! class_exists( 'WPPHI_Schema' ) || ! method_exists( 'WPPHI_Schema', 'add_faq' ) ) {
		return;
	}
	$out = array();
	foreach ( (array) $items as $r ) {
		$q = isset( $r['q'] ) ? trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $r['q'] ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
		$a = isset( $r['a'] ) ? trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $r['a'] ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
		if ( '' !== $q && '' !== $a ) {
			$out[] = array( 'question' => $q, 'answer' => $a );
		}
	}
	if ( $out ) {
		WPPHI_Schema::add_faq( $out );
	}
}

// The list page has a FAQ of its own, so it needs an address of its own.
add_filter(
	'wpphi_faq_schema',
	function ( $faq ) {
		$u = is_post_type_archive( RLS_ROOM ) ? get_post_type_archive_link( RLS_ROOM ) : '';
		if ( $u && is_array( $faq ) ) {
			$faq['@id'] = $u . '#faq';
		}
		return $faq;
	}
);
