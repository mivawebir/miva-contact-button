<?php
/**
 * Plugin Name:       Miva Contact Button – Floating Chat for WhatsApp, Telegram, Eitaa & Bale
 * Plugin URI:        https://mivaweb.ir/
 * Description:       Floating contact button for WhatsApp, Telegram, Instagram, Eitaa, Bale, Rubika, Soroush Plus, SMS and phone calls, in your brand color.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Miva Web
 * Author URI:        https://mivaweb.ir/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       miva-contact-button
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIVACB_VERSION', '1.2.0' );
define( 'MIVACB_FILE', __FILE__ );
define( 'MIVACB_URL', plugin_dir_url( __FILE__ ) );
define( 'MIVACB_OPTION', 'mivacb_settings' );

/**
 * Channel definitions: key => [label, input type, placeholder, color].
 * input type: phone | user
 */
function mivacb_channels() {
	return array(
		'whatsapp'  => array( 'label' => __( 'WhatsApp', 'miva-contact-button' ), 'type' => 'phone', 'ph' => '09121234567', 'color' => '#25d366' ),
		'telegram'  => array( 'label' => __( 'Telegram', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#2aabee' ),
		'instagram' => array( 'label' => __( 'Instagram', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#e1306c' ),
		'eitaa'     => array( 'label' => __( 'Eitaa', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#f7931e' ),
		'bale'      => array( 'label' => __( 'Bale', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#00a383' ),
		'rubika'    => array( 'label' => __( 'Rubika', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#7b3fe4' ),
		'soroush'   => array( 'label' => __( 'Soroush Plus', 'miva-contact-button' ), 'type' => 'user', 'ph' => 'username', 'color' => '#1f6fd6' ),
		'sms'       => array( 'label' => __( 'SMS', 'miva-contact-button' ), 'type' => 'phone', 'ph' => '09121234567', 'color' => '#0f766e' ),
		'call'      => array( 'label' => __( 'Phone call', 'miva-contact-button' ), 'type' => 'phone', 'ph' => '02112345678', 'color' => '#334155' ),
	);
}

/** Site brand color: Elementor global "primary" if available, else a neutral dark. */
function mivacb_site_color() {
	$kit = (int) get_option( 'elementor_active_kit' );
	if ( $kit ) {
		$s = get_post_meta( $kit, '_elementor_page_settings', true );
		if ( is_array( $s ) && ! empty( $s['system_colors'] ) && is_array( $s['system_colors'] ) ) {
			foreach ( $s['system_colors'] as $c ) {
				if ( isset( $c['_id'], $c['color'] ) && 'primary' === $c['_id'] ) {
					$hex = sanitize_hex_color( $c['color'] );
					if ( $hex ) {
						return $hex;
					}
				}
			}
		}
	}
	return '#1f2937';
}

function mivacb_defaults() {
	return array(
		'enabled'    => 1,
		'position'   => 'right',
		'color'      => mivacb_site_color(),
		'icon_style' => 'brand',
		'label'      => __( 'Message us', 'miva-contact-button' ),
		'title'    => __( 'How can we help you?', 'miva-contact-button' ),
		'subtitle' => __( 'Choose one of the options below', 'miva-contact-button' ),
		'channels' => array(),
	);
}

function mivacb_get() {
	$o = get_option( MIVACB_OPTION, array() );
	return wp_parse_args( is_array( $o ) ? $o : array(), mivacb_defaults() );
}

/** Convert Persian/Arabic digits to Latin and keep only digits and leading +. */
function mivacb_clean_phone( $v ) {
	$v = str_replace(
		array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
		array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
		(string) $v
	);
	$plus = ( 0 === strpos( trim( $v ), '+' ) );
	$v    = preg_replace( '/\D+/', '', $v );
	return ( $plus && '' !== $v ) ? '+' . $v : $v;
}

/** Strip @, spaces and pasted URLs from a username. */
function mivacb_clean_user( $v ) {
	$v = trim( (string) $v );
	$v = preg_replace( '~^https?://[^/]+/~i', '', $v );
	$v = preg_replace( '~[?#].*$~', '', $v );
	$v = trim( $v, "/@ \t" );
	return preg_replace( '/[^A-Za-z0-9_.\-]/', '', $v );
}

/** International form for WhatsApp: 0912... -> 98912... */
function mivacb_intl( $phone ) {
	$p = ltrim( $phone, '+' );
	if ( 0 === strpos( $p, '00' ) ) {
		$p = substr( $p, 2 );
	} elseif ( 0 === strpos( $p, '0' ) ) {
		$p = '98' . substr( $p, 1 );
	} elseif ( 0 === strpos( $p, '9' ) && 10 === strlen( $p ) ) {
		$p = '98' . $p;
	}
	return $p;
}

function mivacb_link( $key, $val ) {
	switch ( $key ) {
		case 'whatsapp':
			return 'https://wa.me/' . mivacb_intl( $val );
		case 'telegram':
			return 'https://t.me/' . rawurlencode( $val );
		case 'instagram':
			return 'https://ig.me/m/' . rawurlencode( $val );
		case 'eitaa':
			return 'https://eitaa.com/' . rawurlencode( $val );
		case 'bale':
			return 'https://ble.ir/' . rawurlencode( $val );
		case 'rubika':
			return 'https://rubika.ir/' . rawurlencode( $val );
		case 'soroush':
			return 'https://splus.ir/' . rawurlencode( $val );
		case 'sms':
			return 'sms:' . $val;
		case 'call':
			return 'tel:' . $val;
	}
	return '';
}

/** Generic (non-brand) line icons. */
function mivacb_icon( $key ) {
	$p = array(
		'chat'      => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.2 3.6c-.5.4-1.3.1-1.3-.6V16A2.5 2.5 0 0 1 4 13.5z"/><path d="M8.5 9.5h.01M12 9.5h.01M15.5 9.5h.01" stroke-width="2.6"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'whatsapp'  => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9.3 8.7c.2-.4.6-.5.9-.2l.8 1.2c.2.3.1.6-.1.9l-.4.4a5 5 0 0 0 2.6 2.6l.4-.4c.3-.2.6-.3.9-.1l1.2.8c.3.3.2.7-.2.9-1 .7-2.3.6-3.9-.6a8 8 0 0 1-2.2-2.2c-1.2-1.6-1.3-2.9-.6-3.9z"/>',
		'telegram'  => '<path d="M21 4L3 11l6 2.2M21 4l-3 16-6.5-5M21 4L9 13.2v5.3l2.5-3.5"/>',
		'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01" stroke-width="2.6"/>',
		'eitaa'     => '<path d="M5 6.5A2.5 2.5 0 0 1 7.5 4h9A2.5 2.5 0 0 1 19 6.5v7a2.5 2.5 0 0 1-2.5 2.5H11l-4 3v-3h0a2 2 0 0 1-2-2z"/><path d="M9 9h6M9 12h4"/>',
		'bale'      => '<circle cx="12" cy="11" r="7.5"/><path d="M8.5 11.2l2.3 2.3 4.7-4.7"/><path d="M7 17l-1.5 3 3.5-1.4"/>',
		'rubika'    => '<path d="M12 3l7.8 4.5v9L12 21l-7.8-4.5v-9z"/><path d="M9 10.5h6M9 13.5h4"/>',
		'soroush'   => '<path d="M12 3.5a8.5 8.5 0 1 1-6.4 14.1L3.5 20.5l.9-3.6A8.5 8.5 0 0 1 12 3.5z"/><path d="M12 8v4l2.5 1.5"/>',
		'sms'       => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 6.5l8.5 6 8.5-6"/>',
		'call'      => '<path d="M6.6 3.5h2.6l1.4 4-2 1.3a11 11 0 0 0 6.6 6.6l1.3-2 4 1.4v2.6A2 2 0 0 1 18.4 19.6 16 16 0 0 1 4.4 5.6 2 2 0 0 1 6.6 3.5z"/>',
	);
	$d = isset( $p[ $key ] ) ? $p[ $key ] : $p['chat'];
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/** Allowed SVG markup for wp_kses(). */
function mivacb_svg_allowed() {
	$shape = array( 'd' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'cx' => true, 'cy' => true, 'r' => true, 'stroke-width' => true );
	return array(
		'svg'    => array( 'viewbox' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true, 'class' => true ),
		'path'   => $shape,
		'rect'   => $shape,
		'circle' => $shape,
	);
}

/** Print an icon, escaped. */
function mivacb_the_icon( $key ) {
	echo wp_kses( mivacb_icon( $key ), mivacb_svg_allowed() );
}

add_action( 'init', function () {
	load_plugin_textdomain( 'miva-contact-button', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/front.php';

register_activation_hook( __FILE__, function () {
	if ( false === get_option( MIVACB_OPTION ) ) {
		add_option( MIVACB_OPTION, mivacb_defaults() );
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=miva-contact-button' ) ) . '">' . esc_html__( 'Settings', 'miva-contact-button' ) . '</a>' );
	return $links;
} );
