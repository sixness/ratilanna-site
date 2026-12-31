<?php
/**
 * Plugin Name: RatiLanna Site
 * Description: The RatiLanna Riverside design for Elementor: page sections as editable widgets, plus skins for WP Pro Media Widgets and the Travelanium booking form. Tools > RatiLanna Setup puts the Home page together.
 * Version: 1.10.0
 * Author: WP Pro Design
 * Plugin URI: https://github.com/sixness/ratilanna-site
 * Update URI: https://github.com/sixness/ratilanna-site
 * Requires PHP: 7.4
 * Text Domain: ratilanna-site
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
define( 'RLS_V', '1.10.0' );
define( 'RLS_FILE', __FILE__ );
define( 'RLS_REPO', 'sixness/ratilanna-site' );
define( 'RLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'RLS_URL', plugin_dir_url( __FILE__ ) );

function rls_json( $f ) {
	static $c = array();
	if ( ! isset( $c[ $f ] ) ) {
		$c[ $f ] = json_decode( file_get_contents( RLS_DIR . $f ), true );
	}
	return $c[ $f ];
}
function rls_tpl( $f ) {
	static $c = array();
	if ( ! isset( $c[ $f ] ) ) {
		$c[ $f ] = (string) file_get_contents( RLS_DIR . 'tpl/' . $f . '.html' );
	}
	return $c[ $f ];
}
/** The address of a design photo that came with the plugin. */
function rls_seed_url( $src ) {
	$m = rls_json( 'seed/files.json' );
	return isset( $m[ $src ] ) ? RLS_URL . 'seed/img/' . $m[ $src ] : rls_room_seed( $src );
}

require RLS_DIR . 'includes/updater.php';
require RLS_DIR . 'includes/loop.php';
require RLS_DIR . 'includes/rooms.php';
require RLS_DIR . 'includes/experiences.php';
require RLS_DIR . 'includes/dining.php';
require RLS_DIR . 'includes/spa.php';
require RLS_DIR . 'includes/terms.php';
require RLS_DIR . 'includes/schema.php';
require RLS_DIR . 'includes/skins.php';
require RLS_DIR . 'includes/setup.php';

/* The design brings its own base styles, so the theme's are not needed. */
add_filter( 'hello_elementor_enqueue_style', '__return_false' );
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );

add_action(
	'wp_enqueue_scripts',
	function () {
		$dep = wp_style_is( 'elementor-frontend', 'registered' ) ? array( 'elementor-frontend' ) : array();
		wp_enqueue_style( 'rls', RLS_URL . 'assets/' . rls_page_css() . '.css', $dep, RLS_V );
		wp_enqueue_script( 'rls-lenis', RLS_URL . 'assets/lenis.min.js', array(), '1.3.32', true );
		wp_enqueue_script( 'rls', RLS_URL . 'assets/site.js', array( 'rls-lenis' ), RLS_V, true );
		wp_localize_script( 'rls', 'RLS', array( 'city' => RLS_URL . 'assets/city.svg?v=' . RLS_V ) );
	},
	20
);
add_action(
	'wp_head',
	function () {
		foreach ( rls_json( 'assets/preload.json' ) as $f ) {
			echo '<link rel="preload" href="' . esc_url( RLS_URL . 'assets/fonts/' . $f ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	},
	2
);
/* Small drawings used by every section, the picture viewer and the phone booking bar. */
add_action(
	'wp_body_open',
	function () {
		echo rls_tpl( '_symbols' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'wp_footer',
	function () {
		echo ( 'site' === rls_page_css() ? rls_tpl( '_viewer' ) : '<div class="toast" role="status"></div>' ) . '<div class="mbook" data-mbook>' . ( rls_dn_bar() . rls_spa_bar() ? rls_dn_bar() . rls_spa_bar() : ( is_singular( RLS_ROOM ) ? '<span>' . esc_html( rls_plain( get_the_title() ) ) . '</span>' : '' ) . '<a class="btn solid" href="#book" data-book-link>' . ( is_singular( RLS_ROOM ) ? 'Book' : esc_html__( 'Book your stay', 'ratilanna-site' ) ) . '</a>' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/* Elementor: fonts in the font list (served from this plugin, not Google), and the section widgets. */
add_filter(
	'elementor/fonts/groups',
	function ( $g ) {
		return array( 'ratilanna' => 'RatiLanna' ) + $g;
	}
);
add_filter(
	'elementor/fonts/additional_fonts',
	function ( $f ) {
		foreach ( array( 'Sorts Mill Goudy', 'Halant', 'Karla' ) as $n ) {
			$f[ $n ] = 'ratilanna';
		}
		return $f;
	}
);
add_action(
	'elementor/elements/categories_registered',
	function ( $m ) {
		$m->add_category( 'ratilanna', array( 'title' => 'RatiLanna', 'icon' => 'eicon-home-heart' ) );
	}
);
add_action(
	'elementor/widgets/register',
	function ( $m ) {
		require_once RLS_DIR . 'includes/widgets.php';
		foreach ( rls_widget_classes() as $c ) {
			$m->register( new $c() );
		}
	}
);
