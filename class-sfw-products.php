<?php
/**
 * Legt die WooCommerce-Produkte für die drei Pakete an und stellt sicher,
 * dass eine "/checkout/"-Seite mit dem Wizard-Shortcode existiert.
 *
 * WooCommerce wird hier NUR als Order-/Bezahl-Backend genutzt. Die eigentliche
 * Bezahlung läuft über Stripe Checkout (siehe class-sfw-rest.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SFW_Products {

	public function __construct() {
		// Preise sind §19 UStG – keine Steuer. Steuerberechnung global aus.
		add_filter( 'woocommerce_calc_taxes', '__return_false' );
	}

	/**
	 * Wird bei Plugin-Aktivierung ausgeführt.
	 */
	public static function on_activation() {
		self::create_products();
		self::create_checkout_page();
		flush_rewrite_rules();
	}

	/**
	 * Für jedes Paket ein einfaches WooCommerce-Produkt anlegen (idempotent).
	 * Diese Produkte tragen nur den einmaligen Setup-Preis – das Monatsabo
	 * läuft über Stripe. So bleibt die WC-Order schlank.
	 */
	public static function create_products() {
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			return;
		}
		$config = sfw_config();
		foreach ( $config['packages'] as $key => $pkg ) {
			// Schon vorhanden? (per SKU site-forge-<key>)
			$sku = 'site-forge-' . $key;
			$existing = wc_get_product_id_by_sku( $sku );
			if ( $existing ) {
				continue;
			}
			$product = new WC_Product_Simple();
			$product->set_name( 'Website-Paket ' . $pkg['label'] );
			$product->set_sku( $sku );
			$product->set_regular_price( number_format( $pkg['setup_cents'] / 100, 2, '.', '' ) );
			$product->set_virtual( true );
			$product->set_catalog_visibility( 'hidden' );
			$product->set_status( 'publish' );
			$product->save();
		}
	}

	/**
	 * Stellt sicher, dass /checkout/ existiert und den Wizard rendert.
	 */
	public static function create_checkout_page() {
		$existing = get_page_by_path( 'checkout-wizard' );
		if ( $existing ) {
			return;
		}
		wp_insert_post( array(
			'post_title'   => 'Bestellung',
			'post_name'    => 'checkout-wizard',
			'post_content' => '[site_forge_wizard]',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );
	}
}
