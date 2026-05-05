<?php
/**
 * Plugin Name: Gradient Background
 * Description: Site-wide Three.js gradient (viewport-fixed on body).
 * Version: 3.1.1
 * Author: Simple Pixels
 * Text Domain: simple-pixels-gradient-background
 *
 * @package Simple_Pixels_Gradient_Background
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPGB_VERSION', '3.1.1' );
define( 'SPGB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SPGB_URL', plugin_dir_url( __FILE__ ) );

require_once SPGB_PATH . 'includes/settings.php';

/**
 * Front-end assets.
 */
function spgb_enqueue_assets() {
	if ( is_admin() ) {
		return;
	}

	$css_path = SPGB_PATH . 'assets/css/gradient-background.css';
	$js_path  = SPGB_PATH . 'assets/js/gradient-background.js';
	$vert     = SPGB_PATH . 'assets/shaders/gradient.wp.vert';
	$frag     = SPGB_PATH . 'assets/shaders/gradient.wp.frag';

	if ( ! is_readable( $css_path ) || ! is_readable( $js_path ) || ! is_readable( $vert ) || ! is_readable( $frag ) ) {
		return;
	}

	$vert_source = file_get_contents( $vert );
	$frag_source = file_get_contents( $frag );
	if ( false === $vert_source || false === $frag_source ) {
		return;
	}

	$o = spgb_get_options();

	$config = apply_filters(
		'spgb_gradient_background_config',
		array(
			'vert'                   => $vert_source,
			'frag'                   => $frag_source,
			'palette'                => spgb_palette_vectors(),
			'timeMultiplier'         => (float) $o['time_multiplier'],
			'scale'                  => (float) $o['scale'],
			'distortionIterations'   => (int) $o['distortion_iterations'],
			'distortionIntensity'    => (float) $o['distortion_intensity'],
		)
	);

	wp_enqueue_style(
		'spgb',
		SPGB_URL . 'assets/css/gradient-background.css',
		array(),
		SPGB_VERSION
	);

	wp_enqueue_script(
		'spgb',
		SPGB_URL . 'assets/js/gradient-background.js',
		array(),
		SPGB_VERSION,
		true
	);

	// wp_localize_script() casts every scalar to string before JSON encoding, so numbers
	// arrive as typeof "string" and the shader JS fell back to hard-coded defaults.
	$json = wp_json_encode(
		$config,
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
	if ( $json ) {
		wp_add_inline_script( 'spgb', 'window.spgbGradient=' . $json . ';', 'before' );
	}
}
add_action( 'wp_enqueue_scripts', 'spgb_enqueue_assets' );

/**
 * Load gradient script as ES module (Three from three.module.js).
 *
 * @param string $tag    HTML script tag.
 * @param string $handle Script handle.
 * @param string $src    Source URL.
 * @return string
 */
function spgb_script_loader_tag( $tag, $handle, $src ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
	if ( 'spgb' !== $handle ) {
		return $tag;
	}
	if ( preg_match( '/\stype\s*=/', $tag ) ) {
		return preg_replace( '/\stype\s*=\s*([\'"])[^\'"]*\\1/', ' type="module"', $tag, 1 );
	}
	return str_replace( '<script ', '<script type="module" ', $tag );
}
add_filter( 'script_loader_tag', 'spgb_script_loader_tag', 10, 3 );

/**
 * Body / HTML classes for global gradient layout CSS.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function spgb_body_class( $classes ) {
	if ( is_admin() ) {
		return $classes;
	}
	$classes[] = 'spgb-gradient-active';
	return $classes;
}
add_filter( 'body_class', 'spgb_body_class' );

/**
 * Append a class on &lt;html&gt; (language_attributes() builds the attribute string inside the tag).
 *
 * @param string $output  Attribute string, e.g. lang="en-US".
 * @param string $_doctype html|xhtml (WordPress passes this; unused here).
 * @return string
 */
function spgb_html_class_language_attributes( $output, $_doctype = 'html' ) {
	if ( is_admin() ) {
		return $output;
	}
	if ( strpos( $output, 'spgb-gradient-active' ) !== false ) {
		return $output;
	}
	return trim( $output ) . ' class="spgb-gradient-active"';
}
add_filter( 'language_attributes', 'spgb_html_class_language_attributes', 10, 2 );
