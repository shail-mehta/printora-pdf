<?php
/**
 * Shortcode for builders.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Shortcode
 */
class PRINTORA_Shortcode {

	/**
	 * Register.
	 */
	public function __construct() {
		add_shortcode( 'printora_pdf', array( $this, 'render' ) );
	}

	/**
	 * [printora_pdf id="" text=""]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => 0,
				'text' => '',
			),
			$atts,
			'printora_pdf'
		);

		$post_id = absint( $atts['id'] );
		if ( ! $post_id ) {
			$post_id = get_the_ID();
		}

		return PRINTORA_Frontend::render_button( $post_id, sanitize_text_field( $atts['text'] ) );
	}
}
