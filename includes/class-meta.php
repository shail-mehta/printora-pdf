<?php
/**
 * Per-entry enable/disable meta.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Meta
 */
class PRINTORA_Meta {

	const META_KEY = '_printora_enabled';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register metabox for selected types.
	 */
	public function add_box() {
		$types = PRINTORA_Settings::get( 'post_types', array( 'post', 'page' ) );
		if ( ! is_array( $types ) ) {
			return;
		}

		foreach ( $types as $type ) {
			add_meta_box(
				'printora_meta',
				__( 'Printora PDF', 'printora-pdf' ),
				array( $this, 'render_box' ),
				$type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Metabox UI.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_box( $post ) {
		wp_nonce_field( 'printora_save_meta', 'printora_meta_nonce' );
		$value = get_post_meta( $post->ID, self::META_KEY, true );
		// Default / empty / legacy "default" = enabled.
		if ( '' === $value || false === $value || 'default' === $value ) {
			$value = '1';
		}
		?>
		<p>
			<label for="printora_enabled"><strong><?php esc_html_e( 'PDF download', 'printora-pdf' ); ?></strong></label>
		</p>
		<select name="printora_enabled" id="printora_enabled" style="width:100%;">
			<option value="1" <?php selected( (string) $value, '1' ); ?>><?php esc_html_e( 'Enable', 'printora-pdf' ); ?></option>
			<option value="0" <?php selected( (string) $value, '0' ); ?>><?php esc_html_e( 'Disable', 'printora-pdf' ); ?></option>
		</select>
		<p class="description"><?php esc_html_e( 'Disable to hide the PDF button for this entry. Global settings still apply when enabled.', 'printora-pdf' ); ?></p>
		<?php
	}

	/**
	 * Save meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['printora_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['printora_meta_nonce'] ) ), 'printora_save_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['printora_enabled'] ) ) {
			return;
		}

		$raw = sanitize_text_field( wp_unslash( $_POST['printora_enabled'] ) );
		if ( '0' === $raw ) {
			update_post_meta( $post_id, self::META_KEY, '0' );
			return;
		}

		// Enable (default): store "1" and clear legacy "default" values.
		if ( '1' === $raw || 'default' === $raw ) {
			update_post_meta( $post_id, self::META_KEY, '1' );
		}
	}

	/**
	 * Whether PDF is allowed for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_allowed_for_post( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! PRINTORA_Settings::is_enabled() ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		$types = PRINTORA_Settings::get( 'post_types', array( 'post', 'page' ) );
		if ( ! is_array( $types ) || ! in_array( $post->post_type, $types, true ) ) {
			return false;
		}

		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		$meta = get_post_meta( $post_id, self::META_KEY, true );
		// Explicit disable only; empty / "1" / legacy "default" = enabled.
		if ( '0' === (string) $meta ) {
			return false;
		}

		return true;
	}
}
