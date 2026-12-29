<?php
/**
 * Settings and the address of the restaurant menu.
 *
 * @package elpizzero
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the settings, cleans the menu address and checks it on request.
 */
class Elpizzero_Menu {

	const OPTION = 'elpizzero_settings';
	const HOME   = 'https://elpizzero.com/';

	/**
	 * Settings with their default values.
	 *
	 * @return array
	 */
	public static function settings() {
		$saved    = get_option( self::OPTION, array() );
		$defaults = array(
			'menu_url'     => '',
			'name'         => '',
			'allowed_host' => '',
			'order_text'   => '',
			'reserve_text' => '',
			'color'        => '#b4451f',
			'lang'         => '',
			'reserve'      => 0,
			'floating'     => 'none',
		);
		return array_merge( $defaults, is_array( $saved ) ? array_intersect_key( $saved, $defaults ) : array() );
	}

	/**
	 * Saves some settings and keeps the rest.
	 *
	 * @param array $changes Values that change, already sanitized.
	 */
	public static function update( array $changes ) {
		update_option( self::OPTION, array_merge( self::settings(), $changes ) );
	}

	/**
	 * Host name of this website.
	 *
	 * @return string
	 */
	public static function site_host() {
		return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/**
	 * Turns what the person wrote (a name or an address) into a clean menu address.
	 *
	 * @param string $input Name of the menu or full address.
	 * @return string Address ending in "/", or an empty string if it is not valid.
	 */
	public static function clean_url( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input || strlen( $input ) > 300 ) {
			return '';
		}

		// Without dots or slashes it is a name: "Mi Pizza" or "mi-pizza".
		if ( ! preg_match( '#[./:]#', $input ) ) {
			$slug = sanitize_title( $input );
			return preg_match( '/^[a-z0-9-]{1,80}$/', $slug ) ? self::HOME . 'r/' . $slug . '/' : '';
		}

		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $input ) ) {
			$input = 'https://' . $input;
		}
		$input = preg_replace( '#^http://#i', 'https://', $input );
		$parts = wp_parse_url( $input );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || isset( $parts['port'] ) || isset( $parts['user'] ) ) {
			return '';
		}
		$host = strtolower( $parts['host'] );
		if ( ! preg_match( '/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,23}$/', $host ) ) {
			return '';
		}
		$path = strtolower( trailingslashit( $parts['path'] ?? '/' ) );
		if ( ! preg_match( '#^/(r/[a-z0-9-]{1,80}/|carta/|menu/)?$#', $path ) ) {
			return '';
		}
		// The elpizzero home page is not a menu.
		if ( '/' === $path && preg_match( '/^(www\.)?elpizzero\.com$/', $host ) ) {
			return '';
		}
		return 'https://' . $host . $path;
	}

	/**
	 * Asks for the menu page once. Only runs when an administrator presses "Check".
	 *
	 * @param string $url Clean menu address.
	 * @return array {
	 *     @type string $status  "allowed", "blocked", "missing" or "error".
	 *     @type string $name    Name shown by the menu.
	 * }
	 */
	public static function check( $url ) {
		$answer = wp_safe_remote_get(
			add_query_arg( 'embed', '1', $url ),
			array(
				'timeout'             => 10,
				'redirection'         => 2,
				'limit_response_size' => 150 * KB_IN_BYTES,
				'user-agent'          => 'elpizzero-wordpress/' . ELPIZZERO_VERSION,
			)
		);
		$result = array(
			'status' => 'error',
			'name'   => '',
		);
		if ( is_wp_error( $answer ) ) {
			return $result;
		}
		$code = (int) wp_remote_retrieve_response_code( $answer );
		if ( 404 === $code || 410 === $code ) {
			$result['status'] = 'missing';
			return $result;
		}
		if ( 200 !== $code ) {
			return $result;
		}
		if ( preg_match( '#<title[^>]*>([^<]{1,300})#i', wp_remote_retrieve_body( $answer ), $m ) ) {
			$title          = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
			$result['name'] = sanitize_text_field( trim( explode( ' · ', $title )[0] ) );
		}
		$policy           = wp_remote_retrieve_header( $answer, 'content-security-policy' );
		$result['status'] = self::policy_allows( $policy, self::site_host() ) ? 'allowed' : 'blocked';
		return $result;
	}

	/**
	 * Whether a Content-Security-Policy lets this website show the page in a frame.
	 *
	 * @param string|array $policy One or several policies. All of them must allow it.
	 * @param string       $host   Host of this website.
	 * @return bool
	 */
	public static function policy_allows( $policy, $host ) {
		if ( '' === $host || 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			return false;
		}
		$found = 0;
		foreach ( (array) $policy as $line ) {
			if ( ! preg_match_all( '/frame-ancestors\s+([^;,]*)/i', (string) $line, $lists ) ) {
				continue;
			}
			foreach ( $lists[1] as $list ) {
				++$found;
				if ( ! in_array( 'https://' . $host, preg_split( '/\s+/', strtolower( trim( $list ) ) ), true ) ) {
					return false;
				}
			}
		}
		return $found > 0;
	}

	/**
	 * Whether the menu can open on top of this website. False again if the site moves to another domain.
	 *
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	public static function can_embed( array $settings ) {
		return '' !== $settings['menu_url'] && '' !== $settings['allowed_host'] && self::site_host() === $settings['allowed_host'];
	}

	/**
	 * Address for a normal link or for the window.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $action   "order" or "reserve".
	 * @param bool   $embed    True for the window on top of the page.
	 * @return string
	 */
	public static function link( array $settings, $action, $embed = false ) {
		$args = array();
		if ( $embed ) {
			$args['embed'] = '1';
			$args['ts']    = '1';
			$args['w']     = self::site_host();
			if ( 'reserve' === $action ) {
				$args['ver'] = 'reservar';
			}
		} elseif ( 'reserve' === $action ) {
			$args['reservar'] = '1';
		}
		if ( '' !== $settings['lang'] ) {
			$args['lang'] = $settings['lang'];
		}
		return add_query_arg( $args, $settings['menu_url'] );
	}
}
