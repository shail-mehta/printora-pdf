<?php
/**
 * Plugin settings.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Settings
 */
class PRINTORA_Settings {

	const OPTION_KEY = 'printora_settings';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'           => 1,
			'post_types'        => array( 'post', 'page' ),
			'button_text'          => __( 'Download PDF', 'printora-pdf' ),
			'button_bg_color'      => '#1e1e1e',
			'button_text_color'    => '#ffffff',
			'auto_display'         => 1,
			'button_position'      => 'after',
			'button_align'         => 'left',
			'open_in_new_tab'      => 0,
			'pdf_template'         => 'classic',
			'classic_border_color' => '#b45309',
			'compact_header_bg'    => '#1f2937',
			'orientation'          => 'portrait',
			'include_featured'     => 1,
			'pdf_delivery'         => 'download',
			'show_page_numbers'    => 1,
		);
	}

	/**
	 * Allowed button positions.
	 *
	 * @return string[]
	 */
	public static function allowed_button_positions() {
		return array( 'before', 'after' );
	}

	/**
	 * Allowed button alignments.
	 *
	 * @return string[]
	 */
	public static function allowed_button_alignments() {
		return array( 'left', 'center', 'right' );
	}

	/**
	 * Allowed PDF templates.
	 *
	 * @return string[]
	 */
	public static function allowed_pdf_templates() {
		return array( 'classic', 'clean', 'compact' );
	}

	/**
	 * Allowed orientations.
	 *
	 * @return string[]
	 */
	public static function allowed_orientations() {
		return array( 'portrait', 'landscape' );
	}

	/**
	 * Allowed PDF delivery modes.
	 *
	 * @return string[]
	 */
	public static function allowed_pdf_deliveries() {
		return array( 'download', 'inline' );
	}

	/**
	 * All settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$settings = wp_parse_args( $stored, self::defaults() );
		if ( empty( $settings['post_types'] ) || ! is_array( $settings['post_types'] ) ) {
			$settings['post_types'] = array( 'post', 'page' );
		}
		$settings['post_types'] = array_values( array_unique( array_map( 'sanitize_key', $settings['post_types'] ) ) );

		return $settings;
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Global enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 1 === (int) self::get( 'enabled', 1 );
	}

	/**
	 * Public post types for checkboxes.
	 *
	 * @return array
	 */
	public static function get_public_post_types() {
		$types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		$out = array();
		foreach ( $types as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$out[ $type->name ] = $type->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Menu.
	 */
	public function register_menu() {
		add_options_page(
			__( 'Printora PDF', 'printora-pdf' ),
			__( 'Printora PDF', 'printora-pdf' ),
			'manage_options',
			'printora-pdf',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings API.
	 */
	public function register_settings() {
		register_setting(
			'printora_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'printora_main',
			__( 'General', 'printora-pdf' ),
			array( $this, 'section_intro' ),
			'printora-pdf'
		);

		add_settings_field(
			'enabled',
			__( 'Enable PDF download', 'printora-pdf' ),
			array( $this, 'field_enabled' ),
			'printora-pdf',
			'printora_main'
		);

		add_settings_field(
			'post_types',
			__( 'Post types', 'printora-pdf' ),
			array( $this, 'field_post_types' ),
			'printora-pdf',
			'printora_main'
		);

		add_settings_field(
			'auto_display',
			__( 'Auto display button', 'printora-pdf' ),
			array( $this, 'field_auto_display' ),
			'printora-pdf',
			'printora_main'
		);

		add_settings_section(
			'printora_button',
			__( 'Download button', 'printora-pdf' ),
			array( $this, 'section_button' ),
			'printora-pdf'
		);

		add_settings_field(
			'button_text',
			__( 'Button text', 'printora-pdf' ),
			array( $this, 'field_button_text' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_field(
			'button_bg_color',
			__( 'Button background color', 'printora-pdf' ),
			array( $this, 'field_button_bg_color' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_field(
			'button_text_color',
			__( 'Button text color', 'printora-pdf' ),
			array( $this, 'field_button_text_color' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_field(
			'button_position',
			__( 'Button position', 'printora-pdf' ),
			array( $this, 'field_button_position' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_field(
			'button_align',
			__( 'Button alignment', 'printora-pdf' ),
			array( $this, 'field_button_align' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_field(
			'open_in_new_tab',
			__( 'Open in new tab', 'printora-pdf' ),
			array( $this, 'field_open_in_new_tab' ),
			'printora-pdf',
			'printora_button'
		);

		add_settings_section(
			'printora_document',
			__( 'PDF document', 'printora-pdf' ),
			array( $this, 'section_document' ),
			'printora-pdf'
		);

		add_settings_field(
			'pdf_template',
			__( 'Layout template', 'printora-pdf' ),
			array( $this, 'field_pdf_template' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'classic_border_color',
			__( 'Classic border color', 'printora-pdf' ),
			array( $this, 'field_classic_border_color' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'compact_header_bg',
			__( 'Compact header background', 'printora-pdf' ),
			array( $this, 'field_compact_header_bg' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'orientation',
			__( 'Orientation', 'printora-pdf' ),
			array( $this, 'field_orientation' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'include_featured',
			__( 'Featured image', 'printora-pdf' ),
			array( $this, 'field_include_featured' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'pdf_delivery',
			__( 'PDF delivery', 'printora-pdf' ),
			array( $this, 'field_pdf_delivery' ),
			'printora-pdf',
			'printora_document'
		);

		add_settings_field(
			'show_page_numbers',
			__( 'Page numbers', 'printora-pdf' ),
			array( $this, 'field_show_page_numbers' ),
			'printora-pdf',
			'printora_document'
		);
	}

	/**
	 * General section text.
	 */
	public function section_intro() {
		echo '<p>' . esc_html__( 'Control PDF downloads globally. Disable PDF per post from the Printora PDF metabox if needed.', 'printora-pdf' ) . '</p>';
	}

	/**
	 * Button section text.
	 */
	public function section_button() {
		echo '<p>' . esc_html__( 'Customize how the download button appears on singular views and shortcodes.', 'printora-pdf' ) . '</p>';
	}

	/**
	 * Document section text.
	 */
	public function section_document() {
		echo '<p>' . esc_html__( 'Choose how generated PDF files look and how they are delivered to visitors.', 'printora-pdf' ) . '</p>';
	}

	/**
	 * Enabled field.
	 */
	public function field_enabled() {
		$opts = self::get_all();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enabled]" value="1" <?php checked( (int) $opts['enabled'], 1 ); ?> />
			<?php esc_html_e( 'Allow PDF downloads site-wide', 'printora-pdf' ); ?>
		</label>
		<?php
	}

	/**
	 * Post types field.
	 */
	public function field_post_types() {
		$opts     = self::get_all();
		$types    = self::get_public_post_types();
		$selected = isset( $opts['post_types'] ) && is_array( $opts['post_types'] ) ? $opts['post_types'] : array();

		foreach ( $types as $name => $label ) {
			?>
			<label style="display:block;margin:0 0 6px;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[post_types][]"
					value="<?php echo esc_attr( $name ); ?>"
					<?php checked( in_array( $name, $selected, true ) ); ?>
				/>
				<?php echo esc_html( $label ); ?>
				<code><?php echo esc_html( $name ); ?></code>
			</label>
			<?php
		}
		echo '<p class="description">' . esc_html__( 'Includes posts, pages, and public custom post types.', 'printora-pdf' ) . '</p>';
	}

	/**
	 * Button text field.
	 */
	public function field_button_text() {
		$opts = self::get_all();
		?>
		<input
			type="text"
			class="regular-text"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text]"
			value="<?php echo esc_attr( $opts['button_text'] ); ?>"
		/>
		<?php
	}

	/**
	 * Button background color field.
	 */
	public function field_button_bg_color() {
		$opts  = self::get_all();
		$color = isset( $opts['button_bg_color'] ) ? $opts['button_bg_color'] : '#1e1e1e';
		?>
		<input
			type="text"
			class="printora-color-field"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_bg_color]"
			value="<?php echo esc_attr( $color ); ?>"
			data-default-color="#1e1e1e"
		/>
		<?php
	}

	/**
	 * Button text color field.
	 */
	public function field_button_text_color() {
		$opts  = self::get_all();
		$color = isset( $opts['button_text_color'] ) ? $opts['button_text_color'] : '#ffffff';
		?>
		<input
			type="text"
			class="printora-color-field"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text_color]"
			value="<?php echo esc_attr( $color ); ?>"
			data-default-color="#ffffff"
		/>
		<?php
	}

	/**
	 * Open in new tab field.
	 */
	public function field_open_in_new_tab() {
		$opts    = self::get_all();
		$current = isset( $opts['open_in_new_tab'] ) ? (int) $opts['open_in_new_tab'] : 0;
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[open_in_new_tab]">
			<option value="0" <?php selected( $current, 0 ); ?>><?php esc_html_e( 'No', 'printora-pdf' ); ?></option>
			<option value="1" <?php selected( $current, 1 ); ?>><?php esc_html_e( 'Yes', 'printora-pdf' ); ?></option>
		</select>
		<p class="description"><?php esc_html_e( 'Open the PDF link in a new browser tab.', 'printora-pdf' ); ?></p>
		<?php
	}

	/**
	 * Auto display field.
	 */
	public function field_auto_display() {
		$opts = self::get_all();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[auto_display]" value="1" <?php checked( (int) $opts['auto_display'], 1 ); ?> />
			<?php esc_html_e( 'Show the download button automatically on singular views', 'printora-pdf' ); ?>
		</label>
		<?php
	}

	/**
	 * Button position field.
	 */
	public function field_button_position() {
		$opts    = self::get_all();
		$current = isset( $opts['button_position'] ) ? $opts['button_position'] : 'after';
		$choices = array(
			'before' => __( 'Before content', 'printora-pdf' ),
			'after'  => __( 'After content', 'printora-pdf' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_position]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Button alignment field.
	 */
	public function field_button_align() {
		$opts    = self::get_all();
		$current = isset( $opts['button_align'] ) ? $opts['button_align'] : 'left';
		$choices = array(
			'left'   => __( 'Left', 'printora-pdf' ),
			'center' => __( 'Center', 'printora-pdf' ),
			'right'  => __( 'Right', 'printora-pdf' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_align]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * PDF template field.
	 */
	public function field_pdf_template() {
		$opts    = self::get_all();
		$current = isset( $opts['pdf_template'] ) ? $opts['pdf_template'] : 'classic';
		$choices = array(
			'classic' => __( 'Classic', 'printora-pdf' ),
			'clean'   => __( 'Clean', 'printora-pdf' ),
			'compact' => __( 'Compact', 'printora-pdf' ),
		);
		?>
		<select id="printora_pdf_template" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[pdf_template]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Visual style applied to the generated PDF.', 'printora-pdf' ); ?></p>
		<?php
	}

	/**
	 * Classic layout border color.
	 */
	public function field_classic_border_color() {
		$opts  = self::get_all();
		$color = isset( $opts['classic_border_color'] ) ? $opts['classic_border_color'] : '#b45309';
		?>
		<div class="printora-layout-dep" data-layout="classic">
			<input
				type="text"
				class="printora-color-field"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[classic_border_color]"
				value="<?php echo esc_attr( $color ); ?>"
				data-default-color="#b45309"
			/>
			<p class="description"><?php esc_html_e( 'Left accent border color for the Classic layout.', 'printora-pdf' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Compact layout header background.
	 */
	public function field_compact_header_bg() {
		$opts  = self::get_all();
		$color = isset( $opts['compact_header_bg'] ) ? $opts['compact_header_bg'] : '#1f2937';
		?>
		<div class="printora-layout-dep" data-layout="compact">
			<input
				type="text"
				class="printora-color-field"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[compact_header_bg]"
				value="<?php echo esc_attr( $color ); ?>"
				data-default-color="#1f2937"
			/>
			<p class="description"><?php esc_html_e( 'Header background color for the Compact layout. Darker colors work best.', 'printora-pdf' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Orientation field.
	 */
	public function field_orientation() {
		$opts    = self::get_all();
		$current = isset( $opts['orientation'] ) ? $opts['orientation'] : 'portrait';
		$choices = array(
			'portrait'  => __( 'Portrait', 'printora-pdf' ),
			'landscape' => __( 'Landscape', 'printora-pdf' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[orientation]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Featured image field.
	 */
	public function field_include_featured() {
		$opts = self::get_all();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_featured]" value="1" <?php checked( (int) $opts['include_featured'], 1 ); ?> />
			<?php esc_html_e( 'Include the featured image in the PDF when available', 'printora-pdf' ); ?>
		</label>
		<?php
	}

	/**
	 * PDF delivery field.
	 */
	public function field_pdf_delivery() {
		$opts    = self::get_all();
		$current = isset( $opts['pdf_delivery'] ) ? $opts['pdf_delivery'] : 'download';
		$choices = array(
			'download' => __( 'Force download', 'printora-pdf' ),
			'inline'   => __( 'Open in browser', 'printora-pdf' ),
		);
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[pdf_delivery]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Page numbers field.
	 */
	public function field_show_page_numbers() {
		$opts = self::get_all();
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_page_numbers]" value="1" <?php checked( (int) $opts['show_page_numbers'], 1 ); ?> />
			<?php esc_html_e( 'Show page numbers in the PDF footer', 'printora-pdf' ); ?>
		</label>
		<?php
	}

	/**
	 * Sanitize a choice against an allowlist.
	 *
	 * @param mixed  $value   Raw value.
	 * @param array  $allowed Allowed values.
	 * @param string $default Default.
	 * @return string
	 */
	private function sanitize_choice( $value, $allowed, $default ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		foreach ( $allowed as $item ) {
			if ( sanitize_key( $item ) === $value ) {
				return $item;
			}
		}
		return $default;
	}

	/**
	 * Sanitize a hex color with fallback.
	 *
	 * @param mixed  $value   Raw.
	 * @param string $default Default hex.
	 * @return string
	 */
	private function sanitize_color( $value, $default ) {
		$color = is_string( $value ) ? sanitize_hex_color( $value ) : '';
		return $color ? $color : $default;
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Raw.
	 * @return array
	 */
	public function sanitize( $input ) {
		$out = self::defaults();

		if ( ! is_array( $input ) ) {
			return $out;
		}

		$out['enabled']           = empty( $input['enabled'] ) ? 0 : 1;
		$out['auto_display']      = empty( $input['auto_display'] ) ? 0 : 1;
		$out['include_featured']  = empty( $input['include_featured'] ) ? 0 : 1;
		$out['show_page_numbers'] = empty( $input['show_page_numbers'] ) ? 0 : 1;
		$out['open_in_new_tab']   = empty( $input['open_in_new_tab'] ) ? 0 : 1;
		$out['button_text']       = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : $out['button_text'];

		if ( '' === $out['button_text'] ) {
			$out['button_text'] = __( 'Download PDF', 'printora-pdf' );
		}

		$out['button_bg_color'] = $this->sanitize_color(
			isset( $input['button_bg_color'] ) ? $input['button_bg_color'] : '',
			'#1e1e1e'
		);
		$out['button_text_color'] = $this->sanitize_color(
			isset( $input['button_text_color'] ) ? $input['button_text_color'] : '',
			'#ffffff'
		);

		$out['button_position'] = $this->sanitize_choice(
			isset( $input['button_position'] ) ? $input['button_position'] : '',
			self::allowed_button_positions(),
			'after'
		);
		$out['button_align'] = $this->sanitize_choice(
			isset( $input['button_align'] ) ? $input['button_align'] : '',
			self::allowed_button_alignments(),
			'left'
		);
		$out['pdf_template'] = $this->sanitize_choice(
			isset( $input['pdf_template'] ) ? $input['pdf_template'] : '',
			self::allowed_pdf_templates(),
			'classic'
		);
		$out['classic_border_color'] = $this->sanitize_color(
			isset( $input['classic_border_color'] ) ? $input['classic_border_color'] : '',
			'#b45309'
		);
		$out['compact_header_bg'] = $this->sanitize_color(
			isset( $input['compact_header_bg'] ) ? $input['compact_header_bg'] : '',
			'#1f2937'
		);
		$out['orientation'] = $this->sanitize_choice(
			isset( $input['orientation'] ) ? $input['orientation'] : '',
			self::allowed_orientations(),
			'portrait'
		);
		$out['pdf_delivery'] = $this->sanitize_choice(
			isset( $input['pdf_delivery'] ) ? $input['pdf_delivery'] : '',
			self::allowed_pdf_deliveries(),
			'download'
		);

		$allowed = array_keys( self::get_public_post_types() );
		$chosen  = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $type ) {
				$type = sanitize_key( $type );
				if ( in_array( $type, $allowed, true ) ) {
					$chosen[] = $type;
				}
			}
		}
		$out['post_types'] = ! empty( $chosen ) ? array_values( array_unique( $chosen ) ) : array( 'post', 'page' );

		return $out;
	}

	/**
	 * Settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include PRINTORA_PATH . 'admin/views/settings-page.php';
	}
}
