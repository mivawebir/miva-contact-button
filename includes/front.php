<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Human-readable value under each channel name. */
function mivacb_display_value( $key, $val ) {
	$c = mivacb_channels();
	if ( 'phone' === $c[ $key ]['type'] ) {
		$v = ltrim( $val, '+' );
		if ( 0 === strpos( $v, '98' ) && strlen( $v ) === 12 ) {
			$v = '0' . substr( $v, 2 );
		}
		if ( 11 === strlen( $v ) && 0 === strpos( $v, '09' ) ) {
			$v = substr( $v, 0, 4 ) . ' ' . substr( $v, 4, 3 ) . ' ' . substr( $v, 7 );
		} elseif ( 11 === strlen( $v ) && 0 === strpos( $v, '0' ) ) {
			$v = substr( $v, 0, 3 ) . ' ' . substr( $v, 3, 4 ) . ' ' . substr( $v, 7 );
		}
		return $v;
	}
	return '@' . $val;
}

/** Build item list. $all = include empty channels (admin preview). */
function mivacb_items( $o = null, $all = false ) {
	$o     = $o ? $o : mivacb_get();
	$items = array();
	foreach ( mivacb_channels() as $key => $c ) {
		$val = isset( $o['channels'][ $key ] ) ? $o['channels'][ $key ] : '';
		if ( '' === $val && ! $all ) {
			continue;
		}
		$items[ $key ] = array(
			'label' => $c['label'],
			'color' => $c['color'],
			'url'   => '' !== $val ? mivacb_link( $key, $val ) : '#',
			'sub'   => '' !== $val ? mivacb_display_value( $key, $val ) : '',
			'empty' => '' === $val,
		);
	}
	return $items;
}

/** Pick black or white text for a background color. */
function mivacb_on_color( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return '#ffffff';
	}
	$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
	$lin = array_map( function ( $c ) {
		$c = $c / 255;
		return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}, $rgb );
	$l   = 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
	return $l > 0.45 ? '#111827' : '#ffffff';
}

function mivacb_render( $o, $items, $preview = false ) {
	$side  = ( 'left' === $o['position'] ) ? 'left' : 'right';
	$style = ( 'theme' === $o['icon_style'] ) ? 'theme' : 'brand';
	$count = 0;
	foreach ( $items as $it ) {
		$count += $it['empty'] ? 0 : 1;
	}
	$cls = 'mivacb mivacb--' . $side . ' mivacb--' . $style . ( $preview ? ' mivacb--preview is-open' : '' );
	?>
	<div class="<?php echo esc_attr( $cls ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" style="--mivacb-c:<?php echo esc_attr( $o['color'] ); ?>;--mivacb-on:<?php echo esc_attr( mivacb_on_color( $o['color'] ) ); ?>">
		<div class="mivacb__panel" id="mivacb-panel" role="dialog" aria-labelledby="mivacb-title"<?php echo $preview ? '' : ' hidden'; ?>>
			<div class="mivacb__head">
				<div class="mivacb__avatar"><?php mivacb_the_icon( 'chat' ); ?></div>
				<div class="mivacb__htxt">
					<strong id="mivacb-title" class="mivacb__title"><?php echo esc_html( $o['title'] ); ?></strong>
					<span class="mivacb__sub"<?php echo '' === $o['subtitle'] ? ' hidden' : ''; ?>><?php echo esc_html( $o['subtitle'] ); ?></span>
				</div>
			</div>
			<ul class="mivacb__list">
				<?php
				$i = 0;
				foreach ( $items as $key => $it ) :
					$ext = ( 0 === strpos( $it['url'], 'http' ) );
					?>
					<li style="--i:<?php echo (int) $i++; ?>" data-key="<?php echo esc_attr( $key ); ?>"<?php echo $it['empty'] ? ' hidden' : ''; ?>>
						<a class="mivacb__item" href="<?php echo esc_url( $it['url'], array( 'http', 'https', 'sms', 'tel' ) ); ?>"<?php echo $ext ? ' target="_blank" rel="noopener nofollow"' : ''; ?>>
							<span class="mivacb__ic" style="--b:<?php echo esc_attr( $it['color'] ); ?>"><?php mivacb_the_icon( $key ); ?></span>
							<span class="mivacb__txt">
								<span class="mivacb__lb"><?php echo esc_html( $it['label'] ); ?></span>
								<span class="mivacb__val" dir="ltr"><?php echo esc_html( $it['sub'] ); ?></span>
							</span>
							<svg class="mivacb__arr" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 6l-6 6 6 6"/></svg>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="mivacb__dock">
			<span class="mivacb__label"<?php echo '' === $o['label'] ? ' hidden' : ''; ?>><?php echo esc_html( $o['label'] ); ?></span>
			<button type="button" class="mivacb__btn" aria-expanded="<?php echo $preview ? 'true' : 'false'; ?>" aria-controls="mivacb-panel" aria-label="<?php esc_attr_e( 'Contact us', 'miva-contact-button' ); ?>"<?php echo $preview ? ' tabindex="-1"' : ''; ?>>
				<span class="mivacb__i mivacb__i--open"><?php mivacb_the_icon( 'chat' ); ?></span>
				<span class="mivacb__i mivacb__i--close"><?php mivacb_the_icon( 'close' ); ?></span>
			</button>
		</div>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	$o = mivacb_get();
	if ( empty( $o['enabled'] ) || ! mivacb_items( $o ) ) {
		return;
	}
	wp_enqueue_style( 'mivacb', MIVACB_URL . 'assets/front.css', array(), MIVACB_VERSION );
	wp_enqueue_script( 'mivacb', MIVACB_URL . 'assets/front.js', array(), MIVACB_VERSION, true );
} );

add_action( 'wp_footer', function () {
	$o = mivacb_get();
	if ( empty( $o['enabled'] ) ) {
		return;
	}
	$items = mivacb_items( $o );
	if ( ! $items ) {
		return;
	}
	mivacb_render( $o, $items );
}, 5 );
