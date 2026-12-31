<?php
/**
 * One generic widget: the fields come from tpl/schema.json, the markup from tpl/<name>.html.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Elementor\Controls_Manager;
use Elementor\Repeater;

abstract class RLS_Widget extends \Elementor\Widget_Base {
	const SLUG = '';

	private function def() {
		$s = rls_json( 'tpl/schema.json' );
		return $s[ static::SLUG ];
	}
	public function get_name() {
		return 'rls-' . static::SLUG;
	}
	public function get_title() {
		return 'RL ' . $this->def()['title'];
	}
	public function get_icon() {
		return 'eicon-site-identity';
	}
	public function get_categories() {
		return array( 'ratilanna' );
	}
	public function get_keywords() {
		return array( 'ratilanna', 'rl' );
	}
	protected function is_dynamic_content(): bool {
		return true;
	}

	private static function menus() {
		$o = array( '' => '—' );
		foreach ( wp_get_nav_menus() as $m ) {
			$o[ $m->slug ] = $m->name;
		}
		return $o;
	}

	/** Adds one field (sometimes two controls) to the widget or to a repeater. */
	private static function field( $to, $c, $rep ) {
		$k = $c['k'];
		$d = isset( $c['d'] ) ? $c['d'] : '';
		$b = array( 'label' => $c['l'], 'label_block' => true );
		$y = array( 'dynamic' => array( 'active' => true ) );
		switch ( $c['t'] ) {
			case 'img':
				$to->add_control( $k, $b + $y + array( 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => $d ? rls_seed_url( $d ) : '' ) ) );
				$to->add_control(
					$k . '_style',
					array(
						'label'       => $c['l'] . ': part to show',
						'type'        => Controls_Manager::TEXT,
						'default'     => isset( $c['pos'] ) ? $c['pos'] : '',
						'placeholder' => 'object-position:50% 50%',
						'label_block' => true,
					)
				);
				break;
			case 'file':
				$to->add_control( $k, $b + array( 'type' => Controls_Manager::MEDIA, 'media_types' => array( 'application/pdf' ), 'default' => array( 'url' => $d ? rls_seed_url( $d ) : '' ) ) );
				break;
			case 'area':
				$to->add_control( $k, $b + $y + array( 'type' => Controls_Manager::TEXTAREA, 'rows' => 5, 'default' => $d ) );
				break;
			case 'link':
				$to->add_control( $k, $b + $y + array( 'type' => Controls_Manager::TEXT, 'default' => $d ) );
				$to->add_control( $k . '_url', array( 'label' => $c['l'] . ': link', 'type' => Controls_Manager::URL, 'default' => array( 'url' => isset( $c['url'] ) ? $c['url'] : '' ), 'label_block' => true ) + $y );
				break;
			case 'url':
				$to->add_control( $k . '_url', $b + $y + array( 'type' => Controls_Manager::URL, 'default' => array( 'url' => '' ) ) );
				break;
			case 'menu':
				$to->add_control( $k, $b + array( 'type' => Controls_Manager::SELECT, 'options' => self::menus(), 'default' => $d ) );
				break;
			case 'sel':
				$to->add_control( $k, $b + array( 'type' => Controls_Manager::SELECT, 'options' => $c['o'], 'default' => (string) key( $c['o'] ) ) );
				break;
			default:
				$to->add_control( $k, $b + $y + array( 'type' => Controls_Manager::TEXT, 'default' => $d ) );
		}
	}

	/** Repeater rows from the design, in Elementor's shape. $img turns a photo name into a media value. */
	public static function rows( $c, $img ) {
		$out = array();
		foreach ( $c['d'] as $r ) {
			foreach ( $c['f'] as $f ) {
				$k = $f['k'];
				if ( 'img' === $f['t'] ) {
					$r[ $k ] = $img( $r[ $k ] );
					unset( $r[ $k . '_alt' ] );
				}
				if ( isset( $r[ $k . '_url' ] ) ) {
					$r[ $k . '_url' ] = array( 'url' => $r[ $k . '_url' ], 'is_external' => '', 'nofollow' => '' );
				}
			}
			$out[] = $r;
		}
		return $out;
	}

	protected function register_controls() {
		$d = $this->def();
		$this->start_controls_section( 'sec_main', array( 'label' => $d['title'] ) );
		foreach ( $d['c'] as $c ) {
			if ( 'rep' !== $c['t'] ) {
				self::field( $this, $c, false );
			}
		}
		$this->end_controls_section();
		$loop = isset( RLS_LOOPS[ static::SLUG ] );
		if ( $loop ) {
			$this->loop_controls( RLS_LOOPS[ static::SLUG ] );
		}
		foreach ( $d['c'] as $c ) {
			if ( 'rep' !== $c['t'] ) {
				continue;
			}
			$this->start_controls_section( 'sec_' . $c['k'], array( 'label' => $c['l'] . ( $loop ? ' (typed by hand)' : '' ) ) + ( $loop ? array( 'condition' => array( 'loop_source' => 'hand' ) ) : array() ) );
			$r = new Repeater();
			$t = '';
			foreach ( $c['f'] as $f ) {
				self::field( $r, $f, true );
				if ( in_array( $f['k'], array( 'title', 'q', 'cite', 'label', 'text' ), true ) && ( '' === $t || 'title' === $f['k'] ) ) {
					$t = $f['k'];
				}
			}
			$this->add_control(
				$c['k'],
				array(
					'type'        => Controls_Manager::REPEATER,
					'fields'      => $r->get_controls(),
					'default'     => self::rows(
						$c,
						function ( $n ) {
							return array( 'id' => '', 'url' => rls_seed_url( $n ) );
						}
					),
					'title_field' => '{{{ ' . $t . '.replace(/<[^>]+>/g,"") }}}',
				)
			);
			$this->end_controls_section();
		}
	}

	/** Where the cards come from: posts, or rows typed in the widget. */
	private function loop_controls( $l ) {
		$this->start_controls_section( 'sec_loop', array( 'label' => 'Loop: ' . $l['label'] ) );
		$this->add_control(
			'loop_source',
			array(
				'label'       => 'Source',
				'type'        => Controls_Manager::SELECT,
				'default'     => 'posts',
				'options'     => array( 'posts' => 'Post type: ' . $l['label'], 'hand' => 'Typed by hand here' ),
				'description' => 'With no published posts, the rows typed by hand are shown.',
			)
		);
		$if = array( 'condition' => array( 'loop_source' => 'posts' ) );
		$this->add_control( 'loop_count', $if + array( 'label' => 'How many (0 = all)', 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => $l['count'] ) );
		$this->add_control(
			'loop_order',
			$if + array(
				'label'   => 'Order by',
				'type'    => Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => array( 'menu_order' => 'Order number of the post', 'date' => 'Newest first', 'title' => 'Name A to Z' ),
			)
		);
		$this->add_control(
			'loop_pages',
			$if + array(
				'label'       => 'Link to each page',
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => 'Turn on once the single page template is ready. Until then a click says the page is in preparation.',
			)
		);
		if ( 'offers' === static::SLUG ) {
			$this->add_control( 'loop_btn', $if + array( 'label' => 'Button', 'type' => Controls_Manager::TEXT, 'default' => 'Book now' ) );
			$this->add_control( 'loop_btn_url', $if + array( 'label' => 'Button: link', 'type' => Controls_Manager::URL, 'default' => array( 'url' => '#book' ), 'description' => 'Used when the offer has no booking link of its own.' ) );
			$this->add_control( 'loop_link', $if + array( 'label' => 'Link', 'type' => Controls_Manager::TEXT, 'default' => 'View offer' ) );
		}
		$this->end_controls_section();
	}

	/** Swaps {{tokens}} for the fields' values. */
	private static function fill( $html, $fields, $s ) {
		$v = array();
		foreach ( $fields as $c ) {
			$k = $c['k'];
			$x = isset( $s[ $k ] ) ? $s[ $k ] : '';
			if ( 'img' === $c['t'] ) {
				$id  = ! empty( $x['id'] ) ? (int) $x['id'] : 0;
				$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
				$url = $url ? $url : ( ! empty( $x['url'] ) ? $x['url'] : '' );
				$v[ '{{' . $k . '.url}}' ]   = esc_url( $url );
				$v[ '{{' . $k . '.alt}}' ]   = esc_attr( $id ? (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) : '' );
				$v[ '{{' . $k . '.style}}' ] = esc_attr( safecss_filter_attr( isset( $s[ $k . '_style' ] ) ? $s[ $k . '_style' ] : '' ) );
			} elseif ( 'rep' !== $c['t'] && 'menu' !== $c['t'] ) {
				$v[ '{{' . $k . '}}' ] = is_scalar( $x ) ? wp_kses_post( $x ) : '';
			}
			if ( isset( $s[ $k . '_url' ] ) ) {
				$u = $s[ $k . '_url' ];
				$v[ 'href="{{' . $k . '.url}}"' ] = rls_href( ! empty( $u['url'] ) ? $u['url'] : '#', isset( $s[ $k ] ) && is_scalar( $s[ $k ] ) ? $s[ $k ] : '', ! empty( $u['is_external'] ) );
			}
		}
		return strtr( $html, $v );
	}

	/** Parts of the rooms pages that come from the room posts. */
	protected function extra( $s ) {
		if ( 0 === strpos( static::SLUG, 'xp' ) ) {
			return rls_xp_tokens( static::SLUG, $s );
		}
		if ( preg_match( '/^d[nd]/', static::SLUG ) ) {
			return rls_dn_tokens( static::SLUG, $s );
		}
		if ( 0 === strpos( static::SLUG, 'spa' ) ) {
			return rls_spa_tokens( static::SLUG, $s );
		}
		return preg_match( '/^r[md]/', static::SLUG ) ? rls_room_tokens( static::SLUG, $s ) : array();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$d    = $this->def();
		$n    = static::SLUG;
		$html = rls_tpl( $n );
		$var  = array( '{{_a}}' => esc_url( RLS_URL . 'assets/' ), '{{_home}}' => esc_url( home_url( '/' ) ) ) + $this->extra( $s );
		$ico  = rls_json( 'tpl/icons.json' );

		foreach ( $d['c'] as $c ) {
			if ( 'rep' !== $c['t'] ) {
				continue;
			}
			$items = isset( RLS_LOOPS[ $n ] ) ? rls_loop( $n, $s ) : array();
			if ( ! $items ) {
				$items = isset( $s[ $c['k'] ] ) && is_array( $s[ $c['k'] ] ) ? array_values( $s[ $c['k'] ] ) : array();
			}
			if ( in_array( $n, array( 'faq', 'dnfaq', 'spafaq' ), true ) ) {
				rls_faq_schema( $items );
			}
			if ( 'rooms' === $n ) {
				$j = array();
				foreach ( $items as $r ) {
					$id  = ! empty( $r['img']['id'] ) ? (int) $r['img']['id'] : 0;
					$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : ( isset( $r['img']['url'] ) ? $r['img']['url'] : '' );
					$j[] = array(
						'k'    => wp_strip_all_tags( $r['kick'] ),
						'n'    => wp_strip_all_tags( $r['title'] ),
						's'    => wp_strip_all_tags( $r['size'] ),
						'c'    => wp_strip_all_tags( $r['count'] ),
						't'    => wp_strip_all_tags( $r['text'] ),
						'cap'  => wp_strip_all_tags( $r['cap'] ),
						'img'  => esc_url_raw( $url ),
						'th'   => esc_url_raw( $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : $url ),
						'page' => ! empty( $r['link_url']['url'] ) ? esc_url_raw( $r['link_url']['url'] ) : '#',
					);
				}
				$var['{{_json}}'] = esc_attr( wp_json_encode( $j ) );
				foreach ( array( 'k', 'n', 's', 'c', 't' ) as $x ) {
					$var[ '{{_r' . $x . '}}' ] = $j ? esc_html( $j[0][ $x ] ) : '';
				}
				$var['{{_rtotal}}'] = sprintf( '%02d', count( $j ) );
				continue;
			}
			$a = '<!--[' . $c['k'] . ']-->';
			$z = '<!--[/' . $c['k'] . ']-->';
			$i = strpos( $html, $a );
			$e = strpos( $html, $z );
			if ( false === $i || false === $e ) {
				continue;
			}
			$one = substr( $html, $i + strlen( $a ), $e - $i - strlen( $a ) );
			$out = '';
			foreach ( $items as $x => $r ) {
				$w = array( '{{_c}}' => $x % 4 ? 'd' . ( $x % 4 ) : '', '{{_flow}}' => '', '{{_id}}' => '', '{{_icon}}' => '', '{{_n}}' => sprintf( '%02d', $x + 1 ) );
				if ( 'highlights' === $n ) {
					$w['{{_c}}'] = array( 'a', 'b', 'c' )[ $x % 3 ];
					if ( 0 === $x ) {
						$w['{{_flow}}'] = rls_tpl( '_flow' );
						$w['{{_id}}']   = ' id="dining"';
					} elseif ( 1 === $x ) {
						$w['{{_id}}'] = ' id="spa"';
					}
				} elseif ( 'reviews' === $n ) {
					$w['{{_c}}']    = $x ? '' : 'on';
					$w['{{_icon}}'] = ! empty( $r['icon'] ) ? '<svg aria-hidden="true"><use href="#' . esc_attr( $r['icon'] ) . '"/></svg>' : '';
				} elseif ( 'members' === $n || 'booking' === $n ) {
					$w['{{_icon}}'] = isset( $ico[ $r['icon'] ] ) ? $ico[ $r['icon'] ] : '';
				} elseif ( ! in_array( $n, array( 'intro', 'offers', 'rmheritage', 'dnland' ), true ) ) {
					$w['{{_c}}'] = '';
				}
				$out .= self::fill( strtr( $one, $w ), $c['f'], $r );
			}
			$html = substr( $html, 0, $i ) . $out . substr( $html, $e + strlen( $z ) );
			if ( 'reviews' === $n ) {
				$dots = '';
				foreach ( $items as $x => $r ) {
					$dots .= '<button type="button"' . ( $x ? '' : ' aria-current="true"' ) . ' aria-label="Review ' . ( $x + 1 ) . '"></button>';
				}
				$var['{{_dots}}'] = $dots;
			}
		}
		if ( 'header' === $n ) {
			$t                = rls_menu( isset( $s['menu'] ) ? $s['menu'] : '' );
			$var['{{_nav}}']  = rls_nav( $t );
			$var['{{_menu}}'] = rls_fold( $t );
		}
		if ( 'footer' === $n ) {
			foreach ( array( 'm1', 'm2' ) as $m ) {
				$l = '';
				foreach ( rls_menu( isset( $s[ $m ] ) ? $s[ $m ] : '' ) as $it ) {
					$l .= '<li>' . rls_link( $it ) . '</li>';
				}
				$var[ '{{_' . $m . '}}' ] = $l;
			}
			$var['{{_m3}}'] = implode( '', array_map( 'rls_link', rls_menu( isset( $s['m3'] ) ? $s['m3'] : '' ) ) );
		}
		echo strtr( self::fill( $html, $d['c'], $s ), $var ); // phpcs:ignore WordPress.Security.EscapeOutput -- every value is escaped in fill().
	}
}

/* Links ---------------------------------------------------------------- */

/** href="…" for a link. "#" means the page is not built yet: a click says so. */
function rls_href( $url, $name = '', $blank = false ) {
	if ( '#' === $url || '' === $url ) {
		return 'href="#" data-pending="' . esc_attr( wp_strip_all_tags( $name ) ) . '"';
	}
	if ( preg_match( '/^#table(?:=(.*))?$/', $url, $m ) ) { // opens the reservation panel, with this line chosen
		return 'href="#table" data-table="' . esc_attr( isset( $m[1] ) ? rls_plain( rawurldecode( $m[1] ) ) : '' ) . '"';
	}
	if ( preg_match( '/^#(treatment|spamenu)(?:=(.*))?$/', $url, $m ) ) {
		return rls_spa_href( $m[1], isset( $m[2] ) ? $m[2] : '' );
	}
	if ( '#' === $url[0] && ! is_front_page() && '#book' !== $url && 0 !== strpos( $url, '#cg-' ) ) {
		$url = home_url( '/' ) . $url;
	}
	return 'href="' . esc_url( $url ) . '"' . ( $blank ? ' target="_blank" rel="noopener"' : '' );
}
/** Is this menu item the page being looked at? */
function rls_menu_now( $m ) {
	return 'post_type_archive' === $m->type ? ( is_post_type_archive( $m->object ) || is_singular( $m->object ) ) : ( is_singular() && 'custom' !== $m->type && (int) $m->object_id === (int) get_queried_object_id() );
}
/** A WordPress menu as a two-level tree. */
function rls_menu( $slug ) {
	$tree = array();
	$all  = $slug ? wp_get_nav_menu_items( $slug ) : false;
	if ( ! $all ) {
		return $tree;
	}
	foreach ( $all as $m ) {
		if ( ! (int) $m->menu_item_parent ) {
			$tree[ $m->ID ] = array( 'n' => $m->title, 'u' => $m->url, 't' => $m->target, 'now' => rls_menu_now( $m ), 'sub' => array() );
		}
	}
	foreach ( $all as $m ) {
		$p = (int) $m->menu_item_parent;
		if ( $p && isset( $tree[ $p ] ) ) {
			$tree[ $p ]['sub'][] = array( 'n' => $m->title, 'u' => $m->url, 't' => $m->target, 'now' => rls_menu_now( $m ), 'sub' => array() );
		}
	}
	return array_values( $tree );
}
function rls_link( $p, $close = false ) {
	return '<a ' . rls_href( $p['u'], $p['n'], '_blank' === $p['t'] ) . ( $p['now'] ? ' aria-current="page"' : '' ) . ( $close ? ' data-close' : '' ) . '>' . wp_kses_post( $p['n'] ) . '</a>';
}
const RLS_CHEV = '<svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 4l4 4 4-4"/></svg>';
function rls_nav( $tree ) {
	$h = '<ul>';
	foreach ( $tree as $i => $p ) {
		if ( ! $p['sub'] ) {
			$h .= '<li>' . rls_link( $p ) . '</li>';
			continue;
		}
		$id    = 'nav-' . $i;
		$name  = esc_attr( wp_strip_all_tags( $p['n'] ) );
		$group = '#' === $p['u'] || '' === $p['u'];
		$h    .= '<li class="has">' . ( $group
			? '<button type="button" class="rl-t" aria-expanded="false" aria-controls="' . $id . '">' . wp_kses_post( $p['n'] ) . RLS_CHEV . '</button>'
			: rls_link( $p ) . '<button type="button" class="rl-t only" aria-expanded="false" aria-controls="' . $id . '" aria-label="Show pages in ' . $name . '">' . RLS_CHEV . '</button>' );
		$h    .= '<div class="rl-p" id="' . $id . '"><ul>';
		foreach ( $p['sub'] as $c ) {
			$h .= '<li>' . rls_link( $c ) . '</li>';
		}
		$h .= '</ul></div></li>';
	}
	return $h . '</ul>';
}
function rls_fold( $tree ) {
	$h    = '';
	$chev = str_replace( '<svg', '<svg stroke-width=".75"', RLS_CHEV );
	foreach ( $tree as $i => $p ) {
		$id    = 'menu-' . $i;
		$name  = esc_attr( wp_strip_all_tags( $p['n'] ) );
		$tg    = 'aria-expanded="false" aria-controls="' . $id . '"';
		$group = '#' === $p['u'] || '' === $p['u'];
		$h    .= '<li style="--i:' . $i . '"><div class="rlm-row">';
		if ( ! $p['sub'] ) {
			$h .= rls_link( $p, true );
		} elseif ( $group ) {
			$h .= '<button type="button" class="w" ' . $tg . '>' . wp_kses_post( $p['n'] ) . '</button><span class="tg" aria-hidden="true">' . $chev . '</span>';
		} else {
			$h .= rls_link( $p, true ) . '<button type="button" class="tg" ' . $tg . ' aria-label="Show pages in ' . $name . '">' . $chev . '</button>';
		}
		$h .= '</div>';
		if ( $p['sub'] ) {
			$h .= '<div class="rlm-s" id="' . $id . '"><ul>';
			foreach ( $p['sub'] as $c ) {
				$h .= '<li>' . rls_link( $c, true ) . '</li>';
			}
			$h .= '</ul></div>';
		}
		$h .= '</li>';
	}
	return $h;
}

class RLS_W_Intro extends RLS_Widget {
	const SLUG = 'intro';
}
class RLS_W_Day extends RLS_Widget {
	const SLUG = 'day';
}
class RLS_W_Rooms extends RLS_Widget {
	const SLUG = 'rooms';
}
class RLS_W_Highlights extends RLS_Widget {
	const SLUG = 'highlights';
}
class RLS_W_Reviews extends RLS_Widget {
	const SLUG = 'reviews';
}
class RLS_W_Offers extends RLS_Widget {
	const SLUG = 'offers';
}
class RLS_W_Maphead extends RLS_Widget {
	const SLUG = 'maphead';
}
class RLS_W_Mapfoot extends RLS_Widget {
	const SLUG = 'mapfoot';
}
class RLS_W_Sechead extends RLS_Widget {
	const SLUG = 'sechead';
}
class RLS_W_Faq extends RLS_Widget {
	const SLUG = 'faq';
}
class RLS_W_Herotext extends RLS_Widget {
	const SLUG = 'herotext';
}
class RLS_W_Closing extends RLS_Widget {
	const SLUG = 'closing';
}
class RLS_W_Header extends RLS_Widget {
	const SLUG = 'header';
}
class RLS_W_Footer extends RLS_Widget {
	const SLUG = 'footer';
}
class RLS_W_Members extends RLS_Widget {
	const SLUG = 'members';
}
class RLS_W_Booking extends RLS_Widget {
	const SLUG = 'booking';
}
class RLS_W_Rmhero extends RLS_Widget {
	const SLUG = 'rmhero';
}
class RLS_W_Rmintro extends RLS_Widget {
	const SLUG = 'rmintro';
}
class RLS_W_Rmlist extends RLS_Widget {
	const SLUG = 'rmlist';
}
class RLS_W_Rmheritage extends RLS_Widget {
	const SLUG = 'rmheritage';
}
class RLS_W_Rmfinder extends RLS_Widget {
	const SLUG = 'rmfinder';
}
class RLS_W_Rdhero extends RLS_Widget {
	const SLUG = 'rdhero';
}
class RLS_W_Rdover extends RLS_Widget {
	const SLUG = 'rdover';
}
class RLS_W_Rdgal extends RLS_Widget {
	const SLUG = 'rdgal';
}
class RLS_W_Rddet extends RLS_Widget {
	const SLUG = 'rddet';
}
class RLS_W_Rdhil extends RLS_Widget {
	const SLUG = 'rdhil';
}
class RLS_W_Rdalso extends RLS_Widget {
	const SLUG = 'rdalso';
}
class RLS_W_Xphero extends RLS_Widget {
	const SLUG = 'xphero';
}
class RLS_W_Xpintro extends RLS_Widget {
	const SLUG = 'xpintro';
}
class RLS_W_Xptabs extends RLS_Widget {
	const SLUG = 'xptabs';
}
class RLS_W_Xphotel extends RLS_Widget {
	const SLUG = 'xphotel';
}
class RLS_W_Xpboat extends RLS_Widget {
	const SLUG = 'xpboat';
}
class RLS_W_Xpcity extends RLS_Widget {
	const SLUG = 'xpcity';
}
class RLS_W_Xpseason extends RLS_Widget {
	const SLUG = 'xpseason';
}
class RLS_W_Xpplan extends RLS_Widget {
	const SLUG = 'xpplan';
}
class RLS_W_Dnhero extends RLS_Widget {
	const SLUG = 'dnhero';
}
class RLS_W_Dness extends RLS_Widget {
	const SLUG = 'dness';
}
class RLS_W_Dnland extends RLS_Widget {
	const SLUG = 'dnland';
}
class RLS_W_Dntab extends RLS_Widget {
	const SLUG = 'dntab';
}
class RLS_W_Dnduo extends RLS_Widget {
	const SLUG = 'dnduo';
}
class RLS_W_Dnbey extends RLS_Widget {
	const SLUG = 'dnbey';
}
class RLS_W_Dnsea extends RLS_Widget {
	const SLUG = 'dnsea';
}
class RLS_W_Dnrom extends RLS_Widget {
	const SLUG = 'dnrom';
}
class RLS_W_Dnfaq extends RLS_Widget {
	const SLUG = 'dnfaq';
}
class RLS_W_Ddhero extends RLS_Widget {
	const SLUG = 'ddhero';
}
class RLS_W_Ddintro extends RLS_Widget {
	const SLUG = 'ddintro';
}
class RLS_W_Ddfacts extends RLS_Widget {
	const SLUG = 'ddfacts';
}
class RLS_W_Ddcards extends RLS_Widget {
	const SLUG = 'ddcards';
}
class RLS_W_Ddmenu extends RLS_Widget {
	const SLUG = 'ddmenu';
}
class RLS_W_Ddstory extends RLS_Widget {
	const SLUG = 'ddstory';
}
class RLS_W_Ddeve extends RLS_Widget {
	const SLUG = 'ddeve';
}
class RLS_W_Ddalso extends RLS_Widget {
	const SLUG = 'ddalso';
}
class RLS_W_Table extends RLS_Widget {
	const SLUG = 'table';
}
class RLS_W_Spahero extends RLS_Widget {
	const SLUG = 'spahero';
}
class RLS_W_Spawis extends RLS_Widget {
	const SLUG = 'spawis';
}
class RLS_W_Sparose extends RLS_Widget {
	const SLUG = 'sparose';
}
class RLS_W_Spaheal extends RLS_Widget {
	const SLUG = 'spaheal';
}
class RLS_W_Spadisc extends RLS_Widget {
	const SLUG = 'spadisc';
}
class RLS_W_Spafaq extends RLS_Widget {
	const SLUG = 'spafaq';
}
class RLS_W_Spaexp extends RLS_Widget {
	const SLUG = 'spaexp';
}
class RLS_W_Spavisit extends RLS_Widget {
	const SLUG = 'spavisit';
}
class RLS_W_Spapanel extends RLS_Widget {
	const SLUG = 'spapanel';
}
class RLS_W_Spamenu extends RLS_Widget {
	const SLUG = 'spamenu';
}
function rls_widget_classes() {
	return array( 'RLS_W_Spahero', 'RLS_W_Spawis', 'RLS_W_Sparose', 'RLS_W_Spaheal', 'RLS_W_Spadisc', 'RLS_W_Spafaq', 'RLS_W_Spaexp', 'RLS_W_Spavisit', 'RLS_W_Spapanel', 'RLS_W_Spamenu', 'RLS_W_Dnhero', 'RLS_W_Dness', 'RLS_W_Dnland', 'RLS_W_Dntab', 'RLS_W_Dnduo', 'RLS_W_Dnbey', 'RLS_W_Dnsea', 'RLS_W_Dnrom', 'RLS_W_Dnfaq', 'RLS_W_Ddhero', 'RLS_W_Ddintro', 'RLS_W_Ddfacts', 'RLS_W_Ddcards', 'RLS_W_Ddmenu', 'RLS_W_Ddstory', 'RLS_W_Ddeve', 'RLS_W_Ddalso', 'RLS_W_Table', 'RLS_W_Xphero', 'RLS_W_Xpintro', 'RLS_W_Xptabs', 'RLS_W_Xphotel', 'RLS_W_Xpboat', 'RLS_W_Xpcity', 'RLS_W_Xpseason', 'RLS_W_Xpplan', 'RLS_W_Rmhero', 'RLS_W_Rmintro', 'RLS_W_Rmlist', 'RLS_W_Rmheritage', 'RLS_W_Rmfinder', 'RLS_W_Rdhero', 'RLS_W_Rdover', 'RLS_W_Rdgal', 'RLS_W_Rddet', 'RLS_W_Rdhil', 'RLS_W_Rdalso', 'RLS_W_Intro', 'RLS_W_Day', 'RLS_W_Rooms', 'RLS_W_Highlights', 'RLS_W_Reviews', 'RLS_W_Offers', 'RLS_W_Maphead', 'RLS_W_Mapfoot', 'RLS_W_Sechead', 'RLS_W_Faq', 'RLS_W_Herotext', 'RLS_W_Closing', 'RLS_W_Header', 'RLS_W_Footer', 'RLS_W_Members', 'RLS_W_Booking' );
}
