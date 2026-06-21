<?php
/**
 * REST-Endpunkte für den Wizard:
 *   POST /wp-json/sfw/v1/domain-check   – IONOS Verfügbarkeitsprüfung
 *   POST /wp-json/sfw/v1/checkout       – Stripe Checkout Session erzeugen
 *   POST /wp-json/sfw/v1/webhook        – Stripe Webhook (Zahlung bestätigt)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SFW_Rest {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( 'sfw/v1', '/domain-check', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'domain_check' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'sfw/v1', '/upload', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'upload_image' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'sfw/v1', '/checkout', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'create_checkout' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'sfw/v1', '/webhook', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'webhook' ),
			'permission_callback' => '__return_true',
		) );

		// Phase A: Domain registrieren + Cloudflare-Zone + NS + Basis-DNS.
		// Registriert echte (kostenpflichtige) Domains → per SFW_MAKE_API_KEY
		// geschützt. Wird von Make.com nach "order_paid" aufgerufen.
		register_rest_route( 'sfw/v1', '/provision', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'provision' ),
			'permission_callback' => array( $this, 'check_provision_auth' ),
		) );
	}

	/* ---------------------------------------------------------------------
	 * Schritt 2: Domain-Verfügbarkeit live prüfen (INWX)
	 *
	 * IONOS bietet keine Registrierungs-/Verfügbarkeits-API, daher läuft die
	 * Domain-Schicht über INWX (JSON-RPC). Solange SFW_INWX_OTE aktiv ist,
	 * wird das Testsystem ote.inwx.com angesprochen.
	 * ------------------------------------------------------------------- */
	public function domain_check( WP_REST_Request $req ) {
		$domain = sanitize_text_field( $req->get_param( 'domain' ) );
		$domain = strtolower( trim( $domain ) );

		// Grund-Validierung
		if ( ! preg_match( '/^([a-z0-9-]+\.)+[a-z]{2,}$/', $domain ) ) {
			return new WP_REST_Response( array(
				'available' => false,
				'reason'    => 'invalid',
				'message'   => 'Bitte eine gültige Domain eingeben (z. B. meinefirma.de).',
			), 200 );
		}

		$result = $this->inwx_domain_check( $domain );

		// API-/Konfig-Fehler → Fallback: DNS-Lookup (liefert grobe Heuristik).
		if ( is_wp_error( $result ) ) {
			return $this->domain_check_dns( $domain );
		}

		$available = (bool) $result['available'];
		return new WP_REST_Response( array(
			'available' => $available,
			'domain'    => $domain,
			'message'   => $available
				? 'Super – diese Domain ist frei!'
				: 'Diese Domain ist leider vergeben. Probier eine andere.',
		), 200 );
	}

	/* ---------------------------------------------------------------------
	 * INWX JSON-RPC: Verfügbarkeit einer einzelnen Domain prüfen.
	 *
	 * Ablauf (zustandslos pro Request): login → domain.check → logout, über
	 * den gemeinsamen SFW_Inwx-Client (Session via "domrobot"-Cookie).
	 *
	 * Rückgabe: array( 'available' => bool, 'status' => string )
	 *           oder WP_Error bei Konfig-/Transport-/API-Fehler.
	 * ------------------------------------------------------------------- */
	protected function inwx_domain_check( $domain ) {
		$inwx  = new SFW_Inwx();
		$login = $inwx->login();
		if ( is_wp_error( $login ) ) {
			return $login;
		}

		$res = $inwx->call( 'domain.check', array( 'domain' => $domain ) );
		$inwx->logout();

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		// resData.domain[0]: { domain, avail (0/1), status }
		$entry = isset( $res['domain'][0] ) ? $res['domain'][0] : null;
		if ( null === $entry || ! isset( $entry['avail'] ) ) {
			return new WP_Error( 'inwx_check', 'Unerwartete INWX-Antwort.' );
		}

		return array(
			'available' => ( 1 === (int) $entry['avail'] ),
			'status'    => isset( $entry['status'] ) ? (string) $entry['status'] : '',
		);
	}

	/* ---------------------------------------------------------------------
	 * Schritt 3: Logo / Bilder hochladen → landet in der Mediathek,
	 * die URL wird im Wizard gespeichert und später an Stripe/Make
	 * weitergereicht (Stripe-Metadaten können keine Dateien aufnehmen).
	 * ------------------------------------------------------------------- */
	public function upload_image( WP_REST_Request $req ) {
		if ( empty( $_FILES['file'] ) ) {
			return new WP_REST_Response( array( 'error' => 'Keine Datei übermittelt.' ), 400 );
		}

		$file    = $_FILES['file'];
		$allowed = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml' );
		if ( empty( $file['type'] ) || ! in_array( $file['type'], $allowed, true ) ) {
			return new WP_REST_Response( array( 'error' => 'Nur Bilddateien sind erlaubt (JPG, PNG, WebP, GIF, SVG).' ), 400 );
		}
		if ( $file['size'] > 5 * 1024 * 1024 ) {
			return new WP_REST_Response( array( 'error' => 'Datei zu groß (max. 5 MB).' ), 400 );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( 'file', 0 );
		if ( is_wp_error( $attachment_id ) ) {
			return new WP_REST_Response( array( 'error' => $attachment_id->get_error_message() ), 500 );
		}

		return new WP_REST_Response( array(
			'id'  => $attachment_id,
			'url' => wp_get_attachment_url( $attachment_id ),
		), 200 );
	}

	/* ---------------------------------------------------------------------
	 * Schritt 4: Stripe Checkout Session erzeugen
	 * ------------------------------------------------------------------- */
	public function create_checkout( WP_REST_Request $req ) {
		$config = sfw_config();

		if ( ! class_exists( '\\Stripe\\StripeClient' ) ) {
			return new WP_REST_Response( array( 'error' => 'Stripe SDK fehlt.' ), 500 );
		}

		$data = $req->get_json_params();

		// --- Eingaben validieren -----------------------------------------
		$package_key = isset( $data['package'] ) ? sanitize_key( $data['package'] ) : '';
		if ( ! isset( $config['packages'][ $package_key ] ) ) {
			return new WP_REST_Response( array( 'error' => 'Ungültiges Paket.' ), 400 );
		}
		$pkg = $config['packages'][ $package_key ];

		$email = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return new WP_REST_Response( array( 'error' => 'Ungültige E-Mail.' ), 400 );
		}

		if ( empty( $data['widerruf'] ) ) {
			return new WP_REST_Response( array( 'error' => 'Widerrufs-Checkbox erforderlich.' ), 400 );
		}

		// Alle Wizard-Eingaben sammeln – wandern als Metadaten an Stripe und
		// später (per Webhook/Make.com) an die ACF-Felder. Stripe-Metadaten
		// sind ein flaches String-Key/Value-Array (max. 50 Keys, je 500 Zeichen),
		// daher werden Variablen/Texte/Farben mit Präfix statt verschachtelt abgelegt.
		$meta = array(
			'package'      => $package_key,
			'email'        => $email,
			'domain'       => sanitize_text_field( $data['domain'] ?? '' ),
			'company'      => sanitize_text_field( $data['company'] ?? '' ),
			'branche'      => sanitize_text_field( $data['branche'] ?? '' ),
			'demo'         => sanitize_text_field( $data['demo'] ?? '' ),
			'color'        => sanitize_hex_color( $data['color'] ?? '' ),
		);

		// 3 Wunschfarben (Primär/Akzent/Hintergrund).
		$colors = is_array( $data['colors'] ?? null ) ? $data['colors'] : array();
		foreach ( array( 'primary', 'accent', 'background' ) as $c ) {
			$hex = sanitize_hex_color( $colors[ $c ] ?? '' );
			if ( $hex ) {
				$meta[ 'color_' . $c ] = $hex;
			}
		}

		// company_name kommt aus dem Pflichtfeld in Schritt 2, nicht aus dem
		// Variablen-Grid – trotzdem als var_company_name spiegeln, damit Texte
		// (z. B. "Über uns") einheitlich {company_name} nutzen können.
		if ( $meta['company'] ) {
			$meta['var_company_name'] = $meta['company'];
		}

		// Unternehmens-Variablen (employee_count, city, …) – nur bekannte
		// IDs aus sfw_config() übernehmen, alles andere ignorieren.
		$vars = is_array( $data['vars'] ?? null ) ? $data['vars'] : array();
		foreach ( $config['variables'] as $v ) {
			$val = trim( (string) ( $vars[ $v['id'] ] ?? '' ) );
			if ( '' !== $val ) {
				$meta[ 'var_' . $v['id'] ] = sanitize_text_field( $val );
			}
		}

		// Mehrere Textfelder (Begrüßung, Über uns, Leistungen, CTA).
		$texts = is_array( $data['texts'] ?? null ) ? $data['texts'] : array();
		foreach ( array( 'hero_headline', 'hero_sub', 'about', 'services', 'cta_text' ) as $t ) {
			$val = trim( (string) ( $texts[ $t ] ?? '' ) );
			if ( '' !== $val ) {
				$meta[ 'text_' . $t ] = sanitize_textarea_field( $val );
			}
		}

		// Logo / zusätzliche Bilder – kommen bereits als Mediathek-URLs aus
		// dem Upload-Endpoint (siehe upload_image()).
		$logo_url = sanitize_url( $data['logo_url'] ?? '' );
		if ( $logo_url ) {
			$meta['logo_url'] = $logo_url;
		}
		$images = is_array( $data['image_urls'] ?? null ) ? array_filter( array_map( 'sanitize_url', $data['image_urls'] ) ) : array();
		if ( $images ) {
			$meta['image_urls'] = implode( ',', array_slice( $images, 0, 10 ) );
		}

		try {
			$stripe = new \Stripe\StripeClient( $config['stripe_secret'] );

			// Phase 1 (MVP): Subscription mit 30-Tage-Trial starten.
			// Setup-Gebühr wird nach checkout.session.completed via Stripe API
			// als InvoiceItem auf die erste echte Rechnung gebucht (via Make.com/Webhook).
			$session = $stripe->checkout->sessions->create( array(
				'mode'                 => 'subscription',
				'customer_email'       => $email,
				'line_items'           => array(
					array(
						'price'    => $pkg['stripe_monthly'],
						'quantity' => 1,
					),
				),
				'subscription_data'    => array(
					'trial_period_days' => 30,
					'metadata'          => $meta,
				),
				'metadata'             => $meta,
				'payment_method_types' => array( 'card', 'paypal' ),
				'success_url'          => $config['success_url'] . '?session_id={CHECKOUT_SESSION_ID}',
				'cancel_url'           => $config['cancel_url'],
				'locale'               => 'de',
			) );

			return new WP_REST_Response( array(
				'id'  => $session->id,
				'url' => $session->url,
			), 200 );

		} catch ( \Exception $e ) {
			return new WP_REST_Response( array( 'error' => $e->getMessage() ), 500 );
		}
	}

	/* ---------------------------------------------------------------------
	 * Stripe Webhook: Zahlung bestätigt -> Make.com triggern
	 * ------------------------------------------------------------------- */
	public function webhook( WP_REST_Request $req ) {
		$config  = sfw_config();
		$payload = $req->get_body();
		$sig     = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ? $_SERVER['HTTP_STRIPE_SIGNATURE'] : '';

		try {
			$event = \Stripe\Webhook::constructEvent(
				$payload,
				$sig,
				$config['stripe_webhook_secret']
			);
		} catch ( \Exception $e ) {
			return new WP_REST_Response( array( 'error' => 'invalid signature' ), 400 );
		}

		if ( 'checkout.session.completed' === $event->type ) {
			$session = $event->data->object;
			// $session->metadata ist ein StripeObject – (array) liefert internen Müll,
			// daher sauber per toArray() in ein echtes assoziatives Array wandeln.
			$meta = array();
			if ( isset( $session->metadata ) ) {
				$meta = ( is_object( $session->metadata ) && method_exists( $session->metadata, 'toArray' ) )
					? $session->metadata->toArray()
					: (array) $session->metadata;
			}

			// Order in WooCommerce als Beleg anlegen (optional, schlank).
			$this->record_order( $meta, $session->id );

			// An Make.com weiterreichen (Webhook-URL aus wp-config oder leer).
			$make_url = defined( 'SFW_MAKE_WEBHOOK' ) ? SFW_MAKE_WEBHOOK : '';
			if ( $make_url ) {
				$headers = array( 'Content-Type' => 'application/json' );
				// Optionaler Make-API-Key (zusätzliche Sicherheitsschicht).
				if ( defined( 'SFW_MAKE_API_KEY' ) && SFW_MAKE_API_KEY ) {
					$headers['x-make-apikey'] = SFW_MAKE_API_KEY;
				}
				wp_remote_post( $make_url, array(
					'timeout'  => 15,
					'blocking' => false,
					'headers'  => $headers,
					'body'     => wp_json_encode( array(
						'event'           => 'order_paid',
						'stripe_session'  => $session->id,
						'customer'        => $meta,
					) ),
				) );
			}
		}

		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	/* ---------------------------------------------------------------------
	 * Phase A: Domain registrieren + Cloudflare-Zone + NS + Basis-DNS.
	 *
	 * Erwartet JSON { domain: "...", customer?: {...} }. Liefert das
	 * Ergebnis-Array von SFW_Provision zurück. HTTP 207, falls Teilschritte
	 * fehlschlugen (errors gefüllt), sonst 200.
	 * ------------------------------------------------------------------- */
	public function provision( WP_REST_Request $req ) {
		$data   = $req->get_json_params();
		$domain = strtolower( trim( sanitize_text_field( $data['domain'] ?? '' ) ) );

		if ( ! preg_match( '/^([a-z0-9-]+\.)+[a-z]{2,}$/', $domain ) ) {
			return new WP_REST_Response( array( 'error' => 'Ungültige Domain.' ), 400 );
		}

		$meta   = is_array( $data['customer'] ?? null ) ? $data['customer'] : array();
		$prov   = new SFW_Provision();
		$result = $prov->provision_phase_a( $domain, $meta );

		// 409 = läuft bereits (paralleler Retry), 207 = Teilfehler, 200 = ok.
		if ( ! empty( $result['locked'] ) ) {
			$status = 409;
		} elseif ( ! empty( $result['errors'] ) ) {
			$status = 207;
		} else {
			$status = 200;
		}
		return new WP_REST_Response( $result, $status );
	}

	/**
	 * Zugriffsschutz für /provision: gemeinsamer Shared-Secret-Header
	 * (x-make-apikey) gegen SFW_MAKE_API_KEY. Ohne konfigurierten Key bleibt
	 * der Endpoint geschlossen, da er kostenpflichtige Registrierungen auslöst.
	 */
	public function check_provision_auth( WP_REST_Request $req ) {
		if ( ! defined( 'SFW_MAKE_API_KEY' ) || ! SFW_MAKE_API_KEY ) {
			return new WP_Error( 'sfw_no_key', 'Provision-Endpoint nicht konfiguriert (SFW_MAKE_API_KEY fehlt).', array( 'status' => 503 ) );
		}
		$key = (string) $req->get_header( 'x-make-apikey' );
		if ( ! hash_equals( SFW_MAKE_API_KEY, $key ) ) {
			return new WP_Error( 'sfw_forbidden', 'Ungültiger API-Key.', array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Fallback: Domain-Verfügbarkeit per DNS-Lookup prüfen.
	 * Wenn keine DNS-Einträge gefunden → wahrscheinlich frei.
	 */
	protected function domain_check_dns( $domain ) {
		$records = @dns_get_record( $domain, DNS_A + DNS_AAAA + DNS_MX );
		$available = empty( $records );
		return new WP_REST_Response( array(
			'available' => $available,
			'domain'    => $domain,
			'message'   => $available
				? 'Diese Domain scheint verfügbar zu sein.'
				: 'Diese Domain ist bereits vergeben.',
		), 200 );
	}

	/**
	 * Minimaler WooCommerce-Beleg für die Buchhaltung.
	 */
	protected function record_order( $meta, $session_id ) {
		if ( ! function_exists( 'wc_create_order' ) ) {
			return;
		}
		$package_key = $meta['package'] ?? '';
		$sku         = 'site-forge-' . $package_key;
		$product_id  = wc_get_product_id_by_sku( $sku );

		$order = wc_create_order();
		if ( $product_id ) {
			$order->add_product( wc_get_product( $product_id ), 1 );
		}
		$order->set_billing_email( $meta['email'] ?? '' );
		$order->update_meta_data( '_sfw_stripe_session', $session_id );
		foreach ( $meta as $k => $v ) {
			$order->update_meta_data( '_sfw_' . $k, $v );
		}
		$order->set_status( 'processing', 'Stripe-Zahlung bestätigt' );
		$order->calculate_totals();
		$order->save();
	}
}
