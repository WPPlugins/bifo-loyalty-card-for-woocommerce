<?php
/**
 * Comenzile spre Bifo: hookurile de stare pun comanda în coadă, coada trimite starea de acum.
 * Checkout-ul doar programează o acțiune (Action Scheduler din WooCommerce, altfel wp-cron); cererea pleacă în fundal.
 */

defined( 'ABSPATH' ) || exit;

/** Pauzele dintre încercări, după prima: 1 min, 5 min, 30 min, 2 h, 12 h. Apoi renunță. */
function bifo_wc_pauze() {
	return array( MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, 30 * MINUTE_IN_SECONDS, 2 * HOUR_IN_SECONDS, 12 * HOUR_IN_SECONDS );
}

/**
 * Plata la livrare (ramburs): banii vin abia la livrare. WooCommerce pune comanda ramburs direct în „processing”, deci până la „completed”
 * o trimitem ca „noua” (fără puncte), iar la „completed” ca „livrata” (punctele intră pe card). Metodele: `cod`, plus filtrul `bifo_wc_plati_la_livrare`
 * (alt modul de ramburs își adaugă aici id-ul metodei). Din 1.0.2 (21 dec 2026; Bifo dă punctele imediat ce plata e confirmată).
 */
function bifo_wc_plata_la_livrare( $order ) {
	$plati = (array) apply_filters( 'bifo_wc_plati_la_livrare', array( 'cod' ) );
	return $order instanceof WC_Order && in_array( (string) $order->get_payment_method(), array_map( 'strval', $plati ), true );
}

/** Starea WooCommerce -> starea Bifo. Restul (checkout-draft, stări adăugate de alte module) nu pleacă. Cu comanda: ramburs = „noua” până la „completed”. */
function bifo_wc_stare_bifo( $status, $order = null ) {
	$harta = array(
		'pending'    => 'noua',
		'on-hold'    => 'noua',
		'processing' => 'platita',
		'completed'  => 'livrata',
		'cancelled'  => 'anulata',
		'failed'     => 'anulata',
		'refunded'   => 'returnata',
	);
	$stare = isset( $harta[ $status ] ) ? $harta[ $status ] : null;
	if ( 'platita' === $stare && $order && bifo_wc_plata_la_livrare( $order ) ) {
		return 'noua';
	}
	return $stare;
}

/** Doar comenzile obișnuite, făcute după ce magazinul a pus cheia (comenzile vechi nu pleacă). */
function bifo_wc_comanda_buna( $order ) {
	if ( ! $order instanceof WC_Order || $order instanceof WC_Order_Refund || 'shop_order' !== $order->get_type() ) {
		return false;
	}
	$de_la   = (int) get_option( 'bifo_wc_de_la', 0 );
	$creata  = $order->get_date_created();
	return $de_la > 0 && $creata && $creata->getTimestamp() >= $de_la;
}

/** Numărul comenzii, în forma primită de Bifo: [A-Za-z0-9_.:#-], cel mult 64 de semne. */
function bifo_wc_numar( $order ) {
	$numar = preg_replace( '/[^A-Za-z0-9_.:#-]/', '-', (string) $order->get_order_number() );
	$numar = substr( $numar, 0, 64 );
	return '' === $numar ? (string) $order->get_id() : $numar;
}

/** Ora ultimei schimbări (ISO 8601, UTC). O rambursare nouă contează ca schimbare. */
function bifo_wc_la( $order ) {
	$data = $order->get_date_modified() ? $order->get_date_modified() : $order->get_date_created();
	$ts   = $data ? $data->getTimestamp() : time();
	foreach ( $order->get_refunds() as $rambursare ) {
		$creata = $rambursare->get_date_created();
		if ( $creata && $creata->getTimestamp() > $ts ) {
			$ts = $creata->getTimestamp();
		}
	}
	return gmdate( 'Y-m-d\TH:i:s\Z', $ts );
}

/**
 * Mesajul pentru POST /magazin/<local>/comanda. Doar câmpurile din contract: fără nume, telefon, adresă, produse.
 * Întoarce un șir cu motivul când comanda nu pleacă.
 */
function bifo_wc_mesaj( $order ) {
	$stare = bifo_wc_stare_bifo( $order->get_status(), $order );
	if ( ! $stare ) {
		return 'stare_' . $order->get_status();
	}
	$email = strtolower( trim( (string) $order->get_billing_email() ) );
	if ( ! is_email( $email ) ) {
		if ( in_array( $stare, array( 'noua', 'platita', 'livrata' ), true ) ) {
			return 'fara_email';
		}
		$email = '';
	}
	$mesaj = array(
		'comanda'   => bifo_wc_numar( $order ),
		'email'     => $email,
		'suma'      => round( (float) $order->get_total(), 2 ),
		'transport' => round( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), 2 ),
		'returnat'  => round( (float) $order->get_total_refunded(), 2 ),
		'moneda'    => $order->get_currency(),
		'stare'     => $stare,
		'la'        => bifo_wc_la( $order ),
	);
	if ( '' === $email ) {
		unset( $mesaj['email'] );
	}
	return $mesaj;
}

/* Coada: Action Scheduler (grupul „bifo”), altfel wp-cron. Argumentele: [id comandă, încercarea]. */

function bifo_wc_programeaza( $id, $incercare, $cand ) {
	if ( function_exists( 'as_schedule_single_action' ) ) {
		as_schedule_single_action( $cand, 'bifo_wc_trimite', array( (int) $id, (int) $incercare ), 'bifo' );
	} else {
		wp_schedule_single_event( $cand, 'bifo_wc_trimite', array( (int) $id, (int) $incercare ) );
	}
}

function bifo_wc_in_asteptare( $id, $incercare ) {
	$args = array( (int) $id, (int) $incercare );
	if ( function_exists( 'as_get_scheduled_actions' ) ) {
		$gasite = as_get_scheduled_actions(
			array(
				'hook'     => 'bifo_wc_trimite',
				'args'     => $args,
				'group'    => 'bifo',
				'status'   => ActionScheduler_Store::STATUS_PENDING,
				'per_page' => 1,
			),
			'ids'
		);
		return ! empty( $gasite );
	}
	return (bool) wp_next_scheduled( 'bifo_wc_trimite', $args );
}

function bifo_wc_scoate_din_coada( $id, $incercare ) {
	$args = array( (int) $id, (int) $incercare );
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'bifo_wc_trimite', $args, 'bifo' );
	} else {
		wp_clear_scheduled_hook( 'bifo_wc_trimite', $args );
	}
}

/**
 * Pune comanda în coadă. Coada citește starea în clipa trimiterii, deci o comandă pusă de două ori
 * pleacă o dată, cu ultima stare. O reîncercare care așteaptă e înlocuită de o trimitere acum.
 */
function bifo_wc_pune_in_coada( $order_id ) {
	if ( ! bifo_wc_local() ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! bifo_wc_comanda_buna( $order ) ) {
		return;
	}
	$id = $order->get_id();
	if ( bifo_wc_in_asteptare( $id, 0 ) ) {
		return;
	}
	for ( $i = 1, $n = count( bifo_wc_pauze() ); $i <= $n; $i++ ) {
		bifo_wc_scoate_din_coada( $id, $i );
	}
	bifo_wc_programeaza( $id, 0, time() );
}

add_action( 'woocommerce_order_status_changed', 'bifo_wc_pune_in_coada', 20, 1 );
add_action( 'woocommerce_payment_complete', 'bifo_wc_pune_in_coada', 20, 1 );
add_action( 'woocommerce_order_refunded', 'bifo_wc_pune_in_coada', 20, 1 );
add_action( 'woocommerce_order_partially_refunded', 'bifo_wc_pune_in_coada', 20, 1 );

/** Trimite starea de acum a comenzii. Rețea căzută, peste 10 s, 5xx sau 409 frana = încă o încercare; alt 4xx = gata. */
function bifo_wc_trimite( $order_id, $incercare = 0 ) {
	$local = bifo_wc_local();
	$order = wc_get_order( $order_id );
	if ( ! $local || ! bifo_wc_comanda_buna( $order ) ) {
		return;
	}
	$mesaj = bifo_wc_mesaj( $order );
	if ( ! is_array( $mesaj ) ) {
		if ( 'fara_email' === $mesaj ) {
			bifo_wc_jurnal( bifo_wc_numar( $order ), '', __( 'Nu a plecat: comanda nu are adresă de e-mail.', 'bifo-loyalty-card-for-woocommerce' ), false );
		}
		return;
	}
	$rez = bifo_wc_cerere( 'POST', '/magazin/' . rawurlencode( $local ) . '/comanda', wp_json_encode( $mesaj ) );

	if ( null === $rez['eroare'] ) {
		$d    = $rez['date'];
		$text = ! empty( $d['repetata'] ) ? __( 'Primită deja.', 'bifo-loyalty-card-for-woocommerce' )
			: ( ! empty( $d['card'] ) ? __( 'Primită. Clientul are card Bifo.', 'bifo-loyalty-card-for-woocommerce' ) : __( 'Primită. Clientul nu are card Bifo.', 'bifo-loyalty-card-for-woocommerce' ) );
		if ( ! empty( $d['de_verificat'] ) ) {
			$text .= ' ' . __( 'Comanda așteaptă verificarea în aplicația Bifo.', 'bifo-loyalty-card-for-woocommerce' );
		}
		bifo_wc_jurnal( $mesaj['comanda'], $mesaj['stare'], $text, true );
		return;
	}

	$pauze    = bifo_wc_pauze();
	$reincerc = 0 === $rez['cod'] || $rez['cod'] >= 500 || ( 409 === $rez['cod'] && 'frana' === $rez['eroare'] );
	$motiv    = bifo_wc_mesaj_eroare( $rez );
	if ( $reincerc && $incercare < count( $pauze ) ) {
		$pauza = $pauze[ $incercare ];
		if ( 'frana' === $rez['eroare'] ) {
			$pauza = max( $pauza, HOUR_IN_SECONDS ); // Contractul: la frână, din nou peste o oră.
		}
		bifo_wc_programeaza( $order->get_id(), $incercare + 1, time() + $pauza );
		/* translators: %s: eroarea */
		bifo_wc_jurnal( $mesaj['comanda'], $mesaj['stare'], sprintf( __( '%s Modulul încearcă din nou.', 'bifo-loyalty-card-for-woocommerce' ), $motiv ), false );
		return;
	}
	$nota = $reincerc
		/* translators: 1: numărul de încercări, 2: ultima eroare */
		? sprintf( __( 'Bifo nu a primit starea comenzii după %1$d încercări. Ultima eroare: %2$s', 'bifo-loyalty-card-for-woocommerce' ), $incercare + 1, $motiv )
		/* translators: %s: eroarea */
		: sprintf( __( 'Bifo nu a primit starea comenzii. %s', 'bifo-loyalty-card-for-woocommerce' ), $motiv );
	bifo_wc_jurnal( $mesaj['comanda'], $mesaj['stare'], $nota, false );
	$order->add_order_note( $nota );
}
add_action( 'bifo_wc_trimite', 'bifo_wc_trimite', 10, 2 );
