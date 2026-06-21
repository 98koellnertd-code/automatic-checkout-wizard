<?php
/**
 * Rendert den Wizard via [site_forge_wizard] und lädt Assets.
 * Reicht Konfiguration (Pakete, Demos, REST-Nonce) per wp_localize_script an JS.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SFW_Shortcode {

	public function __construct() {
		add_shortcode( 'site_forge_wizard', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets() {
		wp_register_style( 'sfw-wizard', SFW_URL . 'assets/wizard.css', array(), SFW_VERSION );
		wp_register_script( 'sfw-wizard', SFW_URL . 'assets/wizard.js', array(), SFW_VERSION, true );
		// Zusätzlich Playfair Display (elegant) und Quicksand (soft) – werden
		// über data-style auf der Live-Vorschau angewendet, siehe wizard.css.
		wp_register_style(
			'sfw-fonts',
			'https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:wght@400;600&family=Poppins:wght@500;600;700&family=Playfair+Display:wght@600;700&family=Quicksand:wght@500;600;700&display=swap',
			array(), null
		);

		// Immer auf der Wizard-Seite laden – auch wenn Kubio den Shortcode nicht verarbeitet.
		if ( is_page( array( 'checkout-wizard', 'bestellung', 'checkout' ) ) || has_shortcode( get_post()->post_content ?? '', 'site_forge_wizard' ) ) {
			$this->enqueue_wizard_assets();
		}
	}

	protected function enqueue_wizard_assets() {
		$config = sfw_config();
		wp_enqueue_style( 'sfw-fonts' );
		wp_enqueue_style( 'sfw-wizard' );
		wp_enqueue_script( 'sfw-wizard' );
		wp_localize_script( 'sfw-wizard', 'SFW', array(
			'rest'     => esc_url_raw( rest_url( 'sfw/v1/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'packages' => $config['packages'],
			'demos'    => $config['demos'],
			'variables'=> $config['variables'],
		) );
	}

	public function render() {
		$this->enqueue_wizard_assets();

		ob_start();
		include SFW_PATH . 'templates/wizard.php';
		return ob_get_clean();
	}
}
