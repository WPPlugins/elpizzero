<?php
/**
 * Settings screen.
 *
 * @package elpizzero
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Menu and orders" screen in the dashboard.
 */
class Elpizzero_Admin {

	const PAGE = 'elpizzero';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_elpizzero_check', array( __CLASS__, 'save_menu' ) );
		add_action( 'admin_post_elpizzero_button', array( __CLASS__, 'save_button' ) );
		add_action( 'admin_post_elpizzero_remove', array( __CLASS__, 'remove_menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ELPIZZERO_FILE ), array( __CLASS__, 'action_link' ) );
	}

	/**
	 * Adds the screen.
	 */
	public static function menu() {
		add_menu_page(
			__( 'Menu and orders', 'elpizzero' ),
			__( 'Menu and orders', 'elpizzero' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' ),
			'dashicons-food'
		);
	}

	/**
	 * Styles, only on this screen.
	 *
	 * @param string $hook Current screen.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE === $hook ) {
			wp_enqueue_style( 'elpizzero-front' );
			wp_enqueue_style( 'elpizzero-admin', ELPIZZERO_URL . 'assets/css/admin.css', array(), ELPIZZERO_VERSION );
		}
	}

	/**
	 * Link in the list of plugins.
	 *
	 * @param array $links Current links.
	 * @return array
	 */
	public static function action_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'elpizzero' ) . '</a>' );
		return $links;
	}

	/**
	 * Suggested text for the privacy policy of the website.
	 */
	public static function privacy() {
		wp_add_privacy_policy_content(
			'elpizzero',
			'<p>' . esc_html__( 'Our menu, orders and reservations work with elpizzero. When you open the menu, your browser connects to elpizzero, which receives your IP address, your browser details and the name of this website. The menu counts the visit, and stores a session cookie and some data in your browser so that ordering works. The details you enter to order or book are processed by elpizzero on our behalf. If you pay by card, our payment provider processes the payment.', 'elpizzero' ) . '</p><p><a href="https://elpizzero.com/privacidad.php">https://elpizzero.com/privacidad.php</a></p>'
		);
	}

	/**
	 * Address of the screen.
	 *
	 * @param string $notice Optional notice code.
	 * @return string
	 */
	private static function url( $notice = '' ) {
		$args = array( 'page' => self::PAGE );
		if ( '' !== $notice ) {
			$args['elpizzero_notice'] = $notice;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Stops anyone without permission, or a request that does not come from our form.
	 *
	 * @param string $action Form action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elpizzero' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to the screen.
	 *
	 * @param string $notice Notice code.
	 */
	private static function back( $notice ) {
		// The dashboard can live on another address than the website, for example with and without "www".
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) {
				$hosts[] = (string) wp_parse_url( admin_url(), PHP_URL_HOST );
				return $hosts;
			}
		);
		wp_safe_redirect( self::url( $notice ) );
		exit;
	}

	/**
	 * "Check": cleans the address, asks for the menu once and saves the result.
	 */
	public static function save_menu() {
		self::guard( 'elpizzero_check' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard().
		$input = isset( $_POST['elpizzero_menu'] ) ? sanitize_text_field( wp_unslash( $_POST['elpizzero_menu'] ) ) : '';
		$url   = Elpizzero_Menu::clean_url( $input );
		if ( '' === $url ) {
			self::back( 'invalid' );
		}

		$check = Elpizzero_Menu::check( $url );
		if ( 'allowed' !== $check['status'] && 'blocked' !== $check['status'] ) {
			self::back( $check['status'] );
		}
		Elpizzero_Menu::update(
			array(
				'menu_url'     => $url,
				'name'         => $check['name'],
				'allowed_host' => 'allowed' === $check['status'] ? Elpizzero_Menu::site_host() : '',
			)
		);
		self::back( $check['status'] );
	}

	/**
	 * Saves how the button looks and where it goes.
	 */
	public static function save_button() {
		self::guard( 'elpizzero_button' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in guard().
		$color    = isset( $_POST['elpizzero_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['elpizzero_color'] ) ) : '';
		$lang     = isset( $_POST['elpizzero_lang'] ) ? sanitize_text_field( wp_unslash( $_POST['elpizzero_lang'] ) ) : '';
		$floating = isset( $_POST['elpizzero_floating'] ) ? sanitize_key( wp_unslash( $_POST['elpizzero_floating'] ) ) : 'none';
		Elpizzero_Menu::update(
			array(
				'order_text'   => self::label( 'elpizzero_order_text' ),
				'reserve_text' => self::label( 'elpizzero_reserve_text' ),
				'color'        => $color ? $color : '#b4451f',
				'lang'         => array_key_exists( $lang, self::languages() ) ? $lang : '',
				'reserve'      => empty( $_POST['elpizzero_reserve'] ) ? 0 : 1,
				'floating'     => in_array( $floating, array( 'none', 'mobile', 'all' ), true ) ? $floating : 'none',
			)
		);
		// phpcs:enable
		self::back( 'saved' );
	}

	/**
	 * Forgets the menu. The look of the button stays.
	 */
	public static function remove_menu() {
		self::guard( 'elpizzero_remove' );
		Elpizzero_Menu::update(
			array(
				'menu_url'     => '',
				'name'         => '',
				'allowed_host' => '',
			)
		);
		self::back( 'removed' );
	}

	/**
	 * Short text from a form field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	private static function label( $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard().
		$text = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 40 ) : substr( $text, 0, 40 );
	}

	/**
	 * Menu languages.
	 *
	 * @return array
	 */
	private static function languages() {
		return array(
			''   => __( 'The one each customer uses', 'elpizzero' ),
			'es' => 'Español',
			'ca' => 'Català',
			'gl' => 'Galego',
			'eu' => 'Euskara',
			'en' => 'English',
			'fr' => 'Français',
			'de' => 'Deutsch',
			'it' => 'Italiano',
			'pt' => 'Português',
			'nl' => 'Nederlands',
			'pl' => 'Polski',
			'ro' => 'Română',
			'ru' => 'Русский',
			'tr' => 'Türkçe',
			'ar' => 'العربية',
			'zh' => '中文',
			'ja' => '日本語',
			'ko' => '한국어',
		);
	}

	/**
	 * Notice after saving.
	 */
	private static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a text from a closed list.
		$code  = isset( $_GET['elpizzero_notice'] ) ? sanitize_key( wp_unslash( $_GET['elpizzero_notice'] ) ) : '';
		$texts = array(
			'allowed' => array( 'success', __( 'Menu found. Your button is ready.', 'elpizzero' ) ),
			'blocked' => array( 'warning', __( 'Menu found. One step is left: allow this website.', 'elpizzero' ) ),
			'missing' => array( 'error', __( 'We could not find that menu. Check the name or the address.', 'elpizzero' ) ),
			'invalid' => array( 'error', __( 'That is not a menu address. Example: https://elpizzero.com/r/my-restaurant/', 'elpizzero' ) ),
			'error'   => array( 'error', __( 'The menu did not answer. Nothing has changed; try again in a moment.', 'elpizzero' ) ),
			'saved'   => array( 'success', __( 'Saved.', 'elpizzero' ) ),
			'removed' => array( 'success', __( 'Menu removed from this website. Your elpizzero account has not changed.', 'elpizzero' ) ),
		);
		if ( isset( $texts[ $code ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $texts[ $code ][0] ) . '" role="status"><p>' . esc_html( $texts[ $code ][1] ) . '</p></div>';
		}
	}

	/**
	 * Start of a form: address, action and nonce.
	 *
	 * @param string $action Form action.
	 */
	private static function form( $action ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = Elpizzero_Menu::settings();
		$embed    = Elpizzero_Menu::can_embed( $settings );
		$has_menu = '' !== $settings['menu_url'];
		$https    = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME );
		?>
		<div class="wrap elpizzero-wrap">
			<h1><?php esc_html_e( 'Your menu and orders on this website', 'elpizzero' ); ?></h1>
			<?php self::notice(); ?>
			<p><?php esc_html_e( 'Your customers order without leaving your page. Orders arrive in your elpizzero account, not in WordPress.', 'elpizzero' ); ?></p>

			<div class="elpizzero-card">
				<h2><?php esc_html_e( '1. Your menu', 'elpizzero' ); ?></h2>
				<?php if ( ! $has_menu ) : ?>
					<p>
						<?php esc_html_e( 'No account yet?', 'elpizzero' ); ?>
						<a href="https://elpizzero.com/signup?origen=wordpress" target="_blank" rel="noopener"><?php esc_html_e( 'Create a free account (opens in a new tab)', 'elpizzero' ); ?></a>
					</p>
				<?php endif; ?>
				<?php self::form( 'elpizzero_check' ); ?>
					<p>
						<label for="elpizzero_menu"><strong><?php esc_html_e( 'Name or address of your menu', 'elpizzero' ); ?></strong></label><br>
						<input type="text" class="regular-text" id="elpizzero_menu" name="elpizzero_menu" required maxlength="300" value="<?php echo esc_attr( $settings['menu_url'] ); ?>" placeholder="https://elpizzero.com/r/my-restaurant/" aria-describedby="elpizzero_menu_help">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Check', 'elpizzero' ); ?></button>
					</p>
					<p class="description" id="elpizzero_menu_help"><?php esc_html_e( 'When you press “Check”, this website asks elpizzero.com (or your own menu domain) for that page. Before that, it does not connect to anything.', 'elpizzero' ); ?></p>
				</form>
				<?php if ( $has_menu ) : ?>
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: name of the restaurant. */
								__( 'Connected menu: %s', 'elpizzero' ),
								'' !== $settings['name'] ? $settings['name'] : $settings['menu_url']
							)
						);
						?>
					</p>
					<?php self::form( 'elpizzero_remove' ); ?>
						<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Remove the menu from this website', 'elpizzero' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<?php if ( $has_menu ) : ?>
				<div class="elpizzero-card">
					<h2><?php esc_html_e( '2. Allow this website', 'elpizzero' ); ?></h2>
					<?php if ( $embed ) : ?>
						<p><?php esc_html_e( 'Done: your menu opens on top of your page.', 'elpizzero' ); ?></p>
					<?php elseif ( ! $https ) : ?>
						<p><?php esc_html_e( 'This website does not use https, so the menu cannot open on top of your page. The button works, but opens the menu in a new tab. Ask your hosting provider for a certificate.', 'elpizzero' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'This stops other people from putting your menu on their website. Until you do it, the button opens the menu in a new tab.', 'elpizzero' ); ?></p>
						<ol>
							<li><a href="https://elpizzero.com/panel/" target="_blank" rel="noopener"><?php esc_html_e( 'Open your elpizzero dashboard (new tab)', 'elpizzero' ); ?></a></li>
							<li><?php esc_html_e( 'Go to “Your website” and open “Already have your own website?”.', 'elpizzero' ); ?></li>
							<li>
								<label for="elpizzero_host"><?php esc_html_e( 'Write this address and save. If another website was there, this one replaces it:', 'elpizzero' ); ?></label><br>
								<input type="text" class="regular-text code" id="elpizzero_host" readonly value="<?php echo esc_attr( Elpizzero_Menu::site_host() ); ?>">
							</li>
							<li><?php esc_html_e( 'Come back here and press “Check” again.', 'elpizzero' ); ?></li>
						</ol>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="elpizzero-card">
				<h2><?php esc_html_e( '3. Your button', 'elpizzero' ); ?></h2>
				<?php self::form( 'elpizzero_button' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="elpizzero_order_text"><?php esc_html_e( 'Text to order', 'elpizzero' ); ?></label></th>
							<td><input type="text" id="elpizzero_order_text" name="elpizzero_order_text" maxlength="40" value="<?php echo esc_attr( $settings['order_text'] ); ?>" placeholder="<?php esc_attr_e( 'Order', 'elpizzero' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="elpizzero_reserve_text"><?php esc_html_e( 'Text to book', 'elpizzero' ); ?></label></th>
							<td><input type="text" id="elpizzero_reserve_text" name="elpizzero_reserve_text" maxlength="40" value="<?php echo esc_attr( $settings['reserve_text'] ); ?>" placeholder="<?php esc_attr_e( 'Book a table', 'elpizzero' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="elpizzero_color"><?php esc_html_e( 'Color', 'elpizzero' ); ?></label></th>
							<td><input type="color" id="elpizzero_color" name="elpizzero_color" value="<?php echo esc_attr( $settings['color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="elpizzero_lang"><?php esc_html_e( 'Menu language', 'elpizzero' ); ?></label></th>
							<td>
								<select id="elpizzero_lang" name="elpizzero_lang">
									<?php foreach ( self::languages() as $code => $name ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $settings['lang'], $code ); ?>><?php echo esc_html( $name ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Choose one only if it is turned on in your menu.', 'elpizzero' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="elpizzero_floating"><?php esc_html_e( 'Floating button', 'elpizzero' ); ?></label></th>
							<td>
								<select id="elpizzero_floating" name="elpizzero_floating">
									<option value="none" <?php selected( $settings['floating'], 'none' ); ?>><?php esc_html_e( 'No, I will place it myself', 'elpizzero' ); ?></option>
									<option value="mobile" <?php selected( $settings['floating'], 'mobile' ); ?>><?php esc_html_e( 'On every page, only on phones', 'elpizzero' ); ?></option>
									<option value="all" <?php selected( $settings['floating'], 'all' ); ?>><?php esc_html_e( 'On every page', 'elpizzero' ); ?></option>
								</select>
								<p>
									<label><input type="checkbox" name="elpizzero_reserve" value="1" <?php checked( 1, (int) $settings['reserve'] ); ?>> <?php esc_html_e( 'Also show “Book a table”', 'elpizzero' ); ?></label>
								</p>
								<p class="description"><?php esc_html_e( 'Reservations need an elpizzero plan that includes them.', 'elpizzero' ); ?></p>
							</td>
						</tr>
					</table>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'elpizzero' ); ?></button></p>
				</form>
				<?php if ( $has_menu ) : ?>
					<h3><?php esc_html_e( 'This is how it looks', 'elpizzero' ); ?></h3>
					<p><?php echo wp_kses_post( Elpizzero_Button::html( $settings['reserve'] ? 'both' : 'order', '' ) ); ?></p>
					<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'See my website', 'elpizzero' ); ?></a></p>
				<?php endif; ?>
				<h3><?php esc_html_e( 'Place it where you want', 'elpizzero' ); ?></h3>
				<ul class="ul-disc">
					<li><?php esc_html_e( 'In the editor, add the block “Order button (elpizzero)”.', 'elpizzero' ); ?></li>
					<li><?php esc_html_e( 'Or paste a shortcode:', 'elpizzero' ); ?> <code>[elpizzero_carta]</code>, <code>[elpizzero_carta action="reserve"]</code>, <code>[elpizzero_carta action="both"]</code></li>
				</ul>
			</div>

			<p class="description">
				<?php esc_html_e( 'The restaurant is the seller and issues its own receipts and invoices. elpizzero only provides the software.', 'elpizzero' ); ?><br>
				<a href="https://elpizzero.com/condiciones-restaurantes.php" target="_blank" rel="noopener"><?php esc_html_e( 'Terms', 'elpizzero' ); ?></a> ·
				<a href="https://elpizzero.com/privacidad.php" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy', 'elpizzero' ); ?></a>
			</p>
		</div>
		<?php
	}
}
