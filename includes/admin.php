<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Floating Contact Button', 'miva-contact-button' ),
		__( 'Contact Button', 'miva-contact-button' ),
		'manage_options',
		'miva-contact-button',
		'mivacb_render_page',
		'dashicons-format-chat',
		81
	);
} );

add_action( 'admin_init', function () {
	register_setting( 'mivacb_group', MIVACB_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'mivacb_sanitize',
		'default'           => mivacb_defaults(),
	) );
} );

function mivacb_sanitize( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$out = mivacb_defaults();

	$out['enabled']    = empty( $in['enabled'] ) ? 0 : 1;
	$out['position']   = ( isset( $in['position'] ) && 'left' === $in['position'] ) ? 'left' : 'right';
	$out['icon_style'] = ( isset( $in['icon_style'] ) && 'theme' === $in['icon_style'] ) ? 'theme' : 'brand';
	$color             = isset( $in['color'] ) ? sanitize_hex_color( $in['color'] ) : '';
	$out['color']      = $color ? $color : mivacb_site_color();
	foreach ( array( 'title', 'subtitle', 'label' ) as $f ) {
		$out[ $f ] = isset( $in[ $f ] ) ? sanitize_text_field( wp_unslash( $in[ $f ] ) ) : '';
	}

	$out['channels'] = array();
	foreach ( mivacb_channels() as $key => $c ) {
		$raw = isset( $in['channels'][ $key ] ) ? wp_unslash( $in['channels'][ $key ] ) : '';
		$val = ( 'phone' === $c['type'] ) ? mivacb_clean_phone( $raw ) : mivacb_clean_user( $raw );
		if ( '' !== $val ) {
			$out['channels'][ $key ] = $val;
		}
	}
	return $out;
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_miva-contact-button' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'mivacb', MIVACB_URL . 'assets/front.css', array(), MIVACB_VERSION );
	wp_enqueue_style( 'mivacb-admin', MIVACB_URL . 'assets/admin.css', array( 'mivacb' ), MIVACB_VERSION );
	wp_enqueue_script( 'mivacb-admin', MIVACB_URL . 'assets/admin.js', array( 'wp-color-picker' ), MIVACB_VERSION, true );
} );

function mivacb_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o    = mivacb_get();
	$name = MIVACB_OPTION;
	$site = mivacb_site_color();
	?>
	<div class="wrap mivacb-wrap">
		<h1><?php esc_html_e( 'Floating Contact Button', 'miva-contact-button' ); ?></h1>
		<p class="mivacb-lead"><?php esc_html_e( 'Every channel you fill in appears in the panel. Changes show up in the preview right away.', 'miva-contact-button' ); ?></p>

		<div class="mivacb-layout">
			<form method="post" action="options.php" class="mivacb-form">
				<?php settings_fields( 'mivacb_group' ); ?>

				<div class="mivacb-card">
					<h2><?php esc_html_e( 'Color and appearance', 'miva-contact-button' ); ?></h2>

					<div class="mivacb-row">
						<label for="mivacb-color"><?php esc_html_e( 'Brand color', 'miva-contact-button' ); ?></label>
						<div>
							<input type="text" id="mivacb-color" class="mivacb-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $o['color'] ); ?>" data-default-color="<?php echo esc_attr( $site ); ?>">
							<p class="description"><?php esc_html_e( 'Enter your brand color (e.g. #0a7cff). Text on the button switches to white or black automatically to stay readable.', 'miva-contact-button' ); ?></p>
						</div>
					</div>

					<div class="mivacb-row">
						<span class="mivacb-rl"><?php esc_html_e( 'Icon colors', 'miva-contact-button' ); ?></span>
						<div class="mivacb-seg">
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[icon_style]" value="brand" <?php checked( $o['icon_style'], 'brand' ); ?>><span><?php esc_html_e( 'Each app\'s color', 'miva-contact-button' ); ?></span></label>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[icon_style]" value="theme" <?php checked( $o['icon_style'], 'theme' ); ?>><span><?php esc_html_e( 'All in brand color', 'miva-contact-button' ); ?></span></label>
						</div>
					</div>

					<div class="mivacb-row">
						<span class="mivacb-rl"><?php esc_html_e( 'Button position', 'miva-contact-button' ); ?></span>
						<div class="mivacb-seg">
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="right" <?php checked( $o['position'], 'right' ); ?>><span><?php esc_html_e( 'Bottom right', 'miva-contact-button' ); ?></span></label>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="left" <?php checked( $o['position'], 'left' ); ?>><span><?php esc_html_e( 'Bottom left', 'miva-contact-button' ); ?></span></label>
						</div>
					</div>

					<div class="mivacb-row">
						<label for="mivacb-label"><?php esc_html_e( 'Button label', 'miva-contact-button' ); ?></label>
						<div>
							<input type="text" id="mivacb-label" class="regular-text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $o['label'] ); ?>">
							<p class="description"><?php esc_html_e( 'Shown next to the button on desktop. Leave empty to show only the button.', 'miva-contact-button' ); ?></p>
						</div>
					</div>

					<div class="mivacb-row">
						<label for="mivacb-title"><?php esc_html_e( 'Panel title', 'miva-contact-button' ); ?></label>
						<input type="text" id="mivacb-title" class="regular-text" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>">
					</div>
					<div class="mivacb-row">
						<label for="mivacb-subtitle"><?php esc_html_e( 'Panel subtitle', 'miva-contact-button' ); ?></label>
						<input type="text" id="mivacb-subtitle" class="regular-text" name="<?php echo esc_attr( $name ); ?>[subtitle]" value="<?php echo esc_attr( $o['subtitle'] ); ?>">
					</div>
					<div class="mivacb-row">
						<span class="mivacb-rl"><?php esc_html_e( 'Display', 'miva-contact-button' ); ?></span>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $o['enabled'], 1 ); ?>> <?php esc_html_e( 'Show the button on the site', 'miva-contact-button' ); ?></label>
					</div>
				</div>

				<div class="mivacb-card">
					<h2><?php esc_html_e( 'Contact channels', 'miva-contact-button' ); ?></h2>
					<div class="mivacb-grid">
						<?php foreach ( mivacb_channels() as $key => $c ) :
							$val = isset( $o['channels'][ $key ] ) ? $o['channels'][ $key ] : '';
							$id  = 'mivacb-ch-' . $key;
							?>
							<div class="mivacb-field">
								<label for="<?php echo esc_attr( $id ); ?>">
									<span class="mivacb-ic" style="background:<?php echo esc_attr( $c['color'] ); ?>"><?php mivacb_the_icon( $key ); ?></span>
									<?php echo esc_html( $c['label'] ); ?>
									<small><?php echo 'phone' === $c['type'] ? esc_html__( 'Number', 'miva-contact-button' ) : esc_html__( 'Username', 'miva-contact-button' ); ?></small>
								</label>
								<input type="text" dir="ltr" id="<?php echo esc_attr( $id ); ?>" data-key="<?php echo esc_attr( $key ); ?>" data-type="<?php echo esc_attr( $c['type'] ); ?>" name="<?php echo esc_attr( $name ); ?>[channels][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $val ); ?>" placeholder="<?php echo esc_attr( $c['ph'] ); ?>">
							</div>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Enter usernames without @; a full profile link also works. Phone numbers can use Persian or English digits.', 'miva-contact-button' ); ?></p>
				</div>

				<?php submit_button( __( 'Save settings', 'miva-contact-button' ) ); ?>
			</form>

			<aside class="mivacb-preview-col">
				<div class="mivacb-preview-box">
					<span class="mivacb-preview-tag"><?php esc_html_e( 'Preview', 'miva-contact-button' ); ?></span>
					<?php mivacb_render( $o, mivacb_items( $o, true ), true ); ?>
				</div>
			</aside>
		</div>
	</div>
	<?php
}
