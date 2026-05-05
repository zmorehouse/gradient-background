<?php
/**
 * Options and settings UI.
 *
 * @package Simple_Pixels_Gradient_Background
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option key. */
const SPGB_OPTION = 'spgb_options';

/**
 * @return array<string, mixed>
 */
function spgb_default_options() {
	return array(
		'color0'                 => '#f8e3e4',
		'color1'                 => '#f7d8d4',
		'color2'                 => '#f6f3f2',
		'color3'                 => '#f1f5fb',
		'time_multiplier'        => 0.2,
		'scale'                  => 1.0,
		'distortion_iterations'  => 5,
		'distortion_intensity'   => 0.3,
	);
}

/**
 * @return array<string, mixed>
 */
function spgb_get_options() {
	$saved    = get_option( SPGB_OPTION, array() );
	$merged   = wp_parse_args( is_array( $saved ) ? $saved : array(), spgb_default_options() );
	$defaults = spgb_default_options();
	foreach ( array_keys( $defaults ) as $key ) {
		if ( ! array_key_exists( $key, $merged ) ) {
			$merged[ $key ] = $defaults[ $key ];
		}
	}
	return $merged;
}

/**
 * @param string $hex #rrggbb
 * @return array{0:float,1:float,2:float}
 */
function spgb_hex_to_rgb_unit( $hex ) {
	$hex = sanitize_hex_color( $hex );
	if ( ! $hex || strlen( $hex ) !== 7 ) {
		return array( 1.0, 1.0, 1.0 );
	}
	$r = hexdec( substr( $hex, 1, 2 ) ) / 255.0;
	$g = hexdec( substr( $hex, 3, 2 ) ) / 255.0;
	$b = hexdec( substr( $hex, 5, 2 ) ) / 255.0;
	return array( $r, $g, $b );
}

/**
 * @param array<string, mixed> $input Raw POST.
 * @return array<string, mixed>
 */
function spgb_sanitize_options( $input ) {
	$defaults = spgb_default_options();
	if ( ! is_array( $input ) ) {
		return $defaults;
	}

	$out = array();

	foreach ( array( 'color0', 'color1', 'color2', 'color3' ) as $key ) {
		$raw = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
		$hex = sanitize_hex_color( $raw );
		$out[ $key ] = $hex ? $hex : $defaults[ $key ];
	}

	$out['time_multiplier'] = isset( $input['time_multiplier'] ) ? floatval( $input['time_multiplier'] ) : $defaults['time_multiplier'];
	$out['time_multiplier'] = max( 0.0, min( 2.0, $out['time_multiplier'] ) );

	$out['scale'] = isset( $input['scale'] ) ? floatval( $input['scale'] ) : $defaults['scale'];
	$out['scale'] = max( 0.1, min( 4.0, $out['scale'] ) );

	$out['distortion_iterations'] = isset( $input['distortion_iterations'] ) ? intval( $input['distortion_iterations'] ) : $defaults['distortion_iterations'];
	$out['distortion_iterations'] = max( 0, min( 14, $out['distortion_iterations'] ) );

	$out['distortion_intensity'] = isset( $input['distortion_intensity'] ) ? floatval( $input['distortion_intensity'] ) : $defaults['distortion_intensity'];
	$out['distortion_intensity'] = max( 0.0, min( 1.0, $out['distortion_intensity'] ) );

	return $out;
}

/**
 * @return array<int, array{0:float,1:float,2:float}>
 */
function spgb_palette_vectors() {
	$o = spgb_get_options();
	return array(
		spgb_hex_to_rgb_unit( $o['color0'] ),
		spgb_hex_to_rgb_unit( $o['color1'] ),
		spgb_hex_to_rgb_unit( $o['color2'] ),
		spgb_hex_to_rgb_unit( $o['color3'] ),
	);
}

function spgb_register_setting() {
	register_setting(
		'spgb',
		SPGB_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'spgb_sanitize_options',
			'default'           => spgb_default_options(),
		)
	);
}
add_action( 'admin_init', 'spgb_register_setting' );

function spgb_admin_menu() {
	add_options_page(
		__( 'Gradient Background', 'simple-pixels-gradient-background' ),
		__( 'Gradient Background', 'simple-pixels-gradient-background' ),
		'manage_options',
		'simple-pixels-gb',
		'spgb_render_settings_page'
	);
}
add_action( 'admin_menu', 'spgb_admin_menu' );

function spgb_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$o = spgb_get_options();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p>
			<?php esc_html_e( 'Draws one full-screen animated gradient behind the whole page (fixed canvas on body). Use Elementor section/page backgrounds for solid colours or images on top.', 'simple-pixels-gradient-background' ); ?>
		</p>

		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
			<?php settings_fields( 'spgb' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Colour 1', 'simple-pixels-gradient-background' ); ?></th>
					<td>
						<input name="<?php echo esc_attr( SPGB_OPTION ); ?>[color0]" type="color" value="<?php echo esc_attr( $o['color0'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colour 2', 'simple-pixels-gradient-background' ); ?></th>
					<td>
						<input name="<?php echo esc_attr( SPGB_OPTION ); ?>[color1]" type="color" value="<?php echo esc_attr( $o['color1'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colour 3', 'simple-pixels-gradient-background' ); ?></th>
					<td>
						<input name="<?php echo esc_attr( SPGB_OPTION ); ?>[color2]" type="color" value="<?php echo esc_attr( $o['color2'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colour 4', 'simple-pixels-gradient-background' ); ?></th>
					<td>
						<input name="<?php echo esc_attr( SPGB_OPTION ); ?>[color3]" type="color" value="<?php echo esc_attr( $o['color3'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spgb-time"><?php esc_html_e( 'Time multiplier', 'simple-pixels-gradient-background' ); ?></label></th>
					<td>
						<input id="spgb-time" name="<?php echo esc_attr( SPGB_OPTION ); ?>[time_multiplier]" type="number" step="0.05" min="0" max="2" value="<?php echo esc_attr( (string) $o['time_multiplier'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Animation speed (0 freezes shader time).', 'simple-pixels-gradient-background' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spgb-scale"><?php esc_html_e( 'UV scale', 'simple-pixels-gradient-background' ); ?></label></th>
					<td>
						<input id="spgb-scale" name="<?php echo esc_attr( SPGB_OPTION ); ?>[scale]" type="number" step="0.1" min="0.1" max="4" value="<?php echo esc_attr( (string) $o['scale'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spgb-iters"><?php esc_html_e( 'Distortion iterations', 'simple-pixels-gradient-background' ); ?></label></th>
					<td>
						<input id="spgb-iters" name="<?php echo esc_attr( SPGB_OPTION ); ?>[distortion_iterations]" type="number" step="1" min="0" max="14" value="<?php echo esc_attr( (string) $o['distortion_iterations'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="spgb-int"><?php esc_html_e( 'Distortion intensity', 'simple-pixels-gradient-background' ); ?></label></th>
					<td>
						<input id="spgb-int" name="<?php echo esc_attr( SPGB_OPTION ); ?>[distortion_intensity]" type="number" step="0.02" min="0" max="1" value="<?php echo esc_attr( (string) $o['distortion_intensity'] ); ?>" />
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
