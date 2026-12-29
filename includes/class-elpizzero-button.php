<?php
/**
 * The buttons: block, shortcode and floating button.
 *
 * @package elpizzero
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the "Order" and "Book a table" buttons.
 */
class Elpizzero_Button {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_footer', array( __CLASS__, 'floating' ) );
	}

	/**
	 * Registers assets, block and shortcode. WordPress loads the Spanish texts in /languages by itself.
	 */
	public static function register() {
		wp_register_style( 'elpizzero-front', ELPIZZERO_URL . 'assets/css/front.css', array(), ELPIZZERO_VERSION );
		wp_register_script( 'elpizzero-front', ELPIZZERO_URL . 'assets/js/front.js', array(), ELPIZZERO_VERSION, true );
		wp_localize_script(
			'elpizzero-front',
			'elpizzeroTexts',
			array(
				'close'    => __( 'Close', 'elpizzero' ),
				'loading'  => __( 'Loading the menu…', 'elpizzero' ),
				'fallback' => __( 'Menu not showing? Open it in a new tab', 'elpizzero' ),
			)
		);

		register_block_type( ELPIZZERO_DIR . 'blocks/order-button', array( 'render_callback' => array( __CLASS__, 'block' ) ) );
		wp_set_script_translations( 'elpizzero-order-button-editor-script', 'elpizzero', ELPIZZERO_DIR . 'languages' );
		add_shortcode( 'elpizzero_carta', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Block output.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$html = self::html( $attributes['action'] ?? 'order', $attributes['text'] ?? '' );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Shortcode: [elpizzero_carta action="order|reserve|both" text="Order"].
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'action' => 'order',
				'text'   => '',
			),
			$atts,
			'elpizzero_carta'
		);
		return self::html( $atts['action'], $atts['text'] );
	}

	/**
	 * Floating button on every page, if the administrator turned it on.
	 */
	public static function floating() {
		$settings = Elpizzero_Menu::settings();
		if ( ! in_array( $settings['floating'], array( 'mobile', 'all' ), true ) || '' === $settings['menu_url'] ) {
			return;
		}
		$class = 'elpizzero-floating' . ( 'mobile' === $settings['floating'] ? ' elpizzero-floating-mobile' : '' );
		echo '<div class="' . esc_attr( $class ) . '">' . wp_kses_post( self::html( $settings['reserve'] ? 'both' : 'order', '' ) ) . '</div>';
	}

	/**
	 * Buttons ready to print. Every value is escaped here.
	 *
	 * @param string $action "order", "reserve" or "both".
	 * @param string $text   Text for a single button. Empty: the one in the settings.
	 * @return string
	 */
	public static function html( $action, $text ) {
		$settings = Elpizzero_Menu::settings();
		if ( '' === $settings['menu_url'] ) {
			return current_user_can( 'manage_options' )
				? '<p class="elpizzero-hint">' . esc_html__( 'Only you can see this: add your menu in “Menu and orders” to show the button.', 'elpizzero' ) . '</p>'
				: '';
		}

		$action  = in_array( $action, array( 'order', 'reserve', 'both' ), true ) ? $action : 'order';
		$actions = 'both' === $action ? array( 'order', 'reserve' ) : array( $action );
		$embed   = Elpizzero_Menu::can_embed( $settings );
		$text    = 'both' === $action ? '' : sanitize_text_field( $text );
		$color   = sanitize_hex_color( $settings['color'] );
		$color   = $color ? $color : '#b4451f';

		wp_enqueue_style( 'elpizzero-front' );
		if ( $embed ) {
			wp_enqueue_script( 'elpizzero-front' );
		}

		$html = '';
		foreach ( $actions as $one ) {
			$label = $text;
			if ( '' === $label ) {
				$label = $settings[ $one . '_text' ];
			}
			if ( '' === $label ) {
				$label = 'reserve' === $one ? __( 'Book a table', 'elpizzero' ) : __( 'Order', 'elpizzero' );
			}
			$html .= sprintf(
				'<a class="elpizzero-button elpizzero-%1$s" href="%2$s" target="_blank" rel="noopener" style="background-color:%3$s;color:%4$s"%5$s>%6$s</a>',
				esc_attr( $one ),
				esc_url( Elpizzero_Menu::link( $settings, $one ) ),
				esc_attr( $color ),
				esc_attr( self::text_color( $color ) ),
				$embed ? ' data-elpizzero-action="' . esc_attr( $one ) . '" data-elpizzero-src="' . esc_url( Elpizzero_Menu::link( $settings, $one, true ) ) . '"' : '',
				esc_html( $label )
			);
		}
		return '<span class="elpizzero-buttons">' . $html . '</span>';
	}

	/**
	 * Black or white, whichever reads better on the button color.
	 *
	 * @param string $hex Color as #rgb or #rrggbb.
	 * @return string
	 */
	public static function text_color( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$value  = hexdec( substr( $hex, 2 * $i, 2 ) ) / 255;
			$light += $weight * ( $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 ) );
		}
		return $light > 0.179 ? '#000000' : '#ffffff';
	}
}
