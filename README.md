Site Forge — Checkout Wizard
Ein mehrstufiger Checkout-Wizard als WordPress-Plugin für site-forge.info. Unsere Kunden wählen geführt ein Website-Paket, prüfen ihre Wunsch-Domain, gestalten das Design und bezahlen direkt per Stripe — alles in einem Flow.

Was der Wizard kann
Der Wizard führt durch vier Schritte:

Paket wählen — Starter, Standard oder Premium (jeweils einmalige Einrichtungs­gebühr + Monatsabo).
Domain prüfen — Live-Verfügbarkeitsprüfung der Wunsch-Domain über die INWX-API (mit DNS-Heuristik als Fallback).
Design konfigurieren — Demo-Vorlage auswählen, Farben, Texte und Unternehmens­angaben festlegen, mit Live-Vorschau per iFrame.
Bestellen — Bezahlung über Stripe Checkout (Karte und PayPal), inkl. erstem Gratis-Monat (30 Tage Trial auf das Abo, Setup-Gebühr sofort fällig).
Weitere Merkmale:

Stripe Subscriptions im subscription-Modus mit trial_period_days für den Gratis-Monat.
WooCommerce-Anbindung — pro Bestellung entsteht ein nachvollziehbarer Order-Eintrag.
Automatisierte Bereitstellung — nach bezahlter Bestellung sendet das Plugin ein JSON-Payload an einen Make.com-Webhook (Domain-Registrierung, Demo-Duplizierung, WP-User-Anlage, Bestätigungsmail).
Geschützter /provision-Endpoint — registriert die Domain idempotent über INWX, legt eine Cloudflare-Zone an und setzt Basis-DNS-Records.
Einbindung per Shortcode [site_forge_wizard] auf jeder Seite.
Keine Secrets im Plugin/DB — alle Schlüssel kommen aus wp-config.php.
Voraussetzungen
WordPress mit WooCommerce (aktiv)
Stripe PHP SDK (via Composer im Plugin-Ordner)
Stripe-Konto (mit aktivierter PayPal-Zahlungsmethode)
INWX-Zugang (Domain-Verfügbarkeit & -Registrierung)
Cloudflare-Account (autoritativer DNS)
Optional: Make.com (Post-Checkout-Automatisierung)
Installation
1. Stripe PHP SDK installieren
Im Plugin-Ordner per Composer:

cd wp-content/plugins/site-forge-wizard
composer require stripe/stripe-php
Kein Composer/SSH? SDK als ZIP von den stripe-php Releases laden, nach site-forge-wizard/vendor/ entpacken und sicherstellen, dass vendor/autoload.php existiert.

2. Plugin hochladen & aktivieren
Den Ordner site-forge-wizard/ (inkl. vendor/) nach wp-content/plugins/ kopieren (FTP/SFTP).
WP-Admin → Plugins → „Site Forge Checkout Wizard" aktivieren.
Bei der Aktivierung werden automatisch angelegt:

3 versteckte WooCommerce-Produkte (Belege)
Eine Seite „Bestellung" (/checkout-wizard/) mit dem Shortcode [site_forge_wizard]
3. Konfiguration in wp-config.php
Alle Schlüssel und IDs werden oberhalb der Zeile /* That's all, stop editing! */ in der wp-config.php als Konstanten hinterlegt (so liegt kein Secret in der DB oder im Plugin):

// --- Stripe ---
define( 'SFW_STRIPE_SECRET',      'sk_live_…' );
define( 'SFW_STRIPE_PUBLISHABLE', 'pk_live_…' );
define( 'SFW_STRIPE_WEBHOOK',     'whsec_…' );

// --- Stripe Price-IDs (je Paket: Setup einmalig + Monatsabo) ---
define( 'SFW_PRICE_STARTER_SETUP',    'price_…' );
define( 'SFW_PRICE_STARTER_MONTHLY',  'price_…' );
define( 'SFW_PRICE_STANDARD_SETUP',   'price_…' );
define( 'SFW_PRICE_STANDARD_MONTHLY', 'price_…' );
define( 'SFW_PRICE_PREMIUM_SETUP',    'price_…' );
define( 'SFW_PRICE_PREMIUM_MONTHLY',  'price_…' );

// --- INWX (Domain-Prüfung & -Registrierung) ---
define( 'SFW_INWX_USER',       'dein-inwx-user' );
define( 'SFW_INWX_PASS',       'dein-inwx-pass' );
define( 'SFW_INWX_OTE',        true );   // true = Testsystem (keine echten Kosten)
define( 'SFW_INWX_CONTACT_ID', '' );     // Kontakt-Handle (einmalig in INWX anlegen)
define( 'SFW_INWX_PERIOD',     '1' );    // Registrierungsdauer in Jahren

// --- Cloudflare (autoritativer DNS) ---
define( 'SFW_CF_API_TOKEN',  '' );       // Token mit Zone:Edit + DNS:Edit
define( 'SFW_CF_ACCOUNT_ID', '' );

// --- Origin (Webspace-IP, worauf A @ + www zeigen) ---
define( 'SFW_ORIGIN_IP', '' );

// --- Make.com (Post-Checkout-Automatisierung) ---
define( 'SFW_MAKE_WEBHOOK', '' );        // Webhook-URL aus Make
define( 'SFW_MAKE_API_KEY', '' );        // Shared Secret zum Schutz von /provision
Tipp: Mit Test-Keys (sk_test_…, pk_test_…) und Stripe-Testkarten beginnen, bis alles läuft. Erst danach auf Live umstellen (SFW_INWX_OTE=false, Live-INWX-Zugang + Live-Kontakt-Handle).

4. Stripe-Webhook einrichten
Stripe-Dashboard → Entwickler → Webhooks → Endpoint hinzufügen
Endpoint-URL: https://<deine-domain>/wp-json/sfw/v1/webhook
Ereignis abonnieren: checkout.session.completed
Signing Secret (whsec_…) als SFW_STRIPE_WEBHOOK in die wp-config.php eintragen
5. Seiten & Demos
Erfolgsseite /danke/ anlegen (Weiterleitung nach erfolgreicher Zahlung).
Demos in site-forge-wizard.php → sfw_config() → demos mit den echten URLs hinterlegen.
Den Wizard kannst du auf jeder Seite einbinden — füge einen Shortcode-Block hinzu und schreibe [site_forge_wizard]. Die auto-erstellte Seite /checkout-wizard/ funktioniert sofort.

Test-Durchlauf
/checkout-wizard/ öffnen.
Paket wählen → Domain prüfen → E-Mail/Passwort/Firma → Demo & Design → Bestellen.
Mit Stripe-Testkarte 4242 4242 4242 4242 (beliebiges Zukunftsdatum/CVC) zahlen.
Prüfen: Weiterleitung auf /danke/, Webhook in Stripe „Succeeded", neue Bestellung unter WooCommerce → Bestellungen.
Projektstruktur
site-forge-wizard/
├─ site-forge-wizard.php          Bootstrap + zentrale Config (sfw_config)
├─ includes/
│  ├─ class-sfw-products.php      WooCommerce-Produkte + Checkout-Seite
│  ├─ class-sfw-rest.php          domain-check / checkout / webhook / provision
│  ├─ class-sfw-inwx.php          INWX JSON-RPC-Client
│  ├─ class-sfw-provision.php     CF-Zone + NS + INWX-Registrierung + DNS
│  └─ class-sfw-shortcode.php     [site_forge_wizard] + Assets
├─ templates/wizard.php           HTML der Wizard-Schritte
├─ assets/wizard.css              Design-System
├─ assets/wizard.js               Wizard-Logik + Live-Vorschau
└─ vendor/                        Stripe PHP SDK (selbst installieren)
Eine ausführliche Schritt-für-Schritt-Anleitung (inkl. Make.com-Workflow) findest du in GUIDE.md.
