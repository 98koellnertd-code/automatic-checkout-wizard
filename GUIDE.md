# Site Forge — Checkout Wizard: Komplett-Anleitung

Reihenfolge wie besprochen: **1) WooCommerce + Stripe → 2) Wizard-Plugin → 3) Make.com**.
Plane ~3–4 Stunden für den ersten Durchlauf ein.

---

## TEIL 1 — WooCommerce + Stripe einrichten

### 1.1 WooCommerce installieren
1. WP-Admin → **Plugins → Installieren** → „WooCommerce" → aktivieren.
2. Setup-Assistent **abbrechen/überspringen** – wir brauchen keinen Shop, nur das Order-System.
3. **WooCommerce → Einstellungen → Allgemein**
   - Verkaufsland: Deutschland
   - Währung: Euro (€)
4. **Einstellungen → Steuern**: Reiter ausblenden lassen – da §19 UStG, keine MwSt.
   Falls der Reiter sichtbar ist: „Steuern aktivieren" **deaktivieren**.

### 1.2 Stripe-Konto & SDK
1. Konto auf https://dashboard.stripe.com anlegen (oder bestehendes nutzen).
2. **PayPal in Stripe aktivieren**: Dashboard → Einstellungen → Zahlungsmethoden → PayPal aktivieren.
   (So bekommst du Karte **und** PayPal in einem Checkout — genau wie gewünscht.)
3. Stripe **PHP-SDK** ins Plugin laden. Per SSH/Terminal im Plugin-Ordner:
   ```bash
   cd wp-content/plugins/site-forge-wizard
   composer require stripe/stripe-php
   ```
   Kein Composer/SSH? Lade das SDK als ZIP von
   https://github.com/stripe/stripe-php/releases, entpacke es nach
   `site-forge-wizard/vendor/` und stelle sicher, dass `vendor/autoload.php` existiert.

### 1.3 Stripe-Produkte & Preise anlegen
Für **jedes** Paket brauchst du in Stripe **zwei** Preise:
ein einmaliges „Setup" und ein wiederkehrendes „Monatsabo".

Dashboard → **Produktkatalog → Produkt hinzufügen**:

| Produkt              | Preis 1 (einmalig) | Preis 2 (wiederkehrend) |
|----------------------|--------------------|--------------------------|
| Website Starter      | 19,99 € einmalig   | 29,99 € / Monat          |
| Website Standard     | 39,99 € einmalig   | 69,99 € / Monat          |
| Website Premium      | 79,99 € einmalig   | 119,99 € / Monat         |

- Bei „wiederkehrend": Abrechnungszeitraum = **Monatlich**.
- **Keine Steuer** aktivieren (Stripe Tax aus).
- Nach dem Speichern bei jedem Preis die **Price-ID** kopieren
  (Format `price_1AbC...`). Insgesamt 6 IDs.

### 1.4 Schlüssel & IDs in `wp-config.php` eintragen
Trage **oberhalb** der Zeile `/* That's all, stop editing! */` in deine
`wp-config.php` ein (so liegt kein Secret in der DB / im Plugin):

```php
// --- Stripe ---
define( 'SFW_STRIPE_SECRET',      'sk_live_…' );      // Geheimer Schlüssel
define( 'SFW_STRIPE_PUBLISHABLE', 'pk_live_…' );      // Veröffentlichbar
define( 'SFW_STRIPE_WEBHOOK',     'whsec_…' );        // aus Schritt 1.6

// --- Stripe Price-IDs (aus Schritt 1.3) ---
define( 'SFW_PRICE_STARTER_SETUP',    'price_…' );
define( 'SFW_PRICE_STARTER_MONTHLY',  'price_…' );
define( 'SFW_PRICE_STANDARD_SETUP',   'price_…' );
define( 'SFW_PRICE_STANDARD_MONTHLY', 'price_…' );
define( 'SFW_PRICE_PREMIUM_SETUP',    'price_…' );
define( 'SFW_PRICE_PREMIUM_MONTHLY',  'price_…' );

// --- INWX (Domain-Verfügbarkeit im Wizard + Registrierung) ---
// IONOS hat KEINE Domain-Registrierungs-API → Domain-Schicht läuft über INWX.
// Solange OTE=true, wird das Testsystem (api.ote.domrobot.com) genutzt – keine
// echten Kosten. Für Live: Live-Zugang eintragen + OTE auf false.
define( 'SFW_INWX_USER', 'dein-inwx-user' );
define( 'SFW_INWX_PASS', 'dein-inwx-pass' );
define( 'SFW_INWX_OTE',  true );
define( 'SFW_INWX_CONTACT_ID', '' ); // Kontakt-Handle (einmalig in INWX anlegen)
define( 'SFW_INWX_PERIOD',     '1' ); // Registrierungsdauer in Jahren

// --- Cloudflare (autoritativer DNS der registrierten Domains) ---
// API-Token mit Zone:Edit + DNS:Edit (Scope: Entire Account).
define( 'SFW_CF_API_TOKEN',  '' );
define( 'SFW_CF_ACCOUNT_ID', '' );

// --- Origin (IONOS-Webspace-IP, worauf A @ + www zeigen) ---
define( 'SFW_ORIGIN_IP', '' );

// --- Make.com (Teil 3, später) ---
define( 'SFW_MAKE_WEBHOOK', '' ); // erst nach Teil 3 befüllen
// Shared Secret, das den /provision-Endpoint schützt (Header x-make-apikey).
// Beliebiger langer Zufallswert, später in Make als Header mitsenden.
define( 'SFW_MAKE_API_KEY', '' );
```

> IONOS bleibt nur noch für SSL-Origin-Zertifikate relevant (`SFW_IONOS_KEY`,
> optional) – **nicht** mehr für Domains.

> Beginne mit **Test-Keys** (`sk_test_…`, `pk_test_…`) und Stripe-Testkarten,
> bis alles läuft. Erst danach auf Live umstellen.

### 1.5 „1. Monat kostenlos" – wie es funktioniert
Der Wizard erzeugt eine Stripe-Checkout-Session im Modus `subscription` mit:
- `trial_period_days = 30` → das **Monatsabo startet erst nach 30 Tagen**.
- Setup-Gebühr als zusätzliches `line_item` → wird **sofort** berechnet.

Ergebnis: Kunde zahlt heute nur die einmalige Einrichtung,
das erste Monatsabo wird erst nach 30 Tagen fällig. Genau wie gewünscht.

### 1.6 Stripe-Webhook einrichten
1. Dashboard → **Entwickler → Webhooks → Endpoint hinzufügen**.
2. Endpoint-URL: `https://site-forge.info/wp-json/sfw/v1/webhook`
3. Ereignis abonnieren: **`checkout.session.completed`**.
4. Signing Secret (`whsec_…`) kopieren → in `wp-config.php` als `SFW_STRIPE_WEBHOOK`.

---

## TEIL 2 — Wizard-Plugin installieren

### 2.1 Hochladen
1. Den Ordner `site-forge-wizard/` (dieses Paket, inkl. `vendor/` aus Schritt 1.2)
   nach `wp-content/plugins/` kopieren (FTP/SFTP).
2. WP-Admin → **Plugins** → „Site Forge Checkout Wizard" **aktivieren**.

Bei Aktivierung passiert automatisch:
- 3 versteckte WooCommerce-Produkte (Belege) werden angelegt.
- Eine Seite **„Bestellung"** (`/checkout-wizard/`) mit dem Shortcode `[site_forge_wizard]`.

### 2.2 In Kubio/Seite einbinden
Du kannst den Wizard auf **jeder** Seite einsetzen:
füge einen Block „Shortcode" hinzu und schreibe `[site_forge_wizard]`.
Die auto-erstellte Seite `/checkout-wizard/` funktioniert sofort.

### 2.3 Demos konfigurieren
In `site-forge-wizard.php` → `sfw_config()` → Array `demos`:
trage die echten URLs deiner Demos auf `demos.site-forge.info` ein
(Label + URL). Diese werden in Schritt 3 als iFrame-Vorschau gezeigt.

### 2.4 Erfolgs-Seite anlegen
Lege eine Seite **„Danke"** (`/danke/`) an (Bestätigungstext, „Wir richten deine
Seite jetzt ein, du bekommst gleich eine E-Mail…"). Der Wizard leitet nach
erfolgreicher Zahlung dorthin. Cancel-URL ist `/checkout/` (anpassbar in `sfw_config`).

### 2.5 Test-Durchlauf
1. `/checkout-wizard/` öffnen.
2. Paket wählen → Weiter.
3. Domain eingeben → **Prüfen** (testet INWX-API live; OTE solange aktiv).
4. E-Mail/Passwort/Firma → Weiter.
5. Demo wählen, Farbe/Texte → Live-Vorschau beobachten → Weiter.
6. Widerruf-Checkbox → **Bestellen** → Stripe Checkout.
7. Mit Stripe-Testkarte `4242 4242 4242 4242` (beliebiges Zukunftsdatum/CVC) zahlen.
8. Prüfen: Weiterleitung auf `/danke/`, Webhook in Stripe „Succeeded",
   neue WooCommerce-Bestellung unter **WooCommerce → Bestellungen**.

> **Zur Domain-Prüfung (INWX):** `class-sfw-rest.php → domain_check()` nutzt den
> INWX-Client (`class-sfw-inwx.php`, JSON-RPC `domain.check`). Schlägt die API
> fehl (Konfig/Transport), fällt es still auf eine DNS-Heuristik zurück
> (`domain_check_dns`) – d. h. fehlende/falsche INWX-Zugangsdaten fallen im
> Wizard nicht sofort auf. Korrekte API-Hosts: `api.ote.domrobot.com` (OTE),
> `api.domrobot.com` (Live). 2FA für den API-Nutzer NICHT aktivieren.

---

## TEIL 3 — Make.com Post-Checkout-Workflow

Ziel: Nach bezahlter Bestellung automatisch Domain registrieren, Demo
duplizieren, Inhalte einsetzen, WP-User anlegen, Bestätigungsmail senden.

### 3.1 Make.com-Konto & Szenario
1. Konto auf https://www.make.com anlegen.
2. **Create a new scenario**.

### 3.2 Modul 1 — Webhook (Trigger)
1. Modul „**Webhooks → Custom webhook**" hinzufügen → **Add** → Name vergeben.
2. Make zeigt eine URL `https://hook.eu2.make.com/…` → **kopieren**.
3. Diese URL in `wp-config.php` als `SFW_MAKE_WEBHOOK` eintragen.
   (Das Plugin schickt nach bestätigter Zahlung automatisch ein JSON dorthin —
   siehe `class-sfw-rest.php → webhook()`.)
4. In Make „**Re-determine data structure**" klicken, dann im Wizard eine
   Test-Bestellung auslösen → Make erkennt die Felder
   (`customer.domain`, `customer.email`, `customer.company`, `customer.demo`,
   `customer.color`, `customer.package`, …). Seit dem Step-3-Ausbau kommen
   zusätzlich flache, präfixierte Felder mit (Stripe-Metadaten kennen keine
   verschachtelten Objekte):
   - `customer.color_primary` / `customer.color_accent` / `customer.color_background`
   - `customer.var_company_name`, `customer.var_employee_count`, `customer.var_city`, … (je nach Variable aus `sfw_config()['variables']`, nur befüllte)
   - `customer.text_hero_headline`, `customer.text_hero_sub`, `customer.text_about`, `customer.text_services`, `customer.text_cta_text` (nur befüllte)
   - `customer.logo_url` (Mediathek-URL aus dem neuen `/sfw/v1/upload`-Endpoint)
   - `customer.image_urls` (kommagetrennte Liste von Mediathek-URLs, max. 10)

   Leer gelassene Felder fehlen komplett in den Metadaten – Make/ACF sollte
   dafür eigene Fallback-Texte vorsehen (siehe `fallback` je Variable in
   `sfw_config()`).

### 3.3 Modul 2 — Phase A: Domain registrieren + Cloudflare-Zone + DNS
Das übernimmt **das Plugin** in einem Aufruf (INWX-Registrierung + Cloudflare-Zone
mit NS-Rückgabe + Basis-DNS), nicht Make selbst. Make ruft nur den geschützten
Endpoint auf.

1. Modul „**HTTP → Make a request**".
2. Methode `POST`, URL = `https://site-forge.info/wp-json/sfw/v1/provision`.
3. Header: `x-make-apikey: <SFW_MAKE_API_KEY>`, `Content-Type: application/json`.
4. Body (JSON): `{ "domain": "{{1.customer.domain}}" }`.
5. Antwort auswerten: `cf_zone_id`, `nameservers[]`, `registered`, `dns[]`, `errors{}`.
   - HTTP **200** = alles ok, **207** = Teilfehler (siehe `errors`), **409** = läuft
     schon (paralleler Retry), **400/403** = Domain/Key ungültig.
   - Der Endpoint ist **idempotent**: ein erneuter Aufruf mit derselben Domain
     registriert NICHT doppelt (wichtig bei Make-Retries). Retry ist also sicher.

> Phase A läuft **sofort** und braucht kein DNS. Die zeitkritische Domain-Sache
> ist damit erledigt; die folgenden Module (Demo duplizieren, Inhalte, User)
> können parallel laufen. Die DNS-Propagierung/SSL-Aktivierung (Cloudflare-Zone
> wird „active", dann Full-Strict) ist Phase B – als verzögertes Make-Modul
> bauen (Zone-Status pollen), kommt später.

### 3.4 Modul 3 — IONOS WP Manager: Demo duplizieren
1. Weiteres „**HTTP → Make a request**" zum WP-Manager-Endpoint.
2. Demo-Quelle bestimmen aus `{{1.customer.demo}}` (z. B. per Router/Mapping
   demo-id → Quell-Site-ID).
3. Antwort liefert die neue Site-ID/URL → für folgende Module merken.

### 3.5 Modul 4 — ACF-Felder befüllen (WP REST)
1. „**HTTP → Make a request**", `POST` an die neue Seite:
   `https://<neue-domain>/wp-json/wp/v2/pages/<id>` bzw. eigener ACF-Endpoint.
2. Authentifizierung: WP **Application Password** des Admin-Users (Basic Auth).
3. Body mappt die ACF-Felder:
   ```json
   {
     "acf": {
       "firmenname": "{{1.customer.company}}",
       "branche":    "{{1.customer.branche}}",
       "hauptfarbe": "{{1.customer.color}}",
       "intro_text": "{{1.customer.texts}}"
     }
   }
   ```

### 3.6 Modul 5 — WP-User anlegen
1. „**HTTP → Make a request**", `POST` an
   `https://<neue-domain>/wp-json/wp/v2/users`.
2. Basic Auth mit Admin-Application-Password.
3. Body:
   ```json
   {
     "username": "{{1.customer.email}}",
     "email":    "{{1.customer.email}}",
     "password": "<aus Wizard – siehe Hinweis>",
     "roles":    ["administrator"]
   }
   ```
   > **Sicherheits-Hinweis Passwort:** Aktuell schickt der Webhook das Passwort
   > NICHT mit (es steht nicht in den Stripe-Metadaten – bewusst, da Stripe-Metadaten
   > nicht für Geheimnisse gedacht sind). Zwei saubere Optionen:
   > **(a)** Make generiert ein Zufallspasswort und schickt es in der Mail
   > („beim ersten Login ändern"), oder
   > **(b)** du erweiterst das Plugin, um das Passwort verschlüsselt separat an
   > Make zu übergeben. Empfehlung: **(a)** + „Passwort zurücksetzen"-Link.

### 3.7 Modul 6 — Bestätigungsmail
1. Modul „**Email → Send an email**" (oder dein Transaktions-Mailer).
2. An: `{{1.customer.email}}`.
3. Inhalt: Login-URL `https://<neue-domain>/wp-admin`, Benutzername, Passwort/
   Reset-Link, die registrierte Domain, Hinweis auf 1. Gratis-Monat.

### 3.8 Szenario aktivieren
- Reihenfolge der Module per Pfeil verbinden (1→2→3→4→5→6).
- Optional **Error-Handler** je Modul (z. B. bei Domain bereits vergeben).
- „**Scheduling**" auf **immediately** (läuft pro Webhook-Eintreffen).
- Szenario **ON** schalten und mit echter Testbestellung durchspielen.

---

## Reihenfolge-Check / Go-Live
1. ✅ Teil 1 mit **Test**-Keys end-to-end (Stripe Testkarte) durchgespielt.
2. ✅ Teil 2 Wizard läuft, Webhook „Succeeded", WC-Bestellung entsteht.
3. ✅ Teil 3 Make-Szenario läuft mit Testdaten sauber durch.
4. 🔁 Auf **Live**-Keys umstellen (`sk_live_`, `pk_live_`, Live-Webhook-Secret).
   Domain-Schicht live: `SFW_INWX_OTE=false`, Live-INWX-Zugang + Live-Kontakt-Handle
   (`SFW_INWX_CONTACT_ID`). Eine echte Kleinbestellung testen.
5. 🚀 Live.

> **Stand Phase A (2026-06-19):** Registrierungs-Kette (Cloudflare-Zone + NS +
> INWX `domain.create` + Basis-DNS) ist gebaut und auf OTE end-to-end getestet
> (inkl. Auth + Idempotenz). Offen: Make-Szenario verdrahten, Registrant aus
> Kundendaten (`contact.create`) statt Standard-Handle + Checkout-Pflichtfelder,
> SSL Full-Strict (Phase B).

## Dateiübersicht dieses Pakets
```
site-forge-wizard/
├─ site-forge-wizard.php          Bootstrap + zentrale Config (sfw_config)
├─ includes/
│  ├─ class-sfw-products.php      WC-Produkte + Checkout-Seite
│  ├─ class-sfw-rest.php          domain-check / checkout / webhook / provision
│  ├─ class-sfw-inwx.php          INWX JSON-RPC-Client (login/call/logout)
│  ├─ class-sfw-provision.php     Phase A: CF-Zone + NS + INWX-Registrierung + DNS
│  └─ class-sfw-shortcode.php     [site_forge_wizard] + Assets
├─ templates/wizard.php           HTML der 4 Schritte
├─ assets/wizard.css              Design-System (Blau/Orange, Fonts)
├─ assets/wizard.js               Wizard-Logik + Live-Vorschau
└─ vendor/                        Stripe PHP SDK (du installierst es, Schritt 1.2)
```
