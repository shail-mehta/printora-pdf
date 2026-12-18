<?php
/**
 * Settings page.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap printora-settings">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form method="post" action="options.php">
		<?php
		settings_fields( 'printora_settings_group' );
		do_settings_sections( 'printora-pdf' );
		submit_button();
		?>
	</form>

	<hr />

	<h2><?php esc_html_e( 'Usage', 'printora-pdf' ); ?></h2>
	<p><?php esc_html_e( 'When enabled, a download button can appear on singular posts, pages, and selected custom post types. Disable per entry from the Printora PDF metabox if needed.', 'printora-pdf' ); ?></p>
	<p>
		<?php esc_html_e( 'Shortcode:', 'printora-pdf' ); ?>
		<code>[printora_pdf]</code>
		<?php esc_html_e( 'or', 'printora-pdf' ); ?>
		<code>[printora_pdf id="123" text="Download PDF"]</code>
	</p>
</div>
