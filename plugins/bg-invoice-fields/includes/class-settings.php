<?php
/**
 * Settings page: WooCommerce > Invoice fields.
 *
 * Built with the WordPress Settings API, which handles the nonce
 * (settings_fields()) and saving through options.php.
 *
 * @package BG_Invoice_Fields
 */

namespace BG_Invoice_Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Stores and renders the plugin settings.
 */
final class Settings {

	/**
	 * Option name (a single array option, autoloaded).
	 */
	const OPTION = 'bgif_settings';

	/**
	 * Settings API group / admin page slug.
	 */
	const PAGE = 'bgif-settings';

	/**
	 * Capability needed to change the settings (shop managers have it).
	 */
	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BGIF_FILE ), array( $this, 'add_settings_link' ) );

		// options.php checks "manage_options" by default; allow shop managers too.
		add_filter( 'option_page_capability_' . self::PAGE, array( $this, 'get_capability' ) );
	}

	/**
	 * Default settings. Empty labels mean "use the translated default".
	 *
	 * @return array<string, string>
	 */
	public function get_defaults() {
		$defaults = array( 'enabled' => 'yes' );

		foreach ( Fields::all_keys() as $key ) {
			$defaults[ 'label_' . $key ] = '';
		}

		return $defaults;
	}

	/**
	 * Returns all settings merged with the defaults.
	 *
	 * @return array<string, string>
	 */
	public function get_all() {
		return wp_parse_args( (array) get_option( self::OPTION, array() ), $this->get_defaults() );
	}

	/**
	 * Whether the invoice fields are shown at checkout.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return 'yes' === $this->get_all()['enabled'];
	}

	/**
	 * Translated default label of a field.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public function get_default_label( $key ) {
		$labels = array(
			Fields::WANTS_INVOICE => __( 'I want an invoice', 'bg-invoice-fields' ),
			Fields::COMPANY       => __( 'Company name', 'bg-invoice-fields' ),
			Fields::EIK           => __( 'EIK / BULSTAT', 'bg-invoice-fields' ),
			Fields::VAT           => __( 'VAT number', 'bg-invoice-fields' ),
			Fields::MOL           => __( 'Responsible person (MOL)', 'bg-invoice-fields' ),
			Fields::ADDRESS       => __( 'Registered address', 'bg-invoice-fields' ),
		);

		return $labels[ $key ] ?? $key;
	}

	/**
	 * Label of a field: the custom text from the settings, or the default.
	 *
	 * @param string $key Field key.
	 * @return string Plain text, not escaped.
	 */
	public function get_label( $key ) {
		$custom = $this->get_all()[ 'label_' . $key ] ?? '';

		return '' !== $custom ? $custom : $this->get_default_label( $key );
	}

	/**
	 * Capability callback for the "option_page_capability_*" filter.
	 *
	 * @return string
	 */
	public function get_capability() {
		return self::CAPABILITY;
	}

	/**
	 * Adds the page under the WooCommerce menu.
	 *
	 * @return void
	 */
	public function add_menu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Invoice fields', 'bg-invoice-fields' ),
			__( 'Invoice fields', 'bg-invoice-fields' ),
			self::CAPABILITY,
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function add_settings_link( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'bg-invoice-fields' ) . '</a>' );

		return $links;
	}

	/**
	 * Registers the option, the sections and the fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->get_defaults(),
			)
		);

		add_settings_section( 'bgif_general', __( 'General', 'bg-invoice-fields' ), '__return_false', self::PAGE );

		add_settings_field(
			'bgif_enabled',
			__( 'Invoice fields at checkout', 'bg-invoice-fields' ),
			array( $this, 'render_enabled_field' ),
			self::PAGE,
			'bgif_general',
			array( 'label_for' => 'bgif_enabled' )
		);

		add_settings_section(
			'bgif_labels',
			__( 'Field labels', 'bg-invoice-fields' ),
			array( $this, 'render_labels_section' ),
			self::PAGE
		);

		foreach ( Fields::all_keys() as $key ) {
			add_settings_field(
				'bgif_label_' . $key,
				$this->get_default_label( $key ),
				array( $this, 'render_label_field' ),
				self::PAGE,
				'bgif_labels',
				array(
					'label_for' => 'bgif_label_' . $key,
					'key'       => $key,
				)
			);
		}
	}

	/**
	 * Sanitizes the submitted settings (whitelist: unknown keys are dropped).
	 *
	 * @param mixed $input Raw value from the form.
	 * @return array<string, string>
	 */
	public function sanitize( $input ) {
		$input     = is_array( $input ) ? $input : array();
		$sanitized = array(
			'enabled' => ( isset( $input['enabled'] ) && 'yes' === $input['enabled'] ) ? 'yes' : 'no',
		);

		foreach ( Fields::all_keys() as $key ) {
			$sanitized[ 'label_' . $key ] = isset( $input[ 'label_' . $key ] ) ? sanitize_text_field( $input[ 'label_' . $key ] ) : '';
		}

		return $sanitized;
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bg-invoice-fields' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php settings_errors(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders the on/off checkbox.
	 *
	 * @return void
	 */
	public function render_enabled_field() {
		?>
		<label>
			<input type="checkbox" id="bgif_enabled" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="yes" <?php checked( $this->is_enabled() ); ?> />
			<?php esc_html_e( 'Show the "I want an invoice" checkbox and the invoice fields in the block and classic checkout', 'bg-invoice-fields' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'When switched off, invoice details of existing orders are still shown in the admin and in emails.', 'bg-invoice-fields' ); ?></p>
		<?php
	}

	/**
	 * Renders the description of the labels section.
	 *
	 * @return void
	 */
	public function render_labels_section() {
		echo '<p>' . esc_html__( 'Leave a field empty to use the default (translated) label.', 'bg-invoice-fields' ) . '</p>';
	}

	/**
	 * Renders one label text input.
	 *
	 * @param array{key: string} $args Field arguments from add_settings_field().
	 * @return void
	 */
	public function render_label_field( $args ) {
		$key   = $args['key'];
		$value = $this->get_all()[ 'label_' . $key ] ?? '';
		?>
		<input
			type="text"
			class="regular-text"
			id="<?php echo esc_attr( 'bgif_label_' . $key ); ?>"
			name="<?php echo esc_attr( self::OPTION . '[label_' . $key . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			placeholder="<?php echo esc_attr( $this->get_default_label( $key ) ); ?>"
		/>
		<?php
	}
}
