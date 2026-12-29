<?php
/**
 * Plugin Name:       elpizzero – Restaurant Menu and Online Ordering
 * Description:       Add your restaurant menu to your website and take pickup or delivery orders with no commission per order.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            elpizzero
 * Author URI:        https://elpizzero.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       elpizzero
 * Domain Path:       /languages
 *
 * @package elpizzero
 */

defined( 'ABSPATH' ) || exit;

define( 'ELPIZZERO_VERSION', '1.0.0' );
define( 'ELPIZZERO_FILE', __FILE__ );
define( 'ELPIZZERO_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELPIZZERO_URL', plugin_dir_url( __FILE__ ) );

require_once ELPIZZERO_DIR . 'includes/class-elpizzero-menu.php';
require_once ELPIZZERO_DIR . 'includes/class-elpizzero-button.php';

Elpizzero_Button::init();

if ( is_admin() ) {
	require_once ELPIZZERO_DIR . 'includes/class-elpizzero-admin.php';
	Elpizzero_Admin::init();
}
