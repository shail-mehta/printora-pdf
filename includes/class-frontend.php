<?php
/**
 * Front-end button output.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Frontend
 */
class PRINTORA_Frontend {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_filter( 'the_content', array( $this, 'inject_button' ), 20 );
	}

	/**
	 * Inject download button on singular views.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function inject_button( $content ) {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		if ( 1 !== (int) PRINTORA_Settings::get( 'auto_display', 1 ) ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || ! PRINTORA_Meta::is_allowed_for_post( $post_id ) ) {
			return $content;
		}

		$button   = self::render_button( $post_id );
		$position = PRINTORA_Settings::get( 'button_position', 'after' );
		$position = in_array( $position, PRINTORA_Settings::allowed_button_positions(), true ) ? $position : 'after';

		if ( 'before' === $position ) {
			return $button . $content;
		}

		return $content . $button;
	}

	/**
	 * Button markup.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $label   Optional label.
	 * @return string
	 */
	public static function render_button( $post_id, $label = '' ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! PRINTORA_Meta::is_allowed_for_post( $post_id ) ) {
			return '';
		}

		if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
			return '';
		}

		if ( '' === $label ) {
			$label = (string) PRINTORA_Settings::get( 'button_text', __( 'Download PDF', 'printora-pdf' ) );
		}

		$align = PRINTORA_Settings::get( 'button_align', 'left' );
		$align = in_array( $align, PRINTORA_Settings::allowed_button_alignments(), true ) ? $align : 'left';

		$bg = sanitize_hex_color( PRINTORA_Settings::get( 'button_bg_color', '#1e1e1e' ) );
		if ( ! $bg ) {
			$bg = '#1e1e1e';
		}

		$text_color = sanitize_hex_color( PRINTORA_Settings::get( 'button_text_color', '#ffffff' ) );
		if ( ! $text_color ) {
			$text_color = '#ffffff';
		}

		$style = sprintf(
			'background-color:%1$s;color:%2$s;',
			$bg,
			$text_color
		);

		$target = '';
		$rel    = '';
		if ( 1 === (int) PRINTORA_Settings::get( 'open_in_new_tab', 0 ) ) {
			$target = ' target="_blank"';
			$rel    = ' rel="noopener noreferrer"';
		}

		$url = PRINTORA_Generator::get_download_url( $post_id );

		return sprintf(
			'<p class="printora-wrap printora-align-%1$s"><a class="printora-button" href="%2$s" style="%3$s"%4$s%5$s>%6$s</a></p>',
			esc_attr( $align ),
			esc_url( $url ),
			esc_attr( $style ),
			$target,
			$rel,
			esc_html( $label )
		);
	}
}
