<?php
/**
 * Butonul „Pune cardul în telefon”: pe pagina de mulțumire și în mailurile către client (procesare, finalizată).
 * Fără JavaScript. Linkul vine din /stare (ținut 12 ore), altfel https://card.bifo.ro/c/<local>.
 */

defined( 'ABSPATH' ) || exit;

/** Titlul după tipul cardului. Null când cardul localului nu dă nimic pe comenzi (alt tip decât puncte sau ștampile). */
function bifo_wc_titlu_card() {
	$stare = bifo_wc_stare();
	$tip   = isset( $stare['tip'] ) ? (string) $stare['tip'] : '';
	if ( '' === $tip || false !== strpos( $tip, 'punct' ) ) {
		return __( 'Strânge puncte la fiecare comandă', 'bifo-loyalty-card-for-woocommerce' );
	}
	if ( false !== strpos( $tip, 'stampil' ) ) {
		return __( 'Strânge ștampile la fiecare comandă', 'bifo-loyalty-card-for-woocommerce' );
	}
	return null;
}

function bifo_wc_pe_multumire( $order_id ) {
	static $aratat = false; // Unele teme (cele cu blocuri) rulează hookul de două ori.
	if ( $aratat ) {
		return;
	}
	$link  = bifo_wc_link_card();
	$titlu = $link ? bifo_wc_titlu_card() : null;
	if ( ! $titlu ) {
		return;
	}
	$aratat = true;
	?>
	<section class="bifo-card" style="margin:2em 0;padding:1.25em 1.5em;border:1px solid rgba(127,127,127,.35);border-radius:6px;clear:both">
		<h2 style="margin:0 0 .75em;font-size:1.25em;line-height:1.3"><?php echo esc_html( $titlu ); ?></h2>
		<a class="button wp-element-button" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener" style="display:inline-block;text-decoration:none"><?php esc_html_e( 'Pune cardul în telefon', 'bifo-loyalty-card-for-woocommerce' ); ?></a>
	</section>
	<?php
}
add_action( 'woocommerce_thankyou', 'bifo_wc_pe_multumire', 20 );

function bifo_wc_in_mail( $order, $catre_admin, $text_simplu, $email = null ) {
	if ( $catre_admin || ! is_object( $email ) || ! in_array( $email->id, array( 'customer_processing_order', 'customer_completed_order' ), true ) ) {
		return;
	}
	$link  = bifo_wc_link_card();
	$titlu = $link ? bifo_wc_titlu_card() : null;
	if ( ! $titlu ) {
		return;
	}
	$buton = __( 'Pune cardul în telefon', 'bifo-loyalty-card-for-woocommerce' );
	if ( $text_simplu ) {
		echo "\n" . esc_html( $titlu ) . "\n" . esc_html( $buton ) . ': ' . esc_url_raw( $link ) . "\n\n";
		return;
	}
	$fond  = sanitize_hex_color( get_option( 'woocommerce_email_base_color', '#7f54b3' ) );
	$fond  = $fond ? $fond : '#7f54b3';
	$scris = function_exists( 'wc_light_or_dark' ) ? wc_light_or_dark( $fond, '#202020', '#ffffff' ) : '#ffffff';
	?>
	<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin:0 0 32px">
		<tr>
			<td style="padding:8px 0 0">
				<h2 style="margin:0 0 12px"><?php echo esc_html( $titlu ); ?></h2>
				<a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;padding:12px 22px;background:<?php echo esc_attr( $fond ); ?>;color:<?php echo esc_attr( $scris ); ?>;text-decoration:none;font-weight:bold;border-radius:4px"><?php echo esc_html( $buton ); ?></a>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'woocommerce_email_after_order_table', 'bifo_wc_in_mail', 20, 4 );
