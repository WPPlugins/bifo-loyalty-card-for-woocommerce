<?php
/**
 * Plugin Name:          Bifo Loyalty Card for WooCommerce
 * Plugin URI:           https://bifo.ro/magazine-online
 * Description:          Connects your WooCommerce store to the Bifo loyalty card in Apple Wallet and Google Wallet. Customers with the card get points for paid orders, automatically.
 * Version:              1.1.1
 * Author:               Bifo
 * Author URI:           https://bifo.ro
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          bifo-loyalty-card-for-woocommerce
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.4
 */

defined( 'ABSPATH' ) || exit;

/*
 * Modulul Bifo din zip-ul de pe card.bifo.ro (folderul bifo-woocommerce, până la 1.0.2) are aceleași funcții.
 * Cât e activ, acesta nu se încarcă (altfel site-ul ar cădea cu „Cannot redeclare”) și îi spune administratorului ce să facă.
 */
if ( defined( 'BIFO_WC_FISIER' )
	|| in_array( 'bifo-woocommerce/bifo-woocommerce.php', (array) get_option( 'active_plugins', array() ), true )
	|| ( is_multisite() && array_key_exists( 'bifo-woocommerce/bifo-woocommerce.php', (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) ) {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Bifo: modulul vechi „Bifo” (instalat din fișierul bifo-woocommerce.zip) este încă activ, deci „Bifo Loyalty Card for WooCommerce” așteaptă. Dezactivează modulul vechi din Module. Noul modul folosește aceeași cheie. Dacă ștergi modulul vechi, ștergerea îi ia și cheia: atunci creează o cheie nouă în aplicația Bifo și pune-o în WooCommerce > Bifo.', 'bifo-loyalty-card-for-woocommerce' ) . '</p></div>';
		}
	);
	return;
}

define( 'BIFO_WC_VERSIUNE', '1.1.1' );
define( 'BIFO_WC_FISIER', __FILE__ );

// Pluginul folosește doar obiectele WooCommerce (WC_Order), deci merge și cu HPOS.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once __DIR__ . '/includes/legatura.php';
		require_once __DIR__ . '/includes/coada.php';
		require_once __DIR__ . '/includes/card.php';
		if ( is_admin() ) {
			require_once __DIR__ . '/includes/setari.php';
		}
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		// Fără modul, acțiunile din coadă nu au cine să le ruleze.
		wp_unschedule_hook( 'bifo_wc_trimite' );
		wp_unschedule_hook( 'bifo_wc_reimprospateaza' );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( '', array(), 'bifo' );
		}
	}
);
