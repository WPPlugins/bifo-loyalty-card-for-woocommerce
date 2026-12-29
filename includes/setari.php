<?php
/**
 * WooCommerce > Bifo: cheia de legătură, „Verifică legătura” și ultimele trimiteri.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		$pagina = add_submenu_page( 'woocommerce', 'Bifo', 'Bifo', 'manage_woocommerce', 'bifo', 'bifo_wc_pagina_setari' );
		if ( $pagina ) {
			add_action( 'load-' . $pagina, 'bifo_wc_salveaza_setari' );
		}
	},
	60
);

add_filter(
	'plugin_action_links_' . plugin_basename( BIFO_WC_FISIER ),
	function ( $linkuri ) {
		array_unshift( $linkuri, '<a href="' . esc_url( admin_url( 'admin.php?page=bifo' ) ) . '">' . esc_html__( 'Setări', 'bifo-loyalty-card-for-woocommerce' ) . '</a>' );
		return $linkuri;
	}
);

/** Mesajul de după salvare, ținut până la pagina următoare (PRG). */
function bifo_wc_anunta( $fel, $text ) {
	set_transient( 'bifo_wc_anunt_' . get_current_user_id(), array( $fel, $text ), MINUTE_IN_SECONDS );
}

function bifo_wc_anunt_verificare( $rez ) {
	if ( null === $rez['eroare'] ) {
		$nume = isset( $rez['date']['nume'] ) ? sanitize_text_field( (string) $rez['date']['nume'] ) : '';
		bifo_wc_anunta( 'success', ( '' !== $nume ? $nume . ': ' : '' ) . __( 'Legătura merge.', 'bifo-loyalty-card-for-woocommerce' ) );
	} else {
		bifo_wc_anunta( 'error', bifo_wc_mesaj_eroare( $rez, true ) );
	}
}

function bifo_wc_salveaza_setari() {
	$metoda = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'post' !== $metoda || empty( $_POST['bifo_actiune'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Nu ai voie să schimbi aceste setări.', 'bifo-loyalty-card-for-woocommerce' ) );
	}
	check_admin_referer( 'bifo_wc_setari' );
	$actiune = sanitize_key( wp_unslash( $_POST['bifo_actiune'] ) );

	if ( 'scoate' === $actiune ) {
		update_option( 'bifo_wc_cheie', '', false );
		delete_option( 'bifo_wc_stare' );
		delete_transient( 'bifo_wc_stare_proaspata' );
		bifo_wc_anunta( 'success', __( 'Cheia a fost scoasă. Magazinul nu mai trimite comenzi la Bifo.', 'bifo-loyalty-card-for-woocommerce' ) );
	} elseif ( 'salveaza' === $actiune ) {
		// Cheia bună are doar litere, cifre și „. _ - + / =”, pe care sanitize_text_field nu le schimbă. Forma o verifică bifo_wc_local() mai jos.
		$noua = bifo_wc_curata_cheie( isset( $_POST['bifo_cheie'] ) ? sanitize_text_field( wp_unslash( $_POST['bifo_cheie'] ) ) : '' );
		if ( '' === $noua && '' !== bifo_wc_cheie() ) {
			bifo_wc_anunt_verificare( bifo_wc_verifica() );
		} elseif ( null === bifo_wc_local( $noua ) ) {
			bifo_wc_anunta( 'error', __( 'Cheia nu are forma bună. Copiaz-o întreagă din aplicația Bifo: numele localului, un punct, apoi codul.', 'bifo-loyalty-card-for-woocommerce' ) );
		} else {
			update_option( 'bifo_wc_cheie', $noua, false );
			if ( ! get_option( 'bifo_wc_de_la' ) ) {
				update_option( 'bifo_wc_de_la', time(), false );
			}
			delete_transient( 'bifo_wc_stare_proaspata' );
			bifo_wc_anunt_verificare( bifo_wc_verifica() );
		}
	} elseif ( 'verifica' === $actiune ) {
		bifo_wc_anunt_verificare( bifo_wc_verifica() );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bifo' ) );
	exit;
}

/** Starea Bifo cu diacritice, pentru tabel. */
function bifo_wc_stare_citita( $stare ) {
	$nume = array(
		'noua'      => __( 'nouă', 'bifo-loyalty-card-for-woocommerce' ),
		'platita'   => __( 'plătită', 'bifo-loyalty-card-for-woocommerce' ),
		'livrata'   => __( 'livrată', 'bifo-loyalty-card-for-woocommerce' ),
		'anulata'   => __( 'anulată', 'bifo-loyalty-card-for-woocommerce' ),
		'returnata' => __( 'returnată', 'bifo-loyalty-card-for-woocommerce' ),
	);
	return isset( $nume[ $stare ] ) ? $nume[ $stare ] : $stare;
}

function bifo_wc_pagina_setari() {
	$cheie  = bifo_wc_cheie();
	$anunt  = get_transient( 'bifo_wc_anunt_' . get_current_user_id() );
	$jurnal = get_option( 'bifo_wc_jurnal', array() );
	delete_transient( 'bifo_wc_anunt_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1>Bifo</h1>
		<?php if ( is_array( $anunt ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $anunt[0] ); ?>"><p><?php echo esc_html( $anunt[1] ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Modulul trimite la Bifo starea fiecărei comenzi noi. Clientul cu card Bifo primește puncte pentru comenzile plătite; la ramburs, după livrare.', 'bifo-loyalty-card-for-woocommerce' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'bifo_wc_setari' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bifo_cheie"><?php esc_html_e( 'Cheia de legătură', 'bifo-loyalty-card-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="bifo_cheie" name="bifo_cheie" class="regular-text code" value="" autocomplete="off" spellcheck="false"
							placeholder="<?php echo esc_attr( '' !== $cheie ? bifo_wc_cheie_ascunsa( $cheie ) : 'localul-tau.xxxxxxxx' ); ?>">
						<p class="description">
							<?php if ( '' !== $cheie ) : ?>
								<?php
								/* translators: %s: începutul cheiei salvate */
								printf( esc_html__( 'Cheia salvată începe cu %s. Pune aici o cheie nouă doar dacă ai făcut alta.', 'bifo-loyalty-card-for-woocommerce' ), '<code>' . esc_html( bifo_wc_cheie_ascunsa( $cheie ) ) . '</code>' );
								?>
							<?php else : ?>
								<?php esc_html_e( 'Cheia o creezi în aplicația Bifo. Aplicația o arată o singură dată.', 'bifo-loyalty-card-for-woocommerce' ); ?>
							<?php endif; ?>
						</p>
						<?php if ( 'https://card.bifo.ro' !== bifo_wc_adresa() ) : ?>
							<p class="description">
								<?php
								/* translators: %s: adresa serverului */
								printf( esc_html__( 'Serverul Bifo din BIFO_ADRESA: %s', 'bifo-loyalty-card-for-woocommerce' ), '<code>' . esc_html( bifo_wc_adresa() ) . '</code>' );
								?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" name="bifo_actiune" value="salveaza" class="button button-primary"><?php esc_html_e( 'Salvează', 'bifo-loyalty-card-for-woocommerce' ); ?></button>
				<?php if ( '' !== $cheie ) : ?>
					<button type="submit" name="bifo_actiune" value="verifica" class="button"><?php esc_html_e( 'Verifică legătura', 'bifo-loyalty-card-for-woocommerce' ); ?></button>
					<button type="submit" name="bifo_actiune" value="scoate" class="button-link button-link-delete" style="margin-left:12px"><?php esc_html_e( 'Scoate cheia', 'bifo-loyalty-card-for-woocommerce' ); ?></button>
				<?php endif; ?>
			</p>
		</form>

		<?php if ( is_array( $jurnal ) && $jurnal ) : ?>
			<h2><?php esc_html_e( 'Ultimele trimiteri', 'bifo-loyalty-card-for-woocommerce' ); ?></h2>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr>
					<th><?php esc_html_e( 'Ora', 'bifo-loyalty-card-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Comanda', 'bifo-loyalty-card-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Starea trimisă', 'bifo-loyalty-card-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Rezultatul', 'bifo-loyalty-card-for-woocommerce' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( array_slice( $jurnal, 0, 10 ) as $rand ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'j M, H:i', (int) $rand['la'] ) ); ?></td>
						<td><?php echo esc_html( '#' . $rand['comanda'] ); ?></td>
						<td><?php echo esc_html( bifo_wc_stare_citita( $rand['stare'] ) ); ?></td>
						<td style="color:<?php echo $rand['bun'] ? 'inherit' : '#b32d2e'; ?>"><?php echo esc_html( $rand['text'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

// Textul propus pentru pagina de confidențialitate a magazinului (Setări > Confidențialitate).
add_action(
	'admin_init',
	function () {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'Bifo',
				'<p>' . esc_html__( 'Când plasezi o comandă, magazinul trimite la Bifo (card.bifo.ro) adresa ta de e-mail, numărul comenzii, totalul și starea ei. Bifo folosește aceste date ca să-ți dea puncte pe cardul de fidelitate al magazinului. Dacă nu ai cardul, Bifo nu păstrează comanda.', 'bifo-loyalty-card-for-woocommerce' ) . '</p>'
			);
		}
	}
);
