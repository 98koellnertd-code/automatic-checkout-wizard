<?php
/**
 * Plugin Name: Site Forge Checkout Wizard
 * Description: Mehrstufiger Checkout-Wizard (Paket → Domain → Design → Stripe) für site-forge.info.
 * Version:     1.1.0
 * Author:      Site Forge
 * Text Domain: site-forge-wizard
 *
 * Voraussetzungen: WooCommerce aktiv, Stripe PHP SDK (via Composer) im Plugin-Ordner.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Kein Direktzugriff.
}

define( 'SFW_VERSION', '1.2.0' );
define( 'SFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'SFW_URL', plugin_dir_url( __FILE__ ) );

/**
 * Zentrale Konfiguration. Alle Geheimnisse kommen aus wp-config.php (define),
 * damit nichts im Klartext im Plugin / in der DB landet.
 */
function sfw_config() {
	return array(
		// Stripe
		'stripe_secret'        => defined( 'SFW_STRIPE_SECRET' ) ? SFW_STRIPE_SECRET : '',
		'stripe_publishable'   => defined( 'SFW_STRIPE_PUBLISHABLE' ) ? SFW_STRIPE_PUBLISHABLE : '',
		'stripe_webhook_secret'=> defined( 'SFW_STRIPE_WEBHOOK' ) ? SFW_STRIPE_WEBHOOK : '',

		// IONOS (nur noch für SSL-Origin-Zertifikate, NICHT mehr für Domains)
		'ionos_api_key'        => defined( 'SFW_IONOS_KEY' ) ? SFW_IONOS_KEY : '',

		// INWX (Domain-Verfügbarkeit im Wizard + spätere Registrierung).
		// IONOS hat keine Registrierungs-API, daher läuft die Domain-Schicht über INWX.
		// Solange SFW_INWX_OTE true ist, wird das Testsystem (ote.inwx.com) genutzt –
		// dort entstehen keine echten Kosten/Registrierungen. Für Live auf false setzen.
		'inwx_user'            => defined( 'SFW_INWX_USER' ) ? SFW_INWX_USER : '',
		'inwx_pass'            => defined( 'SFW_INWX_PASS' ) ? SFW_INWX_PASS : '',
		'inwx_ote'             => defined( 'SFW_INWX_OTE' ) ? (bool) SFW_INWX_OTE : true,
		// Vorab in INWX angelegtes Kontakt-Handle für domain.create (alle Rollen),
		// und Registrierungsdauer in Jahren.
		'inwx_contact_id'      => defined( 'SFW_INWX_CONTACT_ID' ) ? SFW_INWX_CONTACT_ID : '',
		'inwx_period'          => defined( 'SFW_INWX_PERIOD' ) ? SFW_INWX_PERIOD : '1',

		// Cloudflare (autoritativer DNS für registrierte Domains; Zone-Anlage
		// liefert die Nameserver, die wir bei INWX setzen).
		'cf_api_token'         => defined( 'SFW_CF_API_TOKEN' ) ? SFW_CF_API_TOKEN : '',
		'cf_account_id'        => defined( 'SFW_CF_ACCOUNT_ID' ) ? SFW_CF_ACCOUNT_ID : '',

		// IONOS-Webspace-IP, auf die die Basis-DNS-A-Records (@ + www) zeigen.
		'origin_ip'            => defined( 'SFW_ORIGIN_IP' ) ? SFW_ORIGIN_IP : '',

		// Wohin nach erfolgreichem / abgebrochenem Checkout
		'success_url'          => home_url( '/danke/' ),
		'cancel_url'           => home_url( '/checkout/' ),

		// Pakete – die Stripe Price-IDs trägst du nach dem Anlegen in Stripe hier ein
		// (siehe GUIDE.md Schritt 1.4). setup = einmalige Gebühr, monthly = Abo.
		'packages' => array(
			'starter' => array(
				'label'         => 'Starter',
				'setup_cents'   => 1999,
				'monthly_cents' => 2999,
				'stripe_setup'  => defined( 'SFW_PRICE_STARTER_SETUP' ) ? SFW_PRICE_STARTER_SETUP : '',
				'stripe_monthly'=> defined( 'SFW_PRICE_STARTER_MONTHLY' ) ? SFW_PRICE_STARTER_MONTHLY : '',
				'features'      => array( '1 Demo-Vorlage', 'Eigene Domain', 'SSL & Hosting', 'E-Mail-Support' ),
			),
			'standard' => array(
				'label'         => 'Standard',
				'setup_cents'   => 3999,
				'monthly_cents' => 6999,
				'stripe_setup'  => defined( 'SFW_PRICE_STANDARD_SETUP' ) ? SFW_PRICE_STANDARD_SETUP : '',
				'stripe_monthly'=> defined( 'SFW_PRICE_STANDARD_MONTHLY' ) ? SFW_PRICE_STANDARD_MONTHLY : '',
				'features'      => array( 'Alle Demo-Vorlagen', 'Eigene Domain', 'SSL & Hosting', 'Prioritäts-Support', 'SEO-Grundpaket' ),
				'highlight'     => true,
			),
			'premium' => array(
				'label'         => 'Premium',
				'setup_cents'   => 7999,
				'monthly_cents' => 11999,
				'stripe_setup'  => defined( 'SFW_PRICE_PREMIUM_SETUP' ) ? SFW_PRICE_PREMIUM_SETUP : '',
				'stripe_monthly'=> defined( 'SFW_PRICE_PREMIUM_MONTHLY' ) ? SFW_PRICE_PREMIUM_MONTHLY : '',
				'features'      => array( 'Alle Demo-Vorlagen', 'Eigene Domain', 'SSL & Hosting', 'Persönlicher Support', 'SEO-Komplettpaket', 'Individuelle Anpassungen' ),
			),
		),

		// Demos für Schritt 3. "theme" liefert die Standardfarben/den Stil, der beim
		// Auswählen der Demo automatisch in die Farbfelder übernommen wird.
		'demos' => array(
			array(
				'id'    => 'handwerk',
				'label' => 'Elektrotechnik',
				'url'   => 'https://elektrotechnik.site-forge.info',
				'theme' => array(
					'primary'    => '#0B3D91',
					'accent'     => '#F2A900',
					'background' => '#0E1116',
					'style'      => 'dark',
				),
			),
			array(
				'id'    => 'friseur',
				'label' => 'Friseur',
				'url'   => 'https://friseur.site-forge.info',
				'theme' => array(
					'primary'    => '#3B2A20',
					'accent'     => '#D8B36A',
					'background' => '#FFFFFF',
					'style'      => 'elegant',
				),
			),
			array(
				'id'    => 'beauty',
				'label' => 'Beauty & Wellness',
				'url'   => 'https://maler.site-forge.info',
				'theme' => array(
					'primary'    => '#E8A36B',
					'accent'     => '#2E86AB',
					'background' => '#FFF6EC',
					'style'      => 'soft',
				),
			),
			array(
				'id'    => 'beratung',
				'label' => 'Beratung',
				'url'   => 'https://maler.site-forge.info',
				'theme' => array(
					'primary'    => '#1F6F5C',
					'accent'     => '#FFB400',
					'background' => '#F4F7F6',
					'style'      => 'corporate',
				),
			),
		),

		// Unternehmens-Variablen für Schritt 3. Werden im Wizard als Eingabemaske
		// gerendert und in Texten als {id} ersetzt. Macht der Kunde keine Angabe,
		// wird "fallback" anstelle der Variable in die Texte eingesetzt – die
		// Website liest sich dann trotzdem flüssig, statt Platzhalter zu zeigen.
		// Hinweis: "company_name" wird NICHT hier gepflegt, sondern kommt aus dem
		// Pflichtfeld "Unternehmensname" in Schritt 2 (sfw-company) – so gibt es
		// keine zwei Felder für denselben Wert.
		'variables' => array(
			array( 'id' => 'founder_name',    'label' => 'Inhaber / Geschäftsführung',  'placeholder' => 'z. B. Max Mustermann',      'fallback' => 'unser Team' ),
			array( 'id' => 'city',            'label' => 'Stadt / Region',             'placeholder' => 'z. B. München',             'fallback' => 'deiner Region' ),
			array( 'id' => 'employee_count',  'label' => 'Mitarbeiterzahl',            'placeholder' => 'z. B. 12',                  'fallback' => 'Mehrere' ),
			array( 'id' => 'founding_year',   'label' => 'Gegründet seit',             'placeholder' => 'z. B. 2010',                'fallback' => 'vielen Jahren' ),
			array( 'id' => 'phone',           'label' => 'Telefonnummer',              'placeholder' => 'z. B. 089 1234567',         'fallback' => 'auf Anfrage' ),
			array( 'id' => 'email_public',    'label' => 'Öffentliche E-Mail',         'placeholder' => 'z. B. info@firma.de',       'fallback' => 'auf Anfrage' ),
			array( 'id' => 'address',         'label' => 'Adresse',                    'placeholder' => 'Straße, PLZ Ort',           'fallback' => 'auf Anfrage' ),
			array( 'id' => 'opening_hours',   'label' => 'Öffnungszeiten',             'placeholder' => 'z. B. Mo–Fr 9–18 Uhr',      'fallback' => 'auf Anfrage' ),
		),
	);
}

// Stripe SDK laden (via Composer installiert – siehe GUIDE.md Schritt 1.2).
if ( file_exists( SFW_PATH . 'vendor/autoload.php' ) ) {
	require_once SFW_PATH . 'vendor/autoload.php';
}

// Klassen einbinden.
require_once SFW_PATH . 'includes/class-sfw-products.php';
require_once SFW_PATH . 'includes/class-sfw-inwx.php';
require_once SFW_PATH . 'includes/class-sfw-provision.php';
require_once SFW_PATH . 'includes/class-sfw-rest.php';
require_once SFW_PATH . 'includes/class-sfw-shortcode.php';

// Bootstrap.
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>Site Forge Wizard benötigt WooCommerce.</p></div>';
		} );
		return;
	}
	new SFW_Products();
	new SFW_Rest();
	new SFW_Shortcode();
} );

// Bei Aktivierung: Produkte/Seiten anlegen.
register_activation_hook( __FILE__, array( 'SFW_Products', 'on_activation' ) );
