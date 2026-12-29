<?php
/**
 * Cheia, semnătura și cererile către serverul Bifo (API-ul public: https://card.bifo.ro/api/magazin/openapi.json).
 */

defined( 'ABSPATH' ) || exit;

/** Adresa serverului. Implicit https://card.bifo.ro; pentru probe, constanta BIFO_ADRESA din wp-config.php. */
function bifo_wc_adresa() {
	$adresa = defined( 'BIFO_ADRESA' ) && is_string( BIFO_ADRESA ) && '' !== BIFO_ADRESA ? BIFO_ADRESA : 'https://card.bifo.ro';
	return untrailingslashit( $adresa );
}

function bifo_wc_cheie() {
	$cheie = get_option( 'bifo_wc_cheie', '' );
	return is_string( $cheie ) ? $cheie : '';
}

/** Cheia lipită de om, fără spații și rânduri noi. */
function bifo_wc_curata_cheie( $text ) {
	return preg_replace( '/\s+/u', '', (string) $text );
}

/** Localul = textul până la primul punct. Null dacă cheia nu are forma `<local>.<secret>`. */
function bifo_wc_local( $cheie = null ) {
	$cheie = null === $cheie ? bifo_wc_cheie() : $cheie;
	if ( ! preg_match( '/^([A-Za-z0-9_-]{1,64})\.([A-Za-z0-9_\-+\/=.]{16,256})$/', $cheie, $m ) ) {
		return null;
	}
	return $m[1];
}

/** Cheia arătată după salvare: primele 6 semne și „…”. */
function bifo_wc_cheie_ascunsa( $cheie ) {
	return '' === $cheie ? '' : substr( $cheie, 0, 6 ) . '…';
}

/**
 * Cerere semnată: X-Bifo-Timp + X-Bifo-Semnatura = sha256=HMAC(cheia întreagă, "<timp>.<corpul brut>").
 * Întoarce ['cod' => int (0 = rețea), 'eroare' => string|null, 'date' => array|null, 'detaliu' => string].
 */
function bifo_wc_cerere( $metoda, $cale, $corp = '' ) {
	$cheie = bifo_wc_cheie();
	if ( null === bifo_wc_local( $cheie ) ) {
		return array( 'cod' => 0, 'eroare' => 'fara_cheie', 'date' => null, 'detaliu' => '' );
	}
	$timp = (string) time();
	$args = array(
		'method'      => $metoda,
		'timeout'     => 10,
		'redirection' => 0,
		'user-agent'  => 'Bifo-WooCommerce/' . BIFO_WC_VERSIUNE . '; WordPress/' . get_bloginfo( 'version' ),
		'headers'     => array(
			'Accept'           => 'application/json',
			'X-Bifo-Timp'      => $timp,
			'X-Bifo-Semnatura' => 'sha256=' . hash_hmac( 'sha256', $timp . '.' . $corp, $cheie ),
		),
	);
	if ( 'POST' === $metoda ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = $corp;
	}
	$raspuns = wp_remote_request( bifo_wc_adresa() . $cale, $args );
	if ( is_wp_error( $raspuns ) ) {
		return array( 'cod' => 0, 'eroare' => 'retea', 'date' => null, 'detaliu' => $raspuns->get_error_message() );
	}
	$cod  = (int) wp_remote_retrieve_response_code( $raspuns );
	$date = json_decode( wp_remote_retrieve_body( $raspuns ), true );
	$date = is_array( $date ) ? $date : null;
	$ok   = $cod >= 200 && $cod < 300 && $date && ! empty( $date['ok'] );
	if ( $ok ) {
		$eroare = null;
	} elseif ( $date && isset( $date['eroare'] ) && is_string( $date['eroare'] ) ) {
		$eroare = $date['eroare'];
	} else {
		$eroare = $cod >= 500 ? 'server' : 'http_' . $cod;
	}
	return array( 'cod' => $cod, 'eroare' => $eroare, 'date' => $date, 'detaliu' => '' );
}

/** Eroarea spusă pe românește. $sfat = și ce să facă omul (pe pagina de setări); fără el, pentru jurnal și notele comenzilor. */
function bifo_wc_mesaj_eroare( $rez, $sfat = false ) {
	$din_nou = $sfat ? ' ' . __( 'Încearcă din nou peste câteva minute.', 'bifo-loyalty-card-for-woocommerce' ) : '';
	$cod = isset( $rez['cod'] ) ? (int) $rez['cod'] : 0;
	switch ( isset( $rez['eroare'] ) ? $rez['eroare'] : '' ) {
		case 'fara_cheie':
			return __( 'Lipsește cheia de legătură.', 'bifo-loyalty-card-for-woocommerce' );
		case 'retea':
			return __( 'Serverul Bifo nu răspunde.', 'bifo-loyalty-card-for-woocommerce' ) . $din_nou;
		case 'cheie':
			return __( 'Cheia nu este bună. Creează o cheie nouă în aplicația Bifo și pune-o aici.', 'bifo-loyalty-card-for-woocommerce' );
		case 'semnatura':
			return __( 'Serverul Bifo nu recunoaște semnătura. Verifică dacă ora serverului magazinului este corectă.', 'bifo-loyalty-card-for-woocommerce' );
		case 'local':
			return __( 'Bifo nu găsește localul din cheie sau legătura este oprită.', 'bifo-loyalty-card-for-woocommerce' );
		case 'oprit':
			return __( 'Bifo a oprit legătura pentru acest local. Scrie-ne la support@bifo.ro.', 'bifo-loyalty-card-for-woocommerce' );
		case 'prea_des':
			return __( 'Au fost prea multe încercări greșite. Încearcă din nou peste 10 minute.', 'bifo-loyalty-card-for-woocommerce' );
		case 'frana':
			return __( 'Bifo a primit prea multe comenzi într-o oră.', 'bifo-loyalty-card-for-woocommerce' );
		case 'cerere':
			$camp = isset( $rez['date']['camp'] ) ? (string) $rez['date']['camp'] : '';
			/* translators: %s: numele câmpului respins */
			return '' !== $camp ? sprintf( __( 'Bifo nu a acceptat câmpul „%s” al comenzii.', 'bifo-loyalty-card-for-woocommerce' ), $camp ) : __( 'Bifo nu a acceptat datele comenzii.', 'bifo-loyalty-card-for-woocommerce' );
		case 'server':
			return __( 'Serverul Bifo are o problemă.', 'bifo-loyalty-card-for-woocommerce' ) . $din_nou;
	}
	/* translators: %d: codul HTTP */
	return sprintf( __( 'Serverul Bifo a răspuns cu eroarea %d.', 'bifo-loyalty-card-for-woocommerce' ), $cod ) . $din_nou;
}

/**
 * GET /magazin/<local>/stare. Ține numele, linkul cardului și tipul în bifo_wc_stare (12 ore proaspete).
 */
function bifo_wc_verifica() {
	$local = bifo_wc_local();
	$rez   = bifo_wc_cerere( 'GET', '/magazin/' . rawurlencode( (string) $local ) . '/stare' );
	if ( null === $rez['eroare'] ) {
		$d = $rez['date'];
		update_option(
			'bifo_wc_stare',
			array(
				'local'     => $local,
				'nume'      => isset( $d['nume'] ) ? sanitize_text_field( (string) $d['nume'] ) : '',
				'link_card' => isset( $d['link_card'] ) ? esc_url_raw( (string) $d['link_card'], array( 'https', 'http' ) ) : '',
				'tip'       => isset( $d['tip'] ) ? sanitize_key( (string) $d['tip'] ) : '',
				'la'        => time(),
			),
			false
		);
		set_transient( 'bifo_wc_stare_proaspata', 1, 12 * HOUR_IN_SECONDS );
	} else {
		// Serverul nu răspunde: nu-l mai întrebăm la fiecare pagină, încercăm din nou peste o oră.
		set_transient( 'bifo_wc_stare_proaspata', 1, HOUR_IN_SECONDS );
	}
	return $rez;
}

/** Ce știm despre local din ultimul /stare reușit, doar dacă e pentru localul din cheia de acum. */
function bifo_wc_stare() {
	$stare = get_option( 'bifo_wc_stare', array() );
	if ( ! is_array( $stare ) || empty( $stare['local'] ) || bifo_wc_local() !== $stare['local'] ) {
		return array();
	}
	return $stare;
}

/** Cere în fundal un /stare nou când cel ținut are peste 12 ore. Nu întârzie pagina. */
function bifo_wc_reimprospateaza_in_fundal() {
	if ( get_transient( 'bifo_wc_stare_proaspata' ) ) {
		return;
	}
	set_transient( 'bifo_wc_stare_proaspata', 1, 10 * MINUTE_IN_SECONDS );
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		if ( ! as_has_scheduled_action( 'bifo_wc_reimprospateaza', array(), 'bifo' ) ) {
			as_enqueue_async_action( 'bifo_wc_reimprospateaza', array(), 'bifo' );
		}
	} elseif ( ! wp_next_scheduled( 'bifo_wc_reimprospateaza' ) ) {
		wp_schedule_single_event( time(), 'bifo_wc_reimprospateaza' );
	}
}
add_action(
	'bifo_wc_reimprospateaza',
	function () {
		if ( bifo_wc_local() ) {
			bifo_wc_verifica();
		}
	}
);

/** Linkul cardului: link_card din /stare, altfel https://card.bifo.ro/c/<local>. */
function bifo_wc_link_card() {
	$local = bifo_wc_local();
	if ( ! $local ) {
		return '';
	}
	bifo_wc_reimprospateaza_in_fundal();
	$stare = bifo_wc_stare();
	if ( ! empty( $stare['link_card'] ) ) {
		return $stare['link_card'];
	}
	return 'https://card.bifo.ro/c/' . rawurlencode( $local );
}

/** Jurnalul ultimelor 25 de trimiteri, arătat pe pagina de setări. */
function bifo_wc_jurnal( $comanda, $stare, $text, $bun ) {
	$jurnal = get_option( 'bifo_wc_jurnal', array() );
	$jurnal = is_array( $jurnal ) ? $jurnal : array();
	array_unshift(
		$jurnal,
		array(
			'la'      => time(),
			'comanda' => (string) $comanda,
			'stare'   => (string) $stare,
			'text'    => (string) $text,
			'bun'     => (bool) $bun,
		)
	);
	update_option( 'bifo_wc_jurnal', array_slice( $jurnal, 0, 25 ), false );
}
