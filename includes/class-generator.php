<?php
/**
 * PDF download endpoint + Dompdf generation.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Generator
 */
class PRINTORA_Generator {

	const QUERY_VAR = 'printora_download';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_rewrite' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_download' ) );
	}

	/**
	 * Rewrite rule (optional pretty URL; query args also work).
	 */
	public function add_rewrite() {
		add_rewrite_rule(
			'^printora-pdf/([0-9]+)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * Query var.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Public download URL for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_download_url( $post_id ) {
		$post_id = absint( $post_id );
		return wp_nonce_url(
			add_query_arg(
				array(
					self::QUERY_VAR => $post_id,
				),
				home_url( '/' )
			),
			'printora_download_' . $post_id,
			'printora_nonce'
		);
	}

	/**
	 * Serve PDF when requested.
	 */
	public function maybe_download() {
		$post_id = absint( get_query_var( self::QUERY_VAR ) );
		if ( ! $post_id && isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$post_id = absint( wp_unslash( $_GET[ self::QUERY_VAR ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( ! $post_id ) {
			return;
		}

		$nonce = isset( $_GET['printora_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['printora_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'printora_download_' . $post_id ) ) {
			wp_die( esc_html__( 'Invalid PDF download request.', 'printora-pdf' ), 403 );
		}

		if ( ! PRINTORA_Meta::is_allowed_for_post( $post_id ) ) {
			wp_die( esc_html__( 'PDF download is not available for this content.', 'printora-pdf' ), 403 );
		}

		if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
			wp_die( esc_html__( 'PDF library is not installed. Run composer install in the plugin directory.', 'printora-pdf' ), 500 );
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			wp_die( esc_html__( 'Content not found.', 'printora-pdf' ), 404 );
		}

		$html = PRINTORA_Content::build_html( $post );

		$uploads = wp_upload_dir();
		$chroot  = array( ABSPATH );
		if ( ! empty( $uploads['basedir'] ) ) {
			$chroot[] = $uploads['basedir'];
		}

		$orientation = PRINTORA_Settings::get( 'orientation', 'portrait' );
		$orientation = in_array( $orientation, PRINTORA_Settings::allowed_orientations(), true ) ? $orientation : 'portrait';

		$delivery = PRINTORA_Settings::get( 'pdf_delivery', 'download' );
		$delivery = in_array( $delivery, PRINTORA_Settings::allowed_pdf_deliveries(), true ) ? $delivery : 'download';

		$options = new \Dompdf\Options();
		$options->set( 'isRemoteEnabled', true );
		$options->set( 'defaultFont', 'DejaVu Sans' );
		$options->setChroot( $chroot );

		$dompdf = new \Dompdf\Dompdf( $options );
		$dompdf->setPaper( 'a4', $orientation );
		$dompdf->loadHtml( $html, 'UTF-8' );
		$dompdf->render();

		if ( 1 === (int) PRINTORA_Settings::get( 'show_page_numbers', 1 ) ) {
			self::add_page_numbers( $dompdf );
		}

		$filename = sanitize_file_name( get_the_title( $post ) );
		if ( '' === $filename ) {
			$filename = 'document-' . $post_id;
		}
		$filename .= '.pdf';

		nocache_headers();
		$dompdf->stream(
			$filename,
			array(
				'Attachment' => ( 'inline' === $delivery ) ? 0 : 1,
			)
		);
		exit;
	}

	/**
	 * Add page numbers to the rendered PDF.
	 *
	 * @param \Dompdf\Dompdf $dompdf Dompdf instance.
	 */
	private static function add_page_numbers( $dompdf ) {
		$canvas  = $dompdf->getCanvas();
		$metrics = $dompdf->getFontMetrics();
		$font    = $metrics->getFont( 'DejaVu Sans' );
		if ( ! $font ) {
			return;
		}

		$width  = $canvas->get_width();
		$height = $canvas->get_height();
		$size   = 9;
		$text   = '{PAGE_NUM} / {PAGE_COUNT}';
		$text_w = $metrics->getTextWidth( '0 / 0', $font, $size );
		$x      = max( 24, ( $width - $text_w ) / 2 );
		$y      = max( 18, $height - 28 );

		$canvas->page_text( $x, $y, $text, $font, $size, array( 0.4, 0.4, 0.4 ) );
	}
}
