<?php
/**
 * Dezinstalarea: șterge setările, jurnalul și coada modulului.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/*
 * Modulul vechi „Bifo” (folderul bifo-woocommerce) folosește aceeași cheie, același jurnal și aceeași coadă.
 * Cât e instalat, datele rămân ale lui: le șterge propria lui dezinstalare.
 */
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
if ( array_key_exists( 'bifo-woocommerce/bifo-woocommerce.php', get_plugins() ) ) {
	return;
}

foreach ( array( 'bifo_wc_cheie', 'bifo_wc_de_la', 'bifo_wc_stare', 'bifo_wc_jurnal' ) as $bifo_wc_optiune ) {
	delete_option( $bifo_wc_optiune );
}
delete_transient( 'bifo_wc_stare_proaspata' );

wp_unschedule_hook( 'bifo_wc_trimite' );
wp_unschedule_hook( 'bifo_wc_reimprospateaza' );

// Coada din Action Scheduler: acțiunile grupului „bifo”, oricare le-ar fi starea.
if ( function_exists( 'as_get_scheduled_actions' ) && class_exists( 'ActionScheduler' ) ) {
	as_unschedule_all_actions( '', array(), 'bifo' );
	$bifo_wc_ids = as_get_scheduled_actions(
		array(
			'group'    => 'bifo',
			'status'   => '',
			'per_page' => -1,
		),
		'ids'
	);
	foreach ( $bifo_wc_ids as $bifo_wc_id ) {
		ActionScheduler::store()->delete_action( $bifo_wc_id );
	}
}
