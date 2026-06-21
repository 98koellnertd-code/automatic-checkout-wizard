<?php
define( 'WP_CACHE', true );

 // WP-Optimize Cache
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */
// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'dbs15579724' );
/** Database username */
define( 'DB_USER', 'dbu5554508' );
/** Database password */
define( 'DB_PASSWORD', 'f2783a5a-adb6-4085-b455-55d81c379c25' );
/** Database hostname */
define( 'DB_HOST', 'db5020267260.hosting-data.io' );
/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );
/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );
/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY',         'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('SECURE_AUTH_KEY',  'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('LOGGED_IN_KEY',    'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('NONCE_KEY',        'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('AUTH_SALT',        'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('SECURE_AUTH_SALT', 'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('LOGGED_IN_SALT',   'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
define('NONCE_SALT',       'TAKE THIS DEFINES FROM YOUR WP-CONFIG FROM FTP');
/**
 * Other customizations.
 */
define('WP_TEMP_DIR',dirname(__FILE__).'/wp-content/uploads');
/**#@-*/
/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'rm0s_';
/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );
/* Add any custom values between this line and the "stop editing" line. */
// ============================================================
// SITE FORGE WIZARD — Konfiguration
// Einfügen OBERHALB von: /* That's all, stop editing! */
// ============================================================

// --- Stripe API-Keys (Testmodus) ---
define( 'SFW_STRIPE_SECRET',      'STRIPE API SECRET KEY' );
define( 'SFW_STRIPE_PUBLISHABLE', 'STRIKE API PUBLIC KEY' );
define( 'SFW_STRIPE_WEBHOOK', 'STRIPE WEBHOOK API TOKEN' );

// --- Stripe Price-IDs ---
define( 'SFW_PRICE_STARTER_SETUP',    'STRIPE PRICE ID' );
define( 'SFW_PRICE_STARTER_MONTHLY',  'STRIPE PRICE ID' );
define( 'SFW_PRICE_STANDARD_SETUP',   'STRIPE PRICE ID' );
define( 'SFW_PRICE_STANDARD_MONTHLY', 'STRIPE PRICE ID' );
define( 'SFW_PRICE_PREMIUM_SETUP',    'STRIPE PRICE ID' );
define( 'SFW_PRICE_PREMIUM_MONTHLY',  'STRIPE PRICE ID' );

// --- IONOS (nur noch SSL-Origin-Zertifikate, NICHT Domains) ---
define( 'SFW_IONOS_KEY', 'HIER_IONOS_API_KEY' );

// --- INWX (Domain-Verfügbarkeit + spätere Registrierung) ---
// Solange SFW_INWX_OTE = true ist, wird das Testsystem ote.inwx.com genutzt.
// Dafür brauchst du einen separaten OTE-Account (Registrierung unter
// https://www.ote.inwx.com). Für den Live-Betrieb: Live-Zugangsdaten eintragen
// und SFW_INWX_OTE auf false setzen. 2FA für den API-Nutzer NICHT aktivieren.
define( 'SFW_INWX_USER', 'INWX API USER' );
define( 'SFW_INWX_PASS', 'INWX API PASSWORD' );
define( 'SFW_INWX_OTE',  true );
// Kontakt-Handle für domain.create (einmalig in INWX/OTE anlegen, ID eintragen).
// Auf OTE eine eigene ID, live eine andere – beim Umschalten von OTE→Live anpassen.
define( 'SFW_INWX_CONTACT_ID', 'INWX CONTACT ID' );
define( 'SFW_INWX_PERIOD',     '1' ); // Registrierungsdauer in Jahren

// --- Cloudflare (autoritativer DNS der registrierten Domains) ---
// API-Token mit Rechten: Zone:Edit, DNS:Edit (Account-weit). Account-ID aus dem
// Cloudflare-Dashboard (rechte Seitenleiste der Übersicht).
define( 'SFW_CF_API_TOKEN',  'CLOUDFLARE API TOKEN' );
define( 'SFW_CF_ACCOUNT_ID', 'CLOUDFLARE ACCOUNT ID' );

// --- Origin (IONOS-Webspace), auf den die A-Records @ + www zeigen ---
define( 'SFW_ORIGIN_IP', 'YOUR DOMAIN ORIGIN IP - NOT PROXIED CLOUDFLARE IP' );

// --- WooCommerce REST API (für Make.com) ---
define( 'SFW_WC_KEY',    'WOOCOMMERCE API TOKEN' );
define( 'SFW_WC_SECRET', 'WOOCOMMERCE API SECRET KEY' );

// --- Make.com ---
define( 'SFW_MAKE_WEBHOOK', 'MAKE.COM WEBHOOK' );
// Shared Secret: schützt den /provision-Endpoint (Header x-make-apikey).
// Beliebigen langen Zufallswert eintragen und in Make als Header mitsenden.
define( 'SFW_MAKE_API_KEY', 'MAKE API KEY' );
/* That's all, stop editing! Happy publishing. */
/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';