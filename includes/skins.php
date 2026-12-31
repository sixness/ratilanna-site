<?php
/**
 * Skins for plugin widgets. Give the widget the CSS class, and its output takes the shape the design needs.
 *   rl-slider  Thumbnail Gallery Carousel (WP Pro Media Widgets): the opening picture
 *   rl-gal     Justified Media Carousel (WP Pro Media Widgets): the gallery
 *   rl-map     Interactive Map (WP Pro Media Widgets): the drawn city map
 *   rl-book    Reservation Form (Travelanium): the booking bar
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter(
	'elementor/widget/render_content',
	function ( $html, $w ) {
		$cls = ' ' . (string) $w->get_settings( '_css_classes' ) . ' ';
		$on  = function ( $c ) use ( $cls ) {
			return false !== strpos( $cls, ' ' . $c . ' ' );
		};
		$go = function ( $d ) {
			return '<svg class="chev" aria-hidden="true"><use href="#go-' . $d . '"/></svg>';
		};
		/* the arrow that follows the mouse: a plain line, 2px at any size */
		$fl = function ( $d ) {
			return '<svg class="chev flt" viewBox="0 0 128 128" aria-hidden="true"><path d="' . ( 'prev' === $d ? 'M77 36 49 64 77 92' : 'M51 36 79 64 51 92' ) . '"/></svg>';
		};
		switch ( $w->get_name() ) {
			case 'wppmw-gallery-carousel':
				if ( $on( 'rl-slider' ) ) {
					foreach ( array( 'prev', 'next' ) as $d ) {
						$html = preg_replace( '#(wppmw-gc__arrow--' . $d . '"[^>]*>(?:<span class="wppmw-gc__float">)?).*?((?:</span>)?</button>)#s', '$1' . $fl( $d ) . '$2', $html, 1 );
					}
				}
				break;
			case 'wpp-justified-carousel':
				if ( $on( 'rl-gal' ) ) {
					foreach ( array( 'prev', 'next' ) as $d ) {
						$html = preg_replace( '#(wppmw__arrow--' . $d . '"[^>]*>).*?(</button>)#s', '$1' . $go( $d ) . '$2', $html, 1 );
					}
					$html = preg_replace( '#(<div class="wppmw__dots"></div>.*?</button>)#s', '$1<button type="button" class="tl" data-view-gallery>' . esc_html__( 'View gallery', 'ratilanna-site' ) . '</button>', $html, 1 );
				}
				break;
			case 'wppmw-interactive-map':
				if ( $on( 'rl-map' ) ) {
					$html = rls_map_skin( $html, $go );
				}
				break;
		}
		return $html;
	},
	10,
	2
);

function rls_map_skin( $html, $go ) {
	$pins = rls_json( 'tpl/pins.json' );
	$html = preg_replace_callback(
		'#<button type="button" class="(wppmw-map__pin[^"]*)" style="([^"]*)"(.*?)aria-label="([^"]*)"(.*?)title="[^"]*">.*?</button>#s',
		function ( $m ) use ( $pins ) {
			$name = html_entity_decode( $m[4], ENT_QUOTES );
			$p    = isset( $pins[ $name ] ) ? $pins[ $name ] : array( 'id' => sanitize_title( $name ), 'cls' => 'cm-t', 'html' => '<b>' . esc_html( $name ) . '</b>' );
			return '<button type="button" class="' . $m[1] . ' ' . esc_attr( $p['cls'] ) . '" data-id="' . esc_attr( $p['id'] ) . '" style="' . $m[2] . '"' . $m[3] . 'aria-label="' . $m[4] . '"' . $m[5] . '>' . $p['html'] . '</button>';
		},
		$html
	);
	$html = preg_replace( '#<img[^>]*wppmw-map__img[^>]*>#', '', $html, 1 );
	$html = str_replace( '<div class="wppmw-map__stage">', '<div class="cm"><div class="cm-win"><div class="wppmw-map__stage cm-map pen" data-citymap>' . rls_tpl( '_mapextra' ), $html );
	$html = str_replace( '<div class="wppmw-map__card"', '</div>' . rls_tpl( '_mapafter' ) . '</div><div class="wppmw-map__card lx-side"', $html );
	foreach ( array( 'prev', 'next' ) as $d ) {
		$html = preg_replace( '#(wppmw-map__arrow--' . $d . '"[^>]*>).*?(</button>)#s', '$1' . $go( $d ) . '$2', $html, 1 );
	}
	$html = preg_replace( '#(class="wppmw-map__btn)(".*?>.*?)<svg.*?</svg>#s', '$1 tl$2', $html );
	return str_replace( array( 'class="wppmw-map__label"', 'class="wppmw-map__media"' ), array( 'class="wppmw-map__label label"', 'class="wppmw-map__media lx-ph"' ), $html );
}
